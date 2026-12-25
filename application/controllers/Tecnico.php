<?php
if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Tecnico extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        // Carregar models necessarios
        $this->load->model('os_model');
        $this->load->model('clientes_model');
        $this->load->model('checkin_model');
        $this->load->model('assinaturas_model');
        $this->load->model('fotosatendimento_model');
        $this->load->model('tecnico_model');
        $this->load->model('localizacao_model');
        $this->load->model('naorealizada_model');
        $this->load->model('mapos_model');
        $this->load->model('os_observacoes_tecnico_model');

        // Helper 'text' (character_limiter) usado nas views do tecnico; nao esta no autoload
        $this->load->helper('text');

        // Verificar se usuario esta logado
        if (!$this->session->userdata('id_admin')) {
            redirect('login');
        }

        // Verificar se tem permissao para acessar area do tecnico
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'vTecnicoDashboard')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para acessar a Área do Técnico.');
            redirect(base_url());
        }
    }

    /**
     * Dashboard do tecnico
     */
    public function index()
    {
        $tecnico_id = $this->session->userdata('id_admin');

        // Agenda: proxima visita, linha do tempo do dia e avisos (logica em TecnicoInicio)
        $this->load->helper('tecnico_inicio');
        $agenda = $this->tecnico_model->getAgendaTecnico($tecnico_id);
        $data['hoje'] = date('Y-m-d');
        $data['proxima'] = TecnicoInicio::proximaVisita($agenda, date('Y-m-d H:i:s'));
        $data['do_dia'] = TecnicoInicio::doDia($agenda, $data['hoje']);
        $grupos = TecnicoInicio::agrupar($agenda, $data['hoje']);
        $data['qtd_atrasadas'] = count(array_filter($grupos['atrasadas'], static function ($o) {
            return $o->status !== 'Não Realizado';
        }));
        $hojeStr = $data['hoje'];
        $data['qtd_concluidas_hoje'] = count(array_filter($grupos['concluidas'], static function ($o) use ($hojeStr) {
            return substr((string) TecnicoInicio::dataEfetiva($o), 0, 10) === $hojeStr;
        }));

        // Dados do emitente
        $data['emitente'] = $this->mapos_model->getEmitente();

        // Se o usuario tambem tem acesso ao painel principal, exibimos o atalho "Sistema"
        $data['pode_ver_sistema'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');
        $data['pode_criar_atividade'] = $this->podeCriarAtividade();
        $data['nome_tecnico'] = $this->session->userdata('nome_admin');

        // Serviços não realizados aguardando decisão (reagendar/refazer)
        $data['nao_realizadas_pendentes'] = $this->naorealizada_model->contarPendentes($tecnico_id);
        $data['nao_realizadas'] = $this->naorealizada_model->getPendentes($tecnico_id, 3);

        // Fila de pontos repassados (ADR-014)
        $this->load->model('obra_pontos_model');
        $data['fila_qtd'] = $this->obra_pontos_model->contarFila((int) $tecnico_id);

        // Titulo da pagina
        $data['titulo'] = 'Área do Técnico - Dashboard';

        $this->load->view('tecnico/dashboard', $data);
    }

    /**
     * Lista de OS designadas ao tecnico
     */
    public function os()
    {
        // Verificar permissao especifica para visualizar OS
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'vTecnicoOS')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar Ordens de Serviço.');
            redirect('tecnico');
        }

        $tecnico_id = $this->session->userdata('id_admin');

        // Abas: hoje (padrao) / proximos / atrasadas / concluidas
        $this->load->helper('tecnico_inicio');
        $hoje = date('Y-m-d');
        $grupos = TecnicoInicio::agrupar($this->tecnico_model->getAgendaTecnico($tecnico_id), $hoje);
        $aba = (string) $this->input->get('aba');
        if (!isset($grupos[$aba])) {
            $aba = 'hoje';
        }
        $data['hoje'] = $hoje;
        $data['aba'] = $aba;
        $data['contagens'] = array_map('count', $grupos);
        $data['ordens'] = $grupos[$aba];

        // Dados do emitente
        $data['emitente'] = $this->mapos_model->getEmitente();

        // Atalho para o painel principal (se tiver acesso)
        $data['pode_ver_sistema'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');
        $data['pode_criar_atividade'] = $this->podeCriarAtividade();

        // Titulo
        $data['titulo'] = 'Minhas Ordens de Serviço';

        $this->load->view('tecnico/minhas_os', $data);
    }

    /* ============================ Projetos ============================ */

    /** Lista os projetos que o tecnico pode executar (responsavel ou vinculado). */
    public function projetos()
    {
        $this->load->model('obras_model');
        $uid = $this->session->userdata('id_admin');
        $data['projetos'] = $this->obras_model->getProjetosDoUsuario($uid);
        $data['pode_ver_sistema'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');
        $data['titulo'] = 'Meus Projetos';
        $this->load->view('tecnico/projetos', $data);
    }

    /** Tela do projeto na Area do Tecnico: o que executar, material, OS e registro. */
    public function projeto($id = null)
    {
        $this->load->model('obras_model');
        $id = (int) $id;
        $uid = $this->session->userdata('id_admin');
        $obra = $id ? $this->obras_model->getObra($id) : null;
        if (!$obra) {
            $this->session->set_flashdata('error', 'Projeto não encontrado.');
            redirect('tecnico/projetos');
        }
        if (!$this->obras_model->usuarioTemAcesso($id, $uid)) {
            $this->session->set_flashdata('error', 'Você não tem acesso a este projeto.');
            redirect('tecnico/projetos');
        }
        $data['obra'] = $obra;
        $data['os_vinculadas'] = $this->obras_model->getOsVinculadas($id);
        $data['os_servicos'] = $this->obras_model->getServicosDasOs($id);
        $data['os_produtos'] = $this->obras_model->getProdutosDasOs($id);
        $data['rdos'] = $this->obras_model->getRdos($id);
        $data['consumo'] = $this->obras_model->getConsumo($id);
        $this->load->model('obra_pontos_model');
        $data['pontos'] = $this->obra_pontos_model->getPontos($id);
        $data['pontos_resumo'] = Obra_pontos_model::resumo($data['pontos']);
        $data['tipos'] = Obra_pontos_model::tipos();
        $data['status_lista'] = Obra_pontos_model::statusLista();
        $data['executores'] = $this->obra_pontos_model->executores($id);
        $data['fotos_pontos'] = $this->obra_pontos_model->getFotosObra($id);
        $data['uid'] = (int) $uid;
        // Configurar câmera pelo QR (ADR-016): só com a permissão e a rede/gravador cadastrados
        $data['cftv_pronto'] = false;
        $this->load->model('cftv_model');
        $cftvAtivo = ($this->data['configuration']['cftv_qr_ativo'] ?? '0') === '1';
        if ($cftvAtivo && $this->cftv_model->disponivel() && $this->permission->checkPermission($this->session->userdata('permissao'), 'eProvisionarCftv')) {
            $data['cftv_rede'] = $this->cftv_model->getRedeTela($id);
            $data['cftv_nvrs'] = array_values(array_filter($this->cftv_model->getNvrs($id), function ($n) {
                return $n->pronto;
            }));
            $data['cftv_pronto'] = $data['cftv_rede'] && ! empty($data['cftv_rede']->tem_senha) && $data['cftv_nvrs'];
        }
        $data['pode_ver_sistema'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');
        $data['titulo'] = $obra->nome;
        $this->load->view('tecnico/projeto', $data);
    }

    /** Fila do tecnico: pontos com ele (Comigo) e pontos da equipe livres para assumir (ADR-014). */
    public function fila()
    {
        $this->load->model('obra_pontos_model');
        $uid = (int) $this->session->userdata('id_admin');
        $fila = $this->obra_pontos_model->getFila($uid);

        // Executores de cada obra da fila (select de repasse), uma consulta por obra.
        $executores = [];
        foreach ($fila as $item) {
            $oid = (int) $item->obra_id;
            if (!isset($executores[$oid])) {
                $executores[$oid] = $this->obra_pontos_model->executores($oid);
            }
        }

        $data['fila'] = $fila;
        $data['com_etiqueta'] = array_flip($this->obra_pontos_model->pontosComEtiqueta(array_column((array) $fila, 'idPonto')));
        $data['executores'] = $executores;
        $data['uid'] = $uid;
        $data['status_lista'] = Obra_pontos_model::statusLista();
        $data['tipos'] = Obra_pontos_model::tipos();
        $data['pode_ver_sistema'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');
        $data['titulo'] = 'Minha fila';
        $this->load->view('tecnico/fila', $data);
    }

    /** Relatorio do proprio tecnico (diario, semanal ou mensal): o que ele registrou nos projetos. */
    public function meu_relatorio()
    {
        $this->load->model('projeto_acompanhamento_model');
        $uid = (int) $this->session->userdata('id_admin');

        $tipo = (string) $this->input->get('tipo');
        if (!in_array($tipo, ['diario', 'semanal', 'mensal'], true)) {
            $tipo = 'diario';
        }
        $dataRef = (string) $this->input->get('data');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataRef) || !strtotime($dataRef)) {
            $dataRef = date('Y-m-d');
        }

        $periodo = Projeto_acompanhamento_model::periodo($tipo, $dataRef);
        $data['periodo'] = $periodo;
        $data['relatorio'] = $this->projeto_acompanhamento_model->relatorio($periodo['inicio'], $periodo['fim'], ['usuario_id' => $uid]);
        $data['tipo'] = $periodo['tipo'];
        $data['pode_ver_sistema'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');
        $data['titulo'] = 'Meu relatório';
        $this->load->view('tecnico/meu_relatorio', $data);
    }

    /** Perfil do proprio tecnico: dados da conta, vinculo de RH, equipes e numeros do mes. */
    public function perfil()
    {
        $this->load->helper('menu_tecnico');
        $uid = (int) $this->session->userdata('id_admin');
        $usuario = $this->mapos_model->getById($uid);
        $colab = menu_tecnico_colaborador($uid);

        $equipes = [];
        $this->load->model('obra_equipe_model');
        if ($this->obra_equipe_model->disponivel()) {
            $equipes = $this->obra_equipe_model->getEquipesDoUsuario($uid);
        }

        // Numeros do mes: OS atendidas (check-ins) e pontos avancados nos projetos
        $ini = date('Y-m-01');
        $fim = date('Y-m-t');
        $osAtendidas = 0;
        if ($this->db->table_exists('os_checkin')) {
            $osAtendidas = (int) $this->db->select('COUNT(DISTINCT os_id) AS n', false)
                ->where('usuarios_id', $uid)
                ->where('data_entrada >=', $ini . ' 00:00:00')
                ->where('data_entrada <=', $fim . ' 23:59:59')
                ->get('os_checkin')->row()->n;
        }
        $this->load->model('projeto_acompanhamento_model');
        $rel = $this->projeto_acompanhamento_model->relatorio($ini, $fim, ['usuario_id' => $uid]);

        $data['usuario'] = $usuario;
        $data['colab'] = $colab;
        $data['equipes'] = $equipes;
        $data['os_mes'] = $osAtendidas;
        $data['pontos_mes'] = (int) ($rel['totais']['avancos'] ?? 0);
        $data['mes_ref'] = date('m/Y');
        $data['pode_ver_sistema'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');
        $data['titulo'] = 'Meu perfil';
        $this->load->view('tecnico/perfil', $data);
    }

    /** Salva SOMENTE telefone/celular do proprio usuario (nada de permissao, e-mail ou dados de RH). */
    public function salvar_perfil()
    {
        if ($this->input->method() !== 'post') {
            redirect('tecnico/perfil');
        }
        $this->load->helper('menu_tecnico');
        $tel = menu_tecnico_telefone($this->input->post('telefone'));
        $cel = menu_tecnico_telefone($this->input->post('celular'));
        if (!$tel['ok'] || !$cel['ok']) {
            // diz qual campo esta errado (telefone antigo invalido no cadastro nao pode travar o celular)
            $campo = !$tel['ok'] ? 'Telefone' : 'Celular';
            $this->session->set_flashdata('error', $campo . ' inválido. Use DDD + número, ex.: (11) 91234-5678.');
            redirect('tecnico/perfil');
        }
        $uid = (int) $this->session->userdata('id_admin');
        $this->mapos_model->edit('usuarios', ['telefone' => $tel['valor'], 'celular' => $cel['valor']], 'idUsuarios', $uid);
        log_info('Tecnico atualizou o proprio telefone/celular');
        $this->session->set_flashdata('success', 'Contato atualizado.');
        redirect('tecnico/perfil');
    }

    /** Registro rapido (one-click) do que foi feito no projeto — grava um RDO. */
    public function salvar_registro_projeto()
    {
        $this->load->model('obras_model');
        $obra_id = (int) $this->input->post('obra_id');
        $uid = $this->session->userdata('id_admin');
        $obra = $obra_id ? $this->obras_model->getObra($obra_id) : null;
        if (!$obra || !$this->obras_model->usuarioTemAcesso($obra_id, $uid)) {
            $this->session->set_flashdata('error', 'Você não tem acesso a este projeto.');
            redirect('tecnico/projetos');
        }
        $atividades = trim((string) $this->input->post('atividades'));
        $materiais = (array) $this->input->post('material');   // [produtos_id => qtd]
        $servicos = (array) $this->input->post('servico');     // [servicos_id => qtd]

        // Ao menos um registro: texto, material ou serviço.
        $temMaterial = false;
        foreach ($materiais as $qtd) {
            if ((float) $qtd > 0) {
                $temMaterial = true;
                break;
            }
        }
        $temServico = false;
        foreach ($servicos as $qtd) {
            if ((float) $qtd > 0) {
                $temServico = true;
                break;
            }
        }
        if ($atividades === '' && !$temMaterial && !$temServico) {
            $this->session->set_flashdata('error', 'Descreva o que foi feito, ou informe material/serviço realizado.');
            redirect('tecnico/projeto/' . $obra_id);
        }

        // Assinatura do cliente (opcional, só quando o checkbox foi marcado).
        // Lida sem o filtro de XSS (ele corrompe o data URL) e validada por dataurl_imagem().
        $assinatura = dataurl_imagem($this->input->post('assinatura', false));

        $rdoId = $this->obras_model->addRdo([
            'obra_id' => $obra_id,
            'numero' => $this->obras_model->proximoNumeroRdo($obra_id),
            'data' => date('Y-m-d'),
            'condicao' => 'praticavel',
            'responsavel_id' => $uid,
            'atividades' => $atividades !== '' ? $atividades : '(sem descrição)',
            'status' => 'finalizado',
            'assinatura' => $assinatura,
            'data_registro' => date('Y-m-d H:i:s'),
        ]);

        foreach ((array) $this->input->post('fotos', false) as $b64) {
            if (!$b64 || strpos($b64, 'base64,') === false) {
                continue;
            }
            $bin = base64_decode(explode('base64,', $b64)[1], true);
            if ($bin) {
                $this->obras_model->addRdoFoto($rdoId, $bin);
            }
        }

        $agora = date('Y-m-d H:i:s');

        // Material utilizado (opcional) -> registra consumo e da baixa no estoque.
        if ($temMaterial) {
            $this->load->model('produtos_model');
            $nomes = (array) $this->input->post('material_nome');
            foreach ($materiais as $produtoId => $qtd) {
                $produtoId = (int) $produtoId;
                $qtd = (float) $qtd;
                if (!$produtoId || $qtd <= 0) {
                    continue;
                }
                $this->obras_model->addConsumo([
                    'obra_id' => $obra_id,
                    'rdo_id' => $rdoId,
                    'tipo' => 'material',
                    'referencia_id' => $produtoId,
                    'descricao' => isset($nomes[$produtoId]) ? substr((string) $nomes[$produtoId], 0, 150) : null,
                    'quantidade' => $qtd,
                    'usuario_id' => $uid,
                    'data' => $agora,
                ]);
                $this->produtos_model->updateEstoque($produtoId, $qtd, '-', ['tipo' => 'projeto', 'referencia' => $obra_id]);
            }
        }

        // Serviços realizados (opcional) -> registra o serviço e a quantidade.
        if ($temServico) {
            $servNomes = (array) $this->input->post('servico_nome');
            foreach ($servicos as $servicoId => $qtd) {
                $servicoId = (int) $servicoId;
                $qtd = (float) $qtd;
                if (!$servicoId || $qtd <= 0) {
                    continue;
                }
                $this->obras_model->addConsumo([
                    'obra_id' => $obra_id,
                    'rdo_id' => $rdoId,
                    'tipo' => 'servico',
                    'referencia_id' => $servicoId,
                    'descricao' => isset($servNomes[$servicoId]) ? substr((string) $servNomes[$servicoId], 0, 150) : null,
                    'quantidade' => $qtd,
                    'usuario_id' => $uid,
                    'data' => $agora,
                ]);
            }
        }

        log_info('Técnico registrou execução no projeto ' . $obra_id);

        // Envia o RDO ao(s) grupo(s)/cliente/e-mail do gatilho "rdo_registrado". Best-effort.
        try {
            $this->load->library('notificador');
            $this->notificador->whatsappRdo($rdoId);
            $this->notificador->emailRdo($rdoId);
        } catch (\Throwable $e) {
            log_info('Falha ao disparar notificação de RDO (RDO #' . $rdoId . '): ' . $e->getMessage());
        }

        $this->session->set_flashdata('success', 'Execução registrada!');
        redirect('tecnico/projeto/' . $obra_id);
    }

    /**
     * Avanca o status de um ponto do projeto (CAM-07: cabo passado, instalado, configurado, testado...), no celular.
     * Ordem (ADR-014): valida -> mudarStatus -> ultimoHistoricoId -> addFoto (fotos[]) -> repassar (se pedido).
     */
    public function ponto_status()
    {
        $obra_id = (int) $this->input->post('obra_id');
        $ponto_id = (int) $this->input->post('ponto_id');
        $uid = $this->session->userdata('id_admin') ? (int) $this->session->userdata('id_admin') : null;

        // Valida acesso ao projeto e se o ponto pertence a ele (redireciona se nao)
        $ponto = $this->pontoAcessivel($obra_id, $ponto_id);
        $destino = $this->destinoPonto($obra_id, $ponto_id);

        $statusLista = Obra_pontos_model::statusLista();
        $status = (string) $this->input->post('status');
        if (!isset($statusLista[$status])) {
            $this->session->set_flashdata('error', 'Status inválido.');
            redirect($destino);
        }

        // Metros de cabo: aceita virgula decimal; vazio conta como 0.
        $metragemTxt = str_replace(',', '.', trim((string) $this->input->post('metragem_cabo')));
        if ($metragemTxt !== '' && (!is_numeric($metragemTxt) || (float) $metragemTxt < 0)) {
            $this->session->set_flashdata('error', 'Metros de cabo inválidos.');
            redirect($destino);
        }
        $metragem = $metragemTxt === '' ? 0.0 : (float) $metragemTxt;

        // Repasse: '' = eu mesmo, 'equipe' ou id de executor do projeto
        $repasse = $this->resolverRepasse($obra_id, $this->input->post('repassar_para'));
        if (!$repasse['valido']) {
            $this->session->set_flashdata('error', 'Destinatário inválido.');
            redirect($destino);
        }
        if ($repasse['pede'] && $status === 'testado') {
            $this->session->set_flashdata('error', 'Ponto testado não pode ser repassado.');
            redirect($destino);
        }

        // Foto obrigatoria para "Instalado": nova (imagem valida), ou alguma ja salva na etapa instalado
        $valida = function ($bin) {
            return Obra_pontos_model::fotoValida($bin) !== null;
        };
        // Foto da etiqueta vem em fotos_etiqueta[] (legenda "etiqueta"); no total, ate 6 fotos
        $etiquetas = array_values(array_filter($this->fotosDoPost('fotos_etiqueta'), $valida));
        $fotos = array_slice(array_values(array_filter($this->fotosDoPost(), $valida)), 0, max(0, 6 - count($etiquetas)));
        $exigeTeste = $this->obra_pontos_model->precisaTeste($ponto, $status);
        if (Obra_pontos_model::exigeEtiqueta($status, $ponto->tipo) && empty($etiquetas)
            && !$this->obra_pontos_model->temFotoEtiqueta($ponto_id)) {
            $this->session->set_flashdata('error', 'Tire a foto da etiqueta da câmera (modelo e número de série).');
            redirect($destino);
        }
        if ((Obra_pontos_model::exigeFoto($status) || $exigeTeste) && empty($fotos) && empty($etiquetas)) {
            $temEtapa = false;
            foreach ($this->obra_pontos_model->getFotos($ponto_id) as $foto) {
                if ($foto->etapa === $status) {
                    $temEtapa = true;
                    break;
                }
            }
            if (!$temEtapa) {
                $this->session->set_flashdata('error', $status === 'testado'
                    ? 'Tire ao menos uma foto da imagem da câmera testada.'
                    : 'Tire ao menos uma foto do equipamento instalado.');
                redirect($destino);
            }
        }

        // Camera -> testado: checklist de imagem obrigatorio (itens que faltam voltam na mensagem)
        $teste = null;
        if ($exigeTeste) {
            $teste = ['itens' => $this->input->post('teste_itens'), 'retencao_dias' => $this->input->post('retencao_dias')];
            $v = Obra_pontos_model::validarTeste($teste);
            if (!$v['ok']) {
                $this->session->set_flashdata('error', Obra_pontos_model::mensagemTesteFaltando($v['faltando']));
                redirect($destino);
            }
        }

        $local = $this->cortar($this->input->post('local'), 150);
        $instrucao = $this->cortar($this->input->post('instrucao'), 255);

        $extras = [
            'ip' => trim((string) $this->input->post('ip')),
            'canal' => trim((string) $this->input->post('canal')),
            'porta' => trim((string) $this->input->post('porta')),
            'modelo' => $this->cortar($this->input->post('modelo'), 80),
            'serie' => $this->cortar($this->input->post('serie'), 60),
            'local' => $local,
            'metragem_cabo' => $metragem,
            'observacao' => $this->cortar($this->input->post('observacao'), 255),
            'teste' => $teste,
        ];

        // 2. Muda o status (grava tambem responsavel e aguardando)
        $ok = $this->obra_pontos_model->mudarStatus($ponto_id, $obra_id, $status, $uid, $extras);
        if (!$ok) {
            $this->session->set_flashdata('error', 'Não foi possível atualizar o ponto.');
            redirect($destino);
        }

        // O mudarStatus nao grava 'local': grava aqui se mudou
        if ($local !== '' && $local !== (string) $ponto->local) {
            $this->obra_pontos_model->editPonto($ponto_id, $obra_id, ['local' => $local]);
        }

        // 3. Historico desta mudanca -> 4. fotos ligadas a ele, na etapa do novo status
        $historicoId = $this->obra_pontos_model->ultimoHistoricoId($ponto_id);
        $fotosSalvas = 0;
        foreach ($fotos as $bin) {
            if ($this->obra_pontos_model->addFoto($ponto_id, $obra_id, $bin, $uid, $status, $historicoId) > 0) {
                $fotosSalvas++;
            }
        }
        foreach ($etiquetas as $bin) {
            if ($this->obra_pontos_model->addFoto($ponto_id, $obra_id, $bin, $uid, $status, $historicoId, Obra_pontos_model::LEGENDA_ETIQUETA) > 0) {
                $fotosSalvas++;
            }
        }

        // 5. Repasse, se pedido
        $textoRepasse = '';
        $erroRepasse = null;
        if ($repasse['pede']) {
            if ($this->obra_pontos_model->repassar($ponto_id, $obra_id, $repasse['destinatario_id'], $uid, $instrucao !== '' ? $instrucao : null)) {
                $textoRepasse = $this->textoRepasse($repasse);
            } else {
                $erroRepasse = 'Status salvo, mas não foi possível repassar o ponto.';
            }
        }

        log_info('Técnico atualizou ponto ' . $ponto_id . ' (' . $status . ') no projeto ' . $obra_id);
        $this->session->set_flashdata('success', $ponto->identificacao . ': ' . $statusLista[$status]['rotulo'] . $textoRepasse);
        if (($fotos || $etiquetas) && $fotosSalvas === 0) {
            $this->session->set_flashdata('error', 'Foto não salva (use JPEG, PNG ou WebP até 4 MB).');
        }
        if ($erroRepasse) {
            $this->session->set_flashdata('error', $erroRepasse);
        }
        redirect($destino);
    }

    /** Assume um ponto da equipe (ou ja seu) (ADR-014). */
    public function assumir_ponto()
    {
        $obra_id = (int) $this->input->post('obra_id');
        $ponto_id = (int) $this->input->post('ponto_id');
        $uid = (int) $this->session->userdata('id_admin');
        $ponto = $this->pontoAcessivel($obra_id, $ponto_id);
        $destino = $this->destinoPonto($obra_id, $ponto_id);

        if ($this->obra_pontos_model->assumir($ponto_id, $obra_id, $uid)) {
            $this->session->set_flashdata('success', $ponto->identificacao . ': assumido por você');
        } else {
            $this->session->set_flashdata('error', 'Não foi possível assumir este ponto.');
        }
        redirect($destino);
    }

    /** Repassa um ponto para a equipe ou para outro executor do projeto (ADR-014). */
    public function repassar_ponto()
    {
        $obra_id = (int) $this->input->post('obra_id');
        $ponto_id = (int) $this->input->post('ponto_id');
        $uid = (int) $this->session->userdata('id_admin');
        $ponto = $this->pontoAcessivel($obra_id, $ponto_id);
        $destino = $this->destinoPonto($obra_id, $ponto_id);

        $repasse = $this->resolverRepasse($obra_id, $this->input->post('repassar_para'));
        if (!$repasse['valido']) {
            $this->session->set_flashdata('error', 'Destinatário inválido.');
            redirect($destino);
        }
        if (!$repasse['pede']) {
            $this->session->set_flashdata('error', 'Escolha quem vai receber o ponto.');
            redirect($destino);
        }
        if ($ponto->status === 'testado') {
            $this->session->set_flashdata('error', 'Ponto testado não pode ser repassado.');
            redirect($destino);
        }

        $instrucao = $this->cortar($this->input->post('instrucao'), 255);
        if ($this->obra_pontos_model->repassar($ponto_id, $obra_id, $repasse['destinatario_id'], $uid, $instrucao !== '' ? $instrucao : null)) {
            $this->session->set_flashdata('success', $ponto->identificacao . $this->textoRepasse($repasse));
        } else {
            $this->session->set_flashdata('error', 'Não foi possível repassar este ponto.');
        }
        redirect($destino);
    }

    /**
     * Confere acesso ao projeto e se o ponto pertence a ele.
     * Redireciona (nao retorna) se nao; devolve o ponto se ok.
     */
    private function pontoAcessivel($obra_id, $ponto_id)
    {
        $this->load->model('obras_model');
        $this->load->model('obra_pontos_model');
        $uid = $this->session->userdata('id_admin');
        $obra = $obra_id ? $this->obras_model->getObra($obra_id) : null;
        if (!$obra || !$this->obras_model->usuarioTemAcesso($obra_id, $uid)) {
            $this->session->set_flashdata('error', 'Você não tem acesso a este projeto.');
            redirect('tecnico/projetos');
        }

        $ponto = $ponto_id ? $this->obra_pontos_model->getPonto($ponto_id) : null;
        if (!$ponto || (int) $ponto->obra_id !== $obra_id) {
            $this->session->set_flashdata('error', 'Ponto não encontrado neste projeto.');
            redirect($this->destinoPonto($obra_id));
        }
        return $ponto;
    }

    /** Para onde voltar: a fila (voltar=fila) ou o cartao do ponto no projeto. */
    private function destinoPonto($obra_id, $ponto_id = 0)
    {
        if ((string) $this->input->post('voltar') === 'fila') {
            return site_url('tecnico/fila');
        }
        $url = site_url('tecnico/projeto/' . (int) $obra_id);
        return $ponto_id ? $url . '#ponto-' . (int) $ponto_id : $url . '#pontos';
    }

    /**
     * Interpreta repassar_para: '' = nao repassa; 'equipe' = equipe (sem destinatario);
     * id = executor do projeto.
     */
    private function resolverRepasse($obra_id, $valor)
    {
        $valor = trim((string) $valor);
        if ($valor === '') {
            return ['pede' => false, 'destinatario_id' => null, 'nome' => '', 'valido' => true];
        }
        if ($valor === 'equipe') {
            return ['pede' => true, 'destinatario_id' => null, 'nome' => '', 'valido' => true];
        }
        $id = ctype_digit($valor) ? (int) $valor : 0;
        foreach ($this->obra_pontos_model->executores((int) $obra_id) as $ex) {
            if ((int) $ex['idUsuarios'] === $id) {
                $partes = preg_split('/\s+/', trim((string) $ex['nome']));
                return ['pede' => true, 'destinatario_id' => $id, 'nome' => $partes[0] ?? '', 'valido' => true];
            }
        }
        return ['pede' => true, 'destinatario_id' => null, 'nome' => '', 'valido' => false];
    }

    /** Texto do flash apos repassar: " · repassado para Maria" ou " · deixado para a equipe". */
    private function textoRepasse(array $repasse)
    {
        if ($repasse['destinatario_id']) {
            return ' · repassado para ' . ($repasse['nome'] !== '' ? $repasse['nome'] : 'outro técnico');
        }
        return ' · deixado para a equipe';
    }

    /** Fotos enviadas em $campo[] (data URL base64), decodificadas. No maximo 6. */
    private function fotosDoPost($campo = 'fotos')
    {
        $bins = [];
        // Sem o filtro de XSS: ele troca "data:image/...;base64," por "[removed]".
        // O binário é validado por Obra_pontos_model::fotoValida() antes de gravar.
        $enviadas = $this->input->post($campo, false);
        if (!is_array($enviadas)) {
            return $bins;
        }
        foreach (array_slice($enviadas, 0, 6) as $dataUrl) {
            if (!is_string($dataUrl) || strpos($dataUrl, 'base64,') === false) {
                continue;
            }
            $bin = base64_decode(explode('base64,', $dataUrl, 2)[1], true);
            if ($bin !== false && $bin !== '') {
                $bins[] = $bin;
            }
        }
        return $bins;
    }

    /** Corta texto no tamanho da coluna (sem quebrar caracteres acentuados). */
    private function cortar($texto, $max)
    {
        $texto = trim((string) $texto);
        return function_exists('mb_substr') ? mb_substr($texto, 0, $max) : substr($texto, 0, $max);
    }

    /**
     * Visualizar OS especifica (somente se designada ao tecnico)
     */
    public function visualizar($os_id = null)
    {
        if (!$os_id) {
            $this->session->set_flashdata('error', 'OS não informada.');
            redirect('tecnico/os');
        }

        $tecnico_id = $this->session->userdata('id_admin');

        // Verificar se a OS existe e se esta designada ao tecnico logado
        $os = $this->tecnico_model->getOsById($os_id, $tecnico_id);

        // Se nao e designada a ele, ainda pode ABRIR (somente leitura, sem
        // valores) quando a OS esta vinculada a um projeto que ele acessa.
        $somente_leitura = false;
        if (!$os) {
            $this->load->model('obras_model');
            if ($this->obras_model->osEmProjetoDoUsuario($os_id, $tecnico_id)) {
                $os = $this->tecnico_model->getOsById($os_id);
                $somente_leitura = true;
            }
        }

        if (!$os) {
            $this->session->set_flashdata('error', 'OS não encontrada ou não está designada a você.');
            redirect('tecnico/os');
        }
        $data['somente_leitura'] = $somente_leitura;

        // Carregar dados do cliente
        $data['cliente'] = $this->clientes_model->getById($os->clientes_id);

        // Verificar se existe check-in ativo
        $data['checkin_ativo'] = $this->checkin_model->getCheckinAtivo($os_id);

        // Carregar assinaturas
        $data['assinaturas'] = $this->assinaturas_model->getByOs($os_id);

        // Organizar assinaturas por tipo
        $data['assinaturas_tipo'] = [];
        foreach ($data['assinaturas'] as $assinatura) {
            $data['assinaturas_tipo'][$assinatura->tipo] = $assinatura;
        }

        // Carregar fotos
        $data['fotos'] = $this->fotosatendimento_model->getByOs($os_id);

        // Organizar fotos por etapa
        $data['fotos_etapa'] = [
            'entrada' => [],
            'durante' => [],
            'saida' => []
        ];
        foreach ($data['fotos'] as $foto) {
            // Garante que a URL aponta para o endpoint correto se imagem está em base64
            if (!empty($foto->imagem_base64)) {
                $foto->url = base_url('index.php/checkin/verFotoDB/' . $foto->idFoto);
                $foto->url_visualizacao = $foto->url;
            }
            $data['fotos_etapa'][$foto->etapa][] = $foto;
        }

        // Dados da OS
        $data['os'] = $os;

        // O que fazer nesta visita: servicos e produtos previstos (SEM valores)
        $this->load->model('os_model');
        $data['servicos_previstos'] = [];
        foreach ((array) $this->os_model->getServicos($os_id) as $s) {
            $data['servicos_previstos'][] = [
                'nome' => (string) ($s->nome ?? ''),
                'quantidade' => isset($s->quantidade) ? $s->quantidade : 1,
            ];
        }
        $data['produtos_previstos'] = [];
        foreach ((array) $this->os_model->getProdutos($os_id) as $p) {
            $data['produtos_previstos'][] = [
                'nome' => (string) ($p->descricao ?? ''),
                'quantidade' => isset($p->quantidade) ? $p->quantidade : 1,
            ];
        }

        // Historico leve do cliente: ultimas 3 OS (sem valores)
        $data['historico_cliente'] = $this->db
            ->select('idOs, dataInicial, status, defeito')
            ->from('os')
            ->where('clientes_id', $os->clientes_id)
            ->where('idOs !=', (int) $os_id)
            ->order_by('idOs', 'DESC')
            ->limit(3)
            ->get()->result();

        // Verificar permissoes. Em modo somente-leitura (OS aberta pelo
        // projeto, sem ser designada ao tecnico) nenhuma acao de campo e
        // liberada — a OS fica apenas para consulta, sem valores.
        $data['permissao_checkin'] = !$somente_leitura && $this->permission->checkPermission(
            $this->session->userdata('permissao'),
            'eTecnicoCheckin'
        );
        $data['permissao_checkout'] = !$somente_leitura && $this->permission->checkPermission(
            $this->session->userdata('permissao'),
            'eTecnicoCheckout'
        );
        // Foto do serviço (etapa "durante") pode ser enviada a qualquer momento
        // durante o atendimento, desde que o técnico tenha permissão de fotos.
        $data['permissao_fotos'] = !$somente_leitura && $this->permission->checkPermission(
            $this->session->userdata('permissao'),
            'eTecnicoFotos'
        );

        // Serviço não realizado: permissão, lista de motivos e ocorrência
        // pendente (se a OS já está em espera).
        $data['permissao_nao_realizado'] = !$somente_leitura && $this->permission->checkPermission(
            $this->session->userdata('permissao'),
            'eTecnicoNaoRealizado'
        );
        $data['motivos_nao_realizado'] = $this->naorealizada_model->getMotivos(true);
        $data['nao_realizada_pendente'] = $this->naorealizada_model->getPendentePorOs($os_id);
        $data['nao_realizada_historico'] = $this->naorealizada_model->getHistoricoPorOs($os_id);

        // Projeto/etapa da OS (ADR-015), somente leitura
        $this->load->model('obras_model');
        $data['vinculo_projeto'] = $this->obras_model->getVinculoDaOs($os_id);
        $data['pode_ver_projeto'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'vObras');

        // Atalho para o painel principal (se tiver acesso)
        $data['pode_ver_sistema'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');

        // Emitente (usado por parciais de assinatura/checkin)
        $data['emitente'] = $this->mapos_model->getEmitente();

        // Titulo
        $data['titulo'] = 'OS #' . sprintf('%04d', $os_id);

        $this->load->view('tecnico/visualizar_os', $data);
    }

    /**
     * Impressão da OS para o técnico — SEM valores financeiros.
     *
     * Reusa a view os/imprimirOs, mas força permissao_eOs=false para
     * ocultar preços unitários, subtotais, totais e o resumo de valores
     * (o técnico não precisa saber quanto o cliente paga). Só imprime OS
     * designada ao técnico logado.
     */
    public function imprimir($os_id = null)
    {
        if (!$os_id || !is_numeric($os_id)) {
            $this->session->set_flashdata('error', 'OS não informada.');
            redirect('tecnico/os');
        }

        $tecnico_id = $this->session->userdata('id_admin');

        // Só pode imprimir OS designada a ele
        $os = $this->tecnico_model->getOsById($os_id, $tecnico_id);
        if (!$os) {
            $this->session->set_flashdata('error', 'OS não encontrada ou não está designada a você.');
            redirect('tecnico/os');
        }

        $this->data['result']      = $this->os_model->getById($os_id);
        $this->data['produtos']    = $this->os_model->getProdutos($os_id);
        $this->data['servicos']    = $this->os_model->getServicos($os_id);
        $this->data['anexos']      = $this->os_model->getAnexos($os_id);
        $this->data['emitente']    = $this->mapos_model->getEmitente();
        $this->data['assinaturas'] = $this->assinaturas_model->getByOs($os_id);

        // Técnico NUNCA vê valores na impressão: isso desliga colunas de preço,
        // linhas de total, resumo de valores e o bloco de pagamento/QR Code Pix.
        $this->data['permissao_eOs'] = false;

        $this->data['imprimirAnexo'] = isset($_ENV['IMPRIMIR_ANEXOS'])
            ? (filter_var($_ENV['IMPRIMIR_ANEXOS'] ?? false, FILTER_VALIDATE_BOOLEAN))
            : false;

        $this->load->view('os/imprimirOs', $this->data);
    }

    /**
     * Iniciar atendimento (check-in) via AJAX
     */
    public function iniciar_atendimento()
    {
        if (!$this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Requisição inválida']);
            return;
        }

        // Verificar permissao
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eTecnicoCheckin')) {
            echo json_encode(['success' => false, 'message' => 'Sem permissão para iniciar atendimento']);
            return;
        }

        $os_id = $this->input->post('os_id');
        $tecnico_id = $this->session->userdata('id_admin');

        // Verificar se a OS pertence ao tecnico
        $os = $this->tecnico_model->getOsById($os_id, $tecnico_id);
        if (!$os) {
            echo json_encode(['success' => false, 'message' => 'OS não encontrada ou não designada a você']);
            return;
        }

        // Verifica se já existe check-in ativo
        if ($this->checkin_model->hasCheckinAtivo($os_id)) {
            echo json_encode(['success' => false, 'message' => 'Já existe um atendimento em andamento para esta OS']);
            return;
        }

        // Verifica se existe check-in "preso" (antigo sem data de saída)
        $ultimo_checkin = $this->checkin_model->getUltimoCheckin($os_id);
        if ($ultimo_checkin && empty($ultimo_checkin->data_saida)) {
            // Auto-finaliza checkins presos com mais de 24 horas
            if (strtotime($ultimo_checkin->data_entrada) < strtotime('-24 hours')) {
                $this->checkin_model->finalizarAtendimento($ultimo_checkin->idCheckin, [
                    'data_saida' => date('Y-m-d H:i:s'),
                    'observacao_saida' => 'Finalizado automaticamente (atendimento anterior não concluído)',
                    'status' => 'Finalizado'
                ]);
                log_info('Auto-finalizado checkin preso da OS: ' . $os_id);
                // Projeto (ADR-015): lanca a mao de obra desse checkin fechado.
                $this->load->library('projeto_sync');
                $this->projeto_sync->lancarHorasDoCheckin((int) $ultimo_checkin->idCheckin);
            } else {
                echo json_encode(['success' => false, 'message' => 'Existe um atendimento iniciado recentemente. Finalize-o ou aguarde 24h para iniciar um novo.']);
                return;
            }
        }

        // Chama o método do Checkin diretamente
        // Nota: Não usar redirect em AJAX - chama o método internamente
        echo json_encode(['success' => true, 'message' => 'Pronto para iniciar atendimento', 'redirect' => 'checkin/iniciar']);
        return;
    }

    /**
     * Finalizar atendimento (check-out) via AJAX
     */
    public function finalizar_atendimento()
    {
        if (!$this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Requisição inválida']);
            return;
        }

        // Verificar permissao
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eTecnicoCheckout')) {
            echo json_encode(['success' => false, 'message' => 'Sem permissão para finalizar atendimento']);
            return;
        }

        $os_id = $this->input->post('os_id');
        $tecnico_id = $this->session->userdata('id_admin');

        // Verificar se a OS pertence ao tecnico
        $os = $this->tecnico_model->getOsById($os_id, $tecnico_id);
        if (!$os) {
            echo json_encode(['success' => false, 'message' => 'OS não encontrada ou não designada a você']);
            return;
        }

        // Obtém check-in ativo (com auto-finalização de checkins expirados)
        $checkin = $this->checkin_model->getCheckinAtivoComAutoFinalizacao($os_id);

        if (!$checkin) {
            // Verifica se existe checkin mais antigo sem data de saída ("preso")
            $ultimo_checkin = $this->checkin_model->getUltimoCheckin($os_id);
            if ($ultimo_checkin && empty($ultimo_checkin->data_saida)) {
                // Se chegou aqui, o checkin tem menos de 24h (senão teria sido auto-finalizado)
                if (strtotime($ultimo_checkin->data_entrada) > strtotime('-24 hours')) {
                    $checkin = $ultimo_checkin;
                    log_info('Usando checkin preso para finalização da OS: ' . $os_id);
                } else {
                    // Isso não deveria acontecer devido à auto-finalização, mas mantemos por segurança
                    echo json_encode(['success' => false, 'message' => 'O atendimento anterior expirou (mais de 24h). Inicie um novo atendimento.']);
                    return;
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Não existe atendimento em andamento para esta OS. Verifique se já foi finalizado.']);
                return;
            }
        }

        // Chama o método do Checkin diretamente
        // Nota: Não usar redirect em AJAX - retorna sucesso para o cliente chamar
        echo json_encode(['success' => true, 'message' => 'Pronto para finalizar atendimento', 'redirect' => 'checkin/finalizar']);
        return;
    }

    /**
     * Recebe um ping de localização em tempo real do dispositivo do técnico.
     * Só grava se houver um check-in ativo do próprio técnico na OS informada,
     * garantindo que o rastreio acontece apenas durante um atendimento em campo.
     */
    public function registrar_localizacao()
    {
        if (!$this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Requisição inválida']);
            return;
        }

        $tecnico_id = $this->session->userdata('id_admin');
        $os_id      = $this->input->post('os_id');
        $latitude   = $this->input->post('latitude');
        $longitude  = $this->input->post('longitude');

        if (!$os_id || $latitude === null || $latitude === '' || $longitude === null || $longitude === '') {
            echo json_encode(['success' => false, 'message' => 'Coordenadas ou OS ausentes']);
            return;
        }

        // A OS precisa pertencer ao técnico logado.
        $os = $this->tecnico_model->getOsById($os_id, $tecnico_id);
        if (!$os) {
            echo json_encode(['success' => false, 'message' => 'OS não designada a você']);
            return;
        }

        // Precisa existir um check-in ativo (atendimento em andamento).
        $checkin = $this->checkin_model->getCheckinAtivo($os_id);
        if (!$checkin) {
            echo json_encode(['success' => false, 'active' => false, 'message' => 'Sem atendimento ativo']);
            return;
        }

        $precisao   = $this->input->post('precisao');
        $velocidade = $this->input->post('velocidade');
        $bateria    = $this->input->post('bateria');

        $id = $this->localizacao_model->registrarPing([
            'usuarios_id' => $tecnico_id,
            'os_id'       => $os_id,
            'checkin_id'  => $checkin->idCheckin,
            'latitude'    => $latitude,
            'longitude'   => $longitude,
            'precisao'    => ($precisao !== null && $precisao !== '') ? $precisao : null,
            'velocidade'  => ($velocidade !== null && $velocidade !== '') ? $velocidade : null,
            'bateria'     => ($bateria !== null && $bateria !== '') ? (int) $bateria : null,
            'data_hora'   => date('Y-m-d H:i:s'),
        ]);

        echo json_encode([
            'success' => (bool) $id,
            'active'  => true,
        ]);
    }

    /**
     * Ping de posição "de presença": enviado enquanto a Área do Técnico está
     * aberta (assets/js/tecnico-posicao.js), mesmo fora de um atendimento.
     * Vincula ao check-in ativo do técnico, se houver. Sessão + CSRF (global).
     */
    public function registrar_posicao()
    {
        $this->output->set_content_type('application/json')->set_header('Cache-Control: no-store');

        $tecnico_id = (int) $this->session->userdata('id_admin');
        $lat = $this->input->post('latitude');
        $lng = $this->input->post('longitude');

        if (!$this->input->is_ajax_request() || !$tecnico_id || !is_numeric($lat) || !is_numeric($lng)
            || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
            return $this->output->set_status_header(400)->set_output(json_encode(['success' => false]));
        }

        $checkin = null;
        if ($this->db->table_exists('os_checkin')) {
            $checkin = $this->db->where('usuarios_id', $tecnico_id)
                ->where('data_saida IS NULL')
                ->where('data_entrada >', date('Y-m-d H:i:s', strtotime('-24 hours')))
                ->order_by('idCheckin', 'DESC')->limit(1)->get('os_checkin')->row();
        }

        $precisao   = $this->input->post('precisao');
        $velocidade = $this->input->post('velocidade');
        $bateria    = $this->input->post('bateria');

        $id = $this->localizacao_model->registrarPing([
            'usuarios_id' => $tecnico_id,
            'os_id'       => $checkin ? $checkin->os_id : null,
            'checkin_id'  => $checkin ? $checkin->idCheckin : null,
            'latitude'    => (float) $lat,
            'longitude'   => (float) $lng,
            'precisao'    => is_numeric($precisao) ? $precisao : null,
            'velocidade'  => is_numeric($velocidade) ? $velocidade : null,
            'bateria'     => is_numeric($bateria) ? (int) $bateria : null,
            'data_hora'   => date('Y-m-d H:i:s'),
        ]);

        $this->output->set_output(json_encode(['success' => (bool) $id]));
    }

    /**
     * Avisa o cliente por WhatsApp (gatilho de atendimento em campo). Roda
     * sempre DEPOIS da ação principal e nunca derruba a ação.
     */
    private function avisarClienteAtendimento($os_id, $evento, array $extras = [])
    {
        try {
            $this->load->library('notificador');

            return $this->notificador->avisarAtendimento($os_id, $evento, $extras);
        } catch (\Throwable $e) {
            log_message('error', 'Aviso ao cliente (' . $evento . ') da OS #' . $os_id . ' falhou: ' . $e->getMessage());

            return ['status' => 'falha', 'quando' => null];
        }
    }

    /**
     * "Estou a caminho": avisa o cliente por WhatsApp. Só o técnico da OS (ou
     * quem tem acesso pelo projeto). Anti-repetição no servidor (30 min).
     */
    public function a_caminho()
    {
        $this->output->set_content_type('application/json');
        $resp = function ($ok, $msg, array $extra = []) {
            $this->output->set_output(json_encode(['success' => $ok, 'message' => $msg] + $extra));
        };

        if ($this->input->method() !== 'post') {
            return $resp(false, 'Requisição inválida');
        }

        $os_id = (int) $this->input->post('os_id');
        $tecnico_id = $this->session->userdata('id_admin');
        $os = $os_id ? $this->tecnico_model->getOsById($os_id, $tecnico_id) : null;
        if (!$os && $os_id) {
            $this->load->model('obras_model');
            if ($this->obras_model->osEmProjetoDoUsuario($os_id, $tecnico_id)) {
                $os = $this->tecnico_model->getOsById($os_id);
            }
        }
        if (!$os) {
            return $resp(false, 'OS não encontrada ou não designada a você.');
        }
        if (in_array($os->status, ['Finalizado', 'Faturado', 'Cancelado'], true)) {
            return $resp(false, 'Esta OS já está ' . $os->status . '.');
        }
        if ($this->checkin_model->getCheckinAtivo($os_id)) {
            return $resp(false, 'Você já chegou ao local.');
        }

        $r = $this->avisarClienteAtendimento($os_id, 'os_tecnico_a_caminho');
        $hora = $r['quando'] ? date('H:i', $r['quando']) : date('H:i');
        switch ($r['status']) {
            case 'enviado':
                log_info('Técnico avisou o cliente que está a caminho. OS ID: ' . $os_id);

                return $resp(true, 'Cliente avisado às ' . $hora, ['hora' => $hora]);
            case 'repetido':
                return $resp(true, 'O cliente já foi avisado às ' . $hora, ['hora' => $hora, 'repetido' => true]);
            case 'sem_numero':
                return $resp(false, 'O cliente não tem WhatsApp cadastrado — ele não foi avisado.');
            case 'inativo':
            case 'sem_gatilho':
                return $resp(false, 'O aviso por WhatsApp não está ativo — o cliente não foi avisado.');
            default:
                return $resp(false, 'Não foi possível avisar o cliente agora. Tente de novo.');
        }
    }

    /* ================================================================= *
     *  SERVIÇO NÃO REALIZADO (não foi possível executar em campo)
     * ================================================================= */

    /**
     * Marca a OS como "Não Realizado", com motivo padronizado + observação.
     * A OS fica num painel de espera para depois ser reagendada ou reaberta.
     */
    public function nao_realizado()
    {
        if (!$this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Requisição inválida']);
            return;
        }

        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eTecnicoNaoRealizado')) {
            echo json_encode(['success' => false, 'message' => 'Sem permissão para registrar serviço não realizado']);
            return;
        }

        $os_id = (int) $this->input->post('os_id');
        $tecnico_id = $this->session->userdata('id_admin');

        $os = $this->tecnico_model->getOsById($os_id, $tecnico_id);
        if (!$os) {
            echo json_encode(['success' => false, 'message' => 'OS não encontrada ou não designada a você']);
            return;
        }

        // Não faz sentido marcar como não realizado uma OS já concluída.
        if (in_array($os->status, ['Finalizado', 'Faturado', 'Cancelado'], true)) {
            echo json_encode(['success' => false, 'message' => 'Esta OS já está ' . $os->status . ' e não pode ser marcada como não realizada.']);
            return;
        }

        $motivo_id = (int) $this->input->post('motivo_id');
        $observacao = trim((string) $this->input->post('observacao'));

        // Exige ao menos um motivo OU uma observação.
        if (!$motivo_id && $observacao === '') {
            echo json_encode(['success' => false, 'message' => 'Selecione um motivo ou descreva o que aconteceu.']);
            return;
        }

        // Se houver atendimento em andamento, finaliza-o registrando o motivo.
        $checkin = $this->checkin_model->getCheckinAtivo($os_id);
        if ($checkin) {
            $this->checkin_model->finalizarAtendimento($checkin->idCheckin, [
                'data_saida' => date('Y-m-d H:i:s'),
                'observacao_saida' => 'Serviço não realizado' . ($observacao !== '' ? ': ' . $observacao : ''),
                'status' => 'Finalizado',
            ]);
            // Projeto (ADR-015): o tempo em campo conta mesmo quando o servico nao foi feito.
            $this->load->library('projeto_sync');
            $this->projeto_sync->lancarHorasDoCheckin((int) $checkin->idCheckin);
        }

        $id = $this->naorealizada_model->registrar(
            $os_id,
            $tecnico_id,
            $motivo_id,
            $observacao,
            $os->status
        );

        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Não foi possível registrar. Verifique se o banco está atualizado.']);
            return;
        }

        log_info('Técnico marcou OS como não realizada. OS ID: ' . $os_id);

        // Avisa o cliente (best-effort, depois de registrado).
        $motivoTxt = '';
        $oc = $this->naorealizada_model->getOcorrencia($id);
        if ($oc) {
            $motivoTxt = trim((string) ($oc->motivo_texto ?: $oc->observacao));
        }
        $this->avisarClienteAtendimento($os_id, 'os_nao_realizada', ['motivo' => $motivoTxt]);

        echo json_encode([
            'success' => true,
            'message' => 'Registrado! A OS ficou em espera na aba "Não Realizadas".',
        ]);
    }

    /**
     * Painel de espera: OS marcadas como "Não Realizado" aguardando decisão.
     */
    public function nao_realizadas()
    {
        $tecnico_id = $this->session->userdata('id_admin');

        $data['ocorrencias'] = $this->naorealizada_model->getPendentes($tecnico_id);
        $data['emitente'] = $this->mapos_model->getEmitente();
        $data['pode_ver_sistema'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');
        $data['pode_gerenciar_motivos'] = $this->podeGerenciarMotivos();
        $data['titulo'] = 'Serviços Não Realizados';

        $this->load->view('tecnico/nao_realizadas', $data);
    }

    /**
     * Reagenda uma OS não realizada para uma nova data (volta à agenda).
     */
    public function reagendar_atividade()
    {
        if (!$this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Requisição inválida']);
            return;
        }

        $ocorrencia_id = (int) $this->input->post('ocorrencia_id');
        $nova_data = trim((string) $this->input->post('nova_data'));
        $tecnico_id = $this->session->userdata('id_admin');

        $oc = $this->naorealizada_model->getOcorrencia($ocorrencia_id);
        if (!$oc) {
            echo json_encode(['success' => false, 'message' => 'Ocorrência não encontrada.']);
            return;
        }

        // Confirma que a OS pertence ao técnico.
        if (!$this->tecnico_model->getOsById($oc->os_id, $tecnico_id)) {
            echo json_encode(['success' => false, 'message' => 'OS não designada a você.']);
            return;
        }

        if ($nova_data === '' || !strtotime($nova_data)) {
            echo json_encode(['success' => false, 'message' => 'Informe uma data válida para o reagendamento.']);
            return;
        }

        if (!$this->naorealizada_model->reagendar($ocorrencia_id, $nova_data, $tecnico_id)) {
            echo json_encode(['success' => false, 'message' => 'Não foi possível reagendar (talvez já resolvida).']);
            return;
        }

        log_info('Técnico reagendou OS não realizada. OS ID: ' . $oc->os_id);
        $this->avisarClienteAtendimento($oc->os_id, 'os_reagendada');
        echo json_encode(['success' => true, 'message' => 'OS reagendada para ' . date('d/m/Y', strtotime($nova_data)) . '.']);
    }

    /**
     * Reabre uma OS não realizada para refazer (sem alterar a data).
     */
    public function reabrir_atividade()
    {
        if (!$this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Requisição inválida']);
            return;
        }

        $ocorrencia_id = (int) $this->input->post('ocorrencia_id');
        $tecnico_id = $this->session->userdata('id_admin');

        $oc = $this->naorealizada_model->getOcorrencia($ocorrencia_id);
        if (!$oc) {
            echo json_encode(['success' => false, 'message' => 'Ocorrência não encontrada.']);
            return;
        }

        if (!$this->tecnico_model->getOsById($oc->os_id, $tecnico_id)) {
            echo json_encode(['success' => false, 'message' => 'OS não designada a você.']);
            return;
        }

        if (!$this->naorealizada_model->reabrir($ocorrencia_id, $tecnico_id)) {
            echo json_encode(['success' => false, 'message' => 'Não foi possível reabrir (talvez já resolvida).']);
            return;
        }

        log_info('Técnico reabriu OS não realizada. OS ID: ' . $oc->os_id);
        echo json_encode(['success' => true, 'message' => 'OS reaberta para refazer.']);
    }

    /* ================================================================= *
     *  MOTIVOS (lista gerenciável de "não realizado")
     * ================================================================= */

    private function podeGerenciarMotivos()
    {
        return $this->permission->checkPermission(
            $this->session->userdata('permissao'),
            'cMotivoNaoRealizado'
        );
    }

    /**
     * Tela para gerenciar (adicionar/remover) os motivos de "não realizado".
     */
    public function motivos_nao_realizado()
    {
        if (!$this->podeGerenciarMotivos()) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerenciar motivos.');
            redirect('tecnico/nao_realizadas');
        }

        $data['motivos'] = $this->naorealizada_model->getMotivos(false);
        $data['emitente'] = $this->mapos_model->getEmitente();
        $data['pode_ver_sistema'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');
        $data['titulo'] = 'Motivos de Não Realizado';

        $this->load->view('tecnico/motivos_nao_realizado', $data);
    }

    public function salvar_motivo_nao_realizado()
    {
        if (!$this->podeGerenciarMotivos()) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerenciar motivos.');
            redirect('tecnico/nao_realizadas');
        }

        $nome = trim((string) $this->input->post('nome'));
        if ($nome === '') {
            $this->session->set_flashdata('error', 'Informe o nome do motivo.');
        } elseif (!$this->naorealizada_model->addMotivo($nome)) {
            $this->session->set_flashdata('error', 'Motivo inválido ou já existente.');
        } else {
            $this->session->set_flashdata('success', 'Motivo adicionado.');
        }

        redirect('tecnico/motivos_nao_realizado');
    }

    public function remover_motivo_nao_realizado($id = null)
    {
        if ($this->input->method() !== 'post') {
            $this->session->set_flashdata('error', 'Ação inválida: use o botão da tela.');
            redirect('tecnico/motivos_nao_realizado');
        }

        if (!$this->podeGerenciarMotivos()) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerenciar motivos.');
            redirect('tecnico/nao_realizadas');
        }

        if ($this->naorealizada_model->removerMotivo((int) $id)) {
            $this->session->set_flashdata('success', 'Motivo removido.');
        } else {
            $this->session->set_flashdata('error', 'Não foi possível remover o motivo.');
        }

        redirect('tecnico/motivos_nao_realizado');
    }

    public function reativar_motivo_nao_realizado($id = null)
    {
        if ($this->input->method() !== 'post') {
            $this->session->set_flashdata('error', 'Ação inválida: use o botão da tela.');
            redirect('tecnico/motivos_nao_realizado');
        }

        if (!$this->podeGerenciarMotivos()) {
            $this->session->set_flashdata('error', 'Você não tem permissão para gerenciar motivos.');
            redirect('tecnico/nao_realizadas');
        }

        $this->naorealizada_model->reativarMotivo((int) $id);
        $this->session->set_flashdata('success', 'Motivo reativado.');
        redirect('tecnico/motivos_nao_realizado');
    }

    /**
     * API para listar OS (para uso em apps mobile)
     */
    public function api_listar_os()
    {
        // Verificar token/autenticacao
        $tecnico_id = $this->session->userdata('id_admin');

        $this->load->helper('os');
        $os = array_map('osSemValores', $this->tecnico_model->getMinhasOs($tecnico_id, 'todos'));

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'data' => $os
        ]);
    }

    /**
     * API para obter detalhes da OS
     */
    public function api_os_detalhes($os_id = null)
    {
        if (!$os_id) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'OS não informada']);
            return;
        }

        $tecnico_id = $this->session->userdata('id_admin');
        $os = $this->tecnico_model->getOsById($os_id, $tecnico_id);

        if (!$os) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'OS não encontrada']);
            return;
        }

        // Carregar dados adicionais
        $this->load->helper('os');
        $cliente = $this->clientes_model->getById($os->clientes_id);
        $checkin = $this->checkin_model->getCheckinAtivo($os_id);

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'data' => [
                'os' => osSemValores($os),
                'cliente' => osSemValores($cliente ?: null),
                'checkin_ativo' => $checkin
            ]
        ]);
    }

    /* ================================================================= *
     *  ATIVIDADE NÃO PROGRAMADA (aberta pelo técnico em campo)
     * ================================================================= */

    /**
     * Verifica se o técnico logado pode abrir atividades não programadas.
     */
    private function podeCriarAtividade()
    {
        return $this->permission->checkPermission(
            $this->session->userdata('permissao'),
            'aTecnicoAtividade'
        );
    }

    /**
     * Formulário para abrir uma atividade não programada.
     */
    public function nova_atividade()
    {
        if (!$this->podeCriarAtividade()) {
            $this->session->set_flashdata('error', 'Você não tem permissão para abrir atividades não programadas.');
            redirect('tecnico');
        }

        $data['emitente'] = $this->mapos_model->getEmitente();
        $data['pode_ver_sistema'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');
        $data['titulo'] = 'Nova Atividade';

        $this->load->view('tecnico/nova_atividade', $data);
    }

    /**
     * Persiste a atividade não programada como uma OS (status "Aberto"),
     * já vinculada ao técnico logado, e anexa serviços/produtos com o preço
     * resolvido no servidor (o técnico nunca informa valor).
     */
    /**
     * Adiciona uma observacao do tecnico durante o atendimento (AJAX, POST).
     */
    public function adicionar_observacao()
    {
        $this->output->set_content_type('application/json');
        $os_id = (int) $this->input->post('os_id');
        $texto = trim((string) $this->input->post('texto'));
        $tecnico_id = $this->session->userdata('id_admin');

        if (!$this->input->is_ajax_request() || $this->input->method() !== 'post') {
            return $this->output->set_output(json_encode(['success' => false, 'message' => 'Requisição inválida.']));
        }
        if (!$os_id || !$this->tecnico_model->getOsById($os_id, $tecnico_id)) {
            return $this->output->set_output(json_encode(['success' => false, 'message' => 'OS não designada a você.']));
        }
        $len = function_exists('mb_strlen') ? mb_strlen($texto) : strlen($texto);
        if ($len < 1 || $len > 2000) {
            return $this->output->set_output(json_encode(['success' => false, 'message' => 'Escreva de 1 a 2000 caracteres.']));
        }
        $ativo = $this->checkin_model->getCheckinAtivo($os_id);
        $id = $this->os_observacoes_tecnico_model->adicionar($os_id, $tecnico_id, $texto, $ativo ? $ativo->idCheckin : null);
        if (!$id) {
            return $this->output->set_output(json_encode(['success' => false, 'message' => 'Não foi possível salvar a observação.']));
        }

        return $this->output->set_output(json_encode(['success' => true, 'message' => 'Observação registrada.']));
    }

    /**
     * Lista as observacoes do tecnico de uma OS (AJAX, GET).
     */
    public function listar_observacoes($os_id = null)
    {
        $this->output->set_content_type('application/json');
        $os_id = (int) $os_id;
        $tecnico_id = $this->session->userdata('id_admin');
        $permitido = $os_id && $this->tecnico_model->getOsById($os_id, $tecnico_id);
        if (!$permitido && $os_id) {
            $this->load->model('obras_model');
            $permitido = $this->obras_model->osEmProjetoDoUsuario($os_id, $tecnico_id);
        }
        if (!$permitido) {
            return $this->output->set_output(json_encode(['success' => false, 'itens' => []]));
        }
        $itens = [];
        foreach ($this->os_observacoes_tecnico_model->listarPorOs($os_id) as $o) {
            $itens[] = [
                'id' => (int) $o->id,
                'texto' => $o->texto,
                'hora' => date('d/m/Y H:i', strtotime($o->data_hora)),
                'autor' => $o->nome_usuario ?: 'Técnico',
            ];
        }

        return $this->output->set_output(json_encode(['success' => true, 'itens' => $itens]));
    }

    public function salvar_atividade()
    {
        if (!$this->podeCriarAtividade()) {
            $this->session->set_flashdata('error', 'Você não tem permissão para abrir atividades não programadas.');
            redirect('tecnico');
        }

        $tecnico_id = $this->session->userdata('id_admin');
        $clientes_id = (int) $this->input->post('clientes_id');

        // Cliente é obrigatório.
        if (!$clientes_id) {
            $this->session->set_flashdata('error', 'Selecione um cliente para abrir a atividade.');
            redirect('tecnico/nova_atividade');
        }

        // Confirma que o cliente existe.
        if (!$this->clientes_model->getById($clientes_id)) {
            $this->session->set_flashdata('error', 'Cliente inválido.');
            redirect('tecnico/nova_atividade');
        }

        $hoje = date('Y-m-d');

        $osData = [
            'dataInicial'      => $hoje,
            'dataFinal'        => $hoje,
            'clientes_id'      => $clientes_id,
            'usuarios_id'      => $tecnico_id,
            'tecnico_responsavel' => $tecnico_id,
            'garantia'         => 0,
            'descricaoProduto' => (string) $this->input->post('descricaoProduto'),
            'defeito'          => (string) $this->input->post('defeito'),
            'observacoes'      => (string) $this->input->post('observacoes'),
            'status'           => 'Aberto',
            'faturado'         => 0,
            'nao_programada'   => 1,
        ];

        if ($this->db->field_exists('chamado_id', 'os')) {
            $this->load->helper('chamado_cobranca');
            $osData['chamado_id'] = chamado_normalizar($this->input->post('chamado_id'));

            // Clientes como Nova Era - Mercantil e Pátio Gourmet só aceitam com o chamado.
            $this->load->model('atividade_pendencias_model');
            if ((string) $osData['chamado_id'] === '' && $this->atividade_pendencias_model->exigeChamado($clientes_id)) {
                $this->session->set_flashdata('error', 'Este cliente exige o Nº do chamado. Informe o chamado para abrir a atividade.');
                redirect('tecnico/nova_atividade');
            }
        }

        $idOs = $this->tecnico_model->criarAtividade($osData);

        if (!$idOs) {
            $this->session->set_flashdata('error', 'Não foi possível abrir a atividade. Tente novamente.');
            redirect('tecnico/nova_atividade');
        }

        $this->load->model('produtos_model');
        $controlaEstoque = !empty($this->data['configuration']['control_estoque']);

        // Serviços selecionados (preço resolvido no servidor).
        $servicos = $this->input->post('servicos');
        if (is_array($servicos)) {
            foreach ($servicos as $s) {
                $servicoId = (int) (is_array($s) ? ($s['id'] ?? 0) : $s);
                if (!$servicoId) {
                    continue;
                }
                $qtd = (int) (is_array($s) ? ($s['quantidade'] ?? 1) : 1);
                $qtd = $qtd > 0 ? $qtd : 1;
                $preco = $this->tecnico_model->getPrecoServico($servicoId);

                $this->os_model->add('servicos_os', [
                    'servicos_id' => $servicoId,
                    'quantidade'  => $qtd,
                    'preco'       => $preco,
                    'os_id'       => $idOs,
                    'subTotal'    => $preco * $qtd,
                ]);
            }
        }

        // Produtos selecionados (preço/estoque resolvidos no servidor).
        $produtos = $this->input->post('produtos');
        if (is_array($produtos)) {
            foreach ($produtos as $p) {
                $produtoId = (int) (is_array($p) ? ($p['id'] ?? 0) : $p);
                if (!$produtoId) {
                    continue;
                }
                $qtd = (int) (is_array($p) ? ($p['quantidade'] ?? 1) : 1);
                $qtd = $qtd > 0 ? $qtd : 1;

                $produto = $this->tecnico_model->getProduto($produtoId);
                if (!$produto) {
                    continue;
                }
                $preco = (float) $produto->precoVenda;

                $this->os_model->add('produtos_os', [
                    'quantidade'  => $qtd,
                    'subTotal'    => $preco * $qtd,
                    'produtos_id' => $produtoId,
                    'preco'       => $preco,
                    'os_id'       => $idOs,
                ]);

                if ($controlaEstoque) {
                    $this->produtos_model->updateEstoque($produtoId, $qtd, '-', ['tipo' => 'tecnico', 'referencia' => $idOs]);
                }
            }
        }

        // Atividade realizada (observacoes do tecnico): opcional, max 2000 caracteres.
        $atividadeRealizada = trim((string) $this->input->post('atividade_realizada'));
        if ($atividadeRealizada !== '') {
            $this->os_observacoes_tecnico_model->adicionar($idOs, $tecnico_id, mb_substr($atividadeRealizada, 0, 2000));
        }

        // Fotos (data URL reduzida no aparelho) e assinatura do solicitante: opcionais.
        // Falha aqui nao desfaz a atividade ja criada; o tecnico e avisado.
        $avisoAnexo = $this->anexarFotosEAssinaturaAtividade($idOs, $tecnico_id);

        log_info('Técnico abriu atividade não programada. OS ID: ' . $idOs);
        $this->session->set_flashdata('success', 'Atividade aberta com sucesso!' . $avisoAnexo);
        redirect('tecnico/visualizar/' . $idOs);
    }

    /**
     * Grava as fotos (fotos[]) e a assinatura do solicitante enviadas ao abrir a
     * atividade. Devolve texto de aviso (vazio se tudo certo).
     */
    private function anexarFotosEAssinaturaAtividade($idOs, $tecnico_id)
    {
        $falhas = [];
        $this->load->model('fotosatendimento_model');

        $enviadas = $this->input->post('fotos', false); // sem filtro XSS: validado em salvarFotoBase64
        if (is_array($enviadas)) {
            foreach (array_slice($enviadas, 0, 6) as $dataUrl) {
                if (!is_string($dataUrl) || strpos($dataUrl, 'base64,') === false) {
                    continue;
                }
                $r = $this->fotosatendimento_model->salvarFotoBase64($dataUrl, $idOs, $tecnico_id, null, 'durante', '');
                if (isset($r['error'])) {
                    $falhas[] = 'uma foto';
                    continue;
                }
                $id = $this->fotosatendimento_model->add([
                    'os_id' => $idOs,
                    'checkin_id' => null,
                    'usuarios_id' => $tecnico_id,
                    'arquivo' => $r['arquivo'],
                    'path' => $r['path'],
                    'url' => $r['url'],
                    'descricao' => '',
                    'etapa' => 'durante',
                    'data_upload' => date('Y-m-d H:i:s'),
                    'tamanho' => $r['tamanho'],
                    'tipo_arquivo' => $r['tipo'],
                    'imagem_base64' => $r['imagem_base64'],
                    'mime_type' => $r['mime_type'],
                ], true);
                if (!$id) {
                    $falhas[] = 'uma foto';
                }
            }
        }

        $assinatura = dataurl_imagem($this->input->post('assinatura', false));
        if ($assinatura !== null && strlen($assinatura) >= 100) {
            $nome = $this->cortar($this->input->post('assinatura_nome'), 100);
            $imagem = $this->assinaturas_model->salvarImagem($assinatura, $idOs, 'solicitante');
            if (!$imagem) {
                $falhas[] = 'a assinatura';
            } elseif (isset($imagem['modo']) && $imagem['modo'] === 'arquivo') {
                $this->assinaturas_model->add([
                    'os_id' => $idOs,
                    'tipo' => 'solicitante',
                    'assinatura' => $imagem['path'],
                    'nome_assinante' => $nome !== '' ? $nome : null,
                    'data_assinatura' => date('Y-m-d H:i:s'),
                    'ip_address' => $this->input->ip_address(),
                ]);
            }
        }

        return $falhas ? ' Atenção: não foi possível salvar ' . implode(' e ', array_unique($falhas)) . '. Anexe novamente na OS.' : '';
    }

    /**
     * Autocomplete de clientes (Área do Técnico).
     */
    public function buscar_clientes()
    {
        $this->load->model('atividade_pendencias_model');
        $q = (string) $this->input->get('q');
        $lista = $this->tecnico_model->buscarClientes($q);

        $out = [];
        foreach ($lista as $c) {
            $fone = $c->celular ?: $c->telefone;
            $doc = $this->formatarDocumento($c->documento);
            $partes = array_filter([$c->nomeCliente, $doc, $fone]);
            $out[] = [
                'id'        => $c->idClientes,
                'label'     => implode(' · ', $partes),
                'nome'      => $c->nomeCliente,
                'documento' => $doc,
                'exige_chamado' => isset($c->exige_chamado)
                    ? (bool) $c->exige_chamado
                    : Atividade_pendencias_model::nomeExigeChamado($c->nomeCliente),
            ];
        }

        $this->output->set_content_type('application/json')->set_output(json_encode($out));
    }

    /**
     * Formata CPF (11 dígitos) ou CNPJ (14 dígitos); devolve como veio se não
     * bater o tamanho (já formatado ou vazio).
     */
    private function formatarDocumento($doc)
    {
        $num = preg_replace('/\D/', '', (string) $doc);
        if (strlen($num) === 14) {
            return preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $num);
        }
        if (strlen($num) === 11) {
            return preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $num);
        }

        return (string) $doc;
    }

    /**
     * Autocomplete de serviços SEM valor.
     */
    public function buscar_servicos()
    {
        $q = (string) $this->input->get('q');
        $lista = $this->tecnico_model->buscarServicos($q);

        $out = [];
        foreach ($lista as $s) {
            $out[] = [
                'id'    => $s->idServicos,
                'label' => $s->nome,
                'nome'  => $s->nome,
            ];
        }

        $this->output->set_content_type('application/json')->set_output(json_encode($out));
    }

    /**
     * Autocomplete de produtos SEM valor (mostra só estoque).
     */
    public function buscar_produtos()
    {
        $q = (string) $this->input->get('q');
        $lista = $this->tecnico_model->buscarProdutos($q);

        $out = [];
        foreach ($lista as $p) {
            $out[] = [
                'id'      => $p->idProdutos,
                'label'   => $p->descricao . ' · Estoque: ' . $p->estoque,
                'nome'    => $p->descricao,
                'estoque' => $p->estoque,
            ];
        }

        $this->output->set_content_type('application/json')->set_output(json_encode($out));
    }

    /**
     * Página para coletar a assinatura do solicitante: assinar no próprio
     * aparelho (canvas) ou gerar um link para o solicitante assinar no
     * celular dele (fluxo público de aceite).
     */
    public function assinatura_solicitante($os_id = null)
    {
        $tecnico_id = $this->session->userdata('id_admin');
        $os = $this->tecnico_model->getOsById($os_id, $tecnico_id);

        if (!$os) {
            $this->session->set_flashdata('error', 'OS não encontrada ou não está designada a você.');
            redirect('tecnico/os');
        }

        // Situação atual do link público (se existir).
        $this->load->model('aceite_model');
        $data['aceite_suportado'] = $this->aceite_model->suportado();
        $data['aceite_situacao'] = $this->aceite_model->situacao($os);
        $data['aceite_link'] = (!empty($os->aceite_token))
            ? site_url('aceite/' . $os->aceite_token)
            : '';

        $data['os'] = $os;
        $data['cliente'] = $this->clientes_model->getById($os->clientes_id);
        $data['assinaturas'] = $this->assinaturas_model->getByOs($os_id);
        $data['pode_ver_sistema'] = $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs');
        $data['titulo'] = 'Assinatura do Solicitante';

        $this->load->view('tecnico/assinatura_solicitante', $data);
    }

    /**
     * Salva a assinatura do solicitante feita no aparelho do técnico.
     */
    public function salvar_assinatura_solicitante()
    {
        if (!$this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Requisição inválida']);
            return;
        }

        $os_id = (int) $this->input->post('os_id');
        $tecnico_id = $this->session->userdata('id_admin');

        $os = $this->tecnico_model->getOsById($os_id, $tecnico_id);
        if (!$os) {
            echo json_encode(['success' => false, 'message' => 'OS não encontrada ou não designada a você']);
            return;
        }

        $assinaturaBruta = (string) $this->input->post('assinatura', false);
        $assinaturaBase64 = (string) dataurl_imagem($assinaturaBruta);
        if ($assinaturaBase64 === '' || strlen($assinaturaBase64) < 100) {
            $msg = trim($assinaturaBruta) === ''
                ? 'Assinatura em branco. Peça para o solicitante assinar no quadro.'
                : 'Imagem da assinatura inválida ou muito grande. Limpe o quadro e assine novamente.';
            echo json_encode(['success' => false, 'message' => $msg]);
            return;
        }

        $nome = mb_substr(trim(strip_tags((string) $this->input->post('nome'))), 0, 120);
        $documento = mb_substr(trim(strip_tags((string) $this->input->post('documento'))), 0, 30);

        $imagem = $this->assinaturas_model->salvarImagem($assinaturaBase64, $os_id, 'solicitante');

        if (!$imagem) {
            echo json_encode(['success' => false, 'message' => 'Falha ao salvar a assinatura.']);
            return;
        }

        // salvarImagem já pode ter gravado no banco (modo alternativo). Só
        // insere a linha em os_assinaturas quando salvou em arquivo.
        if (isset($imagem['modo']) && $imagem['modo'] === 'arquivo') {
            $this->assinaturas_model->add([
                'os_id' => $os_id,
                'tipo' => 'solicitante',
                'assinatura' => $imagem['path'],
                'nome_assinante' => $nome ?: null,
                'documento_assinante' => $documento ?: null,
                'data_assinatura' => date('Y-m-d H:i:s'),
                'ip_address' => $this->input->ip_address(),
            ]);
        }

        log_info('Assinatura do solicitante coletada na OS: ' . $os_id);
        echo json_encode(['success' => true, 'message' => 'Assinatura registrada com sucesso!']);
    }

    /**
     * Gera (ou regenera) o link público para o solicitante assinar no
     * próprio celular. Reaproveita o fluxo de aceite existente.
     */
    public function gerar_link_solicitante()
    {
        if (!$this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Requisição inválida']);
            return;
        }

        $os_id = (int) $this->input->post('os_id');
        $tecnico_id = $this->session->userdata('id_admin');

        $os = $this->tecnico_model->getOsById($os_id, $tecnico_id);
        if (!$os) {
            echo json_encode(['success' => false, 'message' => 'OS não encontrada ou não designada a você']);
            return;
        }

        $this->load->model('aceite_model');
        if (!$this->aceite_model->suportado()) {
            echo json_encode(['success' => false, 'message' => 'Recurso de link de assinatura não está disponível neste sistema.']);
            return;
        }

        $res = $this->aceite_model->gerarLink($os_id);
        if (!$res) {
            echo json_encode(['success' => false, 'message' => 'Não foi possível gerar o link.']);
            return;
        }

        $link = site_url('aceite/' . $res['token']);
        log_info('Técnico gerou link de assinatura do solicitante para a OS: ' . $os_id);

        echo json_encode([
            'success' => true,
            'message' => 'Link gerado com sucesso!',
            'link' => $link,
            'expira' => date('d/m/Y', strtotime($res['expira'])),
        ]);
    }

    /**
     * Envia o link de aprovação/assinatura por e-mail para um endereço
     * informado manualmente pelo técnico. Reaproveita o token de aceite
     * existente (gera um novo se ainda não houver) e enfileira o e-mail.
     */
    public function enviar_link_solicitante_email()
    {
        if (!$this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Requisição inválida']);
            return;
        }

        $os_id = (int) $this->input->post('os_id');
        $email = trim((string) $this->input->post('email'));
        $tecnico_id = $this->session->userdata('id_admin');

        $os = $this->tecnico_model->getOsById($os_id, $tecnico_id);
        if (!$os) {
            echo json_encode(['success' => false, 'message' => 'OS não encontrada ou não designada a você']);
            return;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Informe um e-mail válido.']);
            return;
        }

        $this->load->model('aceite_model');
        if (!$this->aceite_model->suportado()) {
            echo json_encode(['success' => false, 'message' => 'Recurso de link de assinatura não está disponível neste sistema.']);
            return;
        }

        // Reaproveita o token pendente; senão, gera um novo.
        $token = (!empty($os->aceite_token) && $this->aceite_model->situacao($os) === 'pendente')
            ? $os->aceite_token
            : null;

        if (!$token) {
            $res = $this->aceite_model->gerarLink($os_id);
            if (!$res) {
                echo json_encode(['success' => false, 'message' => 'Não foi possível gerar o link.']);
                return;
            }
            $token = $res['token'];
        }

        $link = site_url('aceite/' . $token);
        $emitente = $this->mapos_model->getEmitente();
        if (!$emitente || empty($emitente->email)) {
            echo json_encode(['success' => false, 'message' => 'E-mail do emitente não configurado. Configure em Emitente.']);
            return;
        }

        $nomeCliente = html_escape($os->nomeCliente ?: 'Cliente');
        $nomeEmitente = html_escape($emitente->nome ?: 'Equipe');
        $assunto = 'Assinatura do serviço - OS #' . sprintf('%04d', $os_id);
        $html =
            '<p>Olá, ' . $nomeCliente . '!</p>' .
            '<p>Por favor, confirme e assine o serviço realizado (OS #' . sprintf('%04d', $os_id) . ') no link abaixo:</p>' .
            '<p><a href="' . $link . '" style="display:inline-block;padding:12px 20px;background:#667eea;color:#fff;text-decoration:none;border-radius:6px">Abrir e assinar</a></p>' .
            '<p>Ou copie e cole no navegador:<br>' . $link . '</p>' .
            '<p>Atenciosamente,<br>' . $nomeEmitente . '</p>';

        $this->load->model('email_model');
        $headers = ['From' => $emitente->email, 'Subject' => $assunto, 'Return-Path' => ''];
        $ok = $this->email_model->add('email_queue', [
            'to' => $email,
            'message' => $html,
            'status' => 'pending',
            'date' => date('Y-m-d H:i:s'),
            'headers' => serialize($headers),
        ]);

        if (!$ok) {
            echo json_encode(['success' => false, 'message' => 'Falha ao enfileirar o e-mail.']);
            return;
        }

        log_info('Técnico enviou link de assinatura por e-mail (' . $email . ') da OS: ' . $os_id);
        echo json_encode([
            'success' => true,
            'message' => 'E-mail enfileirado para ' . $email . '. O envio ocorre automaticamente em instantes.',
            'link' => $link,
        ]);
    }
}
