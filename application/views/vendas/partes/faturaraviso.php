<?php
/**
 * Aviso do modal "Faturar venda". É um trecho (data-os-parte="faturaraviso")
 * porque o total muda sem recarregar a página.
 *
 * @var object $venda
 * @var array  $totais
 */
?>
<?= component('alert', [
    'variant' => $totais['total'] > 0 ? 'info' : 'warning',
    'message' => $totais['total'] > 0
        ? 'Será lançada uma receita de ' . dinheiro($totais['total']) . ($totais['desconto'] > 0 ? ' (' . dinheiro($totais['bruto']) . ' menos ' . dinheiro($totais['desconto']) . ' de desconto)' : '') . ' para ' . $venda->nomeCliente . '. A venda passa a Faturado e não pode mais ser alterada.'
        : 'Adicione produtos antes de faturar.',
]) ?>
