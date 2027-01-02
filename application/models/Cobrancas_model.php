<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Cobrancas_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Listagem de cobranças da v5 (#2844), no padrão das listagens (#2852): os
     * mesmos filtros em listar() e contar(). Mais recentes primeiro, com o
     * nome do cliente.
     *
     * @param  array<string, string>  $filtros  pesquisa, status, tipo (os ou venda)
     */
    public function listar(array $filtros, int $limite, int $offset): array
    {
        $this->db->select('cobrancas.*, clientes.nomeCliente');
        $this->aplicarFiltros($filtros);

        return $this->db
            ->join('clientes', 'clientes.idClientes = cobrancas.clientes_id', 'left')
            ->order_by('cobrancas.idCobranca', 'desc')
            ->limit($limite, max(0, $offset))
            ->get()
            ->result();
    }

    /** Total da listagem com os mesmos filtros de listar(). */
    public function contar(array $filtros): int
    {
        $this->aplicarFiltros($filtros);
        $this->db->join('clientes', 'clientes.idClientes = cobrancas.clientes_id', 'left');

        return (int) $this->db->count_all_results();
    }

    /**
     * pesquisa procura no nome do cliente e, se for número, no Nº da cobrança
     * e no id do gateway (o OR fica entre parênteses para não anular os outros
     * filtros); status é o do gateway; tipo separa as de OS das de venda.
     */
    private function aplicarFiltros(array $filtros): void
    {
        $this->db->from('cobrancas');

        $pesquisa = $filtros['pesquisa'] ?? '';
        if ($pesquisa !== '') {
            $this->db->group_start()->like('clientes.nomeCliente', $pesquisa);
            if (ctype_digit($pesquisa)) {
                $this->db->or_where('cobrancas.idCobranca', (int) $pesquisa)->or_where('cobrancas.charge_id', (int) $pesquisa);
            }
            $this->db->group_end();
        }

        if (($filtros['status'] ?? '') !== '') {
            $this->db->where('cobrancas.status', $filtros['status']);
        }

        if (($filtros['tipo'] ?? '') === 'os') {
            $this->db->where('cobrancas.os_id IS NOT NULL', null, false);
        } elseif (($filtros['tipo'] ?? '') === 'venda') {
            $this->db->where('cobrancas.vendas_id IS NOT NULL', null, false);
        }
    }

    /**
     * Todas as cobrancas com nome do cliente (classificacao/filtro de status
     * e feita em PHP pelo cobranca_helper, pois o status depende do gateway).
     */
    public function listarComCliente($busca = '')
    {
        $this->db->select('cobrancas.*, clientes.nomeCliente');
        $this->db->from('cobrancas');
        $this->db->join('clientes', 'clientes.idClientes = cobrancas.clientes_id', 'left');
        if ($busca !== '') {
            $this->db->like('clientes.nomeCliente', $busca);
        }
        $this->db->order_by('cobrancas.idCobranca', 'desc');

        return $this->db->get()->result();
    }

    /**
     * OS (Finalizado/Faturado) e vendas faturadas com algo ainda a cobrar,
     * com cliente e valor (em reais, já com desconto). Documento cobrado só em
     * parte (cobrança por item) aparece com o valor do que falta.
     * Cobranças canceladas não contam. Ordenadas das mais antigas.
     */
    public function aCobrar($busca = '')
    {
        get_instance()->load->helper('cobranca');

        $like = '';
        $binds = [];
        if ($busca !== '') {
            $like = ' AND c.nomeCliente LIKE ?';
            // O bind já é escapado pelo driver: aqui só se prefixa os curingas do
            // LIKE. escape_like_str() escapa de novo e uma barra invertida na
            // busca virava padrão errado.
            $binds[] = '%' . addcslashes($busca, '%_\\') . '%';
        }

        // Cobrança ativa (não cancelada) que cobre o documento inteiro / só alguns itens.
        $ativa = 'LOWER(cb.status) NOT IN (' . implode(',', array_map([$this->db, 'escape'], cobranca_status_cancelados())) . ')';
        $porItem = $this->db->field_exists('itens_ref', 'cobrancas');
        $inteira = $porItem ? "$ativa AND (cb.itens_ref IS NULL OR cb.itens_ref = '')" : $ativa;
        $parcial = $porItem ? "$ativa AND cb.itens_ref <> ''" : '0';

        $osTotal = '(COALESCE((SELECT SUM(po.subTotal) FROM produtos_os po WHERE po.os_id = os.idOs),0)'
            . ' + COALESCE((SELECT SUM(' . $this->valorServicoSql('so') . ') FROM servicos_os so WHERE so.os_id = os.idOs),0))';
        $sqlOs = "SELECT 'os' AS tipo, os.idOs AS ref_id, os.lancamento AS lancamento_id, c.nomeCliente, os.dataFinal AS data_ref,
                CASE WHEN os.desconto <> 0 AND os.valor_desconto <> 0 THEN os.valor_desconto ELSE $osTotal END AS valor,
                $osTotal AS bruto,
                (SELECT GROUP_CONCAT(cb.itens_ref) FROM cobrancas cb WHERE cb.os_id = os.idOs AND $parcial) AS cobrados
            FROM os JOIN clientes c ON c.idClientes = os.clientes_id
            WHERE (os.status IN ('Finalizado','Faturado') OR os.faturado = 1)
              AND os.status <> 'Cancelado'
              AND NOT EXISTS (SELECT 1 FROM cobrancas cb WHERE cb.os_id = os.idOs AND $inteira)$like";

        $vTotal = 'COALESCE((SELECT SUM(iv.subTotal) FROM itens_de_vendas iv WHERE iv.vendas_id = vendas.idVendas),0)';
        $sqlV = "SELECT 'venda' AS tipo, vendas.idVendas AS ref_id, vendas.lancamentos_id AS lancamento_id, c.nomeCliente, vendas.dataVenda AS data_ref,
                CASE WHEN vendas.valor_desconto <> 0 THEN vendas.valor_desconto ELSE $vTotal END AS valor,
                $vTotal AS bruto,
                (SELECT GROUP_CONCAT(cb.itens_ref) FROM cobrancas cb WHERE cb.vendas_id = vendas.idVendas AND $parcial) AS cobrados
            FROM vendas JOIN clientes c ON c.idClientes = vendas.clientes_id
            WHERE vendas.faturado = 1
              AND NOT EXISTS (SELECT 1 FROM cobrancas cb WHERE cb.vendas_id = vendas.idVendas AND $inteira)$like";

        $rows = $this->db->query("($sqlOs) UNION ALL ($sqlV) ORDER BY data_ref ASC", array_merge($binds, $binds))->result();

        foreach ($rows as $r) {
            if ($r->cobrados) {
                $r->valor = $this->valorRestante($r);
                $r->parcial = true;
            }
        }

        return $this->semRecebidos(array_values(array_filter($rows, static function ($r) {
            return (float) $r->valor > 0;
        })));
    }

    /**
     * Valor de um serviço da OS em SQL: o subTotal gravado quando o serviço tem
     * desconto individual (#2880), senão preço x quantidade. Sem as colunas do
     * desconto por item (migration não rodada), só preço x quantidade.
     */
    private function valorServicoSql(string $alias): string
    {
        $bruto = "{$alias}.preco * {$alias}.quantidade";
        if (! $this->db->field_exists('desconto', 'servicos_os')) {
            return $bruto;
        }

        return "CASE WHEN {$alias}.desconto > 0 THEN {$alias}.subTotal ELSE {$bruto} END";
    }

    /** Valor (com desconto proporcional) dos itens ainda não cobrados de um documento. */
    private function valorRestante($r)
    {
        $cobrados = array_flip(array_filter(explode(',', (string) $r->cobrados)));
        $itens = $r->tipo === 'os'
            ? $this->db->query("SELECT CONCAT('p:', idProdutos_os) AS chave, subTotal AS valor FROM produtos_os WHERE os_id = ?
                UNION ALL SELECT CONCAT('s:', idServicos_os), " . $this->valorServicoSql('servicos_os') . ' FROM servicos_os WHERE os_id = ?', [$r->ref_id, $r->ref_id])->result()
            : $this->db->query("SELECT CONCAT('p:', idItens) AS chave, subTotal AS valor FROM itens_de_vendas WHERE vendas_id = ?", [$r->ref_id])->result();

        $resta = 0.0;
        foreach ($itens as $i) {
            if (! isset($cobrados[$i->chave])) {
                $resta += (float) $i->valor;
            }
        }
        $fator = (float) $r->bruto > 0 ? (float) $r->valor / (float) $r->bruto : 1.0;

        return round($resta * $fator, 2);
    }

    public function getById($id)
    {
        $this->db->select('cobrancas.*, clientes.*');
        $this->db->from('cobrancas');
        $this->db->where('cobrancas.idCobranca', $id);
        $this->db->join('clientes', 'clientes.idClientes = cobrancas.clientes_id', 'left');
        $this->db->limit(1);

        return $this->db->get()->row();
    }

    public function getByOs($id)
    {
        $this->db->select('cobrancas.*, clientes.*, os.*');
        $this->db->distinct();
        $this->db->from('cobrancas');
        $this->db->join('os', 'os.idOs = cobrancas.os_id');
        $this->db->join('clientes', 'clientes.idClientes = cobrancas.clientes_id', 'left');
        $this->db->where('cobrancas.charge_id', $id);

        return $this->db->get()->row();
    }

    public function getByVendas($id)
    {
        $this->db->select('cobrancas.*, clientes.*, vendas.*');
        $this->db->distinct();
        $this->db->from('cobrancas');
        $this->db->join('vendas', 'vendas.idVendas = cobrancas.vendas_id');
        $this->db->join('clientes', 'clientes.idClientes = cobrancas.clientes_id', 'left');
        $this->db->where('cobrancas.charge_id', $id);

        return $this->db->get()->row();
    }

    /**
     * Cobrança pelo id da fatura do gateway (charge_id), com dados do cliente.
     * Usada pelo webhook para localizar a cobrança que foi paga.
     */
    public function getByChargeId($chargeId)
    {
        $this->db->select('cobrancas.*, clientes.*');
        $this->db->from('cobrancas');
        $this->db->where('cobrancas.charge_id', $chargeId);
        $this->db->join('clientes', 'clientes.idClientes = cobrancas.clientes_id', 'left');
        $this->db->limit(1);

        return $this->db->get()->row();
    }

    /**
     * Receitas no financeiro de cada OS/venda. OS: pelo vínculo os.lancamento
     * ou pela descrição da fatura. Venda: por vendas_id ou vendas.lancamentos_id.
     *
     * @param  array<int, int>  $os      idOs => os.lancamento (0 se não houver)
     * @param  array<int, int>  $vendas  idVendas => vendas.lancamentos_id (0 se não houver)
     * @return array{os: array<int, list<object>>, venda: array<int, list<object>>}
     */
    private function lancamentosDaOrigem(array $os, array $vendas, bool $travar = false): array
    {
        require_once APPPATH . 'helpers/os_helper.php';
        require_once APPPATH . 'helpers/vendas_helper.php';

        $descricoes = [];
        foreach (array_keys($os) as $id) {
            foreach (osDescricoesDaFatura((int) $id) as $d) {
                $descricoes[$d] = (int) $id;
            }
        }

        $condicoes = [];
        $binds = [];
        foreach ([
            'vendas_id' => array_keys($vendas),
            'idLancamentos' => array_filter(array_merge(array_values($os), array_values($vendas))),
            'descricao' => array_keys($descricoes),
        ] as $coluna => $valores) {
            if ($valores) {
                $condicoes[] = $coluna . ' IN (' . implode(',', array_fill(0, count($valores), '?')) . ')';
                $binds = array_merge($binds, array_values($valores));
            }
        }

        $mapa = ['os' => [], 'venda' => []];
        if (! $condicoes) {
            return $mapa;
        }

        $sql = "SELECT * FROM lancamentos WHERE tipo = 'receita' AND (" . implode(' OR ', $condicoes) . ') ORDER BY data_vencimento, idLancamentos';
        if ($travar && ($this->db->dbdriver ?? '') === 'mysqli') {
            $sql .= ' FOR UPDATE';
        }

        $osPorLancamento = array_flip(array_filter($os));
        $vendaPorLancamento = array_flip(array_filter($vendas));
        foreach ($this->db->query($sql, $binds)->result() as $l) {
            $idOs = $osPorLancamento[$l->idLancamentos] ?? $descricoes[$l->descricao] ?? null;
            if ($idOs !== null) {
                $mapa['os'][$idOs][] = $l;
            }
            $idVenda = isset($vendas[(int) $l->vendas_id]) ? (int) $l->vendas_id : ($vendaPorLancamento[$l->idLancamentos] ?? null);
            if ($idVenda !== null) {
                $mapa['venda'][$idVenda][] = $l;
            }
        }

        return $mapa;
    }

    /**
     * Registra no financeiro o valor pago da cobrança: baixa os lançamentos em
     * aberto da OS/venda, do vencimento mais antigo ao mais novo. Pagamento
     * menor que o lançamento (parcela, cobrança por item) divide a linha: uma
     * baixada com o valor pago e a original em aberto com o restante.
     * Chamar dentro de uma transação. Retorna quantos lançamentos baixou.
     */
    public function darBaixaLancamento($cobranca)
    {
        if (! $cobranca || ! $this->db->table_exists('lancamentos')) {
            return 0;
        }
        require_once APPPATH . 'helpers/financeiro_helper.php';

        // O ISS retido não está no boleto, mas quita a sua parte do lançamento.
        $restante = round((float) ($cobranca->total ?? 0) / 100 + (float) ($cobranca->valor_iss_retido ?? 0), 2);

        if (! empty($cobranca->vendas_id)) {
            $id = (int) $cobranca->vendas_id;
            $venda = $this->db->query('SELECT lancamentos_id FROM vendas WHERE idVendas = ?', [$id])->row();
            $lancamentos = $this->lancamentosDaOrigem([], [$id => (int) ($venda->lancamentos_id ?? 0)], true)['venda'][$id] ?? [];
        } elseif (! empty($cobranca->os_id)) {
            $id = (int) $cobranca->os_id;
            $os = $this->db->query('SELECT lancamento FROM os WHERE idOs = ?', [$id])->row();
            $lancamentos = $this->lancamentosDaOrigem([$id => (int) ($os->lancamento ?? 0)], [], true)['os'][$id] ?? [];
        } else {
            return 0;
        }

        // A parcela paga quita primeiro a conta de mesmo vencimento.
        $vence = substr((string) ($cobranca->expire_at ?? ''), 0, 10);
        usort($lancamentos, static fn ($a, $b) => (substr((string) $b->data_vencimento, 0, 10) === $vence) <=> (substr((string) $a->data_vencimento, 0, 10) === $vence));

        $baixa = ['baixado' => 1, 'data_pagamento' => date('Y-m-d'), 'forma_pgto' => 'Boleto'];
        $baixados = 0;
        foreach ($lancamentos as $l) {
            if ($restante < 0.01) {
                break;
            }
            if ((int) $l->baixado === 1) {
                continue;
            }
            $liquido = financeiroLiquido($l);
            if ($restante + 0.01 >= $liquido) {
                $this->db->where('idLancamentos', $l->idLancamentos)->update('lancamentos', $baixa);
                $restante = round($restante - $liquido, 2);
            } else {
                $pago = (array) $l;
                unset($pago['idLancamentos']);
                $this->db->insert('lancamentos', array_merge($pago, $baixa, ['valor' => $restante, 'desconto' => 0, 'valor_desconto' => $restante]));
                $this->db->where('idLancamentos', $l->idLancamentos)->update('lancamentos', [
                    'valor' => round((float) $l->valor - $restante, 2),
                    'valor_desconto' => round($liquido - $restante, 2),
                ]);
                $restante = 0.0;
            }
            $baixados++;
        }

        return $baixados;
    }

    /**
     * Tira de "A cobrar" as OS/vendas já recebidas no financeiro: têm
     * lançamento e nenhum em aberto.
     */
    private function semRecebidos(array $rows): array
    {
        $links = ['os' => [], 'venda' => []];
        foreach ($rows as $r) {
            $links[$r->tipo][(int) $r->ref_id] = (int) ($r->lancamento_id ?? 0);
        }
        $mapa = $this->lancamentosDaOrigem($links['os'], $links['venda']);

        return array_values(array_filter($rows, static function ($r) use ($mapa) {
            $lancamentos = $mapa[$r->tipo][(int) $r->ref_id] ?? [];
            $abertos = array_filter($lancamentos, static function ($l) {
                return (int) $l->baixado !== 1;
            });

            return ! $lancamentos || $abertos || array_sum(array_column($lancamentos, 'valor')) + 0.01 < (float) $r->valor;
        }));
    }

    /**
     * Cobrança ativa (não cancelada) vinculada a uma nota fiscal.
     * Usada para bloquear boleto duplicado e exibir o boleto na OS.
     */
    public function getByNota($idNota)
    {
        return $this->db
            ->where('nota_id', $idNota)
            ->where_not_in('status', ['CANCELLED', 'cancelada'])
            ->order_by('idCobranca', 'DESC')
            ->limit(1)
            ->get('cobrancas')
            ->row();
    }

    /**
     * Mapa de cobranças indexado por nota_id, para a aba de notas da OS.
     */
    public function getByNotaIds(array $ids)
    {
        $mapa = [];
        if (empty($ids)) {
            return $mapa;
        }
        $rows = $this->db
            ->where_in('nota_id', $ids)
            ->order_by('idCobranca', 'ASC')
            ->get('cobrancas')
            ->result();
        foreach ($rows as $row) {
            // A última cobrança (maior id) prevalece por nota.
            $mapa[$row->nota_id] = $row;
        }

        return $mapa;
    }

    /**
     * Mapa nota_id => LISTA de cobranças (todas as parcelas), para a aba de
     * notas da OS exibir cada boleto do parcelamento.
     */
    public function getListByNotaIds(array $ids)
    {
        $mapa = [];
        if (empty($ids)) {
            return $mapa;
        }
        $rows = $this->db
            ->where_in('nota_id', $ids)
            ->order_by('idCobranca', 'ASC')
            ->get('cobrancas')
            ->result();
        foreach ($rows as $row) {
            $mapa[$row->nota_id][] = $row;
        }

        return $mapa;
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

    public function atualizarStatus($idCobranca)
    {
        $cobranca = $this->getById($idCobranca);
        if (empty($cobranca)) {
            return $this->session->set_flashdata('error', 'Cobrança não existe!');
        }

        $gatewayDePagamento = $cobranca->payment_gateway;
        $this->carregarGateway($gatewayDePagamento);

        $result = $this->PaymentGateway->atualizarDados($cobranca->idCobranca);

        return $result;
    }

    public function confirmarPagamento($idCobranca)
    {
        $cobranca = $this->getById($idCobranca);
        if (empty($cobranca)) {
            return $this->session->set_flashdata('error', 'Cobrança não existe!');
        }

        $gatewayDePagamento = $cobranca->payment_gateway;
        $this->carregarGateway($gatewayDePagamento);

        $result = $this->PaymentGateway->confirmarPagamento($cobranca->idCobranca);

        return $result;
    }

    public function cancelarPagamento($idCobranca)
    {
        $cobranca = $this->getById($idCobranca);
        if (empty($cobranca)) {
            return $this->session->set_flashdata('error', 'Cobrança não existe!');
        }

        $gatewayDePagamento = $cobranca->payment_gateway;
        $this->carregarGateway($gatewayDePagamento);

        $result = $this->PaymentGateway->cancelar($cobranca->idCobranca);

        return $result;
    }

    public function enviarEmail($idCobranca)
    {
        $cobranca = $this->getById($idCobranca);
        if (empty($cobranca)) {
            return $this->session->set_flashdata('error', 'Cobrança não existe!');
        }

        $gatewayDePagamento = $cobranca->payment_gateway;
        $this->carregarGateway($gatewayDePagamento);

        $result = $this->PaymentGateway->enviarPorEmail($cobranca->idCobranca);

        return $result;
    }

    /**
     * Carrega a biblioteca do gateway da cobrança como PaymentGateway. O nome
     * vem do banco e tem de ser um dos gateways configurados; senão (gateway
     * removido da configuração, registro adulterado) é uma exceção que a tela
     * mostra como aviso, e não um erro 500 do carregador de bibliotecas.
     *
     * @throws Exception
     */
    private function carregarGateway($nome): void
    {
        $this->load->config('payment_gateways');
        if (! cobrancaGatewayValido($nome, $this->config->item('payment_gateways'))) {
            throw new Exception('O gateway de pagamento desta cobrança (' . (is_scalar($nome) && $nome !== '' ? $nome : 'não informado') . ') não está configurado.');
        }

        $this->load->library("Gateways/$nome", null, 'PaymentGateway');
    }
}
