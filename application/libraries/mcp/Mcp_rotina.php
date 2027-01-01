<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Complementos da OS, envios ao cliente, cobrança, resumo do dia e estoque,
 * com as mesmas permissões das telas.
 */
trait Mcp_rotina
{
    private function chamarRotina(string $nome, array $a): bool
    {
        $id = $a['id'] ?? 0;
        switch ($nome) {
            case 'editar_os':
                $this->editarOs($id, $a);
                // no break
            case 'agendar_os':
                $this->agendarOs($id, $a['data_hora'] ?? null);
                // no break
            case 'aplicar_desconto_os':
                $this->entrada([], ['tipoDesconto' => $a['tipo'], 'desconto' => $a['valor']]);
                $this->desconto_post($id);
                // no break
            case 'editar_item_servico_os':
                $this->editarItemServico($a);
                // no break
            case 'anexar_arquivo_os':
                $this->anexarArquivo($id, $a);
                // no break
            case 'enviar_os_whatsapp':
                $this->exigir('vOs');
                $this->enviarOsWhatsapp($id);
                // no break
            case 'enviar_os_email':
                $this->enviarOsEmail($id);
                // no break
            case 'link_aprovacao_os':
                $this->linkAprovacao($id, $a);
                // no break
            case 'enviar_cobranca_whatsapp':
                $this->enviarCobrancaWhatsapp($a['cobranca_id']);
                // no break
            case 'gerar_cobranca':
                $this->gerarCobranca($a);
                // no break
            case 'resumo_do_dia':
                $this->resumoDoDia();
                // no break
            case 'listar_movimentacoes_estoque':
                $this->exigir('vProduto');
                $this->load->model('produtos_model');
                $filtros = array_filter(['produto' => $a['produto_id'] ?? null]);
                $pagina = $a['pagina'] ?? 0;
                $total = $this->produtos_model->contarMovimentacoes($filtros);
                $this->devolver(['itens' => $this->produtos_model->getMovimentacoes($filtros, 20, 20 * $pagina), 'pagina' => $pagina, 'total' => $total, 'tem_mais' => $total > 20 * ($pagina + 1)]);
                // no break
            case 'movimentar_estoque':
                $this->movimentarEstoque($a);
        }

        return false;
    }

    private function osAberta(int $id): object
    {
        $this->exigir('eOs');
        $os = $this->os_model->getById($id) ?: $this->falhar('OS não encontrada.', 404);
        if (! $this->isEditable($id)) {
            $this->falhar('OS Faturada/Cancelada não pode ser alterada.', 403);
        }

        return $os;
    }

    private function editarOs(int $id, array $a): void
    {
        $this->osAberta($id);
        $this->load->helper('os');
        $dados = [];
        foreach (['descricaoProduto', 'defeito', 'laudoTecnico', 'observacoes'] as $campo) {
            if (isset($a[$campo])) {
                $dados[$campo] = osTextoParaGravar($a[$campo]);
            }
        }
        if (isset($a['garantia'])) {
            $dados['garantia'] = $this->security->xss_clean(trim($a['garantia']));
        }
        foreach (['dataInicial', 'dataFinal'] as $campo) {
            if (isset($a[$campo])) {
                $dados[$campo] = $this->dataIso($a[$campo]);
            }
        }
        if (isset($a['usuarios_id'])) {
            if (! $this->db->where('idUsuarios', $a['usuarios_id'])->where('situacao', 1)->count_all_results('usuarios')) {
                $this->falhar('Responsável não encontrado ou inativo.', 404);
            }
            $dados['usuarios_id'] = $a['usuarios_id'];
        }
        $tecnico = $a['tecnico_id'] ?? null;
        if ($tecnico !== null) {
            $this->load->model('tecnico_model');
            if (! $this->tecnico_model->isTecnicoValido($tecnico)) {
                $this->falhar('Este usuário não é um técnico válido.');
            }
        }
        if ($dados === [] && $tecnico === null) {
            $this->falhar('Informe pelo menos um campo para alterar.');
        }
        if ($dados !== [] && ! $this->os_model->edit('os', $dados, 'idOs', $id)) {
            $this->falhar('Não foi possível salvar a OS.', 500);
        }
        if ($tecnico !== null) {
            $this->tecnico_model->atribuirTecnico($id, $tecnico, $this->idDoUsuario(), 'Pelo MCP');
        }
        $this->log_app('Alterou uma OS pelo MCP. ID: ' . $id);
        $this->devolver($this->detalheDaOs($id));
    }

