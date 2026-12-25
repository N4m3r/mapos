<?php
/**
 * Lançamentos e extras: filtro por competência e colaborador, lista, aprovação
 * e cadastro em modal. "Novo lançamento" é a ação principal da topbar.
 *
 * @var list<object> $lancamentos
 * @var list<object> $colaboradores
 */
$somente_pendentes = ! empty($somente_pendentes);
$tipos = rhTiposLancamento();
$f = fn (array $a = []) => ['form' => 'form-lancamento'] + $a;
$opcColab = [];
foreach ($colaboradores as $c) {
    $opcColab[(string) $c->id] = (string) $c->nome;
}
$csrfN = $this->security->get_csrf_token_name();
$csrfH = $this->security->get_csrf_hash();
$colunas = [
    ['label' => 'Colaborador', 'render' => fn ($l) => $l->nome_colaborador ?: '#' . $l->colaborador_id],
    ['label' => 'Tipo', 'nowrap' => true, 'render' => fn ($l) => $tipos[$l->tipo] ?? $l->tipo],
    ['label' => 'Descrição', 'hide_until' => 'md', 'render' => fn ($l) => (string) $l->descricao],
    ['label' => 'Qtd', 'align' => 'right', 'hide_until' => 'lg', 'render' => fn ($l) => $l->quantidade !== null ? rtrim(rtrim(number_format($l->quantidade, 2, ',', '.'), '0'), ',') : '-'],
    ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => fn ($l) => rhBloco($l->natureza === 'desconto' ? 'text-danger-ink' : 'text-success-ink', [($l->natureza === 'desconto' ? '- ' : '+ ') . rhBrl($l->valor)], 'span')],
    ['label' => 'Aprovação', 'nowrap' => true, 'render' => function ($l) use ($csrfN, $csrfH) {
        if ($l->aprovado) {
            return component('pill-status', ['label' => 'Aprovado', 'variant' => 'success']);
        }

        return [
            component('pill-status', ['label' => 'Pendente', 'variant' => 'warning']),
            new HtmlSeguro('<form method="post" action="' . e(site_url('rh/aprovarLancamento')) . '" class="inline"><input type="hidden" name="' . e($csrfN) . '" value="' . e($csrfH) . '"><input type="hidden" name="id" value="' . (int) $l->id . '">'
                . component('button', ['label' => 'Aprovar', 'type' => 'submit', 'variant' => 'outline', 'size' => 'sm']) . '</form>'),
        ];
    }],
    ['label' => 'Ações', 'nowrap' => true, 'render' => fn ($l) => [
        component('button', ['label' => 'Editar lançamento', 'icon' => 'pencil', 'icon_only' => true, 'tone' => 'edit', 'size' => 'sm', 'attrs' => [
            'data-modal-abrir' => 'modal-lancamento',
            'data-rh-dados' => rhJson(['id' => $l->id, 'colaborador_id' => (string) $l->colaborador_id, 'competencia' => $l->competencia, 'tipo' => $l->tipo, 'descricao' => $l->descricao, 'quantidade' => $l->quantidade, 'valor' => $l->valor, 'aprovado' => (int) $l->aprovado, '_titulo' => 'Editar lançamento']),
        ]]),
        component('button', ['label' => 'Excluir lançamento', 'icon' => 'trash-2', 'icon_only' => true, 'tone' => 'delete', 'size' => 'sm', 'attrs' => [
            'data-modal-abrir' => 'excluir-lancamento', 'data-valor-id' => (string) $l->id,
            'data-valor-nome' => ($l->nome_colaborador ?: '#' . $l->colaborador_id) . ' - ' . ($tipos[$l->tipo] ?? $l->tipo) . ' (' . rhBrl($l->valor) . ')',
        ]]),
    ]],
];
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none" <?= js_module('rh/modal-dados') ?>>
    <?php $this->load->view('rh/_subnav', ['ativo' => 'lancamentos']); ?>
    <?= component('page-header', ['title' => 'Lançamentos e extras', 'subtitle' => ($somente_pendentes ? 'Mostrando só as horas extras aguardando aprovação (todas as competências).' : 'Valores extras e descontos lançados por colaborador.'), 'icon' => 'banknote']) ?>

    <form method="get" action="<?= e(site_url('rh/lancamentos')) ?>" aria-label="Filtrar lançamentos" class="grid items-end gap-3 rounded-lg border border-border bg-surface-subtle p-3 sm:grid-cols-[12rem_minmax(0,1fr)_auto]">
        <?= component('input', ['name' => 'competencia', 'label' => 'Competência', 'type' => 'month', 'value' => $competencia]) ?>
        <?= component('select', ['name' => 'colaborador_id', 'label' => 'Colaborador', 'placeholder' => 'Todos os colaboradores', 'options' => $opcColab, 'selected' => (string) $colaborador_id]) ?>
        <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'orange', 'type' => 'submit']) ?>
    </form>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $lancamentos,
        'caption' => 'Lançamentos',
        'empty' => component('empty-state', [
            'title' => $somente_pendentes ? 'Nenhuma hora extra pendente' : 'Nenhum lançamento na competência',
            'message' => $somente_pendentes ? null : 'Registre extras, bônus, adiantamentos e descontos do mês.',
            'icon' => 'banknote',
            'action' => $somente_pendentes
                ? component('button', ['label' => 'Ver lançamentos do mês', 'variant' => 'outline', 'href' => site_url('rh/lancamentos')])
                : component('button', ['label' => 'Novo lançamento', 'icon' => 'plus', 'variant' => 'outline', 'attrs' => ['data-modal-abrir' => 'modal-lancamento', 'data-rh-novo' => true]]),
            'class' => 'border-0',
        ]),
    ]) ?>
