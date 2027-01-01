<?php
/**
 * Página única dos relatórios: um cartão por relatório liberado ao usuário.
 *
 * @var array $layout
 */
$itens = [];
foreach ($layout['grupos'] as $grupo) {
    foreach ($grupo['itens'] as $item) {
        if (($item['pagina'] ?? null) === 'relatorios') {
            $itens = $item['itens'];
        }
    }
}
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <?= component('page-header', ['icon' => 'chart-column', 'title' => 'Relatórios', 'subtitle' => 'Escolha o assunto.']) ?>

    <?php if ($itens === []) { ?>
        <?= component('empty-state', ['title' => 'Nenhum relatório liberado', 'message' => 'Peça acesso ao administrador.', 'icon' => 'chart-column']) ?>
    <?php } else { ?>
        <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($itens as $item) { ?>
                <li>
                    <a href="<?= e(site_url($item['url'])) ?>" class="flex min-h-16 items-center gap-3 rounded-lg border border-border bg-surface p-4 text-label-md text-text shadow-card hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring">
                        <?= icon('chart-column', ['class' => 'size-5 shrink-0 text-muted']) ?><?= e($item['label']) ?>
                    </a>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
</div>
