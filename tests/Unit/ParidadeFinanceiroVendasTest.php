<?php

require_once APPPATH . 'models/Financeiro_model.php';

if (! function_exists('base_url')) {
    function base_url($uri = '')
    {
        return 'http://mapos.test/' . ltrim((string) $uri, '/');
    }
}

if (! function_exists('site_url')) {
    function site_url($uri = '')
    {
        return 'http://mapos.test/index.php/' . ltrim((string) $uri, '/');
    }
}

if (! function_exists('current_url')) {
    function current_url()
    {
        return 'http://mapos.test/index.php/financeiro/lancamentos';
    }
}

/**
 * Paridade com o fork anterior: o que as telas de lançamentos e de vendas
 * mostravam e a v5 tinha perdido (totais com e sem desconto, colunas da lista
 * de vendas, impressões e dados do vendedor).
 */
final class ParidadeFinanceiroVendasTest extends MaposTestCase
{
    private function renderizar(string $view, array $variaveis): string
    {
        $carregador = new class($variaveis) {
            public object $load;

            public object $security;

            public function __construct(private array $variaveis)
            {
                $this->load = $this;
                $this->security = new class() {
                    public function get_csrf_token_name()
                    {
                        return 'MAPOS_TOKEN';
                    }

                    public function get_csrf_hash()
                    {
                        return 'hash-csrf';
                    }
                };
            }

            public function view(string $nome, array $mais = [], bool $retornar = false)
            {
                $this->variaveis = array_merge($this->variaveis, $mais);
                $arquivo = APPPATH . 'views' . DIRECTORY_SEPARATOR . $nome . '.php';
                $html = (function () use ($arquivo) {
                    extract($this->variaveis);
                    ob_start();

                    try {
                        include $arquivo;
                    } catch (Throwable $erro) {
                        ob_end_clean();

                        throw $erro;
                    }

                    return (string) ob_get_clean();
                })();

                if ($retornar) {
                    return $html;
                }

                echo $html;
            }
        };

        return $carregador->view($view, [], true);
    }

    public function testVisaoGeralTrazDescontosPorSituacaoESemDesconto(): void
    {
        $this->db->query('CREATE TABLE lancamentos (idLancamentos INTEGER PRIMARY KEY AUTOINCREMENT, descricao TEXT, valor REAL NOT NULL DEFAULT 0, data_vencimento TEXT NOT NULL,
            data_pagamento TEXT, baixado INTEGER DEFAULT 0, cliente_fornecedor TEXT, forma_pgto TEXT, tipo TEXT, clientes_id INTEGER, observacoes TEXT, usuarios_id INTEGER,
            desconto REAL DEFAULT 0, valor_desconto REAL DEFAULT 0, tipo_desconto TEXT)');
        // descricao, valor, vencimento, baixado, tipo, desconto, valor_desconto
        $linhas = [
            ['Venda', 1000, '2026-10-01', 1, 'receita', 250, 750],
            ['Aluguel', 2000, '2026-10-05', 0, 'despesa', 0, 0],
            ['Peças', 300, '2026-10-14', 0, 'receita', 0, 300],
            ['Internet', 150, '2026-10-20', 1, 'despesa', 50, 0],
            ['Antigo', 500, '2026-09-10', 0, 'receita', 60, 440],
        ];
        foreach ($linhas as $l) {
            $this->db->query('INSERT INTO lancamentos (descricao, valor, data_vencimento, baixado, tipo, desconto, valor_desconto, usuarios_id) VALUES (?, ?, ?, ?, ?, ?, ?, 1)', $l);
        }
        $model = $this->makeInstance(Financeiro_model::class);
        $this->setPrivateProperty($model, 'db', $this->db);

        $geral = $model->visaoGeral();

        $this->assertSame(750.0, $geral['receitas_pagas']);
        $this->assertSame(100.0, $geral['despesas_pagas']);
        $this->assertSame(300.0, $geral['descontos_pagos'], '250 da receita e 50 da despesa, ambas baixadas.');
        $this->assertSame(60.0, $geral['descontos_pendentes']);
        $this->assertSame(1800.0, $geral['receitas_sem_desconto']);
        $this->assertSame(2150.0, $geral['despesas_sem_desconto']);
        $this->assertSame(360.0, $geral['descontos']);
    }

