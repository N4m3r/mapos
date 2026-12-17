<?php

/**
 * Simulador ISAPI (câmera Hikvision de fábrica + NVR) para os testes do provisionamento.
 * Uso: SIM_STATE=/tmp/estado.json php -S 0.0.0.0:PORTA tests/simuladores/hikvision_sim.php
 *
 * Cada "equipamento" é identificado pelo IP de destino (Host) — use IPs 127.x:
 *   estado.cam_ip  câmera (começa em 127.0.0.64, não ativada)
 *   estado.nvr_ip  NVR (usuário/senha em estado.nvr_user/nvr_pass)
 * Digest de verdade (qop=auth), ativação RSA+AES de verdade (HikvisionAtivacao).
 */

require __DIR__ . '/../../application/vendor/autoload.php';

use Libraries\Cftv\HikvisionAtivacao;

$arq = getenv('SIM_STATE');
$st = json_decode((string) @file_get_contents($arq), true) ?: [];
$salvar = function () use (&$st, $arq) {
    file_put_contents($arq, json_encode($st, JSON_PRETTY_PRINT));
};
$host = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
$metodo = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$corpo = file_get_contents('php://input');
$st['log'][] = "$metodo $host$uri";

function xmlResp(int $http, string $xml): void
{
    http_response_code($http);
    header('Content-Type: application/xml');
    echo $xml;
}
function status(int $http, int $code, string $sub = 'ok'): void
{
    xmlResp($http, '<?xml version="1.0"?><ResponseStatus version="2.0" xmlns="http://www.hikvision.com/ver20/XMLSchema"><statusCode>' . $code . '</statusCode><subStatusCode>' . $sub . '</subStatusCode></ResponseStatus>');
}
function digestOk(string $user, string $pass, string $metodo): bool
{
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (stripos($h, 'Digest ') !== 0) {
        return false;
    }
    preg_match_all('/(\w+)=("([^"]*)"|([^,]*))/', substr($h, 7), $m, PREG_SET_ORDER);
    $d = [];
    foreach ($m as $p) {
        $d[$p[1]] = $p[3] !== '' ? $p[3] : $p[4];
    }
    if (($d['username'] ?? '') !== $user) {
        return false;
    }
    $ha1 = md5("$user:{$d['realm']}:$pass");
    $ha2 = md5("$metodo:{$d['uri']}");
    $esperado = md5("$ha1:{$d['nonce']}:{$d['nc']}:{$d['cnonce']}:{$d['qop']}:$ha2");

    return hash_equals($esperado, $d['response'] ?? '');
}
function exigeDigest(string $user, string $pass, string $metodo): bool
{
    if (digestOk($user, $pass, $metodo)) {
        return true;
    }
    http_response_code(401);
    header('WWW-Authenticate: Digest realm="IP Camera", qop="auth", nonce="' . bin2hex(random_bytes(8)) . '", stale="FALSE"');
    echo 'Unauthorized';

    return false;
}

/* ------------------------------------------------------------------ CÂMERA */
if ($host === ($st['cam_ip'] ?? '')) {
    $ativa = ! empty($st['cam_pass']);
    // rotas sem autenticação (equipamento de fábrica)
    if (! $ativa) {
        if ($uri === '/ISAPI/System/deviceInfo') {
            status(403, 4, 'notActivated');
        } elseif ($uri === '/ISAPI/Security/challenge' && $metodo === 'POST') {
            preg_match('#<key>([^<]+)</key>#', $corpo, $m);
            $st['random'] = bin2hex(random_bytes(16));
            xmlResp(200, '<?xml version="1.0"?><Challenge version="2.0" xmlns="http://www.isapi.org/ver20/XMLSchema"><key>' . HikvisionAtivacao::simularDesafio($m[1], $st['random']) . '</key></Challenge>');
        } elseif ($uri === '/ISAPI/System/activate' && $metodo === 'PUT') {
            preg_match('#<password>([^<]+)</password>#', $corpo, $m);
            $senha = HikvisionAtivacao::simularDecifrarSenha($m[1] ?? '', $st['random'] ?? '');
            if ($senha === null) {
                status(400, 6, 'badXmlContent');
            } elseif (strlen($senha) < 8) {
                status(200, 4, 'riskPassword');
            } else {
                $st['cam_pass'] = $senha;
                status(200, 1);
            }
        } else {
            status(403, 4, 'notActivated');
        }
        $salvar();
        return true;
    }
    if (! exigeDigest('admin', $st['cam_pass'], $metodo)) {
        $salvar();
        return true;
    }
    if ($uri === '/ISAPI/System/deviceInfo') {
        xmlResp(200, '<?xml version="1.0"?><DeviceInfo version="2.0" xmlns="http://www.hikvision.com/ver20/XMLSchema"><deviceName>IP CAMERA</deviceName><model>' . $st['cam_model'] . '</model><serialNumber>' . $st['cam_serial'] . '</serialNumber><macAddress>bc:ba:c2:11:22:33</macAddress></DeviceInfo>');
    } elseif ($uri === '/ISAPI/System/Network/interfaces/1/ipAddress' && $metodo === 'GET') {
        xmlResp(200, '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<IPAddress version="2.0" xmlns="http://www.hikvision.com/ver20/XMLSchema"><ipVersion>v4</ipVersion><addressingType>static</addressingType><ipAddress>' . $st['cam_ip'] . '</ipAddress><subnetMask>255.255.255.0</subnetMask><DefaultGateway><ipAddress>192.168.1.1</ipAddress></DefaultGateway><PrimaryDNS><ipAddress>8.8.8.8</ipAddress></PrimaryDNS></IPAddress>');
    } elseif ($uri === '/ISAPI/System/Network/interfaces/1/ipAddress' && $metodo === 'PUT') {
        preg_match('#<IPAddress[^>]*>.*?<ipAddress>([^<]+)</ipAddress>#s', $corpo, $m);
        $st['cam_ip_pendente'] = $m[1] ?? null;
        $st['cam_gw'] = preg_match('#<DefaultGateway><ipAddress>([^<]+)#', $corpo, $g) ? $g[1] : null;
        status(200, 7, 'rebootRequired');
    } elseif ($uri === '/ISAPI/System/reboot' && $metodo === 'PUT') {
        if (! empty($st['cam_ip_pendente'])) {
            $st['cam_ip'] = $st['cam_ip_pendente'];
            unset($st['cam_ip_pendente']);
        }
        status(200, 1);
    } else {
        status(404, 4, 'notSupport');
    }
    $salvar();
    return true;
}

