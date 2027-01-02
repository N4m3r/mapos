<?php

use Piggly\Pix\StaticPayload;

class Os_model extends CI_Model
{
    /** Cache de historicoDisponivel(). */
    private ?bool $historicoDisponivel = null;

    /** Cache de descontoPorItemDisponivel(). */
    private ?bool $descontoPorItemDisponivel = null;

    public function __construct()
    {
        parent::__construct();

        // valorTotalOS() e totais() usam as regras de valores da OS.
        $this->load->helper('os');
    }

    public function get($table, $fields, $where = '', $perpage = 0, $start = 0, $one = false, $array = 'array')
    {
        $this->db->select($fields . ',clientes.nomeCliente, clientes.celular as celular_cliente');
        $this->db->from($table);
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->limit($perpage, $start);
        $this->db->order_by('idOs', 'desc');
        if ($where) {
            $this->db->where($where);
        }

        $query = $this->db->get();

        $result = ! $one ? $query->result() : $query->row();

        return $result;
    }

    public function getOs($table, $fields, $where = [], $perpage = 0, $start = 0, $one = false, $array = 'array')
    {
        $lista_clientes = [];
        if ($where) {
            if (array_key_exists('pesquisa', $where)) {
                $this->db->select('idClientes');
                $this->db->like('nomeCliente', $where['pesquisa']);
                $this->db->or_like('documento', $where['pesquisa']);
                $this->db->limit(25);
                $clientes = $this->db->get('clientes')->result();

                foreach ($clientes as $c) {
                    array_push($lista_clientes, $c->idClientes);
                }
            }
        }

        $this->db->select($fields . ',clientes.idClientes, clientes.nomeCliente, clientes.celular as celular_cliente, usuarios.nome, garantias.*');
        $this->db->from($table);
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->join('usuarios', 'usuarios.idUsuarios = os.usuarios_id');
        $this->db->join('garantias', 'garantias.idGarantias = os.garantias_id', 'left');
        $this->db->join('produtos_os', 'produtos_os.os_id = os.idOs', 'left');
        $this->db->join('servicos_os', 'servicos_os.os_id = os.idOs', 'left');

        // condicionais da pesquisa

        // condicional de status
        if (array_key_exists('status', $where)) {
            $this->db->where_in('status', $where['status']);
        }

        // condicional de clientes
        if (array_key_exists('pesquisa', $where)) {
            if ($lista_clientes != null) {
                $this->db->where_in('os.clientes_id', $lista_clientes);
            }
        }

        // condicional chamado (protocolo informado pelo cliente)
        if (array_key_exists('chamado', $where) && $this->db->field_exists('chamado_id', 'os')) {
            $this->db->like('os.chamado_id', $where['chamado']);
        }

        // condicional data inicial
        if (array_key_exists('de', $where)) {
            $this->db->where('dataInicial >=', $where['de']);
        }
        // condicional data final
        if (array_key_exists('ate', $where)) {
            $this->db->where('dataFinal <=', $where['ate']);
        }
        // condicional projeto (ADR-015)
        if (array_key_exists('obra_id', $where)) {
            $this->db->where('os.idOs IN (SELECT os_id FROM obra_os WHERE obra_id = ' . (int) $where['obra_id'] . ')', null, false);
        }
        // condicional técnico responsável
        if (array_key_exists('tecnico_responsavel', $where)) {
            $this->db->where('os.tecnico_responsavel', $where['tecnico_responsavel']);
        }

        $this->db->limit($perpage, $start);
        $this->db->order_by('os.idOs', 'desc');
        $this->db->group_by('os.idOs');

        $query = $this->db->get();

        $result = ! $one ? $query->result() : $query->row();

        return $result;
    }

    /**
     * Listagem de OS da v5 (#2842), no padrão das listagens (#2852): os mesmos
     * filtros em listar() e contar(), para a paginação contar só o que a busca
     * encontra.
     *
     * Cada linha traz os dados da OS, o cliente, o responsável e o total
     * (produtos + serviços, ou o valor com desconto quando houver), calculado
     * no SQL para não consultar a OS de novo por linha.
     *
     * @param  array<string, string>  $filtros          pesquisa, status, de, ate (já validados)
     * @param  list<string>|null      $statusVisiveis   Restringe os status quando não há pesquisa nem status
     */
    public function listar(array $filtros, int $limite, int $offset, ?array $statusVisiveis = null): array
    {
        // Mesma regra de valorTotalOS(): serviço sem preço usa o do cadastro, e
        // sem quantidade conta 1.
        $totalProdutos = '(SELECT COALESCE(SUM(produtos_os.subTotal), 0) FROM produtos_os WHERE produtos_os.os_id = os.idOs)';
        $valorServico = 'COALESCE(NULLIF(servicos_os.preco, 0), servicos.preco, 0) * COALESCE(NULLIF(servicos_os.quantidade, 0), 1)';
        if ($this->descontoPorItemDisponivel()) {
            // Serviço com desconto individual (#2880) vale o subTotal gravado.
            $valorServico = "CASE WHEN servicos_os.desconto > 0 THEN servicos_os.subTotal ELSE {$valorServico} END";
        }
        $totalServicos = "(SELECT COALESCE(SUM({$valorServico}), 0)"
            . ' FROM servicos_os LEFT JOIN servicos ON servicos.idServicos = servicos_os.servicos_id WHERE servicos_os.os_id = os.idOs)';

        $this->db->select('os.idOs, os.dataInicial, os.dataFinal, os.descricaoProduto, os.status, os.faturado, os.desconto, os.valor_desconto, os.clientes_id, os.usuarios_id');
        $this->db->select('clientes.nomeCliente, usuarios.nome AS responsavel');
        if ($this->db->field_exists('celular', 'clientes')) {
            $this->db->select('clientes.celular AS celular_cliente');
        }
        // Colunas da listagem do fork (podem não existir se a migration ainda não rodou).
        foreach (['garantia', 'tipo_desconto', 'tipo_servico', 'chamado_id', 'tecnico_responsavel'] as $colunaFork) {
            if ($this->db->field_exists($colunaFork, 'os')) {
                $this->db->select('os.' . $colunaFork);
            }
        }
        $this->db->select($totalProdutos . ' AS totalProdutos', false);
        $this->db->select($totalServicos . ' AS totalServicos', false);

        $this->aplicarFiltros($filtros, $statusVisiveis);

        $linhas = $this->db
            ->order_by('os.idOs', 'desc')
            ->limit($limite, max(0, $offset))
            ->get()
            ->result();

        foreach ($linhas as $linha) {
            $bruto = (float) $linha->totalProdutos + (float) $linha->totalServicos;
            $linha->total = (float) $linha->valor_desconto > 0 ? (float) $linha->valor_desconto : $bruto;
        }

        return $linhas;
    }

