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

/**
 * Defeitos visuais achados ao subir o sistema e comparar com a versão anterior:
 * o selo de status sumia na lista de OS (só ficava o lápis) e a coluna Ações das
 * listas largas ficava cortada à direita.
 */
foreach (['os', 'status', 'tipo_servico', 'escape', 'componente', 'icone', 'listagem'] as $h) {
    if (is_file(APPPATH . "helpers/{$h}_helper.php")) {
        require_once APPPATH . "helpers/{$h}_helper.php";
    }
}

final class DefeitosVisuaisListasTest extends MaposTestCase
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

            public function helper($nome)
            {
                $arquivo = APPPATH . 'helpers/' . $nome . '_helper.php';
                if (is_file($arquivo)) {
                    require_once $arquivo;
                }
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

    private function os(int $id, string $status): object
    {
        return (object) [
            'idOs' => $id, 'dataInicial' => '2026-12-01', 'dataFinal' => '2026-12-05', 'status' => $status, 'nomeCliente' => 'Cliente ' . $id,
            'clientes_id' => 1, 'descricaoProduto' => 'Equipamento', 'responsavel' => 'Ana', 'garantia' => '0', 'garantias_id' => null,
            'valorTotal' => 100.0, 'valor_desconto' => 0.0, 'desconto' => 0, 'total' => 100.0, 'faturado' => 0, 'chamado_id' => null,
            'totalProdutos' => 60.0, 'totalServicos' => 40.0, 'tipo_servico' => null, 'celular_cliente' => '', 'telefone_cliente' => '', 'tecnico_responsavel' => null,
        ];
    }

    private function listaDeOs(array $linhas): string
    {
        return $this->renderizar('os/os', [
            'results' => $linhas, 'filtros' => [], 'total' => count($linhas), 'status_ocultos' => false, 'controle_editos' => false,
            'paginacao' => ['total_pages' => 1, 'current' => 1, 'url' => 'http://mapos.test/index.php/os/gerenciar/{offset}', 'per_page' => 10],
            'pode' => ['adicionar' => true, 'editar' => true, 'excluir' => true, 'ver' => true, 'duplicar' => true, 'nfe' => true, 'central' => true],
            'projetosFiltro' => [], 'vinculosPorOs' => [], 'statusRapidos' => ['Aberto', 'Em Andamento'], 'texto_de_notificacao' => 'Olá',
        ]);
    }

    public function testStatusDeFluxoMostraOSeloEOAtalhoParaTrocar(): void
    {
        $html = $this->listaDeOs([$this->os(1, 'Aberto')]);

        $this->assertStringContainsString('Aberto</span>', $html, 'o selo com o nome do status tem de aparecer');
        $this->assertStringContainsString('data-modal-abrir="status-rapido"', $html, 'e o lápis continua levando à troca rápida');
    }

    public function testStatusTerminalMostraSoOSelo(): void
    {
        $html = $this->listaDeOs([$this->os(2, 'Faturado')]);

        $this->assertStringContainsString('Faturado</span>', $html);
        $this->assertStringNotContainsString('data-valor-atual="Faturado"', $html);
    }

    public function testColunaDeAcoesFicaFixaNaDireita(): void
    {
        $html = $this->listaDeOs([$this->os(1, 'Aberto')]);

        $this->assertMatchesRegularExpression('/<th[^>]*sm:sticky[^>]*sm:right-0[^>]*>Ações<\/th>/', $html);
        $this->assertSame(1, preg_match_all('/<td[^>]*data-label="Ações"[^>]*sm:sticky[^>]*sm:right-0/', $html), 'a célula de ações da linha também');
        $this->assertDoesNotMatchRegularExpression('/<th[^>]*sm:sticky[^>]*>Cliente<\/th>/', $html, 'só a coluna marcada fica fixa');
    }
}
