<?php

namespace Libraries\Cftv;

/**
 * Regras puras (sem banco, sem rede) do provisionamento de câmeras pelo QR do serial.
 *
 * Regra de faixas (padrão JJ, ADR-016):
 *  - Câmeras: hosts 3–100 e 129–239 (evita .1/.2 de infraestrutura)
 *  - Torre de Controle: 101–128 reservada (fora da faixa padrão)
 *  - NVRs/DVRs: 240–249 (nunca usados para câmera)
 *  - Gateway: .254
 * Só redes /24 (a regra é pelo último octeto).
 */
class CftvRegras
{
    public const FAIXAS_PADRAO = '3-100,129-239';
    public const IP_FABRICA_HIKVISION = '192.168.1.64';
    public const PORTA_SERVICO_HIKVISION = 8000;

    /** Etapas do provisionamento, na ordem, com o rótulo mostrado ao técnico. */
    public static function etapas(): array
    {
        return [
            'localizar' => 'Localizar a câmera nova',
            'ativar' => 'Ativar com a senha do projeto',
            'conferir' => 'Conferir o serial do QR',
            'ip' => 'Definir o IP e reiniciar',
            'aguardar' => 'Aguardar a câmera no IP novo',
            'nvr' => 'Adicionar no gravador',
            'online' => 'Confirmar canal online',
        ];
    }

    public static function proximaEtapa(string $etapa): ?string
    {
        $k = array_keys(self::etapas());
        $i = array_search($etapa, $k, true);

        return ($i === false || ! isset($k[$i + 1])) ? null : $k[$i + 1];
    }

    /** Percentual (0–100) ao ENTRAR na etapa. */
    public static function progresso(string $etapa): int
    {
        $k = array_keys(self::etapas());
        $i = array_search($etapa, $k, true);
        if ($i === false) {
            return $etapa === 'concluido' ? 100 : 0;
        }

        return (int) round($i * 100 / count($k));
    }

    /* ---------------------------------------------------------- IPs */

    public static function ipValido($ip): bool
    {
        return is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
    }

    /** IPv4 privado (RFC 1918) ou loopback — impede usar o MapOS para chamar hosts da internet. */
    public static function ipPrivado(string $ip): bool
    {
        if (! self::ipValido($ip)) {
            return false;
        }
        $n = ip2long($ip);
        foreach ([['10.0.0.0', 8], ['172.16.0.0', 12], ['192.168.0.0', 16], ['127.0.0.0', 8]] as [$base, $bits]) {
            $mask = -1 << (32 - $bits);
            if (($n & $mask) === (ip2long($base) & $mask)) {
                return true;
            }
        }

        return false;
    }

    /** "10.20.30.0/24" | "10.20.30.0" + 24 -> ['10.20.30', 24] ou null. Só /24. */
    public static function prefixoRede(string $rede): ?string
    {
        $rede = trim($rede);
        if (strpos($rede, '/') !== false) {
            [$ip, $bits] = explode('/', $rede, 2);
            if ((int) $bits !== 24) {
                return null;
            }
            $rede = $ip;
        }
        if (! self::ipValido($rede)) {
            return null;
        }
        $o = explode('.', $rede);

        return $o[0] . '.' . $o[1] . '.' . $o[2];
    }

    public static function naRede(string $ip, string $prefixo): bool
    {
        return self::ipValido($ip) && strpos($ip, $prefixo . '.') === 0;
    }

    /**
     * "3-100,129-239" -> [3..100,129..239]. Ignora lixo; limita a 1..254.
     * Devolve null se o texto for inválido (para o formulário avisar).
     */
    public static function expandirFaixas(string $faixas): ?array
    {
        $hosts = [];
        $partes = array_filter(array_map('trim', explode(',', $faixas)), 'strlen');
        if (! $partes) {
            return null;
        }
        foreach ($partes as $p) {
            if (preg_match('/^(\d{1,3})\s*-\s*(\d{1,3})$/', $p, $m)) {
                [$a, $b] = [(int) $m[1], (int) $m[2]];
            } elseif (preg_match('/^\d{1,3}$/', $p)) {
                $a = $b = (int) $p;
            } else {
                return null;
            }
            if ($a < 1 || $b > 254 || $a > $b) {
                return null;
            }
            for ($h = $a; $h <= $b; $h++) {
                $hosts[$h] = true;
            }
        }
        ksort($hosts);

        return array_keys($hosts);
    }

