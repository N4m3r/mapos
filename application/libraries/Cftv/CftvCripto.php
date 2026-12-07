<?php

namespace Libraries\Cftv;

use RuntimeException;

/**
 * Senhas de câmeras/NVRs guardadas cifradas (AES-256-CBC com a APP_ENCRYPTION_KEY do .env),
 * no mesmo padrão da senha do certificado digital. Nunca são devolvidas para a tela.
 */
class CftvCripto
{
    private static function chave(): string
    {
        $k = $_ENV['APP_ENCRYPTION_KEY'] ?? '';
        if ($k === '') {
            throw new RuntimeException('APP_ENCRYPTION_KEY não configurada no arquivo .env');
        }

        return hash('sha256', 'cftv|' . $k, true);
    }

    public static function cifrar(string $texto): string
    {
        $iv = random_bytes(16);
        $c = openssl_encrypt($texto, 'aes-256-cbc', self::chave(), OPENSSL_RAW_DATA, $iv);
        if ($c === false) {
            throw new RuntimeException('Falha ao cifrar a senha.');
        }

        return base64_encode($iv . $c);
    }

    public static function decifrar(?string $blob): string
    {
        if ($blob === null || $blob === '') {
            return '';
        }
        $b = base64_decode($blob, true);
        if ($b === false || strlen($b) < 17) {
            throw new RuntimeException('Senha guardada corrompida.');
        }
        $t = openssl_decrypt(substr($b, 16), 'aes-256-cbc', self::chave(), OPENSSL_RAW_DATA, substr($b, 0, 16));
        if ($t === false) {
            throw new RuntimeException('Não foi possível ler a senha guardada. A APP_ENCRYPTION_KEY mudou?');
        }

        return $t;
    }
}
