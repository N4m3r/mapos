<?php

defined('BASEPATH') or exit('No direct script access allowed');

use Libraries\Cftv\CftvRegras;
use Libraries\Cftv\IsapiCliente;
use Libraries\Cftv\Provisionador;

/**
 * Provisionamento de câmeras Hikvision pelo QR do serial (ADR-016).
 *
 * O servidor do MapOS alcança a rede de CFTV de cada projeto pela VPN do MikroTik
 * (o MikroTik só roteia; a configuração dele é manual — ver docs/PROVISIONAMENTO-CFTV.md).
 *
 * Gestão (eObras): salvarRede, salvarNvr, testarNvr.
 * Campo (eProvisionarCftv + acesso ao projeto): iniciar, passo, repetir, cancelar.
 */
class Provisionamento extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('obras_model');
        $this->load->model('obra_pontos_model');
        $this->load->model('cftv_model');
        if (! self::ativo($this->data['configuration'] ?? [])) {
            if ($this->input->is_ajax_request()) {
                $this->output->set_status_header(403)->set_content_type('application/json')
                    ->set_output(json_encode(['ok' => false, 'mensagem' => 'A configuração de câmera pelo QR está desativada (Configurações do sistema).']))
                    ->_display();
                exit;
            }
            $this->session->set_flashdata('error', 'A configuração de câmera pelo QR está desativada (Configurações do sistema).');
            redirect(base_url());
        }
    }

    /** Chave geral do sistema (Configurações): desativada por padrão. */
    public static function ativo(array $configuration)
    {
        return ($configuration['cftv_qr_ativo'] ?? '0') === '1';
    }

    private function json(array $d, int $status = 200)
    {
        $this->output->set_status_header($status)->set_content_type('application/json')->set_output(json_encode($d));

        return null;
    }

    private function pode($perm)
    {
        return $this->permission->checkPermission($this->session->userdata('permissao'), $perm);
    }

    private function uid()
    {
        return (int) $this->session->userdata('id_admin');
    }

    /** Projeto acessível ao usuário (gestão de projetos ou membro da equipe). */
    private function obraAcessivel($obra_id)
    {
        $obra = $obra_id ? $this->obras_model->getObra($obra_id) : null;
        if (! $obra) {
            return null;
        }
        if ($this->pode('vObras') || $this->obras_model->usuarioTemAcesso($obra_id, $this->uid())) {
            return $obra;
        }

        return null;
    }

    private function voltar($obra_id, $tipo, $msg)
    {
        $this->session->set_flashdata($tipo, $msg);
        redirect('obras/visualizar/' . (int) $obra_id . '#pontos');
    }

    /* ================================================================ GESTÃO */

    public function salvarRede()
    {
        $this->precisa('eObras', 'Você não tem permissão para editar Projetos.');
        $obra_id = (int) $this->input->post('obra_id');
        if (! $this->cftv_model->disponivel() || ! $this->obras_model->getObra($obra_id)) {
            return $this->voltar($obra_id, 'error', 'Projeto não encontrado ou banco desatualizado (rode as migrações).');
        }
        $rede = trim((string) $this->input->post('rede'));
        $prefixo = CftvRegras::prefixoRede($rede);
        if ($prefixo === null || ! CftvRegras::ipPrivado($prefixo . '.1')) {
            return $this->voltar($obra_id, 'error', 'Informe a rede de CFTV como 10.20.30.0/24 (só redes privadas /24).');
        }
        $gw = trim((string) $this->input->post('gateway'));
        if ($gw !== '' && ! CftvRegras::naRede($gw, $prefixo)) {
            return $this->voltar($obra_id, 'error', 'O gateway precisa estar dentro da rede ' . $prefixo . '.0/24.');
        }
        $faixas = trim((string) $this->input->post('faixas')) ?: CftvRegras::FAIXAS_PADRAO;
        if (CftvRegras::expandirFaixas($faixas) === null) {
            return $this->voltar($obra_id, 'error', 'Faixas inválidas. Use o formato 3-100,129-239.');
        }
        $prov = trim((string) $this->input->post('ip_provisionamento')) ?: CftvRegras::IP_FABRICA_HIKVISION;
        if (! CftvRegras::ipPrivado($prov)) {
            return $this->voltar($obra_id, 'error', 'IP de provisionamento inválido (use 192.168.1.64 ou o IP mapeado no MikroTik).');
        }
        $senha = (string) $this->input->post('cam_senha', false);
        $senha2 = (string) $this->input->post('cam_senha2', false);
        $atual = $this->cftv_model->getRede($obra_id);
        if ($senha !== '' || ! $atual || empty($atual->cam_senha)) {
            if ($senha === '') {
                return $this->voltar($obra_id, 'error', 'Defina a senha que as câmeras novas vão receber.');
            }
            if ($senha !== $senha2) {
                return $this->voltar($obra_id, 'error', 'As senhas das câmeras não conferem.');
            }
            if ($e = CftvRegras::erroSenhaHikvision($senha)) {
                return $this->voltar($obra_id, 'error', $e);
            }
        }
        $usuario = preg_replace('/[^A-Za-z0-9_.-]/', '', (string) $this->input->post('cam_usuario')) ?: 'admin';
        try {
            $this->cftv_model->salvarRede($obra_id, [
                'rede' => $prefixo . '.0/24',
                'gateway' => $gw !== '' ? $gw : null,
                'faixas' => mb_substr($faixas, 0, 120),
                'reservados' => mb_substr(trim((string) $this->input->post('reservados')), 0, 255) ?: null,
                'ip_provisionamento' => $prov,
                'cam_usuario' => mb_substr($usuario, 0, 32),
                'observacao' => mb_substr(trim((string) $this->input->post('observacao')), 0, 255) ?: null,
            ], $senha !== '' ? $senha : null, $this->uid());
        } catch (\Throwable $e) {
            return $this->voltar($obra_id, 'error', $e->getMessage());
        }
        log_info('Salvou a rede de CFTV da obra ' . $obra_id);

        return $this->voltar($obra_id, 'success', 'Rede de CFTV salva.');
    }

    public function salvarNvr()
    {
        $this->precisa('eObras', 'Você não tem permissão para editar Projetos.');
        $obra_id = (int) $this->input->post('obra_id');
        $ponto_id = (int) $this->input->post('ponto_id');
        $p = $ponto_id ? $this->obra_pontos_model->getPonto($ponto_id) : null;
        if (! $p || (int) $p->obra_id !== $obra_id || $p->tipo !== 'nvr') {
            return $this->voltar($obra_id, 'error', 'Gravador não encontrado neste projeto.');
        }
        if (empty($p->ip) || ! CftvRegras::ipPrivado(trim($p->ip))) {
            return $this->voltar($obra_id, 'error', 'Cadastre primeiro o IP (privado) do gravador ' . $p->identificacao . ' no ponto.');
        }
        $porta = (int) $this->input->post('porta_http') ?: 80;
        if ($porta < 1 || $porta > 65535) {
            return $this->voltar($obra_id, 'error', 'Porta HTTP inválida.');
        }
        $senha = (string) $this->input->post('senha', false);
        try {
            $this->cftv_model->salvarNvrAcesso($ponto_id, $obra_id, [
                'usuario' => mb_substr(preg_replace('/[^A-Za-z0-9_.-]/', '', (string) $this->input->post('usuario')) ?: 'admin', 0, 32),
                'porta_http' => $porta,
                'https' => $this->input->post('https') ? 1 : 0,
            ], $senha !== '' ? $senha : null);
        } catch (\Throwable $e) {
            return $this->voltar($obra_id, 'error', $e->getMessage());
        }

        return $this->voltar($obra_id, 'success', 'Acesso do gravador ' . $p->identificacao . ' salvo. Use "Testar" para conferir.');
    }

    /** AJAX: testa o login no NVR e lê modelo/serial. */
    public function testarNvr()
    {
        if (! $this->pode('eObras')) {
            return $this->json(['ok' => false, 'mensagem' => 'Sem permissão.'], 403);
        }
        $obra_id = (int) $this->input->post('obra_id');
        $ponto_id = (int) $this->input->post('ponto_id');
        try {
            $c = $this->cftv_model->credencialNvr($ponto_id, $obra_id);
            if (! $c) {
                return $this->json(['ok' => false, 'mensagem' => 'Cadastre IP, usuário e senha do gravador primeiro.']);
            }
            $cli = new IsapiCliente($c['ip'], $c['porta'], $c['https'], $c['usuario'], $c['senha'], 6);
            [$h, $corpo] = $cli->req('GET', '/ISAPI/System/deviceInfo');
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'mensagem' => $e->getMessage()]);
        }
        if ($h !== 200) {
            return $this->json(['ok' => false, 'mensagem' => CftvRegras::mensagemErroIsapi($h, $corpo, 'Gravador ' . $c['ip'])]);
        }
        $x = CftvRegras::xml($corpo);
        $modelo = (string) CftvRegras::campoXml($x, 'model');
        $this->cftv_model->marcarNvrTestado($ponto_id, $modelo);

        return $this->json(['ok' => true, 'mensagem' => 'Conectado: ' . $modelo . ' · ' . CftvRegras::campoXml($x, 'serialNumber')]);
    }

    /* ================================================================ CAMPO */

    /** Monta o contexto do Provisionador para um job (decifra senhas aqui, só em memória). */
    private function contexto($obra_id, $ponto, $nvr_ponto_id)
    {
        $rede = $this->cftv_model->getRede($obra_id);
        if (! $rede || empty($rede->cam_senha)) {
            throw new RuntimeException('A rede de CFTV deste projeto ainda não foi configurada pelo escritório.');
        }
        $nvr = $this->cftv_model->credencialNvr($nvr_ponto_id, $obra_id);
        if (! $nvr) {
            throw new RuntimeException('O gravador escolhido não tem acesso cadastrado (IP/usuário/senha).');
        }
        $usados = array_values(array_diff($this->cftv_model->ipsUsados($obra_id), [trim((string) $ponto->ip)]));

        return [
            'prov_ip' => $rede->ip_provisionamento,
            'prov_porta' => 80,
            'cam_usuario' => $rede->cam_usuario ?: 'admin',
            'cam_senha' => \Libraries\Cftv\CftvCripto::decifrar($rede->cam_senha),
            'prefixo' => CftvRegras::prefixoRede($rede->rede),
            'mascara' => '255.255.255.0',
            'gateway' => (string) $rede->gateway,
            'faixas' => $rede->faixas,
            'reservados' => (string) $rede->reservados,
            'usados' => $usados,
            'nvr' => $nvr,
            'ponto' => ['identificacao' => $ponto->identificacao, 'ip' => (string) $ponto->ip, 'canal' => (string) $ponto->canal],
        ];
    }

    /** Job salvo -> resposta para a tela. */
    private function resposta($row, array $r = [])
    {
        $job = json_decode((string) $row->dados, true) ?: [];

        return [
            'ok' => $r['ok'] ?? ($row->situacao !== 'erro'),
            'id' => (int) $row->id,
            'etapa' => $row->etapa,
            'situacao' => $row->situacao,
            'pendente' => $r['pendente'] ?? false,
            'concluido' => $row->situacao === 'concluido',
            'mensagem' => $r['mensagem'] ?? (string) $row->mensagem,
            'progresso' => $row->situacao === 'concluido' ? 100 : CftvRegras::progresso($row->etapa),
            'etapas' => CftvRegras::etapas(),
            'log' => array_map(fn ($l) => ['etapa' => $l['etapa'], 'ok' => $l['ok'], 'msg' => $l['msg']], $job['log'] ?? []),
            'ip' => $row->ip,
            'canal' => $row->canal !== null ? (int) $row->canal : null,
        ];
    }

    private function jobDoUsuario($id)
    {
        $row = $id ? $this->cftv_model->get($id) : null;
        if (! $row || ! $this->obraAcessivel((int) $row->obra_id)) {
            return null;
        }

        return $row;
    }

    /** AJAX: começa a configurar a câmera do ponto com o serial lido no QR. */
    public function iniciar()
    {
        if (! $this->pode('eProvisionarCftv')) {
            return $this->json(['ok' => false, 'mensagem' => 'Você não tem permissão para configurar câmeras.'], 403);
        }
        if (! $this->cftv_model->disponivel()) {
            return $this->json(['ok' => false, 'mensagem' => 'Banco desatualizado: peça para rodar as migrações.']);
        }
        $obra_id = (int) $this->input->post('obra_id');
        $ponto_id = (int) $this->input->post('ponto_id');
        $nvr_id = (int) $this->input->post('nvr_ponto_id');
        $serial = CftvRegras::extrairSerial((string) $this->input->post('qr'));
        if (! $this->obraAcessivel($obra_id)) {
            return $this->json(['ok' => false, 'mensagem' => 'Você não tem acesso a este projeto.'], 403);
        }
        $ponto = $ponto_id ? $this->obra_pontos_model->getPonto($ponto_id) : null;
        if (! $ponto || (int) $ponto->obra_id !== $obra_id || $ponto->tipo !== 'camera') {
            return $this->json(['ok' => false, 'mensagem' => 'Escolha a câmera (ponto) deste projeto.']);
        }
        if ($serial === null) {
            return $this->json(['ok' => false, 'mensagem' => 'Não encontrei um número de série no QR lido. Leia o QR da etiqueta da câmera ou digite o serial.']);
        }
        if ($outro = $this->cftv_model->emAndamentoNoProjeto($obra_id)) {
            return $this->json(['ok' => false, 'mensagem' => 'Outra câmera deste projeto está sendo configurada agora (pedido #' . (int) $outro->id . '). Aguarde terminar: as câmeras novas usam o mesmo IP de fábrica.']);
        }
        foreach ($this->obra_pontos_model->getPontos($obra_id) as $pt) {
            if ((int) $pt->idPonto !== $ponto_id && ! empty($pt->serie) && CftvRegras::serialConfere($serial, (string) $pt->serie)) {
                return $this->json(['ok' => false, 'mensagem' => 'Este serial já está no ponto ' . $pt->identificacao . '. Confira se leu a etiqueta da câmera certa.']);
            }
        }
        try {
            $this->contexto($obra_id, $ponto, $nvr_id); // valida rede/NVR antes de criar
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'mensagem' => $e->getMessage()]);
        }
        $job = Provisionador::novoJob($serial);
        $id = $this->cftv_model->criar([
            'obra_id' => $obra_id, 'ponto_id' => $ponto_id, 'nvr_ponto_id' => $nvr_id,
            'serial_qr' => mb_substr($serial, 0, 80), 'etapa' => 'localizar', 'situacao' => 'andamento',
            'dados' => json_encode($job), 'usuario_id' => $this->uid(),
        ]);
        log_info("Iniciou provisionamento #{$id} da câmera {$ponto->identificacao} (serial {$serial}) na obra {$obra_id}");

        return $this->json($this->resposta($this->cftv_model->get($id), ['mensagem' => 'Serial ' . $serial . ' lido. Configurando…']));
    }

    /** AJAX: executa a próxima etapa (o navegador chama em sequência até concluir). */
    public function passo()
    {
        if (! $this->pode('eProvisionarCftv')) {
            return $this->json(['ok' => false, 'mensagem' => 'Sem permissão.'], 403);
        }
        $row = $this->jobDoUsuario((int) $this->input->post('id'));
        if (! $row) {
            return $this->json(['ok' => false, 'mensagem' => 'Pedido não encontrado.'], 404);
        }
        if ($row->situacao !== 'andamento') {
            return $this->json($this->resposta($row));
        }
        @set_time_limit(60);
        @ignore_user_abort(true); // não deixar a câmera no meio de uma troca de IP se o celular perder sinal
        $ponto = $this->obra_pontos_model->getPonto((int) $row->ponto_id);
        try {
            $ctx = $this->contexto((int) $row->obra_id, $ponto, (int) $row->nvr_ponto_id);
        } catch (\Throwable $e) {
            $this->cftv_model->atualizar($row->id, ['situacao' => 'erro', 'mensagem' => mb_substr($e->getMessage(), 0, 255)]);

            return $this->json($this->resposta($this->cftv_model->get($row->id), ['ok' => false, 'mensagem' => $e->getMessage()]));
        }
        $job = json_decode((string) $row->dados, true) ?: Provisionador::novoJob($row->serial_qr);
        unset($job['erro']);
        $r = (new Provisionador($ctx))->passo($job);
        $job = $r['job'];
        $upd = [
            'etapa' => $job['etapa'],
            'dados' => json_encode($job),
            'mensagem' => mb_substr($r['mensagem'], 0, 255),
            'ip' => $job['dados']['ip'] ?? null,
            'canal' => $job['dados']['canal'] ?? null,
        ];
        if (! $r['ok']) {
            $upd['situacao'] = 'erro';
        } elseif ($r['concluido']) {
            $upd['situacao'] = 'concluido';
            $this->concluir($row, $ponto, $job);
        }
        $this->cftv_model->atualizar($row->id, $upd);

        return $this->json($this->resposta($this->cftv_model->get($row->id), $r));
    }

    /** Grava no ponto o que foi configurado (série, modelo, IP e canal). */
    private function concluir($row, $ponto, array $job)
    {
        $d = $job['dados'];
        $this->obra_pontos_model->editPonto((int) $ponto->idPonto, (int) $row->obra_id, [
            'serie' => mb_substr((string) ($d['serial'] ?? $row->serial_qr), 0, 60),
            'modelo' => ! empty($d['modelo']) ? mb_substr($d['modelo'], 0, 80) : $ponto->modelo,
            'ip' => $d['ip'] ?? $ponto->ip,
            'canal' => isset($d['canal']) ? (string) $d['canal'] : $ponto->canal,
            'atualizado_por' => $this->uid(),
            'atualizado_em' => date('Y-m-d H:i:s'),
        ]);
        log_info("Provisionamento #{$row->id} concluído: {$ponto->identificacao} IP " . ($d['ip'] ?? '?') . ' canal ' . ($d['canal'] ?? '?'));
    }

    /** AJAX: tenta de novo a etapa que falhou (depois de o técnico corrigir o que foi pedido). */
    public function repetir()
    {
        if (! $this->pode('eProvisionarCftv')) {
            return $this->json(['ok' => false, 'mensagem' => 'Sem permissão.'], 403);
        }
        $row = $this->jobDoUsuario((int) $this->input->post('id'));
        if (! $row || $row->situacao !== 'erro') {
            return $this->json(['ok' => false, 'mensagem' => 'Nada para repetir.']);
        }
        if ($outro = $this->cftv_model->emAndamentoNoProjeto((int) $row->obra_id, (int) $row->id)) {
            return $this->json(['ok' => false, 'mensagem' => 'Outra câmera deste projeto está sendo configurada agora. Aguarde.']);
        }
        $job = json_decode((string) $row->dados, true) ?: [];
        unset($job['erro']);
        $job['desde'] = time();
        // Antes da troca de IP a câmera pode ter sido substituída (era a errada / foi resetada):
        // recomeça da localização — essas etapas são seguras de repetir.
        if (in_array($job['etapa'] ?? '', ['localizar', 'ativar', 'conferir'], true)) {
            $job['etapa'] = 'localizar';
            unset($job['dados']['ja_ativada'], $job['dados']['serial'], $job['dados']['modelo'], $job['dados']['mac']);
        }
        $this->cftv_model->atualizar($row->id, ['situacao' => 'andamento', 'etapa' => $job['etapa'], 'dados' => json_encode($job), 'mensagem' => 'Tentando de novo…']);

        return $this->json($this->resposta($this->cftv_model->get($row->id)));
    }

    public function cancelar()
    {
        $row = $this->jobDoUsuario((int) $this->input->post('id'));
        if ($row && $row->situacao !== 'concluido') {
            $this->cftv_model->atualizar($row->id, ['situacao' => 'cancelado', 'mensagem' => 'Cancelado pelo usuário.']);
        }

        return $this->json(['ok' => true]);
    }
}
