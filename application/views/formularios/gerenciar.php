<?php
/**
 * Formulários de atendimento: lista, duplicar (POST) e excluir (modal-confirm,
 * POST com CSRF; o módulo formularios/gerenciar aponta a URL pelo id da linha).
 *
 * @var list<object> $results
 * @var array        $etapas
 * @var array        $camposCount
 */
$colunas = [
    ['label' => 'Formulário', 'render' => fn ($r) => [
        new HtmlSeguro('<strong class="font-medium text-text">' . e($r->nome) . '</strong>'),
        ! empty($r->descricao) ? new HtmlSeguro('<small class="block text-caption text-muted">' . e($r->descricao) . '</small>') : '',
        (int) $r->obrigatorio === 1 ? component('pill-status', ['label' => 'Obrigatório', 'variant' => 'danger', 'dot' => false]) : '',
    ]],
    ['label' => 'Etapa', 'nowrap' => true, 'render' => fn ($r) => $etapas[$r->etapa] ?? $r->etapa],
    ['label' => 'Tipo de serviço', 'nowrap' => true, 'render' => fn ($r) => ! empty($r->tipo_servico) ? tipo_servico_rotulo($r->tipo_servico) : 'Todos'],
    ['label' => 'Campos', 'align' => 'right', 'render' => fn ($r) => (string) (int) ($camposCount[$r->idFormulario] ?? 0)],
    ['label' => 'Status', 'nowrap' => true, 'render' => fn ($r) => component('pill-status', (int) $r->ativo === 1 ? ['label' => 'Ativo', 'variant' => 'success'] : ['label' => 'Desativado', 'variant' => 'warning'])],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => fn ($r) => [
        component('button', ['label' => 'Editar ' . $r->nome, 'icon' => 'pencil', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('formularios/editar/' . (int) $r->idFormulario)]),
        new HtmlSeguro('<form action="' . e(site_url('formularios/duplicar/' . (int) $r->idFormulario)) . '" method="post" class="inline"><input type="hidden" name="' . e($this->security->get_csrf_token_name()) . '" value="' . e($this->security->get_csrf_hash()) . '">'
            . component('button', ['label' => 'Duplicar ' . $r->nome, 'icon' => 'copy', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'type' => 'submit']) . '</form>'),
        component('button', ['label' => 'Excluir ' . $r->nome, 'icon' => 'trash-2', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'class' => 'hover:text-danger-ink', 'attrs' => ['data-modal-abrir' => 'excluir-formulario', 'data-valor-id' => (string) (int) $r->idFormulario, 'data-valor-nome' => (string) $r->nome]]),
    ]],
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('formularios/gerenciar') ?>>
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Formulários de Atendimento</h1>
            <p class="text-caption text-muted">Perguntas que o técnico responde ao iniciar, durante e finalizar um atendimento.</p>
        </div>
        <?= component('button', ['label' => 'Novo formulário', 'icon' => 'plus', 'href' => site_url('formularios/adicionar')]) ?>
    </header>

    <p class="text-body-md text-muted">Monte formulários personalizados (texto, área de texto, seleção suspensa e mais) para o técnico preencher em cada etapa do atendimento: <strong class="font-semibold text-text">ao iniciar</strong>, <strong class="font-semibold text-text">durante</strong> e <strong class="font-semibold text-text">ao finalizar</strong> a atividade.</p>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $results,
        'caption' => 'Formulários de atendimento',
        'empty' => component('empty-state', ['title' => 'Nenhum formulário cadastrado ainda', 'message' => 'Clique em Novo formulário para começar.', 'icon' => 'file-text', 'class' => 'border-0']),
    ]) ?>
</div>

<form id="form-excluir-formulario" method="post" action="<?= e(site_url('formularios/excluir')) ?>" data-url-base="<?= e(site_url('formularios/excluir')) ?>" hidden>
    <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
</form>
<?= component('modal-confirm', [
    'id' => 'excluir-formulario',
    'title' => 'Excluir formulário?',
    'message' => [new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'), ' deixará de aparecer no atendimento. As respostas já coletadas não são apagadas.'],
    'confirm_label' => 'Excluir',
    'confirm_attrs' => ['form' => 'form-excluir-formulario'],
]) ?>
