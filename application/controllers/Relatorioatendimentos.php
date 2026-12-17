<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Relatorioatendimentos Controller
 *
 * Dashboard e relatórios de atendimentos técnicos
 *
 * @version 1.0
 */

class Relatorioatendimentos extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        // Login ja e exigido pelo MY_Controller. Antes checava 'id_usuario', chave que o
        // login nunca grava: a tela sempre voltava para o login. Mesma permissao do menu.
        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'vRelatorioAtendimentos')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para ver o relatório de atendimentos.');
            redirect(base_url());
        }

        // Carrega models
        $this->load->model('relatorioatendimentos_model');
        $this->load->model('checkin_model');
        $this->load->model('usuarios_model');

        // Carrega helpers
        $this->load->helper('date');
    }

    /**
     * Página principal - Dashboard de atendimentos
     */
    public function index()
    {
        // Verifica permissão
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'vRelatorioAtendimentos')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para visualizar relatórios de atendimentos.');
            redirect(base_url());
        }

        // Filtros na query string (GET), validados: datas AAAA-MM-DD e técnico numérico.
        $valida = static fn ($d) => (is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false) ? $d : null;
        $data_inicio = $valida($this->input->get('data_inicio')) ?: date('Y-m-01'); // Primeiro dia do mês
        $data_fim = $valida($this->input->get('data_fim')) ?: date('Y-m-d'); // Hoje
        $usuario_id = (int) $this->input->get('usuario_id') ?: null;

        $total = (int) $this->relatorioatendimentos_model->countAtendimentos($data_inicio, $data_fim, $usuario_id);
        $porPagina = (int) $this->data['configuration']['per_page'];
        $offset = max(0, (int) $this->input->get('offset'));
        $filtros = array_filter(['data_inicio' => $data_inicio, 'data_fim' => $data_fim, 'usuario_id' => $usuario_id]);

        // Dados da tela: estatísticas e séries dos gráficos vão para o módulo em JSON.
        $this->data['results'] = [
            'data_inicio' => $data_inicio,
            'data_fim' => $data_fim,
            'usuario_id' => $usuario_id,
            'tecnicos' => $this->usuarios_model->getAll(),
            'atendimentos' => $this->relatorioatendimentos_model->getAtendimentosComFiltros($data_inicio, $data_fim, $usuario_id, $porPagina, $offset),
            'total' => $total,
            'estatisticas' => $this->relatorioatendimentos_model->getEstatisticas($data_inicio, $data_fim, $usuario_id),
            'graficos' => [
                'porDia' => $this->relatorioatendimentos_model->getAtendimentosPorDia($data_inicio, $data_fim, $usuario_id),
                'porTecnico' => $this->relatorioatendimentos_model->getAtendimentosPorTecnico($data_inicio, $data_fim),
                'porStatus' => $this->relatorioatendimentos_model->getAtendimentosPorStatus($data_inicio, $data_fim, $usuario_id),
                'tempoMedio' => $this->relatorioatendimentos_model->getTempoMedioPorTecnico($data_inicio, $data_fim),
            ],
            'exportar' => site_url('relatorioatendimentos/exportar') . '?' . http_build_query($filtros),
        ];
        $this->data['paginacao'] = $this->paginacao(site_url('relatorioatendimentos'), $total, $offset, 'offset', $filtros);
        $this->data['view'] = 'relatorioatendimentos/relatorio';

        return $this->layout();
    }

    /**
     * Lista de atendimentos para DataTable (JSON)
     */
    public function listar()
    {
        if (!$this->input->is_ajax_request()) {
            redirect(base_url());
        }

        // Verifica permissão
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'vRelatorioAtendimentos')) {
            echo json_encode(['error' => 'Sem permissão']);
            return;
        }

        // Parâmetros
        $data_inicio = $this->input->post('data_inicio') ?: date('Y-m-01');
        $data_fim = $this->input->post('data_fim') ?: date('Y-m-d');
        $usuario_id = $this->input->post('usuario_id') ?: null;
        $draw = intval($this->input->post('draw'));
        $start = intval($this->input->post('start'));
        $length = intval($this->input->post('length')) ?: 25;

        // Busca dados
        $atendimentos = $this->relatorioatendimentos_model->getAtendimentosComFiltros(
            $data_inicio,
            $data_fim,
            $usuario_id,
            $length,
            $start
        );

        $total = $this->relatorioatendimentos_model->countAtendimentos($data_inicio, $data_fim, $usuario_id);

        // Formata dados para DataTable
        $data = [];
        foreach ($atendimentos as $atendimento) {
            // Calcula tempo de atendimento
            $tempo = '-';
            if ($atendimento->data_saida) {
                $entrada = new DateTime($atendimento->data_entrada);
                $saida = new DateTime($atendimento->data_saida);
                $intervalo = $entrada->diff($saida);
                $tempo = sprintf('%02d:%02d', $intervalo->days * 24 + $intervalo->h, $intervalo->i);
            }

            $data[] = [
                'idCheckin' => $atendimento->idCheckin,
                'os_id' => $atendimento->os_id,
                'nome_tecnico' => html_escape($atendimento->nome_tecnico),
                'data_entrada' => date('d/m/Y H:i', strtotime($atendimento->data_entrada)),
                'data_saida' => $atendimento->data_saida ? date('d/m/Y H:i', strtotime($atendimento->data_saida)) : '-',
                'tempo' => $tempo,
                'status' => (string) component('pill-status', $atendimento->data_saida ? ['label' => 'Finalizado', 'variant' => 'success'] : ['label' => 'Em andamento', 'variant' => 'warning']),
                'acoes' => (string) component('button', ['label' => 'Ver OS #' . (int) $atendimento->os_id, 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os/visualizar/' . (int) $atendimento->os_id)])
            ];
        }

        $output = [
            'draw' => $draw,
            'recordsTotal' => $total,
            'recordsFiltered' => $total,
            'data' => $data
        ];

        echo json_encode($output);
    }

    /**
     * Estatísticas para os gráficos (JSON)
     */
    public function estatisticas()
    {
        if (!$this->input->is_ajax_request()) {
            redirect(base_url());
        }

        // Verifica permissão
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'vRelatorioAtendimentos')) {
            echo json_encode(['error' => 'Sem permissão']);
            return;
        }

        // Parâmetros
        $data_inicio = $this->input->post('data_inicio') ?: date('Y-m-01');
        $data_fim = $this->input->post('data_fim') ?: date('Y-m-d');
        $usuario_id = $this->input->post('usuario_id') ?: null;

        // Estatísticas gerais
        $estatisticas = $this->relatorioatendimentos_model->getEstatisticas($data_inicio, $data_fim, $usuario_id);

        // Atendimentos por dia
        $atendimentosPorDia = $this->relatorioatendimentos_model->getAtendimentosPorDia($data_inicio, $data_fim, $usuario_id);

        // Atendimentos por técnico
        $atendimentosPorTecnico = $this->relatorioatendimentos_model->getAtendimentosPorTecnico($data_inicio, $data_fim);

        // Atendimentos por status
        $atendimentosPorStatus = $this->relatorioatendimentos_model->getAtendimentosPorStatus($data_inicio, $data_fim, $usuario_id);

        // Tempo médio por técnico
        $tempoMedioPorTecnico = $this->relatorioatendimentos_model->getTempoMedioPorTecnico($data_inicio, $data_fim);

        echo json_encode([
            'success' => true,
            'estatisticas' => $estatisticas,
            'atendimentosPorDia' => $atendimentosPorDia,
            'atendimentosPorTecnico' => $atendimentosPorTecnico,
            'atendimentosPorStatus' => $atendimentosPorStatus,
            'tempoMedioPorTecnico' => $tempoMedioPorTecnico
        ]);
    }

    /**
     * Exportar relatório para Excel
     */
    public function exportar()
    {
        // Verifica permissão
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'vRelatorioAtendimentos')) {
            $this->session->set_flashdata('error', 'Sem permissão.');
            redirect(base_url());
        }

        $data_inicio = $this->input->get('data_inicio') ?: date('Y-m-01');
        $data_fim = $this->input->get('data_fim') ?: date('Y-m-d');
        $usuario_id = $this->input->get('usuario_id') ?: null;

        $atendimentos = $this->relatorioatendimentos_model->getAtendimentosComFiltros(
            $data_inicio,
            $data_fim,
            $usuario_id,
            10000, // Sem limite prático
            0
        );

        // Gera CSV
        $filename = 'relatorio_atendimentos_' . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');

        // BOM para Excel reconhecer UTF-8
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        // Cabeçalho
        fputcsv($output, [
            'ID',
            'OS',
            'Técnico',
            'Data Entrada',
            'Data Saída',
            'Tempo (horas)',
            'Status',
            'Observação Entrada',
            'Observação Saída'
        ]);

        foreach ($atendimentos as $atendimento) {
            // Calcula tempo
            $tempoHoras = '';
            if ($atendimento->data_saida) {
                $entrada = new DateTime($atendimento->data_entrada);
                $saida = new DateTime($atendimento->data_saida);
                $intervalo = $entrada->diff($saida);
                $tempoHoras = $intervalo->h + ($intervalo->i / 60);
            }

            fputcsv($output, [
                $atendimento->idCheckin,
                $atendimento->os_id,
                $atendimento->nome_tecnico,
                $atendimento->data_entrada,
                $atendimento->data_saida ?: '',
                $tempoHoras,
                $atendimento->data_saida ? 'Finalizado' : 'Em Andamento',
                $atendimento->observacao_entrada ?: '',
                $atendimento->observacao_saida ?: ''
            ]);
        }

        fclose($output);
    }

    /**
     * Visualizar detalhes de um atendimento específico
     */
    public function visualizar($checkin_id)
    {
        // Verifica permissão
        if (!$this->permission->checkPermission($this->session->userdata('permissao'), 'vRelatorioAtendimentos')) {
            $this->session->set_flashdata('error', 'Sem permissão.');
            redirect(base_url());
        }

        $checkin = $this->checkin_model->getById($checkin_id);

        if (!$checkin) {
            $this->session->set_flashdata('error', 'Atendimento não encontrado.');
            redirect('relatorioatendimentos');
        }

        // A tela de detalhe do fork nunca existiu como view: o atendimento abre na própria OS.
        redirect('os/visualizar/' . (int) $checkin->os_id);
    }
}