    /** "243, 10.20.30.244 ,7" -> [243,244,7] (aceita octeto ou IP completo). */
    public static function octetosReservados(string $reservados): array
    {
        $out = [];
        foreach (preg_split('/[\s,;]+/', $reservados, -1, PREG_SPLIT_NO_EMPTY) as $r) {
            if (preg_match('/^\d{1,3}$/', $r)) {
                $out[] = (int) $r;
            } elseif (self::ipValido($r)) {
                $out[] = (int) substr(strrchr($r, '.'), 1);
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * Candidatos a IP de câmera, em ordem, já sem os usados/reservados/NVR/gateway.
     *
     * @param string[] $usados IPs já cadastrados no projeto (qualquer ponto)
     */
    public static function candidatosIp(string $prefixo, string $faixas, string $reservados, array $usados, string $gateway = ''): array
    {
        $hosts = self::expandirFaixas($faixas) ?? self::expandirFaixas(self::FAIXAS_PADRAO);
        $bloq = array_flip(self::octetosReservados($reservados));
        foreach (range(240, 249) as $nvr) {
            $bloq[$nvr] = true; // faixa dos gravadores
        }
        $bloq[254] = true;
        if (self::naRede($gateway, $prefixo)) {
            $bloq[(int) substr(strrchr($gateway, '.'), 1)] = true;
        }
        $usadosSet = array_flip(array_filter(array_map('trim', $usados)));
        $out = [];
        foreach ($hosts as $h) {
            $ip = $prefixo . '.' . $h;
            if (! isset($bloq[$h]) && ! isset($usadosSet[$ip])) {
                $out[] = $ip;
            }
        }

        return $out;
    }

    /* ---------------------------------------------------------- serial do QR */

    private static function alnum(string $s): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $s));
    }

    /**
     * Extrai o serial do texto do QR da etiqueta. As etiquetas Hikvision trazem, conforme o
     * modelo, só o serial curto (ex.: "K12345678"), o serial completo
     * ("DS-2CD1043G0-I20230512AAWRK12345678") ou várias linhas/campos (serial, código de
     * verificação, modelo). Fica com o token mais provável: o mais longo que tenha letra e número.
     */
    public static function extrairSerial(string $qr): ?string
    {
        $qr = trim($qr);
        if ($qr === '') {
            return null;
        }
        // Campos rotulados primeiro ("SN:", "S/N", "serial=")
        if (preg_match('/(?:S\/?N|SERIAL(?:NO)?)\s*[:=]\s*([A-Za-z0-9\-]{6,64})/i', $qr, $m)) {
            return strtoupper($m[1]);
        }
        $melhor = null;
        foreach (preg_split('/[\s,;|{}\[\]"\'<>]+/', $qr, -1, PREG_SPLIT_NO_EMPTY) as $tok) {
            $tok = trim($tok, ":=");
            if (strlen($tok) < 8 || strlen($tok) > 64 || ! preg_match('/[A-Za-z]/', $tok) || ! preg_match('/\d/', $tok)) {
                continue;
            }
            if (preg_match('#^https?://#i', $tok)) {
                continue;
            }
            if ($melhor === null || strlen($tok) > strlen($melhor)) {
                $melhor = $tok;
            }
        }

        return $melhor !== null ? strtoupper($melhor) : null;
    }

    /**
     * O serial informado pelo equipamento (deviceInfo/serialNumber) confere com o do QR?
     * Aceita serial curto x completo: um precisa terminar com o outro (mín. 8 caracteres).
     */
    public static function serialConfere(string $serialQr, string $serialDevice): bool
    {
        $a = self::alnum($serialQr);
        $b = self::alnum($serialDevice);
        if (strlen($a) < 8 || strlen($b) < 8) {
            return false;
        }
        if ($a === $b) {
            return true;
        }
        $curto = strlen($a) < strlen($b) ? $a : $b;
        $longo = strlen($a) < strlen($b) ? $b : $a;

        return substr($longo, -strlen($curto)) === $curto;
    }

