<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Cadastro e edição pelo MCP: clientes, fornecedores, produtos e serviços.
 *
 * Fornecedor não tem tabela própria: é um registro de `clientes` com
 * fornecedor = 1. Criar nunca duplica (devolve o existente) e editar grava só
 * os campos enviados.
 *
 * Os métodos devolvem [true, resultado] ou [false, mensagem de erro].
 */
class Mcp_cadastro_model extends CI_Model
{
    private const TIPOS = [
        'cliente' => ['tabela' => 'clientes', 'id' => 'idClientes', 'nome' => 'nomeCliente', 'rotulo' => 'Cliente'],
        'fornecedor' => ['tabela' => 'clientes', 'id' => 'idClientes', 'nome' => 'nomeCliente', 'rotulo' => 'Fornecedor'],
        'produto' => ['tabela' => 'produtos', 'id' => 'idProdutos', 'nome' => 'descricao', 'rotulo' => 'Produto'],
        'servico' => ['tabela' => 'servicos', 'id' => 'idServicos', 'nome' => 'nome', 'rotulo' => 'Serviço'],
    ];

    public function __construct()
    {
        parent::__construct();
        require_once APPPATH . 'helpers/validation_helper.php';
        require_once APPPATH . 'helpers/clientes_helper.php';
    }

    public function criar(string $tipo, array $campos): array
    {
        $t = self::TIPOS[$tipo];
        [$dados, $erro] = $this->preparar($tipo, $campos);
        if ($erro !== null) {
            return [false, $erro];
        }
        if (($dados[$t['nome']] ?? '') === '') {
            return [false, $tipo === 'produto' ? 'Informe a descrição.' : 'Informe o nome.'];
        }

        [$existente, $motivo] = $this->duplicado($tipo, $dados);
        if ($existente !== null) {
            $resultado = ['criado' => false, 'id' => (int) $existente->{$t['id']}, 'motivo' => "Já existe cadastro com {$motivo}.", 'registro' => $existente];
            if ($tipo === 'fornecedor' && empty($existente->fornecedor)) {
                $resultado['observacao'] = 'O cadastro existente é de cliente e não está marcado como fornecedor. Nada foi alterado.';
            }

            return [true, $resultado];
        }

        if ($t['tabela'] === 'clientes') {
            $dados += ['documento' => '', 'telefone' => '', 'email' => ''];
            $dados += [
                // Senha aleatória: o acesso à área do cliente é definido no painel.
                'senha' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
                'dataCadastro' => date('Y-m-d'),
                'pessoa_fisica' => strlen($this->soDocumento($dados['documento'])) === 11 ? 1 : 0,
                'fornecedor' => $tipo === 'fornecedor' ? 1 : 0,
            ];
        } elseif ($tipo === 'produto') {
            $dados += ['codDeBarra' => '', 'unidade' => 'UN', 'precoCompra' => 0, 'precoVenda' => 0, 'estoque' => 0, 'estoqueMinimo' => 0, 'saida' => 1, 'entrada' => 1];
        } else {
            $dados += ['descricao' => '', 'preco' => 0];
        }

        if (! $this->db->insert($t['tabela'], $dados)) {
            return [false, "Não foi possível cadastrar o {$t['rotulo']}."];
        }
        $id = (int) $this->db->insert_id();

        return [true, ['criado' => true, 'id' => $id, 'registro' => $this->buscar($tipo, $id)]];
    }

    public function editar(string $tipo, int $id, array $campos): array
    {
        $t = self::TIPOS[$tipo];
        $atual = $this->buscar($tipo, $id);
        if ($atual === null || ($tipo === 'fornecedor' && empty($atual->fornecedor))) {
            return [false, "{$t['rotulo']} não encontrado."];
        }

        [$dados, $erro] = $this->preparar($tipo, $campos);
        if ($erro !== null) {
            return [false, $erro];
        }
        if ($dados === []) {
            return [false, 'Informe pelo menos um campo para alterar.'];
        }
        if (array_key_exists($t['nome'], $dados) && $dados[$t['nome']] === '') {
            return [false, $tipo === 'produto' ? 'A descrição não pode ficar vazia.' : 'O nome não pode ficar vazio.'];
        }

        // Cliente e fornecedor podem ter homônimos já cadastrados: na edição só documento e e-mail barram.
        $conferir = $t['tabela'] === 'clientes' ? array_diff_key($dados, ['nomeCliente' => true]) : $dados;
        [$existente, $motivo] = $this->duplicado($tipo, $conferir, $id);
        if ($existente !== null) {
            return [false, "Outro cadastro (id {$existente->{$t['id']}}) já usa {$motivo}."];
        }

        if ($t['tabela'] === 'clientes' && ($dados['documento'] ?? '') !== '') {
            $dados['pessoa_fisica'] = strlen($this->soDocumento($dados['documento'])) === 11 ? 1 : 0;
        }

        $this->db->trans_start();
        if ($tipo === 'produto' && array_key_exists('precoVenda', $dados)) {
            $this->fixarPrecoNasOs('produtos_os', 'produtos_id', $id, (float) $atual->precoVenda, (float) $dados['precoVenda']);
        }
        if ($tipo === 'servico' && array_key_exists('preco', $dados)) {
            $this->fixarPrecoNasOs('servicos_os', 'servicos_id', $id, (float) $atual->preco, (float) $dados['preco']);
        }
        $this->db->where($t['id'], $id)->update($t['tabela'], $dados);
        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            return [false, "Não foi possível editar o {$t['rotulo']}."];
        }

