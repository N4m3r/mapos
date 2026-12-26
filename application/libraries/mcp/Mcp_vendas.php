<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ferramentas do MCP para vendas e termos de garantia, com as mesmas regras da
 * tela (Vendas e Garantias): venda faturada ou cancelada não muda, cancelar
 * devolve o estoque e mexer nos itens tira o desconto.
 */
trait Mcp_vendas
{
    private function chamarVendas(string $nome, array $a): bool
    {
        $id = $a['id'] ?? 0;
        switch ($nome) {
            case 'listar_vendas':
                $this->exigir('vVenda');
                $this->carregarVendas();
                $this->devolver($this->vendas_model->listar(array_filter([
                    'pesquisa' => $a['busca'] ?? null,
                    'status' => $a['status'] ?? null,
                    'de' => isset($a['de']) ? $this->dataIso($a['de']) : null,
                    'ate' => isset($a['ate']) ? $this->dataIso($a['ate']) : null,
                ]), 20, 20 * ($a['pagina'] ?? 0)));
                // no break
            case 'ver_venda':
                $this->exigir('vVenda');
                $venda = $this->vendaExistente($id);
                $this->devolver(['venda' => $venda, 'produtos' => $this->vendas_model->getProdutos($id), 'totais' => $this->vendas_model->totais($venda)]);
                // no break
            case 'criar_venda':
                $this->exigir('aVenda');
                $this->gravarVenda(null, $a);
                // no break
            case 'editar_venda':
                $this->exigir('eVenda');
                $this->gravarVenda($this->vendaAlteravel($id), $a);
                // no break
            case 'adicionar_produto_venda':
                $this->adicionarProdutoVenda($id, $a);
                // no break
            case 'excluir_item_venda':
                $this->exigir('eVenda');
                $venda = $this->vendaAlteravel($id, true);
                $item = $this->vendas_model->getProdutoDaVenda($id, $a['item_id']) ?: $this->falhar('Produto não encontrado nesta venda.', 404);
                $this->vendas_model->delete('itens_de_vendas', 'idItens', $item->idItens);
                if ($this->getConfig('control_estoque')) {
                    $this->load->model('produtos_model');
                    $this->produtos_model->updateEstoque($item->produtos_id, $item->quantidade, '+', ['tipo' => 'api', 'referencia' => $id, 'usuario' => $this->idDoUsuario()]);
                }
                $this->vendas_model->zerarDesconto($id);
                $this->log_app('Removeu produto de uma venda pelo MCP. ID (venda): ' . $id);
                $this->devolver(['id' => $id, 'removido' => true, 'totais' => $this->vendas_model->totais($this->vendaExistente($id))]);
                // no break
            case 'faturar_venda':
                $this->faturarVenda($id, $a);
                // no break
            case 'excluir_venda':
                $this->excluirVenda($id);
                // no break
            case 'listar_garantias':
                $this->exigir('vGarantia');
                $this->load->model('garantias_model');
                $this->devolver($this->garantias_model->listar(array_filter(['pesquisa' => $a['busca'] ?? null]), 20, 20 * ($a['pagina'] ?? 0)));
                // no break
            case 'ver_garantia':
                $this->exigir('vGarantia');
                $this->devolver($this->garantiaExistente($id));
                // no break
            case 'criar_garantia':
                $this->exigir('aGarantia');
                $this->gravarGarantia(null, $a);
                // no break
            case 'editar_garantia':
                $this->exigir('eGarantia');
                $this->gravarGarantia($this->garantiaExistente($id), $a);
                // no break
            case 'excluir_garantia':
                $this->exigir('dGarantia');
                $this->garantiaExistente($id);
                $emUso = $this->garantias_model->osVinculadas($id);
                if ($emUso > 0) {
                    $this->falhar("Este termo é usado em {$emUso} OS e não pode ser excluído.");
                }
                $this->garantias_model->delete('garantias', 'idGarantias', $id);
                $this->log_app('Removeu uma garantia pelo MCP. ID: ' . $id);
                $this->devolver(['id' => $id, 'excluido' => true]);
        }

        return false;
    }

    private function carregarVendas(): void
    {
        $this->load->helper(['status', 'os', 'vendas']);
        $this->load->model('vendas_model');
        // Vendas_model::isEditable() lê a configuração daqui, como no painel.
        $this->data['configuration'] = ['control_edit_vendas' => $this->getConfig('control_edit_vendas')];
    }

    private function vendaExistente(int $id): object
    {
        $this->carregarVendas();

        return $this->vendas_model->getById($id) ?: $this->falhar('Venda não encontrada.', 404);
    }