    /** Total da listagem com os mesmos filtros de listar(). */
    public function contar(array $filtros, ?array $statusVisiveis = null): int
    {
        $this->aplicarFiltros($filtros, $statusVisiveis);

        return (int) $this->db->count_all_results();
    }

    /**
     * pesquisa procura no nome e documento do cliente, na descrição do
     * equipamento e, se for número, no Nº da OS (o OR fica entre parênteses
     * para não anular os outros filtros); status é um só ou um grupo (painelGrupoStatus()); de e ate limitam a
     * data inicial e a final.
     *
     * Sem pesquisa e sem status, a listagem mostra só os status marcados em
     * Configurações (os_status_list), como na v4, mas agora no SQL: antes as
     * linhas eram escondidas na view e a paginação contava as escondidas.
     */
    private function aplicarFiltros(array $filtros, ?array $statusVisiveis): void
    {
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id', 'left');
        $this->db->join('usuarios', 'usuarios.idUsuarios = os.usuarios_id', 'left');

        $pesquisa = $filtros['pesquisa'] ?? '';
        if ($pesquisa !== '') {
            $this->db->group_start()
                ->like('clientes.nomeCliente', $pesquisa)
                ->or_like('clientes.documento', $pesquisa)
                ->or_like('os.descricaoProduto', $pesquisa);
            if (ctype_digit($pesquisa)) {
                $this->db->or_where('os.idOs', (int) $pesquisa);
            }
            $this->db->group_end();
        }

        if (($filtros['status'] ?? '') !== '') {
            $grupo = painelGrupoStatus($filtros['status']);
            if ($grupo !== null) {
                $this->db->where_in('os.status', $grupo);
            } else {
                $this->db->where('os.status', $filtros['status']);
            }
        } elseif ($pesquisa === '' && $statusVisiveis !== null) {
            $this->db->where_in('os.status', $statusVisiveis);
        }

        // Filtros do fork: nº do chamado, projeto e técnico responsável.
        if (($filtros['chamado'] ?? '') !== '' && $this->db->field_exists('chamado_id', 'os')) {
            $this->db->like('os.chamado_id', $filtros['chamado']);
        }
        if ((int) ($filtros['obra_id'] ?? 0) > 0 && $this->db->table_exists('obra_os')) {
            $this->db->where('os.idOs IN (SELECT os_id FROM obra_os WHERE obra_id = ' . (int) $filtros['obra_id'] . ')', null, false);
        }
        if ((int) ($filtros['tecnico_responsavel'] ?? 0) > 0 && $this->db->field_exists('tecnico_responsavel', 'os')) {
            $this->db->where('os.tecnico_responsavel', (int) $filtros['tecnico_responsavel']);
        }

        if (($filtros['de'] ?? '') !== '') {
            $this->db->where('os.dataInicial >=', $filtros['de']);
        }
        if (($filtros['ate'] ?? '') !== '') {
            $this->db->where('os.dataFinal <=', $filtros['ate']);
        }
    }

    /**
     * Apaga o lançamento da fatura de uma OS excluída: pelo vínculo os.lancamento
     * quando existir, e pelas descrições que o faturar grava (ver
     * osDescricoesDaFatura()).
     */
    /**
     * Lançamentos já baixados (dinheiro recebido) da fatura da OS: a OS faturada
     * com baixa não pode ser excluída sem estornar antes.
     */
    public function faturaBaixada(int $idOs, ?int $idLancamento): bool
    {
        $this->db->from('lancamentos')->where('baixado', 1)->group_start();
        if ($idLancamento) {
            $this->db->where('idLancamentos', $idLancamento)->or_where_in('descricao', osDescricoesDaFatura($idOs));
        } else {
            $this->db->where_in('descricao', osDescricoesDaFatura($idOs));
        }

        return $this->db->group_end()->count_all_results() > 0;
    }

    /** Soma das receitas já lançadas para a OS (valor antes do desconto). */
    public function lancado(object $os): float
    {
        $this->db->select_sum('valor')->from('lancamentos')->where('tipo', 'receita')->group_start()
            ->where_in('descricao', osDescricoesDaFatura((int) $os->idOs));
        if (! empty($os->lancamento)) {
            $this->db->or_where('idLancamentos', (int) $os->lancamento);
        }

        return (float) ($this->db->group_end()->get()->row()->valor ?? 0);
    }

    public function excluirFatura(int $idOs, ?int $idLancamento): void
    {
        if ($idLancamento) {
            $this->db->where('idLancamentos', $idLancamento)->where('COALESCE(baixado, 0) = 0', null, false)->delete('lancamentos');
        }

        // Pela descrição só saem lançamentos em aberto: um lançamento baixado com
        // texto igual (de outra origem) não pode sumir junto.
        $this->db->where_in('descricao', osDescricoesDaFatura($idOs))->where('COALESCE(baixado, 0) = 0', null, false)->delete('lancamentos');
    }

    public function getById($id)
    {
        $this->db->select('os.*, clientes.*, clientes.celular as celular_cliente, clientes.telefone as telefone_cliente, clientes.contato as contato_cliente, garantias.refGarantia, garantias.textoGarantia, usuarios.telefone as telefone_usuario, usuarios.email as email_usuario, usuarios.nome');
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->join('usuarios', 'usuarios.idUsuarios = os.usuarios_id');
        $this->db->join('garantias', 'garantias.idGarantias = os.garantias_id', 'left');
        $this->db->where('os.idOs', $id);
        $this->db->limit(1);

        return $this->db->get()->row();
    }

