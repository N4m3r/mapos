<?php

namespace Libraries\Cftv;

/**
 * Máquina de etapas do provisionamento de UMA câmera Hikvision de fábrica:
 *   localizar -> ativar -> conferir -> ip -> aguardar -> nvr -> online -> concluido
 *
 * Sem banco: recebe o contexto (rede do projeto, credenciais, NVR, ponto) e o "job"
 * (estado salvo entre as chamadas) e devolve o job atualizado. Cada chamada faz UMA
 * etapa e dura no máximo ~25 s (as esperas longas viram várias chamadas).
 *
 * Contexto ($ctx):
 *   prov_ip, prov_porta            câmera de fábrica (192.168.1.64 ou o IP mapeado no MikroTik)
 *   cam_usuario, cam_senha         credencial que a câmera vai receber (senha do projeto)
 *   prefixo, mascara, gateway      rede de CFTV do projeto (/24)
 *   faixas, reservados, usados[]   regra de faixas e IPs já cadastrados no projeto
 *   nvr: ip, porta, https, usuario, senha
 *   ponto: identificacao, ip, canal
 *   serial_qr
 */
class Provisionador
{
    public const ESPERA_REBOOT_MAX = 180; // s
    public const ESPERA_ONLINE_MAX = 75;  // s
    public const JANELA_POR_CHAMADA = 20; // s de espera dentro de uma chamada

    private array $ctx;
    /** @var callable(string,int,bool,string,string):IsapiCliente */
    private $fabrica;
    /** @var callable(string):bool */
    private $ipEmUso;
    /** @var callable():int */
    private $agora;
    /** @var callable(int):void */
    private $dormir;

    public function __construct(array $ctx, ?callable $fabrica = null, ?callable $ipEmUso = null, ?callable $agora = null, ?callable $dormir = null)
    {
        $this->ctx = $ctx + ['prov_porta' => 80, 'cam_usuario' => 'admin', 'mascara' => '255.255.255.0', 'gateway' => '', 'faixas' => CftvRegras::FAIXAS_PADRAO, 'reservados' => '', 'usados' => []];
        $this->fabrica = $fabrica ?? fn (string $ip, int $porta, bool $https, string $u, string $s) => new IsapiCliente($ip, $porta, $https, $u, $s);
        $this->ipEmUso = $ipEmUso ?? fn (string $ip) => IsapiCliente::ipEmUso($ip);
        $this->agora = $agora ?? 'time';
        $this->dormir = $dormir ?? 'sleep';
    }

    private function agora(): int
    {
        return (int) ($this->agora)();
    }

    private function dormir(int $s): void
    {
        ($this->dormir)($s);
    }

    private function cam(string $ip, bool $comSenha = true): IsapiCliente
    {
        return ($this->fabrica)($ip, (int) $this->ctx['prov_porta'], false, $comSenha ? $this->ctx['cam_usuario'] : '', $comSenha ? $this->ctx['cam_senha'] : '');
    }

    private function nvr(): IsapiCliente
    {
        $n = $this->ctx['nvr'];

        return ($this->fabrica)($n['ip'], (int) ($n['porta'] ?? 80), ! empty($n['https']), (string) $n['usuario'], (string) $n['senha']);
    }

    /** Novo job. */
    public static function novoJob(string $serialQr): array
    {
        return ['etapa' => 'localizar', 'serial_qr' => $serialQr, 'dados' => [], 'log' => []];
    }

    /**
     * Executa a etapa atual.
     * @return array{job:array, ok:bool, pendente:bool, concluido:bool, mensagem:string, progresso:int}
     */
    public function passo(array $job): array
    {
        $etapa = $job['etapa'] ?? 'localizar';
        $metodo = 'etapa' . ucfirst($etapa);
        if ($etapa === 'concluido' || ! method_exists($this, $metodo)) {
            return $this->fim($job, true, false, 'Câmera já configurada.');
        }
        try {
            return $this->$metodo($job);
        } catch (\Throwable $e) {
            return $this->erro($job, 'Falha inesperada: ' . $e->getMessage());
        }
    }

    /* --------------------------------------------------------- respostas */

    private function avancar(array $job, string $msg): array
    {
        $job['log'][] = ['etapa' => $job['etapa'], 'ok' => true, 'msg' => $msg, 't' => $this->agora()];
        $prox = CftvRegras::proximaEtapa($job['etapa']) ?? 'concluido';
        $job['etapa'] = $prox;
        $job['desde'] = $this->agora();

        return ['job' => $job, 'ok' => true, 'pendente' => false, 'concluido' => $prox === 'concluido', 'mensagem' => $msg, 'progresso' => CftvRegras::progresso($prox)];
    }

