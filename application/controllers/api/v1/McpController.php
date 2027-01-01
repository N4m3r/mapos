<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/OsController.php';
require_once APPPATH . 'helpers/mcp_helper.php';
require_once APPPATH . 'libraries/mcp/Mcp_financeiro.php';
require_once APPPATH . 'libraries/mcp/Mcp_vendas.php';
require_once APPPATH . 'libraries/mcp/Mcp_projetos.php';
require_once APPPATH . 'libraries/mcp/Mcp_documentos.php';
require_once APPPATH . 'libraries/mcp/Mcp_rotina.php';

/** O que um controller da API respondeu durante uma ferramenta do MCP. */
final class McpResposta extends Exception
{
    public function __construct(public readonly mixed $dados, public readonly int $status)
    {
        parent::__construct('Resposta da ferramenta');
    }
}

/**
 * Servidor MCP remoto (Streamable HTTP, sem sessão): POST /api/v1/mcp, com a
 * chave criada em Configurações > MCP no cabeçalho Authorization.
 *
 * Estende o OsController para as alterações passarem pelas mesmas permissões,
 * validações, estoque e auditoria da API; response() vira exceção enquanto uma
 * ferramenta roda.
 */
class McpController extends OsController
{
    use Mcp_financeiro;
    use Mcp_vendas;
    use Mcp_projetos;
    use Mcp_documentos;
    use Mcp_rotina;

    /** Repetir a mesma criação ou envio dentro deste prazo devolve a resposta anterior. */
    private const REPETIDA_SEGUNDOS = 60;

    private array $modulos = [];

    /** Lido por models que no painel usam $this->data (Vendas_model). */
    public $data = [];

    private int $idDaChave = 0;

    private bool $executando = false;

    private string $corpo = '';

    /** Só o endpoint: nada do que foi herdado do OsController responde por URL. */
    public function _remap($object_called, $arguments = [])
    {
        if ($object_called === 'pdf' && count($arguments) === 1 && $this->input->method() === 'get') {
            $this->pdf((string) $arguments[0]);
        }
        if ($object_called === 'arquivo' && count($arguments) === 1) {
            $this->input->method() === 'post' ? $this->receberArquivo((string) $arguments[0]) : $this->arquivo((string) $arguments[0]);
        }
        if ($object_called !== 'index' || $arguments !== []) {
            show_404();
        }
        if ($this->input->method() !== 'post') {
            header('Allow: POST');
            $this->enviar(405, ['error' => 'Use POST.']);
        }

        $this->index_post();
    }

    /**
     * Download do PDF pelo link de baixar_pdf_os. Sem cabeçalho: o passe
     * assinado diz a chave, que precisa seguir ativa e com acesso à OS.
     */
    private function pdf(string $passe): never
    {
        $dados = mcpLinkLer($passe, time(), (string) config_item('encryption_key'));
        $this->load->model('api_chaves_model');
        $modulos = $dados ? $this->sessaoDaChave($this->api_chaves_model->ativa($dados['chave'])) : null;
        if ($modulos === null || ! apiChaveAlcanca($modulos, 'os', 'get') || ! $this->permission->checkPermission($this->user->level, 'vOs')) {
            $this->enviar(403, ['error' => 'Link inválido, vencido ou sem acesso. Peça o PDF de novo.']);
        }

        $this->load->helper(['usuarios', 'os_pdf']);
        $html = osPdfHtml($dados['os'], $this->respostaSemValores());
        $pdf = $html === null ? null : osPdfBytes($html, 'OS-' . $dados['os']);
        if ($pdf === null) {
            $this->enviar(404, ['error' => 'Não foi possível gerar o PDF desta OS.']);
        }

        $nome = 'OS-' . str_pad((string) $dados['os'], 4, '0', STR_PAD_LEFT);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $nome . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo $pdf;
        exit;
    }

