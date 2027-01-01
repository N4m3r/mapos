<?php

use PHPUnit\Framework\TestCase;

require_once APPPATH . 'helpers/armazenamento_helper.php';

/** A assinatura do cliente fica fora da pasta pública e só sai do armazenamento. */
final class AssinaturaProtegidaTest extends TestCase
{
    private string $raiz;

    private ?string $anterior;

    protected function setUp(): void
    {
        $this->anterior = $_ENV['STORAGE_PATH'] ?? null;
        $this->raiz = sys_get_temp_dir() . '/mapos-assinaturas-' . bin2hex(random_bytes(6));
        mkdir($this->raiz . '/storage/assinaturas', 0777, true);
        mkdir($this->raiz . '/legado', 0777, true);
        file_put_contents($this->raiz . '/storage/assinaturas/nova.png', 'x');
        file_put_contents($this->raiz . '/legado/antiga.png', 'x');
        file_put_contents($this->raiz . '/segredo.txt', 'x');
        $_ENV['STORAGE_PATH'] = $this->raiz . '/storage';
    }

    protected function tearDown(): void
    {
        if ($this->anterior === null) {
            unset($_ENV['STORAGE_PATH']);
        } else {
            $_ENV['STORAGE_PATH'] = $this->anterior;
        }
        foreach (['storage/assinaturas/nova.png', 'storage/.htaccess', 'legado/antiga.png', 'segredo.txt'] as $arquivo) {
            @unlink($this->raiz . '/' . $arquivo);
        }
        @rmdir($this->raiz . '/storage/assinaturas');
        @rmdir($this->raiz . '/storage');
        @rmdir($this->raiz . '/legado');
        @rmdir($this->raiz);
    }

    public function testAchaONovoEOAntigoERecusaForaDasPastas(): void
    {
        $legado = $this->raiz . '/legado';

        $this->assertNotNull(armazenamentoArquivoDaAssinatura('assinaturas/nova.png', $legado));
        $this->assertNotNull(armazenamentoArquivoDaAssinatura('assets/assinaturas/antiga.png', $legado));
        $this->assertNull(armazenamentoArquivoDaAssinatura('../segredo.txt', $legado));
        $this->assertNull(armazenamentoArquivoDaAssinatura('assets/assinaturas/../segredo.txt', $legado));
        $this->assertNull(armazenamentoArquivoDaAssinatura('BASE64:abc', $legado));
    }

    public function testModeloNaoGravaEmPastaPublicaNemEntregaUrlDoArquivo(): void
    {
        $modelo = file_get_contents(APPPATH . 'models/Assinaturas_model.php');

        $this->assertStringNotContainsString('assets/assinaturas', $modelo);
        $this->assertStringNotContainsString('base_url($resultado->assinatura)', $modelo);
    }
}