    private function pular(array $job, string $para, string $msg): array
    {
        $job['log'][] = ['etapa' => $job['etapa'], 'ok' => true, 'msg' => $msg, 't' => $this->agora()];
        $job['etapa'] = $para;
        $job['desde'] = $this->agora();

        return ['job' => $job, 'ok' => true, 'pendente' => false, 'concluido' => false, 'mensagem' => $msg, 'progresso' => CftvRegras::progresso($para)];
    }

    private function aguardando(array $job, string $msg): array
    {
        return ['job' => $job, 'ok' => true, 'pendente' => true, 'concluido' => false, 'mensagem' => $msg, 'progresso' => CftvRegras::progresso($job['etapa'])];
    }

    private function erro(array $job, string $msg): array
    {
        $job['log'][] = ['etapa' => $job['etapa'] ?? '?', 'ok' => false, 'msg' => $msg, 't' => $this->agora()];
        $job['erro'] = $msg;

        return ['job' => $job, 'ok' => false, 'pendente' => false, 'concluido' => false, 'mensagem' => $msg, 'progresso' => CftvRegras::progresso($job['etapa'] ?? 'localizar')];
    }

    private function fim(array $job, bool $ok, bool $pendente, string $msg): array
    {
        return ['job' => $job, 'ok' => $ok, 'pendente' => $pendente, 'concluido' => ($job['etapa'] ?? '') === 'concluido', 'mensagem' => $msg, 'progresso' => 100];
    }

    /* --------------------------------------------------------- etapas */

    private function etapaLocalizar(array $job): array
    {
        $ip = $this->ctx['prov_ip'];
        [$http] = $this->cam($ip, false)->req('GET', '/ISAPI/System/deviceInfo', null, false);
        if ($http === 0) {
            return $this->erro($job, "Nenhuma câmera respondeu em {$ip}. Ligue UMA câmera nova por vez na rede de CFTV, confira o PoE e a rota/VPN até o MikroTik.");
        }
        if ($http === 403) {
            return $this->avancar($job, "Câmera de fábrica encontrada em {$ip}.");
        }
        // Já ativada: só segue se a senha do projeto funcionar
        [$h2] = $this->cam($ip)->req('GET', '/ISAPI/System/deviceInfo');
        if ($h2 === 200) {
            $job['dados']['ja_ativada'] = true;

            return $this->pular($job, 'conferir', "A câmera em {$ip} já estava ativada com a senha do projeto.");
        }

        return $this->erro($job, "A câmera em {$ip} já está ativada com outra senha. Restaure-a para o padrão de fábrica (botão reset) ou use a senha do projeto.");
    }

    private function etapaAtivar(array $job): array
    {
        $ip = $this->ctx['prov_ip'];
        $cli = $this->cam($ip, false);
        $ultimo = '';
        foreach (HikvisionAtivacao::VARIANTES as $var) {
            $k = HikvisionAtivacao::gerarChaves();
            [$h, $corpo] = $cli->req('POST', '/ISAPI/Security/challenge', HikvisionAtivacao::xmlChallenge($k['modulo_b64']), false);
            $chave = CftvRegras::campoXml(CftvRegras::xml($corpo), 'key');
            if ($h !== 200 || ! $chave) {
                return $this->erro($job, CftvRegras::mensagemErroIsapi($h, $corpo, 'Ativação (desafio)'));
            }
            $aleatorio = HikvisionAtivacao::decifrarChallenge($chave, $k['privada']);
            $senhaCif = HikvisionAtivacao::cifrarSenha($aleatorio, $this->ctx['cam_senha'], $var);
            [$h2, $c2] = $cli->req('PUT', '/ISAPI/System/activate', HikvisionAtivacao::xmlAtivar($senhaCif), false);
            [$st, $sub] = CftvRegras::statusIsapi($c2);
            if ($h2 === 200 && ($st === 1 || $st === 0)) {
                // confirma que a senha nova entra
                for ($i = 0; $i < 4; $i++) {
                    [$h3] = $this->cam($ip)->req('GET', '/ISAPI/System/deviceInfo');
                    if ($h3 === 200) {
                        $job['dados']['ativacao_variante'] = $var;

                        return $this->avancar($job, 'Câmera ativada com a senha do projeto.');
                    }
                    $this->dormir(2);
                }

                return $this->erro($job, 'A câmera aceitou a ativação, mas a senha do projeto não entrou. Confira a política de senha.');
            }
            if ($sub === 'riskPassword') {
                return $this->erro($job, 'A câmera recusou a senha do projeto por ser fraca. Ajuste a senha das câmeras na Rede de CFTV do projeto.');
            }
            $ultimo = CftvRegras::mensagemErroIsapi($h2, $c2, 'Ativação');
        }

        return $this->erro($job, $ultimo ?: 'A câmera não aceitou a ativação.');
    }