        return [true, ['id' => $id, 'registro' => $this->buscar($tipo, $id)]];
    }

    private function buscar(string $tipo, int $id): ?object
    {
        $t = self::TIPOS[$tipo];

        return $this->db->where($t['id'], $id)->get($t['tabela'], 1)->row() ?: null;
    }

    /**
     * Item sem preço próprio (0 ou vazio) mostra o do cadastro. Antes de o
     * cadastro mudar, o preço antigo é gravado nele, para a OS não mudar junto.
     */
    private function fixarPrecoNasOs(string $tabela, string $coluna, int $id, float $antigo, float $novo): void
    {
        if ($antigo === $novo || $antigo <= 0) {
            return;
        }
        $this->db->where($coluna, $id)
            ->group_start()->where('preco', null)->or_where('preco', 0)->group_end()
            ->update($tabela, ['preco' => $antigo]);
    }

    /**
     * Limpa e valida os campos enviados e traduz os nomes para as colunas.
     *
     * @return array{0: array, 1: ?string} dados e erro
     */
    private function preparar(string $tipo, array $campos): array
    {
        $dados = array_map(static fn ($v) => is_string($v) ? trim($v) : $v, $campos);
        if (self::TIPOS[$tipo]['tabela'] !== 'clientes') {
            return [$dados, null];
        }

        if (array_key_exists('nome', $dados)) {
            $dados['nomeCliente'] = $dados['nome'];
            unset($dados['nome']);
        }
        if (($dados['documento'] ?? '') !== '') {
            $documento = $this->soDocumento($dados['documento']);
            if (! verific_cpf_cnpj($dados['documento']) || ! in_array(strlen($documento), [11, 14], true)) {
                return [[], 'O campo CPF ou CNPJ não é válido.'];
            }
            // Mesmo formato que o painel grava.
            $dados['documento'] = strlen($documento) === 11
                ? vsprintf('%s.%s.%s-%s', [substr($documento, 0, 3), substr($documento, 3, 3), substr($documento, 6, 3), substr($documento, 9)])
                : vsprintf('%s.%s.%s/%s-%s', [substr($documento, 0, 2), substr($documento, 2, 3), substr($documento, 5, 3), substr($documento, 8, 4), substr($documento, 12)]);
        }
        if (($dados['email'] ?? '') !== '' && ! filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
            return [[], 'Informe um e-mail válido.'];
        }
        if (($dados['estado'] ?? '') !== '') {
            $dados['estado'] = strtoupper($dados['estado']);
            if (! array_key_exists($dados['estado'], ufsDoBrasil())) {
                return [[], 'Informe o estado com a sigla (UF), por exemplo AM.'];
            }
        }

        return [$dados, null];
    }

    private function soDocumento(string $documento): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $documento));
    }

    /**
     * Outro cadastro com o mesmo documento, e-mail, código de barras ou nome.
     *
     * @return array{0: ?object, 1: ?string} registro e o que coincidiu
     */
    private function duplicado(string $tipo, array $dados, ?int $ignorarId = null): array
    {
        $t = self::TIPOS[$tipo];
        $minusculo = static fn (string $v): string => mb_strtolower($v);
        $checagens = match ($t['tabela']) {
            'clientes' => [
                ["UPPER(REPLACE(REPLACE(REPLACE(REPLACE(documento, '.', ''), '-', ''), '/', ''), ' ', ''))", $this->soDocumento($dados['documento'] ?? ''), 'este CPF/CNPJ'],
                ['LOWER(TRIM(email))', $minusculo($dados['email'] ?? ''), 'este e-mail'],
                ['LOWER(TRIM(nomeCliente))', $minusculo($dados['nomeCliente'] ?? ''), 'este nome'],
            ],
            'produtos' => [
                ['LOWER(TRIM(codDeBarra))', ($dados['codDeBarra'] ?? '') === '0' ? '' : $minusculo($dados['codDeBarra'] ?? ''), 'este código de barras'],
                ['LOWER(TRIM(descricao))', $minusculo($dados['descricao'] ?? ''), 'esta descrição'],
            ],
            default => [
                ['LOWER(TRIM(nome))', $minusculo($dados['nome'] ?? ''), 'este nome'],
            ],
        };

        foreach ($checagens as [$coluna, $valor, $motivo]) {
            if ($valor === '') {
                continue;
            }
            $this->db->where($coluna . ' = ' . $this->db->escape($valor), null, false);
            if ($ignorarId !== null) {
                $this->db->where($t['id'] . ' !=', $ignorarId);
            }
            $linha = $this->db->order_by($t['id'], 'asc')->get($t['tabela'], 1)->row();
            if ($linha) {
                return [$linha, $motivo];
            }
        }

        return [null, null];
    }
}
