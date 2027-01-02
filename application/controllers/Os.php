<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Os extends MY_Controller
{
    /** Filtros da listagem, na query string (listagemFiltros()). */
    public const FILTROS = [
        'pesquisa' => 'texto',
        'status' => ['andamento', 'orcamento', 'Orçamento', 'Negociação', 'Aberto', 'Aprovado', 'Em Andamento', 'Aguardando Peças', 'Não Realizado', 'Finalizado', 'Faturado', 'Cancelado'],
        'de' => 'texto',
        'ate' => 'texto',
        'chamado' => 'texto',
        'obra_id' => 'texto',
    ];

    public function __construct()
    {
        parent::__construct();
        $this->load->helper(['form', 'os', 'painel']);
        $this->load->model('os_model');
        $this->data['menuOs'] = 'OS';
    }

    public function index()
    {
        $this->gerenciar();
    }

    /**
     * Listagem de OS migrada para os componentes da v5 (#2842), no padrão das
     * listagens (#2852): filtros na URL, paginação que os mantém e exclusão
     * confirmada em modal-confirm.
     */
    public function gerenciar()
    {
        // Sem vOs nem vTecnicoOS a lista não abre.
        if (! $this->hasAnyPermission(['vOs', 'vTecnicoOS'])) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar ordens de serviço.');
            redirect(base_url());
        }

        $filtros = $this->filtrosDaListagem();
        // Técnico (vTecnicoOS sem eOs) só vê as OS atribuídas a ele.
        $somenteDoTecnico = $this->permite('vTecnicoOS') && ! $this->permite('eOs')
            ? (int) $this->session->userdata('id_admin')
            : null;
        if ($somenteDoTecnico !== null) {
            $filtros['tecnico_responsavel'] = (string) $somenteDoTecnico;
        }
        $offset = (int) $this->uri->segment(3);
        // "Mostrar N registros" da barra da tabela (10, 25, 50 ou 100); sem escolha vale a configuração.
        $escolhido = (int) $this->input->get('por_pagina');
        $porPagina = in_array($escolhido, [10, 25, 50, 100], true) ? $escolhido : max(1, (int) $this->data['configuration']['per_page']);
        // A paginação lê o tamanho da página da configuração: usa o escolhido na barra da tabela.
        $this->data['configuration']['per_page'] = $porPagina;
        $this->data['por_pagina'] = $porPagina;
        $statusVisiveis = osStatusVisiveis($this->data['configuration']['os_status_list'] ?? null);
        $total = $this->os_model->contar($filtros, $statusVisiveis);

        $this->data['filtros'] = array_diff_key($filtros, ['tecnico_responsavel' => true]);
        $this->data['total'] = $total;
        $this->data['status_ocultos'] = ! isset($filtros['pesquisa']) && ! isset($filtros['status']) && $statusVisiveis !== null
            && array_diff(array_keys(OS_STATUS_VARIANTES), $statusVisiveis) !== [];
        $this->data['results'] = $this->os_model->listar($filtros, $porPagina, $offset, $statusVisiveis);
        $this->data['paginacao'] = $this->paginacao(site_url('os/gerenciar'), $total, $offset, null, $this->data['filtros'] + ($escolhido === $porPagina ? ['por_pagina' => (string) $porPagina] : []));
        $this->data['pode'] = [
            'adicionar' => $this->permite('aOs'),
            'editar' => $this->permite('eOs'),
            'excluir' => $this->permite('dOs'),
        ];
        $this->data['controle_editos'] = ($this->data['configuration']['control_editos'] ?? '0') == '1';

        // Projetos (filtro e selo de cada OS da página, sem N+1) e troca rápida de status.
        $this->load->model('obras_model');
        $this->data['projetosFiltro'] = $this->db->table_exists('obras') ? $this->obras_model->getProjetosParaVincular() : [];
        $this->data['vinculosPorOs'] = $this->vinculosDasOs($this->data['results']);
        $this->data['statusRapidos'] = $this->permite('eOs') ? $this->statusChamadoPermitidos() : [];
        $this->data['pode'] += ['valores' => $this->valoresVisiveis(), 'ver' => $this->permite('vOs'), 'duplicar' => $this->permite('aOs'), 'nfe' => $this->permite('eNfe'), 'central' => $this->permite('eOs')];
        $this->load->model('mapos_model');
        $this->data['texto_de_notificacao'] = $this->data['configuration']['notifica_whats'] ?? '';
        $this->data['emitente'] = $this->mapos_model->getEmitente();

        // "Nova OS" fica no cabeçalho da página, em verde, como na versão anterior.

        $this->data['view'] = 'os/os';

        return $this->layout();
    }

    /**
     * Filtros válidos da listagem: pesquisa (texto), status (um dos status de
     * OS) e as datas de/ate em AAAA-MM-DD (input type=date); data inválida é
     * descartada.
     *
     * @return array<string, string>
     */
    private function filtrosDaListagem(): array
    {
        $filtros = listagemFiltros(self::FILTROS, $this->input->get());

        foreach (['de', 'ate'] as $data) {
            if (isset($filtros[$data])) {
                $valida = dataIsoParaYmd($filtros[$data]);
                if ($valida === null) {
                    unset($filtros[$data]);
                } else {
                    $filtros[$data] = $valida;
                }
            }
        }

        return $filtros;
    }

    public function adicionar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar O.S.');
            redirect(base_url());
        }

        return $this->formulario(null);
    }

    /** Copia uma OS (cabeçalho e itens) para outro cliente/CNPJ, como rascunho. */
    public function duplicar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para adicionar O.S.');
            redirect(base_url());
        }

        if ($this->input->method() !== 'post') {
            redirect(site_url('os'));
        }

        $idOrigem = $this->input->post('idOs');
        $clientesId = $this->input->post('clientes_id');

        if (! is_numeric($idOrigem) || ! is_numeric($clientesId)) {
            $this->session->set_flashdata('error', 'Selecione a OS de origem e o cliente/CNPJ de destino.');
            redirect(site_url('os'));
        }

        $novoId = $this->os_model->duplicarOs((int) $idOrigem, (int) $clientesId);

        if (is_numeric($novoId)) {
            $this->session->set_flashdata('success', 'OS #' . (int) $idOrigem . ' copiada com sucesso para o cliente selecionado. Revise os dados da nova OS.');
            log_info('Duplicou a OS #' . (int) $idOrigem . ' para nova OS #' . $novoId . ' (cliente ' . (int) $clientesId . ').');
            redirect(site_url('os/editar/') . $novoId);
        }

        $this->session->set_flashdata('error', 'Ocorreu um erro ao copiar a OS.');
        redirect(site_url('os'));
    }

    public function editar()
    {
        $os = is_numeric($this->uri->segment(3)) ? $this->os_model->getById((int) $this->uri->segment(3)) : null;
        if (! $os) {
            $this->session->set_flashdata('error', 'OS não encontrada ou parâmetro inválido.');
            redirect('os/gerenciar');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para editar O.S.');
            redirect(base_url());
        }

        // Pelo id da URL: na v4 a checagem usava o POST, e o GET de uma OS
        // faturada ou cancelada abria a tela de edição.
        if (! $this->os_model->isEditable((int) $os->idOs)) {
            $this->session->set_flashdata('error', 'Esta OS está faturada ou cancelada e não pode mais ser alterada. Se precisar, abra uma nova OS.');
            redirect(site_url('os'));
        }

        return $this->formulario($os);
    }

    /**
     * Formulário de OS, para cadastrar e editar os dados (#2842), no padrão
     * dos formulários da v5 (#2851): POST comum, validação no servidor com os
     * erros em cada campo e redirecionamento com toast.
     *
     * Produtos, serviços, anexos, anotações, desconto e faturamento ficam na
     * tela da OS (os/visualizar).
     */
    private function formulario(?object $os)
    {
        $erros = [];
        $dados = [];

        if ($this->input->method() === 'post') {
            $erros = $this->validarFormulario('os');
            // As regras do grupo "os" checam os ids ocultos; o erro aparece no
            // campo visível do autocomplete.
            foreach (['clientes_id' => 'cliente', 'usuarios_id' => 'tecnico'] as $oculto => $visivel) {
                if (isset($erros[$oculto])) {
                    $erros[$visivel] = $erros[$oculto];
                    unset($erros[$oculto]);
                }
            }

            if ($erros === []) {
                [$dados, $erros] = osDadosDoFormulario($this->input->post());
            }

            // Campos do fork: tipo de serviço, nº do chamado, contrato/SLA e equipe.
            if ($erros === []) {
                $dados += $this->camposExtrasDaOs($os);
            }

            if ($erros === []) {
                if (! $this->os_model->existe('clientes', 'idClientes', $dados['clientes_id'])) {
                    $erros['cliente'] = 'Escolha um cliente da lista.';
                }
                if (! $this->os_model->existe('usuarios', 'idUsuarios', $dados['usuarios_id'], true)) {
                    $erros['tecnico'] = 'Escolha um técnico ativo da lista.';
                }
                if ($dados['garantias_id'] !== null && ! $this->os_model->existe('garantias', 'idGarantias', $dados['garantias_id'])) {
                    $erros['termoGarantia'] = 'Escolha um termo da lista ou deixe o campo em branco.';
                }
            }

            if ($erros === []) {
                $idOs = $os === null ? $this->criarOs($dados) : $this->salvarOs($os, $dados);

                if ($idOs !== null) {
                    if ($os === null) {
                        $this->notificarOs($idOs, 'Ordem de Serviço - Criada', 'os_aberta');
                    } else {
                        // E-mail (conforme configuração) e WhatsApp (os_editada / os_finalizada).
                        $this->notificarEdicaoOs($idOs);
                    }

                    if ($os === null) {
                        log_info('Adicionou uma OS. ID: ' . $idOs);
                        $this->session->set_flashdata('success', 'OS #' . $idOs . ' criada. Agora adicione os produtos e serviços.');

                        return redirect('os/visualizar/' . $idOs . ($this->permite('eOs') ? '?aba=produtos' : ''));
                    }

                    log_info('Alterou uma OS. ID: ' . $idOs);
                    $this->session->set_flashdata('success', 'Alterações da OS #' . $idOs . ' salvas.');

                    return redirect('os/editar/' . $idOs);
                }

                $erros['_geral'] = 'Não foi possível salvar. Tente de novo.';
            }
        }

        $this->data['os'] = $os;
        $this->data['valores'] = osValoresDoFormulario(
            $this->input->method() === 'post' ? $this->input->post() : null,
            $os,
            [
                'tecnico' => (string) $this->session->userdata('nome_admin'),
                'usuarios_id' => (string) $this->session->userdata('id_admin'),
                'status' => 'Aberto',
                'dataInicial' => date('Y-m-d'),
            ]
        );
        $this->data['erros'] = $erros;
        $this->data += $this->dadosExtrasDoFormulario($os);
        if ($os !== null) {
            // Selo "Projeto > Etapa" (somente leitura) no topo da edição.
            $this->load->model('obras_model');
            $this->data['vinculoProjeto'] = $this->obras_model->getVinculoDaOs((int) $os->idOs);
            $this->data['podeVerProjeto'] = $this->permite('vObras');
        }
        // Campos com formatação do editor antigo (Trumbowyg), que sai ao salvar.
        $this->data['formatados'] = $os === null ? [] : array_values(array_filter(OS_CAMPOS_TEXTO, static fn ($campo) => osTemFormatacao($os->{$campo} ?? null)));
        $this->data['pode'] = [
            'cadastrar_cliente' => $this->permite('aCliente'),
            'ver_os' => $os !== null,
        ];
        $this->data['view'] = 'os/formulario';

        return $this->layout();
    }

    /** Cria a OS e devolve o id, ou null se não gravou. */
    private function criarOs(array $dados): ?int
    {
        $id = $this->os_model->add('os', $dados + ['faturado' => 0], true);
        if (! is_numeric($id)) {
            return null;
        }

        $this->os_model->registrarStatus((int) $id, null, (string) $dados['status'], $this->usuarioLogado());

        // Notificação automática por WhatsApp quando o status inicial já está na lista configurada.
        $this->load->model('mapos_model');
        $osNova = $this->os_model->getById((int) $id);
        if ($osNova) {
            $this->notificarWhatsAppAutomatico($osNova, $this->mapos_model->getEmitente(), 'os_aberta');
        }

        return (int) $id;
    }

    private function usuarioLogado(): ?int
    {
        $id = (int) $this->session->userdata('id_admin');

        return $id > 0 ? $id : null;
    }

    /**
     * Grava os dados da OS. Cancelar devolve os produtos ao estoque, e sair de
     * Cancelado volta a debitá-los, como na v4.
     */
    private function salvarOs(object $os, array $dados): ?int
    {
        $idOs = (int) $os->idOs;
        $antes = strtolower((string) $os->status);
        $depois = strtolower((string) $dados['status']);

        // Material: OS cobrada pelo projeto (ADR-015) devolve/debita no almoxarifado do projeto.
        $this->load->model('obras_model');
        $this->load->library('projeto_sync');
        $vinculo = $this->obras_model->getVinculoDaOs($idOs);

        if ($depois === 'cancelado' && $antes !== 'cancelado') {
            if (\Projeto_sync::decidirDestinoEstoque($vinculo, 'cancelar') === 'projeto') {
                $this->projeto_sync->devolverMaterialDaOs($idOs);
            } else {
                $this->devolucaoEstoque($idOs);
            }
        }
        if ($antes === 'cancelado' && $depois !== 'cancelado') {
            if (\Projeto_sync::decidirDestinoEstoque($vinculo, 'reabrir') === 'projeto') {
                $this->projeto_sync->debitarMaterialDaOs($idOs);
            } else {
                $this->debitarEstoque($idOs);
            }
        }

        if (! $this->os_model->edit('os', $dados, 'idOs', $idOs)) {
            return null;
        }

        $this->os_model->registrarStatus($idOs, (string) $os->status, (string) $dados['status'], $this->usuarioLogado());
        $this->os_model->notificarMudancaStatus($idOs, (string) $os->status, (string) $dados['status']);

        return $idOs;
    }

    /**
     * E-mail automático da OS, conforme as configurações os_notification e
     * email_automatico.
     */
    private function notificarOs(int $idOs, string $assunto, ?string $evento = null): void
    {
        $configuracao = $this->data['configuration'];
        if (($configuracao['os_notification'] ?? 'nenhum') === 'nenhum' || ($configuracao['email_automatico'] ?? 0) != 1) {
            return;
        }

        $this->load->model('mapos_model');
        $this->load->model('usuarios_model');

        $os = $this->os_model->getById($idOs);
        $emitente = $this->mapos_model->getEmitente();
        $tecnico = $this->usuarios_model->getById($os->usuarios_id);

        $remetentes = match ($configuracao['os_notification']) {
            'todos' => [$os->email, $tecnico->email ?? null, $emitente->email ?? null],
            'tecnico' => [$tecnico->email ?? null],
            'emitente' => [$emitente->email ?? null],
            default => [$os->email],
        };

        $this->enviarOsPorEmail($idOs, array_values(array_filter($remetentes)), $assunto, $evento);
    }

    /**
     * Tela da OS (#2842): resumo, produtos, serviços, anexos, anotações e
     * histórico em abas (?aba=). Itens, anexos, anotações e desconto mudam
     * sem recarregar a página: os endpoints devolvem os trechos da tela
     * (views/os/partes/*) renderizados de novo.
     */
    public function visualizar()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }

        $this->data['result'] = $this->os_model->getById((int) $this->uri->segment(3));

        // OS inexistente: mesmo tratamento do editar(), em vez de renderizar a
        // view com $result nulo (#2901).
        if (! $this->data['result']) {
            $this->session->set_flashdata('error', 'OS não encontrada ou parâmetro inválido.');
            redirect('os/gerenciar');
        }

        // Técnico (vTecnicoOS sem eOs) só abre as OS atribuídas a ele.
        if ($this->permite('vTecnicoOS') && ! $this->permite('eOs')
            && (int) ($this->data['result']->tecnico_responsavel ?? 0) !== (int) $this->session->userdata('id_admin')) {
            $this->session->set_flashdata('error', 'Você só pode visualizar ordens de serviço atribuídas a você.');
            redirect('tecnico');
        }

        $aba = listagemFiltros(['aba' => OS_ABAS], $this->input->get())['aba'] ?? 'resumo';
        $this->data = array_merge($this->data, $this->dadosDaTela($this->data['result'], $aba));
        $this->data = array_merge($this->data, $this->dadosDoFork($this->data['result'], $aba));


        $this->load->helper('cobranca');

        $this->data['view'] = 'os/visualizar';

        return $this->layout();
    }

    /**
     * Tudo o que a tela da OS e os trechos (views/os/partes/*) usam. Os
     * endpoints de itens chamam de novo depois de gravar, para devolver os
     * trechos já com os dados novos.
     */
    private function dadosDaTela(object $os, string $aba): array
    {
        $idOs = (int) $os->idOs;
        $this->load->model('mapos_model');
        $emitente = $this->mapos_model->getEmitente();
        $configuracao = $this->data['configuration'];

        $totais = $this->os_model->totais($os);
        $editavel = $this->os_model->isEditable($idOs);
        $cobrancas = $this->os_model->getCobrancas($idOs);
        $produtos = $this->os_model->getProdutos($idOs, true);
        $servicos = $this->os_model->getServicos($idOs);
        $anexos = $this->os_model->getAnexos($idOs);
        $anotacoes = $this->os_model->getAnotacoes($idOs);
        $historico = $this->os_model->getHistorico($idOs);

        $pixPayload = $this->os_model->getPixPayload($idOs, $configuracao['pix_key'] ?? null, $emitente);
        $telefone = osTelefoneWhatsApp($os->celular_cliente ?: $os->telefone_cliente);

        $troca = [
            '{CLIENTE_NOME}' => (string) $os->nomeCliente,
            '{NUMERO_OS}' => (string) $idOs,
            '{STATUS_OS}' => (string) $os->status,
            '{VALOR_OS}' => dinheiro($totais['total']),
            '{DESCRI_PRODUTOS}' => (string) $os->descricaoProduto,
            '{EMITENTE}' => (string) ($emitente->nome ?? ''),
            '{TELEFONE_EMITENTE}' => (string) ($emitente->telefone ?? ''),
            '{OBS_OS}' => (string) $os->observacoes,
            '{DEFEITO_OS}' => (string) $os->defeito,
            '{LAUDO_OS}' => (string) $os->laudoTecnico,
            '{DATA_FINAL}' => dataBr($os->dataFinal),
            '{DATA_INICIAL}' => dataBr($os->dataInicial),
            '{DATA_GARANTIA}' => (string) $os->garantia . ' dias',
        ];

        return [
            'os' => $os,
            'aba' => $aba,
            'totais' => $totais,
            'produtos' => $produtos,
            'servicos' => $servicos,
            'anexos' => $anexos,
            'anotacoes' => $anotacoes,
            'historico' => $historico,
            'historico_disponivel' => $this->os_model->historicoDisponivel(),
            'cobranca' => $cobrancas[0] ?? null,
            'emitente' => $emitente,
            'controle_estoque' => (bool) ($configuracao['control_estoque'] ?? false),
            'pix' => $pixPayload === null ? null : [
                'payload' => $pixPayload,
                'qr' => $this->os_model->getQrCode($idOs, $configuracao['pix_key'], $emitente),
                'chave' => $this->formatarChave($configuracao['pix_key']),
            ],
            'whatsapp' => $telefone === null ? null : [
                'telefone' => $telefone,
                'texto' => osTextoWhatsApp($configuracao['notifica_whats'] ?? '', $troca),
            ],
            'garantia_ate' => osVencimentoGarantia($os->dataFinal, $os->garantia, $os->status),
            'pode' => [
                'editar' => $editavel,
                'faturar' => $this->valoresVisiveis() && $editavel && (int) $os->faturado === 0 && $os->status !== 'Cancelado',
                'excluir' => $editavel && $this->permite('dOs'),
                'cobrar' => $this->valoresVisiveis() && $this->permite('aCobranca') && ! $cobrancas && $totais['total'] > 0,
                // Pode vir a cobrar: a tela já leva o modal, mesmo com a OS ainda sem itens.
                'pode_cobrar' => $this->valoresVisiveis() && $this->permite('aCobranca') && ! $cobrancas,
                'ver_cobranca' => $this->permite('vCobranca'),
                'ver_cliente' => $this->permite('vCliente'),
                'valores' => $this->valoresVisiveis(),
                'ver_os' => $this->permite('vOs'),
                'ver_nfe' => $this->permite('vNfe'),
                'emitir_nfe' => $this->permite('eNfe'),
                'cancelar_nfe' => $this->permite('dNfe'),
                'gerar_boleto' => $this->permite('aCobranca'),
                'ver_cobranca_nfe' => $this->permite('vCobranca'),
                'atendimento' => $this->hasAnyPermission(['vBtnAtendimento', 'eOs', 'eTecnicoCheckin', 'eTecnicoCheckout']),
                'duplicar' => $this->permite('aOs'),
            ],
        ];
    }

    /**
     * Trechos da tela da OS renderizados de novo, para os endpoints de itens
     * devolverem ao JavaScript (que troca o conteúdo de [data-os-parte]).
     *
     * @param  list<string>  $partes  Arquivos de views/os/partes/
     * @return array<string, string>
     */
    protected function partesDaTela(int $idOs, array $partes): array
    {
        $os = $this->os_model->getById($idOs);
        $aba = listagemFiltros(['aba' => OS_ABAS], $this->input->post())['aba'] ?? 'resumo';
        $dados = $this->dadosDaTela($os, $aba);

        $html = [];
        foreach ($partes as $parte) {
            $html[$parte] = $this->load->view('os/partes/' . $parte, $dados, true);
        }

        return $html;
    }

    /** Resposta JSON dos endpoints da tela da OS. */
    private function responderJson(int $status, array $corpo): void
    {
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($corpo));
    }

    /**
     * OS do POST (idOs) que pode ser alterada, ou null com a resposta de erro
     * (404 ou 403) já montada. Vale para todos os endpoints de itens: na v4
     * só o desconto e o faturamento conferiam se a OS era editável.
     */
    private function osParaAlterar(): ?object
    {
        $id = (int) $this->input->post('idOs');
        $os = $id > 0 ? $this->os_model->getById($id) : null;

        if (! $os) {
            $this->responderJson(404, ['result' => false, 'message' => 'OS não encontrada. Recarregue a página.']);

            return null;
        }

        if (! $this->os_model->isEditable($id)) {
            $this->responderJson(403, ['result' => false, 'message' => 'Esta OS está faturada ou cancelada e não pode mais ser alterada.']);

            return null;
        }

        return $os;
    }

    public function validarCPF($cpf)
    {
        $cpf = preg_replace('/[^0-9]/', '', $cpf);
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1+$/', $cpf)) {
            return false;
        }
        $soma1 = 0;
        for ($i = 0; $i < 9; $i++) {
            $soma1 += $cpf[$i] * (10 - $i);
        }
        $resto1 = $soma1 % 11;
        $dv1 = ($resto1 < 2) ? 0 : 11 - $resto1;
        if ($dv1 != $cpf[9]) {
            return false;
        }
        $soma2 = 0;
        for ($i = 0; $i < 10; $i++) {
            $soma2 += $cpf[$i] * (11 - $i);
        }
        $resto2 = $soma2 % 11;
        $dv2 = ($resto2 < 2) ? 0 : 11 - $resto2;

        return $dv2 == $cpf[10];
    }

    public function validarCNPJ($cnpj)
    {
        $cnpj = preg_replace('/[^0-9]/', '', $cnpj);
        if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1+$/', $cnpj)) {
            return false;
        }
        $soma1 = 0;
        for ($i = 0, $pos = 5; $i < 12; $i++, $pos--) {
            $pos = ($pos < 2) ? 9 : $pos;
            $soma1 += $cnpj[$i] * $pos;
        }
        $dv1 = ($soma1 % 11 < 2) ? 0 : 11 - ($soma1 % 11);
        if ($dv1 != $cnpj[12]) {
            return false;
        }
        $soma2 = 0;
        for ($i = 0, $pos = 6; $i < 13; $i++, $pos--) {
            $pos = ($pos < 2) ? 9 : $pos;
            $soma2 += $cnpj[$i] * $pos;
        }
        $dv2 = ($soma2 % 11 < 2) ? 0 : 11 - ($soma2 % 11);

        return $dv2 == $cnpj[13];
    }

    public function formatarChave($chave)
    {
        if ($this->validarCPF($chave)) {
            return substr($chave, 0, 3) . '.' . substr($chave, 3, 3) . '.' . substr($chave, 6, 3) . '-' . substr($chave, 9);
        } elseif ($this->validarCNPJ($chave)) {
            return substr($chave, 0, 2) . '.' . substr($chave, 2, 3) . '.' . substr($chave, 5, 3) . '/' . substr($chave, 8, 4) . '-' . substr($chave, 12);
        } elseif (strlen($chave) === 11) {
            return '(' . substr($chave, 0, 2) . ') ' . substr($chave, 2, 5) . '-' . substr($chave, 7);
        }

        return $chave;
    }

    public function imprimir()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }

        $this->data['custom_error'] = '';
        $this->load->model('mapos_model');
        $this->load->model('assinaturas_model');
        $this->data['result'] = $this->os_model->getById($this->uri->segment(3));
        $this->data['produtos'] = $this->os_model->getProdutos($this->uri->segment(3), true);
        $this->data['servicos'] = $this->os_model->getServicos($this->uri->segment(3));
        $this->data['anexos'] = $this->os_model->getAnexos($this->uri->segment(3));
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        $this->load->model('os_observacoes_tecnico_model');
        $this->data['observacoes_tecnico'] = $this->os_observacoes_tecnico_model->listarPorOs($this->uri->segment(3));
        $this->data['assinaturas'] = $this->assinaturas_model->getByOs($this->uri->segment(3));
        $this->data['permissao_eOs'] = $this->valoresVisiveis();
        if ($this->data['configuration']['pix_key']) {
            $this->data['qrCode'] = $this->os_model->getQrCode(
                $this->uri->segment(3),
                $this->data['configuration']['pix_key'],
                $this->data['emitente']
            );
            $this->data['chaveFormatada'] = $this->formatarChave($this->data['configuration']['pix_key']);
        }
        
        $this->data['imprimirAnexo'] = isset($_ENV['IMPRIMIR_ANEXOS']) ? (filter_var($_ENV['IMPRIMIR_ANEXOS'] ?? false, FILTER_VALIDATE_BOOLEAN)) : false;

        $this->load->view('os/imprimirOs', $this->data);
    }

    public function imprimirTermica()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }

        $this->data['custom_error'] = '';
        $this->load->model('mapos_model');
        $this->data['result'] = $this->os_model->getById($this->uri->segment(3));
        $this->data['produtos'] = $this->os_model->getProdutos($this->uri->segment(3), true);
        $this->data['servicos'] = $this->os_model->getServicos($this->uri->segment(3));
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        $this->data['qrCode'] = $this->os_model->getQrCode(
            $this->uri->segment(3),
            $this->data['configuration']['pix_key'],
            $this->data['emitente']
        );
        $this->data['chaveFormatada'] = $this->formatarChave($this->data['configuration']['pix_key']);
        $this->data['permissao_eOs'] = $this->valoresVisiveis();

        $this->load->view('os/imprimirOsTermica', $this->data);
    }

    public function enviar_email()
    {
        // Envia e-mail e grava log: só por POST (com CSRF), nunca por um link.
        if ($this->input->method() !== 'post') {
            redirect(site_url('os'));
        }

        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para enviar O.S. por e-mail.');
            redirect(base_url());
        }

        $this->load->model('mapos_model');
        $this->load->model('usuarios_model');
        $this->data['result'] = $this->os_model->getById($this->uri->segment(3));
        if (! isset($this->data['result']->email)) {
            $this->session->set_flashdata('error', 'O cliente não tem e-mail cadastrado.');
            redirect(site_url('os'));
        }

        $this->data['produtos'] = $this->os_model->getProdutos($this->uri->segment(3));
        $this->data['servicos'] = $this->os_model->getServicos($this->uri->segment(3));
        $this->data['emitente'] = $this->mapos_model->getEmitente();

        if (! isset($this->data['emitente']->email)) {
            $this->session->set_flashdata('error', 'Efetue o cadastro dos dados de emitente');
            redirect(site_url('os'));
        }

        $idOs = $this->uri->segment(3);

        $emitente = $this->data['emitente'];
        $tecnico = $this->usuarios_model->getById($this->data['result']->usuarios_id);

        // Verificar configuração de notificação
        $ValidarEmail = false;
        if ($this->data['configuration']['os_notification'] != 'nenhum') {
            $remetentes = [];
            switch ($this->data['configuration']['os_notification']) {
                case 'todos':
                    array_push($remetentes, $this->data['result']->email);
                    array_push($remetentes, $tecnico->email);
                    array_push($remetentes, $emitente->email);
                    $ValidarEmail = true;
                    break;
                case 'cliente':
                    array_push($remetentes, $this->data['result']->email);
                    $ValidarEmail = true;
                    break;
                case 'tecnico':
                    array_push($remetentes, $tecnico->email);
                    break;
                case 'emitente':
                    array_push($remetentes, $emitente->email);
                    break;
                default:
                    array_push($remetentes, $this->data['result']->email);
                    $ValidarEmail = true;
                    break;
            }

            if ($ValidarEmail) {
                if (empty($this->data['result']->email) || ! filter_var($this->data['result']->email, FILTER_VALIDATE_EMAIL)) {
                    $this->session->set_flashdata('error', 'Por favor preencha o email do cliente');
                    redirect(site_url('os/visualizar/') . $this->uri->segment(3));
                }
            }

            $enviouEmail = $this->enviarOsPorEmail($idOs, $remetentes, 'Ordem de Serviço');

            if ($enviouEmail) {
                $this->session->set_flashdata('success', 'O email está sendo processado e será enviado em breve.');
                log_info('Enviou e-mail para o cliente: ' . $this->data['result']->nomeCliente . '. E-mail: ' . $this->data['result']->email);
                redirect(site_url('os'));
            } else {
                $this->session->set_flashdata('error', 'Ocorreu um erro ao enviar e-mail.');
                redirect(site_url('os'));
            }
        }

        $this->session->set_flashdata('success', 'O sistema está com uma configuração ativada para não notificar. Entre em contato com o administrador.');
        redirect(site_url('os'));
    }

    private function devolucaoEstoque($id)
    {
        // OS cobrada no projeto (ADR-015): devolve ao almoxarifado do projeto; ao
        // estoque geral só volta o que foi lançado antes do vínculo (sem consumo).
        $this->load->library('projeto_sync');
        $resProjeto = $this->projeto_sync->devolverMaterialDaOs((int) $id);
        if ($resProjeto['origem'] === 'obra') {
            if (! empty($resProjeto['sem_consumo']) && $this->data['configuration']['control_estoque']) {
                $this->load->model('produtos_model');
                foreach ($resProjeto['sem_consumo'] as $produtoId => $qtd) {
                    $this->produtos_model->updateEstoque($produtoId, $qtd, '+', ['tipo' => 'os', 'referencia' => $id, 'observacao' => 'OS cancelada ou excluída']);
                }
            }

            return;
        }

        if ($produtos = $this->os_model->getProdutos($id)) {
            $this->load->model('produtos_model');
            if ($this->data['configuration']['control_estoque']) {
                foreach ($produtos as $p) {
                    $this->produtos_model->updateEstoque($p->produtos_id, $p->quantidade, '+', ['tipo' => 'os', 'referencia' => $id, 'observacao' => 'OS cancelada ou excluída']);
                    log_info('ESTOQUE: Produto id ' . $p->produtos_id . ' voltou ao estoque. Quantidade: ' . $p->quantidade . '. Motivo: Cancelamento/Exclusão');
                }
            }
        }
    }

    private function debitarEstoque($id)
    {
        // OS cobrada no projeto (ADR-015): debita do almoxarifado do projeto.
        $this->load->library('projeto_sync');
        $resProjeto = $this->projeto_sync->debitarMaterialDaOs((int) $id);
        if ($resProjeto['origem'] === 'obra') {
            foreach ($resProjeto['avisos'] ?? [] as $aviso) {
                log_info('Os::editar - ' . $aviso);
            }

            return;
        }

        if ($produtos = $this->os_model->getProdutos($id)) {
            $this->load->model('produtos_model');
            if ($this->data['configuration']['control_estoque']) {
                foreach ($produtos as $p) {
                    $this->produtos_model->updateEstoque($p->produtos_id, $p->quantidade, '-', ['tipo' => 'os', 'referencia' => $id, 'observacao' => 'OS reaberta (saiu de Cancelado)']);
                    log_info('ESTOQUE: Produto id ' . $p->produtos_id . ' baixa do estoque. Quantidade: ' . $p->quantidade . '. Motivo: Mudou status que já estava Cancelado para outro');
                }
            }
        }
    }

    public function excluir()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'dOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir O.S.');
            redirect(base_url());
        }

        $id = (int) $this->input->post('id');
        // Volta para a listagem com os mesmos filtros (só os permitidos).
        $listagem = site_url('os/gerenciar') . listagemQuery($this->filtrosDaListagem());

        $os = $this->os_model->getByIdCobrancas($id);
        if ($os == null) {
            $os = $this->os_model->getById($id);
            if ($os == null) {
                $this->session->set_flashdata('error', 'Erro ao tentar excluir OS.');
                redirect($listagem);
            }
        }

        if (isset($os->idCobranca) != null) {
            if ($os->status == 'canceled') {
                $this->os_model->delete('cobrancas', 'os_id', $id);
            } else {
                $this->session->set_flashdata('error', 'Existe uma cobrança associada a esta OS, deve cancelar e/ou excluir a cobrança primeiro!');
                redirect($listagem);
            }
        }

        $osStockRefund = $this->os_model->getById($id);
        if ((int) $osStockRefund->faturado === 1
            && $this->os_model->faturaBaixada($id, isset($osStockRefund->lancamento) ? (int) $osStockRefund->lancamento : null)) {
            $this->session->set_flashdata('error', 'A fatura desta OS já tem pagamento baixado: estorne o recebimento antes de excluir a OS.');
            redirect($listagem);
        }

        //Verifica para poder fazer a devolução do produto para o estoque caso OS seja excluida.
        if (strtolower($osStockRefund->status) != 'cancelado') {
            // devolucaoEstoque() já respeita o vínculo com projeto (ADR-015).
            $this->devolucaoEstoque($id);
        }

        // Tira o vínculo com projeto e pontos (o histórico dos pontos fica).
        $this->load->library('projeto_sync');
        $this->projeto_sync->removerVinculoDaOs((int) $id);

        // Os arquivos dos anexos saem do disco junto com os registros (só os que
        // ficam dentro de assets/anexos; ver osArquivosDosAnexos()).
        foreach (osArquivosDosAnexos($this->os_model->getAnexos($id), FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'anexos') as $arquivo) {
            @unlink($arquivo);
        }

        $this->os_model->delete('servicos_os', 'os_id', $id);
        $this->os_model->delete('produtos_os', 'os_id', $id);
        $this->os_model->delete('anexos', 'os_id', $id);
        $this->os_model->delete('anotacoes_os', 'os_id', $id);
        if ($this->os_model->historicoDisponivel()) {
            $this->os_model->delete('os_historico', 'os_id', $id);
        }
        $this->os_model->delete('os', 'idOs', $id);
        if ((int) $osStockRefund->faturado === 1) {
            $this->os_model->excluirFatura($id, isset($osStockRefund->lancamento) ? (int) $osStockRefund->lancamento : null);
        }

        log_info('Removeu uma OS. ID: ' . $id);
        $this->session->set_flashdata('success', 'OS excluída com sucesso!');
        redirect($listagem);
    }

    public function autoCompleteProduto()
    {
        $this->responderAutocomplete($this->hasAnyPermission(['aOs', 'eOs']), 'autoCompleteProduto');
    }

    public function autoCompleteProdutoSaida()
    {
        $this->responderAutocomplete($this->hasAnyPermission(['aOs', 'eOs', 'aVenda', 'eVenda']), 'autoCompleteProdutoSaida');
    }

    public function autoCompleteCliente()
    {
        $this->responderAutocomplete($this->hasAnyPermission(['aOs', 'eOs', 'rOs', 'aVenda', 'eVenda', 'rVenda']), 'autoCompleteCliente');
    }

    public function autoCompleteUsuario()
    {
        $this->responderAutocomplete($this->hasAnyPermission(['aOs', 'eOs', 'rOs', 'aVenda', 'eVenda', 'rVenda']), 'autoCompleteUsuario');
    }

    public function autoCompleteTermoGarantia()
    {
        $this->responderAutocomplete($this->hasAnyPermission(['aOs', 'eOs']), 'autoCompleteTermoGarantia');
    }

    public function autoCompleteServico()
    {
        $this->responderAutocomplete($this->hasAnyPermission(['aOs', 'eOs']), 'autoCompleteServico');
    }

    /**
     * Resposta dos autocompletes: sempre um array JSON, vazio sem permissão,
     * sem termo ou sem resultado (na v4 a resposta vinha vazia, sem corpo).
     *
     * A permissão é conferida em cada método público (o PermissionsMapTest
     * confere a regra do mapa com a checagem de cada um).
     */
    private function responderAutocomplete(bool $permitido, string $metodo): void
    {
        $termo = $this->input->get('term');
        $itens = $permitido && is_string($termo) && trim($termo) !== ''
            ? $this->os_model->{$metodo}(mb_strtolower(trim($termo)))
            : [];

        $this->output
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($itens));
    }

    /*
     * Endpoints da tela da OS (#2842). Todos recebem o idOs no POST, conferem
     * se a OS existe e pode ser alterada (osParaAlterar()) e respondem JSON:
     *
     *     {result, message, erros?: {campo: mensagem}, html?: {parte: html}, totais?}
     *
     * 200 com os trechos da tela renderizados de novo; 403 sem permissão ou
     * com a OS faturada/cancelada; 404 OS ou item inexistente; 422 com os
     * erros por campo; 500 quando o banco não gravou.
     */

    public function adicionarProduto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->adicionarItem('produto');
    }

    public function excluirProduto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->excluirItem('produto');
    }

    public function adicionarServico()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->adicionarItem('servico');
    }

    public function excluirServico()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->excluirItem('servico');
    }

    /**
     * Produto ou serviço novo na OS. O id do cadastro vem do autocomplete e é
     * conferido no banco; com o controle de estoque ligado, o produto sai do
     * estoque. Mudar os itens tira o desconto (o total mudou), como na v4.
     */
    private function adicionarItem(string $tipo): void
    {
        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }

        $produto = $tipo === 'produto';
        $idCadastro = (int) $this->input->post($produto ? 'idProduto' : 'idServico');
        $cadastro = $idCadastro > 0
            ? ($produto ? $this->os_model->getProdutoCadastro($idCadastro) : $this->os_model->getServicoCadastro($idCadastro))
            : null;
        $controleEstoque = (bool) ($this->data['configuration']['control_estoque'] ?? false);

        [$dados, $erros] = osItemDoFormulario($this->input->post(), $tipo, $cadastro, $controleEstoque);
        if ($erros !== []) {
            $this->responderJson(422, ['result' => false, 'message' => 'Confira os campos destacados.', 'erros' => $erros]);

            return;
        }

        $idOs = (int) $os->idOs;
        if (isset($dados['desconto']) && ! $this->os_model->descontoPorItemDisponivel()) {
            $this->responderDescontoPorItemIndisponivel();

            return;
        }

        if (! $this->os_model->add($produto ? 'produtos_os' : 'servicos_os', $dados + ['os_id' => $idOs])) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível adicionar. Tente de novo.']);

            return;
        }

        $aviso = null;
        if ($produto) {
            // Projeto (ADR-015): OS vinculada que fatura no projeto baixa do almoxarifado do projeto.
            $this->load->library('projeto_sync');
            $resProjeto = $this->projeto_sync->aplicarProdutoDaOs($idOs, (int) $dados['produtos_id'], (float) $dados['quantidade'], 'adicionar');
            $aviso = $resProjeto['aviso'] ?? null;
            if ($aviso) {
                log_info('Os::adicionarProduto - ' . $aviso);
            }

            if ($resProjeto['origem'] !== 'obra' && $controleEstoque) {
                $this->load->model('produtos_model');
                $this->produtos_model->updateEstoque($dados['produtos_id'], $dados['quantidade'], '-', ['tipo' => 'os', 'referencia' => $idOs]);
            }
        }

        $tinhaDesconto = (float) $os->valor_desconto > 0;
        $this->os_model->zerarDesconto($idOs);
        log_info(($produto ? 'Adicionou produto' : 'Adicionou serviço') . ' a uma OS. ID (OS): ' . $idOs);

        $nome = $produto ? $cadastro->descricao : $cadastro->nome;
        $this->responderTrechos($idOs, $tipo, $nome . ' adicionado à OS.' . ($tinhaDesconto ? ' O desconto foi removido porque o total mudou.' : '') . ($aviso ? ' ' . $aviso : ''));
    }

    public function descontoProduto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->descontoDoItem('produto');
    }

    public function descontoServico()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->descontoDoItem('servico');
    }

    /**
     * Desconto individual de um produto ou serviço já na OS (#2880), em R$ ou
     * %. O item vem do banco e tem de ser da OS; o valor com desconto é
     * calculado aqui sobre o preço x quantidade gravados (0 tira o desconto).
     * Como o total muda, o desconto geral da OS é removido, como ao
     * adicionar ou excluir itens.
     */
    private function descontoDoItem(string $tipo): void
    {
        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }

        $produto = $tipo === 'produto';
        $idOs = (int) $os->idOs;
        $idItem = (int) $this->input->post('idItem');
        $item = $idItem > 0
            ? ($produto ? $this->os_model->getProdutoDaOs($idOs, $idItem) : $this->os_model->getServicoDaOs($idOs, $idItem))
            : null;

        if (! $item) {
            $this->responderJson(404, ['result' => false, 'message' => 'Item não encontrado nesta OS. Recarregue a página.']);

            return;
        }

        if (! $this->os_model->descontoPorItemDisponivel()) {
            $this->responderDescontoPorItemIndisponivel();

            return;
        }

        // Serviço sem preço na OS usa o do cadastro (Os_model::valorTotalOS()).
        if (! $produto && (float) $item->preco <= 0) {
            $cadastro = $this->os_model->getServicoCadastro((int) $item->servicos_id);
            $item->precoVenda = $cadastro->preco ?? 0;
        }

        [$desconto, $erros] = osDescontoDoItem(osValorBrutoDoItem($item), $this->input->post('tipoDescontoItem'), $this->input->post('descontoItem'));
        if ($erros === [] && trim((string) $this->input->post('descontoItem')) === '') {
            $erros['descontoItem'] = 'Informe o desconto, ou 0 para tirar.';
        }

        if ($erros !== []) {
            $this->responderJson(422, ['result' => false, 'message' => 'Confira os campos destacados.', 'erros' => $erros]);

            return;
        }

        $tabela = $produto ? 'produtos_os' : 'servicos_os';
        $chave = $produto ? 'idProdutos_os' : 'idServicos_os';
        if (! $this->os_model->edit($tabela, $desconto, $chave, $idItem)) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível aplicar o desconto. Tente de novo.']);

            return;
        }

        $tinhaDesconto = (float) $os->valor_desconto > 0;
        $this->os_model->zerarDesconto($idOs);
        log_info('Alterou o desconto de ' . ($produto ? 'um produto' : 'um serviço') . ' de uma OS. ID (OS): ' . $idOs);

        $this->responderTrechos($idOs, $tipo, ($desconto['desconto'] > 0 ? 'Desconto do item aplicado.' : 'Desconto do item removido.') . ($tinhaDesconto ? ' O desconto geral da OS foi removido porque o total mudou.' : ''));
    }

    /**
     * Tira um produto ou serviço da OS. O item, a quantidade e o produto vêm
     * do banco (na v4 a quantidade a devolver ao estoque vinha do navegador).
     */
    private function excluirItem(string $tipo): void
    {
        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }

        $produto = $tipo === 'produto';
        $idOs = (int) $os->idOs;
        $idItem = (int) $this->input->post('idItem');
        $item = $idItem > 0
            ? ($produto ? $this->os_model->getProdutoDaOs($idOs, $idItem) : $this->os_model->getServicoDaOs($idOs, $idItem))
            : null;

        if (! $item) {
            $this->responderJson(404, ['result' => false, 'message' => 'Item não encontrado nesta OS. Recarregue a página.']);

            return;
        }

        if (! $this->os_model->delete($produto ? 'produtos_os' : 'servicos_os', $produto ? 'idProdutos_os' : 'idServicos_os', $idItem)) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível excluir. Tente de novo.']);

            return;
        }

        if ($produto) {
            // Projeto (ADR-015): se baixava do almoxarifado do projeto, devolve ali; senão ao estoque geral.
            $this->load->library('projeto_sync');
            $resProjeto = $this->projeto_sync->aplicarProdutoDaOs($idOs, (int) $item->produtos_id, (float) $item->quantidade, 'remover');

            if ($resProjeto['origem'] !== 'obra' && ($this->data['configuration']['control_estoque'] ?? false)) {
                $this->load->model('produtos_model');
                $this->produtos_model->updateEstoque($item->produtos_id, $item->quantidade, '+', ['tipo' => 'os', 'referencia' => $idOs, 'observacao' => 'Produto removido da OS']);
            }
        }

        $tinhaDesconto = (float) $os->valor_desconto > 0;
        $this->os_model->zerarDesconto($idOs);
        log_info(($produto ? 'Removeu produto' : 'Removeu serviço') . ' de uma OS. ID (OS): ' . $idOs);

        $this->responderTrechos($idOs, $tipo, ($produto ? 'Produto removido da OS.' : 'Serviço removido da OS.') . ($tinhaDesconto ? ' O desconto foi removido porque o total mudou.' : ''));
    }

    /** 422 de uma instalação que ainda não rodou a migration do desconto por item (#2880). */
    private function responderDescontoPorItemIndisponivel(): void
    {
        $mensagem = 'O desconto por item precisa da atualização do banco de dados (Configurações > Atualizar banco).';
        $this->responderJson(422, ['result' => false, 'message' => $mensagem, 'erros' => ['_geral' => $mensagem]]);
    }

    /**
     * Resposta de sucesso com os trechos da tela que a mudança afeta.
     */
    private function responderTrechos(int $idOs, string $tipo, string $mensagem, int $status = 200, array $extras = []): void
    {
        $partes = match ($tipo) {
            'produto' => ['abas', 'produtos', 'totais', 'desconto', 'pix', 'faturaraviso', 'faturarbotao', 'cobrarbotao'],
            'servico' => ['abas', 'servicos', 'totais', 'desconto', 'pix', 'faturaraviso', 'faturarbotao', 'cobrarbotao'],
            'anexo' => ['abas', 'anexos'],
            'anotacao' => ['abas', 'anotacoes'],
            'desconto' => ['totais', 'desconto', 'pix', 'faturaraviso', 'faturarbotao', 'cobrarbotao'],
            'cobranca' => ['abas'],
            default => throw new InvalidArgumentException("Tipo de trecho desconhecido: {$tipo}"),
        };

        $this->responderJson($status, [
            'result' => $status < 400,
            'message' => $mensagem,
            'html' => $this->partesDaTela($idOs, $partes),
        ] + ($this->valoresVisiveis() ? ['totais' => $this->os_model->totais($this->os_model->getById($idOs))] : []) + $extras);
    }

    /*
     * Endpoints do fork na tela da OS: editar a quantidade e o preço de um item
     * já adicionado e zerar o valor dos produtos. Mesmo contrato dos demais
     * endpoints da tela ({result, message, erros?, html?, totais?}).
     */

    public function editarProduto()
    {
        if (! $this->permite('eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->editarItem('produto');
    }

    public function editarServico()
    {
        if (! $this->permite('eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $this->editarItem('servico');
    }

    /**
     * Altera quantidade e preço de um produto ou serviço da OS. O item vem do
     * banco (tem de ser da OS); o subtotal é calculado aqui, mantendo o desconto
     * do item quando ainda couber. Como o total muda, o desconto geral sai.
     * Produto de OS vinculada a projeto ajusta o material do projeto (ADR-015).
     */
    private function editarItem(string $tipo): void
    {
        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }

        $produto = $tipo === 'produto';
        $idOs = (int) $os->idOs;
        $idItem = (int) $this->input->post('idItem');
        $item = $idItem > 0
            ? ($produto ? $this->os_model->getProdutoDaOs($idOs, $idItem) : $this->os_model->getServicoDaOs($idOs, $idItem))
            : null;

        if (! $item) {
            $this->responderJson(404, ['result' => false, 'message' => 'Item não encontrado nesta OS. Recarregue a página.']);

            return;
        }

        $erros = [];
        $quantidade = osNumero($this->input->post('quantidade'));
        if ($quantidade === null || $quantidade <= 0) {
            $erros['quantidade'] = 'Informe uma quantidade maior que zero.';
        } elseif ($produto && floor($quantidade) != $quantidade) {
            $erros['quantidade'] = 'A quantidade de produto é um número inteiro.';
        }
        $preco = valorDecimal($this->input->post('preco'));
        if ($preco === null || (float) $preco < 0) {
            $erros['preco'] = 'Informe um preço válido, como 49,90.';
        }

        // Produto: código do fabricante, NCM e EAN deste item (só se o banco já tem as colunas).
        $fiscalDoItem = [];
        $postFiscal = array_intersect_key((array) $this->input->post(), array_flip(['cod_fabricante', 'ncm', 'ean']));
        // Só mexe nos três campos quando o formulário os enviou: editar só a quantidade não apaga o que já está no item.
        if ($produto && $postFiscal !== [] && $this->os_model->dadosFiscaisPorItemDisponiveis()) {
            $this->load->helper('produtos');
            [$fiscalDoItem, $errosFiscais] = produtoItemDadosFiscais($this->input->post());
            $erros += $errosFiscais;
        }
        if ($erros !== []) {
            $this->responderJson(422, ['result' => false, 'message' => 'Confira os campos destacados.', 'erros' => $erros]);

            return;
        }

        $quantidade = $produto ? (int) $quantidade : (float) $quantidade;
        $preco = round((float) $preco, 2);
        $bruto = round($preco * $quantidade, 2);

        $dados = ['quantidade' => $quantidade, 'preco' => $preco, 'subTotal' => $bruto];
        if ($this->os_model->descontoPorItemDisponivel() && (float) ($item->desconto ?? 0) > 0) {
            [$desconto, $errosDesconto] = osDescontoDoItem($bruto, $item->tipo_desconto ?? null, (string) $item->desconto);
            $dados = ['quantidade' => $quantidade, 'preco' => $preco, 'subTotal' => $errosDesconto === [] ? $desconto['subTotal'] : $bruto]
                + ($errosDesconto === [] ? ['desconto' => $desconto['desconto'], 'tipo_desconto' => $desconto['tipo_desconto']] : ['desconto' => 0, 'tipo_desconto' => null]);
        }

        $dados += $fiscalDoItem;

        $tabela = $produto ? 'produtos_os' : 'servicos_os';
        $chave = $produto ? 'idProdutos_os' : 'idServicos_os';
        if (! $this->os_model->edit($tabela, $dados, $chave, $idItem)) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível salvar o item. Tente de novo.']);

            return;
        }

        $aviso = null;
        if ($produto) {
            $this->load->library('projeto_sync');
            $resProjeto = $this->projeto_sync->aplicarProdutoDaOs($idOs, (int) $item->produtos_id, (float) $quantidade, 'ajustar');
            $aviso = $resProjeto['aviso'] ?? null;
            if ($aviso) {
                log_info('Os::editarProduto - ' . $aviso);
            }
        }

        $tinhaDesconto = (float) $os->valor_desconto > 0;
        $this->os_model->zerarDesconto($idOs);
        log_info(($produto ? 'Editou produto' : 'Editou serviço') . ' da OS. ID (OS): ' . $idOs . ', item ' . $idItem);

        $this->responderTrechos($idOs, $tipo, ($produto ? 'Produto atualizado.' : 'Serviço atualizado.') . ($tinhaDesconto ? ' O desconto geral da OS foi removido porque o total mudou.' : '') . ($aviso ? ' ' . $aviso : ''));
    }

    /** Zera preço e subtotal de todos os produtos da OS (o desconto geral sai junto). */
    public function zerarProdutos()
    {
        if (! $this->permite('eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }

        $idOs = (int) $os->idOs;
        $this->db->set('preco', 0.00)->set('subTotal', 0.00);
        if ($this->os_model->descontoPorItemDisponivel()) {
            $this->db->set('desconto', 0)->set('tipo_desconto', null);
        }
        if (! $this->db->where('os_id', $idOs)->update('produtos_os')) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível zerar os produtos. Tente de novo.']);

            return;
        }

        $this->os_model->zerarDesconto($idOs);
        log_info('Zerou o valor dos produtos de uma OS. ID (OS): ' . $idOs);
        $this->responderTrechos($idOs, 'produto', 'Valor dos produtos zerado.');
    }

    /**
     * Preços e totais da OS: quem edita OS e não usa o painel do técnico
     * (painelTecnicoOcultaValores(); o administrador sempre vê).
     */
    private function valoresVisiveis(): bool
    {
        $this->load->helper('usuarios');

        return $this->permite('eOs') && ! painelTecnicoOcultaValores(
            $this->permite('vTecnicoDashboard'),
            (int) $this->session->userdata('permissao'),
            (int) $this->session->userdata('id_admin')
        );
    }

    /**
     * Campos do fork gravados com a OS: tipo de serviço, nº do chamado e, quando
     * os módulos existem, contrato/prioridade/SLA e equipe (Os_contrato).
     *
     * @return array<string, mixed>
     */
    private function camposExtrasDaOs(?object $os): array
    {
        $extra = [];

        if ($this->db->field_exists('tipo_servico', 'os')) {
            $this->load->helper('tipo_servico');
            $extra['tipo_servico'] = tipo_servico_normalizar($this->input->post('tipo_servico'));
        }
        if ($this->db->field_exists('chamado_id', 'os')) {
            $this->load->helper('chamado_cobranca');
            $extra['chamado_id'] = chamado_normalizar($this->input->post('chamado_id'));
        }

        return $extra + $this->montarCamposContratoEquipe($os ?? new stdClass());
    }

    /**
     * Dados dos seletores extras do formulário (tipo de serviço, contrato, SLA e
     * equipe). Os módulos de contrato e equipe são opcionais: sem tabela, o
     * seletor some.
     *
     * @return array<string, mixed>
     */
    private function dadosExtrasDoFormulario(?object $os): array
    {
        $this->load->helper('tipo_servico');
        $post = $this->input->method() === 'post';
        $campos = ['tipo_servico', 'chamado_id', 'contrato_id', 'prioridade', 'equipe_id', 'custo_equipe'];
        $valores = [];
        foreach ($campos as $campo) {
            $valores[$campo] = $post
                ? (is_scalar($this->input->post($campo)) ? trim((string) $this->input->post($campo)) : '')
                : (string) ($os->{$campo} ?? '');
        }
        if (! $post && $valores['custo_equipe'] !== '') {
            $valores['custo_equipe'] = number_format((float) $valores['custo_equipe'], 2, ',', '.');
        }

        $contratos = [];
        $equipes = [];
        $prioridades = [];
        if ($this->db->table_exists('contratos')) {
            $this->load->model('contratos_model');
            $contratos = $this->contratos_model->getContratosSelect();
            $prioridades = array_keys(Contratos_model::prioridadesPadrao());
        }
        if ($this->db->table_exists('equipes')) {
            $this->load->model('obra_equipe_model');
            $equipes = $this->obra_equipe_model->getEquipesSelect();
        }

        return [
            'extras' => $valores,
            'tiposServico' => $this->db->field_exists('tipo_servico', 'os') ? tipos_servico() : [],
            'temChamado' => $this->db->field_exists('chamado_id', 'os'),
            'contratosSelect' => $contratos,
            'equipesSelect' => $equipes,
            'prioridadesSla' => $prioridades ?: ['Crítica', 'Alta', 'Normal', 'Baixa'],
            'temContrato' => $contratos !== [] || isset($os->contrato_id),
            'temEquipe' => $equipes !== [] || isset($os->equipe_id),
            'podeVerCusto' => $this->permite('vLancamento'),
        ];
    }

    /**
     * Dados que o fork exibia na tela da OS e que a v5 não carrega: linha do
     * tempo, vínculo com projeto, check-in, assinaturas, fotos, formulários de
     * atendimento, notas fiscais, aprovação/aceite e automação. O que é pesado
     * só carrega na aba que usa.
     *
     * @return array<string, mixed>
     */
    private function dadosDoFork(object $os, string $aba): array
    {
        $idOs = (int) $os->idOs;
        $dados = ['fork' => true];

        $this->load->model('checkin_model');
        $dados['checkins'] = $this->checkin_model->getAllByOs($idOs);
        $dados['checkinAtivo'] = $this->checkin_model->getCheckinAtivo($idOs);
        $dados['timeline'] = $this->os_model->getTimeline($idOs);

        // Projeto (ADR-015): carregarProjetoDaOs() escreve em $this->data.
        $this->carregarProjetoDaOs($idOs, $os);
        foreach (['vinculoProjeto', 'podeFaturarOs', 'podeVerProjeto', 'podeVincularProjeto', 'projetosVincular', 'podeCriarProjeto', 'osElegivelConversao', 'tiposProjeto'] as $chave) {
            $dados[$chave] = $this->data[$chave] ?? null;
        }

        // Notas fiscais (o módulo fiscal pode não estar migrado neste ambiente).
        $dados['notaFiscal'] = null;
        $dados['notaFiscalNfe'] = null;
        $dados['segundaNota'] = [];
        $dados['notasFiscais'] = [];
        $dados['boletosPorNota'] = [];
        $dados['proximaParcela'] = [];
        $dados['coraStage'] = false;
        $dados['configNfe'] = null;
        if ($this->db->table_exists('notas_fiscais')) {
            $this->load->model('nfe_model');
            $dados['notaFiscal'] = $this->nfe_model->getNotaAtiva('nfse', 'os_id', $idOs);
            $dados['notaFiscalNfe'] = $this->nfe_model->getNotaAtiva('nfe', 'os_id', $idOs);
            $this->load->helper('cobranca');
            foreach (['nfse' => $dados['notaFiscal'], 'nfe' => $dados['notaFiscalNfe']] as $tipoNota => $ativa) {
                $dados['segundaNota'][$tipoNota] = $ativa && $ativa->status === 'autorizada' && cobranca_nota_parte($ativa) === 1;
            }
            if ($aba === 'notas' || $aba === 'resumo') {
                $dados['notasFiscais'] = $this->nfe_model->getNotasByOrigem('os_id', $idOs);
                $dados['boletosPorNota'] = $this->carregarBoletosPorNota($dados['notasFiscais']);
                $dados['coraStage'] = $this->coraStageAtivo();
                $this->load->model('cobranca_nota_model');
                foreach ($dados['notasFiscais'] as $nota) {
                    if ($nota->status !== 'autorizada') {
                        continue;
                    }
                    $ativos = array_filter($dados['boletosPorNota'][$nota->idNota] ?? [], static fn ($b) => ! in_array($b->status, ['CANCELLED', 'cancelada'], true));
                    $proxima = $this->cobranca_nota_model->proximaParcela($nota, count($ativos));
                    if ($proxima) {
                        $dados['proximaParcela'][$nota->idNota] = $proxima;
                    }
                }
                $dados['configNfe'] = $this->nfe_model->getConfig();
            }
        }

        // Aprovação, aceite, acompanhamento e automação.
        $dados['aprovacaoSuportada'] = $this->db->field_exists('aprovacao_token', 'os');
        $dados['aceiteSuportado'] = $this->db->field_exists('aceite_token', 'os');
        $dados['acompanhamentoSuportado'] = $this->db->field_exists('acompanhar_token', 'os');

        // Código de verificação do link de aprovação. getById() traz os.* e
        // clientes.*, e as duas tabelas têm aprovacao_exige_token: os valores
        // são lidos com alias para o do cliente não sobrescrever o da OS.
        $dados['aprovacaoVerificacao'] = ['suportada' => false, 'os' => 0, 'cliente' => 0, 'numeros' => '', 'tem_numeros' => false];
        if ($dados['aprovacaoSuportada'] && $this->db->field_exists('aprovacao_exige_token', 'os')) {
            $temNumeros = $this->db->field_exists('aprovacao_token_numeros', 'os');
            $this->db->select('os.aprovacao_exige_token AS os_flag, clientes.aprovacao_exige_token AS cli_flag' . ($temNumeros ? ', os.aprovacao_token_numeros AS os_numeros' : ''), false);
            $linha = $this->db->from('os')->join('clientes', 'clientes.idClientes = os.clientes_id')->where('os.idOs', $idOs)->get()->row();
            $dados['aprovacaoVerificacao'] = [
                'suportada' => true,
                'os' => (int) ($linha->os_flag ?? 0),
                'cliente' => (int) ($linha->cli_flag ?? 0),
                'numeros' => (string) ($linha->os_numeros ?? ''),
                'tem_numeros' => $temNumeros,
            ];
        }

        $automacaoSuportada = $this->db->field_exists('automacao_override', 'os');
        $dados['automacao'] = null;
        if ($automacaoSuportada && ($this->permite('cAutomacao') || $this->permite('cSistema'))) {
            $override = $os->automacao_override ?? null;
            $dados['automacao'] = [
                'ativa' => ($override !== null && $override !== '') ? ((int) $override === 1) : ! empty($os->automacao_aprovacao),
                'global' => (($this->data['configuration']['automacao_aprovacao_ativa'] ?? '0') === '1'),
                'propria' => $override !== null && $override !== '',
            ];
        }

        // WhatsApp pela Evolution API (quando ativa) no lugar do link wa.me.
        $dados['whatsappApiAtivo'] = false;
        if (file_exists(APPPATH . 'libraries/Evolution_api.php')) {
            $this->load->library('evolution_api');
            $dados['whatsappApiAtivo'] = isset($this->evolution_api) && method_exists($this->evolution_api, 'estaAtivo') && $this->evolution_api->estaAtivo();
        }

        if ($aba === 'atendimento') {
            $this->load->model(['assinaturas_model', 'fotosatendimento_model', 'os_observacoes_tecnico_model', 'rh_ponto_model', 'formularios_atendimento_model']);
            $dados['assinaturas'] = $this->assinaturas_model->getByOs($idOs);
            $dados['fotosAtendimento'] = $this->fotosatendimento_model->getByOs($idOs);
            $dados['observacoes_tecnico'] = $this->os_observacoes_tecnico_model->listarPorOs($idOs);
            $dados['batidasPonto'] = $this->rh_ponto_model->getByOs($idOs);
            $respostasPorEtapa = [];
            foreach ($this->formularios_atendimento_model->getRespostasByOs($idOs) as $resposta) {
                $respostasPorEtapa[$resposta->etapa ?: 'outros'][] = $resposta;
            }
            $dados['respostasFormularios'] = $respostasPorEtapa;
        }

        return $dados;
    }

    public function anexar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }

        // O id compõe o caminho do diretório: vem da OS conferida no banco, e
        // não do POST.
        $idOs = (int) $os->idOs;

        $arquivos = $_FILES['userfile'] ?? null;
        if (! is_array($arquivos) || ! is_array($arquivos['name'] ?? null) || array_filter($arquivos['name'], static fn ($nome) => (string) $nome !== '') === []) {
            $this->responderJson(422, ['result' => false, 'message' => 'Escolha ao menos um arquivo.', 'erros' => ['userfile[]' => 'Escolha ao menos um arquivo.']]);

            return;
        }

        $this->load->library('upload');
        $this->load->library('image_lib');

        // Pasta relativa a STORAGE_PATH, fora de assets/: o arquivo só sai por os/anexo.
        $relativo = 'anexos/' . date('m-Y') . '/OS-' . $idOs;
        $directory = armazenamentoPasta($relativo . '/thumbs') !== null ? armazenamentoPasta($relativo) : null;

        if ($directory === null) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível criar a pasta dos anexos no servidor.']);

            return;
        }

        $this->upload->initialize(armazenamentoConfigUpload($directory, armazenamentoExtensoesAnexo()));

        foreach ($arquivos as $key => $val) {
            $i = 1;
            foreach ($val as $v) {
                $_FILES['file_' . $i][$key] = $v;
                $i++;
            }
        }
        unset($_FILES['userfile']);

        $falhas = [];
        $enviados = 0;

        foreach ($_FILES as $campo => $arquivo) {
            if (! str_starts_with((string) $campo, 'file_')) {
                continue;
            }

            if (! armazenamentoReceber($this->upload, $campo)) {
                $falhas[] = ($arquivo['name'] ?? 'Arquivo') . ': ' . trim(strip_tags($this->upload->display_errors('', '')));

                continue;
            }

            $upload = $this->upload->data();

            // O conteúdo precisa bater com a extensão (o nome já é aleatório: encrypt_name).
            if (($erroConteudo = armazenamentoValidarEnvio($upload)) !== null) {
                $falhas[] = ($arquivo['name'] ?? 'Arquivo') . ': ' . $erroConteudo;

                continue;
            }

            $nome = $upload['file_name'];
            $caminho = $upload['full_path'];

            $thumb = '';
            if ($upload['is_image'] == 1) {
                $this->image_lib->clear();
                $this->image_lib->initialize([
                    'source_image' => $caminho,
                    'new_image' => $upload['file_path'] . 'thumbs' . DIRECTORY_SEPARATOR . 'thumb_' . $nome,
                    'width' => 200,
                    'height' => 125,
                ]);

                if ($this->image_lib->resize()) {
                    $thumb = 'thumb_' . $nome;
                }
            }

            if ($this->os_model->anexar($idOs, $nome, '', $thumb, $relativo)) {
                $enviados++;
            } else {
                @unlink($caminho);
                $falhas[] = ($arquivo['name'] ?? 'Arquivo') . ': não foi possível gravar no banco.';
            }
        }

        if ($enviados > 0) {
            log_info('Adicionou anexo(s) a uma OS. ID (OS): ' . $idOs);
        }

        if ($falhas !== []) {
            // Os que deram certo já aparecem na lista; a mensagem diz quais falharam.
            $this->responderTrechos($idOs, 'anexo', 'Não foi possível anexar: ' . implode(' ', $falhas), 422, [
                'erros' => ['userfile[]' => implode(' ', $falhas)],
            ]);

            return;
        }

        $this->responderTrechos($idOs, 'anexo', $enviados === 1 ? 'Arquivo anexado.' : $enviados . ' arquivos anexados.');
    }

    /**
     * Exclui um anexo da OS (id no POST, ou no fim da URL como na v4). O anexo
     * precisa pertencer à OS, e só arquivos dentro de assets/anexos saem do
     * disco (osArquivosDosAnexos()).
     */
    public function excluirAnexo($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }

        $idOs = (int) $os->idOs;
        $idAnexo = (int) ($this->input->post('idItem') ?: $id);
        $anexo = $idAnexo > 0 ? $this->os_model->getAnexoDaOs($idOs, $idAnexo) : null;

        if (! $anexo) {
            $this->responderJson(404, ['result' => false, 'message' => 'Anexo não encontrado nesta OS. Recarregue a página.']);

            return;
        }

        foreach (osArquivosDosAnexos([$anexo], FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'anexos') as $arquivo) {
            @unlink($arquivo);
        }

        if (! $this->os_model->delete('anexos', 'idAnexos', $idAnexo)) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível excluir o anexo. Tente de novo.']);

            return;
        }

        log_info('Removeu anexo de uma OS. ID (OS): ' . $idOs);
        $this->responderTrechos($idOs, 'anexo', 'Anexo excluído.');
    }

    /**
     * Exibe o anexo (imagens e PDF na página, o resto como download) ou a
     * miniatura (/os/anexo/<id>/thumb). Exige vOs; o arquivo vem de
     * STORAGE_PATH, nunca de uma URL pública.
     */
    public function anexo($id = null, $parte = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }

        $this->enviarAnexo($id, $parte === 'thumb', false);
    }

    public function downloadanexo($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }

        $this->enviarAnexo($id, false, true);
    }

    private function enviarAnexo($id, bool $miniatura, bool $baixar): void
    {
        $anexo = $id != null && is_numeric($id) ? $this->db->where('idAnexos', (int) $id)->get('anexos', 1)->row() : null;
        $arquivo = $anexo ? armazenamentoArquivoDoAnexo($anexo, $miniatura) : null;

        if ($arquivo === null) {
            if ($miniatura) {
                show_404();
            }
            $this->session->set_flashdata('error', 'Anexo não encontrado.');
            redirect(site_url('os'));
        }

        armazenamentoEnviar($arquivo, 'anexo-' . (int) $anexo->idAnexos . '.' . strtolower(pathinfo($arquivo, PATHINFO_EXTENSION)), $baixar);
    }

    /**
     * Desconto da OS em R$ ou %, calculado no servidor sobre o total dos
     * itens (osCalcularDesconto()). 0 remove o desconto.
     */
    public function adicionarDesconto()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }

        $idOs = (int) $os->idOs;
        $totais = $this->os_model->totais($os);
        [$dados, $erros] = osCalcularDesconto($totais['bruto'], $this->input->post('tipoDesconto'), $this->input->post('desconto'));

        if ($erros !== []) {
            $this->responderJson(422, ['result' => false, 'message' => reset($erros), 'erros' => $erros]);

            return;
        }

        if (! $this->os_model->edit('os', $dados, 'idOs', $idOs)) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível gravar o desconto. Tente de novo.']);

            return;
        }

        log_info(($dados['valor_desconto'] > 0 ? 'Adicionou um desconto' : 'Removeu o desconto') . ' na OS. ID: ' . $idOs);
        $this->responderTrechos($idOs, 'desconto', $dados['valor_desconto'] > 0 ? 'Desconto aplicado. Total da OS: ' . dinheiro($dados['valor_desconto']) . '.' : 'Desconto removido.');
    }

    /**
     * Fatura a OS: grava a receita em lancamentos (com o vínculo em
     * os.lancamento, que a v4 nunca preenchia), marca a OS como faturada e
     * registra a mudança de status. Valor e desconto vêm dos totais
     * calculados no servidor.
     */
    public function faturar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs') || ! $this->valoresVisiveis()) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }

        $idOs = (int) $os->idOs;

        // OS cobrada pela medição do projeto não fatura sozinha (ADR-015, decisão 6).
        $this->load->model('obras_model');
        $this->load->library('projeto_sync');
        $vinculo = $this->obras_model->getVinculoDaOs($idOs);
        if (! Projeto_sync::podeFaturarOsSozinha($vinculo)) {
            $msg = 'Esta OS é cobrada pela medição do projeto ' . $vinculo->obra_nome . '. Fature pela medição.';
            $this->responderJson(422, ['result' => false, 'message' => $msg, 'erros' => ['_geral' => $msg]]);

            return;
        }

        if ((int) $os->faturado === 1 || $os->status === 'Cancelado') {
            $this->responderJson(422, ['result' => false, 'message' => 'Esta OS já foi faturada ou está cancelada.', 'erros' => ['_geral' => 'Esta OS já foi faturada ou está cancelada.']]);

            return;
        }

        $totais = $this->os_model->totais($os);
        // Parte já lançada (cobrança a prazo de uma nota): fatura só o saldo.
        $lancado = $this->os_model->lancado($os);
        if ($lancado > 0) {
            $saldo = max(0.0, round($totais['total'] - $lancado, 2));
            $totais = ['bruto' => $saldo, 'desconto' => 0.0, 'total' => $saldo] + $totais;
        }
        [$lancamento, $erros] = osFaturaDoFormulario($this->input->post(), $os, $totais, $this->usuarioLogado());

        if ($erros !== []) {
            $this->responderJson(422, ['result' => false, 'message' => $erros['_geral'] ?? 'Confira os campos destacados.', 'erros' => $erros]);

            return;
        }

        $this->db->trans_start();

        $idLancamento = $this->os_model->add('lancamentos', $lancamento, true);
        if (! is_numeric($idLancamento)) {
            $this->db->trans_rollback();

            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível criar o lançamento. Tente de novo.']);

            return;
        }

        $this->os_model->edit('os', [
            'faturado' => 1,
            'valorTotal' => $totais['bruto'],
            'desconto' => $totais['desconto'],
            'valor_desconto' => $totais['total'],
            'status' => 'Faturado',
            'lancamento' => (int) $idLancamento,
        ], 'idOs', $idOs);
        $this->os_model->registrarStatus($idOs, (string) $os->status, 'Faturado', $this->usuarioLogado());

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível faturar a OS. Tente de novo.']);

            return;
        }

        $this->os_model->notificarMudancaStatus($idOs, (string) $os->status, 'Faturado');
        log_info('Faturou uma OS. ID: ' . $idOs);
        $this->session->set_flashdata('success', 'OS #' . $idOs . ' faturada. Lançamento de ' . dinheiro($totais['total']) . ' criado no financeiro.');

        $this->responderJson(200, [
            'result' => true,
            'message' => 'OS faturada.',
            'redirecionar' => site_url('os/visualizar/' . $idOs),
        ]);
    }

    /** Delegação: lógica em libraries/Os_email.php (gatilhos e modelos de e-mail). */
    private function enviarOsPorEmail($idOs, $remetentes, $assunto, $evento = null)
    {
        $this->load->library('os_email');

        return $this->os_email->enviar($idOs, $remetentes, $assunto, $evento);
    }

    /**
     * Anotação interna da OS. O autor vai no próprio texto, entre colchetes,
     * como na v4 (a tabela anotacoes_os não tem coluna de usuário).
     */
    public function adicionarAnotacao()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }

        $idOs = (int) $os->idOs;
        $texto = trim((string) (is_scalar($this->input->post('anotacao')) ? $this->input->post('anotacao') : ''));
        $prefixo = '[' . $this->session->userdata('nome_admin') . '] ';
        // anotacoes_os.anotacao é VARCHAR(255), com o nome do autor.
        $limite = 255 - mb_strlen($prefixo);

        if ($texto === '') {
            $this->responderJson(422, ['result' => false, 'message' => 'Escreva a anotação.', 'erros' => ['anotacao' => 'Escreva a anotação.']]);

            return;
        }
        if (mb_strlen($texto) > $limite) {
            $this->responderJson(422, ['result' => false, 'message' => 'A anotação tem até ' . $limite . ' caracteres.', 'erros' => ['anotacao' => 'A anotação tem até ' . $limite . ' caracteres.']]);

            return;
        }

        if (! $this->os_model->add('anotacoes_os', ['anotacao' => $prefixo . $texto, 'data_hora' => date('Y-m-d H:i:s'), 'os_id' => $idOs])) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível gravar a anotação. Tente de novo.']);

            return;
        }

        log_info('Adicionou anotação a uma OS. ID (OS): ' . $idOs);
        $this->responderTrechos($idOs, 'anotacao', 'Anotação adicionada.');
    }

    public function excluirAnotacao()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->responderJson(403, ['result' => false, 'message' => 'Você não tem permissão para editar O.S.']);

            return;
        }

        $os = $this->osParaAlterar();
        if (! $os) {
            return;
        }

        $idOs = (int) $os->idOs;
        $idAnotacao = (int) $this->input->post('idItem');
        if ($idAnotacao <= 0 || ! $this->os_model->getAnotacaoDaOs($idOs, $idAnotacao)) {
            $this->responderJson(404, ['result' => false, 'message' => 'Anotação não encontrada nesta OS. Recarregue a página.']);

            return;
        }

        if (! $this->os_model->delete('anotacoes_os', 'idAnotacoes', $idAnotacao)) {
            $this->responderJson(500, ['result' => false, 'message' => 'Não foi possível excluir a anotação. Tente de novo.']);

            return;
        }

        log_info('Removeu anotação de uma OS. ID (OS): ' . $idOs);
        $this->responderTrechos($idOs, 'anotacao', 'Anotação excluída.');
    }

    /** Vinculo da OS com projeto (ADR-015) e dados para o modal de vincular. */
    private function carregarProjetoDaOs($osId, $os)
    {
        $this->load->model('obras_model');
        $perm = $this->session->userdata('permissao');
        $this->data['vinculoProjeto'] = $this->obras_model->getVinculoDaOs($osId);
        $this->load->library('projeto_sync');
        $this->data['podeFaturarOs'] = Projeto_sync::podeFaturarOsSozinha($this->data['vinculoProjeto']);
        $this->data['podeVerProjeto'] = $this->permission->checkPermission($perm, 'vObras');
        $this->data['podeVincularProjeto'] = $this->permission->checkPermission($perm, 'eObras')
            && $this->permission->checkPermission($perm, 'eOs');
        $this->data['projetosVincular'] = [];
        if ($this->data['podeVincularProjeto'] && ! $this->data['vinculoProjeto'] && $os) {
            $this->data['projetosVincular'] = $this->obras_model->getProjetosParaVincular($os->clientes_id);
        }

        // converter OS em projeto (ADR-015 fase 3)
        $this->data['podeCriarProjeto'] = $this->permission->checkPermission($perm, 'cObras');
        $this->data['osElegivelConversao'] = false;
        $this->data['tiposProjeto'] = [];
        if ($this->data['podeCriarProjeto'] && ! $this->data['vinculoProjeto'] && $os) {
            $this->load->model('obra_planejamento_model');
            $this->data['osElegivelConversao'] = in_array($os->status, Obra_planejamento_model::statusConversao(), true)
                && $this->db->table_exists('obra_etapa_itens');
            $this->data['tiposProjeto'] = ['Rede estruturada', 'CFTV IP', 'Rede estruturada + CFTV IP', 'Cabeamento óptico / fibra',
                'Controle de acesso', 'Alarme', 'Interfonia / vídeo porteiro', 'Controle de acesso + CFTV IP',
                'Infraestrutura (eletrocalha/eletroduto)', 'Manutenção'];
        }
    }

    /** Mapa os_id => vinculo (projeto/etapa) para as OS da listagem. */
    private function vinculosDasOs($results)
    {
        $mapa = [];
        if (! $results || ! $this->db->table_exists('obra_os')) {
            return $mapa;
        }
        $ids = array_map(function ($r) {
            return (int) $r->idOs;
        }, $results);
        $rows = $this->db->select('obra_os.os_id, obras.idObra, obras.nome as obra_nome, etapa.nome as etapa_nome')
            ->from('obra_os')
            ->join('obras', 'obras.idObra = obra_os.obra_id')
            ->join('obra_etapas etapa', 'etapa.idEtapa = obra_os.etapa_id', 'left')
            ->where_in('obra_os.os_id', $ids)
            ->get()->result();
        foreach ($rows as $row) {
            $mapa[(int) $row->os_id] = $row;
        }
        return $mapa;
    }

    /** Campos de contrato/SLA/equipe da OS. Delegacao: logica em libraries/Os_contrato.php */
    private function montarCamposContratoEquipe($osAtual)
    {
        $this->load->library('os_contrato');

        return $this->os_contrato->camposContratoEquipe($osAtual);
    }

    /** Abre o link publico de acompanhamento da OS (ADR-007); gera o token na primeira vez. */
    public function acompanhamento($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar O.S.');
            redirect(base_url());
        }
        $this->load->model('acompanhamento_model');
        $token = $this->acompanhamento_model->tokenDaOs($id);
        if (! $token) {
            show_404();
        }
        redirect('acompanhar/' . $token);
    }



    /**
     * Mapa de boletos (cobranças) indexado por nota_id, para exibir o boleto
     * Cora vinculado a cada nota fiscal na aba de Notas Fiscais da OS.
     */
    private function carregarBoletosPorNota($notas)
    {
        if (empty($notas) || ! $this->db->field_exists('nota_id', 'cobrancas')) {
            return [];
        }
        $ids = array_map(fn ($n) => $n->idNota, $notas);
        $this->load->model('cobrancas_model');

        // Lista (todas as parcelas) por nota — a aba de notas exibe cada boleto.
        return $this->cobrancas_model->getListByNotaIds($ids);
    }

    /**
     * Cora configurada, ativa e em ambiente de Stage (homologação) — habilita
     * o botão de simular pagamento na aba de notas.
     */
    private function coraStageAtivo()
    {
        if (! $this->db->table_exists('configuracoes_cora')) {
            return false;
        }
        $this->load->model('Cora_model');
        $cfg = $this->Cora_model->getConfig();

        return $cfg && $cfg->ativo && ! $cfg->producao;
    }


    /**
     * Notificacoes de OS editada: e-mail (conforme configuracao) e WhatsApp
     * (gatilhos os_editada / os_finalizada). Usado pela edicao da OS e pela
     * troca rapida de status (listagem e Central de Atendimento).
     */
    private function notificarEdicaoOs($idOs)
    {
        $this->load->model('mapos_model');
        $this->load->model('usuarios_model');

        $idOs = (int) $idOs;

        $os = $this->os_model->getById($idOs);
        $emitente = $this->mapos_model->getEmitente();
        $tecnico = $this->usuarios_model->getById($os->usuarios_id);

        // Verificar configuração de notificação
        if ($this->data['configuration']['os_notification'] != 'nenhum' && $this->data['configuration']['email_automatico'] == 1) {
            $remetentes = [];
            switch ($this->data['configuration']['os_notification']) {
                case 'todos':
                    array_push($remetentes, $os->email);
                    array_push($remetentes, $tecnico->email);
                    array_push($remetentes, $emitente->email);
                    break;
                case 'cliente':
                    array_push($remetentes, $os->email);
                    break;
                case 'tecnico':
                    array_push($remetentes, $tecnico->email);
                    break;
                case 'emitente':
                    array_push($remetentes, $emitente->email);
                    break;
                default:
                    array_push($remetentes, $os->email);
                    break;
            }
            $this->enviarOsPorEmail($idOs, $remetentes, 'Ordem de Serviço - Editada', 'os_editada');
        }

        // Notificação automática por WhatsApp (Evolution API). Falha aqui
        // NUNCA deve impedir a edição da OS — só registra no log e segue.
        // Ao finalizar, dispara também o evento os_finalizada.
        $eventosWpp = ['os_editada'];
        if (strtolower($os->status) === 'finalizado') {
            $eventosWpp[] = 'os_finalizada';
        }
        $this->notificarWhatsAppAutomatico($os, $emitente, $eventosWpp);
    }

    /**
     * Liga/desliga a automação de aprovação (NFS-e + boleto) apenas para esta OS.
     * POST: idOs, valor (0 = desativar nesta OS, 1 = ativar nesta OS). Retorna JSON.
     */
    public function toggleAutomacao()
    {
        $perm = $this->session->userdata('permissao');
        if (! $this->permission->checkPermission($perm, 'cAutomacao')
            && ! $this->permission->checkPermission($perm, 'cSistema')) {
            return $this->output->set_content_type('application/json')->set_status_header(403)
                ->set_output(json_encode(['success' => false, 'message' => 'Sem permissão para alterar a automação.']));
        }

        $idOs = $this->input->post('idOs');
        $valor = (string) $this->input->post('valor');
        if (! $idOs || ! is_numeric($idOs) || ! in_array($valor, ['0', '1'], true)) {
            return $this->output->set_content_type('application/json')->set_status_header(400)
                ->set_output(json_encode(['success' => false, 'message' => 'Parâmetros inválidos.']));
        }

        $this->os_model->edit('os', ['automacao_override' => (int) $valor], 'idOs', $idOs);
        log_info('Alterou a automação da OS #' . $idOs . ' para ' . ($valor === '1' ? 'ativa' : 'desativada'));

        return $this->output->set_content_type('application/json')
            ->set_output(json_encode(['success' => true, 'valor' => (int) $valor]));
    }

    /**
     * Statuses que podem ser aplicados pela Central de Atendimento (mudança
     * inline). Exclui os terminais (Finalizado/Faturado/Cancelado) e o
     * "Não Realizado" porque têm efeitos colaterais (estoque, faturamento,
     * ocorrência de não realizado) que devem passar pela OS ou pelo fluxo próprio.
     */
    private function statusChamadoPermitidos()
    {
        return ['Aberto', 'Em Andamento', 'Orçamento', 'Negociação', 'Aprovado', 'Aguardando Peças'];
    }

    /**
     * CENTRAL DE ATENDIMENTO: gestão dos chamados (OS) + atribuição de técnicos.
     * Layout híbrido: faixa de indicadores (KPIs) + abas por situação do
     * atendimento (Todos / Sem Técnico / Em Atendimento / Não Realizadas).
     * Acesso pela permissão eOs (Editar OS).
     */
    public function atribuir()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para acessar a Central de Atendimento.');
            redirect(base_url());
        }

        $this->load->model('tecnico_model');
        $this->load->model('naorealizada_model');
        $this->load->helper('text');
        $this->load->model('os_model');

        // Aba ativa (situação do atendimento). Mantém compatibilidade com o
        // parâmetro antigo ?filtro= usado por links/bookmarks.
        $aba = $this->input->get('aba') ?: $this->input->get('filtro') ?: 'todos';
        if ($aba === 'com_tecnico') {
            $aba = 'em_atendimento';
        }

        // Filtros de busca e período (aplicados às abas baseadas em OS).
        $busca    = trim((string) $this->input->get('busca'));
        $data_de  = trim((string) $this->input->get('data_de'));
        $data_ate = trim((string) $this->input->get('data_ate'));
        $tecnico  = (int) $this->input->get('tecnico');
        $filtros  = ['busca' => $busca, 'data_de' => $data_de, 'data_ate' => $data_ate, 'tecnico' => $tecnico];

        $config = ['per_page' => 20];

        // Offset baseado na query string
        $page = $this->input->get('page') ? (int)$this->input->get('page') : 0;

        if ($aba == 'nao_realizadas') {
            // Tratada à parte (lista de ocorrências), sem paginação nesta versão.
            $ordens = [];
            $config['total_rows'] = 0;
        } else {
            // Abas baseadas em OS (todos, sem_tecnico, em_atendimento, finalizados)
            // com filtros de busca e período aplicados de forma unificada.
            if (! in_array($aba, ['todos', 'sem_tecnico', 'em_atendimento', 'finalizados', 'atrasados', 'hoje'], true)) {
                $aba = 'todos';
            }
            $ordens = $this->os_model->getOsCentral($aba, $filtros, $config['per_page'], $page);
            $config['total_rows'] = $this->os_model->countOsCentral($aba, $filtros);
        }

        $this->data['ordens'] = $ordens ?: [];
        $this->data['aba'] = $aba;
        $this->data['busca'] = $busca;
        $this->data['data_de'] = $data_de;
        $this->data['data_ate'] = $data_ate;
        $this->data['tecnicoFiltro'] = $tecnico;

        // Ocorrências de "Não Realizado" pendentes (visão de gestão, todos os técnicos)
        $this->data['naoRealizadas'] = $this->naorealizada_model->getPendentes(null, 100);

        // Atrasados / agendados hoje / carga por tecnico (contagens simples)
        $concluidos = ['Finalizado', 'Cancelado', 'Faturado'];
        $agora = date('Y-m-d H:i:s');
        $this->db->where('data_agendamento IS NOT NULL')->where('data_agendamento <', $agora)->where_not_in('status', $concluidos);
        $qtdAtrasados = (int) $this->db->count_all_results('os');
        $this->db->where('data_agendamento >=', date('Y-m-d') . ' 00:00:00')->where('data_agendamento <=', date('Y-m-d') . ' 23:59:59')->where_not_in('status', $concluidos);
        $qtdHoje = (int) $this->db->count_all_results('os');

        $cargaTecnicos = [];
        $this->db->select('tecnico_responsavel, COUNT(*) AS abertas, SUM(CASE WHEN data_agendamento >= ' . $this->db->escape(date('Y-m-d') . ' 00:00:00') . ' AND data_agendamento <= ' . $this->db->escape(date('Y-m-d') . ' 23:59:59') . ' THEN 1 ELSE 0 END) AS hoje', false);
        $this->db->where('tecnico_responsavel IS NOT NULL')->where_not_in('status', $concluidos)->group_by('tecnico_responsavel');
        $qCarga = $this->db->get('os');
        if ($qCarga) {
            foreach ($qCarga->result() as $linha) {
                $cargaTecnicos[(int) $linha->tecnico_responsavel] = ['abertas' => (int) $linha->abertas, 'hoje' => (int) $linha->hoje];
            }
        }
        $this->data['cargaTecnicos'] = $cargaTecnicos;

        // Indicadores (KPIs) do topo
        $this->data['kpis'] = [
            'atrasados'      => $qtdAtrasados,
            'hoje'           => $qtdHoje,
            'total'          => $this->tecnico_model->countOsParaAtribuicao(),
            'sem_tecnico'    => $this->tecnico_model->countOsSemTecnico(),
            'em_atendimento' => $this->tecnico_model->countOsComTecnico(),
            'aguardando'     => $this->os_model->contarPorStatus(['Aguardando Peças', 'Aprovado', 'Orçamento', 'Negociação']),
            'nao_realizadas' => $this->naorealizada_model->contarPendentes(),
            'finalizados'    => $this->os_model->contarPorStatus(['Finalizado', 'Faturado']),
        ];

        // Paginação v5 (?page=<offset>), mantendo os filtros da Central.
        $this->data['paginacao'] = paginacaoProps([
            'base_url' => site_url('os/atribuir'),
            'total_rows' => $config['total_rows'] ?? 0,
            'per_page' => $config['per_page'],
            'offset' => $page,
            'query_string' => 'page',
            'params' => ['aba' => $aba, 'busca' => $busca, 'data_de' => $data_de, 'data_ate' => $data_ate, 'tecnico' => $tecnico ?: ''],
        ]);

        // Carregar lista de técnicos (apenas usuários de grupos com permissão de técnico)
        $this->data['tecnicos'] = $this->tecnico_model->getTecnicosPorPermissao();

        // Statuses aplicáveis inline
        $this->data['statusDisponiveis'] = $this->statusChamadoPermitidos();

        // Ativar menu
        $this->data['menuAtribuir'] = 'Atribuir';
        $this->data['view'] = 'os/atribuir_tecnico';

        return $this->layout();
    }

    /**
     * Ação AJAX: altera o status do chamado direto pela Central de Atendimento
     * e pela listagem de OS. Restrita aos statuses de fluxo (statusChamadoPermitidos),
     * evitando os terminais que têm efeitos colaterais (estoque/faturamento).
     * Marca o cronômetro de SLA e dispara as notificações de OS editada.
     */
    public function alterarStatusAction()
    {
        if (! $this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Requisição inválida.']);
            return;
        }
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            echo json_encode(['success' => false, 'message' => 'Sem permissão para alterar o status.']);
            return;
        }

        $os_id  = (int) $this->input->post('os_id');
        $status = trim((string) $this->input->post('status'));

        if (! $os_id || $status === '') {
            echo json_encode(['success' => false, 'message' => 'Dados incompletos.']);
            return;
        }
        if (! in_array($status, $this->statusChamadoPermitidos(), true)) {
            echo json_encode(['success' => false, 'message' => 'Status não permitido por aqui. Use a OS para cancelar, finalizar ou faturar.']);
            return;
        }

        $os = $this->os_model->getById($os_id);
        if (! $os) {
            echo json_encode(['success' => false, 'message' => 'OS não encontrada.']);
            return;
        }
        if (in_array($os->status, ['Finalizado', 'Faturado', 'Cancelado'], true)) {
            echo json_encode(['success' => false, 'message' => 'Esta OS está ' . $os->status . ' e não pode mudar de status por aqui.']);
            return;
        }
        if ($os->status === 'Não Realizado') {
            echo json_encode(['success' => false, 'message' => 'OS em espera. Use "Reagendar" ou "Reabrir" na aba Não Realizadas.']);
            return;
        }

        // Mesmo comportamento da edicao da OS: cronometro de SLA e notificacoes
        $this->load->library('os_contrato');
        $extra = $this->os_contrato->camposCronometroSla($os, $status);

        if ($this->os_model->alterarStatus($os_id, $status, $extra)) {
            $this->os_model->registrarStatus($os_id, (string) $os->status, $status, $this->usuarioLogado());
            log_info('Alterou status da OS #' . $os_id . ' para "' . $status . '" pela troca rapida de status.');
            $this->notificarEdicaoOs($os_id);
            echo json_encode(['success' => true, 'message' => 'Status da OS #' . $os_id . ' atualizado para ' . $status . '.', 'status' => $status]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erro ao atualizar o status.']);
        }
    }

    /** Valida AJAX + permissao de projeto/OS; responde JSON e retorna false se negar. */
    private function exigirVinculoProjeto()
    {
        if (! $this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Requisição inválida.']);
            return false;
        }
        $perm = $this->session->userdata('permissao');
        if (! $this->permission->checkPermission($perm, 'eObras') || ! $this->permission->checkPermission($perm, 'eOs')) {
            echo json_encode(['success' => false, 'message' => 'Sem permissão para vincular OS a projetos.']);
            return false;
        }
        $this->load->model('obras_model');
        return true;
    }

    /** Ação AJAX: vincula a OS a um projeto (e etapa) do mesmo cliente. */
    public function vincularProjetoAction()
    {
        if (! $this->exigirVinculoProjeto()) {
            return;
        }
        $os_id = (int) $this->input->post('os_id');
        $obra_id = (int) $this->input->post('obra_id');
        $etapa_id = (int) $this->input->post('etapa_id');
        $tipo = (string) $this->input->post('tipo_vinculo');
        if (! in_array($tipo, ['origem', 'execucao', 'adicional', 'corretiva'], true)) {
            $tipo = 'execucao';
        }
        $fatura = $this->input->post('fatura_no_projeto') ? 1 : 0;

        $os = $os_id ? $this->os_model->getById($os_id) : null;
        if (! $os || ! $obra_id) {
            echo json_encode(['success' => false, 'message' => 'Selecione a OS e o projeto.']);
            return;
        }
        $existente = $this->obras_model->getVinculoDaOs($os_id);
        if ($existente) {
            echo json_encode(['success' => false, 'message' => 'Esta OS já está no projeto "' . $existente->obra_nome . '". Desvincule antes de vincular a outro.']);
            return;
        }
        $obra = $this->db->get_where('obras', ['idObra' => $obra_id])->row();
        if (! $obra || (int) $obra->clientes_id !== (int) $os->clientes_id) {
            echo json_encode(['success' => false, 'message' => 'O projeto precisa ser do mesmo cliente da OS.']);
            return;
        }
        if (in_array($obra->status, ['concluida', 'entregue', 'cancelada'], true)) {
            echo json_encode(['success' => false, 'message' => 'O projeto não está em aberto.']);
            return;
        }
        if ($etapa_id && ! $this->db->get_where('obra_etapas', ['idEtapa' => $etapa_id, 'obra_id' => $obra_id])->row()) {
            echo json_encode(['success' => false, 'message' => 'A etapa não pertence ao projeto.']);
            return;
        }
        if ($this->obras_model->vincularOs($obra_id, $os_id, $etapa_id ?: null, $tipo, $fatura)) {
            log_info('Vinculou a OS ' . $os_id . ' ao projeto ' . $obra_id . ' pela tela da OS');
            echo json_encode(['success' => true, 'message' => 'OS vinculada ao projeto.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Não foi possível vincular a OS ao projeto.']);
        }
    }

    /** Ação AJAX: remove o vínculo da OS com o projeto. */
    public function desvincularProjetoAction()
    {
        if (! $this->exigirVinculoProjeto()) {
            return;
        }
        $os_id = (int) $this->input->post('os_id');
        $vinculo = $os_id ? $this->obras_model->getVinculoDaOs($os_id) : null;
        if (! $vinculo) {
            echo json_encode(['success' => false, 'message' => 'Esta OS não está vinculada a um projeto.']);
            return;
        }
        $this->obras_model->desvincularOs($vinculo->idVinculo, $vinculo->idObra);
        log_info('Desvinculou a OS ' . $os_id . ' do projeto ' . $vinculo->idObra . ' pela tela da OS');
        echo json_encode(['success' => true, 'message' => 'OS desvinculada do projeto.']);
    }

    /** Ação AJAX (GET): etapas de um projeto para popular o select. */
    public function etapasProjetoAction()
    {
        if (! $this->exigirVinculoProjeto()) {
            return;
        }
        $etapas = [];
        foreach ($this->obras_model->getEtapasSelect((int) $this->input->get('obra_id')) as $e) {
            $etapas[] = ['id' => (int) $e->idEtapa, 'nome' => trim(($e->codigo_eap ? $e->codigo_eap . ' ' : '') . $e->nome)];
        }
        echo json_encode(['success' => true, 'etapas' => $etapas]);
    }

    /**
     * Ação AJAX: resolve uma ocorrência de "Não Realizado" pela Central
     * (perfil de gestão), reagendando para nova data ou reabrindo para refazer.
     */
    public function resolverNaoRealizadaAction()
    {
        if (! $this->input->is_ajax_request()) {
            echo json_encode(['success' => false, 'message' => 'Requisição inválida.']);
            return;
        }
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            echo json_encode(['success' => false, 'message' => 'Sem permissão.']);
            return;
        }

        $this->load->model('naorealizada_model');
        $ocorrencia_id = (int) $this->input->post('ocorrencia_id');
        $acao          = $this->input->post('acao');
        $usuario       = $this->session->userdata('id_admin');

        $oc = $this->naorealizada_model->getOcorrencia($ocorrencia_id);
        if (! $oc) {
            echo json_encode(['success' => false, 'message' => 'Ocorrência não encontrada.']);
            return;
        }

        if ($acao === 'reagendar') {
            $nova_data = trim((string) $this->input->post('nova_data'));
            if ($nova_data === '' || ! strtotime($nova_data)) {
                echo json_encode(['success' => false, 'message' => 'Informe uma data válida para o reagendamento.']);
                return;
            }
            if (! $this->naorealizada_model->reagendar($ocorrencia_id, $nova_data, $usuario)) {
                echo json_encode(['success' => false, 'message' => 'Não foi possível reagendar (talvez já resolvida).']);
                return;
            }
            log_info('Reagendou OS não realizada pela Central. OS ID: ' . $oc->os_id);
            echo json_encode(['success' => true, 'message' => 'OS #' . $oc->os_id . ' reagendada para ' . date('d/m/Y', strtotime($nova_data)) . '.']);
            return;
        }

        if ($acao === 'reabrir') {
            if (! $this->naorealizada_model->reabrir($ocorrencia_id, $usuario)) {
                echo json_encode(['success' => false, 'message' => 'Não foi possível reabrir (talvez já resolvida).']);
                return;
            }
            log_info('Reabriu OS não realizada pela Central. OS ID: ' . $oc->os_id);
            echo json_encode(['success' => true, 'message' => 'OS #' . $oc->os_id . ' reaberta para refazer.']);
            return;
        }

        echo json_encode(['success' => false, 'message' => 'Ação inválida.']);
    }

    /**
     * Ação AJAX para atribuir técnico à OS
     */
    public function atribuirTecnicoAction()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para atribuir técnicos.');
            redirect('os/atribuir');
        }

        $os_id = $this->input->post('os_id');
        $tecnico_id = $this->input->post('tecnico_id');
        $observacao = $this->input->post('observacao');
        $agendamento = $this->input->post('data_agendamento');

        if (! $os_id || ! $tecnico_id) {
            $this->session->set_flashdata('error', 'Dados incompletos para atribuição.');
            redirect('os/atribuir');
        }

        $this->load->model('tecnico_model');

        if (! $this->tecnico_model->isTecnicoValido($tecnico_id)) {
            $this->session->set_flashdata('error', 'Usuário selecionado não é um técnico válido.');
            redirect('os/atribuir');
        }

        $atribuido_por = $this->session->userdata('id_admin');
        $antes = $this->db->select('tecnico_responsavel, data_agendamento')->where('idOs', (int) $os_id)->get('os')->row();

        if ($this->tecnico_model->atribuirTecnico($os_id, $tecnico_id, $atribuido_por, $observacao)) {
            // Agendamento do atendimento (data + hora). O input datetime-local
            // manda "Y-m-d\TH:i"; normaliza para DATETIME do banco.
            $this->salvarAgendamentoOs($os_id, $agendamento);
            $this->notificarTecnicoAtribuicao($os_id, $tecnico_id);
            $this->avisarClienteTecnicoDefinido($os_id, $antes);
            $this->session->set_flashdata('success', 'Técnico atribuído à OS #' . $os_id . ' com sucesso!');
            log_info('Atribuiu técnico ' . $tecnico_id . ' à OS #' . $os_id);
        } else {
            $this->session->set_flashdata('error', 'Erro ao atribuir técnico. Verifique se já não está atribuído.');
        }

        redirect('os/atribuir');
    }

    /**
     * Avisa o cliente (WhatsApp) que técnico/data da visita foram definidos,
     * somente se algum dos dois mudou de fato em relação ao estado anterior.
     * Best-effort: nunca derruba a atribuição.
     */
    private function avisarClienteTecnicoDefinido($os_id, $antes)
    {
        try {
            require_once APPPATH . 'helpers/avisos_atendimento_helper.php';
            $depois = $this->db->select('tecnico_responsavel, data_agendamento')->where('idOs', (int) $os_id)->get('os')->row();
            if (! $depois || empty($depois->tecnico_responsavel)) {
                return;
            }
            if (AvisosAtendimento::mudouTecnicoOuData(
                $antes->tecnico_responsavel ?? null,
                $antes->data_agendamento ?? null,
                $depois->tecnico_responsavel,
                $depois->data_agendamento ?? null
            )) {
                $this->load->library('notificador');
                $this->notificador->avisarAtendimento((int) $os_id, 'os_tecnico_definido');
            }
        } catch (\Throwable $e) {
            log_message('error', 'Aviso de técnico definido da OS #' . $os_id . ' falhou: ' . $e->getMessage());
        }
    }

    /**
     * Grava a data/hora agendada do atendimento na OS. O input datetime-local
     * envia "Y-m-d\TH:i"; normaliza para DATETIME. Valor vazio limpa o agendamento.
     */
    private function salvarAgendamentoOs($os_id, $agendamento)
    {
        if (! $this->db->field_exists('data_agendamento', 'os')) {
            return; // migration ainda não aplicada
        }
        $valor = null;
        if (! empty($agendamento)) {
            $ts = strtotime(str_replace('T', ' ', $agendamento));
            if ($ts) {
                $valor = date('Y-m-d H:i:s', $ts);
            }
        }
        $this->os_model->edit('os', ['data_agendamento' => $valor], 'idOs', $os_id);
    }

    /**
     * Notifica o técnico (WhatsApp via Evolution API + e-mail na fila) quando
     * recebe uma OS. Blindado: qualquer falha só é registrada e não impede a
     * atribuição.
     */
    private function notificarTecnicoAtribuicao($os_id, $tecnico_id)
    {
        try {
            $this->load->model('usuarios_model');
            $this->load->model('mapos_model');
            $tecnico = $this->usuarios_model->getById($tecnico_id);
            $os = $this->os_model->getById($os_id);
            if (! $tecnico || ! $os) {
                return;
            }

            $emitente = $this->mapos_model->getEmitente();
            $endereco = trim(($os->rua ?? '') . ' ' . ($os->numero ?? '') . ' ' . ($os->bairro ?? '') . ' ' . ($os->cidade ?? ''));
            $agendaTxt = ! empty($os->data_agendamento)
                ? "\nAgendado para: " . date('d/m/Y \à\s H:i', strtotime($os->data_agendamento))
                : '';
            $msg = "Olá {$tecnico->nome}! Você recebeu a OS #{$os_id}."
                . "\nCliente: " . ($os->nomeCliente ?? '')
                . "\nEquipamento/Defeito: " . strip_tags((string) ($os->defeito ?? ''))
                . $agendaTxt
                . ($endereco !== '' ? "\nEndereço: {$endereco}" : '')
                . ($emitente ? "\n\n{$emitente->nome}" : '');

            // WhatsApp (se a Evolution API estiver ativa)
            $zap = $tecnico->celular ?: $tecnico->telefone;
            if (! empty($zap)) {
                $this->load->library('evolution_api');
                if ($this->evolution_api->estaAtivo()) {
                    $this->evolution_api->enviarTexto($zap, $msg, ['tipo' => 'tecnico_atribuicao', 'os_id' => $os_id]);
                    log_info('Notificou técnico #' . $tecnico_id . ' por WhatsApp da OS #' . $os_id);
                }
            }

            // E-mail na fila
            if (! empty($tecnico->email) && $emitente) {
                $this->load->model('email_model');
                $headers = [
                    'From' => $emitente->email,
                    'Subject' => 'Nova OS atribuída a você - #' . $os_id,
                    'Return-Path' => '',
                ];
                $this->email_model->add('email_queue', [
                    'to' => $tecnico->email,
                    'message' => nl2br(htmlspecialchars($msg)),
                    'status' => 'pending',
                    'date' => date('Y-m-d H:i:s'),
                    'headers' => serialize($headers),
                ]);
            }
        } catch (\Exception $e) {
            log_info('Falha ao notificar técnico da OS #' . $os_id . ': ' . $e->getMessage());
        }
    }

    /**
     * Ação para remover técnico da OS
     */
    public function removerTecnicoAction()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para remover técnicos das OS.');
            redirect('os/atribuir');
        }

        $os_id = $this->input->post('os_id');
        $motivo = $this->input->post('motivo');

        if (! $os_id) {
            $this->session->set_flashdata('error', 'OS não informada.');
            redirect('os/atribuir');
        }

        $this->load->model('tecnico_model');

        if ($this->tecnico_model->removerTecnico($os_id, $motivo)) {
            $this->session->set_flashdata('success', 'Técnico removido da OS #' . $os_id . ' com sucesso!');
            log_info('Removeu técnico da OS #' . $os_id);
        } else {
            $this->session->set_flashdata('error', 'Erro ao remover técnico da OS.');
        }

        redirect('os/atribuir');
    }

    /**
     * Visualizar histórico de atribuições de uma OS
     */
    public function historicoAtribuicoes($os_id = null)
    {
        if (! $os_id || ! is_numeric($os_id)) {
            echo json_encode(['error' => 'OS inválida']);
            return;
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            echo json_encode(['error' => 'Sem permissão']);
            return;
        }

        $this->load->model('tecnico_model');

        $historico = $this->tecnico_model->getHistoricoAtribuicoes($os_id);

        echo json_encode($historico);
    }

    /**
     * Gera (ou regenera) o link público e temporário de aprovação de uma OS.
     * Retorna JSON com a URL para ser enviada ao cliente.
     */
    public function gerarLinkAprovacao()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'mensagem' => 'Sem permissão.']));
        }

        $osId = $this->input->post('idOs');
        if (! is_numeric($osId) || ! $this->os_model->getById($osId)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'mensagem' => 'OS não encontrada.']));
        }

        $this->load->model('aprovacao_model');
        if (! $this->aprovacao_model->suportado()) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['result' => false, 'mensagem' => 'Recurso indisponível: execute as migrations (php index.php tools migrate).']));
        }

        $dias = (int) $this->input->post('dias') ?: 7;
        $info = $this->aprovacao_model->gerarLink($osId, $dias);

        if (! $info) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(500)
                ->set_output(json_encode(['result' => false, 'mensagem' => 'Erro ao gerar o link.']));
        }

        // Exigência de código de verificação direto na OS (checkbox do modal).
        if ($this->aprovacao_model->suportaVerificacao()) {
            $this->aprovacao_model->setExigeTokenOs($osId, (int) $this->input->post('exige_token') === 1);
            $this->aprovacao_model->setTokenNumerosOs($osId, $this->input->post('token_numeros'));
        }

        log_info('Gerou link de aprovação para a OS #' . $osId);

        return $this->output
            ->set_content_type('application/json')
            ->set_status_header(200)
            ->set_output(json_encode([
                'result' => true,
                'url' => site_url('aprovacao/' . $info['token']),
                'expira' => date('d/m/Y', strtotime($info['expira'])),
            ]));
    }

    /**
     * Revoga o link de aprovação ativo de uma OS.
     */
    public function revogarLinkAprovacao()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'mensagem' => 'Sem permissão.']));
        }

        $osId = $this->input->post('idOs');
        if (! is_numeric($osId)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['result' => false]));
        }

        $this->load->model('aprovacao_model');
        $this->aprovacao_model->revogarLink($osId);
        log_info('Revogou link de aprovação da OS #' . $osId);

        return $this->output
            ->set_content_type('application/json')
            ->set_status_header(200)
            ->set_output(json_encode(['result' => true]));
    }

    /**
     * Gera (ou regenera) o link público de ACEITE do serviço realizado.
     * Retorna JSON com a URL para envio ao cliente.
     */
    public function gerarLinkAceite()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'mensagem' => 'Sem permissão.']));
        }

        $osId = $this->input->post('idOs');
        if (! is_numeric($osId) || ! $this->os_model->getById($osId)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['result' => false, 'mensagem' => 'OS não encontrada.']));
        }

        $this->load->model('aceite_model');
        if (! $this->aceite_model->suportado()) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['result' => false, 'mensagem' => 'Recurso indisponível: execute a atualização do banco (updates/update_os_aceite.sql).']));
        }

        $dias = (int) $this->input->post('dias') ?: 7;
        $info = $this->aceite_model->gerarLink($osId, $dias);
        if (! $info) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(500)
                ->set_output(json_encode(['result' => false, 'mensagem' => 'Erro ao gerar o link.']));
        }

        log_info('Gerou link de aceite para a OS #' . $osId);

        return $this->output
            ->set_content_type('application/json')
            ->set_status_header(200)
            ->set_output(json_encode([
                'result' => true,
                'url' => site_url('aceite/' . $info['token']),
                'expira' => date('d/m/Y', strtotime($info['expira'])),
            ]));
    }

    /**
     * Revoga o link de aceite ativo de uma OS.
     */
    public function revogarLinkAceite()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vOs')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['result' => false, 'mensagem' => 'Sem permissão.']));
        }

        $osId = $this->input->post('idOs');
        if (! is_numeric($osId)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['result' => false]));
        }

        $this->load->model('aceite_model');
        $this->aceite_model->revogarLink($osId);
        log_info('Revogou link de aceite da OS #' . $osId);

        return $this->output
            ->set_content_type('application/json')
            ->set_status_header(200)
            ->set_output(json_encode(['result' => true]));
    }

    /**
     * Dispara a notificação por WhatsApp (Evolution API) quando o status da OS
     * está na lista configurada em WHATSAPP_EVOLUTION_AUTO_STATUS.
     *
     * Blindado com try/catch: qualquer falha de WhatsApp é apenas registrada e
     * não interrompe o fluxo de criação/edição da OS.
     *
     * @param object $os       OS já carregada (getById), com celular_cliente e status
     * @param object $emitente Emitente para preencher as tags do template
     */
    private function notificarWhatsAppAutomatico($os, $emitente, $evento = null)
    {
        if (! $os) {
            return;
        }
        $this->load->library('notificador');
        $this->notificador->whatsappOs($os->idOs, $evento, $emitente);
    }
}
