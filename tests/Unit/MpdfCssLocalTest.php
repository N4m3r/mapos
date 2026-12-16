<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once APPPATH . 'helpers/mpdf_helper.php';

/**
 * O mPDF sem rede responde 403 a qualquer URL (inclusive a do próprio site), então
 * o <link> do pdf.css precisa virar o caminho do arquivo: sem isso os relatórios e
 * os PDFs do RH saem sem estilo.
 */
final class MpdfCssLocalTest extends TestCase
{
    private function dist(): string
    {
        return str_replace('\\', '/', rtrim((string) FCPATH, '/\\')) . '/assets/dist/pdf.css';
    }

    /**
     * @return array<string, mixed> regras de CSS que o mPDF leu (chave "CLASS>>NOME")
     */
    private function regrasCss(\Mpdf\Mpdf $mpdf): array
    {
        $gerente = (new \ReflectionProperty(\Mpdf\Mpdf::class, 'cssManager'))->getValue($mpdf);

        return $gerente->CSS;
    }

    public function testLinkDoPdfCssViraCaminhoLocal(): void
    {
        $html = '<head><link rel="stylesheet" href="https://meusite.com.br/mapos/assets/dist/pdf.css" /></head>';

        $this->assertSame('<head><link rel="stylesheet" href="' . $this->dist() . '" /></head>', mpdf_css_local($html));
    }

    public function testSoTrocaCssCompiladoQueExiste(): void
    {
        $outros = [
            '<link rel="stylesheet" href="https://cdn.exemplo.com/x.css">',
            '<link rel="stylesheet" href="https://meusite.com.br/assets/dist/nao-existe.css">',
            '<img src="https://meusite.com.br/assets/dist/pdf.css">',
            '<link rel="stylesheet" href="https://meusite.com.br/assets/dist/../../application/.env">',
        ];

        foreach ($outros as $html) {
            $this->assertSame($html, mpdf_css_local($html));
        }
    }

    public function testMpdfAplicaOEstiloDoPdfCss(): void
    {
        $html = mpdf_css_local('<html><head><link rel="stylesheet" href="http://127.0.0.1/assets/dist/pdf.css"></head><body><h1 class="rel-titulo">T</h1></body></html>');

        $mpdf = mpdfCriar();
        mpdf_write_html_safe($mpdf, $html);

        $this->assertArrayHasKey('CLASS>>REL-TITULO', $this->regrasCss($mpdf), 'o mPDF não leu o pdf.css');
    }

    public function testSemOAjusteOMpdfNaoLeOCssPorUrl(): void
    {
        $mpdf = mpdfCriar();
        mpdf_write_html_safe($mpdf, '<html><head><link rel="stylesheet" href="http://127.0.0.1/assets/dist/pdf.css"></head><body><h1 class="rel-titulo">T</h1></body></html>');

        $this->assertArrayNotHasKey('CLASS>>REL-TITULO', $this->regrasCss($mpdf));
    }
}