/* ------------------------------------------------------------------ NVR */
if ($host === ($st['nvr_ip'] ?? '')) {
    if (! exigeDigest($st['nvr_user'], $st['nvr_pass'], $metodo)) {
        $salvar();
        return true;
    }
    $st['canais'] = $st['canais'] ?? [];
    if ($uri === '/ISAPI/ContentMgmt/InputProxy/channels' && $metodo === 'GET') {
        $x = '<?xml version="1.0"?><InputProxyChannelList version="2.0" xmlns="http://www.hikvision.com/ver20/XMLSchema">';
        foreach ($st['canais'] as $id => $c) {
            $x .= '<InputProxyChannel><id>' . $id . '</id><name>' . $c['name'] . '</name><sourceInputPortDescriptor><proxyProtocol>HIKVISION</proxyProtocol><ipAddress>' . $c['ip'] . '</ipAddress><managePortNo>8000</managePortNo></sourceInputPortDescriptor></InputProxyChannel>';
        }
        xmlResp(200, $x . '</InputProxyChannelList>');
    } elseif ($uri === '/ISAPI/ContentMgmt/InputProxy/channels' && $metodo === 'POST') {
        preg_match('#<id>(\d+)</id>#', $corpo, $i);
        preg_match('#<sourceInputPortDescriptor>.*?<ipAddress>([^<]+)</ipAddress>#s', $corpo, $ip);
        preg_match('#<password>([^<]*)</password>#', $corpo, $pw);
        preg_match('#<name>([^<]*)</name>#', $corpo, $nm);
        foreach ($st['canais'] as $c) {
            if ($c['ip'] === $ip[1]) {
                status(400, 6, 'ModifiedIpCannotBeDuplicate');
                $salvar();
                return true;
            }
        }
        $st['canais'][(int) $i[1]] = ['ip' => $ip[1], 'pass' => html_entity_decode($pw[1] ?? ''), 'name' => $nm[1] ?? ''];
        status(200, 1);
    } elseif ($uri === '/ISAPI/ContentMgmt/InputProxy/channels/status') {
        $x = '<?xml version="1.0"?><InputProxyChannelStatusList version="2.0" xmlns="http://www.hikvision.com/ver20/XMLSchema">';
        foreach ($st['canais'] as $id => $c) {
            $on = ($c['ip'] === ($st['cam_ip'] ?? '') && ($c['pass'] ?? '') === ($st['cam_pass'] ?? '#')) ? 'true' : 'false';
            $x .= '<InputProxyChannelStatus><id>' . $id . '</id><online>' . $on . '</online></InputProxyChannelStatus>';
        }
        xmlResp(200, $x . '</InputProxyChannelStatusList>');
    } elseif ($uri === '/ISAPI/System/deviceInfo') {
        xmlResp(200, '<?xml version="1.0"?><DeviceInfo version="2.0" xmlns="http://www.hikvision.com/ver20/XMLSchema"><model>DS-7616NI-K2</model><serialNumber>DS-7616NI-K21620200101CCRRNVR000001</serialNumber></DeviceInfo>');
    } else {
        status(404, 4, 'notSupport');
    }
    $salvar();
    return true;
}

// Ninguém nesse IP (ex.: câmera ainda reiniciando): 503 — o cliente trata como "não respondeu".
http_response_code(503);
$salvar();
return true;
