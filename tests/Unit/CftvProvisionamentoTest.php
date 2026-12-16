<?php

use Libraries\Cftv\CftvCripto;
use Libraries\Cftv\CftvRegras;
use Libraries\Cftv\HikvisionAtivacao;
use Libraries\Cftv\IsapiCliente;
use Libraries\Cftv\Provisionador;
use PHPUnit\Framework\TestCase;

/**
 * Provisionamento de câmera pelo QR do serial (ADR-016): regras puras, criptografia da
 * ativação Hikvision e o fluxo completo contra o simulador ISAPI (tests/simuladores).
 */
class CftvProvisionamentoTest extends TestCase
{
    /* ------------------------------------------------ faixas e IPs */

    public function testExpandirFaixasPadrao(): void
    {
        $h = CftvRegras::expandirFaixas(CftvRegras::FAIXAS_PADRAO);
        $this->assertSame(3, $h[0]);
        $this->assertContains(100, $h);
        $this->assertNotContains(101, $h); // Torre de Controle
        $this->assertNotContains(128, $h);
        $this->assertContains(129, $h);
        $this->assertContains(239, $h);
        $this->assertNotContains(240, $h); // NVRs
        $this->assertCount(98 + 111, $h);
    }

    public function testExpandirFaixasInvalidas(): void
    {
        $this->assertNull(CftvRegras::expandirFaixas(''));
        $this->assertNull(CftvRegras::expandirFaixas('10-5'));
        $this->assertNull(CftvRegras::expandirFaixas('1-300'));
        $this->assertNull(CftvRegras::expandirFaixas('abc'));
        $this->assertSame([5, 7, 8], CftvRegras::expandirFaixas('7-8, 5'));
    }

    public function testCandidatosPulamUsadosReservadosGatewayENvr(): void
    {
        $c = CftvRegras::candidatosIp('10.20.30', '3-6,240-245,254', '4, 10.20.30.5', ['10.20.30.3'], '10.20.30.6');
        $this->assertSame([], $c, 'tudo bloqueado: 3 usado, 4/5 reservados, 6 gateway, 240+ NVR, 254');
        $c = CftvRegras::candidatosIp('10.20.30', CftvRegras::FAIXAS_PADRAO, '', ['10.20.30.3', '10.20.30.4']);
        $this->assertSame('10.20.30.5', $c[0]);
    }

    public function testPrefixoSoAceitaBarra24(): void
    {
        $this->assertSame('10.20.30', CftvRegras::prefixoRede('10.20.30.0/24'));
        $this->assertSame('10.20.30', CftvRegras::prefixoRede('10.20.30.7'));
        $this->assertNull(CftvRegras::prefixoRede('10.20.0.0/16'));
        $this->assertNull(CftvRegras::prefixoRede('lixo'));
    }

    public function testIpPrivadoBloqueiaInternet(): void
    {
        $this->assertTrue(CftvRegras::ipPrivado('192.168.1.64'));
        $this->assertTrue(CftvRegras::ipPrivado('10.250.39.64'));
        $this->assertTrue(CftvRegras::ipPrivado('172.20.1.1'));
        $this->assertFalse(CftvRegras::ipPrivado('172.32.0.1'));
        $this->assertFalse(CftvRegras::ipPrivado('8.8.8.8'));
        $this->expectException(InvalidArgumentException::class);
        new IsapiCliente('8.8.8.8');
    }

    /* ------------------------------------------------ serial */

    public function testExtrairSerialDeFormatosDeEtiqueta(): void
    {
        $this->assertSame('K12345678', CftvRegras::extrairSerial('K12345678'));
        $this->assertSame('DS-2CD1043G0-I20230512AAWRK12345678', CftvRegras::extrairSerial("DS-2CD1043G0-I20230512AAWRK12345678\r\nABCDEF\r\nDS-2CD1043G0-I"));
        $this->assertSame('K12345678', CftvRegras::extrairSerial('SN:K12345678 VC:ABCDEF'));
        $this->assertNull(CftvRegras::extrairSerial(''));
        $this->assertNull(CftvRegras::extrairSerial('ABCDEF'));
    }

    public function testSerialConfereCurtoECompleto(): void
    {
        $dev = 'DS-2CD1043G0-I20230512AAWRK12345678';
        $this->assertTrue(CftvRegras::serialConfere('K12345678', $dev));
        $this->assertTrue(CftvRegras::serialConfere('ds-2cd1043g0-i20230512aawrk12345678', $dev));
        $this->assertFalse(CftvRegras::serialConfere('K12345679', $dev));
        $this->assertFalse(CftvRegras::serialConfere('5678', $dev), 'curto demais não vale');
    }

