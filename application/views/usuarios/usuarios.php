<?php
/**
 * Listagem de usuários (#2846), no padrão das listagens da v5 (#2852):
 * filtros em GET, data-table que vira cartões abaixo de 640px, empty-state
 * para "nada encontrado", paginação que mantém os filtros, "Novo usuário" na
 * topbar e exclusão com um modal-confirm só (data-valor-* do botão da linha).
 *
 * @var list<object>          $results
 * @var array<string, string> $filtros
 * @var int                   $total
 * @var int                   $logado  Id do usuário logado
 * @var string                $hoje
 * @var array                 $paginacao
 * @var list<object>          $perfis      Grupos de permissão (filtro de perfil)
 * @var array<string, int>    $bloqueios   [e-mail minúsculo => segundos] de quem errou a senha demais
 */
$temFiltro = $filtros !== [];
$bloqueios ??= [];
$perfis ??= [];
$opcoesPerfil = [];
foreach ($perfis as $perfil) {
    $opcoesPerfil[(string) $perfil->idPermissao] = (string) $perfil->nome . ((int) $perfil->situacao === 1 ? '' : ' (inativo)');
}
$variantesForca = ['perigo' => 'danger', 'alerta' => 'warning', 'info' => 'info', 'sucesso' => 'success', 'neutro' => 'neutral'];
$minutosDeBloqueio = static fn ($u) => (int) ceil((int) ($bloqueios[mb_strtolower(trim((string) $u->email))] ?? 0) / 60);

$colunas = [
    ['label' => 'Nome', 'class' => 'min-w-40 [overflow-wrap:anywhere]', 'render' => fn ($u) => [
        usuarioPodeSerEditadoPor((int) $u->idUsuarios, $logado) === null
            ? component('link', ['label' => (string) $u->nome, 'href' => site_url('usuarios/editar/' . (int) $u->idUsuarios), 'class' => 'font-medium'])
            : (string) $u->nome,
        (int) $u->idUsuarios === $logado ? component('pill-status', ['label' => 'você', 'variant' => 'info', 'dot' => false]) : '',
    ]],
    ['key' => 'email', 'label' => 'E-mail', 'class' => 'min-w-48 [overflow-wrap:anywhere]', 'hide_until' => 'lg'],
    ['key' => 'telefone', 'label' => 'Telefone', 'nowrap' => true, 'hide_until' => 'xl'],
    ['label' => 'Grupo', 'nowrap' => true, 'render' => function ($u) {
        $inativo = isset($u->permissao_situacao) && (int) $u->permissao_situacao !== 1;

        return [(string) ($u->permissao ?? 'Grupo removido'), $inativo ? component('pill-status', ['label' => 'Perfil inativo', 'variant' => 'warning']) : ''];
    }],
    ['label' => 'Situação', 'nowrap' => true, 'render' => function ($u) use ($hoje, $minutosDeBloqueio) {
        $pill = usuarioSituacaoPill($u, $hoje);
        $expira = dataBr($u->dataExpiracao ?? null);
        $min = $minutosDeBloqueio($u);

        return [
            component('pill-status', $pill),
            $pill['label'] === 'Ativo' && $expira !== '' ? ' até ' . $expira : '',
            $min > 0 ? component('pill-status', ['label' => 'Bloqueado ' . $min . ' min', 'variant' => 'warning']) : '',
        ];
    }],
    ['label' => 'Senha', 'nowrap' => true, 'hide_until' => '2xl', 'render' => function ($u) use ($variantesForca) {
        [$texto, $classe] = senha_forca_rotulo($u->senha_forca ?? null);

        return component('pill-status', ['label' => $texto, 'variant' => $variantesForca[$classe] ?? 'neutral']);
    }],
    ['label' => 'Último acesso', 'nowrap' => true, 'hide_until' => 'lg', 'render' => fn ($u) => dataBr($u->ultimo_acesso ?? null) ?: 'Nunca'],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'fixa' => true, 'render' => function ($u) use ($logado, $minutosDeBloqueio) {
        $acoes = [];
        if ($minutosDeBloqueio($u) > 0) {
            $acoes[] = component('button', ['label' => 'Liberar acesso de ' . $u->nome, 'icon' => 'key-round', 'icon_only' => true, 'tone' => 'more', 'size' => 'sm', 'attrs' => [
                'data-modal-abrir' => 'liberar-usuario',
                'data-valor-id' => (string) $u->idUsuarios,
                'data-valor-nome' => (string) $u->nome,
            ]]);
        }
        if (usuarioPodeSerEditadoPor((int) $u->idUsuarios, $logado) === null) {
            $acoes[] = component('button', ['label' => 'Editar ' . $u->nome, 'icon' => 'pencil', 'icon_only' => true, 'tone' => 'edit', 'size' => 'sm', 'href' => site_url('usuarios/editar/' . (int) $u->idUsuarios)]);
        }
        if (usuarioPodeSerRemovido((int) $u->idUsuarios, $logado) === null) {
            $acoes[] = component('button', ['label' => 'Excluir ' . $u->nome, 'icon' => 'trash-2', 'icon_only' => true, 'tone' => 'delete', 'size' => 'sm', 'attrs' => [
                'data-modal-abrir' => 'excluir-usuario',
                'data-valor-id' => (string) $u->idUsuarios,
                'data-valor-nome' => (string) $u->nome,
            ]]);
        }

        return $acoes;
    }],
];