    /**
     * Monta a linha do tempo ("onde estamos") da OS a partir do estado REAL:
     * status, agendamento, check-in/out, aceite do cliente, nota fiscal e
     * pagamento. Cada etapa vem com estado (concluida | atual | pendente) e a
     * data em que aconteceu (quando houver).
     *
     * A regra de "atual" é em cascata: uma etapa anterior é considerada
     * concluída se QUALQUER etapa posterior já aconteceu (ex.: se já houve
     * check-in, "Agendada" conta como cumprida mesmo sem data marcada).
     *
     * Reutilizada no administrativo (visualizar OS) e no portal do cliente.
     */
    public function getTimeline($os_id)
    {
        $os_id = (int) $os_id;
        $os = $this->db->get_where('os', ['idOs' => $os_id])->row();
        if (! $os) {
            return null;
        }

        // Check-in/out (primeira entrada, última saída).
        $entrada = $saida = null;
        if ($this->db->table_exists('os_checkin')) {
            $r = $this->db->select('MIN(data_entrada) AS ent, MAX(data_saida) AS sai', false)
                ->where('os_id', $os_id)->get('os_checkin')->row();
            $entrada = $r->ent ?? null;
            $saida = $r->sai ?? null;
        }

        // Nota fiscal autorizada (faturamento).
        $notaAut = false;
        $dataNota = null;
        if ($this->db->table_exists('notas_fiscais')) {
            $n = $this->db->select('data_autorizacao, data_emissao')
                ->where('os_id', $os_id)->where('status', 'autorizada')
                ->order_by('idNota', 'DESC')->limit(1)
                ->get('notas_fiscais')->row();
            if ($n) {
                $notaAut = true;
                $dataNota = $n->data_autorizacao ?: $n->data_emissao;
            }
        }

        // Pagamento (boleto/cobrança quitada).
        $paga = false;
        if ($this->db->table_exists('cobrancas')) {
            $paga = $this->db->where('os_id', $os_id)->where('status', 'PAID')
                ->count_all_results('cobrancas') > 0;
        }

        $agend = (isset($os->data_agendamento) && $os->data_agendamento) ? $os->data_agendamento : null;
        $aceito = (isset($os->aceite_status) && $os->aceite_status === 'aceito');
        $concluida = ($saida || in_array($os->status, ['Finalizado', 'Faturado'], true));

        $stages = [
            ['chave' => 'aberta', 'label' => 'Aberta', 'icone' => 'bx-folder-open', 'done' => true, 'data' => $os->dataInicial ?? null],
            ['chave' => 'agendada', 'label' => 'Agendada', 'icone' => 'bx-calendar-event', 'done' => (bool) $agend, 'data' => $agend],
            ['chave' => 'em_atendimento', 'label' => 'Em atendimento', 'icone' => 'bx-wrench', 'done' => (bool) $entrada, 'data' => $entrada],
            ['chave' => 'concluida', 'label' => 'Atendimento concluído', 'icone' => 'bx-check-circle', 'done' => (bool) $concluida, 'data' => $saida],
            ['chave' => 'aceite', 'label' => 'Aceite do cliente', 'icone' => 'bx-user-check', 'done' => $aceito, 'data' => $aceito ? ($os->aceite_data ?? null) : null],
            ['chave' => 'faturada', 'label' => 'Faturada', 'icone' => 'bx-receipt', 'done' => $notaAut, 'data' => $dataNota],
            ['chave' => 'paga', 'label' => 'Paga', 'icone' => 'bx-dollar-circle', 'done' => $paga, 'data' => null],
        ];

        // Cascata: etapa é dada como concluída se qualquer posterior aconteceu.
        $total = count($stages);
        $atualDefinido = false;
        for ($i = 0; $i < $total; $i++) {
            $doneCascata = $stages[$i]['done'];
            for ($j = $i + 1; $j < $total; $j++) {
                if ($stages[$j]['done']) {
                    $doneCascata = true;
                    break;
                }
            }
            if ($doneCascata) {
                $stages[$i]['estado'] = 'concluida';
            } elseif (! $atualDefinido) {
                $stages[$i]['estado'] = 'atual';
                $atualDefinido = true;
            } else {
                $stages[$i]['estado'] = 'pendente';
            }
        }

        return [
            'stages' => $stages,
            'status' => $os->status,
            'cancelado' => ($os->status === 'Cancelado'),
            'nao_realizado' => ($os->status === 'Não Realizado'),
        ];
    }

    public function getByIdCobrancas($id)
    {
        $this->db->select('os.*, clientes.*, clientes.celular as celular_cliente, garantias.refGarantia, garantias.textoGarantia, usuarios.telefone as telefone_usuario, usuarios.email as email_usuario, usuarios.nome,cobrancas.os_id,cobrancas.idCobranca,cobrancas.status');
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->join('usuarios', 'usuarios.idUsuarios = os.usuarios_id');
        $this->db->join('cobrancas', 'cobrancas.os_id = os.idOs');
        $this->db->join('garantias', 'garantias.idGarantias = os.garantias_id', 'left');
        $this->db->where('os.idOs', $id);
        $this->db->limit(1);

        return $this->db->get()->row();
    }

    /**
     * Produtos da OS com os dados do cadastro (produtos.*).
     *
     * Com $dadosDoItem, cod_fabricante, ncm e ean passam a ser os do item da OS
     * (produtos_os), e o do cadastro só entra quando o item não tem o seu. É o que
     * telas e impressões mostram. Sem o parâmetro (padrão), nada muda: NF-e,
     * cobrança e e-mail seguem com o NCM do cadastro do produto.
     */
    public function getProdutos($id = null, bool $dadosDoItem = false)
    {
        $this->db->select('produtos_os.*, produtos.*');
        if ($dadosDoItem && $this->dadosFiscaisPorItemDisponiveis()) {
            // Por último: em colunas repetidas, o objeto fica com a última.
            foreach (self::CAMPOS_DO_ITEM as $campo) {
                $this->db->select("COALESCE(NULLIF(produtos_os.{$campo}, ''), produtos.{$campo}) AS {$campo}", false);
            }
        }
        $this->db->from('produtos_os');
        $this->db->join('produtos', 'produtos.idProdutos = produtos_os.produtos_id');
        $this->db->where('os_id', $id);

        return $this->db->get()->result();
    }