    public function testPoliticaDeSenha(): void
    {
        $this->assertNotNull(CftvRegras::erroSenhaHikvision('abc'));
        $this->assertNotNull(CftvRegras::erroSenhaHikvision('abcdefgh'));
        $this->assertNotNull(CftvRegras::erroSenhaHikvision('Admin12345'));
        $this->assertNull(CftvRegras::erroSenhaHikvision('Jj@Cftv2026'));
    }

    /* ------------------------------------------------ XML */

    public function testAlterarIpMantemODocumentoEMudaSoARede(): void
    {
        $get = '<?xml version="1.0" encoding="UTF-8"?><IPAddress version="2.0" xmlns="http://www.hikvision.com/ver20/XMLSchema"><ipVersion>v4</ipVersion><addressingType>dynamic</addressingType><ipAddress>192.168.1.64</ipAddress><subnetMask>255.255.255.0</subnetMask><DefaultGateway><ipAddress>192.168.1.1</ipAddress></DefaultGateway><PrimaryDNS><ipAddress>8.8.8.8</ipAddress></PrimaryDNS></IPAddress>';
        $novo = CftvRegras::alterarIpXml($get, '10.20.30.15', '255.255.255.0', '10.20.30.254');
        $x = CftvRegras::xml($novo);
        $this->assertSame('10.20.30.15', CftvRegras::campoXml($x, 'ipAddress'));
        $this->assertSame('static', CftvRegras::campoXml($x, 'addressingType'));
        $this->assertStringContainsString('<DefaultGateway><ipAddress>10.20.30.254</ipAddress>', $novo);
        $this->assertStringContainsString('<PrimaryDNS><ipAddress>8.8.8.8</ipAddress>', $novo, 'resto do documento intacto');
        $this->assertNull(CftvRegras::alterarIpXml('<x/>', '1.1.1.1', '', ''));
    }

    public function testCanaisDoNvrECanalLivre(): void
    {
        $xml = '<InputProxyChannelList xmlns="http://www.hikvision.com/ver20/XMLSchema"><InputProxyChannel><id>1</id><sourceInputPortDescriptor><ipAddress>10.0.0.3</ipAddress></sourceInputPortDescriptor></InputProxyChannel><InputProxyChannel><id>3</id><sourceInputPortDescriptor><ipAddress>10.0.0.9</ipAddress></sourceInputPortDescriptor></InputProxyChannel></InputProxyChannelList>';
        $c = CftvRegras::canaisNvr($xml);
        $this->assertSame([1 => '10.0.0.3', 3 => '10.0.0.9'], $c);
        $this->assertSame(2, CftvRegras::canalLivre($c));
        $this->assertSame(7, CftvRegras::canalLivre($c, 7));
        $this->assertSame(2, CftvRegras::canalLivre($c, 3), 'desejado ocupado -> menor livre');
        $this->assertNull(CftvRegras::canalLivre([1 => 'a', 2 => 'b'], 0, 2));
    }

    public function testXmlCanalEscapaSenhaENome(): void
    {
        $x = CftvRegras::xmlCanal(5, 'CAM <07>', '10.0.0.5', 'admin', 'S&nh@<1>');
        $this->assertNotNull(CftvRegras::xml($x));
        $this->assertStringContainsString('<password>S&amp;nh@&lt;1&gt;</password>', $x);
        $this->assertStringContainsString('<managePortNo>8000</managePortNo>', $x);
    }

    public function testMensagensDeErro(): void
    {
        $dup = '<ResponseStatus><statusCode>6</statusCode><subStatusCode>ModifiedIpCannotBeDuplicate</subStatusCode></ResponseStatus>';
        $this->assertStringContainsString('outro canal com esse IP', CftvRegras::mensagemErroIsapi(400, $dup, 'NVR'));
        $this->assertStringContainsString('VPN', CftvRegras::mensagemErroIsapi(0, '', 'NVR'));
        $this->assertStringContainsString('senha recusados', CftvRegras::mensagemErroIsapi(401, '', 'NVR'));
    }

    /* ------------------------------------------------ cripto */