    private function etapaConferir(array $job): array
    {
        $ip = $this->ctx['prov_ip'];
        [$h, $corpo] = $this->cam($ip)->req('GET', '/ISAPI/System/deviceInfo');
        if ($h !== 200) {
            return $this->erro($job, CftvRegras::mensagemErroIsapi($h, $corpo, 'Leitura do serial'));
        }
        $x = CftvRegras::xml($corpo);
        $serial = (string) CftvRegras::campoXml($x, 'serialNumber');
        if (! CftvRegras::serialConfere($job['serial_qr'], $serial)) {
            return $this->erro($job, "A câmera em {$ip} é a de serial {$serial}, não a do QR lido ({$job['serial_qr']}). Deixe ligada só a câmera do QR e tente de novo.");
        }
        $job['dados']['serial'] = $serial;
        $job['dados']['modelo'] = (string) CftvRegras::campoXml($x, 'model');
        $job['dados']['mac'] = (string) CftvRegras::campoXml($x, 'macAddress');

        return $this->avancar($job, 'Serial confere: ' . $serial . ($job['dados']['modelo'] ? ' (' . $job['dados']['modelo'] . ')' : '') . '.');
    }

    /** Escolhe o IP: o planejado no ponto (se livre) ou o próximo livre da faixa. */
    private function escolherIp(): ?string
    {
        $pref = $this->ctx['prefixo'];
        $usados = $this->ctx['usados'];
        $plano = trim((string) ($this->ctx['ponto']['ip'] ?? ''));
        $cands = CftvRegras::candidatosIp($pref, $this->ctx['faixas'], $this->ctx['reservados'], $usados, $this->ctx['gateway']);
        if ($plano !== '' && CftvRegras::naRede($plano, $pref)) {
            array_unshift($cands, $plano);
        }
        $tentados = 0;
        foreach (array_unique($cands) as $ip) {
            if ($tentados++ >= 20) {
                break;
            }
            if (! ($this->ipEmUso)($ip)) {
                return $ip;
            }
        }

        return null;
    }

    private function etapaIp(array $job): array
    {
        $prov = $this->ctx['prov_ip'];
        $destino = $this->escolherIp();
        if ($destino === null) {
            return $this->erro($job, 'Não há IP livre na faixa de câmeras do projeto. Revise as faixas/reservados na Rede de CFTV.');
        }
        $cli = $this->cam($prov);
        [$h, $xmlGet] = $cli->req('GET', '/ISAPI/System/Network/interfaces/1/ipAddress');
        if ($h !== 200) {
            return $this->erro($job, CftvRegras::mensagemErroIsapi($h, $xmlGet, 'Leitura da rede da câmera'));
        }
        $gw = $this->ctx['gateway'] !== '' ? $this->ctx['gateway'] : $this->ctx['prefixo'] . '.254';
        $novo = CftvRegras::alterarIpXml($xmlGet, $destino, $this->ctx['mascara'], $gw);
        if ($novo === null) {
            return $this->erro($job, 'Resposta de rede da câmera em formato inesperado.');
        }
        [$h2, $c2] = $cli->req('PUT', '/ISAPI/System/Network/interfaces/1/ipAddress', $novo);
        [$st] = CftvRegras::statusIsapi($c2);
        if ($h2 !== 200 || ! in_array($st, [1, 7], true)) {
            return $this->erro($job, CftvRegras::mensagemErroIsapi($h2, $c2, 'Troca de IP'));
        }
        // A troca só vale depois de reiniciar (statusCode 7 = rebootRequired)
        $cli->req('PUT', '/ISAPI/System/reboot');
        $job['dados']['ip'] = $destino;

        return $this->avancar($job, "IP {$destino} gravado. Câmera reiniciando…");
    }

