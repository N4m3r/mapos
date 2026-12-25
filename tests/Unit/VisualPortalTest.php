<?php

require_once APPPATH . 'helpers/conecte_helper.php';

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
 * Estrutura da versão anterior no portal do cliente: menu lateral escuro com
 * "Painel" no alto do conteúdo, atalhos coloridos, cartões "widget-box" e a
 * ficha da conta em seções recolhíveis.
 */
final class VisualPortalTest extends MaposTestCase
{
    /** Renderiza uma view como o CI_Loader (variáveis compartilhadas com os load->view internos). */

    /** Renderiza uma view como o CI_Loader (variáveis compartilhadas com os load->view internos). */
    private function renderizar(string $view, array $variaveis): string
    {
        $carregador = new class($variaveis) {
            public object $load;

            public object $security;

            public object $config;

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
                $this->config = new class() {
                    public function item($nome)
                    {
                        return ['app_name' => 'Map-OS'][$nome] ?? null;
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


    private function tela(string $view, string $menu, array $dados, ?array $acao = null): string
    {
        return $this->renderizar('conecte/template', $dados + [
            'view' => $view,
            'menu' => conecteMenu($menu),
            'acao' => $acao,
            'flash' => [],
            'configuration' => ['app_name' => 'Map-OS', 'app_tema_modo' => 'claro'],
            'cliente_nome' => 'Ana <b>Souza</b>',
        ]);
    }

    public function testPainelTemAtalhosColoridosEWidgets(): void
    {
        $html = $this->tela('conecte/painel', 'painel', [
            'os' => [],
            'compras' => [],
            'resumo' => ['os_em_andamento' => 2, 'os' => 3, 'compras' => 1, 'cobrancas' => 0],
        ], ['label' => 'Adicionar', 'icon' => 'plus', 'variant' => 'success', 'href' => 'http://mapos.test/index.php/mine/adicionarOs']);

        $this->assertStringContainsString('aria-label="Áreas do portal"', $html);
        foreach (['mine/os', 'mine/compras', 'mine/cobrancas', 'mine/notas', 'mine/aprovacoes', 'mine/atendimentos', 'mine/conta'] as $rota) {
            $this->assertStringContainsString('href="http://mapos.test/index.php/' . $rota . '" class="flex min-h-28', $html, $rota);
        }
        $this->assertStringContainsString('Últimas Ordens de Serviço', $html);
        $this->assertStringContainsString('Últimas Compras', $html);
        $this->assertStringNotContainsString('>Painel</a>', $html, 'No próprio painel não há a trilha "Painel".');
        $this->assertStringNotContainsString('Ana <b>', $html);
    }

    public function testTelaInternaTemTrilhaPainelEWidgetBox(): void
    {
        $html = $this->tela('conecte/notas', 'notas', ['results' => []]);

        $this->assertStringContainsString('Painel</a>', $html, 'Trilha "Painel" no alto do conteúdo.');
        $this->assertStringContainsString('<span class="truncate">Notas Fiscais</span>', $html);
        $this->assertStringContainsString('Notas Fiscais</h2>', $html, 'Cartão com o título da lista.');
        $this->assertStringContainsString('bg-surface-subtle', $html);
        $this->assertStringContainsString('Nenhuma nota fiscal', $html);
    }

    public function testContaTemSecoesRecolhiveis(): void
    {
        $cliente = (object) [
            'nomeCliente' => 'Ana', 'documento' => '529.982.247-25', 'contato' => 'Ana', 'dataCadastro' => '2026-01-02',
            'email' => 'ana@x.com', 'celular' => '', 'telefone' => '',
            'rua' => 'Rua A', 'numero' => '1', 'complemento' => '', 'bairro' => 'Centro', 'cidade' => 'SP', 'estado' => 'SP', 'cep' => '01000-000',
        ];
        $html = $this->tela('conecte/conta', 'conta', ['cliente' => $cliente]);

        $this->assertSame(3, substr_count($html, '<details class="group'), 'Identificação, Contato e Endereço.');
        $this->assertSame(1, substr_count($html, '<details class="group overflow-hidden rounded-md border border-border bg-surface" open>'), 'A primeira seção abre.');
        $this->assertStringContainsString('Meus Dados', $html);
        $this->assertStringContainsString('mine/editarDados', $html);
    }
}