    /** Cód. fabricante, NCM e EAN do item copiado (vazio quando as colunas não existem). */
    private function camposDoItemParaCopia(object $item): array
    {
        $campos = [];
        foreach (self::CAMPOS_DO_ITEM as $campo) {
            if (property_exists($item, $campo)) {
                $campos[$campo] = $item->{$campo};
            }
        }

        return $campos;
    }

    /** Campos que o item da OS pode ter diferentes do cadastro do produto. */
    public const CAMPOS_DO_ITEM = ['cod_fabricante', 'ncm', 'ean'];

    /** O banco já tem cod_fabricante, ncm e ean em produtos_os e em produtos (migrations rodadas)? */
    public function dadosFiscaisPorItemDisponiveis(): bool
    {
        foreach (self::CAMPOS_DO_ITEM as $campo) {
            if (! $this->db->field_exists($campo, 'produtos_os') || ! $this->db->field_exists($campo, 'produtos')) {
                return false;
            }
        }

        return true;
    }

    public function getServicos($id = null)
    {
        // Seleciona os campos fiscais só se as colunas existirem (a migration do
        // módulo fiscal pode ainda não ter sido rodada neste ambiente) — evita
        // quebrar a visualização da OS por coluna inexistente.
        $select = 'servicos_os.*, servicos.nome, servicos.preco as precoVenda';
        if ($this->db->field_exists('codigo_servico_municipio', 'servicos')) {
            $select .= ', servicos.codigo_servico_municipio';
        }
        if ($this->db->field_exists('codigo_tributacao_municipal', 'servicos')) {
            $select .= ', servicos.codigo_tributacao_municipal';
        }
        foreach (['nbs', 'cindop', 'ibscbs_cst', 'ibscbs_cclasstrib'] as $col) {
            if ($this->db->field_exists($col, 'servicos')) {
                $select .= ', servicos.' . $col;
            }
        }
        $this->db->select($select);
        $this->db->from('servicos_os');
        $this->db->join('servicos', 'servicos.idServicos = servicos_os.servicos_id');
        $this->db->where('os_id', $id);

        return $this->db->get()->result();
    }

    /**
     * Duplica uma OS existente para outro cliente/CNPJ.
     *
     * Copia o cabeçalho (defeito, laudo, garantia, técnico, descrições) e todos
     * os itens (produtos_os e servicos_os), trocando o cliente vinculado. A cópia
     * nasce como rascunho ("Orçamento"), não faturada, com datas de hoje. NÃO
     * copia estoque (a baixa já ocorreu na OS original), nem assinaturas,
     * cobranças ou notas fiscais — que são específicas da OS de origem.
     *
     * @param int $idOrigem   OS a copiar
     * @param int $clientesId Cliente/CNPJ de destino
     * @return int|false      ID da nova OS, ou false em caso de falha
     */
    public function duplicarOs($idOrigem, $clientesId)
    {
        // Lê a linha de os direto (getById faz join com clientes.* e pode colidir
        // colunas); aqui só queremos os campos da própria OS.
        $origem = $this->db->where('idOs', $idOrigem)->get('os')->row();
        if (! $origem) {
            return false;
        }

        $this->db->trans_start();

        $data = [
            'dataInicial'      => date('Y-m-d'),
            'dataFinal'        => date('Y-m-d'),
            'clientes_id'      => $clientesId,
            'usuarios_id'      => $origem->usuarios_id,
            'garantia'         => $origem->garantia,
            'garantias_id'     => $origem->garantias_id,
            'descricaoProduto' => $origem->descricaoProduto,
            'defeito'          => $origem->defeito,
            'observacoes'      => $origem->observacoes,
            'laudoTecnico'     => $origem->laudoTecnico,
            'status'           => 'Orçamento',
            'faturado'         => 0,
        ];
        $this->db->insert('os', $data);
        $novoId = $this->db->insert_id();

        foreach ($this->db->where('os_id', $idOrigem)->get('produtos_os')->result() as $p) {
            $this->db->insert('produtos_os', [
                'produtos_id' => $p->produtos_id,
                'quantidade'  => $p->quantidade,
                'preco'       => $p->preco,
                'subTotal'    => $p->subTotal,
                'os_id'       => $novoId,
            ] + $this->camposDoItemParaCopia($p));
        }

        foreach ($this->db->where('os_id', $idOrigem)->get('servicos_os')->result() as $s) {
            $this->db->insert('servicos_os', [
                'servicos_id' => $s->servicos_id,
                'quantidade'  => $s->quantidade,
                'preco'       => $s->preco,
                'subTotal'    => $s->subTotal,
                'os_id'       => $novoId,
            ]);
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return false;
        }

        return $novoId;
    }

    public function add($table, $data, $returnId = false)
    {
        $this->db->insert($table, $data);
        if ($this->db->affected_rows() == '1') {
            if ($returnId == true) {
                return $this->db->insert_id($table);
            }

            return true;
        }

        return false;
    }

    public function edit($table, $data, $fieldID, $ID)
    {
        $this->db->where($fieldID, $ID);
        $this->db->update($table, $data);

        if ($this->db->affected_rows() >= 0) {
            return true;
        }

        return false;
    }

    public function delete($table, $fieldID, $ID)
    {
        $this->db->where($fieldID, $ID);
        $this->db->delete($table);
        if ($this->db->affected_rows() == '1') {
            return true;
        }

        return false;
    }

    public function count($table)
    {
        return $this->db->count_all($table);
    }

    // Autocompletes: devolvem a lista (vazia quando nada casa) e o controller
    // responde em JSON. Cada item mantém label e id, que as telas legadas
    // (jQuery UI) usam, e traz valor (o texto que fica no campo ao escolher) e
    // detalhe (a linha secundária da lista) para o combobox da v5
    // (assets/js/lib/autocomplete.js).

    public function autoCompleteProduto($q)
    {
        return $this->produtosParaAutocomplete($q, false);
    }

