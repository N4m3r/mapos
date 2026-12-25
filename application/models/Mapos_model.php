<?php

class Mapos_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    public function get($table, $fields, $where = '', $perpage = 0, $start = 0, $one = false, $array = 'array')
    {
        $this->db->select($fields);
        $this->db->from($table);
        $this->db->limit($perpage, $start);
        if ($where) {
            $this->db->where($where);
        }

        $query = $this->db->get();

        $result = ! $one ? $query->result() : $query->row();

        return $result;
    }

    public function getById($id)
    {
        $this->db->from('usuarios');
        $this->db->select('usuarios.*, permissoes.nome as permissao');
        $this->db->join('permissoes', 'permissoes.idPermissao = usuarios.permissoes_id', 'left');
        $this->db->where('idUsuarios', $id);
        $this->db->limit(1);

        return $this->db->get()->row();
    }

    public function alterarSenha($senha)
    {
        $this->db->set('senha', password_hash($senha, PASSWORD_DEFAULT));
        if ($this->db->field_exists('senha_forca', 'usuarios')) {
            $this->db->set('senha_forca', senha_forca($senha));
        }
        // A pessoa escolheu a propria senha: acabou a senha temporaria
        if ($this->db->field_exists('senha_temporaria', 'usuarios')) {
            $this->db->set('senha_temporaria', 0);
            $this->db->set('senha_temporaria_expira', null);
        }
        $this->db->where('idUsuarios', $this->session->userdata('id_admin'));
        $this->db->update('usuarios');

        if ($this->db->affected_rows() >= 0) {
            // As outras sessões do painel deste usuário deixam de valer (#2879);
            // a atual segue com a versão nova.
            $versao = $this->invalidarSessoes((int) $this->session->userdata('id_admin'));
            if ($versao !== null) {
                $this->session->set_userdata('sessao_versao', $versao);
            }

            // As sessões da API deste usuário deixam de renovar (#2869).
            $this->load->library('Refresh_token');
            $this->refresh_token->revogarDoUsuario((int) $this->session->userdata('id_admin'));
            $this->load->library('Authorization_Token');
            $this->authorization_token->incrementarVersao('usuarios', 'idUsuarios', (int) $this->session->userdata('id_admin'));

            return true;
        }

        return false;
    }

    /**
     * Soma 1 à versão de sessão do usuário: as sessões do painel abertas com a
     * versão anterior caem na próxima requisição (#2879). Devolve a versão nova,
     * ou null se a migration ainda não rodou (nada a invalidar).
     */
    public function invalidarSessoes(int $idUsuario): ?int
    {
        if (! $this->db->field_exists('sessao_versao', 'usuarios')) {
            return null;
        }

        $this->db->set('sessao_versao', 'sessao_versao + 1', false)->where('idUsuarios', $idUsuario)->update('usuarios');

        $linha = $this->db->select('sessao_versao')->where('idUsuarios', $idUsuario)->limit(1)->get('usuarios')->row();

        return (int) ($linha->sessao_versao ?? 0);
    }

    /**
     * Estado atual do usuário da sessão do painel, lido do banco a cada
     * requisição (#2879): conta ativa, expiração, grupo e versão da sessão.
     * Devolve null se o usuário não existe mais.
     *
     * @return array{situacao: int, expirada: bool, permissoes_id: int, grupo_ativo: bool, versao: int, exige_2fa_cadastro: bool}|null
     */
    public function estadoDaSessao(int $idUsuario): ?array
    {
        // Colunas de migrations recentes só entram se já existirem.
        $campos = 'situacao, dataExpiracao, permissoes_id';
        foreach (['totp_ativado_em', 'sessao_versao'] as $coluna) {
            if ($this->db->field_exists($coluna, 'usuarios')) {
                $campos .= ', ' . $coluna;
            }
        }
        $usuario = $this->db->select($campos)->where('idUsuarios', $idUsuario)->limit(1)->get('usuarios')->row();

        if (! $usuario) {
            return null;
        }

        $grupo = (int) $usuario->permissoes_id;

        return [
            'situacao' => (int) $usuario->situacao,
            'expirada' => contaExpirada($usuario->dataExpiracao),
            'permissoes_id' => $grupo,
            'grupo_ativo' => $this->grupoAtivo($grupo),
            'versao' => (int) ($usuario->sessao_versao ?? 0),
            'exige_2fa_cadastro' => ! ($usuario->totp_ativado_em ?? null) && $this->grupoExige2fa($grupo),
        ];
    }

    public function pesquisar($termo)
    {
        $data = [];
        $termo = trim((string) $termo);
        // So os digitos: acha "(11) 98888-7777" buscando 11988887777, e CPF/CNPJ sem pontuacao
        $digitos = preg_replace('/[^0-9]/', '', $termo);
        $comeca = $this->db->escape($this->db->escape_like_str($termo) . '%');

        // buscando clientes
        $this->db->group_start();
        $this->db->like('nomeCliente', $termo);
        $this->db->or_like('telefone', $termo);
        $this->db->or_like('celular', $termo);
        $this->db->or_like('documento', $termo);
        if (strlen($digitos) >= 3) {
            $padrao = $this->db->escape('%' . $digitos . '%');
            foreach (['telefone', 'celular', 'documento'] as $campo) {
                $this->db->or_where($this->somenteDigitosSql($campo) . ' LIKE ' . $padrao, null, false);
            }
        }
        $this->db->group_end();
        $this->db->order_by("nomeCliente LIKE {$comeca}", 'DESC', false);
        $this->db->order_by('nomeCliente', 'ASC');
        $this->db->limit(15);
        $data['clientes'] = $this->db->get('clientes')->result();

        // buscando os (numero exato primeiro); o nome do cliente também vale, como na paleta Ctrl+K
        $this->db->select('os.*');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id', 'left');
        $this->db->group_start();
        $this->db->like('os.idOs', $termo);
        $this->db->or_like('os.descricaoProduto', $termo);
        $this->db->or_like('clientes.nomeCliente', $termo);
        $this->db->group_end();
        if (ctype_digit($termo)) {
            $this->db->order_by('os.idOs = ' . (int) $termo, 'DESC', false);
        }
        $this->db->order_by('os.idOs', 'DESC');
        $this->db->limit(15);
        $data['os'] = $this->db->get('os')->result();

        // buscando produtos (codigo de barras exato, depois descricao que comeca com o termo)
        $this->db->like('codDeBarra', $termo);
        $this->db->or_like('descricao', $termo);
        $this->db->order_by('codDeBarra = ' . $this->db->escape($termo), 'DESC', false);
        $this->db->order_by("descricao LIKE {$comeca}", 'DESC', false);
        $this->db->order_by('descricao', 'ASC');
        $this->db->limit(50);
        $data['produtos'] = $this->db->get('produtos')->result();

        //buscando serviços
        $this->db->like('nome', $termo);
        $this->db->order_by("nome LIKE {$comeca}", 'DESC', false);
        $this->db->order_by('nome', 'ASC');
        $this->db->limit(15);
        $data['servicos'] = $this->db->get('servicos')->result();

        return $data;
    }

    /** Expressao SQL que remove a pontuacao comum de telefone/CPF/CNPJ de uma coluna. */
    private function somenteDigitosSql($coluna)
    {
        $sql = '`' . $coluna . '`';
        foreach (['(', ')', '-', '.', '/', ' ', '+'] as $c) {
            $sql = "REPLACE({$sql}, '{$c}', '')";
        }

        return $sql;
    }

    /**
     * Busca da paleta Ctrl+K: poucos resultados por grupo e só as colunas que
     * a lista mostra. Cada consulta agrupa seus OR; o Query Builder escapa % e _ do termo.
     *
     * @return array{clientes: list<object>, os: list<object>, produtos: list<object>, servicos: list<object>}
     */
    public function buscaRapida(string $termo, int $limite = 5): array
    {
        $dados = [];

        $dados['clientes'] = $this->db->select('idClientes, nomeCliente, documento, telefone, celular')
            ->group_start()->like('nomeCliente', $termo)->or_like('documento', $termo)->or_like('telefone', $termo)->or_like('celular', $termo)->group_end()
            ->order_by('nomeCliente')->limit($limite)->get('clientes')->result();

        $dados['os'] = $this->db->select('os.idOs, os.status, clientes.nomeCliente')
            ->join('clientes', 'clientes.idClientes = os.clientes_id', 'left')
            ->group_start()->like('os.idOs', $termo)->or_like('clientes.nomeCliente', $termo)->or_like('os.descricaoProduto', $termo)->group_end()
            ->order_by('os.idOs', 'DESC')->limit($limite)->get('os')->result();

        $dados['produtos'] = $this->db->select('idProdutos, descricao, precoVenda, estoque')
            ->group_start()->like('descricao', $termo)->or_like('codDeBarra', $termo)->group_end()
            ->order_by('descricao')->limit($limite)->get('produtos')->result();

        $dados['servicos'] = $this->db->select('idServicos, nome, preco')
            ->like('nome', $termo)
            ->order_by('nome')->limit($limite)->get('servicos')->result();

        return $dados;
    }

    public function add($table, $data)
    {
        $this->db->insert($table, $data);
        if ($this->db->affected_rows() == '1') {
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

    public function getOsAbertas()
    {
        $this->db->select('os.*, clientes.nomeCliente');
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->where('os.status', 'Aberto');
        $this->db->limit(10);

        return $this->db->get()->result();
    }

    public function getOsAndamento()
    {
        $this->db->select('os.*, clientes.nomeCliente');
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->where('os.status', 'Em Andamento');
        $this->db->limit(10);

        return $this->db->get()->result();
    }

    /*
     * Painel inicial da v5 (#2847).
     */

    /**
     * Quantidade de OS ou de vendas por status.
     *
     * @return array<string, int>  status => quantidade
     */
    public function contarPorStatus(string $tabela): array
    {
        if (! in_array($tabela, ['os', 'vendas'], true)) {
            throw new InvalidArgumentException("Tabela sem status no painel: {$tabela}");
        }

        $contagem = [];
        foreach ($this->db->select('status, COUNT(*) AS total')->group_by('status')->get($tabela)->result() as $linha) {
            $contagem[(string) $linha->status] = (int) $linha->total;
        }

        return $contagem;
    }
    
    /**
     * Quantidade e valor das OS por status (#3037), opcionalmente só as abertas
     * (os.dataInicial) num intervalo — o filtro de mês do gráfico do painel. O
     * valor é o mesmo "valor da OS" das telas (o desconto total quando há; senão
     * produtos + serviços, já com o desconto por item).
     *
     * @return array<string, array{qtd: int, valor: float}>  status => resumo
     */
    public function osResumoPorStatus(?string $inicio = null, ?string $fim = null): array
    {
        // Com o desconto individual dos itens (#2880), o valor do item é o subTotal gravado.
        $valorProduto = 'produtos_os.preco * produtos_os.quantidade';
        $valorServico = 'servicos_os.preco * servicos_os.quantidade';
        if ($this->db->field_exists('desconto', 'produtos_os') && $this->db->field_exists('desconto', 'servicos_os')) {
            $valorProduto = "CASE WHEN produtos_os.desconto > 0 THEN produtos_os.subTotal ELSE {$valorProduto} END";
            $valorServico = "CASE WHEN servicos_os.desconto > 0 THEN servicos_os.subTotal ELSE {$valorServico} END";
        }

        $valorOs = "CASE WHEN os.valor_desconto > 0 THEN os.valor_desconto ELSE "
            . "COALESCE((SELECT SUM({$valorProduto}) FROM produtos_os WHERE produtos_os.os_id = os.idOs), 0) + "
            . "COALESCE((SELECT SUM({$valorServico}) FROM servicos_os WHERE servicos_os.os_id = os.idOs), 0) END";

        $this->db->select("os.status AS status, COUNT(*) AS qtd, SUM({$valorOs}) AS valor", false)->from('os');
        if ($inicio !== null) {
            $this->db->where('os.dataInicial >=', $inicio);
        }
        if ($fim !== null) {
            $this->db->where('os.dataInicial <=', $fim);
        }
        $this->db->group_by('os.status');

        $resumo = [];
        foreach ($this->db->get()->result() as $linha) {
            $resumo[(string) $linha->status] = ['qtd' => (int) $linha->qtd, 'valor' => round((float) $linha->valor, 2)];
        }

        return $resumo;
    }

    /**
     * OS nos status pedidos, da entrega mais próxima para a mais distante (sem
     * data de entrega no fim), para a lista do painel. Com $inicio/$fim, só as
     * abertas no intervalo (os.dataInicial), para a lista seguir o mês (#3037).
     */
    public function osParaPainel(array $status, int $limite, ?string $inicio = null, ?string $fim = null): array
    {
        $this->db
            ->select('os.idOs, os.status, os.dataFinal, os.clientes_id, clientes.nomeCliente')
            ->from('os')
            ->join('clientes', 'clientes.idClientes = os.clientes_id', 'left')
            ->where_in('os.status', $status);
        if ($inicio !== null) {
            $this->db->where('os.dataInicial >=', $inicio);
        }
        if ($fim !== null) {
            $this->db->where('os.dataInicial <=', $fim);
        }

        return $this->db
            // Sem data (ou "zero" de 1969/1970 de versões antigas) vai para o fim.
            ->order_by("(os.dataFinal IS NULL OR os.dataFinal <= '1970-01-02')", 'ASC', false)
            ->order_by('os.dataFinal', 'ASC')
            ->order_by('os.idOs', 'DESC')
            ->limit($limite)
            ->get()
            ->result();
    }

    /** Vendas nos status pedidos, da mais recente para a mais antiga. */
    public function vendasParaPainel(array $status, int $limite): array
    {
        return $this->db
            ->select('vendas.idVendas, vendas.status, vendas.dataVenda, vendas.clientes_id, clientes.nomeCliente')
            ->from('vendas')
            ->join('clientes', 'clientes.idClientes = vendas.clientes_id', 'left')
            ->where_in('vendas.status', $status)
            ->order_by('vendas.idVendas', 'DESC')
            ->limit($limite)
            ->get()
            ->result();
    }

    /**
     * Produtos no estoque mínimo ou abaixo dele (só os que têm mínimo), os que
     * estão mais abaixo primeiro.
     */
    public function produtosEstoqueBaixo(int $limite): array
    {
        return $this->db
            ->select('idProdutos, descricao, estoque, estoqueMinimo')
            ->from('produtos')
            ->where('estoqueMinimo >', 0)
            ->where('estoque <= estoqueMinimo', null, false)
            ->order_by('(estoque - estoqueMinimo)', 'ASC', false)
            ->order_by('descricao', 'ASC')
            ->limit($limite)
            ->get()
            ->result();
    }

    public function calendario($start, $end, $status = null)
    {
        // Com o desconto individual dos itens (#2880), o valor do item é o subTotal gravado.
        $valorProduto = 'produtos_os.preco * produtos_os.quantidade';
        $valorServico = 'servicos_os.preco * servicos_os.quantidade';
        if ($this->db->field_exists('desconto', 'produtos_os') && $this->db->field_exists('desconto', 'servicos_os')) {
            $valorProduto = "CASE WHEN produtos_os.desconto > 0 THEN produtos_os.subTotal ELSE {$valorProduto} END";
            $valorServico = "CASE WHEN servicos_os.desconto > 0 THEN servicos_os.subTotal ELSE {$valorServico} END";
        }

        $this->db->select(
            "os.*,
            clientes.nomeCliente,
            COALESCE((SELECT SUM({$valorProduto}) FROM produtos_os WHERE produtos_os.os_id = os.idOs), 0) totalProdutos,
            COALESCE((SELECT SUM({$valorServico}) FROM servicos_os WHERE servicos_os.os_id = os.idOs), 0) totalServicos"
        );
        $this->db->from('os');
        $this->db->join('clientes', 'clientes.idClientes = os.clientes_id');
        $this->db->join('produtos_os', 'produtos_os.os_id = os.idOs', 'left');
        $this->db->join('servicos_os', 'servicos_os.os_id = os.idOs', 'left');
        $this->db->where('os.dataFinal >=', $start);
        $this->db->where('os.dataFinal <=', $end);
        $this->db->group_by('os.idOs');

        if (! empty($status)) {
            $this->db->where('os.status', $status);
        }

        return $this->db->get()->result();
    }

    public function getProdutosMinimo()
    {
        $sql = 'SELECT * FROM produtos WHERE estoque <= estoqueMinimo AND estoqueMinimo > 0 LIMIT 10';

        return $this->db->query($sql)->result();
    }

    public function getOsEstatisticas()
    {
        $sql = 'SELECT status, COUNT(status) as total FROM os GROUP BY status ORDER BY status';

        return $this->db->query($sql)->result();
    }

    public function getEstatisticasFinanceiro()
    {
        $sql = "SELECT SUM(CASE WHEN baixado = 1 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) as total_receita,
                       SUM(CASE WHEN baixado = 1 AND tipo = 'despesa' THEN valor END) as total_despesa,
                       SUM(CASE WHEN baixado = 0 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) as total_receita_pendente,
                       SUM(CASE WHEN baixado = 0 AND tipo = 'despesa' THEN valor END) as total_despesa_pendente FROM lancamentos";
        $query = $this->db->query($sql);

        return $query !== false ? $query->row() : false;
    }

    /**
     * Mesmo resultado de getEstatisticasFinanceiroMes, getEstatisticasFinanceiroDia e
     * getEstatisticasFinanceiroMesInadimplencia, mas numa unica leitura de lancamentos
     * (as tres filtram o mesmo ano). Retorna ['mes' => row, 'dia' => row, 'inadimplencia' => row]
     * com os mesmos nomes de coluna das funcoes originais, ou false em erro.
     */
    public function getEstatisticasFinanceiroAno($year)
    {
        $numbersOnly = preg_replace('/[^0-9]/', '', $year);
        if (! $numbersOnly) {
            $numbersOnly = date('Y');
        }
        $ano = intval($numbersOnly);

        $receitaLiquida = "valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))";
        $meses = ['JAN', 'FEV', 'MAR', 'ABR', 'MAI', 'JUN', 'JUL', 'AGO', 'SET', 'OUT', 'NOV', 'DEZ'];
        $campos = [];
        foreach ($meses as $i => $mes) {
            $m = $i + 1;
            $campos[] = "SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = {$m}) AND baixado = 1 AND tipo = 'receita' THEN {$receitaLiquida} END) AS M_VALOR_{$mes}_REC";
            $campos[] = "SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = {$m}) AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS M_VALOR_{$mes}_DES";
            $campos[] = "SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = {$m}) AND baixado = 0 AND tipo = 'receita' THEN valor END) AS I_VALOR_{$mes}_REC";
            $campos[] = "SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = {$m}) AND baixado = 0 AND tipo = 'despesa' THEN valor END) AS I_VALOR_{$mes}_DES";
        }
        $hoje = '(EXTRACT(DAY FROM data_pagamento) = ' . date('d') . ') AND EXTRACT(MONTH FROM data_pagamento) = ' . date('m');
        $campos[] = "SUM(CASE WHEN {$hoje} AND baixado = 1 AND tipo = 'receita' THEN {$receitaLiquida} END) AS D_VALOR_" . date('m') . '_REC';
        $campos[] = "SUM(CASE WHEN {$hoje} AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS D_VALOR_" . date('m') . '_DES';

        $sql = 'SELECT ' . implode(",\n", $campos) . ' FROM lancamentos WHERE data_pagamento BETWEEN ? AND ?';
        $query = $this->db->query($sql, [$ano . '-01-01', $ano . '-12-31']);
        if ($query === false) {
            return false;
        }

        // Separa pelo prefixo para devolver os objetos no formato das funcoes originais
        $grupos = ['M_' => 'mes', 'D_' => 'dia', 'I_' => 'inadimplencia'];
        $resultado = ['mes' => new stdClass(), 'dia' => new stdClass(), 'inadimplencia' => new stdClass()];
        foreach ($query->row_array() as $coluna => $valor) {
            $grupo = $grupos[substr($coluna, 0, 2)];
            $resultado[$grupo]->{substr($coluna, 2)} = $valor;
        }

        return $resultado;
    }

    public function getEstatisticasFinanceiroMes($year)
    {
        $numbersOnly = preg_replace('/[^0-9]/', '', $year);

        if (! $numbersOnly) {
            $numbersOnly = date('Y');
        }

        $sql = "
            SELECT
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 1) AND baixado = 1 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) AS VALOR_JAN_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 1) AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS VALOR_JAN_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 2) AND baixado = 1 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) AS VALOR_FEV_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 2) AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS VALOR_FEV_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 3) AND baixado = 1 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) AS VALOR_MAR_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 3) AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS VALOR_MAR_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 4) AND baixado = 1 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) AS VALOR_ABR_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 4) AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS VALOR_ABR_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 5) AND baixado = 1 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) AS VALOR_MAI_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 5) AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS VALOR_MAI_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 6) AND baixado = 1 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) AS VALOR_JUN_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 6) AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS VALOR_JUN_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 7) AND baixado = 1 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) AS VALOR_JUL_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 7) AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS VALOR_JUL_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 8) AND baixado = 1 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) AS VALOR_AGO_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 8) AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS VALOR_AGO_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 9) AND baixado = 1 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) AS VALOR_SET_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 9) AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS VALOR_SET_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 10) AND baixado = 1 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) AS VALOR_OUT_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 10) AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS VALOR_OUT_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 11) AND baixado = 1 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) AS VALOR_NOV_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 11) AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS VALOR_NOV_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 12) AND baixado = 1 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) AS VALOR_DEZ_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 12) AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS VALOR_DEZ_DES
            FROM lancamentos
            WHERE data_pagamento BETWEEN ? AND ?
        ";
        // Intervalo do ano (em vez de EXTRACT(YEAR ...)) permite usar o indice de data_pagamento
        $ano = intval($numbersOnly);
        $query = $this->db->query($sql, [$ano . '-01-01', $ano . '-12-31']);

        return $query !== false ? $query->row() : false;
    }

    public function getEstatisticasFinanceiroDia($year)
    {
        $numbersOnly = preg_replace('/[^0-9]/', '', $year);
        if (! $numbersOnly) {
            $numbersOnly = date('Y');
        }
        $sql = '
            SELECT
                SUM(CASE WHEN (EXTRACT(DAY FROM data_pagamento) = ' . date('d') . ') AND EXTRACT(MONTH FROM data_pagamento) = ' . date('m') . " AND baixado = 1 AND tipo = 'receita' THEN valor - (IF(tipo_desconto = 'real', desconto, (desconto * valor) / 100))  END) AS VALOR_" . date('m') . '_REC,
                SUM(CASE WHEN (EXTRACT(DAY FROM data_pagamento) = ' . date('d') . ') AND EXTRACT(MONTH FROM data_pagamento) = ' . date('m') . " AND baixado = 1 AND tipo = 'despesa' THEN valor END) AS VALOR_" . date('m') . '_DES
            FROM lancamentos
            WHERE data_pagamento BETWEEN ? AND ?
        ';
        // Intervalo do ano (em vez de EXTRACT(YEAR ...)) permite usar o indice de data_pagamento
        $ano = intval($numbersOnly);
        $query = $this->db->query($sql, [$ano . '-01-01', $ano . '-12-31']);

        return $query !== false ? $query->row() : false;
    }

    public function getEstatisticasFinanceiroMesInadimplencia($year)
    {
        $numbersOnly = preg_replace('/[^0-9]/', '', $year);

        if (! $numbersOnly) {
            $numbersOnly = date('Y');
        }

        $sql = "
            SELECT
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 1) AND baixado = 0 AND tipo = 'receita' THEN valor END) AS VALOR_JAN_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 1) AND baixado = 0 AND tipo = 'despesa' THEN valor END) AS VALOR_JAN_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 2) AND baixado = 0 AND tipo = 'receita' THEN valor END) AS VALOR_FEV_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 2) AND baixado = 0 AND tipo = 'despesa' THEN valor END) AS VALOR_FEV_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 3) AND baixado = 0 AND tipo = 'receita' THEN valor END) AS VALOR_MAR_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 3) AND baixado = 0 AND tipo = 'despesa' THEN valor END) AS VALOR_MAR_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 4) AND baixado = 0 AND tipo = 'receita' THEN valor END) AS VALOR_ABR_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 4) AND baixado = 0 AND tipo = 'despesa' THEN valor END) AS VALOR_ABR_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 5) AND baixado = 0 AND tipo = 'receita' THEN valor END) AS VALOR_MAI_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 5) AND baixado = 0 AND tipo = 'despesa' THEN valor END) AS VALOR_MAI_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 6) AND baixado = 0 AND tipo = 'receita' THEN valor END) AS VALOR_JUN_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 6) AND baixado = 0 AND tipo = 'despesa' THEN valor END) AS VALOR_JUN_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 7) AND baixado = 0 AND tipo = 'receita' THEN valor END) AS VALOR_JUL_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 7) AND baixado = 0 AND tipo = 'despesa' THEN valor END) AS VALOR_JUL_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 8) AND baixado = 0 AND tipo = 'receita' THEN valor END) AS VALOR_AGO_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 8) AND baixado = 0 AND tipo = 'despesa' THEN valor END) AS VALOR_AGO_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 9) AND baixado = 0 AND tipo = 'receita' THEN valor END) AS VALOR_SET_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 9) AND baixado = 0 AND tipo = 'despesa' THEN valor END) AS VALOR_SET_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 10) AND baixado = 0 AND tipo = 'receita' THEN valor END) AS VALOR_OUT_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 10) AND baixado = 0 AND tipo = 'despesa' THEN valor END) AS VALOR_OUT_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 11) AND baixado = 0 AND tipo = 'receita' THEN valor END) AS VALOR_NOV_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 11) AND baixado = 0 AND tipo = 'despesa' THEN valor END) AS VALOR_NOV_DES,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 12) AND baixado = 0 AND tipo = 'receita' THEN valor END) AS VALOR_DEZ_REC,
                SUM(CASE WHEN (EXTRACT(MONTH FROM data_pagamento) = 12) AND baixado = 0 AND tipo = 'despesa' THEN valor END) AS VALOR_DEZ_DES
            FROM lancamentos
            WHERE data_pagamento BETWEEN ? AND ?
        ";
        // Intervalo do ano (em vez de EXTRACT(YEAR ...)) permite usar o indice de data_pagamento
        $ano = intval($numbersOnly);
        $query = $this->db->query($sql, [$ano . '-01-01', $ano . '-12-31']);

        return $query !== false ? $query->row() : false;
    }

    public function getEmitente()
    {
        return $this->db->get('emitente')->row();
    }

    /**
     * Grava o emitente. Recebe o array pronto do controller e mantem apenas as
     * colunas que existem no banco: numa instalacao sem a migration dos dados
     * fiscais, nome fantasia / IM / complemento sao descartados em vez de
     * derrubar o INSERT com "Unknown column".
     *
     * @param array<string, mixed> $dados
     */
    public function addEmitente(array $dados)
    {
        return $this->db->insert('emitente', $this->filtrarColunas('emitente', $dados));
    }

    /**
     * @param array<string, mixed> $dados
     */
    public function editEmitente($id, array $dados)
    {
        $this->db->where('id', (int) $id);

        return $this->db->update('emitente', $this->filtrarColunas('emitente', $dados));
    }

    /**
     * Mantem no array apenas as colunas existentes na tabela (mesmo espirito do
     * Nfe_model::filtrarColunas): campo novo nao quebra instalacao sem update.
     *
     * @param array<string, mixed> $dados
     *
     * @return array<string, mixed>
     */
    private function filtrarColunas($tabela, array $dados)
    {
        $colunas = $this->db->list_fields($tabela);
        if (empty($colunas)) {
            return $dados;
        }

        return array_intersect_key($dados, array_flip($colunas));
    }

    /** Limpa a logo guardada (o arquivo em disco e apagado pelo controller). */
    public function removerLogo($id)
    {
        $this->db->where('id', (int) $id);

        return $this->db->update('emitente', ['url_logo' => null]);
    }

    public function editLogo($id, $logo)
    {
        $this->db->set('url_logo', $logo);
        $this->db->where('id', $id);

        return $this->db->update('emitente');
    }

    public function editImageUser($id, $imageUserPath)
    {
        $this->db->set('url_image_user', $imageUserPath);
        $this->db->where('idUsuarios', $id);

        return $this->db->update('usuarios');
    }

    /** Diz se o grupo de permissão existe e está ativo (login, #2846). */
    public function grupoAtivo(int $idPermissao): bool
    {
        return $this->db->where('idPermissao', $idPermissao)->where('situacao', 1)->count_all_results('permissoes') > 0;
    }

    /** Grava o modo de cor do usuário (#2854). Falso se a migration ainda não rodou. */
    public function salvarTemaModo(int $idUsuario, string $modo): bool
    {
        if (! $this->db->field_exists('tema_modo', 'usuarios')) {
            return false;
        }

        $this->db->where('idUsuarios', $idUsuario)->update('usuarios', ['tema_modo' => $modo]);

        return $this->db->affected_rows() >= 0;
    }

    /** Grava a cor do tema do usuário (#3032). Falso se a migration ainda não rodou. */
    public function salvarTemaCor(int $idUsuario, string $cor): bool
    {
        if (! $this->db->field_exists('tema_cor', 'usuarios')) {
            return false;
        }

        $this->db->where('idUsuarios', $idUsuario)->update('usuarios', ['tema_cor' => $cor]);

        return $this->db->affected_rows() >= 0;
    }

    /** O grupo de permissão exige o 2FA ativo (#2876)? Falso se a migration ainda não rodou. */
    public function grupoExige2fa(int $idPermissao): bool
    {
        if (! $this->db->field_exists('exigir_2fa', 'permissoes')) {
            return false;
        }

        return $this->db->where('idPermissao', $idPermissao)->where('exigir_2fa', 1)->count_all_results('permissoes') > 0;
    }

    /** Usuário (com os campos do 2FA) pelo id, só se estiver ativo. */
    public function usuarioParaLoginPorId(int $id)
    {
        return $this->db->where('idUsuarios', $id)->where('situacao', 1)->limit(1)->get('usuarios')->row();
    }

    /**
     * Guarda o segredo cifrado e os códigos de recuperação (só o hash) e liga o
     * 2FA do usuário. Troca os códigos antigos.
     *
     * @param  list<string>  $hashesDosCodigos
     */
    public function ativarTotp(int $idUsuario, string $segredoCifrado, array $hashesDosCodigos, int $passo): bool
    {
        $this->db->trans_start();
        $this->db->where('idUsuarios', $idUsuario)->update('usuarios', ['totp_secreto' => $segredoCifrado, 'totp_ativado_em' => date('Y-m-d H:i:s'), 'totp_ultimo_passo' => $passo]);
        $this->substituirCodigosDeRecuperacao($idUsuario, $hashesDosCodigos);
        $this->db->trans_complete();

        return $this->db->trans_status() !== false;
    }

    /** @param list<string> $hashes */
    public function substituirCodigosDeRecuperacao(int $idUsuario, array $hashes): void
    {
        $this->db->where('usuario_id', $idUsuario)->delete('usuarios_codigos_recuperacao');
        $agora = date('Y-m-d H:i:s');
        foreach ($hashes as $hash) {
            $this->db->insert('usuarios_codigos_recuperacao', ['usuario_id' => $idUsuario, 'codigo_hash' => $hash, 'criado_em' => $agora]);
        }
    }

    public function desativarTotp(int $idUsuario): void
    {
        $this->db->trans_start();
        $this->db->where('idUsuarios', $idUsuario)->update('usuarios', ['totp_secreto' => null, 'totp_ativado_em' => null, 'totp_ultimo_passo' => null]);
        $this->db->where('usuario_id', $idUsuario)->delete('usuarios_codigos_recuperacao');
        $this->db->trans_complete();
    }

    /** Grava a janela aceita só se for maior que a última: o mesmo código não vale duas vezes, nem em duas requisições juntas. */
    public function registrarPassoTotp(int $idUsuario, int $passo): bool
    {
        $this->db->where('idUsuarios', $idUsuario)->group_start()->where('totp_ultimo_passo IS NULL', null, false)->or_where('totp_ultimo_passo <', $passo)->group_end()->update('usuarios', ['totp_ultimo_passo' => $passo]);

        return $this->db->affected_rows() === 1;
    }

    /** Consome um código de recuperação (uso único). */
    public function usarCodigoDeRecuperacao(int $idUsuario, string $hash): bool
    {
        $this->db->where(['usuario_id' => $idUsuario, 'codigo_hash' => $hash])->where('usado_em IS NULL', null, false)->update('usuarios_codigos_recuperacao', ['usado_em' => date('Y-m-d H:i:s')]);

        return $this->db->affected_rows() === 1;
    }

    public function codigosDeRecuperacaoRestantes(int $idUsuario): int
    {
        return $this->db->where('usuario_id', $idUsuario)->where('usado_em IS NULL', null, false)->count_all_results('usuarios_codigos_recuperacao');
    }

    public function check_credentials($email)
    {
        $this->db->where('email', $email);
        $this->db->where('situacao', 1);
        $this->db->limit(1);

        return $this->db->get('usuarios')->row();
    }

    /**
     * Salvar configurações do sistema
     *
     * @param  array  $data
     * @return bool
     */
    public function saveConfiguracao($data)
    {
        try {
            foreach ($data as $key => $valor) {
                // Upsert: um banco antigo (instalado pelo banco.sql antes das
                // migrations de tema) pode não ter a linha da config. Um UPDATE
                // puro não casaria nada e a configuração nunca seria gravada,
                // por isso insere quando a linha ainda não existe.
                $existe = $this->db->where('config', $key)->count_all_results('configuracoes') > 0;

                if ($existe) {
                    $this->db->set('valor', $valor);
                    $this->db->where('config', $key);
                    $this->db->update('configuracoes');
                } else {
                    $this->db->insert('configuracoes', ['config' => $key, 'valor' => $valor]);
                }
            }
        } catch (Exception $e) {
            return false;
        }

        return true;
    }
}
