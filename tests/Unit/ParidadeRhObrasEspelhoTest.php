<?php

/**
 * Paridade com o fork: o espelho de ponto marca a batida sem GPS e explica o
 * local da batida. Renderiza a view de verdade.
 */
final class ParidadeRhObrasEspelhoTest extends MaposTestCase
{
    private function renderizar(array $batidas): string
    {
        foreach (['rh_ui_helper', 'js_helper'] as $h) {
            require_once APPPATH . "helpers/{$h}.php";
        }
        $ctx = new class() {
            public object $rh_calculo;

            public object $permission;

            public object $session;

            public object $load;

            public function __construct()
            {
                $this->rh_calculo = new class() {
                    public function minParaHoras($m)
                    {
                        return sprintf('%02d:%02d', intdiv((int) $m, 60), (int) $m % 60);
                    }
                };
                $this->permission = new class() {
                    public function checkPermission($a, $b)
                    {
                        return false;
                    }
                };
                $this->session = new class() {
                    public function userdata($k)
                    {
                        return null;
                    }
                };
                $this->load = new class($this) {
                    public function __construct(private object $ctx)
                    {
                    }

                    public function view($v, $d = [])
                    {
                        if (str_starts_with($v, 'rh/partes/')) {
                            (function () use ($v, $d) {
                                extract($d);
                                include APPPATH . 'views/' . $v . '.php';
                            })->call($this->ctx);
                        }
                    }
                };
            }

            public function renderizar(array $d): string
            {
                $f = function () use ($d) {
                    extract($d);
                    ob_start();
                    include APPPATH . 'views/rh/espelho.php';

                    return (string) ob_get_clean();
                };

                return $f->call($this);
            }
        };
        $linha = ['data' => '2026-12-02', 'dia_semana' => 3, 'eh_util' => true, 'batidas' => $batidas, 'calc' => ['trabalhado' => 0, 'extra50' => 0, 'extra100' => 0, 'falta' => 0, 'saldo' => 0]];

        return $ctx->renderizar(['colaborador' => (object) ['id' => 3, 'nome' => 'Maria <b>X</b>'], 'competencia' => '2026-12', 'linhas' => [$linha], 'totais' => [], 'ponto_inicio' => '2026-01-01']);
    }

    public function testBatidaSemGpsEMarcadaEComGpsTemLinkDoLocal(): void
    {
        $html = $this->renderizar([
            (object) ['tipo' => 'entrada', 'data_hora' => '2026-12-02 08:00:00', 'latitude' => null, 'longitude' => null, 'os_id' => null],
            (object) ['tipo' => 'saida', 'data_hora' => '2026-12-02 17:00:00', 'latitude' => '-3.1', 'longitude' => '-60.0', 'os_id' => 5],
        ]);
        $this->assertStringContainsString('sem GPS', $html);
        $this->assertStringContainsString('Local da batida: lat -3.1', $html);
        $this->assertStringContainsString('Legenda:', $html);
        $this->assertStringContainsString('Maria &lt;b&gt;X&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>X</b>', $html);
    }
}