    public function autoCompleteProdutoSaida($q)
    {
        return $this->produtosParaAutocomplete($q, true);
    }

    private function produtosParaAutocomplete($q, bool $saida): array
    {
        $this->db->select('idProdutos, descricao, precoVenda, estoque');
        $this->db->limit(25);
        // O OR entre parênteses, para não anular o filtro de saída.
        $this->db->group_start()->like('codDeBarra', $q)->or_like('descricao', $q)->group_end();
        if ($saida) {
            $this->db->where('saida', 1);
        }

        $itens = [];
        foreach ($this->db->get('produtos')->result_array() as $row) {
            $itens[] = [
                'label' => $row['descricao'] . ' | Preço: R$ ' . $row['precoVenda'] . ' | Estoque: ' . $row['estoque'],
                'valor' => $row['descricao'],
                'detalhe' => 'Preço: R$ ' . $row['precoVenda'] . ' · Estoque: ' . $row['estoque'],
                'estoque' => $row['estoque'],
                'id' => $row['idProdutos'],
                'preco' => $row['precoVenda'],
            ];
        }

        return $itens;
    }

    public function autoCompleteCliente($q)
    {
        $this->db->select('idClientes, nomeCliente, telefone, celular, documento');
        $this->db->limit(25);
        $this->db->like('nomeCliente', $q);
        $this->db->or_like('telefone', $q);
        $this->db->or_like('celular', $q);
        $this->db->or_like('documento', $q);

        $itens = [];
        foreach ($this->db->get('clientes')->result_array() as $row) {
            $detalhe = array_filter([$row['documento'], $row['celular'] ?: $row['telefone']], static fn ($v) => (string) $v !== '');
            $itens[] = [
                'label' => $row['nomeCliente'] . ' | Telefone: ' . $row['telefone'] . ' | Celular: ' . $row['celular'] . ' | Documento: ' . $row['documento'],
                'valor' => $row['nomeCliente'],
                'detalhe' => implode(' · ', $detalhe),
                'id' => $row['idClientes'],
            ];
        }

        return $itens;
    }

    public function autoCompleteUsuario($q)
    {
        $this->db->select('idUsuarios, nome, telefone');
        $this->db->limit(25);
        $this->db->like('nome', $q);
        $this->db->where('situacao', 1);

        $itens = [];
        foreach ($this->db->get('usuarios')->result_array() as $row) {
            $itens[] = [
                'label' => $row['nome'] . ' | Telefone: ' . $row['telefone'],
                'valor' => $row['nome'],
                'detalhe' => (string) $row['telefone'],
                'id' => $row['idUsuarios'],
            ];
        }

        return $itens;
    }

    public function autoCompleteTermoGarantia($q)
    {
        $this->db->select('idGarantias, refGarantia');
        $this->db->limit(25);
        $this->db->like('LOWER(refGarantia)', $q);

        $itens = [];
        foreach ($this->db->get('garantias')->result_array() as $row) {
            $itens[] = ['label' => $row['refGarantia'], 'valor' => $row['refGarantia'], 'detalhe' => '', 'id' => $row['idGarantias']];
        }

        return $itens;
    }

    public function autoCompleteServico($q)
    {
        $this->db->select('idServicos, nome, preco');
        $this->db->limit(25);
        $this->db->like('nome', $q);

        $itens = [];
        foreach ($this->db->get('servicos')->result_array() as $row) {
            $itens[] = [
                'label' => $row['nome'] . ' | Preço: R$ ' . $row['preco'],
                'valor' => $row['nome'],
                'detalhe' => 'Preço: R$ ' . $row['preco'],
                'id' => $row['idServicos'],
                'preco' => $row['preco'],
            ];
        }

        return $itens;
    }

    /**
     * Diz se existe o registro com o id, para conferir os ids escolhidos nos
     * autocompletes antes de gravar a OS. Com $ativo, só usuários ativos.
     */
    public function existe(string $tabela, string $chave, int $id, bool $ativo = false): bool
    {
        $this->db->where($chave, $id);
        if ($ativo) {
            $this->db->where('situacao', 1);
        }

        return $this->db->count_all_results($tabela) > 0;
    }

    public function anexar($os, $anexo, $url, $thumb, $path)
    {
        $this->db->set('anexo', $anexo);
        $this->db->set('url', $url);
        $this->db->set('thumb', $thumb);
        $this->db->set('path', $path);
        $this->db->set('os_id', $os);

        return $this->db->insert('anexos');
    }

    public function getAnexos($os)
    {
        $this->db->where('os_id', $os);

        return $this->db->get('anexos')->result();
    }

    public function getAnotacoes($os)
    {
        $this->db->where('os_id', $os);
        $this->db->order_by('idAnotacoes', 'desc');

        return $this->db->get('anotacoes_os')->result();
    }

    public function getCobrancas($id = null)
    {
        $this->db->select('cobrancas.*');
        $this->db->from('cobrancas');
        $this->db->where('os_id', $id);

        return $this->db->get()->result();
    }

    public function criarTextoWhats($textoBase, $troca)
    {
        $procura = ['{CLIENTE_NOME}', '{NUMERO_OS}', '{STATUS_OS}', '{VALOR_OS}', '{DESCRI_PRODUTOS}', '{EMITENTE}', '{TELEFONE_EMITENTE}', '{OBS_OS}', '{DEFEITO_OS}', '{LAUDO_OS}', '{DATA_FINAL}', '{DATA_INICIAL}', '{DATA_GARANTIA}'];
        $textoBase = str_replace($procura, $troca, $textoBase);
        $textoBase = strip_tags($textoBase);
        $textoBase = htmlentities(urlencode($textoBase));

        return $textoBase;
    }

    /**
     * Versão "crua" de criarTextoWhats: substitui as tags e remove HTML, mas
     * NÃO faz urlencode/htmlentities. Usada no envio via Evolution API, onde o
     * texto vai no corpo JSON (não numa URL).
     */
    public function montarTextoWhats($textoBase, $troca)
    {
        $procura = ['{CLIENTE_NOME}', '{NUMERO_OS}', '{STATUS_OS}', '{VALOR_OS}', '{DESCRI_PRODUTOS}', '{EMITENTE}', '{TELEFONE_EMITENTE}', '{OBS_OS}', '{DEFEITO_OS}', '{LAUDO_OS}', '{DATA_FINAL}', '{DATA_INICIAL}', '{DATA_GARANTIA}'];

        return strip_tags(str_replace($procura, $troca, $textoBase));
    }

