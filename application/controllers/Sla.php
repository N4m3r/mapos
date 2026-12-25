<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Painel de SLA das OS (ADR-005, F6). Permissao: vOs.
 */
class Sla extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('sla_model');
        $this->data['menuOs'] = 'OS';
    }

    public function index()
    {
        $this->precisa('vOs', 'Você não tem permissão para visualizar O.S.');

        $situacao = (string) $this->input->get('situacao');
        $filtros = [
            'tecnico' => (int) $this->input->get('tecnico') ?: null,
            'contrato' => (int) $this->input->get('contrato') ?: null,
            'prioridade' => (string) $this->input->get('prioridade') ?: null,
            'situacao' => in_array($situacao, ['estourado', 'risco', 'no_prazo'], true) ? $situacao : null,
        ];

        $todas = $this->sla_model->abertas(array_merge($filtros, ['situacao' => null]));
        $this->data['kpis'] = $this->sla_model->indicadores($todas);
        $lista = $filtros['situacao']
            ? array_values(array_filter($todas, static fn ($os) => $os->situacao === $filtros['situacao']))
            : $todas;

        // Barra do data-table (Mostrar N registros / Pesquisa rápida): aplicada aqui, sem DataTables.
        $q = trim((string) $this->input->get('q'));
        if ($q !== '') {
            $lista = array_values(array_filter($lista, static function ($os) use ($q) {
                $texto = '#' . (int) $os->idOs . ' ' . $os->nomeCliente . ' ' . $os->tecnico . ' ' . $os->contrato . ' ' . $os->contrato_codigo . ' ' . $os->prioridade . ' ' . $os->status;

                return mb_stripos($texto, $q) !== false;
            }));
        }
        $porPagina = (int) $this->input->get('por_pagina');
        $porPagina = in_array($porPagina, [10, 25, 50, 100], true) ? $porPagina : 25;
        $offset = max(0, (int) $this->input->get('pagina'));
        $total = count($lista);
        $this->data['lista'] = array_slice($lista, $offset, $porPagina);
        $this->data['paginacao'] = $total > $porPagina
            ? paginacaoProps(['base_url' => site_url('sla'), 'total_rows' => $total, 'per_page' => $porPagina, 'offset' => $offset, 'query_string' => 'pagina', 'params' => array_merge($filtros, ['q' => $q, 'por_pagina' => $porPagina])])
            : null;
        $this->data['busca'] = ['q' => $q, 'por_pagina' => $porPagina];
        $this->data['filtros'] = $filtros;
        $this->data['disponivel'] = $this->sla_model->disponivel();

        $this->load->model('tecnico_model');
        $this->data['tecnicos'] = $this->tecnico_model->getTecnicosPorPermissao();
        $this->data['contratos'] = $this->db->table_exists('contratos')
            ? $this->db->select('idContrato AS id, codigo, descricao')->where('status', 'ativo')->order_by('descricao')->get('contratos')->result()
            : [];
        $this->load->model('contratos_model');
        $this->data['prioridades'] = array_keys(Contratos_model::prioridadesPadrao());
        $this->data['view'] = 'sla/painel';

        return $this->layout();
    }
}