    private function agendarOs(int $id, ?string $quando): void
    {
        $this->osAberta($id);
        if (! $this->db->field_exists('data_agendamento', 'os')) {
            $this->falhar('Agendamento indisponível: rode as migrações do sistema.');
        }
        $valor = null;
        if ($quando !== null && trim($quando) !== '') {
            $valor = mcpDataHora($quando) ?? $this->falhar('Use dd/mm/aaaa HH:MM.');
        }
        $this->os_model->edit('os', ['data_agendamento' => $valor], 'idOs', $id);
        $this->log_app(($valor === null ? 'Removeu o agendamento' : 'Agendou') . ' uma OS pelo MCP. ID: ' . $id);
        $this->devolver(['id' => $id, 'data_agendamento' => $valor]);
    }

    private function editarItemServico(array $a): void
    {
        if (! isset($a['quantidade']) && ! isset($a['preco'])) {
            $this->falhar('Informe a quantidade ou o preço.');
        }
        $this->exigir('eOs');
        $item = $this->os_model->getServicoDaOs($a['os_id'], $a['item_id']) ?: $this->falhar('Não foi encontrado esse Serviço na OS.', 404);
        $this->entrada([], ['preco' => $a['preco'] ?? (float) $item->preco, 'quantidade' => $a['quantidade'] ?? (float) ($item->quantidade ?: 1)]);
        try {
            $this->servicos_put($a['os_id'], $a['item_id']);
        } catch (McpResposta $r) {
            if ($r->status < 400) {
                $this->db->where('idOs', $a['os_id'])->update('os', ['desconto' => 0, 'valor_desconto' => 0, 'tipo_desconto' => null]);
            }

            throw $r;
        }
    }

    private function anexarArquivo(int $id, array $a): void
    {
        $this->osAberta($id);
        if (! isset($a['conteudo_base64'])) {
            $link = $this->linkAssinado('envio', $id);
            $this->devolver(['enviar_em' => $link['link'], 'valido_ate' => $link['valido_ate']]);
        }
        $conteudo = base64_decode($a['conteudo_base64'], true);
        if ($conteudo === false || ! isset($a['nome'])) {
            $this->falhar('Envie o nome do arquivo e o conteúdo em base64.');
        }
        $this->devolver(['id' => $id, 'anexo_id' => $this->gravarAnexo($id, $a['nome'], $conteudo)]);
    }

    private function whatsapp(): void
    {
        $this->load->library('evolution_api');
        if (! $this->evolution_api->estaAtivo()) {
            $this->falhar('O WhatsApp (Evolution API) não está ativo no sistema.');
        }
        $this->load->model('whatsapp_templates_model');
    }

    private function mandarWhatsapp(string $numero, string $mensagem, array $contexto): void
    {
        if ($numero === '') {
            $this->falhar('Cliente sem número de WhatsApp cadastrado.');
        }
        try {
            $this->evolution_api->enviarTexto($numero, $mensagem, $contexto);
        } catch (Exception $e) {
            $this->falhar($e->getMessage());
        }
    }