    /* ---------------------------------------------------------- senha */

    /**
     * Política de senha forte da Hikvision (ativação recusa senha fraca):
     * 8–16 caracteres e ao menos 2 tipos (minúscula, maiúscula, número, símbolo).
     */
    public static function erroSenhaHikvision(string $senha): ?string
    {
        $n = strlen($senha);
        if ($n < 8 || $n > 16) {
            return 'A senha das câmeras precisa ter de 8 a 16 caracteres.';
        }
        $tipos = 0;
        foreach (['/[a-z]/', '/[A-Z]/', '/\d/', '/[^A-Za-z0-9]/'] as $re) {
            $tipos += preg_match($re, $senha) ? 1 : 0;
        }
        if ($tipos < 2) {
            return 'A senha das câmeras precisa misturar ao menos 2 tipos: letras minúsculas, maiúsculas, números ou símbolos.';
        }
        if (stripos($senha, 'admin') !== false) {
            return 'A senha não pode conter a palavra "admin".';
        }

        return null;
    }

    /* ---------------------------------------------------------- XML ISAPI */

    public static function xml(string $texto): ?\SimpleXMLElement
    {
        if (trim($texto) === '') {
            return null;
        }
        $ant = libxml_use_internal_errors(true);
        $x = simplexml_load_string($texto, \SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($ant);

        return $x === false ? null : $x;
    }

    /** Lê um campo (sem se importar com namespace) do XML. */
    public static function campoXml(?\SimpleXMLElement $x, string $nome): ?string
    {
        if ($x === null) {
            return null;
        }
        // relativo ao elemento recebido (num documento inteiro, a raiz)
        if ($x->getName() === $nome) {
            return trim((string) $x);
        }
        $r = $x->xpath('.//*[local-name()="' . $nome . '"]');

        return $r ? trim((string) $r[0]) : null;
    }

    /** ResponseStatus do ISAPI: [statusCode, subStatusCode]. */
    public static function statusIsapi(string $corpo): array
    {
        $x = self::xml($corpo);

        return [(int) (self::campoXml($x, 'statusCode') ?? 0), (string) (self::campoXml($x, 'subStatusCode') ?? '')];
    }

    /**
     * Altera SÓ ipAddress/subnetMask/gateway (e força estático) no documento devolvido pelo
     * GET /ISAPI/System/Network/interfaces/1/ipAddress — montar o XML do zero dá HTTP 400.
     */
    public static function alterarIpXml(string $xmlGet, string $ip, string $mascara, string $gateway): ?string
    {
        $dom = new \DOMDocument();
        $dom->preserveWhiteSpace = true;
        $ant = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xmlGet, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($ant);
        if (! $ok) {
            return null;
        }
        $xp = new \DOMXPath($dom);
        $set = function (string $expr, string $valor) use ($xp): bool {
            $n = $xp->query($expr);
            if (! $n || $n->length === 0) {
                return false;
            }
            $n->item(0)->nodeValue = $valor;

            return true;
        };
        $raiz = '/*[local-name()="IPAddress"]';
        if (! $set($raiz . '/*[local-name()="ipAddress"]', $ip)) {
            return null;
        }
        $set($raiz . '/*[local-name()="subnetMask"]', $mascara);
        $set($raiz . '/*[local-name()="addressingType"]', 'static');
        if ($gateway !== '') {
            $set($raiz . '/*[local-name()="DefaultGateway"]/*[local-name()="ipAddress"]', $gateway);
        }

        return $dom->saveXML();
    }

    /** Ids de canais IP já usados no NVR e o mapa canal->IP. */
    public static function canaisNvr(string $xml): array
    {
        $x = self::xml($xml);
        $out = [];
        if ($x === null) {
            return $out;
        }
        foreach ($x->xpath('//*[local-name()="InputProxyChannel"]') ?: [] as $c) {
            $id = (int) self::campoXml($c, 'id');
            $ipR = $c->xpath('.//*[local-name()="ipAddress"]');
            if ($id > 0) {
                $out[$id] = $ipR ? trim((string) $ipR[0]) : '';
            }
        }
        ksort($out);

        return $out;
    }

    /** Menor canal livre (1..max). Respeita o canal desejado se estiver livre. */
    public static function canalLivre(array $canais, int $desejado = 0, int $max = 256): ?int
    {
        if ($desejado > 0 && ! isset($canais[$desejado])) {
            return $desejado;
        }
        for ($i = 1; $i <= $max; $i++) {
            if (! isset($canais[$i])) {
                return $i;
            }
        }

        return null;
    }

    /** Estado online por canal a partir de /InputProxy/channels/status. */
    public static function canalOnline(string $xml, int $canal): ?bool
    {
        $x = self::xml($xml);
        if ($x === null) {
            return null;
        }
        foreach ($x->xpath('//*[local-name()="InputProxyChannelStatus"]') ?: [] as $c) {
            if ((int) self::campoXml($c, 'id') === $canal) {
                return strtolower((string) self::campoXml($c, 'online')) === 'true';
            }
        }

        return null;
    }

    private static function esc(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** Corpo do POST /ISAPI/ContentMgmt/InputProxy/channels para adicionar uma câmera Hikvision. */
    public static function xmlCanal(int $canal, string $nome, string $ip, string $usuario, string $senha, int $porta = self::PORTA_SERVICO_HIKVISION): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<InputProxyChannel version="2.0" xmlns="http://www.hikvision.com/ver20/XMLSchema">'
            . '<id>' . $canal . '</id>'
            . '<name>' . self::esc(mb_substr($nome, 0, 32)) . '</name>'
            . '<sourceInputPortDescriptor>'
            . '<proxyProtocol>HIKVISION</proxyProtocol>'
            . '<addressingFormatType>ipaddress</addressingFormatType>'
            . '<ipAddress>' . self::esc($ip) . '</ipAddress>'
            . '<managePortNo>' . $porta . '</managePortNo>'
            . '<srcInputPort>1</srcInputPort>'
            . '<userName>' . self::esc($usuario) . '</userName>'
            . '<password>' . self::esc($senha) . '</password>'
            . '<streamType>auto</streamType>'
            . '</sourceInputPortDescriptor>'
            . '</InputProxyChannel>';
    }

    /** Traduz respostas ISAPI comuns para uma frase que o técnico entende. */
    public static function mensagemErroIsapi(int $http, string $corpo, string $contexto): string
    {
        [, $sub] = self::statusIsapi($corpo);
        $mapa = [
            'ModifiedIpCannotBeDuplicate' => 'o gravador já tem outro canal com esse IP',
            'deviceUserAlreadyExist' => 'o usuário já existe',
            'badXmlContent' => 'o equipamento recusou os dados (formato)',
            'invalidOperation' => 'o equipamento recusou a operação',
            'notSupport' => 'o equipamento não suporta esta função',
            'lowPrivilege' => 'o usuário não tem permissão suficiente',
            'riskPassword' => 'a senha foi considerada fraca pelo equipamento',
            'passwordError' => 'senha incorreta',
            'userLocked' => 'usuário bloqueado por tentativas erradas (aguarde ~30 min)',
            'channelNumOverRange' => 'o gravador não tem mais canais livres',
        ];
        if ($sub !== '' && isset($mapa[$sub])) {
            return $contexto . ': ' . $mapa[$sub] . '.';
        }
        if ($http === 401) {
            return $contexto . ': usuário ou senha recusados.';
        }
        if ($http === 0) {
            return $contexto . ': sem resposta (confira VPN/rota até a rede de CFTV).';
        }

        return $contexto . ': erro HTTP ' . $http . ($sub !== '' ? ' (' . $sub . ')' : '') . '.';
    }
}
