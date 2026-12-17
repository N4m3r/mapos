<?php
/**
 * Grupos de permissão (#2846): data-table com o nome, quantos usuários usam
 * cada grupo, a criação e a situação em pill-status. "Novo grupo" na topbar;
 * desativar confirma em modal-confirm (os usuários do grupo perdem o acesso).
 * O grupo do usuário logado não pode ser desativado.
 *
 * @var list<object> $results
 * @var int          $grupo_logado
 */
$colunas = [
    ['label' => 'Grupo', 'class' => 'min-w-40 [overflow-wrap:anywhere]', 'render' => fn ($g) => [
        component('link', ['label' => (string) $g->nome, 'href' => site_url('permissoes/editar/' . (int) $g->idPermissao), 'class' => 'font-medium']),
        (int) $g->idPermissao === PERMISSAO_ADMIN ? component('pill-status', ['label' => 'admin', 'variant' => 'roxo', 'dot' => false]) : '',
    ]],
    ['label' => 'Permissões liberadas', 'nowrap' => true, 'render' => function ($g) {
        $liberadas = (int) ($g->liberadas ?? 0);
        $total = (int) ($g->total_chaves ?? 0);
        $percentual = $total > 0 ? (int) round($liberadas * 100 / $total) : 0;

        // Só inteiros entram na marcação (nenhum dado de usuário).
        return new HtmlSeguro('<div><progress class="h-2 w-32" max="100" value="' . $percentual . '" aria-label="' . $liberadas . ' de ' . $total . ' permissões"></progress><div class="text-caption text-muted tabular-nums">' . $liberadas . ' de ' . $total . ' (' . $percentual . '%)</div></div>');
    }],
    ['label' => 'Usuários', 'align' => 'right', 'nowrap' => true, 'render' => fn ($g) => (int) $g->usuarios > 0
        ? component('link', ['label' => (string) (int) $g->usuarios, 'href' => site_url('usuarios') . '?perfil=' . (int) $g->idPermissao])
        : component('pill-status', ['label' => 'nenhum', 'variant' => 'neutral', 'dot' => false])],
    ['label' => 'Criado em', 'align' => 'right', 'nowrap' => true, 'hide_until' => 'md', 'render' => fn ($g) => dataBr($g->data)],
    ['label' => 'Situação', 'nowrap' => true, 'render' => fn ($g) => component('pill-status', (int) $g->situacao === 1 ? ['label' => 'Ativo', 'variant' => 'success'] : ['label' => 'Inativo', 'variant' => 'neutral'])],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => function ($g) use ($grupo_logado) {
        $acoes = [component('button', ['label' => 'Editar ' . $g->nome, 'icon' => 'pencil', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('permissoes/editar/' . (int) $g->idPermissao)]),
            component('button', ['label' => 'Duplicar ' . $g->nome, 'icon' => 'copy', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('permissoes/duplicar/' . (int) $g->idPermissao)])];
        if ((int) $g->situacao === 1 && (int) $g->idPermissao !== $grupo_logado && (int) $g->idPermissao !== PERMISSAO_ADMIN) {
            $acoes[] = component('button', ['label' => 'Desativar ' . $g->nome, 'icon' => 'x', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'class' => 'hover:text-danger-ink', 'attrs' => [
                'data-modal-abrir' => 'desativar-grupo',
                'data-valor-id' => (string) $g->idPermissao,
                'data-valor-nome' => (string) $g->nome,
                'data-valor-usuarios' => (string) (int) $g->usuarios,
            ]]);
        }

        if ((int) $g->situacao !== 1) {
            $acoes[] = component('button', ['label' => 'Reativar ' . $g->nome, 'icon' => 'circle-check', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'type' => 'submit', 'attrs' => ['form' => 'form-reativar-grupo-' . (int) $g->idPermissao]]);
        }

        return $acoes;
    }],
];
?>
<div class="flex max-w-4xl flex-col gap-4 pt-2 pb-8">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Permissões</h1>
            <p class="text-caption text-muted">Cada usuário pertence a um grupo, que define o que ele pode ver e fazer.</p>
        </div>
        <?= component('button', ['label' => 'Ver usuários', 'icon' => 'users', 'variant' => 'outline', 'href' => site_url('usuarios')]) ?>
    </header>

    <?php // O fork avisava aqui como o uso do grupo afeta a desativação.?>
    <?= component('alert', ['variant' => 'info', 'message' => 'Desativar um grupo tira o acesso de quem está nele. Troque o grupo desses usuários em Usuários antes, ou reative o grupo em Editar.']) ?>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $results,
        'caption' => 'Grupos de permissão',
        'empty' => component('empty-state', ['title' => 'Nenhum grupo de permissão', 'message' => 'Crie um grupo para cadastrar usuários.', 'icon' => 'key-round', 'class' => 'border-0']),
    ]) ?>
</div>

<?php foreach ($results as $g) { ?>
    <?php if ((int) $g->situacao !== 1) { ?>
        <form id="form-reativar-grupo-<?= (int) $g->idPermissao ?>" method="post" action="<?= e(site_url('permissoes/reativar')) ?>" hidden>
            <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
            <input type="hidden" name="id" value="<?= (int) $g->idPermissao ?>">
        </form>
    <?php } ?>
<?php } ?>
<form id="form-desativar-grupo" method="post" action="<?= e(site_url('permissoes/desativar')) ?>" hidden>
    <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
    <input type="hidden" name="id" value="" data-modal-de="desativar-grupo" data-modal-valor="id">
</form>
<?= component('modal-confirm', [
    'id' => 'desativar-grupo',
    'title' => 'Desativar grupo?',
    'message' => [
        'O grupo ',
        new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'),
        ' sai da lista de grupos dos usuários, e quem está nele (',
        new HtmlSeguro('<span data-modal-valor="usuarios"></span>'),
        ' usuário(s)) perde o acesso ao painel. Dá para reativar em Editar.',
    ],
    'confirm_label' => 'Desativar',
    'confirm_attrs' => ['form' => 'form-desativar-grupo'],
]) ?>
