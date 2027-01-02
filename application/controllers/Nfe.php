<?php

use Libraries\Fiscal\CertificadoHelper;
use Libraries\Fiscal\NfeService;
use Libraries\Fiscal\NfseService;

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Nfe extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->load->model('nfe_model');
        $this->load->model('mapos_model');

        if (!$this->session->userdata('id_admin')) {
            redirect('login');
        }
    }

    /**
     * Listagem das notas emitidas
     */
    public function index()
    {
        $this->gerenciar();
    }

    public function gerenciar()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'vNfe')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar Notas Fiscais.');
            redirect(base_url());
        }

        $statusValidos = ['autorizada', 'rejeitada', 'cancelada', 'substituida', 'erro', 'pendente'];
        $tiposValidos = ['nfe', 'nfse', 'nfce'];
        $dataValida = function ($v) {
            $v = (string) $v;
            $d = DateTime::createFromFormat('Y-m-d', $v);

            return ($d && $d->format('Y-m-d') === $v) ? $v : null;
        };

        $status = $this->input->get('status', true);
        $tipo = $this->input->get('tipo', true);
        $filtros = [
            'status' => in_array($status, $statusValidos, true) ? $status : null,
            'tipo' => in_array($tipo, $tiposValidos, true) ? $tipo : null,
            'q' => mb_substr(trim((string) $this->input->get('q', true)), 0, 80),
            'de' => $dataValida($this->input->get('de', true)),
            'ate' => $dataValida($this->input->get('ate', true)),
        ];
        $porPagina = (int) $this->data['configuration']['per_page'] ?: 20;
        $inicio = (int) $this->uri->segment(3);
        $total = $this->nfe_model->countNotas($filtros);

        $this->data['menuNfe'] = 'Notas Fiscais';
        $this->data['filtros'] = $filtros;
        $this->data['total'] = $total;
        $this->data['paginacao'] = $this->paginacao(site_url('nfe/gerenciar'), $total, $inicio, null, array_filter($filtros, static fn ($v) => (string) $v !== ''));
        $this->data['contagemTipos'] = $this->nfe_model->contarNotasPorTipo($filtros);
        $this->data['results'] = $this->nfe_model->getNotas($porPagina, $inicio, $filtros);
        $this->data['configNfe'] = $this->nfe_model->getConfig();
        $this->data['pode'] = [
            'configurar' => $this->permite('cNfe'),
            'emitir' => $this->permite('eNfe'),
            'cancelar' => $this->permite('dNfe'),
        ];
        $this->data['view'] = 'nfe/gerenciar';

        return $this->layout();
    }

    /**
     * Tela de configurações fiscais (certificado, séries, ambiente)
     */
    public function configuracoes()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cNfe')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar o módulo fiscal.');
            redirect(base_url());
        }

        $this->load->library('form_validation');
        $this->data['custom_error'] = '';

        if ($this->input->post()) {
            $this->form_validation->set_rules('ambiente', 'Ambiente', 'required|in_list[1,2]');
            $this->form_validation->set_rules('serie_nfe', 'Série NF-e', 'required|trim|max_length[3]');
            $this->form_validation->set_rules('proximo_numero_nfe', 'Próximo número NF-e', 'required|is_natural_no_zero');
            $this->form_validation->set_rules('serie_dps', 'Série DPS', 'required|trim|max_length[5]');
            $this->form_validation->set_rules('proximo_numero_dps', 'Próximo número DPS', 'required|is_natural_no_zero');
            $this->form_validation->set_rules('codigo_municipio', 'Código IBGE do município', 'required|trim|exact_length[7]|numeric');
            $this->form_validation->set_rules('csosn_padrao', 'CSOSN padrão', 'required|trim|exact_length[3]');
            $this->form_validation->set_rules('cfop_padrao', 'CFOP padrão', 'required|trim|exact_length[4]');
            $this->form_validation->set_rules('op_simp_nac', 'Situação no Simples', 'required|in_list[1,2,3]');
            $this->form_validation->set_rules('aliquota_iss', 'Alíquota ISS', 'trim|numeric');

            if ($this->form_validation->run() == true) {
                try {
                    $data = [
                        'ambiente' => $this->input->post('ambiente'),
                        'serie_nfe' => $this->input->post('serie_nfe'),
                        'proximo_numero_nfe' => $this->input->post('proximo_numero_nfe'),
                        'serie_dps' => $this->input->post('serie_dps'),
                        'proximo_numero_dps' => $this->input->post('proximo_numero_dps'),
                        'codigo_municipio' => $this->input->post('codigo_municipio'),
                        'csosn_padrao' => $this->input->post('csosn_padrao'),
                        'cfop_padrao' => $this->input->post('cfop_padrao'),
                        'op_simp_nac' => $this->input->post('op_simp_nac'),
                        'reg_esp_trib' => $this->input->post('reg_esp_trib') ?: 0,
                        'inscricao_municipal' => $this->input->post('inscricao_municipal'),
                        'aliquota_iss' => $this->input->post('aliquota_iss') ?: 0,
                        'tp_ret_issqn' => $this->input->post('tp_ret_issqn') ?: 1,
                    ];

                    // upload do certificado A1 (opcional: só quando troca)
                    if (!empty($_FILES['certificado']['name'])) {
                        if ($_FILES['certificado']['error'] !== UPLOAD_ERR_OK) {
                            throw new Exception('Falha no upload do certificado (código ' . $_FILES['certificado']['error'] . ')');
                        }
                        $data['certificado_path'] = CertificadoHelper::salvarPfx(
                            $_FILES['certificado']['tmp_name'],
                            $_FILES['certificado']['name']
                        );
                    }

                    // senha só é regravada quando preenchida
                    $senha = $this->input->post('senha_certificado');
                    if ($senha !== null && $senha !== '') {
                        $data['senha_certificado'] = CertificadoHelper::criptografar($senha);
                    }

                    // Códigos de tributação padrão (usados na emissão automática e
                    // como sugestão no wizard). Guardado por field_exists p/ não
                    // quebrar antes da migration.
                    if ($this->db->field_exists('ctribnac_padrao', 'configuracoes_nfe')) {
                        $nacPad = preg_replace('/\D/', '', (string) $this->input->post('ctribnac_padrao'));
                        $munPad = preg_replace('/\D/', '', (string) $this->input->post('ctribmun_padrao'));
                        $data['ctribnac_padrao'] = strlen($nacPad) === 6 ? $nacPad : '010701';
                        $data['ctribmun_padrao'] = $munPad !== '' ? $munPad : '100';
                    }

                    // NFC-e (PDV): série, numeração e CSC — só depois da migration do PDV.
                    if ($this->db->field_exists('serie_nfce', 'configuracoes_nfe')) {
                        $data['serie_nfce'] = max(1, (int) $this->input->post('serie_nfce'));
                        $data['proximo_numero_nfce'] = max(1, (int) $this->input->post('proximo_numero_nfce'));
                        $data['csc_id'] = trim((string) $this->input->post('csc_id')) ?: null;
                        $data['csc'] = trim((string) $this->input->post('csc')) ?: null;
                    }

                    // Reforma Tributária (IBS/CBS) — checkbox mestre + parâmetros.
                    // Guardado por field_exists p/ não quebrar antes da migration.
                    if ($this->db->field_exists('reforma_ativa', 'configuracoes_nfe')) {
                        $data['reforma_ativa'] = $this->input->post('reforma_ativa') ? 1 : 0;
                        $data['reforma_cbs'] = (float) str_replace(',', '.', (string) $this->input->post('reforma_cbs'));
                        $data['reforma_ibs_uf'] = (float) str_replace(',', '.', (string) $this->input->post('reforma_ibs_uf'));
                        $data['reforma_ibs_mun'] = (float) str_replace(',', '.', (string) $this->input->post('reforma_ibs_mun'));
                        $cst = preg_replace('/\D/', '', (string) $this->input->post('reforma_cst'));
                        $cct = preg_replace('/\D/', '', (string) $this->input->post('reforma_cclasstrib'));
                        $data['reforma_cst'] = $cst !== '' ? substr(str_pad($cst, 3, '0', STR_PAD_LEFT), 0, 3) : '000';
                        $data['reforma_cclasstrib'] = $cct !== '' ? substr(str_pad($cct, 6, '0', STR_PAD_LEFT), 0, 6) : '000001';
                    }

                    // NFS-e (DPS): indicador da operação e consumidor final do grupo IBSCBS.
                    if ($this->db->field_exists('reforma_cindop', 'configuracoes_nfe')) {
                        $cIndOp = preg_replace('/\D/', '', (string) $this->input->post('reforma_cindop'));
                        $data['reforma_cindop'] = strlen($cIndOp) === 6 ? $cIndOp : null;
                        $data['reforma_indfinal'] = $this->input->post('reforma_indfinal') ? 1 : 0;
                    }

                    // IVA-T17: regime normal (ICMS e PIS/COFINS). Guardado por field_exists.
                    if ($this->db->field_exists('icms_cst_padrao', 'configuracoes_nfe')) {
                        $cstIcms = (string) $this->input->post('icms_cst_padrao');
                        $data['icms_cst_padrao'] = in_array($cstIcms, ['00', '40', '41', '50', '60'], true) ? $cstIcms : '00';
                        foreach (['icms_aliquota_interna', 'icms_aliquota_interestadual'] as $campoAliq) {
                            $data[$campoAliq] = max(0, min(100, (float) str_replace(',', '.', (string) $this->input->post($campoAliq))));
                        }
                        $data['pis_cofins_regime'] = $this->input->post('pis_cofins_regime') === 'nao_cumulativo' ? 'nao_cumulativo' : 'cumulativo';
                        $cstPc = preg_replace('/\D/', '', (string) $this->input->post('pis_cofins_cst'));
                        $data['pis_cofins_cst'] = $cstPc !== '' ? str_pad(substr($cstPc, 0, 2), 2, '0', STR_PAD_LEFT) : '01';
                    }

                    // % efetivo do DAS (Simples) — usado na cobrança. Guardado por field_exists.
                    if ($this->db->field_exists('simples_aliquota_efetiva', 'configuracoes_nfe')) {
                        $aliq = (float) str_replace(',', '.', (string) $this->input->post('simples_aliquota_efetiva'));
                        $data['simples_aliquota_efetiva'] = max(0, min(100, $aliq));
                    }

                    // IVA-T9: opcao semestral IBS/CBS (DAS x regular) para MEI/Simples
                    if ($this->db->table_exists('simples_opcao_ibscbs')) {
                        $this->load->model('simples_opcao_model');
                        foreach ((array) $this->input->post('opcao_ibscbs') as $chave => $regime) {
                            if (preg_match('/^(20\d\d)-([12])$/', (string) $chave, $m)) {
                                $this->simples_opcao_model->salvar((int) $m[1], (int) $m[2], (string) $regime);
                            }
                        }
                    }

                    $this->nfe_model->saveConfig($data);

                    // valida o certificado imediatamente para dar retorno claro ao usuário
                    $config = $this->nfe_model->getConfig();
                    if (!empty($config->certificado_path) && !empty($config->senha_certificado)) {
                        $cert = CertificadoHelper::carregar($config->certificado_path, $config->senha_certificado);
                        $this->session->set_flashdata(
                            'success',
                            'Configurações salvas. Certificado válido até ' . $cert->getValidTo()->format('d/m/Y') . '.'
                        );
                    } else {
                        $this->session->set_flashdata('success', 'Configurações salvas. Envie o certificado A1 e a senha para concluir.');
                    }

                    redirect('nfe/configuracoes');
                } catch (Exception $e) {
                    $this->data['custom_error'] = $e->getMessage();
                }
            } else {
                $this->data['custom_error'] = implode(' ', $this->form_validation->error_array());
            }
        }

        $this->load->helper('tributacao');
        $this->data['menuNfe'] = 'Notas Fiscais';
        $this->data['configNfe'] = $this->nfe_model->getConfig();
        $this->data['emitente'] = $this->mapos_model->getEmitente();
        $this->load->model('simples_opcao_model');
        $this->data['opcoesIbscbs'] = $this->simples_opcao_model->listar();
        $this->data['opcaoTabelaOk'] = $this->db->table_exists('simples_opcao_ibscbs');
        $this->load->model('tributos_parametros_model');
        $this->data['parametrosAno'] = $this->tributos_parametros_model->doAno((int) date('Y'));
        $this->data['view'] = 'nfe/configuracoes';

        return $this->layout();
    }

    /**
     * Testa o certificado configurado, passo a passo. Chamada via AJAX, retorna JSON.
     * Checa: leitura + senha, validade, assinatura (OpenSSL) e comunicação com a SEFAZ.
     */
    public function testarCertificado()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cNfe')) {
            return $this->jsonResponse(false, 'Sem permissão.');
        }

        $config = $this->nfe_model->getConfig();
        $emitente = $this->mapos_model->getEmitente();
        $checks = [];

        // 1) Certificado + senha + validade + assinatura (CertificadoHelper::carregar
        //    já faz readPfx, checa expiração e faz um teste de assinatura SHA1).
        try {
            $service = new NfeService($config, $emitente);
            $dados = $service->dadosCertificado();

            $checks[] = ['ok' => true, 'titulo' => 'Certificado e senha', 'detalhe' => 'Arquivo lido e senha correta.' . ($dados['titular'] ? ' Titular: ' . $dados['titular'] . '.' : '')];
            $checks[] = ['ok' => true, 'titulo' => 'Validade', 'detalhe' => 'Válido de ' . $dados['valido_de'] . ' até ' . $dados['validade'] . '.'];

            // Testa o caminho REAL de assinatura da NF-e (assinador interno RSA-SHA1,
            // que contorna o bloqueio de SHA1 do servidor).
            $material = \Libraries\Fiscal\CertificadoHelper::lerChaveECert($config->certificado_path, $config->senha_certificado);
            $xmlTeste = '<teste xmlns="http://teste"><infTeste Id="TESTE1">ok</infTeste></teste>';
            \Libraries\Fiscal\Signer::sign($xmlTeste, 'infTeste', $material['pkey'], $material['cert']);
            $checks[] = ['ok' => true, 'titulo' => 'Assinatura RSA-SHA1 (assinador interno)', 'detalhe' => 'Assinatura de teste gerada com sucesso — contorna o bloqueio de SHA1 do servidor.'];
        } catch (\Throwable $e) {
            $checks[] = ['ok' => false, 'titulo' => 'Certificado', 'detalhe' => $this->traduzErroFiscal($e)];

            return $this->jsonResponse(false, 'O certificado NÃO passou no teste. Veja os detalhes abaixo.', ['checks' => $checks]);
        }

        // 2) Comunicação real com a SEFAZ (status do serviço). Best-effort:
        //    se falhar (rede/lib/UF), reporta como aviso sem reprovar o certificado.
        try {
            $service = new NfeService($config, $emitente);
            $status = $service->statusSefaz();
            $emOperacao = $status['cstat'] === '107';
            $checks[] = [
                'ok' => $emOperacao ? true : null,
                'titulo' => 'Comunicação com a SEFAZ (' . ($config->ambiente == 2 ? 'Homologação' : 'Produção') . ')',
                'detalhe' => '[' . $status['cstat'] . '] ' . $status['motivo'] . ($emOperacao ? '' : ' (o certificado comunicou; a SEFAZ pode estar fora do ar no momento)'),
            ];
        } catch (\Throwable $e) {
            $checks[] = ['ok' => null, 'titulo' => 'Comunicação com a SEFAZ', 'detalhe' => 'Não foi possível testar agora: ' . $e->getMessage()];
        }

        return $this->jsonResponse(true, 'Certificado válido e pronto para assinar.', ['checks' => $checks]);
    }

    /**
     * Salva apenas o certificado (.pfx) e a senha, via AJAX, sem exigir os
     * demais campos da configuração. Depois o usuário roda "Testar Certificado".
     */
    public function salvarCertificado()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'cNfe')) {
            return $this->jsonResponse(false, 'Sem permissão para configurar o módulo fiscal.');
        }

        try {
            $data = [];

            if (!empty($_FILES['certificado']['name'])) {
                if ($_FILES['certificado']['error'] !== UPLOAD_ERR_OK) {
                    return $this->jsonResponse(false, 'Falha no upload do certificado (código ' . $_FILES['certificado']['error'] . ').');
                }
                $data['certificado_path'] = CertificadoHelper::salvarPfx(
                    $_FILES['certificado']['tmp_name'],
                    $_FILES['certificado']['name']
                );
            }

            $senha = $this->input->post('senha_certificado');
            if ($senha !== null && $senha !== '') {
                $data['senha_certificado'] = CertificadoHelper::criptografar($senha);
            }

            if (empty($data)) {
                return $this->jsonResponse(false, 'Selecione o arquivo do certificado (.pfx) e/ou informe a senha.');
            }

            $this->nfe_model->saveConfig($data);

            return $this->jsonResponse(true, 'Certificado e senha salvos com sucesso. Agora clique em "Testar Certificado".');
        } catch (\Throwable $e) {
            return $this->jsonResponse(false, $this->traduzErroFiscal($e));
        }
    }

    /**
     * Transmite a NF-e (modelo 55) de uma venda. Chamada via AJAX, retorna JSON.
     */
    public function emitirNfe($idVenda = null)
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eNfe')) {
            return $this->jsonResponse(false, 'Você não tem permissão para emitir notas fiscais.');
        }
        if (!$idVenda || !is_numeric($idVenda)) {
            return $this->jsonResponse(false, 'Venda inválida.');
        }

        $this->load->model('vendas_model');

        $venda = $this->vendas_model->getById($idVenda);
        if (!$venda) {
            return $this->jsonResponse(false, 'Venda não encontrada.');
        }

        $notaExistente = $this->nfe_model->getNotaAtiva('nfe', 'vendas_id', $idVenda);
        if ($notaExistente) {
            return $this->jsonResponse(false, "Esta venda já possui a NF-e nº {$notaExistente->numero} ({$notaExistente->status}). Cancele-a antes de emitir outra.");
        }

        $itens = $this->vendas_model->getProdutos($idVenda);

        return $this->processarNfe(
            $venda,
            $itens,
            ['vendas_id' => $idVenda],
            (float) ($venda->valorTotal ?? 0),
            "venda {$idVenda}",
            ['info_complementar' => (string) $this->input->post('info_complementar')]
        );
    }

    /**
     * Transmite a NFC-e (modelo 65) de uma venda (normalmente do PDV). Chamada via AJAX, retorna JSON.
     * Usa as formas de pagamento e o troco registrados no caixa e o CPF/CNPJ informado na venda.
     */
    public function emitirNfce($idVenda = null)
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eNfe')) {
            return $this->jsonResponse(false, 'Você não tem permissão para emitir notas fiscais.');
        }
        if (!$idVenda || !is_numeric($idVenda)) {
            return $this->jsonResponse(false, 'Venda inválida.');
        }
        $config = $this->nfe_model->getConfig();
        if (! $config || empty($config->csc) || empty($config->csc_id)) {
            return $this->jsonResponse(false, 'Cadastre o CSC e o ID do CSC da NFC-e em Notas Fiscais > Configurações (são fornecidos pela SEFAZ do estado).');
        }

        $this->load->model('vendas_model');
        $venda = $this->vendas_model->getById($idVenda);
        if (!$venda) {
            return $this->jsonResponse(false, 'Venda não encontrada.');
        }
        foreach (['nfce', 'nfe'] as $tipo) {
            $existente = $this->nfe_model->getNotaAtiva($tipo, 'vendas_id', $idVenda);
            if ($existente) {
                return $this->jsonResponse(false, 'Esta venda já possui a ' . strtoupper($tipo) . " nº {$existente->numero} ({$existente->status}).");
            }
        }

        $this->load->model('caixa_model');
        $pagamentos = $this->db->table_exists('caixa_movimentos') ? $this->caixa_model->pagamentosDaVenda($idVenda) : ['pagamentos' => [], 'troco' => 0];
        $cpf = preg_match('/CPF na nota:\s*(\d{11,14})/', (string) ($venda->observacoes ?? ''), $m) ? $m[1] : '';

        return $this->processarNfe(
            $venda,
            $this->vendas_model->getProdutos($idVenda),
            ['vendas_id' => $idVenda],
            (float) ($venda->valorTotal ?? 0) - (float) ($venda->desconto ?? 0),
            "venda {$idVenda}",
            ['pagamentos' => $pagamentos['pagamentos'], 'troco' => $pagamentos['troco'], 'cpf' => $cpf],
            65
        );
    }

    /**
     * Transmite a NF-e (modelo 55) dos PRODUTOS de uma OS. Chamada via AJAX, retorna JSON.
     * (Os serviços da OS são faturados separadamente via NFS-e.)
     */
    public function emitirNfeOs($idOs = null)
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eNfe')) {
            return $this->jsonResponse(false, 'Você não tem permissão para emitir notas fiscais.');
        }
        if (!$idOs || !is_numeric($idOs)) {
            return $this->jsonResponse(false, 'OS inválida.');
        }

        $this->load->model('os_model');

        $os = $this->os_model->getById($idOs);
        if (!$os) {
            return $this->jsonResponse(false, 'OS não encontrada.');
        }

        $this->load->helper('cobranca');
        [$parte, $anterior, $existente] = $this->parteDaNota('nfe', $idOs, (int) $this->input->post('metade') === 1);
        if ($parte === null) {
            return $this->jsonResponse(false, "Esta OS já possui a NF-e nº {$existente->numero} ({$existente->status}). Cancele-a antes de emitir outra.");
        }

        $itens = $this->os_model->getProdutos($idOs);
        if (empty($itens)) {
            return $this->jsonResponse(false, 'Esta OS não possui produtos para emitir NF-e. Para os serviços, use "Emitir NFS-e".');
        }

        $valorTotal = 0.0;
        foreach ($itens as $item) {
            $valorTotal += (float) $item->quantidade * (float) $item->preco;
        }

        $nfses = $this->nfe_model->getNotasAtivas('nfse', 'os_id', $idOs);
        if ($nfses) {
            $servicos = 0.0;
            foreach ($this->os_model->getServicos($idOs) as $s) {
                $servicos += ((float) $s->quantidade ?: 1) * (float) ($s->preco ?: $s->precoVenda);
            }
            // Com só a 1ª metade da NFS-e emitida, o limite é metade dos serviços.
            if (count($nfses) === 1 && cobranca_nota_parte($nfses[0]) === 1) {
                $servicos = $servicos / 2;
            }
            $nfse = $nfses[0];
            if (array_sum(array_column($nfses, 'valor_total')) > $servicos + 0.02) {
                return $this->jsonResponse(false, "Os produtos desta OS já estão na NFS-e nº {$nfse->numero}. Emitir a NF-e cobraria imposto em dobro.");
            }
        }

        $info = (string) $this->input->post('info_complementar');
        $desconto = max(0.0, min((float) ($os->desconto ?? 0), $valorTotal));
        if ($parte > 0) {
            $cents = cobranca_parte_cents((int) round($valorTotal * 100), $parte, $anterior ? (int) round((float) $anterior->valor_total * 100) : null);
            if ($cents <= 0) {
                return $this->jsonResponse(false, 'Não há saldo para a 2ª nota: confira os itens da OS.');
            }
            $itens = cobranca_escalar_itens($itens, $cents);
            $valorTotal = $cents / 100;
            $desconto = cobranca_parte_cents((int) round($desconto * 100), $parte) / 100;
            $os = clone $os;
            $os->desconto = $desconto;
            $info = trim(cobranca_texto_parte($parte) . ' ' . $info);
        }

        $pedido = $this->pedidoDeCobranca($anterior);
        if ($pedido) {
            $valorNota = $valorTotal - $desconto;
            $motivo = $this->impedimentoDaCobranca($os, round($valorNota, 2), 0.0, $pedido);
            if ($motivo !== null) {
                return $this->jsonResponse(false, $motivo);
            }
        }

        return $this->processarNfe(
            $os,
            $itens,
            ['os_id' => $idOs],
            round($valorTotal, 2),
            "OS {$idOs}",
            ['info_complementar' => $info, 'cobranca' => $pedido]
        );
    }

    /**
     * Qual parte a próxima nota é: 0 inteira, 1 os 50% de agora, 2 o saldo;
     * null quando já há nota e não cabe outra.
     *
     * @return array{0: ?int, 1: ?object, 2: ?object} parte, 1ª metade (se parte 2), nota que impede
     */
    private function parteDaNota(string $tipo, $idOs, bool $metade): array
    {
        $this->load->helper('cobranca');
        $ativas = $this->nfe_model->getNotasAtivas($tipo, 'os_id', $idOs);
        if (! $ativas) {
            return [$metade ? 1 : 0, null, null];
        }
        if (count($ativas) === 1 && $ativas[0]->status === 'autorizada' && cobranca_nota_parte($ativas[0]) === 1) {
            return [2, $ativas[0], null];
        }

        return [null, null, end($ativas)];
    }

    /** "Cobrar a prazo" marcado no assistente: parcelas de 30 em 30 dias. */
    private function pedidoDeCobranca(?object $primeiraMetade = null): ?array
    {
        if ((int) $this->input->post('cobrar_prazo') !== 1) {
            return null;
        }
        $this->load->helper('cobranca');

        return [
            'parcelas' => max(1, min(12, (int) $this->input->post('parcelas'))),
            'base' => $primeiraMetade ? cobranca_base_segunda((string) $primeiraMetade->data_emissao, date('Y-m-d')) : date('Y-m-d'),
        ];
    }

    private function impedimentoDaCobranca(object $os, float $valorNota, float $iss, array $pedido): ?string
    {
        $permissao = $this->session->userdata('permissao');
        if (! $this->permission->checkPermission($permissao, 'aLancamento') || ! $this->permission->checkPermission($permissao, 'aCobranca')) {
            return 'Você não tem permissão para lançar ou gerar cobrança.';
        }
        $this->load->model('obras_model');
        $this->load->library('projeto_sync');
        if (! Projeto_sync::podeFaturarOsSozinha($this->obras_model->getVinculoDaOs((int) $os->idOs))) {
            return 'Esta OS é cobrada pela medição do projeto. Desmarque "Cobrar a prazo".';
        }
        $this->load->model('cobranca_nota_model');

        return $this->cobranca_nota_model->impedimento($os, (float) $this->os_model->totais($os)['total'], $valorNota, $iss, $pedido);
    }

    /**
     * Depois da nota autorizada: contas a receber e um boleto Cora por
     * parcela. Nunca lança exceção: a nota já existe, então o que falhar vira
     * aviso na mensagem.
     *
     * @param list<array{cents: int, vencimento: string}> $parcelas valor bruto de cada uma
     */
    private function cobrarNota(object $os, int $idNota, string $rotulo, array $parcelas, float $iss, int $ambiente): string
    {
        try {
            $this->load->helper('cobranca');
            $this->load->library('Gateways/Cora', null, 'PaymentGateway');
            if ($ambiente === 2 && $this->PaymentGateway->emProducao()) {
                return ' Nota de homologação: nada foi lançado nem cobrado (a Cora está em produção).';
            }

            // O ISS retido não vai no boleto: sai de cada parcela na proporção dela.
            $issPartes = cobranca_ratear_centavos(array_column($parcelas, 'cents'), (int) round($iss * 100));
            foreach ($issPartes as $i => $parte) {
                $parcelas[$i]['iss'] = $parte;
            }

            $this->load->model('cobranca_nota_model');
            $usuario = (int) $this->session->userdata('id_admin') ?: null;
            if (! $this->cobranca_nota_model->lancar($os, (float) $this->os_model->totais($os)['total'], $parcelas, $rotulo, $usuario)) {
                return ' ATENÇÃO: não foi possível lançar no financeiro. Lance e gere os boletos manualmente.';
            }
        } catch (\Throwable $e) {
            log_message('error', 'Cobrança da nota: ' . $e->getMessage());

            return ' ATENÇÃO: a cobrança não foi criada (' . $e->getMessage() . ').';
        }

        $mensagem = ' ' . count($parcelas) . ' parcela(s) em contas a receber.';

        try {
            $plano = [];
            foreach ($parcelas as $i => $p) {
                $plano[] = ['cents' => $p['cents'] - $p['iss'], 'vencimento' => $p['vencimento'], 'iss' => $p['iss'] / 100, 'parcela' => $i + 1, 'de' => count($parcelas)];
            }
            $this->PaymentGateway->gerarBoletoParaNota($idNota, ['plano' => $plano]);

            return $mensagem . ' Boletos gerados na Cora.';
        } catch (\Throwable $e) {
            log_message('error', 'Boletos da nota: ' . $e->getMessage());

            return $mensagem . ' ATENÇÃO: os boletos não foram todos gerados (' . $e->getMessage() . '). Confira a aba de notas.';
        }
    }

    /**
     * Núcleo comum de emissão de NF-e (produtos), usado por Vendas e OS.
     * $origem  = objeto com dados do cliente/documento (getById de venda ou OS)
     * $vinculo = ['vendas_id' => X] ou ['os_id' => Y]
     */
    private function processarNfe($origem, array $itens, array $vinculo, float $valorTotal, string $rotuloLog, array $opcoes = [], int $modelo = 55)
    {
        $nfce = $modelo === 65;
        $tipoNota = $nfce ? 'nfce' : 'nfe';
        $rotulo = $nfce ? 'NFC-e' : 'NF-e';
        $config = $this->nfe_model->getConfig();
        $emitente = $this->mapos_model->getEmitente();
        if (!$emitente) {
            return $this->jsonResponse(false, 'Emitente não cadastrado. Configure em Configurações > Emitente.');
        }

        $idNota = null;
        try {
            $service = new NfeService($config, $emitente);
            if ($nfce) {
                $service = $service->comoNfce();
            }
            $serie = $nfce ? ($config->serie_nfce ?? 1) : $config->serie_nfe;

            // Reaproveita o número de uma nota rejeitada/erro da mesma origem
            // (retransmissão após correção), em vez de queimar um número novo.
            $campo = array_key_first($vinculo);
            $reaproveitar = $this->nfe_model->getNotaReaproveitavel($tipoNota, $campo, $vinculo[$campo]);
            if ($reaproveitar) {
                $numero = (int) $reaproveitar->numero;
                $idNota = $reaproveitar->idNota;
                $this->nfe_model->updateNota($idNota, [
                    'status' => 'pendente',
                    'motivo' => null,
                    'chave' => null,
                    'protocolo' => null,
                    'xml_path' => null,
                    'xml' => null,
                    'serie' => $serie,
                    'valor_total' => $valorTotal,
                    'ambiente' => $config->ambiente,
                    'data_emissao' => date('Y-m-d H:i:s'),
                    'usuarios_id' => $this->session->userdata('id_admin'),
                ]);
            } else {
                $numero = $this->nfe_model->reservarNumero($nfce ? 'proximo_numero_nfce' : 'proximo_numero_nfe');
                $idNota = $this->nfe_model->addNota(array_merge([
                    'tipo' => $tipoNota,
                    'numero' => $numero,
                    'serie' => $serie,
                    'status' => 'pendente',
                    'ambiente' => $config->ambiente,
                    'valor_total' => $valorTotal,
                    'data_emissao' => date('Y-m-d H:i:s'),
                    'usuarios_id' => $this->session->userdata('id_admin'),
                ], $vinculo));
            }

            $resultado = $service->emitir($origem, $itens, $numero, $opcoes);

            if (!$resultado['sucesso']) {
                $this->nfe_model->updateNota($idNota, [
                    'status' => 'rejeitada',
                    'chave' => $resultado['chave'],
                    'motivo' => "[{$resultado['cstat']}] {$resultado['motivo']}",
                ]);

                return $this->jsonResponse(false, "{$rotulo} rejeitada pela SEFAZ: [{$resultado['cstat']}] {$resultado['motivo']}");
            }

            $xmlConteudo = ! empty($resultado['xml']) ? $resultado['xml'] : null;
            $xmlPath = $xmlConteudo
                ? CertificadoHelper::salvarXml("{$tipoNota}_{$resultado['chave']}.xml", $xmlConteudo)
                : null;

            $this->nfe_model->updateNota($idNota, [
                'status' => 'autorizada',
                'chave' => $resultado['chave'],
                'protocolo' => $resultado['protocolo'],
                'motivo' => "[{$resultado['cstat']}] {$resultado['motivo']}",
                'xml_path' => $xmlPath,
                'xml' => $xmlConteudo,
                'data_autorizacao' => date('Y-m-d H:i:s'),
            ]);

            log_info("Emitiu {$rotulo} nº {$numero} (chave {$resultado['chave']}) da {$rotuloLog}");

            $cobranca = '';
            if (! empty($opcoes['cobranca'])) {
                // Vale o que está no XML autorizado.
                $this->load->helper('danfe');
                $parcelas = nfe_duplicatas((string) $xmlConteudo);
                $cobranca = $parcelas
                    ? $this->cobrarNota($origem, (int) $idNota, cobranca_rotulo_nota('nfe', $numero), $parcelas, 0.0, (int) $config->ambiente)
                    : ' ATENÇÃO: XML sem duplicatas, a cobrança não foi criada.';
            }

            return $this->jsonResponse(true, "{$rotulo} nº {$numero} autorizada com sucesso!" . $cobranca, [
                'idNota' => $idNota,
                'chave' => $resultado['chave'],
                'protocolo' => $resultado['protocolo'],
                'urlXml' => site_url("nfe/xml/{$idNota}"),
                'urlDanfe' => site_url("nfe/danfe/{$idNota}"),
            ]);
        } catch (\Throwable $e) {
            $tecnico = $e->getMessage();
            if ($idNota) {
                $this->nfe_model->updateNota($idNota, ['status' => 'erro', 'motivo' => $tecnico]);
            }
            log_message('error', 'Falha na emissão fiscal: ' . $tecnico);

            return $this->jsonResponse(false, $this->traduzErroFiscal($e));
        }
    }

    /**
     * Transmite a NFS-e (Padrão Nacional) de uma OS. Chamada via AJAX, retorna JSON.
     */
    public function emitirNfse($idOs = null)
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eNfe')) {
            return $this->jsonResponse(false, 'Você não tem permissão para emitir notas fiscais.');
        }
        if (!$idOs || !is_numeric($idOs)) {
            return $this->jsonResponse(false, 'OS inválida.');
        }

        $this->load->model('os_model');

        $os = $this->os_model->getById($idOs);
        if (!$os) {
            return $this->jsonResponse(false, 'OS não encontrada.');
        }

        [$parte, $anterior, $existente] = $this->parteDaNota('nfse', $idOs, (int) $this->input->post('metade') === 1);
        if ($parte === null) {
            return $this->jsonResponse(false, "Esta OS já possui a NFS-e nº {$existente->numero} ({$existente->status}). Cancele-a antes de emitir outra.");
        }

        $config = $this->nfe_model->getConfig();
        $emitente = $this->mapos_model->getEmitente();
        if (!$emitente) {
            return $this->jsonResponse(false, 'Emitente não cadastrado. Configure em Configurações > Emitente.');
        }

        $idNota = null;
        try {
            $servicos = $this->os_model->getServicos($idOs);

            // Opção do wizard: incluir os produtos da OS na NFS-e, emitindo uma
            // única nota de serviço com o valor total da OS (serviços + produtos).
            // Cada produto entra como um "item" da nota (sem código de serviço —
            // herda o cTribNac dos serviços/padrão configurado).
            $incluirProdutos = (int) $this->input->post('incluir_produtos') === 1;
            if ($incluirProdutos && ($nfe = $this->nfe_model->getNotaAtiva('nfe', 'os_id', $idOs))) {
                return $this->jsonResponse(false, "Os produtos desta OS já estão na NF-e nº {$nfe->numero}. Emita a NFS-e só com os serviços.");
            }
            if ($incluirProdutos) {
                foreach ($this->os_model->getProdutos($idOs) as $p) {
                    $item = new stdClass();
                    $item->nome = $p->descricao;
                    $item->descricao = '';
                    $item->quantidade = (float) $p->quantidade;
                    $item->preco = (float) $p->preco;
                    $item->codigo_servico_municipio = null;
                    $item->codigo_tributacao_municipal = null;
                    $servicos[] = $item;
                }
            }

            $service = new NfseService($config, $emitente);

            $valorTotal = 0.0;
            foreach ($servicos as $s) {
                $valorTotal += ((float) ($s->quantidade ?? 1) ?: 1) * (float) ($s->preco ?? $s->precoVenda);
            }

            $info = (string) $this->input->post('info_complementar');
            if ($parte > 0) {
                $cents = cobranca_parte_cents((int) round($valorTotal * 100), $parte, $anterior ? (int) round((float) $anterior->valor_total * 100) : null);
                if ($cents <= 0) {
                    return $this->jsonResponse(false, 'Não há saldo para a 2ª nota: confira os itens da OS.');
                }
                $servicos = cobranca_escalar_itens($servicos, $cents);
                $valorTotal = $cents / 100;
                $info = trim(cobranca_texto_parte($parte) . ' ' . $info);
            }

            $pedido = $this->pedidoDeCobranca($anterior);
            $issRetido = 0.0;
            if ($pedido) {
                if ((int) $this->input->post('tp_ret_issqn') === 2) {
                    $aliquota = (float) str_replace(',', '.', (string) $this->input->post('aliquota_iss'));
                    $issRetido = round($valorTotal * $aliquota / 100, 2);
                }
                $motivo = $this->impedimentoDaCobranca($os, round($valorTotal, 2), $issRetido, $pedido);
                if ($motivo !== null) {
                    return $this->jsonResponse(false, $motivo);
                }
            }

            // Reaproveita o número de uma DPS rejeitada/erro da mesma OS
            // (retransmissão após correção), em vez de queimar um número novo.
            $reaproveitar = $this->nfe_model->getNotaReaproveitavel('nfse', 'os_id', $idOs);
            if ($reaproveitar) {
                $numero = (int) $reaproveitar->numero;
                $idNota = $reaproveitar->idNota;
                $this->nfe_model->updateNota($idNota, [
                    'status' => 'pendente',
                    'motivo' => null,
                    'chave' => null,
                    'xml_path' => null,
                    'xml' => null,
                    'valor_total' => round($valorTotal, 2),
                    'ambiente' => $config->ambiente,
                    'data_emissao' => date('Y-m-d H:i:s'),
                    'usuarios_id' => $this->session->userdata('id_admin'),
                ]);
            } else {
                $numero = $this->nfe_model->reservarNumero('proximo_numero_dps');
                $idNota = $this->nfe_model->addNota([
                    'tipo' => 'nfse',
                    'os_id' => $idOs,
                    'numero' => $numero,
                    'serie' => $config->serie_dps,
                    'status' => 'pendente',
                    'ambiente' => $config->ambiente,
                    'valor_total' => round($valorTotal, 2),
                    'data_emissao' => date('Y-m-d H:i:s'),
                    'usuarios_id' => $this->session->userdata('id_admin'),
                ]);
            }

            $opcoes = [
                'info_complementar' => $info,
                'ctribnac' => (string) $this->input->post('ctribnac'),
                'ctribmun' => (string) $this->input->post('ctribmun'),
                'desc_servico' => (string) $this->input->post('desc_servico'),
                'tp_ret_issqn' => (string) $this->input->post('tp_ret_issqn'),
                'aliquota_iss' => (string) $this->input->post('aliquota_iss'),
            ];
            $resultado = $service->emitir($os, $servicos, $numero, $opcoes);

            if (!$resultado['sucesso']) {
                $this->nfe_model->updateNota($idNota, [
                    'status' => 'rejeitada',
                    'motivo' => $resultado['motivo'],
                ]);

                return $this->jsonResponse(false, 'NFS-e rejeitada pelo Sefin Nacional: ' . $resultado['motivo'], [
                    'detalhe' => $resultado['motivo_detalhe'] ?? null,
                ]);
            }

            $xmlConteudo = ! empty($resultado['xml']) ? $resultado['xml'] : null;
            $xmlPath = $xmlConteudo
                ? CertificadoHelper::salvarXml("nfse_dps{$numero}_" . date('YmdHis') . '.xml', $xmlConteudo)
                : null;

            $this->nfe_model->updateNota($idNota, [
                'status' => 'autorizada',
                'chave' => $resultado['chave'],
                'motivo' => $resultado['motivo'],
                'descricao_servico' => $resultado['descricao_servico'] ?? null,
                'xml_path' => $xmlPath,
                'xml' => $xmlConteudo,
                'data_autorizacao' => date('Y-m-d H:i:s'),
            ]);

            log_info("Emitiu NFS-e (DPS nº {$numero}) da OS {$idOs}");

            $this->load->helper('classificacao_fiscal');
            $semCindop = fiscal_aviso_nfse_sem_cindop($servicos, $config);

            $cobranca = '';
            if ($pedido) {
                // Contas a receber pelo valor bruto; o plano é o do valor da nota.
                $parcelas = cobranca_plano((int) round($valorTotal * 100), $pedido['parcelas'], $pedido['base']);
                $cobranca = $this->cobrarNota($os, (int) $idNota, cobranca_rotulo_nota('nfse', $numero), $parcelas, $issRetido, (int) $config->ambiente);
            }

            return $this->jsonResponse(true, "NFS-e gerada com sucesso (DPS nº {$numero})!" . $cobranca . ($semCindop !== null ? ' ' . $semCindop : ''), [
                'idNota' => $idNota,
                'chave' => $resultado['chave'],
                'urlXml' => $xmlPath ? site_url("nfe/xml/{$idNota}") : null,
                'urlDanfe' => site_url("nfe/danfe/{$idNota}"),
            ]);
        } catch (\Throwable $e) {
            $tecnico = $e->getMessage();
            if ($idNota) {
                $this->nfe_model->updateNota($idNota, ['status' => 'erro', 'motivo' => $tecnico]);
            }
            log_message('error', 'Falha na emissão fiscal: ' . $tecnico);

            return $this->jsonResponse(false, $this->traduzErroFiscal($e));
        }
    }

    /**
     * Substitui uma NFS-e autorizada por uma nova (grupo subst do Padrão Nacional).
     * A original fica com status "substituida"; a nova referencia a chave dela.
     * POST: cMotivo, xMotivo (e info_complementar opcional). Retorna JSON.
     */
    public function substituirNfse($idNotaOriginal = null)
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eNfe')) {
            return $this->jsonResponse(false, 'Você não tem permissão para emitir notas fiscais.');
        }

        $original = $this->nfe_model->getNotaById($idNotaOriginal);
        if (!$original || $original->tipo !== 'nfse') {
            return $this->jsonResponse(false, 'NFS-e original não encontrada.');
        }
        if ($original->status !== 'autorizada') {
            return $this->jsonResponse(false, 'Só é possível substituir uma NFS-e autorizada.');
        }
        if (empty($original->chave)) {
            return $this->jsonResponse(false, 'A NFS-e original não tem chave de acesso para substituição.');
        }
        if (empty($original->os_id)) {
            return $this->jsonResponse(false, 'A NFS-e original não está vinculada a uma OS.');
        }

        $this->load->helper('cobranca');
        if (cobranca_nota_parte($original) > 0) {
            return $this->jsonResponse(false, 'Nota de 50% não pode ser substituída por aqui (sairia com o valor cheio). Cancele e emita novamente.');
        }

        $cMotivo = preg_replace('/\D/', '', (string) $this->input->post('cMotivo'));
        $xMotivo = trim((string) $this->input->post('xMotivo'));
        if ($cMotivo === '') {
            return $this->jsonResponse(false, 'Informe o motivo da substituição.');
        }
        if ($cMotivo === '99' && mb_strlen($xMotivo) < 15) {
            return $this->jsonResponse(false, 'Para o motivo "Outros" (99), a descrição deve ter no mínimo 15 caracteres.');
        }

        $this->load->model('os_model');
        $os = $this->os_model->getById($original->os_id);
        if (!$os) {
            return $this->jsonResponse(false, 'OS da nota original não encontrada.');
        }

        $config = $this->nfe_model->getConfig();
        $emitente = $this->mapos_model->getEmitente();
        if (!$emitente) {
            return $this->jsonResponse(false, 'Emitente não cadastrado. Configure em Configurações > Emitente.');
        }

        $idNota = null;
        try {
            $servicos = $this->os_model->getServicos($original->os_id);
            $service = new NfseService($config, $emitente);

            $valorTotal = 0.0;
            foreach ($servicos as $s) {
                $valorTotal += ((float) ($s->quantidade ?? 1) ?: 1) * (float) ($s->preco ?? $s->precoVenda);
            }

            $numero = $this->nfe_model->reservarNumero('proximo_numero_dps');
            $idNota = $this->nfe_model->addNota([
                'tipo' => 'nfse',
                'os_id' => $original->os_id,
                'numero' => $numero,
                'serie' => $config->serie_dps,
                'status' => 'pendente',
                'ambiente' => $config->ambiente,
                'valor_total' => round($valorTotal, 2),
                'data_emissao' => date('Y-m-d H:i:s'),
                'usuarios_id' => $this->session->userdata('id_admin'),
                'substitui_nota_id' => $original->idNota,
            ]);

            $opcoes = [
                'info_complementar' => (string) $this->input->post('info_complementar'),
                'subst' => [
                    'chSubstda' => $original->chave,
                    'cMotivo' => $cMotivo,
                    'xMotivo' => $xMotivo,
                ],
            ];
            $resultado = $service->emitir($os, $servicos, $numero, $opcoes);

            if (!$resultado['sucesso']) {
                $this->nfe_model->updateNota($idNota, ['status' => 'rejeitada', 'motivo' => $resultado['motivo']]);

                return $this->jsonResponse(false, 'Substituição rejeitada pelo Sefin Nacional: ' . $resultado['motivo'], [
                    'detalhe' => $resultado['motivo_detalhe'] ?? null,
                ]);
            }

            $xmlConteudo = ! empty($resultado['xml']) ? $resultado['xml'] : null;
            $xmlPath = $xmlConteudo
                ? CertificadoHelper::salvarXml("nfse_subst_dps{$numero}_" . date('YmdHis') . '.xml', $xmlConteudo)
                : null;
            $this->nfe_model->updateNota($idNota, [
                'status' => 'autorizada',
                'chave' => $resultado['chave'],
                'motivo' => 'Substitui a NFS-e nº ' . $original->numero,
                'descricao_servico' => $resultado['descricao_servico'] ?? null,
                'xml_path' => $xmlPath,
                'xml' => $xmlConteudo,
                'data_autorizacao' => date('Y-m-d H:i:s'),
            ]);

            // Marca a nota original como substituída
            $this->nfe_model->updateNota($original->idNota, [
                'status' => 'substituida',
                'motivo' => 'Substituída pela NFS-e nº ' . $numero . ' (motivo ' . $cMotivo . ')',
            ]);

            log_info("Substituiu a NFS-e nº {$original->numero} pela nº {$numero} (OS {$original->os_id})");

            return $this->jsonResponse(true, "NFS-e nº {$original->numero} substituída pela nº {$numero} com sucesso!", [
                'idNota' => $idNota,
                'chave' => $resultado['chave'],
                'urlDanfe' => site_url("nfe/danfe/{$idNota}"),
            ]);
        } catch (\Throwable $e) {
            $tecnico = $e->getMessage();
            if ($idNota) {
                $this->nfe_model->updateNota($idNota, ['status' => 'erro', 'motivo' => $tecnico]);
            }
            log_message('error', 'Falha na substituição fiscal: ' . $tecnico);

            return $this->jsonResponse(false, $this->traduzErroFiscal($e));
        }
    }

    /**
     * Dados para o passo de revisão do wizard de emissão (via AJAX, JSON).
     * $tipo = 'nfe' (produtos) ou 'nfse' (serviços) de uma OS.
     */
    public function previewOs($idOs = null, $tipo = 'nfse')
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eNfe')) {
            return $this->jsonResponse(false, 'Sem permissão.');
        }
        if (!$idOs || !is_numeric($idOs) || !in_array($tipo, ['nfe', 'nfse'])) {
            return $this->jsonResponse(false, 'Parâmetros inválidos.');
        }

        $this->load->model('os_model');
        $os = $this->os_model->getById($idOs);
        if (!$os) {
            return $this->jsonResponse(false, 'OS não encontrada.');
        }

        $config = $this->nfe_model->getConfig();
        $anterior = $this->parteDaNota($tipo, $idOs, false)[1];
        $itens = [];
        $avisos = [];
        $defaults = [];
        $this->load->helper('cliente_fiscal');
        if (cliente_suframa_valida((string) ($os->inscricao_suframa ?? ''))) {
            $avisos[] = 'Cliente com inscrição SUFRAMA (Zona Franca): IBS/CBS, ICMS e IPI podem ter tratamento próprio (LC 214, arts. 444-457). Confirme o CST/cClassTrib com seu contador antes de transmitir.';
        }
        $total = 0.0;
        $produtos = [];
        $totalProdutos = 0.0;

        if ($tipo === 'nfe') {
            foreach ($this->os_model->getProdutos($idOs) as $p) {
                $sub = (float) $p->quantidade * (float) $p->preco;
                $total += $sub;
                $ncm = preg_replace('/\D/', '', (string) ($p->ncm ?? ''));
                if (strlen($ncm) !== 8) {
                    $avisos[] = "Produto \"{$p->descricao}\" está sem NCM válido (8 dígitos).";
                }
                $itens[] = [
                    'descricao' => $p->descricao,
                    'quantidade' => (float) $p->quantidade,
                    'preco' => (float) $p->preco,
                    'subtotal' => $sub,
                ];
            }
            $reformaOn = !empty($config->reforma_ativa) || (int) ($config->op_simp_nac ?? 0) === 1;
            if ($reformaOn) {
                $this->load->helper('classificacao_fiscal');
                $avisos = array_merge($avisos, fiscal_prevalidar_itens($this->os_model->getProdutos($idOs), $config, 55, 'produto'));
            }
            if (empty($itens)) {
                $avisos[] = 'Esta OS não possui produtos. Use "Emitir NFS-e" para os serviços.';
            }
        } else {
            $cTribNac = '';
            $cTribMun = '';
            foreach ($this->os_model->getServicos($idOs) as $s) {
                $preco = (float) ($s->preco ?: $s->precoVenda);
                $qtd = (float) ($s->quantidade ?: 1);
                $sub = $preco * $qtd;
                $total += $sub;
                $codigo = preg_replace('/\D/', '', (string) ($s->codigo_servico_municipio ?? ''));
                if ($cTribNac === '' && strlen($codigo) === 6) {
                    $cTribNac = $codigo;
                    $cTribMun = preg_replace('/\D/', '', (string) ($s->codigo_tributacao_municipal ?? ''));
                }
                $itens[] = [
                    'descricao' => trim($s->nome . (empty($s->descricao) ? '' : ' - ' . $s->descricao)),
                    'quantidade' => $qtd,
                    'preco' => $preco,
                    'subtotal' => $sub,
                ];
            }
            $this->load->helper('classificacao_fiscal');
            if (fiscal_nfse_envia_ibscbs($config)) {
                $servPrev = $this->os_model->getServicos($idOs);
                $semCindop = fiscal_aviso_nfse_sem_cindop($servPrev, $config);
                if ($semCindop !== null) {
                    $avisos[] = $semCindop;
                }
                $avisos = array_merge($avisos, fiscal_prevalidar_itens($servPrev, $config, 55, 'servico'));
                $chaves = [];
                foreach ($servPrev as $sv) {
                    $c = classificacao_efetiva($sv, $config, 'servico');
                    $chaves[$c['cst'] . '|' . $c['cclasstrib'] . '|' . $c['cindop']] = 1;
                }
                if (count($chaves) > 1) {
                    $avisos[] = 'Serviços com classificação IBS/CBS diferente precisam ir em notas separadas.';
                }
            }
            if (empty($itens)) {
                $avisos[] = 'Esta OS não possui serviços lançados.';
            }
            if ($cTribNac === '') {
                $cTribNac = (isset($config->ctribnac_padrao) && preg_match('/^\d{6}$/', (string) $config->ctribnac_padrao))
                    ? (string) $config->ctribnac_padrao : '010701';
                $avisos[] = 'Nenhum serviço tem Código de Tributação Nacional; usando o padrão ' . $cTribNac . ' (edite abaixo se necessário).';
            }
            if ($cTribMun === '') {
                $cTribMun = (isset($config->ctribmun_padrao) && trim((string) $config->ctribmun_padrao) !== '')
                    ? preg_replace('/\D/', '', (string) $config->ctribmun_padrao) : '100';
            }
            $defaults = [
                'ctribnac' => $cTribNac,
                'ctribmun' => $cTribMun,
                'aliquota_iss' => number_format((float) $config->aliquota_iss, 2, '.', ''),
                'tp_ret_issqn' => (int) $config->tp_ret_issqn,
                'desc_servico' => 'OS nr. ' . $os->idOs,
            ];

            // Produtos da OS — retornados à parte para o wizard oferecer a opção
            // de incluí-los no valor/descrição da NFS-e (nota de serviço única).
            foreach ($this->os_model->getProdutos($idOs) as $p) {
                $sub = (float) $p->quantidade * (float) $p->preco;
                $totalProdutos += $sub;
                $produtos[] = [
                    'descricao' => $p->descricao,
                    'quantidade' => (float) $p->quantidade,
                    'preco' => (float) $p->preco,
                    'subtotal' => $sub,
                ];
            }
        }

        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'success' => true,
                'ambiente' => (int) $config->ambiente,
                'cliente' => [
                    'nome' => $os->nomeCliente,
                    'documento' => $os->documento,
                ],
                'itens' => $itens,
                'total' => round($total, 2),
                'produtos' => $produtos,
                'totalProdutos' => round($totalProdutos, 2),
                // 1ª metade já emitida: a próxima nota é o saldo.
                'anterior' => $anterior ? (float) $anterior->valor_total : null,
                'avisos' => $avisos,
                'defaults' => $defaults,
            ]));
    }

    /**
     * Prévia VISUAL (HTML) de como a nota vai sair, antes de emitir.
     * Apenas ilustrativa — marcada como SEM VALOR FISCAL.
     * $tipo = 'nfe' (DANFE / produtos) ou 'nfse' (DANFSe / serviços) de uma OS.
     */
    public function modeloPreview($idOs = null, $tipo = 'nfse')
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'eNfe')) {
            show_error('Sem permissão para visualizar a prévia.', 403);
            return;
        }
        if (!$idOs || !is_numeric($idOs) || !in_array($tipo, ['nfe', 'nfse'])) {
            show_error('Parâmetros inválidos.', 400);
            return;
        }

        $this->load->model('os_model');
        $os = $this->os_model->getById($idOs);
        if (!$os) {
            show_error('OS não encontrada.', 404);
            return;
        }

        $data = [
            'os' => $os,
            'emitente' => $this->mapos_model->getEmitente(),
            'config' => $this->nfe_model->getConfig(),
        ];

        [$parte, $anterior] = $this->parteDaNota($tipo, $idOs, (int) $this->input->get('metade') === 1);
        $escalar = function (array $itens) use ($parte, $anterior) {
            if (! $parte || ! $itens) {
                return $itens;
            }
            $cheio = 0.0;
            foreach ($itens as $i) {
                $cheio += ((float) $i->quantidade ?: 1) * (float) ($i->preco ?? $i->precoVenda);
            }

            return cobranca_escalar_itens($itens, cobranca_parte_cents((int) round($cheio * 100), $parte, $anterior ? (int) round((float) $anterior->valor_total * 100) : null));
        };
        if ($parte) {
            $data['os'] = $os = clone $os;
            $os->desconto = cobranca_parte_cents((int) round((float) ($os->desconto ?? 0) * 100), $parte) / 100;
        }

        if ($tipo === 'nfe') {
            $produtos = $escalar($this->os_model->getProdutos($idOs));

            // 1ª opção: DANFE real (design oficial) via sped-da, a partir de um
            // XML de rascunho (não assinado). Requer as libs do composer e dados
            // completos (NCM etc.). Em qualquer falha, cai no mockup HTML.
            try {
                if (!class_exists(\NFePHP\DA\NFe\Danfe::class)) {
                    throw new Exception('Bibliotecas fiscais não instaladas (rode composer install).');
                }
                $service = new NfeService($data['config'], $data['emitente']);
                $xml = $service->montarXmlRascunho($os, $produtos, (int) ($data['config']->proximo_numero_nfe ?? 1));
                $danfe = new \NFePHP\DA\NFe\Danfe($xml);
                $pdf = $danfe->render($this->logoEmitente($data['emitente']));
                $this->output
                    ->set_content_type('application/pdf')
                    ->set_header('Content-Disposition: inline; filename="previa_danfe_os' . $idOs . '.pdf"')
                    ->set_output($pdf);

                return;
            } catch (\Throwable $e) {
                $data['produtos'] = $produtos;
                $data['previaAviso'] = 'Prévia aproximada (o DANFE oficial fica disponível quando o composer estiver instalado e os dados completos). Detalhe: ' . $e->getMessage();
                $this->load->view('nfe/modelo_danfe', $data);

                return;
            }
        }

        $data['servicos'] = $escalar($this->os_model->getServicos($idOs));
        $this->load->view('nfe/modelo_danfse', $data);
    }

    /**
     * Download do XML autorizado
     */
    public function xml($idNota = null)
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'vNfe')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar Notas Fiscais.');
            redirect(base_url());
        }

        $nota = $this->nfe_model->getNotaById($idNota);
        $xml = $nota ? $this->nfe_model->obterXmlConteudo($nota) : null;
        if (! $nota || $xml === null) {
            $this->session->set_flashdata('error', 'XML não encontrado para esta nota.');
            redirect('nfe/gerenciar');
        }

        $this->load->helper('download');
        force_download($this->nfe_model->nomeArquivoXml($nota), $xml);
    }

    /**
     * DANFE (NF-e, gerado localmente) ou DANFSe (NFS-e, baixado do Sefin Nacional)
     */
    public function danfe($idNota = null, $modo = null)
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'vNfe')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar Notas Fiscais.');
            redirect(base_url());
        }

        $nota = $this->nfe_model->getNotaById($idNota);
        if (!$nota || $nota->status !== 'autorizada') {
            $this->session->set_flashdata('error', 'Nota não encontrada ou não autorizada.');
            redirect('nfe/gerenciar');
        }

        try {
            if ($nota->tipo === 'nfce') {
                $xml = $this->nfe_model->obterXmlConteudo($nota);
                if ($xml === null) {
                    throw new Exception('XML da NFC-e não encontrado (banco ou disco).');
                }
                $service = (new NfeService($this->nfe_model->getConfig(), $this->mapos_model->getEmitente()))->comoNfce();
                $this->output
                    ->set_content_type('application/pdf')
                    ->set_header('Content-Disposition: inline; filename="nfce_' . $nota->numero . '.pdf"')
                    ->set_output($service->danfe($xml));

                return;
            }
            if ($nota->tipo === 'nfe') {
                $xmlNfe = $this->nfe_model->obterXmlConteudo($nota);
                if ($xmlNfe === null) {
                    throw new Exception('XML da NF-e não encontrado (banco ou disco).');
                }
                // Por padrão imprime o DANFE em HTML (estilo da OS). O PDF oficial
                // (sped-da, com código de barras) fica em nfe/danfe/{id}/oficial.
                if ($modo === 'oficial') {
                    $danfe = new NFePHP\DA\NFe\Danfe($xmlNfe);
                    $pdf = $danfe->render($this->logoEmitente($this->mapos_model->getEmitente()));
                    $this->output
                        ->set_content_type('application/pdf')
                        ->set_header('Content-Disposition: inline; filename="nota_' . $nota->numero . '.pdf"')
                        ->set_output($pdf);

                    return;
                }

                $this->danfeHtml($nota);

                return;
            }

            // NFS-e: por padrão, imprime o DANFSe HTML (estilo da OS) — rápido e
            // sem chamada de rede. O PDF oficial do Sefin só é buscado quando pedido
            // explicitamente em nfe/danfe/{id}/oficial.
            if ($modo === 'oficial') {
                $config = $this->nfe_model->getConfig();
                $emitente = $this->mapos_model->getEmitente();
                $service = new NfseService($config, $emitente);
                $pdfSefin = $service->danfse($nota->chave);
                $this->output
                    ->set_content_type('application/pdf')
                    ->set_header('Content-Disposition: inline; filename="nota_' . $nota->numero . '.pdf"')
                    ->set_output($pdfSefin);

                return;
            }

            $this->danfseHtml($nota);
        } catch (\Throwable $e) {
            log_message('error', 'Falha ao gerar DANFE/DANFSe: ' . $e->getMessage());
            $this->session->set_flashdata('error', 'Falha ao gerar o documento: ' . $e->getMessage());
            redirect('nfe/gerenciar');
        }
    }

    /**
     * Renderiza o DANFSe como página HTML no estilo da impressão da OS,
     * a partir do XML autorizado salvo, quando o download do Sefin não está
     * disponível (ex.: homologação). Impresso pelo navegador.
     */
    private function danfseHtml($nota)
    {
        $this->load->helper('danfe');
        $this->load->view('nfe/danfse_print', ['d' => danfse_oficial(danfe_xml_conteudo($nota)), 'emitente' => $this->mapos_model->getEmitente()]);
    }

    /**
     * Renderiza o DANFE (NF-e / produtos) como página HTML no estilo da
     * impressão da OS, a partir do XML autorizado salvo. Impresso pelo navegador.
     */
    private function danfeHtml($nota)
    {
        $this->load->helper('danfe');
        $d = danfe_nfe_data($nota);

        $emitente = $this->mapos_model->getEmitente();
        $this->load->view('nfe/danfe_print', ['d' => $d, 'emitente' => $emitente]);
    }

    /**
     * Cancela uma nota autorizada. POST: idNota, justificativa. Retorna JSON.
     */
    public function cancelar()
    {
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'dNfe')) {
            return $this->jsonResponse(false, 'Você não tem permissão para cancelar notas fiscais.');
        }

        $idNota = $this->input->post('idNota');
        $justificativa = trim((string) $this->input->post('justificativa'));

        $nota = $this->nfe_model->getNotaById($idNota);
        if (!$nota) {
            return $this->jsonResponse(false, 'Nota não encontrada.');
        }
        if ($nota->status !== 'autorizada') {
            return $this->jsonResponse(false, 'Somente notas autorizadas podem ser canceladas.');
        }

        $config = $this->nfe_model->getConfig();
        $emitente = $this->mapos_model->getEmitente();

        try {
            if ($nota->tipo === 'nfe') {
                $service = new NfeService($config, $emitente);
                $resultado = $service->cancelar($nota->chave, $nota->protocolo, $justificativa);
                if ($resultado['sucesso'] && !empty($resultado['xml'])) {
                    CertificadoHelper::salvarXml("nfe_{$nota->chave}_cancelamento.xml", $resultado['xml']);
                }
            } else {
                $service = new NfseService($config, $emitente);
                $resultado = $service->cancelar($nota->chave, $justificativa);
            }

            if (!$resultado['sucesso']) {
                return $this->jsonResponse(false, 'Cancelamento não homologado: ' . $resultado['motivo'], [
                    'detalhe' => $resultado['motivo_detalhe'] ?? null,
                ]);
            }

            $this->nfe_model->updateNota($nota->idNota, [
                'status' => 'cancelada',
                'motivo' => 'Cancelada: ' . $justificativa,
                'data_cancelamento' => date('Y-m-d H:i:s'),
            ]);

            log_info("Cancelou a nota fiscal nº {$nota->numero} ({$nota->tipo})");

            return $this->jsonResponse(true, 'Nota cancelada com sucesso. Se ela tinha boletos ou contas a receber, cancele-os também.');
        } catch (\Throwable $e) {
            log_message('error', 'Falha no cancelamento fiscal: ' . $e->getMessage());

            return $this->jsonResponse(false, $this->traduzErroFiscal($e));
        }
    }

    /**
     * Converte erros técnicos (assinatura/OpenSSL/certificado) em mensagens
     * acionáveis para o usuário; os demais erros passam com a própria mensagem.
     */
    private function traduzErroFiscal(\Throwable $e): string
    {
        $baixo = strtolower($e->getMessage());
        $chaves = ['invalid digest', 'digital envelope', 'assinatura', 'unsupported', 'legacy', 'pkcs12', 'certificad', 'openssl'];
        foreach ($chaves as $chave) {
            if (str_contains($baixo, $chave)) {
                return \Libraries\Fiscal\CertificadoHelper::traduzErroCertificado($e->getMessage());
            }
        }

        return $e->getMessage();
    }

    /**
     * Gera o código de barras Code128-C da chave de acesso (44 dígitos) como SVG,
     * usando o gerador de barcode do mpdf. Vazio se não for possível.
     */
    private function barcodeChave($chave)
    {
        $chave = preg_replace('/\D/', '', (string) $chave);
        if (strlen($chave) !== 44 || !class_exists(\Mpdf\Barcode\Code128::class)) {
            return '';
        }
        try {
            $bc = new \Mpdf\Barcode\Code128($chave, 'C');
            $bd = $bc->getData();
            $altura = 50;
            $x = 0.0;
            $rects = '';
            foreach ($bd['bcode'] as $bar) {
                $w = (float) $bar['w'];
                if (!empty($bar['t'])) {
                    $rects .= '<rect x="' . round($x, 3) . '" y="0" width="' . round($w, 3) . '" height="' . $altura . '"/>';
                }
                $x += $w;
            }
            if ($rects === '' || $x <= 0) {
                return '';
            }

            return '<svg xmlns="http://www.w3.org/2000/svg" width="100%" height="' . $altura . '" '
                . 'viewBox="0 0 ' . round($x, 3) . ' ' . $altura . '" preserveAspectRatio="none" fill="#000">'
                . $rects . '</svg>';
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Devolve o logo do emitente como data-URI (base64) para o sped-da (DANFE),
     * ou string vazia se não houver logo/arquivo. O sped-da aceita
     * 'data://text/plain;base64,...' no parâmetro do render().
     */
    private function logoEmitente($emitente)
    {
        if (empty($emitente) || empty($emitente->url_logo)) {
            return '';
        }
        $arquivo = FCPATH . 'assets/uploads/' . basename($emitente->url_logo);
        if (!is_file($arquivo)) {
            return '';
        }

        return 'data://text/plain;base64,' . base64_encode(file_get_contents($arquivo));
    }

    private function jsonResponse($sucesso, $mensagem, array $extra = [])
    {
        return $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(array_merge([
                'success' => $sucesso,
                'message' => $mensagem,
            ], $extra)));
    }
}
