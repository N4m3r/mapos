<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ferramentas do MCP para projetos (obras), contratos, agenda e, só para
 * leitura, administração (usuários, grupos, configurações e auditoria).
 */
trait Mcp_projetos
{
    /** Configurações que podem sair pelo MCP: nada de chave, token, senha ou Pix. */
    private const CONFIGURACOES_VISIVEIS = ['app_name', 'per_page', 'app_tema_modo', 'app_tema_cor', 'control_baixa', 'control_estoque', 'control_editos', 'control_edit_vendas', 'control_datatable', 'control_2vias', 'email_automatico', 'os_notification', 'os_status_list'];

    private function chamarProjetos(string $nome, array $a): bool
    {
        $id = $a['id'] ?? 0;
        $inicio = 20 * ($a['pagina'] ?? 0);
        switch ($nome) {
            case 'listar_agenda':
                $this->exigir('vOs');
                $this->db->select('o.idOs, o.status, o.data_agendamento, c.nomeCliente, c.bairro, c.cidade, u.nome AS tecnico')
                    ->from('os o')
                    ->join('clientes c', 'c.idClientes = o.clientes_id', 'left')
                    ->join('usuarios u', 'u.idUsuarios = o.tecnico_responsavel', 'left')
                    ->where('o.data_agendamento >=', $this->dataIso($a['de']) . ' 00:00:00')
                    ->where('o.data_agendamento <=', $this->dataIso($a['ate']) . ' 23:59:59')
                    ->where('o.status !=', 'Cancelado')
                    ->order_by('o.data_agendamento')
                    ->limit(200);
                $this->devolver($this->db->get()->result());
                // no break
            case 'listar_obras':
                $this->exigir('vObras');
                $this->load->model('obras_model');
                $this->load->library('projeto_csv');
                $this->devolver($this->obras_model->getObras(20, $inicio, array_filter(['pesquisa' => $a['busca'] ?? null, 'status' => $a['status'] ?? null])));
                // no break
            case 'ver_obra':
                $this->exigir('vObras');
                $obra = $this->obraExistente($id);
                $this->devolver(['obra' => $obra, 'etapas' => $this->obras_model->getEtapas($id), 'os' => $this->obras_model->getOsVinculadas($id)]);
                // no break
            case 'criar_obra':
                $this->exigir('cObras');
                $this->gravarObra(null, $a);
                // no break
            case 'editar_obra':
                $this->exigir('eObras');
                $this->gravarObra($this->obraExistente($id), $a);
                // no break
            case 'listar_contratos':
                $this->exigir('vContrato');
                $this->load->model('contratos_model');
                $this->devolver($this->contratos_model->getContratos(20, $inicio, array_filter(['pesquisa' => $a['busca'] ?? null, 'status' => $a['status'] ?? null])));
                // no break
            case 'ver_contrato':
                $this->exigir('vContrato');
                $contrato = $this->contratoExistente($id);
                $this->devolver(['contrato' => $contrato, 'slas' => $this->contratos_model->getSlas($id), 'os' => $this->contratos_model->getOsDoContrato($id)]);
                // no break
            case 'criar_contrato':
                $this->exigir('cContrato');
                $this->gravarContrato(null, $a);
                // no break
            case 'editar_contrato':
                $this->exigir('eContrato');
                $this->gravarContrato($this->contratoExistente($id), $a);
                // no break
            case 'faturar_contrato':
                $this->faturarContrato($id, $a['competencia'] ?? date('m/Y'));
                // no break
            case 'excluir_contrato':
                $this->exigir('dContrato');
                $this->contratoExistente($id);
                $this->contratos_model->delete($id);
                $this->log_app('Removeu um contrato pelo MCP. ID: ' . $id);
                $this->devolver(['id' => $id, 'excluido' => true]);
                // no break
            case 'listar_usuarios':
                $this->exigir('cUsuario');
                $this->devolver($this->db->select('u.idUsuarios, u.nome, u.email, u.situacao, u.dataExpiracao, u.permissoes_id, p.nome AS grupo')
                    ->from('usuarios u')->join('permissoes p', 'p.idPermissao = u.permissoes_id', 'left')
                    ->order_by('u.nome')->limit(20, $inicio)->get()->result());
                // no break
            case 'listar_grupos_permissao':
                $this->exigir('cPermissao');
                $grupos = $this->db->select('idPermissao, nome, situacao, permissoes')->order_by('nome')->get('permissoes')->result();
                foreach ($grupos as $grupo) {
                    $grupo->permissoes = array_keys(array_filter((array) json_decode_legacy((string) $grupo->permissoes)));
                }
                $this->devolver($grupos);
                // no break
            case 'ver_configuracoes':
                $this->exigir('cSistema');
                $this->devolver($this->db->select('config, valor')->where_in('config', self::CONFIGURACOES_VISIVEIS)->get('configuracoes')->result());
                // no break
            case 'listar_auditoria':
                $this->exigir('cAuditoria');
                $this->devolver($this->db->order_by('idLogs', 'desc')->limit(50, 50 * ($a['pagina'] ?? 0))->get('logs')->result());
        }

        return false;
    }

