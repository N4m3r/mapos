<?php

declare(strict_types=1);

namespace Tests\Unit;

use Composer\InstalledVersions;
use Mpdf\File\StreamWrapperChecker;
use PHPUnit\Framework\TestCase;

require_once APPPATH . 'helpers/escape_helper.php';
require_once APPPATH . 'helpers/mpdf_helper.php';

/**
 * Alertas de segurança do mPDF (versões anteriores à 8.4.0) e as imagens locais
 * da OS, que a lista de esquemas permitidos da 8.4 não pode bloquear.
 *
 * Rodar só este teste: application/vendor/bin/phpunit tests/Unit/MpdfSegurancaTest.php
 */
final class MpdfSegurancaTest extends TestCase
{
    public function testVersaoInstaladaTemAsCorrecoes(): void
    {
        $versao = ltrim((string) InstalledVersions::getPrettyVersion('mpdf/mpdf'), 'v');

        $this->assertTrue(version_compare($versao, '8.4.0', '>='), "mPDF {$versao} vulnerável: rode composer install");
    }

    public function testRecusaEsquemasForaDaLista(): void
    {
        $verificador = new StreamWrapperChecker(mpdfCriar());

        foreach (['gopher://127.0.0.1/x', 'dict://127.0.0.1/x', 'phar://x.phar/a.png'] as $url) {
            $this->assertTrue($verificador->hasBlacklistedStreamWrapper($url), $url);
        }
        $this->assertFalse($verificador->hasBlacklistedStreamWrapper(FCPATH . 'assets/img/logo.png'));
        $this->assertFalse($verificador->hasBlacklistedStreamWrapper('C:\\xampp\\htdocs\\mapos\\assets\\uploads\\logo.png'));
    }

    public function testPdfDaOsMantemLogoLocalEImagemEmDataUri(): void
    {
        // A view só lê o logo de assets/uploads.
        $logo = FCPATH . 'assets/uploads/teste_mpdf_' . uniqid() . '.png';
        $imagem = imagecreatetruecolor(40, 20);
        imagefill($imagem, 0, 0, (int) imagecolorallocate($imagem, 243, 115, 56));
        imagepng($imagem, $logo);
        imagefill($imagem, 0, 0, (int) imagecolorallocate($imagem, 20, 20, 20));
        ob_start();
        imagepng($imagem);
        $qrCode = 'data:image/png;base64,' . base64_encode((string) ob_get_clean());

        $html = (static function () use ($logo, $qrCode): string {
            $semValores = false;
            $result = (object) ['idOs' => 1, 'nomeCliente' => 'Ana', 'valor_desconto' => 0];
            $produtos = [(object) ['descricao' => 'Tela', 'quantidade' => 2, 'preco' => 10, 'subTotal' => 20]];
            $servicos = [(object) ['nome' => 'Troca', 'quantidade' => 1, 'preco' => 50, 'subTotal' => 50]];
            $emitente = (object) ['nome' => 'Empresa', 'url_logo' => 'https://exemplo.com/assets/uploads/' . basename($logo)];
            ob_start();
            include APPPATH . 'views/api/relatorio_os_pdf.php';

            return (string) ob_get_clean();
        })();

        try {
            $caminho = pdf_create($html, 'teste_mpdf_os', false);
            $pdf = (string) file_get_contents($caminho);
            unlink($caminho);
        } finally {
            unlink($logo);
        }

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(2, substr_count($pdf, '/Subtype /Image'), 'logo ou imagem em data URI ausente do PDF');
    }
}