    public function testLancamentosMostraOsTotaisDoFork(): void
    {
        $html = $this->renderizar('financeiro/lancamentos', [
            'hoje' => '2026-10-14',
            'filtros' => ['periodo' => 'personalizado', 'de' => '2026-10-01', 'ate' => '2026-10-31'],
            'total' => 0,
            'results' => [],
            'totais' => ['receitas' => 0.0, 'despesas' => 0.0, 'receitas_pagas' => 0.0, 'despesas_pagas' => 0.0, 'receitas_pendentes' => 0.0,
                'despesas_pendentes' => 0.0, 'receitas_vencidas' => 0.0, 'despesas_vencidas' => 0.0, 'vencidos' => 0.0],
            'visao_geral' => ['saldo_realizado' => 650.0, 'a_receber' => 740.0, 'a_pagar' => 2000.0, 'descontos' => 360.0,
                'receitas_pagas' => 750.0, 'despesas_pagas' => 100.0, 'descontos_pagos' => 300.0, 'descontos_pendentes' => 60.0,
                'receitas_sem_desconto' => 1800.0, 'despesas_sem_desconto' => 2150.0],
            'paginacao' => ['total_pages' => 1, 'current' => 1, 'url' => 'http://mapos.test/index.php/financeiro/lancamentos/{offset}', 'per_page' => 10],
            'pode' => ['adicionar' => true, 'editar' => true, 'excluir' => true, 'ver_cliente' => true],
        ]);

        foreach (['Receitas sem desconto', 'Despesas sem desconto', 'Descontos em lançamentos pagos', 'Descontos em lançamentos pendentes', 'Saldo pendente', 'Receitas pagas', 'Despesas pagas'] as $rotulo) {
            $this->assertStringContainsString($rotulo, $html);
        }
        $this->assertStringContainsString('R$ 1.800,00', $html);
        $this->assertStringContainsString('R$ 2.150,00', $html);
        $this->assertStringContainsString('R$ 300,00', $html);
        $this->assertStringContainsString('R$ 60,00', $html);
        $this->assertStringNotContainsString('-R$ 1.260,00', $html);
        $this->assertStringContainsString('R$ -1.260,00', $html, 'Saldo pendente: 740 a receber menos 2.000 a pagar.');
    }

    private function venda(array $mudancas = []): object
    {
        return (object) ($mudancas + [
            'idVendas' => 9, 'dataVenda' => '2026-10-01', 'status' => 'Faturado', 'faturado' => 1, 'garantia' => '90', 'desconto' => 30.0,
            'valor_desconto' => 270.0, 'valorTotal' => 270.0, 'clientes_id' => 3, 'usuarios_id' => 1, 'nomeCliente' => 'Ana <b>Souza</b>',
            'vendedor' => 'Vendedor <i>X</i>', 'totalItens' => 300.0, 'total' => 270.0,
        ]);
    }

    public function testListaDeVendasTemColunasDeValorDescontoFaturadoEImpressoes(): void
    {
        $html = $this->renderizar('vendas/vendas', [
            'filtros' => [],
            'total' => 1,
            'results' => [$this->venda(), $this->venda(['idVendas' => 10, 'faturado' => 0, 'status' => 'Aberto', 'valor_desconto' => 0.0, 'valorTotal' => 0.0, 'totalItens' => 100.0, 'total' => 100.0])],
            'paginacao' => ['total_pages' => 1, 'current' => 1, 'url' => 'http://mapos.test/index.php/vendas/gerenciar/{offset}', 'per_page' => 10],
            'pode' => ['adicionar' => true, 'editar' => true, 'excluir' => true, 'nfe' => true],
            'controle_edicao' => false,
        ]);

        foreach (['Valor total', 'Desconto', 'Valor com desconto', 'V. T. (faturado)', 'Faturado'] as $coluna) {
            $this->assertStringContainsString($coluna, $html);
        }
        $this->assertStringContainsString('R$ 300,00', $html, 'Soma dos itens.');
        $this->assertStringContainsString('R$ 30,00', $html, 'Desconto = itens menos valor com desconto.');
        $this->assertStringContainsString('R$ 270,00', $html);
        $this->assertStringContainsString('vendas/imprimir/9', $html);
        $this->assertStringContainsString('vendas/imprimirTermica/9', $html);
        $this->assertStringContainsString('vendas/imprimirTermica/10', $html);
        $this->assertStringContainsString('Ana &lt;b&gt;Souza', $html);
        $this->assertStringNotContainsString('<b>Souza', $html);
    }

    public function testVisualizacaoDaVendaMostraVendedorComContatoEEnderecoDoCliente(): void
    {
        $html = $this->renderizar('vendas/visualizar', [
            'venda' => (object) [
                'idVendas' => 9, 'faturado' => 0, 'status' => 'Aberto', 'nomeCliente' => 'Ana', 'nome' => 'Vendedor',
                'clientes_id' => 3, 'celular' => '11999998888', 'telefone' => '', 'email' => 'ana@example.com', 'dataVenda' => '2026-10-01', 'garantia' => '90',
                'observacoes' => '', 'observacoes_cliente' => '', 'rua' => 'Rua A', 'numero' => '10', 'bairro' => 'Centro', 'cidade' => 'Lins', 'estado' => 'SP', 'cep' => '16400-000',
                'contato_cliente' => 'Joana', 'telefone_usuario' => '1133334444', 'email_usuario' => 'vendedor@<x>.com',
            ],
            'totais' => osTotais(300.0, 0.0, 300, null, 0),
            'produtos' => [],
            'cobranca' => null,
            'emitente' => (object) ['nome' => 'Loja'],
            'whatsapp' => null,
            'pix' => null,
            'garantia_ate' => '2026-12-30',
            'controle_estoque' => true,
            'gateways' => [],
            'pode' => ['editar' => false, 'itens' => false, 'faturar' => false, 'excluir' => false, 'cobrar' => false, 'ver_cobranca' => false, 'ver_cliente' => false],
        ]);

        $this->assertStringContainsString('Telefone do vendedor', $html);
        $this->assertStringContainsString('1133334444', $html);
        $this->assertStringContainsString('E-mail do vendedor', $html);
        $this->assertStringContainsString('vendedor@&lt;x&gt;.com', $html);
        $this->assertStringContainsString('Rua A, 10, Centro - Lins - SP - CEP 16400-000', $html);
        $this->assertStringContainsString('Joana', $html);
    }
}
