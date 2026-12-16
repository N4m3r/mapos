<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once APPPATH . 'helpers/escape_helper.php';
require_once APPPATH . 'helpers/mpdf_helper.php';

if (! function_exists('html_escape')) {
    function html_escape($valor)
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * PDFs do RH (folha, holerite, espelho, ficha cadastral e crachá): renderiza as
 * views de verdade, gera o PDF com o mPDF e confere o uso do pdf.css.
 */
final class RhPdfViewsTest extends TestCase
{
    private const VIEWS = ['folha_pdf', 'holerite_pdf', 'espelho_pdf', 'ficha_cadastral_pdf', 'cracha_pdf'];

    /** Renderiza uma view (e as parciais que ela carrega) com $this = um contexto de CI mínimo. */
    private function renderizar(string $view, array $dados): string
    {
        $contexto = new class() {
            public object $rh_calculo;

            public object $load;

            public function __construct()
            {
                $this->rh_calculo = new class() {
                    public function minParaHoras($m)
                    {
                        return sprintf('%02d:%02d', intdiv((int) $m, 60), (int) $m % 60);
                    }
                };
                $this->load = new class($this) {
                    public function __construct(private object $ctx)
                    {
                    }

                    public function view($v, $d = [])
                    {
                        echo $this->ctx->renderizar($v, $d);
                    }
                };
            }

            public function renderizar(string $v, array $d): string
            {
                $incluir = function () use ($v, $d) {
                    extract($d);
                    ob_start();
                    include APPPATH . "views/{$v}.php";

                    return (string) ob_get_clean();
                };

                return $incluir->call($this);
            }
        };

        return $contexto->renderizar("rh/{$view}", $dados);
    }

    /**
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function documentos(): array
    {
        $emp = (object) ['nome' => 'Empresa Exemplo Ltda', 'cnpj' => '11.222.333/0001-44', 'rua' => 'Rua A', 'numero' => '10', 'cidade' => 'Manaus', 'uf' => 'AM'];
        $col = (object) ['id' => 7, 'nome' => 'Maria <b>Silva</b>', 'cargo' => 'Técnica', 'departamento' => 'Campo', 'cpf' => '12345678909', 'rg' => '1234', 'pis_pasep' => '123', 'admissao' => '2024-03-01', 'situacao' => 1, 'tipo_contrato' => 'CLT', 'foto_base64' => '', 'data_nascimento' => '1990-05-10', 'celular' => '9', 'email' => 'm@x.com', 'ctps_numero' => '1', 'ctps_serie' => '2', 'ctps_uf' => 'AM', 'ctps_data_emissao' => '2010-01-01', 'demissao' => null];
        $horas = ['minutos_trabalhados' => 9600, 'minutos_extras_50' => 120, 'minutos_extras_100' => 60, 'minutos_faltas' => 480, 'saldo_banco_min' => 30];
        $totais = $horas + ['minutos_previstos' => 9600, 'dias_trabalhados' => 1];
        $dia = static fn (string $data, int $sem, bool $util, int $falta) => ['data' => $data, 'dia_semana' => $sem, 'eh_util' => $util, 'batidas' => [], 'calc' => ['trabalhado' => 0, 'extra50' => 0, 'extra100' => 0, 'falta' => $falta, 'saldo' => -$falta]];

        return [
            'folha' => ['folha_pdf', ['competencia' => '2026-12', 'emitente' => $emp, 'linhas' => [['colaborador' => $col, 'horas' => $horas, 'salario_base' => 3000, 'proventos' => 3200.5, 'descontos' => 400, 'liquido' => 2800.5]], 'tot' => ['trab' => 9600, 'extras' => 180, 'faltas' => 480, 'salario' => 3000, 'proventos' => 3200.5, 'descontos' => 400, 'liquido' => 2800.5]]],
            'holerite' => ['holerite_pdf', ['competencia' => '2026-12', 'emitente' => $emp, 'colaborador' => $col, 'dados' => ['salario_base' => 3000, 'proventos' => 3200.5, 'descontos' => 400, 'liquido' => 2800.5, 'horas' => $horas, 'fgts' => 240, 'resumo' => ['itens' => [(object) ['natureza' => 'provento', 'descricao' => '', 'tipo' => 'hora_extra', 'valor' => 200.5], (object) ['natureza' => 'desconto', 'descricao' => 'INSS', 'tipo' => 'inss', 'valor' => 400]]]]]],
            'espelho' => ['espelho_pdf', ['competencia' => '2026-12', 'emitente' => $emp, 'colaborador' => $col, 'jornada' => (object) ['nome' => '8h'], 'linhas' => [$dia('2026-12-02', 3, true, 480), $dia('2026-12-06', 0, false, 0)], 'totais' => $totais]],
            'ficha' => ['ficha_cadastral_pdf', ['emitente' => $emp, 'colaborador' => $col, 'unidade' => (object) ['nome' => 'Matriz']]],
            'cracha' => ['cracha_pdf', ['emitente' => $emp, 'colaborador' => $col, 'unidade' => (object) ['nome' => 'Matriz']]],
        ];
    }

    #[DataProvider('documentos')]
    public function testRenderizaEscapandoEGeraOPdfComOEstiloDoPdfCss(string $view, array $dados): void
    {
        $html = $this->renderizar($view, $dados);

        // O crachá escreve o nome da empresa em maiúsculas.
        $this->assertStringContainsStringIgnoringCase('Empresa Exemplo Ltda', strip_tags($html));
        $this->assertStringContainsString('Maria &lt;b&gt;Silva&lt;/b&gt;', $html, 'nome do colaborador sem escape');
        $this->assertStringNotContainsString('<style', $html, 'o estilo vem do pdf.css, não de <style> na view');
        $this->assertStringContainsString('assets/dist/pdf.css', $html);

        $caminho = pdf_create($html, 'teste_rh_' . $view, false);
        $this->assertFileExists($caminho);
        $this->assertGreaterThan(5000, filesize($caminho));
        $this->assertStringStartsWith('%PDF', (string) file_get_contents($caminho, false, null, 0, 4));
        unlink($caminho);
    }

    /**
     * O mPDF ignora seletores escapados (w-1/4, my-2.5, w-[120px]): classe com
     * ponto, barra ou colchete na view não teria efeito. E toda classe usada
     * precisa existir no pdf.css compilado.
     */
    public function testClassesDasViewsDePdfExistemNoPdfCssEOMpdfAsEntende(): void
    {
        $css = (string) file_get_contents(FCPATH . 'assets/dist/pdf.css');
        $problemas = [];

        $arquivos = array_merge(
            array_map(static fn ($v) => APPPATH . "views/rh/{$v}.php", self::VIEWS),
            glob(APPPATH . 'views/rh/partes/pdf-*.php') ?: [],
            // Os relatórios em PDF usam o mesmo pdf.css e a mesma limitação do mPDF.
            glob(APPPATH . 'views/relatorios/imprimir/{,partes/}*.php', GLOB_BRACE) ?: []
        );
        foreach ($arquivos as $arquivo) {
            preg_match_all('/class="([^"]*)"/', (string) file_get_contents($arquivo), $m);
            foreach ($m[1] as $atributo) {
                // A parte dinâmica da view (tags PHP) fica de fora.
                foreach (preg_split('/\s+/', trim((string) preg_replace('/<\?.*?\?>/s', ' ', $atributo))) ?: [] as $classe) {
                    if ($classe === '') {
                        continue;
                    }
                    if (preg_match('/[.\/\[\]]/', $classe)) {
                        $problemas[] = basename($arquivo) . ": '{$classe}' (seletor escapado, o mPDF ignora)";
                    } elseif (! str_contains($css, '.' . $classe . '{') && ! str_contains($css, '.' . $classe . ',')) {
                        $problemas[] = basename($arquivo) . ": '{$classe}' não existe no pdf.css";
                    }
                }
            }
        }

        $this->assertSame([], $problemas);
        $this->assertStringNotContainsString('font-weight:700', $css, 'o mPDF só entende normal/bold');
    }
}
