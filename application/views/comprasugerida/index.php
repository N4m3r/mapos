<?php
/**
 * Compra sugerida / ponto de pedido (ADR-008).
 *
 * @var list<array> $itens
 * @var array       $filtro     janela, prazo, cobertura, somente
 * @var bool        $disponivel
 */
$total = 0;
foreach ($itens as $i) {
    $total += $i['custo'];
}
$qs = http_build_query(['janela' => $filtro['janela'], 'prazo' => $filtro['prazo'], 'cobertura' => $filtro['cobertura'], 'somente' => $filtro['somente'] ? 1 : 0]);
$n = static fn ($v, int $d = 3) => number_format((float) $v, $d, ',', '.');

$colunas = [
    ['label' => 'Produto', 'class' => 'min-w-40', 'render' => static fn ($i) => [
        $i['descricao'],
        $i['unidade'] ? ' (' . $i['unidade'] . ')' : '',
        $i['abaixo'] ? [' ', component('pill-status', ['label' => 'Abaixo do mínimo', 'variant' => 'danger'])] : '',
    ]],
    ['label' => 'Estoque', 'align' => 'right', 'render' => static fn ($i) => $n($i['estoque'])],
    ['label' => 'Mínimo', 'align' => 'right', 'hide_until' => 'lg', 'render' => static fn ($i) => $n($i['estoqueMinimo'])],
    ['label' => 'Saídas', 'align' => 'right', 'hide_until' => 'lg', 'render' => static fn ($i) => $n($i['saidas'])],
    ['label' => 'Consumo/dia', 'align' => 'right', 'hide_until' => 'xl', 'render' => static fn ($i) => $n($i['consumo_diario'])],
    ['label' => 'Ponto de pedido', 'align' => 'right', 'hide_until' => 'xl', 'render' => static fn ($i) => $n($i['ponto_pedido'])],
    ['label' => 'Cobertura (dias)', 'align' => 'right', 'render' => static fn ($i) => $i['dias_cobertura'] === null ? '—' : $n($i['dias_cobertura'], 1)],
    ['label' => 'Qtd sugerida', 'align' => 'right', 'render' => static fn ($i) => '' . (int) $i['sugerida']],
    ['label' => 'Custo estimado', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($i) => 'R$ ' . $n($i['custo'], 2)],
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Compra sugerida</h1>
            <p class="text-caption text-muted">Produtos que devem ser repostos, com base no consumo recente e no estoque mínimo.</p>
        </div>
        <?php if ($disponivel) { ?>
            <?= component('button', ['label' => 'Baixar CSV', 'icon' => 'download', 'variant' => 'outline', 'href' => site_url('comprasugerida/csv?' . $qs)]) ?>
        <?php } ?>
    </header>

    <?php if (! $disponivel) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => 'A tabela de movimentação de estoque ainda não existe. Execute as migrações do sistema.']) ?>
    <?php } else { ?>
        <form action="<?= e(site_url('comprasugerida')) ?>" method="get" aria-label="Parâmetros do cálculo" class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-2 lg:grid-cols-[repeat(3,minmax(0,1fr))_auto_auto]">
            <?= component('input', ['name' => 'janela', 'label' => 'Janela de consumo (dias)', 'type' => 'number', 'value' => (string) (int) $filtro['janela'], 'attrs' => ['min' => 1, 'max' => 730]]) ?>
            <?= component('input', ['name' => 'prazo', 'label' => 'Prazo de reposição (dias)', 'type' => 'number', 'value' => (string) (int) $filtro['prazo'], 'attrs' => ['min' => 1, 'max' => 365]]) ?>
            <?= component('input', ['name' => 'cobertura', 'label' => 'Cobertura desejada (dias)', 'type' => 'number', 'value' => (string) (int) $filtro['cobertura'], 'attrs' => ['min' => 1, 'max' => 365]]) ?>
            <?= component('checkbox', ['name' => 'somente', 'label' => 'Só o que precisa comprar', 'checked' => (bool) $filtro['somente']]) ?>
            <?= component('button', ['label' => 'Calcular', 'icon' => 'search', 'variant' => 'outline', 'type' => 'submit']) ?>
        </form>

        <div class="grid gap-4 sm:grid-cols-2">
            <?= component('kpi-card', ['label' => 'Produtos listados', 'value' => (string) count($itens), 'icon' => 'package', 'accent' => 'info']) ?>
            <?= component('kpi-card', ['label' => 'Total estimado', 'value' => 'R$ ' . $n($total, 2), 'icon' => 'shopping-basket', 'accent' => 'warning']) ?>
        </div>

        <?= component('alert', ['variant' => 'info', 'message' => 'Ponto de pedido = consumo diário × prazo + estoque mínimo. Quantidade sugerida = consumo diário × (prazo + cobertura) + mínimo − estoque. Ajustes e inventários não contam como consumo. Produtos abaixo do mínimo trazem o aviso na linha.']) ?>

        <?= component('data-table', [
            'columns' => $colunas,
            'rows' => $itens,
            'caption' => 'Compra sugerida',
            'empty' => component('empty-state', ['title' => 'Nenhum produto a comprar', 'message' => 'Não há reposição necessária com estes parâmetros.', 'icon' => 'package', 'class' => 'border-0']),
        ]) ?>
        <p class="text-right text-body-md text-text">Total estimado: <strong class="font-medium">R$ <?= e($n($total, 2)) ?></strong></p>
    <?php } ?>
</div>
