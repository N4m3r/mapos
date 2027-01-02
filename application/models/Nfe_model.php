<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Nfe_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    /* ---------------- Configurações ---------------- */

    public function getConfig()
    {
        $config = $this->db->get_where('configuracoes_nfe', ['id' => 1])->row();
        // Alíquotas por ano: a emissão de 2027 em diante lê daqui (tributacao_aliquotas_emissao)
        if ($config && $this->db->table_exists('tributos_parametros')) {
            $config->parametros_anos = $this->db->get('tributos_parametros')->result_array();
        }

        return $config;
    }

    public function saveConfig(array $data)
    {
        $this->db->where('id', 1);

        return $this->db->update('configuracoes_nfe', $data);
    }

    /**
     * Reserva o próximo número de forma atômica (evita numeração duplicada
     * quando dois usuários emitem ao mesmo tempo).
     * $campo: 'proximo_numero_nfe' ou 'proximo_numero_dps'
     */
    public function reservarNumero($campo)
    {
        if (!in_array($campo, ['proximo_numero_nfe', 'proximo_numero_nfce', 'proximo_numero_dps'])) {
            return false;
        }
        // Mapa fixo campo => [tipo, coluna da série]; nada vem de input.
        $mapa = [
            'proximo_numero_dps'  => ['nfse', 'serie_dps'],
            'proximo_numero_nfe'  => ['nfe', 'serie_nfe'],
            'proximo_numero_nfce' => ['nfce', 'serie_nfce'],
        ];
        [$tipo, $serieCol] = $mapa[$campo];

        // Nunca fica no mesmo número (ou abaixo) de uma nota já gravada (contador
        // pode ter sido revertido pelo formulário de configurações). Atômico.
        if ($this->db->field_exists($serieCol, 'configuracoes_nfe')) {
            $this->db->query(
                "UPDATE configuracoes_nfe c SET c.{$campo} = GREATEST(c.{$campo}, "
                . '(SELECT COALESCE(MAX(n.numero), 0) + 1 FROM notas_fiscais n '
                . "WHERE n.tipo = ? AND CAST(n.serie AS UNSIGNED) = CAST(c.{$serieCol} AS UNSIGNED) "
                . 'AND n.ambiente = c.ambiente)) WHERE c.id = 1',
                [$tipo]
            );
        }
        $this->db->query("UPDATE configuracoes_nfe SET {$campo} = LAST_INSERT_ID({$campo}) + 1 WHERE id = 1");

        return (int) $this->db->query('SELECT LAST_INSERT_ID() as numero')->row()->numero;
    }

    /* ---------------- Notas fiscais ---------------- */

    public function addNota(array $data)
    {
        $this->db->insert('notas_fiscais', $this->filtrarColunas($data));

        return $this->db->insert_id();
    }

    public function updateNota($idNota, array $data)
    {
        $this->db->where('idNota', $idNota);

        return $this->db->update('notas_fiscais', $this->filtrarColunas($data));
    }

    /**
     * Mantém no array apenas as chaves que existem como coluna em notas_fiscais.
     * Assim campos novos (ex.: descricao_servico, xml) não quebram a gravação em
     * instalações onde o update de schema ainda não foi aplicado.
     */
    private function filtrarColunas(array $data)
    {
        $cols = $this->db->list_fields('notas_fiscais');

        return array_intersect_key($data, array_flip($cols));
    }

    /**
     * SELECT de notas sem a coluna xml (LONGTEXT) — evita carregar XMLs
     * inteiros em listagens.
     */
    private function selectNotasSemXml()
    {
        if (! $this->db->field_exists('xml', 'notas_fiscais')) {
            return 'notas_fiscais.*';
        }

        $cols = array_diff($this->db->list_fields('notas_fiscais'), ['xml']);

        return implode(', ', array_map(function ($c) {
            return 'notas_fiscais.' . $c;
        }, $cols));
    }

    /**
     * Conteúdo do XML autorizado: preferência pelo banco; fallback no arquivo.
     *
     * @param object|null $nota
     * @return string|null
     */
    public function obterXmlConteudo($nota)
    {
        if (! $nota) {
            return null;
        }
        if (isset($nota->xml) && $nota->xml !== null && $nota->xml !== '') {
            return $nota->xml;
        }
        if (! empty($nota->xml_path) && is_file($nota->xml_path)) {
            $conteudo = file_get_contents($nota->xml_path);

            return ($conteudo !== false && $conteudo !== '') ? $conteudo : null;
        }

        return null;
    }

    /**
     * Nome sugerido para download do XML.
     */
    public function nomeArquivoXml($nota)
    {
        if (! empty($nota->xml_path)) {
            return basename($nota->xml_path);
        }
        $tipo = (! empty($nota->tipo) && $nota->tipo === 'nfse') ? 'nfse' : 'nfe';
        $ref = ! empty($nota->chave) ? $nota->chave : (string) ($nota->numero ?? $nota->idNota);

        return $tipo . '_' . $ref . '.xml';
    }

    public function getNotaById($idNota)
    {
        return $this->db->get_where('notas_fiscais', ['idNota' => $idNota])->row();
    }

    /**
     * Última nota não-cancelada de uma venda ou OS (para bloquear emissão duplicada).
     */
    public function getNotaAtiva($tipo, $campo, $id)
    {
        return $this->db
            ->where('tipo', $tipo)
            ->where($campo, $id)
            ->where_not_in('status', ['cancelada', 'rejeitada', 'erro', 'substituida'])
            ->order_by('idNota', 'DESC')
            ->get('notas_fiscais')
            ->row();
    }

    /** Todas as notas em vigor da origem, da mais antiga para a mais nova. */
    public function getNotasAtivas($tipo, $campo, $id)
    {
        return $this->db
            ->where('tipo', $tipo)
            ->where($campo, $id)
            ->where_not_in('status', ['cancelada', 'rejeitada', 'erro', 'substituida'])
            ->order_by('idNota', 'ASC')
            ->get('notas_fiscais')
            ->result();
    }

    /**
     * Última nota rejeitada/erro de uma origem (OS/Venda), para reaproveitar o
     * número ao retransmitir após corrigir os dados — evita queimar numeração.
     * Ignora notas cujo motivo indica número já usado (E0014 no Sefin, Duplicidade
     * no SEFAZ): reaproveitar esse número repetiria a rejeição para sempre.
     * motivo NULL continua reaproveitável.
     */
    public function getNotaReaproveitavel($tipo, $campo, $id)
    {
        return $this->db
            ->where('tipo', $tipo)
            ->where($campo, $id)
            ->where_in('status', ['rejeitada', 'erro'])
            ->group_start()
                ->where('motivo IS NULL', null, false)
                ->or_group_start()
                    ->not_like('motivo', 'E0014')
                    ->not_like('motivo', 'uplicidade')
                ->group_end()
            ->group_end()
            ->order_by('idNota', 'DESC')
            ->get('notas_fiscais')
            ->row();
    }

    /**
     * Todas as notas fiscais (qualquer status) de uma OS ou Venda,
     * para a aba de consulta dentro do documento de origem.
     */
    public function getNotasByOrigem($campo, $id)
    {
        if (!in_array($campo, ['os_id', 'vendas_id'])) {
            return [];
        }

        return $this->db
            ->where($campo, $id)
            ->order_by('idNota', 'DESC')
            ->get('notas_fiscais')
            ->result();
    }

    /**
     * Aplica os filtros da tela de notas. $filtros: tipo, status, q, de, ate
     * (datas Y-m-d). Tudo via query builder (valores escapados).
     * Se $comTipo for false, ignora o filtro de tipo (contagem por tipo).
     */
    private function aplicarFiltrosNotas(array $filtros, $comTipo = true)
    {
        $this->db->from('notas_fiscais');
        $this->db->join('vendas', 'vendas.idVendas = notas_fiscais.vendas_id', 'left');
        $this->db->join('os', 'os.idOs = notas_fiscais.os_id', 'left');
        $this->db->join('clientes', 'clientes.idClientes = COALESCE(vendas.clientes_id, os.clientes_id)', 'left', false);

        if ($comTipo && ! empty($filtros['tipo'])) {
            $this->db->where('notas_fiscais.tipo', $filtros['tipo']);
        }
        if (! empty($filtros['status'])) {
            $this->db->where('notas_fiscais.status', $filtros['status']);
        }
        if (! empty($filtros['de'])) {
            $this->db->where('notas_fiscais.data_emissao >=', $filtros['de'] . ' 00:00:00');
        }
        if (! empty($filtros['ate'])) {
            $this->db->where('notas_fiscais.data_emissao <=', $filtros['ate'] . ' 23:59:59');
        }
        $q = trim((string) ($filtros['q'] ?? ''));
        if ($q !== '') {
            $this->db->group_start();
            $this->db->like('clientes.nomeCliente', $q);
            $this->db->or_like('notas_fiscais.numero', $q);
            if (ctype_digit($q)) {
                $this->db->or_where('notas_fiscais.os_id', (int) $q);
                $this->db->or_where('notas_fiscais.vendas_id', (int) $q);
            }
            $this->db->group_end();
        }
    }

    public function getNotas($porPagina = 0, $inicio = 0, $filtros = [])
    {
        if (! is_array($filtros)) { // compatibilidade: antigo parametro $status
            $filtros = $filtros ? ['status' => $filtros] : [];
        }

        $this->db->select($this->selectNotasSemXml() . ', clientes.nomeCliente', false);
        $this->aplicarFiltrosNotas($filtros);
        $this->db->order_by('notas_fiscais.idNota', 'DESC');
        if ($porPagina > 0) {
            $this->db->limit($porPagina, $inicio);
        }

        return $this->db->get()->result();
    }

    public function countNotas($filtros = [])
    {
        if (! is_array($filtros)) {
            $filtros = $filtros ? ['status' => $filtros] : [];
        }

        $this->aplicarFiltrosNotas($filtros);

        return $this->db->count_all_results();
    }

    /**
     * Contagem por tipo respeitando os demais filtros (ignora o de tipo).
     *
     * @return array<string,int> tipo => total
     */
    public function contarNotasPorTipo(array $filtros = [])
    {
        $this->db->select('notas_fiscais.tipo, COUNT(*) AS total', false);
        $this->aplicarFiltrosNotas($filtros, false);
        $this->db->group_by('notas_fiscais.tipo');

        $res = [];
        foreach ($this->db->get()->result() as $l) {
            $res[$l->tipo] = (int) $l->total;
        }

        return $res;
    }

    /**
     * Notas fiscais de um conjunto de clientes (portal multi-CNPJ). A nota liga
     * ao cliente via OS ou Venda (COALESCE), como em getNotas().
     *
     * @param int[]       $clienteIds
     * @param string|null $status     ex.: 'autorizada' (null = todas)
     */
    public function getNotasByClientes(array $clienteIds, $status = 'autorizada')
    {
        if (empty($clienteIds)) {
            return [];
        }

        $this->db->select(
            $this->selectNotasSemXml() . ', clientes.nomeCliente, clientes.documento, COALESCE(vendas.clientes_id, os.clientes_id) AS clientes_id',
            false
        );
        $this->db->from('notas_fiscais');
        $this->db->join('vendas', 'vendas.idVendas = notas_fiscais.vendas_id', 'left');
        $this->db->join('os', 'os.idOs = notas_fiscais.os_id', 'left');
        $this->db->join('clientes', 'clientes.idClientes = COALESCE(vendas.clientes_id, os.clientes_id)', 'left', false);
        $this->db->where_in('COALESCE(vendas.clientes_id, os.clientes_id)', $clienteIds, false);
        if ($status) {
            $this->db->where('notas_fiscais.status', $status);
        }
        $this->db->order_by('notas_fiscais.idNota', 'DESC');

        return $this->db->get()->result();
    }

    /**
     * Uma nota com o clientes_id resolvido (via OS/Venda), para checagem de
     * posse (ownership) no portal do cliente.
     */
    public function getNotaComCliente($idNota)
    {
        $this->db->select('notas_fiscais.*, COALESCE(vendas.clientes_id, os.clientes_id) AS clientes_id', false);
        $this->db->from('notas_fiscais');
        $this->db->join('vendas', 'vendas.idVendas = notas_fiscais.vendas_id', 'left');
        $this->db->join('os', 'os.idOs = notas_fiscais.os_id', 'left');
        $this->db->where('notas_fiscais.idNota', $idNota);
        $this->db->limit(1);

        return $this->db->get()->row();
    }
}
