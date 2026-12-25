<?php
/**
 * Totais da OS no rodapé do documento (padrão da versão anterior): produtos,
 * serviços, desconto e o TOTAL em destaque, calculados por os_model->totais().
 * Renderizado de novo pelos endpoints da tela (data-os-parte="totais").
 *
 * @var array{produtos: float, servicos: float, bruto: float, desconto: float, total: float, tipo: string|null, informado: float, descontoItens: float} $totais
 * @var list<object> $produtos
 * @var list<object> $servicos
 */
if (! ($pode['valores'] ?? true)) {
    return;
}

$linhas = [
    'Produtos' => dinheiro($totais['produtos']),
    'Serviços' => dinheiro($totais['servicos']),
];
if ($totais['desconto'] > 0) {
    $linhas['Desconto'] = '- ' . dinheiro($totais['desconto']);
}
?>
<div class="flex flex-col items-end gap-1 border-t border-border pt-3">
    <dl class="flex flex-col gap-1 text-body-md text-text">
        <?php foreach ($linhas as $rotulo => $valor) { ?>
            <div class="flex justify-between gap-8"><dt class="text-muted"><?= e($rotulo) ?>:</dt><dd class="font-medium tabular-nums"><?= e($valor) ?></dd></div>
        <?php } ?>
    </dl>
    <?php if ($totais['descontoItens'] > 0) { ?>
        <p class="text-caption text-muted">Nos itens: <?= e(dinheiro($totais['descontoItens'])) ?> (já abatido nos valores)</p>
    <?php } ?>
    <p class="font-display text-heading-lg text-text">TOTAL: <span class="tabular-nums"><?= e(dinheiro($totais['total'])) ?></span></p>
</div>