    private function obraExistente(int $id): object
    {
        $this->load->model('obras_model');

        return $this->obras_model->getObra($id) ?: $this->falhar('Projeto não encontrado.', 404);
    }

    private function contratoExistente(int $id): object
    {
        $this->load->model('contratos_model');

        return $this->contratos_model->getContrato($id) ?: $this->falhar('Contrato não encontrado.', 404);
    }

    /** Só os campos enviados, com as datas em AAAA-MM-DD e o cliente conferido. */
    private function camposDoCadastro(array $a, array $datas): array
    {
        unset($a['id']);
        $a = $this->security->xss_clean($a);
        foreach ($datas as $campo) {
            if (isset($a[$campo])) {
                $a[$campo] = $this->dataIso($a[$campo]);
            }
        }
        if (isset($a['clientes_id']) && ! $this->db->where('idClientes', $a['clientes_id'])->count_all_results('clientes')) {
            $this->falhar('Cliente não encontrado.', 404);
        }

        return $a;
    }

    private function gravarObra(?object $obra, array $a): void
    {
        $this->load->model('obras_model');
        $dados = $this->camposDoCadastro($a, ['data_inicio_prevista', 'data_fim_prevista', 'data_inicio_real', 'data_fim_real']);
        if (array_key_exists('nome', $dados) && trim($dados['nome']) === '') {
            $this->falhar('Informe o nome do projeto.');
        }

        if ($obra === null) {
            $id = (int) $this->obras_model->add($dados + ['status' => 'planejamento', 'data_cadastro' => date('Y-m-d H:i:s')]);
        } else {
            $id = (int) $obra->idObra;
            if ($dados === []) {
                $this->falhar('Informe pelo menos um campo para alterar.');
            }
            $this->obras_model->edit($id, $dados);
        }
        $this->log_app(($obra === null ? 'Adicionou' : 'Alterou') . ' um projeto pelo MCP. ID: ' . $id);
        $this->devolver($this->obras_model->getObra($id));
    }

    private function gravarContrato(?object $contrato, array $a): void
    {
        $this->load->model('contratos_model');
        $dados = $this->camposDoCadastro($a, ['data_inicio', 'data_fim']);
        if (array_key_exists('descricao', $dados) && trim($dados['descricao']) === '') {
            $this->falhar('Informe a descrição do contrato.');
        }

        if ($contrato === null) {
            $id = (int) $this->contratos_model->add($dados + ['tipo' => 'mensal', 'status' => 'ativo', 'valor' => 0, 'dia_vencimento' => 10, 'data_cadastro' => date('Y-m-d H:i:s')]);
            $this->contratos_model->salvarSlas($id, Contratos_model::prioridadesPadrao());
        } else {
            $id = (int) $contrato->idContrato;
            if ($dados === []) {
                $this->falhar('Informe pelo menos um campo para alterar.');
            }
            $this->contratos_model->edit($id, $dados);
        }
        $this->log_app(($contrato === null ? 'Cadastrou' : 'Editou') . ' um contrato pelo MCP. ID: ' . $id);
        $this->devolver($this->contratos_model->getContrato($id));
    }

    private function faturarContrato(int $id, string $competencia): void
    {
        $this->exigir('fContrato');
        $contrato = $this->contratoExistente($id);
        if (! preg_match('/^(0[1-9]|1[0-2])\/(20\d{2})$/', $competencia, $p)) {
            $this->falhar('Informe a competência como mm/aaaa.');
        }
        if ($contrato->status !== 'ativo') {
            $this->falhar('Só contrato ativo pode ser faturado.');
        }
        if ((float) $contrato->valor <= 0) {
            $this->falhar('Contrato sem valor: informe o valor antes de faturar.');
        }
        if ($this->contratos_model->jaFaturado($id, $competencia)) {
            $this->falhar("Este contrato já foi faturado na competência {$competencia}.");
        }
        $dia = max(1, min(28, (int) $contrato->dia_vencimento ?: 10));

        $this->db->insert('lancamentos', [
            'descricao' => $this->contratos_model->descricaoFatura($id, $competencia),
            'valor' => (float) $contrato->valor,
            'data_vencimento' => sprintf('%04d-%02d-%02d', $p[2], $p[1], $dia),
            'baixado' => 0,
            'tipo' => 'receita',
            'cliente_fornecedor' => $contrato->nomeCliente ?: null,
            'clientes_id' => $contrato->clientes_id ?: null,
            'usuarios_id' => $this->idDoUsuario(),
            'observacoes' => "Gerado automaticamente pelo Contrato #{$id} ({$competencia}).",
        ]);
        $idLancamento = (int) $this->db->insert_id();
        if ($idLancamento === 0) {
            $this->falhar('Não foi possível criar o lançamento.', 500);
        }
        $this->log_app("Faturou mensalidade do contrato #{$id} ({$competencia}) pelo MCP.");
        $this->devolver(['id' => $id, 'idLancamento' => $idLancamento, 'valor' => (float) $contrato->valor]);
    }
}