    /**
     * Monta a mensagem de notificação (texto cru) de uma OS a partir do
     * template configurado, centralizando a construção do array de tags que
     * antes era duplicada na view visualizarOs.php.
     *
     * @param int         $idOs
     * @param string      $textoBase Template (configuracoes.notifica_whats)
     * @param object|null $emitente  Emitente; se null, é carregado do mapos_model
     */
    public function montarNotificacaoOs($idOs, $textoBase, $emitente = null, array $extras = [])
    {
        $os = $this->getById($idOs);
        if (! $os) {
            return '';
        }

        if ($emitente === null) {
            $this->load->model('mapos_model');
            $emitente = $this->mapos_model->getEmitente();
        }

        $valores = $this->valorTotalOS($idOs);
        $total = ($os->desconto != 0 && $valores['valor_desconto'] != 0)
            ? $valores['valor_desconto']
            : ($valores['totalProdutos'] + $valores['totalServico']);

        $troca = [
            $os->nomeCliente,
            $os->idOs,
            $os->status,
            'R$ ' . number_format($total, 2, ',', '.'),
            strip_tags($os->descricaoProduto),
            ($emitente ? $emitente->nome : ''),
            ($emitente ? $emitente->telefone : ''),
            strip_tags($os->observacoes),
            strip_tags($os->defeito),
            strip_tags($os->laudoTecnico),
            dataBr($os->dataFinal),
            date('d/m/Y', strtotime($os->dataInicial)),
            formatar_garantia($os->garantia),
        ];

        // {LINK_ACOMPANHAR}: link público da OS (gera o token só quando a tag é usada)
        if (strpos($textoBase, '{LINK_ACOMPANHAR}') !== false) {
            $this->load->model('acompanhamento_model');
            $textoBase = str_replace('{LINK_ACOMPANHAR}', $this->acompanhamento_model->link($idOs), $textoBase);
        }

        // Tags do atendimento em campo: {TECNICO_NOME}, {DATA_AGENDAMENTO}, {MOTIVO}
        if (strpos($textoBase, '{TECNICO_NOME}') !== false
            || strpos($textoBase, '{DATA_AGENDAMENTO}') !== false
            || strpos($textoBase, '{MOTIVO}') !== false) {
            require_once APPPATH . 'helpers/avisos_atendimento_helper.php';
            $tecnicoNome = '';
            if (! empty($os->tecnico_responsavel)) {
                $u = $this->db->select('nome')->where('idUsuarios', (int) $os->tecnico_responsavel)->get('usuarios')->row();
                $tecnicoNome = $u ? AvisosAtendimento::primeiroNome($u->nome) : '';
            }
            $agendamento = isset($extras['data_agendamento']) ? $extras['data_agendamento'] : ($os->data_agendamento ?? '');
            $textoBase = str_replace(
                ['{TECNICO_NOME}', '{DATA_AGENDAMENTO}', '{MOTIVO}'],
                [$tecnicoNome, AvisosAtendimento::formatarAgendamento($agendamento), trim(strip_tags((string) ($extras['motivo'] ?? '')))],
                $textoBase
            );
        }

        return $this->montarTextoWhats($textoBase, $troca);
    }

    /**
     * Resolve o número de WhatsApp para notificação de um cliente/OS/cobrança:
     * usa o campo dedicado `whatsapp_notificacao` quando preenchido; senão cai
     * no celular (celular_cliente ou celular). Aceita qualquer objeto que
     * carregue esses campos (getById traz clientes.*).
     */
    public function numeroNotificacao($obj)
    {
        if (! is_object($obj)) {
            return '';
        }
        if (! empty($obj->whatsapp_notificacao)) {
            return $obj->whatsapp_notificacao;
        }
        if (! empty($obj->celular_cliente)) {
            return $obj->celular_cliente;
        }
        if (! empty($obj->celular)) {
            return $obj->celular;
        }
        // Sem celular: usa o telefone so se ele for de celular (DDD + 9 + 8 digitos);
        // muitos cadastros antigos tem o celular digitado no campo telefone.
        foreach (['telefone_cliente', 'telefone'] as $campo) {
            if (! empty($obj->$campo) && self::pareceCelular($obj->$campo)) {
                return $obj->$campo;
            }
        }

        return '';
    }

    /** Numero brasileiro de celular: DDD + 9 + 8 digitos (com ou sem +55). */
    public static function pareceCelular($numero)
    {
        $d = preg_replace('/\D+/', '', (string) $numero);
        if (strlen($d) === 13 && strpos($d, '55') === 0) {
            $d = substr($d, 2);
        }

        return strlen($d) === 11 && $d[2] === '9';
    }

    public function valorTotalOS($id = null)
    {
        $totalServico = 0;
        $totalProdutos = 0;
        $valorDesconto = 0;
        $descontoItens = 0;
        if ($servicos = $this->getServicos($id)) {
            foreach ($servicos as $s) {
                $totalServico = $totalServico + osValorDoItem($s);
            }
            $descontoItens += osDescontoDosItens($servicos);
        }
        if ($produtos = $this->getProdutos($id)) {
            foreach ($produtos as $p) {
                $totalProdutos = $totalProdutos + $p->subTotal;
            }
            $descontoItens += osDescontoDosItens($produtos);
        }
        if ($valorDescontoBD = $this->getById($id)) {
            $valorDesconto = $valorDescontoBD->valor_desconto;
        }

        // totalServico e totalProdutos já saem com o desconto individual dos
        // itens (#2880); descontoItens é a soma desses descontos.
        return ['totalServico' => $totalServico, 'totalProdutos' => $totalProdutos, 'valor_desconto' => $valorDesconto, 'descontoItens' => $descontoItens];
    }