$resumo = ($total === 1 ? '1 usuário' : number_format($total, 0, ',', '.') . ' usuários') . ($temFiltro ? ($total === 1 ? ' encontrado' : ' encontrados') . ' com os filtros' : '');
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <section class="rounded-xl border border-border bg-surface p-4 shadow-card sm:p-5">
        <?= component('page-header', ['icon' => 'users', 'title' => 'Usuários', 'subtitle' => 'Quem acessa o sistema, com o perfil, a situação e a validade de cada conta. ' . $resumo,
            'actions' => [...(! empty($pode_perfis) ? [component('button', ['label' => 'Perfis', 'icon' => 'key-round', 'href' => site_url('permissoes'), 'variant' => 'dark'])] : []),
            component('button', ['label' => 'Usuário', 'icon' => 'plus', 'href' => site_url('usuarios/adicionar'), 'variant' => 'success'])
            ]]) ?>

    <form method="get" action="<?= e(site_url('usuarios')) ?>" role="search" aria-label="Filtrar usuários" class="mb-4 grid items-end gap-3 rounded-lg border border-border bg-surface-subtle p-3 sm:grid-cols-[minmax(0,1fr)_12rem_12rem_auto]">
        <?php if (($por_pagina ?? 10) !== 10) { ?><input type="hidden" name="por_pagina" value="<?= e((string) $por_pagina) ?>"><?php } ?>
        <?= component('input', ['name' => 'pesquisa', 'label' => 'Buscar', 'type' => 'search', 'value' => $filtros['pesquisa'] ?? null, 'placeholder' => 'Nome, e-mail, CPF ou telefone', 'attrs' => ['maxlength' => 100]]) ?>
        <?= component('select', ['name' => 'perfil', 'label' => 'Perfil', 'placeholder' => 'Todos', 'options' => $opcoesPerfil, 'selected' => $filtros['perfil'] ?? null]) ?>
        <?= component('select', ['name' => 'situacao', 'label' => 'Situação', 'placeholder' => 'Todas', 'options' => ['ativo' => 'Ativos', 'inativo' => 'Inativos'], 'selected' => $filtros['situacao'] ?? null]) ?>
        <div class="flex gap-2">
            <?= component('button', ['label' => 'Buscar', 'icon' => 'search', 'variant' => 'orange', 'type' => 'submit']) ?>
            <?php if ($temFiltro) { ?>
                <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url('usuarios')]) ?>
            <?php } ?>
        </div>
    </form>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $results,
        'caption' => 'Usuários',
        'empty' => $temFiltro
            ? component('empty-state', [
                'title' => 'Nenhum usuário para este filtro',
                'message' => 'Ajuste a busca ou limpe os filtros.',
                'icon' => 'search-x',
                'action' => component('button', ['label' => 'Limpar filtros', 'variant' => 'outline', 'href' => site_url('usuarios')]),
                'class' => 'border-0',
            ])
            : component('empty-state', [
                'title' => 'Nenhum usuário cadastrado',
                'message' => 'Use o botão "Novo usuário" para criar o primeiro acesso.',
                'icon' => 'users',
                'class' => 'border-0',
            ]),
        'toolbar' => [
            'action' => site_url('usuarios'),
            'per_page' => $por_pagina ?? 10,
            'search_name' => 'pesquisa',
            'search' => $filtros['pesquisa'] ?? '',
            'hidden' => array_diff_key($filtros, ['pesquisa' => 1]),
        ],
    ]) ?>

    <?= component('pagination', $paginacao) ?>
    </section>
</div>

<form id="form-excluir-usuario" method="post" action="<?= e(site_url('usuarios/excluir') . listagemQuery($filtros)) ?>" hidden>
    <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
    <input type="hidden" name="id" value="" data-modal-de="excluir-usuario" data-modal-valor="id">
</form>
<?= component('modal-confirm', [
    'id' => 'excluir-usuario',
    'title' => 'Excluir usuário?',
    'message' => [
        new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'),
        ' perde o acesso ao painel e sai da lista. Quem tem OS, vendas ou lançamentos não pode ser excluído: desative em vez disso. Essa ação não pode ser desfeita.',
    ],
    'confirm_label' => 'Excluir',
    'confirm_attrs' => ['form' => 'form-excluir-usuario'],
]) ?>

<form id="form-liberar-usuario" method="post" action="<?= e(site_url('usuarios/liberarAcesso') . listagemQuery($filtros)) ?>" hidden>
    <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
    <input type="hidden" name="id" value="" data-modal-de="liberar-usuario" data-modal-valor="id">
</form>
<?= component('modal-confirm', [
    'id' => 'liberar-usuario',
    'title' => 'Liberar o acesso?',
    'message' => [
        new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'),
        ' errou a senha várias vezes e está bloqueado. Liberar zera as tentativas e permite entrar de novo agora.',
    ],
    'confirm_label' => 'Liberar acesso',
    'confirm_attrs' => ['form' => 'form-liberar-usuario'],
]) ?>