    private function enviarOsWhatsapp(int $id): void
    {
        $this->whatsapp();
        $os = $this->os_model->getById($id) ?: $this->falhar('OS não encontrada.', 404);
        $modelo = $this->whatsapp_templates_model->conteudo('os', $this->getConfig('notifica_whats') ?? '');
        $this->mandarWhatsapp($this->os_model->numeroNotificacao($os), $this->os_model->montarNotificacaoOs($id, $modelo), ['tipo' => 'manual', 'os_id' => $id]);
        $this->log_app('Enviou a OS por WhatsApp pelo MCP. ID: ' . $id);
        $this->devolver(['id' => $id, 'enviado' => true]);
    }

    private function enviarOsEmail(int $id): void
    {
        $this->exigir('eOs');
        $os = $this->os_model->getById($id) ?: $this->falhar('OS não encontrada.', 404);
        if (empty($os->email)) {
            $this->falhar('O cliente não tem e-mail cadastrado.');
        }
        $this->load->library('os_email');
        if ($this->os_email->enviar($id, [$os->email], 'Ordem de Serviço #' . $id) === false) {
            $this->falhar('Não foi possível enfileirar: confira o e-mail do emitente e o modelo de e-mail de OS.');
        }
        $this->log_app('Enviou a OS por e-mail pelo MCP. ID: ' . $id);
        $this->devolver(['id' => $id, 'na_fila' => true]);
    }

    private function linkAprovacao(int $id, array $a): void
    {
        $this->exigir('vOs');
        // A página de aprovação mostra os totais.
        if ($this->respostaSemValores()) {
            $this->falhar('Seu perfil não vê valores, então não gera link de aprovação.', 403);
        }
        $enviar = $a['enviar_whatsapp'] ?? false;
        if ($enviar && ! isset($a['confirmar'])) {
            $this->falhar('Para enviar ao cliente, peça a confirmação e envie confirmar: true.');
        }
        $this->load->model('aprovacao_model');
        if (! $this->aprovacao_model->suportado()) {
            $this->falhar('Aprovação indisponível: rode as migrações do sistema.');
        }
        $os = $this->os_model->getById($id) ?: $this->falhar('OS não encontrada.', 404);
        if ($enviar) {
            $this->whatsapp();
        }
        $token = $os->aprovacao_token ?? null;
        $situacao = $this->aprovacao_model->situacao($os);
        if (empty($token) || in_array($situacao, ['invalido', 'expirado'], true)) {
            $info = $this->aprovacao_model->gerarLink($id, 7) ?: $this->falhar('Erro ao gerar o link.', 500);
            $token = $info['token'];
            $this->log_app('Gerou link de aprovação pelo MCP. ID (OS): ' . $id);
        }
        $url = site_url('aprovacao/' . $token);
        if ($enviar) {
            $mensagem = $this->whatsapp_templates_model->renderizar('aprovacao', [
                '{CLIENTE_NOME}' => $os->nomeCliente, '{NUMERO_OS}' => $id, '{LINK}' => $url,
            ], 'Olá {CLIENTE_NOME}! Para aprovar ou reprovar a OS #{NUMERO_OS}, acesse o link:' . "\n" . '{LINK}');
            $this->mandarWhatsapp($this->os_model->numeroNotificacao($os), $mensagem, ['tipo' => 'aprovacao_link', 'os_id' => $id]);
            $this->log_app('Enviou link de aprovação pelo MCP. ID (OS): ' . $id);
        }
        $this->devolver(['id' => $id, 'link' => $url, 'situacao_anterior' => $situacao, 'enviado' => $enviar]);
    }