    private function vendaAlteravel(int $id, bool $mexeNosItens = false): object
    {
        $venda = $this->vendaExistente($id);
        if (! $this->vendas_model->isEditable($id)) {
            $this->falhar('Esta venda está faturada ou cancelada e não pode mais ser alterada.', 403);
        }
        if ($mexeNosItens && $venda->status === 'Cancelado') {
            $this->falhar('Esta venda está cancelada: reabra a venda (status) para mexer nos produtos.', 403);
        }
        // getById junta o lançamento: o id da venda vem do parâmetro.
        $venda->idVendas = $id;

        return $venda;
    }

    private function movimentarEstoqueDaVenda(int $idVenda, string $operacao): void
    {
        if (! $this->getConfig('control_estoque')) {
            return;
        }
        $this->load->model('produtos_model');
        foreach ($this->vendas_model->getProdutos($idVenda) as $p) {
            $this->produtos_model->updateEstoque($p->produtos_id, $p->quantidade, $operacao, ['tipo' => 'api', 'referencia' => $idVenda, 'usuario' => $this->idDoUsuario()]);
        }
    }

    private function gravarVenda(?object $venda, array $a): void
    {
        $this->carregarVendas();
        $post = [
            'clientes_id' => (string) ($a['clientes_id'] ?? $venda->clientes_id ?? ''),
            'usuarios_id' => (string) ($a['usuarios_id'] ?? $venda->usuarios_id ?? $this->idDoUsuario()),
            'status' => (string) ($a['status'] ?? $venda->status ?? 'Orçamento'),
            'dataVenda' => isset($a['dataVenda']) ? $this->dataIso($a['dataVenda']) : substr((string) ($venda->dataVenda ?? date('Y-m-d')), 0, 10),
            'garantia' => (string) ($a['garantia'] ?? $venda->garantia ?? ''),
            'observacoes' => (string) ($a['observacoes'] ?? osTextoParaEdicao($venda->observacoes ?? null)),
            'observacoes_cliente' => (string) ($a['observacoes_cliente'] ?? osTextoParaEdicao($venda->observacoes_cliente ?? null)),
        ];
        [$dados, $erros] = vendaDadosDoFormulario($post);
        if ($erros === [] && ! $this->vendas_model->existe('clientes', 'idClientes', $dados['clientes_id'])) {
            $erros['cliente'] = 'Cliente não encontrado.';
        }
        if ($erros === [] && ! $this->vendas_model->existe('usuarios', 'idUsuarios', $dados['usuarios_id'], true)) {
            $erros['vendedor'] = 'Vendedor não encontrado ou inativo.';
        }
        if ($erros !== []) {
            $this->falhar(implode(' ', $erros));
        }

        if ($venda === null) {
            $id = $this->vendas_model->add('vendas', $dados + ['faturado' => 0], true);
            if (! is_numeric($id)) {
                $this->falhar('Não foi possível criar a venda.');
            }
            $id = (int) $id;
        } else {
            $id = (int) $venda->idVendas;
            $antes = strtolower((string) $venda->status);
            $depois = strtolower((string) $dados['status']);
            if ($depois === 'cancelado' && $antes !== 'cancelado') {
                $this->movimentarEstoqueDaVenda($id, '+');
            }
            if ($antes === 'cancelado' && $depois !== 'cancelado') {
                $this->movimentarEstoqueDaVenda($id, '-');
            }
            $this->vendas_model->edit('vendas', $dados, 'idVendas', $id);
        }
        $this->log_app(($venda === null ? 'Adicionou' : 'Alterou') . ' uma venda pelo MCP. ID: ' . $id);
        $this->devolver(['id' => $id, 'venda' => $this->vendas_model->getById($id)]);
    }

    private function adicionarProdutoVenda(int $id, array $a): void
    {
        $this->exigir('eVenda');
        $this->vendaAlteravel($id, true);
        $cadastro = $this->vendas_model->getProdutoCadastro($a['produto_id']);
        $controle = (bool) $this->getConfig('control_estoque');
        [$dados, $erros] = osItemDoFormulario(['quantidade' => (string) $a['quantidade'], 'preco' => $this->dinheiroBr($a['preco'])], 'produto', $cadastro, $controle);
        if ($erros !== []) {
            $this->falhar(implode(' ', $erros));
        }
        if (! $this->vendas_model->add('itens_de_vendas', $dados + ['vendas_id' => $id])) {
            $this->falhar('Não foi possível adicionar o produto.');
        }
        if ($controle) {
            $this->load->model('produtos_model');
            $this->produtos_model->updateEstoque($dados['produtos_id'], $dados['quantidade'], '-', ['tipo' => 'api', 'referencia' => $id, 'usuario' => $this->idDoUsuario()]);
        }
        $this->vendas_model->zerarDesconto($id);
        $this->log_app('Adicionou produto a uma venda pelo MCP. ID (venda): ' . $id);
        $this->devolver(['id' => $id, 'produtos' => $this->vendas_model->getProdutos($id), 'totais' => $this->vendas_model->totais($this->vendaExistente($id))]);
    }

