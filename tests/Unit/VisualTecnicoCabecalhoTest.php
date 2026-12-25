<?php

/**
 * Botões de campo (button xl + block) e molduras da Área do Técnico:
 * renderiza as parciais de verdade, com valores maliciosos.
 */
final class VisualTecnicoCabecalhoTest extends MaposTestCase
{
    private function renderizar(string $view, array $dados): string
    {
        $contexto = new class() {
            public object $load;

            public function __construct()
            {
                $this->load = new class($this) {
                    public function __construct(private object $ctx)
                    {
                    }

                    public function view(string $v, array $d = []): void
                    {
                        $ctx = $this->ctx;
                        (function () use ($v, $d) {
                            extract($d);
                            include APPPATH . 'views/' . $v . '.php';
                        })->call($ctx);
                    }
                };
            }
        };
        ob_start();
        $contexto->load->view($view, $dados);

        return (string) ob_get_clean();
    }

    public function testBotaoXlBlockDaBaseServeAsTelasDeCampo(): void
    {
        $html = component('button', ['label' => 'Cheguei <b>', 'icon' => 'check', 'variant' => 'success', 'size' => 'xl', 'block' => true, 'attrs' => ['id' => 'btn-iniciar-atendimento']]);

        $this->assertStringContainsString('id="btn-iniciar-atendimento"', (string) $html);
        $this->assertStringContainsString('bg-act-success', (string) $html);
        $this->assertStringContainsString('w-full', (string) $html);
        $this->assertStringContainsString('Cheguei &lt;b&gt;', (string) $html);
    }

    public function testTelasDeCampoNaoUsamMaisOWrapperRemovido(): void
    {
        foreach (['tecnico/dashboard', 'tecnico/minhas_os', 'tecnico/visualizar_os', 'colaborador/dashboard', 'ponto/registrar'] as $view) {
            $fonte = (string) file_get_contents(APPPATH . 'views/' . $view . '.php');
            $this->assertStringNotContainsString('botao-campo', $fonte, $view);
            $this->assertStringContainsString("'size' => 'xl'", $fonte, $view);
        }
    }

    public function testMoldurasDoTecnicoUsamOGradienteEATabbarComSair(): void
    {
        $topo = (string) file_get_contents(APPPATH . 'views/tecnico/_topo.php');
        $nav = (string) file_get_contents(APPPATH . 'views/tecnico/_nav.php');

        $this->assertStringContainsString('bg-brand-grad', $topo);
        $this->assertStringContainsString('tec-menu-btn', $topo);
        $this->assertStringContainsString("site_url('login/sair')", $nav);
    }
}