    private function enviarCobrancaWhatsapp(int $id): void
    {
        $this->exigir('vCobranca');
        $this->whatsapp();
        $this->load->model('cobrancas_model');
        $cobranca = $this->cobrancas_model->getById($id) ?: $this->falhar('Cobrança não encontrada.', 404);
        $this->exigirOrigemDaCobranca($cobranca->os_id ? 'os' : 'venda');
        $link = $cobranca->payment_url ?: $cobranca->link;
        if (empty($link)) {
            $this->falhar('Cobrança sem link de pagamento.');
        }
        $mensagem = $this->whatsapp_templates_model->renderizar('cobranca', [
            '{CLIENTE_NOME}' => $cobranca->nomeCliente,
            '{REFERENCIA}' => $cobranca->os_id ? 'OS #' . $cobranca->os_id : 'Venda #' . $cobranca->vendas_id,
            '{LINK}' => $link,
        ], 'Olá {CLIENTE_NOME}! Segue o link para pagamento da {REFERENCIA}:' . "\n" . '{LINK}');
        $this->mandarWhatsapp($this->os_model->numeroNotificacao($cobranca), $mensagem, ['tipo' => 'cobranca', 'os_id' => $cobranca->os_id ?? null]);
        $this->log_app('Enviou cobrança por WhatsApp pelo MCP. ID: ' . $id);
        $this->devolver(['cobranca_id' => $id, 'enviado' => true]);
    }

    /** Cobrança é de uma OS ou venda: a chave precisa enxergar a origem. */
    private function exigirOrigemDaCobranca(string $tipo): void
    {
        if ($this->respostaSemValores() || ! $this->podeVer(...($tipo === 'os' ? ['os', 'vOs'] : ['vendas', 'vVenda']))) {
            $this->falhar('Sem acesso à origem desta cobrança.', 403);
        }
    }

    /** Uma cobrança com o documento inteiro; cobrança parcial fica na tela. */
    private function gerarCobranca(array $a): void
    {
        $this->exigir('aCobranca');
        $this->exigirOrigemDaCobranca($a['tipo']);
        $this->load->config('payment_gateways');
        $this->load->helper(['cobranca', 'financeiro']);
        $gateway = $a['gateway'];
        if (! cobrancaGatewayValido($gateway, $this->config->item('payment_gateways'))) {
            $this->falhar('Gateway inválido. Configurados: ' . implode(', ', array_keys((array) $this->config->item('payment_gateways'))) . '.');
        }
        $this->load->model('Os_model');
        $this->load->model('vendas_model');
        $os = $a['tipo'] === 'os';
        $doc = $os ? $this->os_model->getById($a['id']) : $this->vendas_model->getById($a['id']);
        if (! $doc) {
            $this->falhar('OS ou venda não encontrada.', 404);
        }
        // Dois pedidos ao mesmo tempo não geram duas cobranças do mesmo documento.
        $trava = "mapos-cobranca-{$a['tipo']}-{$a['id']}";
        if ((int) $this->db->query('SELECT GET_LOCK(?, 0) AS ok', [$trava])->row('ok') !== 1) {
            $this->falhar('Já há uma cobrança deste documento sendo gerada. Confira em listar_documentos.');
        }
        try {
            $existentes = $os ? $this->os_model->getCobrancas($a['id']) : $this->vendas_model->getCobrancas($a['id']);
            $ja = cobranca_itens_cobrados($existentes ?: []);
            if ($ja['inteiro'] || $ja['chaves'] !== []) {
                $this->falhar('Já existe cobrança ativa. Veja em listar_documentos; cobrança parcial só pela tela.');
            }
            $this->load->library("Gateways/{$gateway}", null, 'PaymentGateway');
            try {
                $this->PaymentGateway->definirSelecao(null, '');
                $cobranca = $this->PaymentGateway->gerarCobranca($a['id'], $a['tipo'], $a['forma']);
            } catch (Exception $e) {
                $this->falhar($e->getMessage() . ' Antes de repetir, confira no painel do gateway se a cobrança não foi criada.');
            }
            $this->log_app("Gerou cobrança pelo MCP ({$a['tipo']} {$a['id']}).");
            $this->devolver($cobranca);
        } finally {
            $this->db->query('SELECT RELEASE_LOCK(?)', [$trava]);
        }
    }

