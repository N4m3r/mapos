<?php

use Libraries\Fiscal\CertificadoHelper;

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Cobrancas extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->helper(['form', 'financeiro']);
        $this->load->model('cobrancas_model');
        $this->data['menuCobrancas'] = 'financeiro';
    }

    public function index()
    {
        $this->cobrancas();
    }

    public function adicionar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aCobranca')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['message' => 'Você não tem permissão para adicionar cobrança!']));
        }

        $this->load->library('form_validation');
        if ($this->form_validation->run('cobrancas') == false) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['message' => validation_errors()]));
        } else {
            $id = $this->input->post('id');
            $tipo = $this->input->post('tipo');
            $formaPagamento = $this->input->post('forma_pagamento');
            $gatewayDePagamento = $this->input->post('gateway_de_pagamento');

            $doc = $this->itensDocumento($tipo, (int) $id);
            if (! $doc['doc']) {
                return $this->output
                    ->set_content_type('application/json')
                    ->set_status_header(404)
                    ->set_output(json_encode(['message' => 'OS ou venda não encontrada.']));
            }
            if (! $doc['disponiveis']) {
                return $this->output
                    ->set_content_type('application/json')
                    ->set_status_header(400)
                    ->set_output(json_encode(['message' => 'Já existe cobrança!']));
            }

            $this->load->config('payment_gateways');
            if (! cobrancaGatewayValido($gatewayDePagamento, $this->config->item('payment_gateways'))) {
                return $this->output
                    ->set_content_type('application/json')
                    ->set_status_header(400)
                    ->set_output(json_encode(['message' => 'Gateway de pagamento inválido.']));
            }

            // O que cobrar: itens[] escolhidos no modal (vazio = tudo o que falta)
            // e agrupar = junto (uma cobrança) | separado (uma por item).
            $escolhidos = array_filter((array) $this->input->post('itens'), 'is_string');
            $agrupar = $this->input->post('agrupar') === 'separado' ? 'separado' : 'junto';
            $lotes = cobranca_montar_lotes($escolhidos ?: $doc['disponiveis'], $doc['disponiveis'], $agrupar);
            if (! $lotes) {
                return $this->output
                    ->set_content_type('application/json')
                    ->set_status_header(400)
                    ->set_output(json_encode(['message' => 'Escolha pelo menos um item que ainda não foi cobrado.']));
            }

            $this->load->library("Gateways/$gatewayDePagamento", null, 'PaymentGateway');
            $temItensRef = $this->db->field_exists('itens_ref', 'cobrancas');
            // IVA-T15: estimativa de IBS/CBS por cobrança (informativa). Config nula não quebra o fluxo.
            $temSplit = $this->db->field_exists('v_ibs_estimado', 'cobrancas');
            $configNfe = null;
            try {
                $this->load->model('Nfe_model');
                $configNfe = $this->Nfe_model->getConfig();
            } catch (\Throwable $e) {
                $configNfe = null;
            }
            $criadas = [];

            try {
                foreach ($lotes as $lote) {
                    // Documento inteiro, sem nada cobrado antes: cobrança "clássica" (itens_ref NULL).
                    $inteiro = ! $doc['cobrados'] && ! array_diff($doc['todas'], $lote);
                    if (! $inteiro && ! $temItensRef) {
                        throw new \Exception('Rode as migrações do sistema para cobrar itens separadamente.');
                    }
                    $this->PaymentGateway->definirSelecao(
                        $inteiro ? null : $lote,
                        cobranca_rotulo_lote($lote, $doc['todas'], $doc['nomes'])
                    );

                    $cobranca = $this->PaymentGateway->gerarCobranca($id, $tipo, $formaPagamento);

                    if (! $inteiro && ! empty($cobranca['idCobranca'])) {
                        $this->db->where('idCobranca', $cobranca['idCobranca'])
                            ->update('cobrancas', ['itens_ref' => implode(',', $lote)]);
                    }
                    if ($temSplit && ! empty($cobranca['idCobranca'])) {
                        $this->load->helper('cobranca');
                        $linha = $this->db->select('total')->get_where('cobrancas', ['idCobranca' => $cobranca['idCobranca']])->row();
                        if ($linha) {
                            $split = cobranca_split_estimado((int) $linha->total, $configNfe);
                            $this->db->where('idCobranca', $cobranca['idCobranca'])->update('cobrancas', [
                                'v_ibs_estimado' => $split['v_ibs'],
                                'v_cbs_estimado' => $split['v_cbs'],
                                'v_liquido_estimado' => $split['v_liquido'],
                            ]);
                        }
                    }
                    $criadas[] = $cobranca;
                }

                $resposta = $criadas[0];
                $resposta['total_cobrancas'] = count($criadas);

                return $this->output
                    ->set_content_type('application/json')
                    ->set_status_header(200)
                    ->set_output(json_encode($resposta));
            } catch (\Exception $e) {
                $expMsg = $e->getMessage();
                if ($expMsg == 'unauthorized: Must provide your access_token to proceed' || $expMsg == 'Unauthorized') {
                    $expMsg = 'Por favor configurar os dados da API em Config/payment_gatways.php';
                }
                if ($criadas) {
                    $expMsg = count($criadas) . ' de ' . count($lotes) . ' cobranças foram criadas; a seguinte falhou: ' . $expMsg;
                }

                return $this->output
                    ->set_content_type('application/json')
                    ->set_status_header(500)
                    ->set_output(json_encode(['message' => $expMsg]));
            }
        }
    }

    /**
     * Tela de configuração do banco Cora (credenciais mTLS + ambiente).
     * Guarda em configuracoes_cora e sobe o certificado/chave por upload.
     */
    public function configCora()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cNfe')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar a cobrança Cora.');
            redirect(base_url());
        }

        $this->load->model('Cora_model');
        $this->load->library('form_validation');
        $this->data['custom_error'] = '';

        if ($this->input->post()) {
            $this->form_validation->set_rules('boleto_expiration', 'Vencimento do boleto', 'required|trim|max_length[10]');

            if ($this->form_validation->run() == true) {
                try {
                    $data = [
                        'ativo' => $this->input->post('ativo') ? 1 : 0,
                        'producao' => $this->input->post('producao') ? 1 : 0,
                        'client_id' => trim((string) $this->input->post('client_id')),
                        'boleto_expiration' => $this->input->post('boleto_expiration') ?: 'P3D',
                    ];

                    $enviados = [];

                    // Upload do certificado (.pem) — só quando enviado.
                    if (! empty($_FILES['certificado']['name'])) {
                        if ($_FILES['certificado']['error'] !== UPLOAD_ERR_OK) {
                            throw new Exception('Falha no upload do certificado (código ' . $_FILES['certificado']['error'] . ')');
                        }
                        $data['certificado_path'] = CertificadoHelper::salvarArquivoCora(
                            $_FILES['certificado']['tmp_name'],
                            $_FILES['certificado']['name'],
                            'certificado'
                        );
                        $enviados[] = 'certificado (.pem)';
                    }

                    // Upload da chave privada (.key) — só quando enviada.
                    if (! empty($_FILES['chave']['name'])) {
                        if ($_FILES['chave']['error'] !== UPLOAD_ERR_OK) {
                            throw new Exception('Falha no upload da chave privada (código ' . $_FILES['chave']['error'] . ')');
                        }
                        $data['chave_path'] = CertificadoHelper::salvarArquivoCora(
                            $_FILES['chave']['tmp_name'],
                            $_FILES['chave']['name'],
                            'chave'
                        );
                        $enviados[] = 'chave (.key)';
                    }

                    $this->Cora_model->saveConfig($data);
                    log_info('Atualizou a configuração da cobrança Cora.');
                    $msg = 'Configurações da Cora salvas com sucesso!';
                    if ($enviados) {
                        $msg .= ' Upload concluído: ' . implode(' e ', $enviados) . '.';
                    }
                    $this->session->set_flashdata('success', $msg);
                    redirect('cobrancas/configCora');
                } catch (Exception $e) {
                    $this->data['custom_error'] = $e->getMessage();
                }
            } else {
                $this->data['custom_error'] = trim(strip_tags(str_replace('</p>', ' ', (string) validation_errors())));
            }
        }

        $this->data['configCora'] = $this->Cora_model->getConfig();
        $this->data['view'] = 'cobrancas/configCora';

        return $this->layout();
    }

    /**
     * Registra na Cora o webhook (invoice.paid) apontando para este sistema,
     * habilitando a baixa automática do pagamento. Retorna JSON.
     */
    public function registrarWebhookCora()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cNfe')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['message' => 'Sem permissão.']));
        }

        try {
            $url = site_url('webhook/cora');
            $this->load->library('Gateways/Cora', null, 'PaymentGateway');
            $endpointId = $this->PaymentGateway->registrarWebhook($url);

            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(200)
                ->set_output(json_encode([
                    'message' => 'Webhook registrado na Cora com sucesso! Baixa automática ativada.',
                    'endpoint_id' => $endpointId,
                    'url' => $url,
                ]));
        } catch (\Exception $e) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(500)
                ->set_output(json_encode(['message' => $e->getMessage()]));
        }
    }

    /**
     * Simula o pagamento de um boleto no ambiente de Stage (homologação),
     * para testar o fluxo de baixa automática. Retorna JSON.
     */
    public function simularPagamentoCora()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eCobranca')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['message' => 'Sem permissão.']));
        }

        $id = $this->input->post('idCobranca');
        if (! $id || ! is_numeric($id)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['message' => 'Cobrança inválida.']));
        }

        try {
            $this->load->library('Gateways/Cora', null, 'PaymentGateway');
            $status = $this->PaymentGateway->simularPagamento($id);

            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(200)
                ->set_output(json_encode(['message' => 'Pagamento simulado enviado à Cora.', 'status' => $status]));
        } catch (\Exception $e) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(500)
                ->set_output(json_encode(['message' => $e->getMessage()]));
        }
    }

    /**
     * Diagnóstico: mostra o que o sistema envia à Cora e a resposta crua dela.
     */
    public function diagnosticarCora()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cNfe')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['message' => 'Sem permissão.']));
        }

        try {
            $this->load->library('Gateways/Cora', null, 'PaymentGateway');
            $info = $this->PaymentGateway->diagnostico();

            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(200)
                ->set_output(json_encode($info, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        } catch (\Exception $e) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(500)
                ->set_output(json_encode(['message' => $e->getMessage()]));
        }
    }

    /**
     * Testa a conexão/credenciais com a Cora (obtém um token). Retorna JSON.
     */
    public function testarCora()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cNfe')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['message' => 'Sem permissão.']));
        }

        try {
            $this->load->library('Gateways/Cora', null, 'PaymentGateway');
            $this->PaymentGateway->testarConexao();

            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(200)
                ->set_output(json_encode(['message' => 'Conexão com a Cora estabelecida com sucesso!']));
        } catch (\Exception $e) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(500)
                ->set_output(json_encode(['message' => $e->getMessage()]));
        }
    }

    /**
     * Gera um boleto híbrido (boleto + PIX) da Cora a partir de uma nota
     * fiscal autorizada (NF-e = produtos, NFS-e = serviços). O valor já sai
     * líquido do ISS retido quando a configuração fiscal indicar retenção.
     */
    public function gerarPorNota()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aCobranca')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['message' => 'Você não tem permissão para gerar cobrança!']));
        }

        $notaId = $this->input->post('nota_id');
        if (! $notaId || ! is_numeric($notaId)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['message' => 'Nota fiscal inválida.']));
        }

        $opcoes = [
            'parcelas' => (int) $this->input->post('parcelas') ?: 1,
            'vencimento' => trim((string) $this->input->post('vencimento')),
            'intervalo_tipo' => $this->input->post('intervalo_tipo') === 'dias' ? 'dias' : 'mensal',
            'intervalo_dias' => (int) $this->input->post('intervalo_dias') ?: 30,
            // Um boleto para cada item da nota (valor rateado), em vez de um só/parcelas.
            'por_item' => (int) $this->input->post('por_item') === 1,
        ];

        $this->load->library('Gateways/Cora', null, 'PaymentGateway');

        try {
            // "Cobrar próxima parcela": vencimento em 30 dias a partir de hoje.
            $proxima = null;
            if ((int) $this->input->post('saldo') === 1) {
                $this->load->model(['nfe_model', 'cobranca_nota_model']);
                $nota = $this->nfe_model->getNotaById($notaId);
                $ativos = $this->db->where('nota_id', $notaId)->where_not_in('status', ['CANCELLED', 'cancelada'])->count_all_results('cobrancas');
                $proxima = $nota ? $this->cobranca_nota_model->proximaParcela($nota, $ativos) : null;
                if (! $proxima) {
                    throw new \Exception('Não há parcela em aberto sem boleto nesta nota.');
                }
                $vencimento = date('Y-m-d', strtotime('+30 days'));
                $opcoes = ['saldo' => true, 'plano' => [['vencimento' => $vencimento] + $proxima]];
            }

            $cobranca = $this->PaymentGateway->gerarBoletoParaNota($notaId, $opcoes);
            if ($proxima) {
                $this->db->where('idLancamentos', $proxima['idLancamentos'])->update('lancamentos', ['data_vencimento' => $vencimento]);
            }

            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(200)
                ->set_output(json_encode($cobranca));
        } catch (\Exception $e) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(500)
                ->set_output(json_encode(['message' => $e->getMessage()]));
        }
    }

    /**
     * Sincroniza o status de uma cobrança com o gateway e devolve JSON,
     * para atualizar o acompanhamento do boleto sem sair da tela da OS.
     */
    public function verificarPagamento()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eCobranca')) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(403)
                ->set_output(json_encode(['message' => 'Você não tem permissão para atualizar cobrança!']));
        }

        $id = $this->input->post('idCobranca');
        if (! $id || ! is_numeric($id)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(400)
                ->set_output(json_encode(['message' => 'Cobrança inválida.']));
        }

        if (! $this->cobrancas_model->getById($id)) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(404)
                ->set_output(json_encode(['message' => 'Cobrança não encontrada.']));
        }

        try {
            $this->cobrancas_model->atualizarStatus($id);
            $cobranca = $this->cobrancas_model->getById($id);
            $this->load->config('payment_gateways');
            $this->load->helper('general');
            $label = $cobranca->status;
            try {
                $label = getCobrancaTransactionStatus(
                    $this->config->item('payment_gateways'),
                    $cobranca->payment_gateway,
                    $cobranca->status
                );
            } catch (\Throwable $ignored) {
            }

            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(200)
                ->set_output(json_encode(['status' => $cobranca->status, 'label' => $label]));
        } catch (\Exception $e) {
            return $this->output
                ->set_content_type('application/json')
                ->set_status_header(500)
                ->set_output(json_encode(['message' => $e->getMessage()]));
        }
    }

    /**
     * Listagem de cobranças da v5 (#2844), no padrão das listagens (#2852):
     * filtros na URL (busca, status do gateway e tipo), paginação que os
     * mantém e as ações de cada linha (atualizar, confirmar, cancelar, enviar
     * por e-mail e excluir) por POST, com confirmação em modal-confirm.
     */
    public function cobrancas()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vCobranca')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar cobrancas.');
            redirect(base_url());
        }

        $this->load->config('payment_gateways');
        $this->load->helper(['general', 'cobranca']);

        $filtros = $this->filtrosDaListagem();
        $offset = max(0, (int) $this->uri->segment(3));
        $perPage = (int) $this->data['configuration']['per_page'];
        $hoje = date('Y-m-d');
        $aba = ($filtros['aba'] ?? '') === 'acobrar' ? 'acobrar' : 'cobrancas';
        $situacao = $filtros['situacao'] ?? '';

        // KPIs sempre sobre todas as cobranças (sem filtro de busca/status).
        $this->data['kpis'] = cobranca_kpis($this->cobrancas_model->listarComCliente(''), $hoje);

        if ($aba === 'acobrar') {
            // OS finalizadas e vendas faturadas que ainda não têm (toda) a cobrança.
            $lista = $this->cobrancas_model->aCobrar($filtros['pesquisa'] ?? '');
            $total = count($lista);
            $this->data['results'] = array_slice($lista, $offset, $perPage);
            $this->data['totalACobrar'] = $total;
        } else {
            if ($situacao !== '') {
                // A situação (a receber/vencida/paga/cancelada) depende da data e do gateway:
                // é classificada em PHP, então filtra e pagina aqui.
                $lista = $this->cobrancas_model->listar(array_diff_key($filtros, ['situacao' => 1, 'aba' => 1]), 1000000, 0);
                foreach ($lista as $c) {
                    $c->classe = cobranca_classificar_status($c->status, $c->expire_at, $hoje);
                }
                $lista = array_values(array_filter($lista, static function ($c) use ($situacao) {
                    return $c->classe === $situacao;
                }));
                $total = count($lista);
                $this->data['results'] = array_slice($lista, $offset, $perPage);
            } else {
                $total = $this->cobrancas_model->contar($filtros);
                $this->data['results'] = $this->cobrancas_model->listar($filtros, $perPage, $offset);
                foreach ($this->data['results'] as $c) {
                    $c->classe = cobranca_classificar_status($c->status, $c->expire_at, $hoje);
                }
            }
            $this->data['totalACobrar'] = count($this->cobrancas_model->aCobrar(''));
        }

        $this->data['filtros'] = $filtros;
        $this->data['aba'] = $aba;
        $this->data['hoje'] = $hoje;
        $this->data['total'] = $total;
        $this->data['paginacao'] = $this->paginacao(site_url('cobrancas/cobrancas'), $total, $offset, null, $filtros);
        $this->data['status_opcoes'] = $this->statusDosGateways();
        $this->data['gateways'] = $this->config->item('payment_gateways');
        $this->data['pode'] = [
            'editar' => $this->permite('eCobranca'),
            'excluir' => $this->permite('dCobranca'),
            'cobrar' => $this->permite('aCobranca'),
            'config_cora' => $this->permite('cNfe'),
        ];
        $this->data['view'] = 'cobrancas/cobrancas';

        return $this->layout();
    }

    /** Atalho: cobrancas/acobrar abre a aba "A cobrar". */
    public function acobrar()
    {
        redirect(site_url('cobrancas/cobrancas?aba=acobrar'));
    }

    /**
     * JSON com o que será cobrado (itens, desconto, total) + impostos estimados,
     * usado pelo modal "Gerar cobrança". GET cobrancas/resumo/<os|venda>/<id>
     */
    public function resumo()
    {
        $json = function ($status, $payload) {
            return $this->output->set_content_type('application/json')->set_status_header($status)
                ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE));
        };

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'aCobranca')) {
            return $json(403, ['message' => 'Você não tem permissão para gerar cobrança!']);
        }

        $tipo = $this->uri->segment(3);
        $id = (int) $this->uri->segment(4);
        if (! in_array($tipo, ['os', 'venda'], true) || $id <= 0) {
            return $json(400, ['message' => 'Parâmetros inválidos.']);
        }

        $d = $this->itensDocumento($tipo, $id);
        if (! $d['doc']) {
            return $json(404, ['message' => 'Documento não encontrado.']);
        }
        $doc = $d['doc'];

        $bruto = cobranca_resumo($d['itensP'], $d['itensS'], 0)['total'];
        // O total que o gateway vai cobrar é o da tela da OS/venda (desconto geral e por item):
        // a diferença para o bruto dos itens é o desconto mostrado no modal.
        $desconto = max(0, round($bruto - $d['totalDocumento'], 2));
        $resumo = cobranca_resumo($d['itensP'], $d['itensS'], $desconto);

        // Para o modal escolher o que cobrar: o que já foi cobrado fica bloqueado.
        $cobrados = array_flip($d['cobrados']);
        foreach ($resumo['itens'] as &$item) {
            $item['cobrado'] = isset($cobrados[$item['chave']]);
        }
        unset($item);
        $resumo['tudo_cobrado'] = ! $d['disponiveis'];

        $cliente = $this->db->select('nomeCliente')->get_where('clientes', ['idClientes' => $doc->clientes_id])->row();
        $resumo['cliente'] = $cliente->nomeCliente ?? '';
        $resumo['referencia'] = ($tipo === 'os' ? 'OS #' : 'Venda #') . $id;

        $config = null;
        try {
            $this->load->model('Nfe_model');
            $config = $this->Nfe_model->getConfig();
        } catch (\Throwable $e) {
            $config = null;
        }
        $config = is_object($config) ? $config : null;
        $impostos = null;
        try {
            if ($this->db->table_exists('tributos_parametros')) {
                $this->load->helper('tributacao');
                $this->load->model('Tributos_parametros_model');
                $this->load->model('Simples_opcao_model');
                $ano = (int) date('Y');
                $regime = tributacao_regime_ibscbs(
                    $this->Simples_opcao_model->listar(),
                    date('Y-m-d'),
                    (int) ($config->op_simp_nac ?? 1)
                );
                $impostos = cobranca_impostos_ano(
                    (float) $resumo['total'],
                    $config,
                    $this->Tributos_parametros_model->doAno($ano),
                    $regime,
                    $ano
                );
            }
        } catch (\Throwable $e) {
            $impostos = null;
        }
        $resumo['impostos'] = $impostos ?? cobranca_impostos_estimados($resumo['total'], $config);

        return $json(200, $resumo);
    }

    /**
     * Status que os gateways configurados informam, como lista de valores
     * aceitos no filtro e opções do select.
     *
     * @return array<string, string>
     */
    protected function statusDosGateways(): array
    {
        $this->load->config('payment_gateways');
        $status = [];
        foreach ((array) $this->config->item('payment_gateways') as $gateway) {
            foreach (array_keys((array) ($gateway['transaction_status'] ?? [])) as $chave) {
                $status[(string) $chave] = cobrancaStatusPill((string) $chave)['label'] . ' (' . $chave . ')';
            }
        }
        asort($status);

        return $status;
    }

    /** @return array<string, string> */
    private function filtrosDaListagem(): array
    {
        return listagemFiltros([
            'pesquisa' => 'texto',
            'status' => array_map('strval', array_keys($this->statusDosGateways())),
            'situacao' => ['pendente', 'vencida', 'paga', 'cancelada'],
            'aba' => ['acobrar'],
            'tipo' => ['os', 'venda'],
        ], $this->input->get());
    }

    /**
     * Para onde voltar depois de uma ação: o detalhe da cobrança, quando ela
     * saiu de lá (campo voltar), ou a listagem com os mesmos filtros. Nunca
     * uma URL vinda do navegador (a v4 usava o Referer).
     */
    private function destinoDaAcao(int $id): string
    {
        if ($this->input->post('voltar') === 'detalhe') {
            return site_url('cobrancas/visualizar/' . $id);
        }

        return site_url('cobrancas/cobrancas') . listagemQuery($this->filtrosDaListagem());
    }

    /**
     * Roda uma ação do model sobre a cobrança. Só por POST (com o token CSRF):
     * na v4 atualizar e enviar por e-mail mudavam dados num GET. Erros do
     * gateway voltam como mensagem.
     */
    private function agirSobreCobranca(int $id, string $metodo, string $sucesso, string $erro): void
    {
        $destino = $this->destinoDaAcao($id);

        if ($this->input->method() !== 'post') {
            $this->session->set_flashdata('error', 'Use o botão da tela para esta ação.');
            redirect($destino);
        }

        if ($id <= 0 || ! $this->cobrancas_model->getById($id)) {
            $this->session->set_flashdata('error', 'Cobrança não encontrada.');
            redirect(site_url('cobrancas/cobrancas'));
        }

        try {
            $this->cobrancas_model->{$metodo}($id);
            $this->session->set_flashdata('success', $sucesso);
        } catch (Exception $e) {
            $this->session->set_flashdata('error', $e->getMessage() !== '' ? $e->getMessage() : $erro);
        }

        redirect($destino);
    }

    /** Id da cobrança no POST (formulários dos modais), ou 0. */
    private function idDoPost(): int
    {
        $id = $this->input->post('id');

        return is_scalar($id) && ctype_digit((string) $id) ? (int) $id : 0;
    }

    public function excluir()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'dCobranca')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para excluir cobranças');
            redirect(site_url('cobrancas/cobrancas/'));
        }

        $id = $this->idDoPost();
        $destino = $this->destinoDaAcao($id);

        if ($this->input->method() !== 'post' || $id <= 0 || ! $this->cobrancas_model->getById($id)) {
            $this->session->set_flashdata('error', 'Cobrança não encontrada.');
            redirect(site_url('cobrancas/cobrancas'));
        }

        try {
            $this->cobrancas_model->cancelarPagamento($id);

            if ($this->cobrancas_model->delete('cobrancas', 'idCobranca', $id) == true) {
                log_info('Removeu uma cobrança. ID' . $id);
                $this->session->set_flashdata('success', 'Cobrança excluída.');
                // O detalhe da cobrança excluída não existe mais.
                $destino = site_url('cobrancas/cobrancas') . listagemQuery($this->filtrosDaListagem());
            } else {
                $this->session->set_flashdata('error', 'Não foi possível excluir a cobrança.');
            }
        } catch (Exception $e) {
            $this->session->set_flashdata('error', $e->getMessage());
        }

        redirect($destino);
    }

    public function atualizar()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('mapos');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eCobranca')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para atualizar cobrança.');
            redirect(base_url());
        }

        $this->agirSobreCobranca((int) $this->uri->segment(3), 'atualizarStatus', 'Status da cobrança atualizado.', 'Não foi possível atualizar a cobrança.');
    }

    public function confirmarPagamento()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eCobranca')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para confirmar pagamento da cobrança.');
            redirect(base_url());
        }

        $this->agirSobreCobranca($this->idDoPost(), 'confirmarPagamento', 'Pagamento confirmado.', 'Não foi possível confirmar o pagamento.');
    }

    public function cancelar()
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eCobranca')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para cancelar cobrança.');
            redirect(base_url());
        }

        $this->agirSobreCobranca($this->idDoPost(), 'cancelarPagamento', 'Cobrança cancelada.', 'Não foi possível cancelar a cobrança.');
    }

    public function visualizar()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('cobrancas');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vCobranca')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar cobranças.');
            redirect(base_url());
        }

        $this->load->config('payment_gateways');

        $this->data['result'] = $this->cobrancas_model->getById((int) $this->uri->segment(3));
        if ($this->data['result'] == null) {
            $this->session->set_flashdata('error', 'Cobrança não encontrada.');
            redirect(site_url('cobrancas/'));
        }

        $this->data['gateways'] = $this->config->item('payment_gateways');
        $this->data['whatsapp_ativo'] = $this->whatsappAtivo();
        $this->data['pode'] = [
            'editar' => $this->permite('eCobranca'),
            'excluir' => $this->permite('dCobranca'),
            'ver_os' => $this->permite('vOs'),
            'ver_venda' => $this->permite('vVenda'),
            'ver_cliente' => $this->permite('vCliente'),
        ];
        $this->data['view'] = 'cobrancas/visualizarCobranca';

        return $this->layout();
    }

    /**
     * Se o módulo WhatsApp (Evolution API) está implantado e ativo. A lib é
     * carregada com tolerância: sem o módulo, a tela só não mostra o botão.
     */
    private function whatsappAtivo(): bool
    {
        if (! is_file(APPPATH . 'libraries/Evolution_api.php')) {
            return false;
        }

        $this->load->library('evolution_api');

        return isset($this->evolution_api)
            && method_exists($this->evolution_api, 'estaAtivo')
            && (bool) $this->evolution_api->estaAtivo();
    }

    public function enviarEmail()
    {
        if (! $this->uri->segment(3) || ! is_numeric($this->uri->segment(3))) {
            $this->session->set_flashdata('error', 'Item não pode ser encontrado, parâmetro não foi passado corretamente.');
            redirect('cobrancas');
        }

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eCobranca')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para enviar cobranças por e-mail.');
            redirect(base_url());
        }

        $this->agirSobreCobranca((int) $this->uri->segment(3), 'enviarEmail', 'E-mail adicionado na fila.', 'Não foi possível enviar o e-mail.');
    }

    /**
     * Itens de uma OS/venda com chave ('p:<id>'/'s:<id>') e o que ainda falta
     * cobrar, considerando as cobranças já geradas (canceladas não contam).
     */
    private function itensDocumento($tipo, $id)
    {
        $this->load->helper('cobranca');
        $this->load->model('Os_model');
        $this->load->model('vendas_model');

        if ($tipo === 'os') {
            $doc = $this->Os_model->getById($id);
            $produtos = $this->Os_model->getProdutos($id);
            $servicos = array_map(static function ($s) {
                $s->preco = $s->preco ?: $s->precoVenda;
                $s->subTotal = round($s->preco * ($s->quantidade ?: 1), 2);

                return $s;
            }, $this->Os_model->getServicos($id));
            $totalDocumento = $doc ? (float) $this->Os_model->totais($doc)['total'] : 0.0;
            $cobrancas = $this->Os_model->getCobrancas($id);
        } else {
            $doc = $this->vendas_model->getById($id);
            $produtos = $this->vendas_model->getProdutos($id);
            $servicos = [];
            $totalDocumento = $doc ? (float) $this->vendas_model->totais($doc)['total'] : 0.0;
            $cobrancas = $this->vendas_model->getCobrancas($id);
        }

        $itensP = array_map(static function ($p) {
            return [
                'chave' => cobranca_chave_item('produto', $p->idProdutos_os ?? $p->idItens ?? 0),
                'descricao' => $p->descricao, 'quantidade' => $p->quantidade, 'preco' => $p->preco, 'subTotal' => $p->subTotal ?? null,
            ];
        }, $produtos);
        $itensS = array_map(static function ($s) {
            return [
                'chave' => cobranca_chave_item('servico', $s->idServicos_os ?? 0),
                'nome' => $s->nome, 'quantidade' => $s->quantidade, 'preco' => $s->preco, 'subTotal' => $s->subTotal,
            ];
        }, $servicos);

        $todas = array_merge(array_column($itensP, 'chave'), array_column($itensS, 'chave'));
        $nomes = array_combine($todas, array_merge(array_column($itensP, 'descricao'), array_column($itensS, 'nome'))) ?: [];
        $ja = cobranca_itens_cobrados($cobrancas ?: []);
        $cobrados = $ja['inteiro'] ? $todas : array_values(array_intersect($todas, $ja['chaves']));

        return [
            'doc' => $doc,
            'totalDocumento' => $totalDocumento,
            'itensP' => $itensP,
            'itensS' => $itensS,
            'todas' => $todas,
            'nomes' => $nomes,
            'cobrados' => $cobrados,
            'disponiveis' => array_values(array_diff($todas, $cobrados)),
        ];
    }
}
