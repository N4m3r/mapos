<?php

/**
 * O composer.json declara o tecnickcom/tcpdf em "replace": ele não é instalado
 * (tinha alerta de segurança sem correção na série 6 e ninguém o usa). A
 * biblioteca de NFS-e o exige no composer.json dela; se uma versão nova passar a
 * usá-lo de fato, este teste falha antes de a emissão quebrar em produção.
 */
final class TcpdfForaTest extends MaposTestCase
{
    public function testTcpdfNaoEstaInstaladoEABibliotecaDeNfseCarregaSemEle(): void
    {
        $this->assertFalse(class_exists('TCPDF'));
        $this->assertTrue(class_exists(Hadder\NfseNacional\Tools::class));
        $this->assertTrue(class_exists(Hadder\NfseNacional\Dps::class));
    }

    public function testBibliotecaDeNfseNaoReferenciaOTcpdf(): void
    {
        $pasta = APPPATH . 'vendor/hadder/nfse-nacional/src';
        $arquivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pasta, FilesystemIterator::SKIP_DOTS));
        $lidos = 0;
        foreach ($arquivos as $arquivo) {
            $this->assertDoesNotMatchRegularExpression('/tcpdf/i', (string) file_get_contents($arquivo->getPathname()), $arquivo->getFilename());
            $lidos++;
        }
        $this->assertGreaterThan(0, $lidos);
    }
}