    private function resumoDoDia(): void
    {
        $this->exigir('vOs');
        $hoje = date('Y-m-d');
        $saida = ['data' => date('d/m/Y')];

        $atrasadas = function (): void {
            $this->db->where('dataFinal <', date('Y-m-d'))->where_not_in('status', ['Finalizado', 'Faturado', 'Cancelado', 'Não Realizado']);
        };
        $atrasadas();
        $total = (int) $this->db->count_all_results('os');
        $atrasadas();
        $saida['os_atrasadas'] = ['total' => $total, 'primeiras' => $this->db->select('o.idOs, o.status, o.dataFinal, c.nomeCliente')
            ->from('os o')->join('clientes c', 'c.idClientes = o.clientes_id', 'left')
            ->order_by('o.dataFinal')->limit(20)->get()->result()];

        if ($this->db->field_exists('data_agendamento', 'os')) {
            $saida['agenda_de_hoje'] = $this->db->select('o.idOs, o.status, o.data_agendamento, c.nomeCliente')
                ->from('os o')->join('clientes c', 'c.idClientes = o.clientes_id', 'left')
                ->where('o.data_agendamento >=', $hoje . ' 00:00:00')->where('o.data_agendamento <=', $hoje . ' 23:59:59')
                ->where('o.status !=', 'Cancelado')->order_by('o.data_agendamento')->limit(50)->get()->result();
        }

        if (! $this->respostaSemValores() && $this->podeVer('financeiro', 'vLancamento')) {
            $soma = function (string $tipo, string $op, string $data): array {
                $linha = $this->db->select('COUNT(*) AS quantidade, COALESCE(SUM(CASE WHEN valor_desconto > 0 THEN valor_desconto ELSE valor END), 0) AS total', false)
                    ->where('tipo', $tipo)->where('baixado', 0)->where("data_vencimento {$op}", $data)->get('lancamentos')->row();

                return ['quantidade' => (int) $linha->quantidade, 'total' => round((float) $linha->total, 2)];
            };
            $saida['financeiro'] = [
                'a_receber_vencido' => $soma('receita', '<', $hoje),
                'a_pagar_vencido' => $soma('despesa', '<', $hoje),
                'a_receber_hoje' => $soma('receita', '=', $hoje),
                'a_pagar_hoje' => $soma('despesa', '=', $hoje),
            ];
        }

        if ($this->podeVer('produtos', 'vProduto')) {
            $saida['estoque_baixo'] = $this->db->select('idProdutos, descricao, estoque, estoqueMinimo')
                ->where('estoqueMinimo >', 0)->where('estoque <= estoqueMinimo', null, false)
                ->order_by('estoque')->limit(20)->get('produtos')->result();
        }
        $this->devolver($saida);
    }

    private function movimentarEstoque(array $a): void
    {
        $this->exigir('eProduto');
        $this->load->model('produtos_model');
        $id = $a['produto_id'];
        $produto = $this->produtos_model->getById($id) ?: $this->falhar('Produto não encontrado.', 404);
        $quantidade = $a['quantidade'];
        $origem = ['tipo' => 'ajuste', 'observacao' => $this->security->xss_clean($a['observacao'] ?? 'Pelo MCP'), 'usuario' => $this->idDoUsuario()];

        if ($a['operacao'] === 'inventario') {
            $this->produtos_model->ajustarEstoque($id, $quantidade, $origem);
        } else {
            if ($quantidade < 1) {
                $this->falhar('Informe uma quantidade maior que zero.');
            }
            if ($a['operacao'] === 'saida' && $quantidade > (int) $produto->estoque) {
                $this->falhar('Estoque insuficiente: há ' . (int) $produto->estoque . ' em estoque.');
            }
            $this->produtos_model->updateEstoque($id, $quantidade, $a['operacao'] === 'entrada' ? '+' : '-', $origem);
        }
        $this->log_app('Movimentou o estoque pelo MCP. ID (produto): ' . $id);
        $this->devolver(['produto_id' => $id, 'estoque' => (int) $this->produtos_model->getById($id)->estoque]);
    }
}