</div>

<form id="form-lancamento" method="post" action="<?= e(site_url('rh/salvarLancamento')) ?>" hidden>
    <input type="hidden" name="<?= e($csrfN) ?>" value="<?= e($csrfH) ?>">
    <input type="hidden" name="id" value="">
</form>
<?= component('modal', [
    'id' => 'modal-lancamento',
    'title' => 'Novo lançamento',
    'attrs' => ['data-rh-formulario' => 'form-lancamento'],
    'body' => [rhBloco('grid gap-4 sm:grid-cols-2', [
        rhBloco('sm:col-span-2', [component('select', ['name' => 'colaborador_id', 'id' => 'l-colab', 'label' => 'Colaborador', 'options' => $opcColab, 'selected' => (string) $colaborador_id, 'attrs' => $f()])]),
        component('input', ['name' => 'competencia', 'id' => 'l-comp', 'label' => 'Competência', 'type' => 'month', 'value' => $competencia, 'attrs' => $f()]),
        component('select', ['name' => 'tipo', 'id' => 'l-tipo', 'label' => 'Tipo', 'options' => $tipos, 'attrs' => $f()]),
        rhBloco('sm:col-span-2', [component('input', ['name' => 'descricao', 'id' => 'l-desc', 'label' => 'Descrição', 'attrs' => $f(['maxlength' => 255])])]),
        component('input', ['name' => 'quantidade', 'id' => 'l-qtd', 'label' => 'Quantidade', 'attrs' => $f(['inputmode' => 'decimal'])]),
        component('input', ['name' => 'valor', 'id' => 'l-valor', 'label' => 'Valor (R$)', 'attrs' => $f(['inputmode' => 'decimal'])]),
        rhBloco('sm:col-span-2', [
            component('checkbox', ['name' => 'aprovado', 'id' => 'l-aprov', 'value' => '1', 'label' => 'Já aprovado', 'help' => 'Horas extras ficam pendentes de aprovação do administrativo (conforme a configuração CLT).', 'attrs' => $f()]),
        ]),
    ])],
    'footer' => [
        component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
        component('button', ['label' => 'Salvar', 'icon' => 'save', 'type' => 'submit', 'attrs' => ['form' => 'form-lancamento']]),
    ],
]) ?>

<form id="form-excluir-lancamento" method="post" action="<?= e(site_url('rh/excluirLancamento')) ?>" hidden>
    <input type="hidden" name="<?= e($csrfN) ?>" value="<?= e($csrfH) ?>">
    <input type="hidden" name="id" value="" data-modal-de="excluir-lancamento" data-modal-valor="id">
</form>
<?= component('modal-confirm', [
    'id' => 'excluir-lancamento',
    'title' => 'Excluir lançamento?',
    'message' => [new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'), ' será removido.'],
    'confirm_label' => 'Excluir',
    'confirm_attrs' => ['form' => 'form-excluir-lancamento'],
]) ?>
