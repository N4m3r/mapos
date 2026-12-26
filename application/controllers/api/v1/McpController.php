<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/OsController.php';
require_once APPPATH . 'helpers/mcp_helper.php';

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
    private bool $executando = false;

    private string $corpo = '';

    /** Só o endpoint: nada do que foi herdado do OsController responde por URL. */
    public function _remap($object_called, $arguments = [])
    {
        if ($object_called !== 'index' || $arguments !== []) {
            show_404();
        }
        if ($this->input->method() !== 'post') {
            header('Allow: POST');
            $this->enviar(405, ['error' => 'Use POST.']);
        }

        $this->index_post();
    }

    public function index_post()
    {
        if (! mcpOrigemPermitida($_SERVER['HTTP_ORIGIN'] ?? null, base_url())) {
            $this->enviar(403, ['error' => 'Origem não permitida.']);
        }

        $versao = $_SERVER['HTTP_MCP_PROTOCOL_VERSION'] ?? null;
        $escopo = preg_match('/^Bearer\s+(\S+)$/i', (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? ''), $p) ? $this->autenticarChave($p[1]) : null;
        if ($escopo === null) {
            header('WWW-Authenticate: Bearer realm="mapos"');
            $this->enviar(401, ['error' => 'Chave de API ausente, inválida ou revogada.']);
        }
        if ($versao !== null && ! in_array($versao, MCP_VERSOES, true)) {
            $this->enviar(400, ['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32600, 'message' => 'Versão do protocolo não suportada.']]);
        }

        $mensagem = json_decode((string) $this->input->raw_input_stream, true);
        $resposta = mcpResponder($mensagem, $escopo, fn (string $nome, array $a): array => $this->executarFerramenta($nome, $a));
        $this->enviar($resposta === null ? 202 : 200, $resposta);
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

    private function exigir(string $permissao): void
    {
        if (! $this->permission->checkPermission($this->user->level, $permissao)) {
            $this->falhar('Você não está autorizado a fazer esta consulta.', 401);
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
        $itens = $this->{$model}->get($tabela, '*', trim((string) ($a['busca'] ?? '')), 20, 20 * ($a['pagina'] ?? 0));
        $this->response(['status' => true, 'result' => is_array($itens) ? $itens : []], self::HTTP_OK);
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
                $this->falhar('Ferramenta sem execução.');
        }
    }
}
