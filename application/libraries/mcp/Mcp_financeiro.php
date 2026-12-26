<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ferramentas do MCP para lançamentos e cobranças, com as mesmas regras da tela
 * (financeiro_helper). Usado pelo McpController.
 */
trait Mcp_financeiro
{
    private function chamarFinanceiro(string $nome, array $a): bool
    {
        $id = $a['id'] ?? 0;
        switch ($nome) {
            case 'listar_lancamentos':
                $this->exigir('vLancamento');
                $this->carregarFinanceiro();
                $hoje = date('Y-m-d');
                $filtros = array_filter([
                    'pesquisa' => $a['busca'] ?? null,
                    'tipo' => $a['tipo'] ?? null,
                    'status' => $a['status'] ?? null,
                    'de' => isset($a['de']) ? $this->dataIso($a['de']) : null,
                    'ate' => isset($a['ate']) ? $this->dataIso($a['ate']) : null,
                ]);
                $this->devolver([
                    'lancamentos' => $this->financeiro_model->listar($filtros, 20, 20 * ($a['pagina'] ?? 0), $hoje),
                    'totais' => $this->financeiro_model->totais($filtros, $hoje),
                ]);
                // no break
            case 'ver_lancamento':
                $this->exigir('vLancamento');
                $this->devolver($this->lancamentoExistente($id));
                // no break
            case 'criar_lancamento':
                $this->criarLancamento($a);
                // no break
            case 'editar_lancamento':
            case 'baixar_lancamento':
                $this->editarLancamento($id, $nome === 'baixar_lancamento' ? ['pago' => true] + $a : $a);
                // no break
            case 'excluir_lancamento':
                $this->exigir('dLancamento');
                $this->lancamentoExistente($id);
                if (! $this->financeiro_model->excluir($id, $this->idDoUsuario())) {
                    $this->falhar('Não foi possível excluir o lançamento.');
                }
                $this->log_app('Excluiu um lançamento pelo MCP. ID: ' . $id);
                $this->devolver(['id' => $id, 'excluido' => true]);
                // no break
            case 'listar_cobrancas':
                $this->exigir('vCobranca');
                $this->load->model('cobrancas_model');
                $this->devolver($this->cobrancas_model->listar(array_filter(['pesquisa' => $a['busca'] ?? null]), 20, 20 * ($a['pagina'] ?? 0)));
                // no break
            case 'ver_cobranca':
                $this->exigir('vCobranca');
                $this->load->model('cobrancas_model');
                $this->devolver($this->cobrancas_model->getById($id) ?: $this->falhar('Cobrança não encontrada.', 404));
        }

        return false;
    }

    private function carregarFinanceiro(): void
    {
        $this->load->helper(['status', 'financeiro']);
        $this->load->model('financeiro_model');
    }

    private function lancamentoExistente(int $id): object
    {
        $this->carregarFinanceiro();

        return $this->financeiro_model->getLancamento($id) ?: $this->falhar('Lançamento não encontrado.', 404);
    }

    private function dinheiroBr(float $valor): string
    {
        return number_format($valor, 2, ',', '.');
    }

    /** Argumentos da ferramenta no formato do formulário da tela, por cima de $base. */
    private function formularioDoLancamento(array $a, array $base): array
    {
        foreach (['tipo', 'descricao', 'cliente_fornecedor', 'observacoes'] as $campo) {
            if (isset($a[$campo])) {
                $base[$campo] = $a[$campo];
            }
        }
        foreach (['valor', 'desconto', 'entrada'] as $campo) {
            if (isset($a[$campo])) {
                $base[$campo] = $this->dinheiroBr($a[$campo]);
            }
        }
        foreach (['data_vencimento', 'data_pagamento', 'data_entrada'] as $campo) {
            if (isset($a[$campo])) {
                $base[$campo] = $this->dataIso($a[$campo]);
            }
        }
        if (isset($a['forma_pagamento'])) {
            $base['forma_pgto'] = $a['forma_pagamento'];
        }
        if (isset($a['pago'])) {
            $base['baixado'] = $a['pago'] ? '1' : '0';
        }
        if (($base['baixado'] ?? '0') === '1' && ($base['data_pagamento'] ?? '') === '') {
            $base['data_pagamento'] = date('Y-m-d');
        }

        return $base;
    }

    private function validarLancamento(array $post, ?int $idCliente, ?string $pagamentoAtual): array
    {
        [$dados, $erros] = financeiroLancamentoDoFormulario(
            $post,
            ['hoje' => date('Y-m-d'), 'controle_baixa' => $this->getConfig('control_baixa') == '1', 'pagamento_atual' => $pagamentoAtual],
            $idCliente ? $this->financeiro_model->getCliente($idCliente) : null
        );

        return [$dados, $erros];
    }

    private function criarLancamento(array $a): void
    {
        $this->exigir('aLancamento');
        $this->carregarFinanceiro();

        $post = $this->formularioDoLancamento($a, ['parcelas' => (string) ($a['parcelas'] ?? 1)]);
        [$dados, $erros] = $this->validarLancamento($post, $a['clientes_id'] ?? null, null);
        [$parcelamento, $errosParcelas] = financeiroParcelamentoDoFormulario($post, $dados);
        $erros += $errosParcelas;
        if ($erros !== []) {
            $this->falhar(implode(' ', $erros));
        }
        $dados['usuarios_id'] = $this->idDoUsuario();

        if ($parcelamento['parcelas'] > 1) {
            $linhas = financeiroLinhasDoParcelamento($dados, $parcelamento, $dados['usuarios_id']);
            $resultado = $this->financeiro_model->adicionarVarios($linhas) ? ['lancamentos_criados' => count($linhas)] : null;
        } else {
            $id = $this->financeiro_model->adicionar($dados);
            $resultado = $id !== null ? ['id' => $id] : null;
        }
        if ($resultado === null) {
            $this->falhar('Não foi possível salvar o lançamento.');
        }
        $this->log_app('Adicionou um lançamento pelo MCP.');
        $this->devolver($resultado);
    }

    private function editarLancamento(int $id, array $a): void
    {
        $this->exigir('eLancamento');
        $atual = $this->lancamentoExistente($id);

        $post = $this->formularioDoLancamento($a, [
            'tipo' => (string) $atual->tipo,
            'descricao' => (string) $atual->descricao,
            'cliente_fornecedor' => (string) $atual->cliente_fornecedor,
            'valor' => $this->dinheiroBr((float) $atual->valor),
            'desconto' => (float) $atual->desconto > 0 ? $this->dinheiroBr((float) $atual->desconto) : '',
            'data_vencimento' => substr((string) $atual->data_vencimento, 0, 10),
            'data_pagamento' => substr((string) $atual->data_pagamento, 0, 10),
            'baixado' => (int) $atual->baixado === 1 ? '1' : '0',
            'forma_pgto' => (string) $atual->forma_pgto,
            'observacoes' => (string) $atual->observacoes,
        ]);
        $idCliente = $a['clientes_id'] ?? (int) $atual->clientes_id;
        [$dados, $erros] = $this->validarLancamento($post, $idCliente ?: null, substr((string) $atual->data_pagamento, 0, 10) ?: null);
        if ($erros !== []) {
            $this->falhar(implode(' ', $erros));
        }
        $dados['usuarios_id'] = $this->idDoUsuario();

        if (! $this->financeiro_model->atualizar($id, $dados)) {
            $this->falhar('Não foi possível salvar o lançamento.');
        }
        $this->log_app('Alterou um lançamento pelo MCP. ID: ' . $id);
        $this->devolver($this->financeiro_model->getLancamento($id));
    }
}