    private function etapaAguardar(array $job): array
    {
        $ip = $job['dados']['ip'];
        $limite = $this->agora() + self::JANELA_POR_CHAMADA;
        do {
            [$h, $corpo] = $this->cam($ip)->req('GET', '/ISAPI/System/deviceInfo');
            if ($h === 200) {
                $serial = (string) CftvRegras::campoXml(CftvRegras::xml($corpo), 'serialNumber');
                if ($serial !== '' && ! CftvRegras::serialConfere($job['serial_qr'], $serial)) {
                    return $this->erro($job, "O IP {$ip} respondeu com outra câmera ({$serial}). Há IP duplicado na rede.");
                }

                return $this->avancar($job, "Câmera respondendo em {$ip}.");
            }
            if ($this->agora() >= $limite) {
                break;
            }
            $this->dormir(3);
        } while (true);
        $passou = $this->agora() - (int) ($job['desde'] ?? $this->agora());
        if ($passou >= self::ESPERA_REBOOT_MAX) {
            return $this->erro($job, "A câmera não voltou em {$ip}. Confira se o servidor alcança a rede {$this->ctx['prefixo']}.0/24 pela VPN/MikroTik.");
        }

        return $this->aguardando($job, "Câmera reiniciando… ({$passou}s)");
    }

    private function etapaNvr(array $job): array
    {
        $ip = $job['dados']['ip'];
        $cli = $this->nvr();
        [$h, $lista] = $cli->req('GET', '/ISAPI/ContentMgmt/InputProxy/channels');
        if ($h !== 200) {
            return $this->erro($job, CftvRegras::mensagemErroIsapi($h, $lista, 'Gravador ' . $this->ctx['nvr']['ip']));
        }
        $canais = CftvRegras::canaisNvr($lista);
        $existente = array_search($ip, $canais, true);
        if ($existente !== false) {
            $job['dados']['canal'] = (int) $existente;

            return $this->avancar($job, "O gravador já tinha a câmera no canal {$existente}.");
        }
        $desejado = (int) preg_replace('/\D/', '', (string) ($this->ctx['ponto']['canal'] ?? ''));
        $canal = CftvRegras::canalLivre($canais, $desejado);
        if ($canal === null) {
            return $this->erro($job, 'O gravador não tem canal livre.');
        }
        $nome = (string) ($this->ctx['ponto']['identificacao'] ?? ('CAM ' . $canal));
        $xml = CftvRegras::xmlCanal($canal, $nome, $ip, $this->ctx['cam_usuario'], $this->ctx['cam_senha']);
        [$h2, $c2] = $cli->req('POST', '/ISAPI/ContentMgmt/InputProxy/channels', $xml);
        [$st] = CftvRegras::statusIsapi($c2);
        if (! in_array($h2, [200, 201], true) || ($st !== 0 && $st !== 1)) {
            return $this->erro($job, CftvRegras::mensagemErroIsapi($h2, $c2, 'Cadastro no gravador'));
        }
        $job['dados']['canal'] = $canal;
        if ($desejado > 0 && $desejado !== $canal) {
            $job['dados']['aviso_canal'] = "Canal {$desejado} ocupado no gravador; usado o {$canal}.";
        }

        return $this->avancar($job, "Câmera adicionada no canal {$canal} do gravador.");
    }

    private function etapaOnline(array $job): array
    {
        $canal = (int) $job['dados']['canal'];
        $cli = $this->nvr();
        $limite = $this->agora() + self::JANELA_POR_CHAMADA;
        do {
            [$h, $corpo] = $cli->req('GET', '/ISAPI/ContentMgmt/InputProxy/channels/status');
            if ($h === 200 && CftvRegras::canalOnline($corpo, $canal) === true) {
                return $this->avancar($job, "Canal {$canal} online e gravando no gravador.");
            }
            if ($this->agora() >= $limite) {
                break;
            }
            $this->dormir(3);
        } while (true);
        $passou = $this->agora() - (int) ($job['desde'] ?? $this->agora());
        if ($passou >= self::ESPERA_ONLINE_MAX) {
            return $this->erro($job, "O canal {$canal} foi criado mas não ficou online. Confira se o gravador alcança {$job['dados']['ip']} (mesma VLAN) e a porta 8000.");
        }

        return $this->aguardando($job, "Aguardando o canal {$canal} ficar online… ({$passou}s)");
    }
}
