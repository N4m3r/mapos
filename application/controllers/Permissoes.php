<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Perfis de permissao.
 *
 * Formulario unico (v5) para cadastrar e editar. As permissoes gravadas sao as
 * da matriz da v5 mais todas as do catalogo do fork (helpers/permissoes_helper.php),
 * via permissoesCodigos() em helpers/usuarios_helper.php.
 */
class Permissoes extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        if (! $this->permission->checkPermission($this->session->userdata('permissao'), 'cPermissao')) {
            $this->session->set_flashdata('error', 'Você não tem permissão para configurar as permissões no sistema.');
            redirect(base_url());
        }

        $this->load->helper(['form', 'permissoes', 'usuarios']);
        $this->load->model('permissoes_model');
        $this->data['menuConfiguracoes'] = 'Permissões';
    }

    public function index()
    {
        $this->gerenciar();
    }

    /**
     * Grupos de permissão (#2846), com quantos usuários usam cada um. São
     * poucos: sem filtro nem paginação.
     */
    public function gerenciar()
    {
        $this->load->helper('cadastros_tabela');
        $busca = mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]/u', '', (string) $this->input->get('pesquisa'))), 0, 100);
        $porPagina = listagemPorPagina($this->input->get(), (int) $this->data['configuration']['per_page']);
        $this->data['configuration']['per_page'] = $porPagina;
        $todos = $this->permissoes_model->listarComUsuarios();
        if ($busca !== '') {
            $todos = array_values(array_filter($todos, static fn ($g) => mb_stripos((string) $g->nome, $busca) !== false));
        }
        $total = count($todos);
        // Poucos grupos: o corte da página é feito aqui; o início vai na query (?inicio=).
        $offset = max(0, (int) $this->input->get('inicio'));
        $this->data['results'] = array_slice($todos, $offset, $porPagina);
        $filtros = $busca !== '' ? ['pesquisa' => $busca] : [];
        $this->data['filtros'] = $filtros;
        $this->data['por_pagina'] = $porPagina;
        $this->data['total'] = $total;
        $this->data['paginacao'] = $this->paginacao(site_url('permissoes'), $total, $offset, 'inicio', $filtros + listagemPorPaginaNaUrl($this->input->get()));
        // Alcance de cada grupo (liberadas de total_chaves), como a lista do fork mostrava.
        $totalChaves = count(permissoesCodigos());
        foreach ($this->data['results'] as $grupo) {
            $grupo->liberadas = count(permissoesMarcadas($grupo->permissoes ?? null));
            $grupo->total_chaves = $totalChaves;
        }
        $this->data['grupo_logado'] = (int) $this->session->userdata('permissao');
        $this->data['view'] = 'permissoes/permissoes';

        return $this->layout();
    }

    public function adicionar()
    {
        return $this->formulario(null);
    }

    public function editar()
    {
        $grupo = is_numeric($this->uri->segment(3)) ? $this->permissoes_model->getById((int) $this->uri->segment(3)) : null;
        if (! $grupo) {
            $this->session->set_flashdata('error', 'Grupo de permissão não encontrado.');
            redirect('permissoes/gerenciar');
        }

        if (! $this->podeDelegar(permissoesMarcadas($grupo->permissoes ?? null))) {
            $this->session->set_flashdata('error', 'Este grupo tem permissões que você não tem. Só quem as tem pode alterá-lo.');
            redirect('permissoes/gerenciar');
        }

        return $this->formulario($grupo);
    }

    /**
     * Formulário do grupo (#2846): nome e a matriz de permissões (ver,
     * adicionar, editar e excluir por módulo), relatórios e sistema. O grupo
     * editado vem da URL (na v4 vinha do idPermissao do POST).
     */
    private function formulario(?object $grupo)
    {
        $erros = [];
        $doLogado = $grupo !== null && (int) $grupo->idPermissao === (int) $this->session->userdata('permissao');
        // O grupo Administrador (instalação) e o do usuário logado não podem
        // ser desativados nem perder o acesso a usuários e permissões.
        $protegido = $doLogado || ($grupo !== null && (int) $grupo->idPermissao === PERMISSAO_ADMIN);

        if ($this->input->method() === 'post') {
            [$dados, $erros] = permissaoDadosDoFormulario($this->input->post(), $grupo === null);
            // Exigir 2FA do grupo (#2876): só grava se a migration já criou a coluna.
            if ($this->db->field_exists('exigir_2fa', 'permissoes')) {
                $dados['exigir_2fa'] = in_array($this->input->post('exigir_2fa'), ['1', 'on'], true) ? 1 : 0;
            }

            if ($protegido && $dados['situacao'] !== 1) {
                $erros['situacao'] = 'Este grupo não pode ser desativado.';
            }
            if ($protegido && array_diff(['cPermissao', 'cUsuario'], permissoesMarcadas($dados['permissoes'])) !== []) {
                $erros['_geral'] = ($doLogado ? 'Este é o grupo do seu usuário' : 'Este é o grupo Administrador') . ': mantenha "Usuários" e "Permissões" marcados para não perder o acesso a estas telas.';
            }

            // Ninguém concede permissão que não tem (#2879): senão cPermissao vira administrador.
            if ($erros === [] && ! $this->podeDelegar(permissoesMarcadas($dados['permissoes']))) {
                $erros['_geral'] = 'Você só pode marcar permissões que você também tem.';
            }

            if ($erros === []) {
                $salvou = $grupo === null
                    ? $this->permissoes_model->add('permissoes', $dados + ['data' => date('Y-m-d')])
                    : $this->permissoes_model->edit('permissoes', $dados, 'idPermissao', (int) $grupo->idPermissao);

                if ($salvou) {
                    log_info($grupo === null ? 'Adicionou uma permissão' : 'Alterou uma permissão. ID: ' . (int) $grupo->idPermissao);
                    $this->session->set_flashdata('success', $grupo === null ? 'Grupo de permissão criado.' : 'Alterações salvas.');

                    return redirect($grupo === null ? 'permissoes' : 'permissoes/editar/' . (int) $grupo->idPermissao);
                }

                $erros['_geral'] = 'Não foi possível salvar. Tente de novo.';
            }
        }

        $post = $this->input->method() === 'post' ? $this->input->post() : null;

        // Novo grupo a partir de outro (?perfil=ID): copia nome e permissões.
        $base = null;
        if ($grupo === null && $post === null && (int) $this->input->get('perfil') > 0) {
            $base = $this->permissoes_model->getById((int) $this->input->get('perfil'));
        }

        // Perfil pronto (?modelo=atendente): só pré-marca; salvar segue as mesmas regras.
        $modelo = null;
        if ($grupo === null && $post === null && $base === null && is_string($this->input->get('modelo'))) {
            $modelo = permissoesModelos()[$this->input->get('modelo')] ?? null;
        }

        $this->data['grupo'] = $grupo;
        $this->data['valores'] = [
            'nome' => $post !== null ? (is_scalar($post['nome'] ?? null) ? trim((string) $post['nome']) : '') : ($base !== null ? trim($base->nome . ' (cópia)') : ($modelo['nome'] ?? (string) ($grupo->nome ?? ''))),
            'situacao' => $post !== null ? in_array($post['situacao'] ?? null, ['1', 'on'], true) : (int) ($grupo->situacao ?? 1) === 1,
            'exigir_2fa' => $post !== null ? in_array($post['exigir_2fa'] ?? null, ['1', 'on'], true) : (int) ($grupo->exigir_2fa ?? 0) === 1,
            'marcadas' => $post !== null
                ? permissoesMarcadas(json_encode(permissoesDoFormulario($post['permissoes'] ?? [])))
                : ($modelo !== null
                    ? permissoesMarcadas(json_encode(permissoesDoFormulario($modelo['chaves'])))
                    : ($grupo === null && $base === null
                    ? permissoesMarcadas(json_encode(permissoesDoFormulario(permissoes_chaves_padrao())))
                    : permissoesMarcadas($base->permissoes ?? $grupo->permissoes ?? null))),
        ];
        $this->data['erros'] = $erros;
        $this->data['do_logado'] = $doLogado;
        $this->data['protegido'] = $protegido;
        $this->data['view'] = 'permissoes/formulario';

        return $this->layout();
    }

    /**
     * Desativa um grupo (POST com o token CSRF). O grupo do usuário logado
     * fica de fora; os usuários de um grupo inativo perdem o acesso.
     */
    public function desativar()
    {
        $id = (int) $this->input->post('id');
        $grupo = $id > 0 ? $this->permissoes_model->getById($id) : null;

        if (! $grupo) {
            $this->session->set_flashdata('error', 'Grupo de permissão não encontrado.');
            redirect(site_url('permissoes/gerenciar/'));
        }

        if ($id === (int) $this->session->userdata('permissao') || $id === PERMISSAO_ADMIN) {
            $this->session->set_flashdata('error', $id === PERMISSAO_ADMIN ? 'O grupo Administrador não pode ser desativado.' : 'Este é o grupo do seu usuário: ele não pode ser desativado.');
            redirect(site_url('permissoes/gerenciar/'));
        }

        if ($this->permissoes_model->edit('permissoes', ['situacao' => 0], 'idPermissao', $id)) {
            log_info('Desativou uma permissão. ID: ' . $id);
            $this->session->set_flashdata('success', 'Grupo "' . $grupo->nome . '" desativado.');
        } else {
            $this->session->set_flashdata('error', 'Erro ao desativar o grupo.');
        }

        redirect(site_url('permissoes/gerenciar/'));
    }

    /**
     * Reativa um grupo desativado (POST com o token CSRF).
     */
    public function reativar()
    {
        $id = (int) $this->input->post('id');
        $grupo = $id > 0 ? $this->permissoes_model->getById($id) : null;

        if (! $grupo) {
            $this->session->set_flashdata('error', 'Grupo de permissão não encontrado.');
            redirect(site_url('permissoes/gerenciar/'));
        }

        if ($this->permissoes_model->edit('permissoes', ['situacao' => 1], 'idPermissao', $id)) {
            log_info('Reativou uma permissão. ID: ' . $id);
            $this->session->set_flashdata('success', 'Grupo "' . $grupo->nome . '" reativado.');
        } else {
            $this->session->set_flashdata('error', 'Erro ao reativar o grupo.');
        }

        redirect(site_url('permissoes/gerenciar/'));
    }

    /**
     * Duplica um grupo como ponto de partida para um novo: abre o formulário de
     * novo grupo já com o nome "(cópia)" e as permissões marcadas.
     * `/permissoes/duplicar/ID`
     */
    public function duplicar()
    {
        $id = $this->uri->segment(3);
        if (! $id || ! is_numeric($id) || ! $this->permissoes_model->getById((int) $id)) {
            $this->session->set_flashdata('error', 'Grupo de permissão não encontrado.');
            redirect(site_url('permissoes/gerenciar/'));
        }

        redirect(site_url('permissoes/adicionar?perfil=' . (int) $id));
    }
}
