<?php
/**
 * Serviços, produtos e total de uma OS nas páginas públicas (aprovação e
 * aceite). Tabelas do componente data-table, que viram cartões no celular.
 *
 * @var list<object> $servicos
 * @var list<object> $produtos
 * @var mixed        $totalProdutos
 * @var mixed        $totalServico
 * @var mixed        $valorDesconto  Total já com desconto (0 = sem desconto)
 * @var bool         $mostrarPreco   Coluna de preço unitário (aprovação do orçamento)
 */
$mostrarPreco = (bool) ($mostrarPreco ?? false);

$colunasServicos = [
    ['label' => 'Serviço', 'class' => 'min-w-32 [overflow-wrap:anywhere]', 'render' => static fn ($s) => (string) $s->nome],
    ['label' => 'Qtd.', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($s) => (string) ((int) ($s->quantidade ?: 1))],
];
$colunasProdutos = [
    ['label' => 'Produto', 'class' => 'min-w-32 [overflow-wrap:anywhere]', 'render' => static fn ($p) => (string) $p->descricao],
    ['label' => 'Qtd.', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($p) => (string) ((int) $p->quantidade)],
];
if ($mostrarPreco) {
    $colunasServicos[] = ['label' => 'Preço', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($s) => dinheiro($s->preco ?: $s->precoVenda)];
    $colunasProdutos[] = ['label' => 'Preço', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($p) => dinheiro($p->preco)];
}
$colunasServicos[] = ['label' => 'Subtotal', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($s) => dinheiro(($s->preco ?: $s->precoVenda) * ($s->quantidade ?: 1))];
$colunasProdutos[] = ['label' => 'Subtotal', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($p) => dinheiro($p->subTotal)];

$subtotalGeral = (float) $totalProdutos + (float) $totalServico;
$temDesconto = isset($valorDesconto) && $valorDesconto > 0;
$totalFinal = $temDesconto ? (float) $valorDesconto : $subtotalGeral;
?>
<?php if (! empty($servicos)) { ?>
    <section class="flex flex-col gap-2" aria-labelledby="publico-servicos">
        <h2 id="publico-servicos" class="text-heading-sm text-text">Serviços</h2>
        <?= component('data-table', ['columns' => $colunasServicos, 'rows' => $servicos, 'caption' => 'Serviços da OS']) ?>
    </section>
<?php } ?>

<?php if (! empty($produtos)) { ?>
    <section class="flex flex-col gap-2" aria-labelledby="publico-produtos">
        <h2 id="publico-produtos" class="text-heading-sm text-text">Produtos e peças</h2>
        <?= component('data-table', ['columns' => $colunasProdutos, 'rows' => $produtos, 'caption' => 'Produtos e peças da OS']) ?>
    </section>
<?php } ?>

<div class="rounded-xl border border-border bg-surface px-5 py-4 text-right">
    <?php if ($temDesconto) { ?>
        <p class="text-caption text-muted">Subtotal: <span class="tabular-nums"><?= e(dinheiro($subtotalGeral)) ?></span></p>
    <?php } ?>
    <p class="text-body-md text-muted">Total <strong class="ml-2 font-display text-heading-lg font-medium text-text tabular-nums"><?= e(dinheiro($totalFinal)) ?></strong></p>
</div>