    public function index_post()
    {
        if (! mcpOrigemPermitida($_SERVER['HTTP_ORIGIN'] ?? null, base_url())) {
            $this->enviar(403, ['error' => 'Origem não permitida.']);
        }

        $versao = $_SERVER['HTTP_MCP_PROTOCOL_VERSION'] ?? null;
        $modulos = preg_match('/^Bearer\s+(\S+)$/i', (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? ''), $p) ? $this->autenticarChave($p[1]) : null;
        if ($modulos === null) {
            header('WWW-Authenticate: Bearer realm="mapos"');
            $this->enviar(401, ['error' => 'Chave de API ausente, inválida ou revogada.']);
        }
        if ($versao !== null && ! in_array($versao, MCP_VERSOES, true)) {
            $this->enviar(400, ['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32600, 'message' => 'Versão do protocolo não suportada.']]);
        }

        $chave = $this->db->select('id')->where('hash', apiChaveHash($p[1]))->get('api_chaves', 1)->row();
        $this->idDaChave = (int) ($chave->id ?? 0);
        $this->modulos = $modulos;

        $mensagem = json_decode((string) $this->input->raw_input_stream, true);
        $resposta = mcpResponder($mensagem, $modulos, fn (string $nome, array $a): array => $this->executarSemRepetir($nome, $a));
        $this->enviar($resposta === null ? 202 : 200, $resposta);
    }

    /** Auditoria com o nome da chave que agiu. */
    public function log_app($task, $nome_usuario = '')
    {
        // No começo: logs.tarefa é curta e o fim é cortado.
        parent::log_app(($this->idDaChave ? "[chave #{$this->idDaChave}] " : '') . $task, $nome_usuario);
    }

    /** O usuário é o da chave, já conferido; o nível é conferido por ferramenta. */
    public function logged_user()
    {
        if (empty($this->user->usuario)) {
            $this->response(['status' => false, 'message' => 'Faça login para acessar a API.'], self::HTTP_UNAUTHORIZED);
        }

        return $this->user;
    }

    public function response($data = null, $http_code = null, $continue = false)
    {
        if ($this->executando) {
            throw new McpResposta($data, (int) ($http_code ?? 200));
        }

        parent::response($data, $http_code, $continue);
    }

    protected function corpoDaRequisicao(): string
    {
        return $this->corpo;
    }

    /** Fora do response(): o filtro de campos ocultos apagaria "preco" do esquema das ferramentas. */
    private function enviar(int $status, ?array $corpo): never
    {
        http_response_code($status);
        header('Cache-Control: no-store');
        if ($corpo !== null) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($corpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        }
        exit;
    }

    /**
     * Criações e envios repetidos em sequência (o cliente do MCP reenvia quando
     * a resposta se perde) não gravam duas vezes.
     *
     * @return array{0: bool, 1: mixed}
     */
    private function executarSemRepetir(string $nome, array $a): array
    {
        $this->load->model('api_envios_model');
        // Repetir o inventário não muda o saldo, e bloquear esconderia um acerto legítimo.
        $inventario = $nome === 'movimentar_estoque' && ($a['operacao'] ?? '') === 'inventario';
        if ($inventario || (mcpFerramentas()[$nome]['metodo'] ?? '') !== 'post' || ! $this->api_envios_model->disponivel()) {
            return $this->executarFerramenta($nome, $a);
        }
        $envio = substr(hash('sha256', "mcp|{$this->idDaChave}|{$nome}|" . json_encode($a)), 0, 64);
        $reserva = $this->api_envios_model->reservar($this->idDoUsuario(), $envio, null, self::REPETIDA_SEGUNDOS);
        if ($reserva['estado'] === 'repetido') {
            $anterior = $reserva['resposta']['result'] ?? null;

            return [true, ['aviso' => 'Pedido igual feito há menos de 1 minuto: nada foi gravado de novo.', 'resposta_anterior' => $anterior]];
        }
        if ($reserva['estado'] === 'processando') {
            return [false, 'Um pedido igual ainda está em andamento.'];
        }
        [$certo, $saida] = $this->executarFerramenta($nome, $a);
        $this->api_envios_model->concluir($this->idDoUsuario(), $envio, $certo ? 200 : 400, ['status' => $certo, 'result' => $saida]);

        return [$certo, $saida];
    }

    /** @return array{0: bool, 1: mixed} */
    private function executarFerramenta(string $nome, array $a): array
    {
        $this->executando = true;
        try {
            $this->chamar($nome, $a);

            return [false, 'A ação não devolveu resposta.'];
        } catch (McpResposta $r) {
            require_once APPPATH . 'helpers/api_helper.php';
            require_once APPPATH . 'helpers/usuarios_helper.php';
            $dados = apiFiltrarResposta($r->dados, apiCamposOcultos($this->respostaSemValores(), false));
            if ($r->status >= 400 || ($dados['status'] ?? true) === false) {
                return [false, trim(strip_tags((string) ($dados['message'] ?? "HTTP {$r->status}")))];
            }

            return [true, $dados['result'] ?? ['mensagem' => $dados['message'] ?? 'Feito.']];
        } catch (Throwable $e) {
            log_message('error', "MCP {$nome}: " . $e->getMessage());

            return [false, 'Não foi possível executar a ação. Veja o log do sistema.'];
        } finally {
            $this->executando = false;
        }
    }

    /** Preenche o que os métodos do OsController leem da requisição. */
    private function entrada(array $consulta = [], array $corpo = []): void
    {
        $this->_get_args = $consulta;
        $this->_post_args = $corpo;
        $this->_put_args = $corpo;
        $this->_delete_args = [];
        $this->corpo = (string) json_encode($corpo);
        $_POST = $corpo;
    }

    private function falhar(string $mensagem, int $status = 400): never
    {
        throw new McpResposta(['status' => false, 'message' => $mensagem], $status);
    }

    private function devolver(mixed $resultado): never
    {
        throw new McpResposta(['status' => true, 'result' => $resultado], self::HTTP_OK);
    }

    private function idDoUsuario(): int
    {
        return (int) $this->user->usuario->idUsuarios;
    }

    private function exigir(string $permissao): void
    {
        if (! $this->permission->checkPermission($this->user->level, $permissao)) {
            $this->falhar('Você não está autorizado a fazer esta ação.', 401);
        }
    }

    private function data(?string $valor): string
    {
        return mcpDataBr($valor) ?? $this->falhar('Data inválida ou não informada. Use dd/mm/aaaa.');
    }

    private function dataIso(?string $valor): string
    {
        return implode('-', array_reverse(explode('/', $this->data($valor))));
    }

    private function listar(string $permissao, string $model, string $tabela, array $a): void
    {
        $this->exigir($permissao);
        $this->load->model($model);
        $busca = trim((string) ($a['busca'] ?? ''));
        $pagina = $a['pagina'] ?? 0;
        $itens = $this->{$model}->get($tabela, '*', $busca, 20, 20 * $pagina);
        $total = $this->{$model}->contar(['pesquisa' => $busca]);
        $this->response(['status' => true, 'result' => ['itens' => is_array($itens) ? $itens : [], 'pagina' => $pagina, 'total' => $total, 'tem_mais' => $total > 20 * ($pagina + 1)]], self::HTTP_OK);
    }

    /** Cria (sem id) ou edita um cadastro e registra na auditoria. */
    private function cadastrar(string $permissao, string $tipo, array $a): void
    {
        $this->exigir($permissao);
        $this->load->model('mcp_cadastro_model');
        $this->load->model('produtos_model');

        $id = $a['id'] ?? null;
        unset($a['id']);
        $a = $this->security->xss_clean($a);
        $estoque = $a['estoque'] ?? null;
        if ($id !== null) {
            // Estoque editado vai pelo histórico de movimentações, abaixo.
            unset($a['estoque']);
        }
        $usuario = (int) $this->user->usuario->idUsuarios;

        if ($id !== null && $a === [] && $tipo === 'produto' && $estoque !== null) {
            $produto = $this->produtos_model->getById($id) ?: $this->falhar('Produto não encontrado.', 404);
            [$certo, $saida] = [true, ['id' => $id, 'registro' => $produto]];
        } else {
            [$certo, $saida] = $id === null ? $this->mcp_cadastro_model->criar($tipo, $a) : $this->mcp_cadastro_model->editar($tipo, $id, $a);
        }
        if (! $certo) {
            $this->falhar($saida);
        }

        if ($tipo === 'produto' && $estoque !== null) {
            if ($id !== null) {
                $this->produtos_model->ajustarEstoque($id, $estoque, ['tipo' => 'api', 'observacao' => 'Alterado pelo MCP', 'usuario' => $usuario]);
            } elseif ($saida['criado'] && $estoque > 0) {
                $this->produtos_model->registrarMovimentacao($saida['id'], $estoque, 0, $estoque, ['tipo' => 'cadastro', 'observacao' => 'Estoque inicial (MCP)', 'usuario' => $usuario]);
            }
            $saida['registro'] = $this->produtos_model->getById($saida['id']);
        }

        if ($id !== null || $saida['criado']) {
            $this->log_app(($id === null ? 'Adicionou' : 'Alterou') . " um {$tipo} pelo MCP. ID: {$saida['id']}");
        }
        throw new McpResposta(['status' => true, 'result' => $saida], self::HTTP_OK);
    }

    /** O que não vier fica como está no item; o OsController confere permissão, OS aberta e estoque. */
    private function editarItemProduto(array $a): void
    {
        if (! isset($a['quantidade']) && ! isset($a['preco'])) {
            $this->falhar('Informe a quantidade ou o preço.');
        }
        $this->exigir('eOs');
        $item = $this->os_model->getProdutoDaOs($a['os_id'], $a['item_id']) ?: $this->falhar('Não foi encontrado esse Produto na OS.', 404);
        $this->entrada([], [
            'preco' => $a['preco'] ?? (float) $item->preco,
            'quantidade' => $a['quantidade'] ?? (int) $item->quantidade,
        ]);

        try {
            $this->produtos_put($a['os_id'], $a['item_id']);
        } catch (McpResposta $r) {
            // Como ao lançar ou remover item: o desconto sobre o total antigo não vale mais.
            if ($r->status < 400) {
                $this->db->where('idOs', $a['os_id'])->update('os', ['desconto' => 0, 'valor_desconto' => 0, 'tipo_desconto' => null]);
            }

            throw $r;
        }
    }

    private function chamar(string $nome, array $a): void
    {
        $id = $a['id'] ?? 0;
        switch ($nome) {
            case 'buscar_clientes':
                $this->listar('vCliente', 'clientes_model', 'clientes', $a);
                break;
            case 'buscar_produtos':
                $this->listar('vProduto', 'produtos_model', 'produtos', $a);
                break;
            case 'buscar_servicos':
                $this->listar('vServico', 'servicos_model', 'servicos', $a);
                break;
            case 'criar_cliente':
                $this->cadastrar('aCliente', 'cliente', $a);
                break;
            case 'criar_fornecedor':
                $this->cadastrar('aCliente', 'fornecedor', $a);
                break;
            case 'criar_produto':
                $this->cadastrar('aProduto', 'produto', $a);
                break;
            case 'criar_servico':
                $this->cadastrar('aServico', 'servico', $a);
                break;
            case 'editar_cliente':
                $this->cadastrar('eCliente', 'cliente', $a);
                break;
            case 'editar_fornecedor':
                $this->cadastrar('eCliente', 'fornecedor', $a);
                break;
            case 'editar_produto':
                $this->cadastrar('eProduto', 'produto', $a);
                break;
            case 'editar_servico':
                $this->cadastrar('eServico', 'servico', $a);
                break;
            case 'editar_item_produto_os':
                $this->editarItemProduto($a);
                break;
            case 'ver_cliente':
                $this->exigir('vCliente');
                $this->load->model('clientes_model');
                $cliente = $this->clientes_model->getById($id) ?: $this->falhar('Cliente não encontrado.', 404);
                $cliente->ordensServicos = $this->clientes_model->getOsByCliente($id);
                $this->response(['status' => true, 'result' => $cliente], self::HTTP_OK);
                break;
            case 'listar_os':
                $this->entrada(array_filter([
                    'search' => $a['busca'] ?? null,
                    'status' => $a['status'] ?? null,
                    'from' => isset($a['de']) ? $this->data($a['de']) : null,
                    'to' => isset($a['ate']) ? $this->data($a['ate']) : null,
                    'page' => $a['pagina'] ?? null,
                ]));
                parent::index_get();
                break;
            case 'baixar_pdf_os':
                $this->exigir('vOs');
                $this->os_model->getById($id) ?: $this->falhar('OS não encontrada.', 404);
                $expira = time() + 600;
                $this->devolver([
                    'link' => site_url('api/v1/mcp/pdf/' . mcpLinkAssinar($id, $this->idDaChave, $expira, (string) config_item('encryption_key'))),
                    'valido_ate' => date('d/m/Y H:i', $expira),
                ]);
                // no break
            case 'ver_os':
                $this->entrada();
                parent::index_get($id);
                break;
            case 'criar_os':
                $inicial = $this->data($a['dataInicial']);
                $this->entrada([], array_merge($a, [
                    'usuarios_id' => $a['usuarios_id'] ?? (int) $this->user->usuario->idUsuarios,
                    'dataInicial' => $inicial,
                    'dataFinal' => isset($a['dataFinal']) ? $this->data($a['dataFinal']) : $inicial,
                    'status' => $a['status'] ?? 'Aberto',
                ]));
                parent::index_post();
                break;
            case 'mudar_status_os':
                $os = $this->os_model->getById($id) ?: $this->falhar('OS não encontrada.', 404);
                if (! $this->isEditable($id)) {
                    $this->falhar('OS Faturada/Cancelada não pode ser alterada, ou você não pode editar OS.', 403);
                }
                // A API só tem a edição completa: reenvia o que já está gravado.
                $inicial = $this->data($os->dataInicial);
                $this->entrada([], [
                    'dataInicial' => $inicial,
                    'dataFinal' => mcpDataBr($os->dataFinal) ?? $inicial,
                    'clientes_id' => $os->clientes_id,
                    'usuarios_id' => $os->usuarios_id,
                    'garantia' => $os->garantia,
                    'descricaoProduto' => $os->descricaoProduto,
                    'defeito' => $os->defeito,
                    'observacoes' => $os->observacoes,
                    'laudoTecnico' => $os->laudoTecnico,
                    'status' => $a['status'],
                ]);
                parent::index_put($id);
                break;
            case 'adicionar_anotacao_os':
                $this->entrada([], ['anotacao' => $a['anotacao']]);
                $this->anotacoes_post($id);
                break;
            case 'adicionar_produto_os':
                $this->entrada([], ['idProduto' => $a['produto_id'], 'quantidade' => $a['quantidade'], 'preco' => $a['preco']]);
                $this->produtos_post($id);
                break;
            case 'adicionar_servico_os':
                $this->entrada([], ['idServico' => $a['servico_id'], 'quantidade' => $a['quantidade'], 'preco' => $a['preco']]);
                $this->servicos_post($id);
                break;
            case 'faturar_os':
                $recebido = $a['recebido'] ?? false;
                $this->entrada([], array_filter([
                    'vencimento' => $this->dataIso($a['vencimento']),
                    'formaPgto' => $a['forma_pagamento'],
                    'recebido' => $recebido ? '1' : '0',
                    'recebimento' => $recebido ? $this->dataIso($a['data_recebimento'] ?? $a['vencimento']) : null,
                    'descricao' => $a['descricao'] ?? null,
                ], static fn ($v): bool => $v !== null));
                $this->faturar_post($id);
                break;
            case 'excluir_os':
                $this->entrada();
                parent::index_delete($id);
                break;
            case 'excluir_item_os':
                $this->entrada();
                match ($a['tipo']) {
                    'produto' => $this->produtos_delete($id, $a['item_id']),
                    'servico' => $this->servicos_delete($id, $a['item_id']),
                    default => $this->anotacoes_delete($id, $a['item_id']),
                };
                break;
            default:
                if (! $this->chamarFinanceiro($nome, $a) && ! $this->chamarVendas($nome, $a) && ! $this->chamarProjetos($nome, $a)
                    && ! $this->chamarDocumentos($nome, $a) && ! $this->chamarRotina($nome, $a)) {
                    $this->falhar('Ferramenta sem execução.');
                }
        }
    }
}
