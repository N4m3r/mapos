<?php

use PHPUnit\Framework\TestCase;

if (! defined('BASEPATH')) {
    define('BASEPATH', __DIR__);
}
require_once APPPATH . 'helpers/status_helper.php';
require_once APPPATH . 'models/Sla_model.php';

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
 * Paridade com o fork nas telas de prazos (SLA) e do painel gerencial:
 * renderiza as views com dados de exemplo (inclusive com HTML malicioso) e
 * confere colunas, indicadores, selos e escape.
 */
final class ParidadeTecnicoViewsTest extends TestCase
{
    private function renderizar(string $view, array $variaveis): string
    {
        $carregador = new class($variaveis) {
            public object $load;

            public function __construct(private array $variaveis)
            {
                $this->load = $this;
            }

            private int $nivel = 0;

            public function view(string $nome, array $dados = [])
            {
                $arquivo = APPPATH . 'views/' . $nome . '.php';
                extract(array_merge($this->variaveis, $dados));
                ob_start();
                ++$this->nivel;
                include $arquivo;
                --$this->nivel;
                $saida = (string) ob_get_clean();
                if ($this->nivel > 0) {
                    echo $saida;

                    return null;
                }

                return $saida;
            }
        };

        return $carregador->view($view);
    }

    public function testPainelDeSlaTemIndicadoresColunasESelos(): void
    {
        $os = (object) [
            'idOs' => 12, 'nomeCliente' => '<b>Cliente</b>', 'status' => 'Aberto', 'prioridade' => 'Alta',
            'contrato' => 'Contrato X', 'contrato_codigo' => 'C1', 'tecnico' => 'Ana',
            'sla_resposta_prazo' => '2026-01-02 10:00:00', 'situacao_resposta' => 'cumprido',
            'sla_solucao_prazo' => '2026-01-03 10:00:00', 'situacao_solucao' => 'estourado',
            'proximo_prazo' => time() - 7200, 'situacao' => 'estourado',
        ];
        $html = $this->renderizar('sla/painel', [
            'disponivel' => true,
            'kpis' => ['abertas' => 5, 'estourado' => 2, 'risco' => 1, 'percentual_mes' => 80, 'cumpridas_mes' => 4, 'solucionadas_mes' => 5],
            'lista' => [$os],
            'filtros' => ['tecnico' => null, 'contrato' => null, 'prioridade' => null, 'situacao' => null],
            'tecnicos' => [], 'contratos' => [], 'prioridades' => ['Alta'],
        ]);

        foreach (['OS abertas com SLA', 'Estourados', 'Vencem em até 4h', 'Solução no prazo (mês)', 'Próximo prazo', 'Situação', 'Estourado', 'Cumprido', 'Agenda da equipe', 'há 2h'] as $texto) {
            $this->assertStringContainsString($texto, $html, $texto);
        }
        $this->assertStringNotContainsString('<b>Cliente</b>', $html);
        $this->assertStringContainsString('&lt;b&gt;Cliente&lt;/b&gt;', $html);
    }

    public function testPainelGerencialMostraSeisIndicadoresERankings(): void
    {
        $html = $this->renderizar('painelgerencial/index', [
            'filtro' => ['dataInicial' => '2026-01-01', 'dataFinal' => '2026-01-31'],
            'ind' => [
                'abertas' => 3, 'concluidas' => 7, 'checkin' => true, 'tempoAtendimentoH' => 1.5, 'tempoConclusaoDias' => 2.0,
                'retrabalhoPct' => 10.0, 'retrabalhoQtd' => 1, 'ticketMedio' => 150.0, 'faturamento' => 1050.0,
                'porTecnico' => [['tecnico' => '<i>Ana</i>', 'valor' => 1050.0, 'qtd' => 7]],
                'topServicos' => [['nome' => 'Instalação', 'qtd' => 3, 'valor' => 900.0]],
            ],
        ]);

        foreach (['OS abertas', 'OS concluídas', 'Tempo médio de atendimento', 'Abertura → conclusão', 'Retrabalho (30 dias)', 'Ticket médio', 'Faturamento por técnico', 'Top 10 serviços', 'Instalação'] as $texto) {
            $this->assertStringContainsString($texto, $html, $texto);
        }
        $this->assertStringNotContainsString('<i>Ana</i>', $html);
        $this->assertStringContainsString('data-largura="100"', $html);
    }
}