    private function faturarVenda(int $id, array $a): void
    {
        $this->exigir('eVenda');
        $venda = $this->vendaAlteravel($id);
        if ((int) $venda->faturado === 1 || $venda->status === 'Cancelado') {
            $this->falhar('Esta venda já foi faturada ou está cancelada.', 422);
        }
        $totais = $this->vendas_model->totais($venda);
        $recebido = $a['recebido'] ?? false;
        [$lancamento, $erros] = vendaFaturaDoFormulario(array_filter([
            'descricao' => $a['descricao'] ?? "Fatura de Venda Nº: {$id}",
            'vencimento' => $this->dataIso($a['vencimento']),
            'formaPgto' => $a['forma_pagamento'],
            'recebido' => $recebido ? '1' : '0',
            'recebimento' => $recebido ? $this->dataIso($a['data_recebimento'] ?? $a['vencimento']) : null,
        ], static fn ($v): bool => $v !== null), $venda, $totais, $this->idDoUsuario());
        if ($erros !== []) {
            $this->falhar(implode(' ', $erros), 422);
        }

        $this->db->trans_start();
        $idLancamento = $this->vendas_model->add('lancamentos', $lancamento, true);
        if (! is_numeric($idLancamento)) {
            $this->db->trans_rollback();
            $this->falhar('Não foi possível criar o lançamento.');
        }
        $this->vendas_model->edit('vendas', [
            'faturado' => 1,
            'valorTotal' => $totais['bruto'],
            'valor_desconto' => $totais['total'],
            'lancamentos_id' => (int) $idLancamento,
            'status' => 'Faturado',
        ], 'idVendas', $id);
        $this->db->trans_complete();
        if ($this->db->trans_status() === false) {
            $this->falhar('Não foi possível faturar a venda.');
        }
        $this->log_app('Faturou uma venda pelo MCP. ID: ' . $id);
        $this->devolver(['id' => $id, 'idLancamento' => (int) $idLancamento, 'valor' => $totais['total']]);
    }

    private function excluirVenda(int $id): void
    {
        $this->exigir('dVenda');
        $venda = $this->vendaExistente($id);
        if (! $this->vendas_model->isEditable($id)) {
            $this->falhar('Venda faturada ou cancelada não pode ser excluída.', 403);
        }
        $comCobranca = $this->vendas_model->getByIdCobrancas($id);
        if ($comCobranca) {
            if ($comCobranca->status !== 'canceled') {
                $this->falhar('Existe uma cobrança associada a esta venda: cancele ou exclua a cobrança primeiro.');
            }
            $this->vendas_model->delete('cobrancas', 'vendas_id', $id);
        }
        if (strtolower((string) $venda->status) !== 'cancelado') {
            $this->movimentarEstoqueDaVenda($id, '+');
        }
        $this->vendas_model->delete('itens_de_vendas', 'vendas_id', $id);
        $this->vendas_model->delete('vendas', 'idVendas', $id);
        if ((int) $venda->faturado === 1) {
            $this->vendas_model->excluirFatura($id, isset($venda->lancamentos_id) ? (int) $venda->lancamentos_id : null);
        }
        $this->log_app('Removeu uma venda pelo MCP. ID: ' . $id);
        $this->devolver(['id' => $id, 'excluido' => true]);
    }

    private function garantiaExistente(int $id): object
    {
        $this->load->model('garantias_model');

        return $this->garantias_model->getById($id) ?: $this->falhar('Termo de garantia não encontrado.', 404);
    }

    private function gravarGarantia(?object $garantia, array $a): void
    {
        $this->load->helper('os');
        $this->load->model('garantias_model');
        $dados = [];
        if (isset($a['refGarantia'])) {
            $dados['refGarantia'] = trim($a['refGarantia']);
        }
        if (isset($a['textoGarantia'])) {
            if (trim($a['textoGarantia']) === '') {
                $this->falhar('Informe o texto do termo de garantia.');
            }
            $dados['textoGarantia'] = osTextoParaGravar($a['textoGarantia']);
        }

        if ($garantia === null) {
            $id = $this->garantias_model->add('garantias', $dados + ['refGarantia' => '', 'dataGarantia' => date('Y-m-d'), 'usuarios_id' => $this->idDoUsuario()], true);
            if (! is_numeric($id)) {
                $this->falhar('Não foi possível salvar o termo.');
            }
        } else {
            $id = (int) $garantia->idGarantias;
            if ($dados === []) {
                $this->falhar('Informe pelo menos um campo para alterar.');
            }
            $this->garantias_model->edit('garantias', $dados, 'idGarantias', $id);
        }
        $this->log_app(($garantia === null ? 'Adicionou' : 'Alterou') . ' uma garantia pelo MCP. ID: ' . $id);
        $this->devolver($this->garantias_model->getById((int) $id));
    }
}
