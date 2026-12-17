<?php

namespace Libraries\Cftv;

use RuntimeException;

/**
 * Criptografia da ATIVAÇÃO de equipamentos Hikvision de fábrica via ISAPI.
 *
 *  1. O cliente gera um par RSA-1024 e envia o módulo (hex, em base64) para
 *     POST /ISAPI/Security/challenge  ->  <PublicKey><key>...</key></PublicKey>
 *  2. O equipamento devolve <Challenge><key>...</key></Challenge>: uma string aleatória
 *     cifrada com a chave pública (hex em base64).
 *  3. O cliente decifra com a chave privada e cifra a senha em AES-128-ECB usando essa
 *     string aleatória: texto = 16 primeiros caracteres da string + senha (zero padding).
 *  4. PUT /ISAPI/System/activate  ->  <ActivateInfo><password>...</password></ActivateInfo>
 *
 * Os formatos de codificação variam entre firmwares; por isso a decodificação é tolerante
 * (hex ou binário) e há duas variantes de codificação da senha (VARIANTES), tentadas em ordem.
 * VALIDAR EM BANCADA com o modelo usado pela JJ (ver docs/PROVISIONAMENTO-CFTV.md).
 */
class HikvisionAtivacao
{
    /** Codificação do campo password: base64 do HEX do cifrado (padrão) ou base64 do binário. */
    public const VARIANTES = ['b64hex', 'b64bin'];

    /** @return array{privada: \OpenSSLAsymmetricKey, modulo_b64: string} */
    public static function gerarChaves(): array
    {
        $k = openssl_pkey_new(['private_key_bits' => 1024, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        if ($k === false) {
            throw new RuntimeException('Não foi possível gerar a chave RSA (OpenSSL).');
        }
        $det = openssl_pkey_get_details($k);
        $n = $det['rsa']['n'] ?? null;
        if (! $n) {
            throw new RuntimeException('Chave RSA sem módulo.');
        }

        return ['privada' => $k, 'modulo_b64' => base64_encode(bin2hex($n))];
    }

    public static function xmlChallenge(string $moduloB64): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<PublicKey version="2.0" xmlns="http://www.isapi.org/ver20/XMLSchema">'
            . '<key>' . $moduloB64 . '</key></PublicKey>';
    }

    /** Decifra o <key> do Challenge; devolve a string aleatória. */
    public static function decifrarChallenge(string $chaveB64, $privada): string
    {
        $bruto = base64_decode(trim($chaveB64), true);
        if ($bruto === false || $bruto === '') {
            throw new RuntimeException('Desafio de ativação inválido (base64).');
        }
        if (ctype_xdigit($bruto) && strlen($bruto) % 2 === 0) {
            $bruto = hex2bin($bruto);
        }
        $saida = '';
        if (! openssl_private_decrypt($bruto, $saida, $privada, OPENSSL_PKCS1_PADDING) || $saida === '') {
            if (! openssl_private_decrypt($bruto, $saida, $privada, OPENSSL_NO_PADDING)) {
                throw new RuntimeException('Não foi possível decifrar o desafio de ativação.');
            }
            $saida = ltrim($saida, "\0");
        }

        return $saida;
    }

    /** Chave AES-128 a partir da string aleatória (hex de 32 -> 16 bytes; senão os 16 primeiros bytes). */
    public static function chaveAes(string $aleatorio): string
    {
        if (strlen($aleatorio) >= 32 && ctype_xdigit(substr($aleatorio, 0, 32))) {
            return hex2bin(substr($aleatorio, 0, 32));
        }

        return str_pad(substr($aleatorio, 0, 16), 16, "\0");
    }

    public static function cifrarSenha(string $aleatorio, string $senha, string $variante = 'b64hex'): string
    {
        $texto = substr($aleatorio, 0, 16) . $senha;
        $pad = 16 - (strlen($texto) % 16);
        if ($pad < 16) {
            $texto .= str_repeat("\0", $pad);
        }
        $cifrado = openssl_encrypt($texto, 'aes-128-ecb', self::chaveAes($aleatorio), OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING);
        if ($cifrado === false) {
            throw new RuntimeException('Falha ao cifrar a senha de ativação.');
        }

        return $variante === 'b64bin' ? base64_encode($cifrado) : base64_encode(bin2hex($cifrado));
    }

    public static function xmlAtivar(string $senhaCifrada): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<ActivateInfo version="2.0" xmlns="http://www.isapi.org/ver20/XMLSchema">'
            . '<password>' . $senhaCifrada . '</password></ActivateInfo>';
    }

    /* ---------- lado do equipamento (usado pelo simulador dos testes) ---------- */

    /** Cifra a string aleatória com a chave pública cujo módulo veio em base64(hex). */
    public static function simularDesafio(string $moduloB64, string $aleatorio): string
    {
        $n = hex2bin(base64_decode($moduloB64));
        $pub = self::chavePublicaDeModulo($n, "\x01\x00\x01");
        if (! openssl_public_encrypt($aleatorio, $cif, $pub, OPENSSL_PKCS1_PADDING)) {
            throw new RuntimeException('Simulador: falha ao cifrar o desafio.');
        }

        return base64_encode(bin2hex($cif));
    }

    /** Recupera a senha a partir do campo password (lado do equipamento). */
    public static function simularDecifrarSenha(string $campo, string $aleatorio): ?string
    {
        foreach (self::VARIANTES as $v) {
            $bin = base64_decode($campo, true);
            if ($bin === false) {
                return null;
            }
            if ($v === 'b64hex') {
                if (! ctype_xdigit($bin) || strlen($bin) % 2) {
                    continue;
                }
                $bin = hex2bin($bin);
            }
            if (strlen($bin) % 16) {
                continue;
            }
            $txt = openssl_decrypt($bin, 'aes-128-ecb', self::chaveAes($aleatorio), OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING);
            if ($txt !== false && strpos($txt, substr($aleatorio, 0, 16)) === 0) {
                return rtrim(substr($txt, 16), "\0");
            }
        }

        return null;
    }

    /** Monta uma chave pública RSA (DER SubjectPublicKeyInfo) a partir de módulo/expoente. */
    public static function chavePublicaDeModulo(string $n, string $e)
    {
        $int = function (string $b): string {
            $b = ltrim($b, "\0");
            if ($b === '' || (ord($b[0]) & 0x80)) {
                $b = "\0" . $b;
            }

            return "\x02" . self::derLen(strlen($b)) . $b;
        };
        $seq = fn (string $c): string => "\x30" . self::derLen(strlen($c)) . $c;
        $rsaPub = $seq($int($n) . $int($e));
        $algo = $seq("\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00");
        $bitStr = "\x03" . self::derLen(strlen($rsaPub) + 1) . "\x00" . $rsaPub;
        $der = $seq($algo . $bitStr);
        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
        $k = openssl_pkey_get_public($pem);
        if ($k === false) {
            throw new RuntimeException('Chave pública inválida.');
        }

        return $k;
    }

    private static function derLen(int $n): string
    {
        if ($n < 0x80) {
            return chr($n);
        }
        $s = ltrim(pack('N', $n), "\0");

        return chr(0x80 | strlen($s)) . $s;
    }
}