    public function testAtivacaoIdaEVolta(): void
    {
        foreach (HikvisionAtivacao::VARIANTES as $v) {
            $k = HikvisionAtivacao::gerarChaves();
            $aleatorio = bin2hex(random_bytes(16));
            $desafio = HikvisionAtivacao::simularDesafio($k['modulo_b64'], $aleatorio);
            $this->assertSame($aleatorio, HikvisionAtivacao::decifrarChallenge($desafio, $k['privada']));
            $campo = HikvisionAtivacao::cifrarSenha($aleatorio, 'Jj@Cftv2026', $v);
            $this->assertSame('Jj@Cftv2026', HikvisionAtivacao::simularDecifrarSenha($campo, $aleatorio), $v);
        }
    }

    public function testCofreDeSenha(): void
    {
        $_ENV['APP_ENCRYPTION_KEY'] = 'chave-de-teste';
        $c = CftvCripto::cifrar('Jj@Cftv2026');
        $this->assertNotSame('Jj@Cftv2026', $c);
        $this->assertNotSame($c, CftvCripto::cifrar('Jj@Cftv2026'), 'IV aleatório');
        $this->assertSame('Jj@Cftv2026', CftvCripto::decifrar($c));
        $this->assertSame('', CftvCripto::decifrar(null));
    }

    /* ------------------------------------------------ fluxo completo (simulador) */

    private static $proc;
    private static int $porta = 0;
    private static string $estado = '';

