<?php
/**
 * Lista de colaboradores: busca e situação num formulário GET, data-table
 * (cartões no celular) e exclusão num modal-confirm só, preenchido pela linha.
 * "Novo colaborador" é a ação principal da topbar (controller).
 *
 * @var list<object> $colaboradores
 * @var string|null  $busca
 * @var string       $filtro_situacao '', '1' ou '0'
 */
$podeEditar = $this->permission->checkPermission($this->session->userdata('permissao'), 'eRh');
$filtrando = ($busca !== null && $busca !== '') || $filtro_situacao !== '';
$voltarLista = '?voltar=' . rawurlencode('rh/colaboradores');

$colunas = [
    ['label' => 'Nome', 'class' => 'min-w-48', 'render' => fn ($c) => rhBloco('flex items-center gap-3', [
        rhAvatar((string) $c->nome, ! empty($c->tem_foto) ? site_url('rh/fotoColaborador/' . $c->id) : null),
        component('link', ['label' => (string) $c->nome, 'href' => site_url('rh/ficha/' . $c->id . $voltarLista), 'class' => 'font-medium']),
    ])],
    ['label' => 'Cargo', 'render' => fn ($c) => $c->cargo ?: '-'],
    ['label' => 'Unidade', 'hide_until' => 'md', 'render' => fn ($c) => $c->nome_unidade ?: '-'],
    ['label' => 'Jornada', 'hide_until' => 'lg', 'render' => fn ($c) => $c->nome_jornada ?: '-'],
    ['label' => 'Situação', 'nowrap' => true, 'render' => fn ($c) => component('pill-status', $c->situacao ? ['label' => 'Ativo', 'variant' => 'success'] : ['label' => 'Inativo', 'variant' => 'neutral'])],
    ['label' => 'Ações', 'nowrap' => true, 'render' => function ($c) use ($podeEditar, $voltarLista) {
        $acoes = [
            component('button', ['label' => 'Espelho de ponto de ' . $c->nome, 'icon' => 'file-text', 'icon_only' => true, 'tone' => 'view', 'size' => 'sm', 'href' => site_url('rh/espelho/' . $c->id . '/' . date('Y-m') . $voltarLista)]),
        ];
        if ($podeEditar) {
            $acoes[] = component('button', ['label' => 'Biometria facial de ' . $c->nome, 'icon' => 'camera', 'icon_only' => true, 'tone' => 'more', 'size' => 'sm', 'href' => site_url('rh/biometria/' . $c->id)]);
            $acoes[] = component('button', ['label' => 'Editar ' . $c->nome, 'icon' => 'pencil', 'icon_only' => true, 'tone' => 'edit', 'size' => 'sm', 'href' => site_url('rh/editarColaborador/' . $c->id . $voltarLista)]);
            $acoes[] = component('button', ['label' => 'Excluir ' . $c->nome, 'icon' => 'trash-2', 'icon_only' => true, 'tone' => 'delete', 'size' => 'sm', 'attrs' => [
                'data-modal-abrir' => 'excluir-colaborador',
                'data-valor-id' => (string) $c->id,
                'data-valor-nome' => (string) $c->nome,
            ]]);
        }

        return $acoes;
    }],
];

$vazio = $filtrando
    ? component('empty-state', [
        'title' => 'Nenhum colaborador encontrado',
        'message' => 'Tente outra busca ou limpe os filtros.',
        'icon' => 'search-x',
        'action' => component('button', ['label' => 'Limpar filtros', 'variant' => 'outline', 'href' => site_url('rh/colaboradores')]),
        'class' => 'border-0',
    ])
    : component('empty-state', [
        'title' => 'Nenhum colaborador cadastrado',
        'message' => 'Cadastre o primeiro colaborador para começar a controlar o ponto.',
        'icon' => 'users',
        'action' => $podeEditar ? component('button', ['label' => 'Novo colaborador', 'icon' => 'plus', 'variant' => 'outline', 'href' => site_url('rh/adicionarColaborador')]) : null,
        'class' => 'border-0',
    ]);
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none">
    <?php $this->load->view('rh/_subnav', ['ativo' => 'colaboradores']); ?>

    <?= component('page-header', ['title' => 'Colaboradores', 'subtitle' => 'Cadastro e situação dos colaboradores.', 'icon' => 'users', 'actions' => $podeEditar ? [component('button', ['label' => 'Novo colaborador', 'icon' => 'plus', 'variant' => 'success', 'href' => site_url('rh/adicionarColaborador')])] : []]) ?>

    <form method="get" action="<?= e(site_url('rh/colaboradores')) ?>" role="search" aria-label="Filtrar colaboradores" class="grid items-end gap-3 rounded-lg border border-border bg-surface-subtle p-3 sm:grid-cols-[minmax(0,1fr)_14rem_auto]" <?= js_module('rh/navegacao') ?>>
        <?= component('input', [
            'name' => 'busca',
            'label' => 'Buscar',
            'type' => 'search',
            'value' => $busca,
            'placeholder' => 'Nome, CPF ou cargo',
            'attrs' => ['maxlength' => 100],
        ]) ?>
        <?= component('select', [
            'name' => 'situacao',
            'label' => 'Situação',
            'placeholder' => 'Todos',
            'options' => ['1' => 'Ativos', '0' => 'Inativos e desligados'],
            'selected' => $filtro_situacao,
            'attrs' => ['data-rh-enviar' => true],
        ]) ?>
        <div class="flex gap-2">
            <?= component('button', ['label' => 'Buscar', 'icon' => 'search', 'variant' => 'orange', 'type' => 'submit']) ?>
            <?php if ($filtrando) { ?>
                <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url('rh/colaboradores')]) ?>
            <?php } ?>
        </div>
    </form>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $colaboradores,
        'empty' => $vazio,
        'caption' => 'Colaboradores',
    ]) ?>
</div>

<?php if ($podeEditar) { ?>
    <form id="form-excluir-colaborador" method="post" action="<?= e(site_url('rh/excluirColaborador')) ?>" hidden>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="id" value="" data-modal-de="excluir-colaborador" data-modal-valor="id">
    </form>
    <?= component('modal-confirm', [
        'id' => 'excluir-colaborador',
        'title' => 'Excluir colaborador?',
        'message' => [
            new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'),
            ' será removido do cadastro. Para manter o histórico, prefira desligar o colaborador na tela de edição.',
        ],
        'confirm_label' => 'Excluir',
        'confirm_attrs' => ['form' => 'form-excluir-colaborador'],
    ]) ?>
<?php } ?>