    public function isEditable($id = null)
    {
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs')) {
            return false;
        }
        if ($os = $this->getById($id)) {
            $osT = (int) ($os->status === 'Faturado' || $os->status === 'Cancelado' || $os->faturado == 1);
            if ($osT) {
                return $this->data['configuration']['control_editos'] == '1';
            }
        }

        return true;
    }

    public function getQrCode($id, $pixKey, $emitente)
    {
        return $this->pix($id, $pixKey, $emitente)?->getQRCode();
    }

    /**
     * Código PIX "copia e cola" (BR Code) da OS, o mesmo que o QR Code de
     * getQrCode() carrega. Na v4 a tela decodificava a imagem do QR no
     * navegador (jsQR, do rawgit) para obter este texto.
     */
    public function getPixPayload($id, $pixKey, $emitente): ?string
    {
        return $this->pix($id, $pixKey, $emitente)?->getPixCode();
    }

    /**
     * PIX estático com o total da OS (com o desconto, quando houver); null sem
     * chave, sem emitente ou com total zerado.
     */
    private function pix($id, $pixKey, $emitente): ?StaticPayload
    {
        if (empty($id) || empty($pixKey) || empty($emitente)) {
            return null;
        }

        $result = $this->valorTotalOS($id);
        $amount = $result['valor_desconto'] != 0 ? round(floatval($result['valor_desconto']), 2) : round(floatval($result['totalServico'] + $result['totalProdutos']), 2);

        if ($amount <= 0) {
            return null;
        }

        $pix = new StaticPayload();
        $pix
            ->setAmount($amount)
            ->setTid($id)
            ->setDescription(sprintf('%s OS %s', substr($emitente->nome, 0, 18), $id), true)
            ->setPixKey(getPixKeyType($pixKey), $pixKey)
            ->setMerchantName($emitente->nome)
            ->setMerchantCity($emitente->cidade);

        return $pix;
    }

    /**
     * Totais da OS para a tela (osTotais()): produtos, serviços, desconto e
     * total, com a mesma regra de valorTotalOS().
     */
    public function totais(object $os): array
    {
        $soma = $this->valorTotalOS((int) $os->idOs);

        return osTotais((float) $soma['totalProdutos'], (float) $soma['totalServico'], $os->valor_desconto ?? 0, $os->tipo_desconto ?? null, $os->desconto ?? 0, (float) $soma['descontoItens']);
    }

    /**
     * Diz se as colunas do desconto por item (#2880) existem. Uma instalação
     * que ainda não rodou as migrations (Configurações > Atualizar banco)
     * continua funcionando, só sem esse desconto.
     */
    public function descontoPorItemDisponivel(): bool
    {
        return $this->descontoPorItemDisponivel ??= $this->db->field_exists('desconto', 'servicos_os') && $this->db->field_exists('desconto', 'produtos_os');
    }

    /** Linha de produtos_os que pertence à OS, ou null. */
    public function getProdutoDaOs(int $idOs, int $idItem): ?object
    {
        return $this->db->where('idProdutos_os', $idItem)->where('os_id', $idOs)->get('produtos_os', 1)->row() ?: null;
    }

    /** Linha de servicos_os que pertence à OS, ou null. */
    public function getServicoDaOs(int $idOs, int $idItem): ?object
    {
        return $this->db->where('idServicos_os', $idItem)->where('os_id', $idOs)->get('servicos_os', 1)->row() ?: null;
    }

    /** Anexo que pertence à OS, ou null. */
    public function getAnexoDaOs(int $idOs, int $idAnexo): ?object
    {
        return $this->db->where('idAnexos', $idAnexo)->where('os_id', $idOs)->get('anexos', 1)->row() ?: null;
    }

    /** Anotação que pertence à OS, ou null. */
    public function getAnotacaoDaOs(int $idOs, int $idAnotacao): ?object
    {
        return $this->db->where('idAnotacoes', $idAnotacao)->where('os_id', $idOs)->get('anotacoes_os', 1)->row() ?: null;
    }

    /** Produto do cadastro (para conferir o id escolhido e o estoque), ou null. */
    public function getProdutoCadastro(int $id): ?object
    {
        return $this->db->select('idProdutos, descricao, precoVenda, estoque')->where('idProdutos', $id)->get('produtos', 1)->row() ?: null;
    }

    /** Serviço do cadastro, ou null. */
    public function getServicoCadastro(int $id): ?object
    {
        return $this->db->select('idServicos, nome, preco')->where('idServicos', $id)->get('servicos', 1)->row() ?: null;
    }

    /**
     * Tira o desconto da OS. Mudar os itens muda o total, e o desconto antigo
     * (calculado sobre o total anterior) deixaria de bater, como na v4.
     */
    public function zerarDesconto(int $idOs): void
    {
        $this->db->set('desconto', 0)->set('valor_desconto', 0)->set('tipo_desconto', null)->where('idOs', $idOs)->update('os');
    }

    /**
     * Diz se a tabela do histórico existe. Uma instalação que ainda não rodou
     * as migrations (Configurações > Atualizar banco) continua funcionando,
     * só sem histórico.
     */
    public function historicoDisponivel(): bool
    {
        return $this->historicoDisponivel ??= $this->db->table_exists('os_historico');
    }

    /**
     * Registra uma mudança de status da OS. $usuario null = a OS foi aberta
     * pelo cliente na área do cliente. Status igual ao anterior não registra.
     */
    public function registrarStatus(int $idOs, ?string $anterior, string $novo, ?int $usuario): void
    {
        if ($anterior === $novo || ! $this->historicoDisponivel()) {
            return;
        }

        $this->db->insert('os_historico', [
            'os_id' => $idOs,
            'status_anterior' => $anterior,
            'status_novo' => $novo,
            'usuarios_id' => $usuario ?: null,
            'data_hora' => date('Y-m-d H:i:s'),
        ]);
    }

    /** Histórico de status da OS, do mais recente ao mais antigo, com o nome de quem mudou. */
    public function getHistorico(int $idOs): array
    {
        if (! $this->historicoDisponivel()) {
            return [];
        }

        return $this->db
            ->select('os_historico.*, usuarios.nome AS autor')
            ->from('os_historico')
            ->join('usuarios', 'usuarios.idUsuarios = os_historico.usuarios_id', 'left')
            ->where('os_historico.os_id', $idOs)
            ->order_by('os_historico.data_hora', 'desc')
            ->order_by('os_historico.idHistorico', 'desc')
            ->get()
            ->result();
    }

    /* ============================================================= *
     *  Central de Atendimento — listagem unificada com filtros
     *  (situação/aba + busca + período). Reaproveitada na contagem.
     * ============================================================= */

    /**
     * Aplica ao query builder as condições da Central de Atendimento:
     *   - situação (aba): todos, sem_tecnico, em_atendimento, finalizados
     *   - busca: cliente, nº da OS ou descrição
     *   - período: intervalo de dataInicial
     * Define o FROM e o JOIN com clientes (necessário para a busca por nome).
     */
    private function aplicarFiltrosCentral($aba, $filtros = [])
    {
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id', 'left');

        switch ($aba) {
            case 'sem_tecnico':
                $this->db->where('os.tecnico_responsavel IS NULL');
                $this->db->where_not_in('os.status', ['Finalizado', 'Cancelado', 'Faturado']);
                break;
            case 'em_atendimento':
            case 'com_tecnico':
                $this->db->where('os.tecnico_responsavel IS NOT NULL');
                $this->db->where_not_in('os.status', ['Finalizado', 'Cancelado', 'Faturado']);
                break;
            case 'finalizados':
                $this->db->where_in('os.status', ['Finalizado', 'Faturado']);
                break;
            case 'atrasados':
                $this->db->where('os.data_agendamento IS NOT NULL');
                $this->db->where('os.data_agendamento <', date('Y-m-d H:i:s'));
                $this->db->where_not_in('os.status', ['Finalizado', 'Cancelado', 'Faturado']);
                break;
            case 'hoje':
                $this->db->where('os.data_agendamento >=', date('Y-m-d') . ' 00:00:00');
                $this->db->where('os.data_agendamento <=', date('Y-m-d') . ' 23:59:59');
                $this->db->where_not_in('os.status', ['Finalizado', 'Cancelado', 'Faturado']);
                break;
            default: // todos
                $this->db->where_not_in('os.status', ['Finalizado', 'Cancelado', 'Faturado']);
                break;
        }

        // Filtro por tecnico responsavel
        if (! empty($filtros['tecnico'])) {
            $this->db->where('os.tecnico_responsavel', (int) $filtros['tecnico']);
        }

        // Busca por cliente, nº da OS ou descrição
        $busca = isset($filtros['busca']) ? trim((string) $filtros['busca']) : '';
        if ($busca !== '') {
            $this->db->group_start();
            $this->db->like('clientes.nomeCliente', $busca);
            $this->db->or_like('os.descricaoProduto', $busca);
            if (ctype_digit($busca)) {
                $this->db->or_where('os.idOs', (int) $busca);
            }
            $this->db->group_end();
        }

        // Período (data inicial da OS)
        $de  = isset($filtros['data_de'])  ? trim((string) $filtros['data_de'])  : '';
        $ate = isset($filtros['data_ate']) ? trim((string) $filtros['data_ate']) : '';
        if ($de !== '' && strtotime($de)) {
            $this->db->where('DATE(os.dataInicial) >=', date('Y-m-d', strtotime($de)));
        }
        if ($ate !== '' && strtotime($ate)) {
            $this->db->where('DATE(os.dataInicial) <=', date('Y-m-d', strtotime($ate)));
        }
    }

    /**
     * Lista de OS da Central de Atendimento aplicando aba + busca + período.
     */
    public function getOsCentral($aba, $filtros = [], $limite = 20, $offset = 0)
    {
        $this->db->select('os.*, clientes.nomeCliente, clientes.telefone, usuarios.nome as nome_tecnico');
        $this->aplicarFiltrosCentral($aba, $filtros);
        $this->db->join('usuarios', 'usuarios.idUsuarios = os.tecnico_responsavel', 'left');
        $this->db->order_by('os.dataInicial', 'DESC');
        $this->db->limit($limite, $offset);

        $query = $this->db->get();
        return ($query && $query->num_rows() > 0) ? $query->result() : [];
    }

    /**
     * Contagem correspondente a getOsCentral (para a paginação).
     */
    public function countOsCentral($aba, $filtros = [])
    {
        $this->aplicarFiltrosCentral($aba, $filtros);
        $result = $this->db->count_all_results();
        return ($result !== false) ? $result : 0;
    }

    /**
     * Conta OS por status (aceita string única ou array de status).
     * Usado nos indicadores (KPIs) da Central de Atendimento.
     */
    public function contarPorStatus($status)
    {
        if (is_array($status)) {
            $this->db->where_in('status', $status);
        } else {
            $this->db->where('status', $status);
        }
        $r = $this->db->count_all_results('os');

        return ($r !== false) ? $r : 0;
    }

    /**
     * Avisa o modulo de projetos que o status da OS mudou (ADR-015).
     * Nunca propaga erro: a OS nao pode quebrar por causa do projeto.
     */
    public function notificarMudancaStatus(int $idOs, ?string $anterior, string $novo): void
    {
        if ($anterior === $novo) {
            return;
        }
        try {
            $this->load->library('projeto_sync');
            $this->projeto_sync->aposMudarStatusOs($idOs, $anterior, $novo);
        } catch (\Throwable $e) {
            log_message('error', 'projeto_sync falhou na OS ' . $idOs . ': ' . $e->getMessage());
        }
    }

    /** Altera o status da OS (com campos extras) e sincroniza o projeto vinculado. */
    public function alterarStatus(int $idOs, string $novoStatus, array $extra = []): bool
    {
        $atual = $this->db->select('status')->where('idOs', $idOs)->get('os')->row();
        $anterior = $atual ? $atual->status : null;

        $this->db->where('idOs', $idOs);
        $ok = (bool) $this->db->update('os', array_merge($extra, ['status' => $novoStatus]));

        if ($ok) {
            $this->notificarMudancaStatus($idOs, $anterior, $novoStatus);
        }

        return $ok;
    }
}