    private function subirSimulador(array $estado): void
    {
        if (! function_exists('proc_open')) {
            $this->markTestSkipped('proc_open indisponível');
        }
        self::$estado = tempnam(sys_get_temp_dir(), 'hiksim');
        file_put_contents(self::$estado, json_encode($estado));
        $s = stream_socket_server('tcp://127.0.0.1:0');
        self::$porta = (int) substr(strrchr(stream_socket_get_name($s, false), ':'), 1);
        fclose($s);
        $raiz = realpath(__DIR__ . '/../..');
        self::$proc = proc_open(
            [PHP_BINARY, '-S', '0.0.0.0:' . self::$porta, $raiz . '/tests/simuladores/hikvision_sim.php'],
            [['pipe', 'r'], ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'], ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w']],
            $pipes,
            $raiz,
            ['SIM_STATE' => self::$estado] + getenv()
        );
        for ($i = 0; $i < 50; $i++) {
            $f = @fsockopen('127.0.0.1', self::$porta, $e, $m, 0.1);
            if ($f) {
                fclose($f);
                return;
            }
            usleep(100000);
        }
        $this->fail('simulador não subiu');
    }

    protected function tearDown(): void
    {
        if (self::$proc) {
            proc_terminate(self::$proc);
            proc_close(self::$proc);
            self::$proc = null;
        }
        if (self::$estado && file_exists(self::$estado)) {
            unlink(self::$estado);
        }
    }

    private function ctx(array $extra = []): array
    {
        return $extra + [
            'prov_ip' => '127.0.0.64', 'prov_porta' => self::$porta,
            'cam_usuario' => 'admin', 'cam_senha' => 'Jj@Cftv2026',
            'prefixo' => '127.0.0', 'mascara' => '255.255.255.0', 'gateway' => '127.0.0.254',
            'faixas' => CftvRegras::FAIXAS_PADRAO, 'reservados' => '', 'usados' => ['127.0.0.3'],
            'nvr' => ['ip' => '127.0.0.241', 'porta' => self::$porta, 'https' => false, 'usuario' => 'admin', 'senha' => 'Nvr@2026x'],
            'ponto' => ['identificacao' => 'CAM-07', 'ip' => '', 'canal' => '7'],
        ];
    }

    private function rodar(Provisionador $p, array $job, int $max = 20): array
    {
        for ($i = 0; $i < $max; $i++) {
            $r = $p->passo($job);
            $job = $r['job'];
            if (! $r['ok'] || $r['concluido']) {
                return $r;
            }
        }
        $this->fail('não terminou');
    }

    private function estado(): array
    {
        return json_decode(file_get_contents(self::$estado), true);
    }

    public function testFluxoCompletoCameraDeFabrica(): void
    {
        $this->subirSimulador([
            'cam_ip' => '127.0.0.64', 'cam_serial' => 'DS-2CD1043G2-I20240101AAWRK12345678', 'cam_model' => 'DS-2CD1043G2-I',
            'nvr_ip' => '127.0.0.241', 'nvr_user' => 'admin', 'nvr_pass' => 'Nvr@2026x', 'canais' => [1 => ['ip' => '127.0.0.9', 'pass' => 'x', 'name' => 'CAM-01']],
        ]);
        $p = new Provisionador($this->ctx(), null, fn ($ip) => false, null, fn ($s) => null);
        $r = $this->rodar($p, Provisionador::novoJob('K12345678'));

        $this->assertTrue($r['ok'], $r['mensagem']);
        $this->assertTrue($r['concluido']);
        $d = $r['job']['dados'];
        $this->assertSame('127.0.0.4', $d['ip'], '1º livre da faixa (o .3 já é de outro ponto)');
        $this->assertSame(7, $d['canal'], 'canal planejado no ponto');
        $this->assertSame('DS-2CD1043G2-I', $d['modelo']);
        $this->assertSame('DS-2CD1043G2-I20240101AAWRK12345678', $d['serial']);

        $e = $this->estado();
        $this->assertSame('Jj@Cftv2026', $e['cam_pass'], 'câmera ativada com a senha do projeto');
        $this->assertSame('127.0.0.4', $e['cam_ip']);
        $this->assertSame('127.0.0.254', $e['cam_gw']);
        $this->assertSame('127.0.0.4', $e['canais'][7]['ip']);
        $this->assertSame('CAM-07', $e['canais'][7]['name']);
        $etapas = array_column($r['job']['log'], 'etapa');
        $this->assertSame(['localizar', 'ativar', 'conferir', 'ip', 'aguardar', 'nvr', 'online'], $etapas);
    }

    public function testSerialDiferenteParaAntesDeMexerNaRede(): void
    {
        $this->subirSimulador([
            'cam_ip' => '127.0.0.64', 'cam_serial' => 'DS-2CD1043G2-I20240101AAWRK99999999', 'cam_model' => 'X',
            'nvr_ip' => '127.0.0.241', 'nvr_user' => 'admin', 'nvr_pass' => 'Nvr@2026x',
        ]);
        $p = new Provisionador($this->ctx(), null, fn ($ip) => false, null, fn ($s) => null);
        $r = $this->rodar($p, Provisionador::novoJob('K12345678'));
        $this->assertFalse($r['ok']);
        $this->assertSame('conferir', $r['job']['etapa']);
        $this->assertStringContainsString('K99999999', $r['mensagem']);
        $this->assertSame('127.0.0.64', $this->estado()['cam_ip'], 'IP não foi alterado');
    }

    public function testSemCameraNoIpDeProvisionamento(): void
    {
        $this->subirSimulador(['cam_ip' => '127.0.0.99', 'nvr_ip' => '127.0.0.241', 'nvr_user' => 'admin', 'nvr_pass' => 'x']);
        $p = new Provisionador($this->ctx(['prov_ip' => '127.0.0.64']), null, fn ($ip) => false, null, fn ($s) => null);
        $r = $p->passo(Provisionador::novoJob('K12345678'));
        // 503 do simulador (ninguém no IP) não é 403 nem ativa com a senha -> erro claro
        $this->assertFalse($r['ok']);
    }

    public function testIpEmUsoNaRedePulaParaOProximo(): void
    {
        $this->subirSimulador([
            'cam_ip' => '127.0.0.64', 'cam_serial' => 'SERIALK12345678', 'cam_model' => 'M',
            'nvr_ip' => '127.0.0.241', 'nvr_user' => 'admin', 'nvr_pass' => 'Nvr@2026x',
        ]);
        $ocupados = ['127.0.0.4' => true, '127.0.0.5' => true];
        $p = new Provisionador($this->ctx(['ponto' => ['identificacao' => 'CAM-02', 'ip' => '', 'canal' => '']]), null, fn ($ip) => isset($ocupados[$ip]), null, fn ($s) => null);
        $r = $this->rodar($p, Provisionador::novoJob('K12345678'));
        $this->assertTrue($r['ok'], $r['mensagem']);
        $this->assertSame('127.0.0.6', $r['job']['dados']['ip']);
        $this->assertSame(1, $r['job']['dados']['canal']);
    }

    public function testSenhaErradaDoNvr(): void
    {
        $this->subirSimulador([
            'cam_ip' => '127.0.0.64', 'cam_serial' => 'SERIALK12345678', 'cam_model' => 'M',
            'nvr_ip' => '127.0.0.241', 'nvr_user' => 'admin', 'nvr_pass' => 'outra',
        ]);
        $p = new Provisionador($this->ctx(), null, fn ($ip) => false, null, fn ($s) => null);
        $r = $this->rodar($p, Provisionador::novoJob('K12345678'));
        $this->assertFalse($r['ok']);
        $this->assertSame('nvr', $r['job']['etapa']);
        $this->assertStringContainsString('senha recusados', $r['mensagem']);
    }
}
