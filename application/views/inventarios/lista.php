<?php
/**
 * Inventários de estoque.
 *
 * @var list<object> $inventarios
 */
$variantes = ['aberto' => 'warning', 'finalizado' => 'success', 'cancelado' => 'neutral'];
$colunas = [
    ['key' => 'id', 'label' => '#', 'align' => 'right', 'nowrap' => true],
    ['label' => 'Descrição', 'class' => 'min-w-40', 'render' => static fn ($i) => component('link', ['label' => (string) $i->descricao, 'href' => site_url('inventarios/contar/' . (int) $i->id), 'class' => 'font-medium'])],
    ['label' => 'Situação', 'nowrap' => true, 'render' => static fn ($i) => component('pill-status', ['label' => ucfirst((string) $i->status), 'variant' => $variantes[$i->status] ?? 'neutral'])],
    ['label' => 'Contados', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($i) => (int) $i->contados . ' / ' . (int) $i->itens],
    ['label' => 'Aberto em', 'nowrap' => true, 'hide_until' => 'md', 'render' => static fn ($i) => date('d/m/Y H:i', strtotime($i->criado_em))],
    ['label' => 'Finalizado em', 'nowrap' => true, 'hide_until' => 'lg', 'render' => static fn ($i) => $i->finalizado_em ? date('d/m/Y H:i', strtotime($i->finalizado_em)) : '-'],
    ['label' => 'Responsável', 'hide_until' => 'lg', 'render' => static fn ($i) => $i->usuario ?: '-'],
    ['label' => 'Ações', 'align' => 'right', 'render' => static fn ($i) => component('button', ['label' => 'Abrir inventário ' . (int) $i->id, 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('inventarios/contar/' . (int) $i->id)])],
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header>
        <h1 class="font-display text-heading-xl text-text">Inventários de estoque</h1>
        <p class="text-caption text-muted">Conte o estoque real e ajuste as diferenças de forma registrada.</p>
    </header>

    <?= component('alert', ['variant' => 'info', 'message' => 'O inventário copia o estoque atual de todos os produtos. Digite as quantidades contadas (pode salvar e continuar depois) e finalize: o estoque dos produtos contados passa a ser o valor contado e cada diferença fica no histórico de movimentações. Produtos deixados em branco não são alterados.']) ?>

    <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'eProduto')) { ?>
        <form action="<?= e(site_url('inventarios/abrir')) ?>" method="post" novalidate class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-[minmax(0,1fr)_auto]">
            <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
            <?= component('input', ['name' => 'descricao', 'label' => 'Descrição do novo inventário', 'placeholder' => 'Ex.: Inventário mensal', 'attrs' => ['maxlength' => 150]]) ?>
            <?= component('button', ['label' => 'Novo inventário', 'icon' => 'plus', 'type' => 'submit']) ?>
        </form>
    <?php } ?>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $inventarios,
        'caption' => 'Inventários de estoque',
        'empty' => component('empty-state', ['title' => 'Nenhum inventário ainda', 'message' => 'Informe uma descrição e clique em "Novo inventário" para começar.', 'icon' => 'package', 'class' => 'border-0']),
    ]) ?>
</div>
