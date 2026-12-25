<?php
/**
 * Aviso do modal "Faturar OS". É um trecho (data-os-parte="faturaraviso")
 * porque o total muda sem recarregar a página.
 *
 * @var object              $os
 * @var array               $totais
 * @var array<string, bool> $pode
 */
$mensagem = 'Adicione produtos ou serviços antes de faturar.';
if ($totais['total'] > 0) {
    $mensagem = ($pode['valores'] ?? true)
        ? 'Será lançada uma receita de ' . dinheiro($totais['total']) . ($totais['desconto'] > 0 ? ' (' . dinheiro($totais['bruto']) . ' menos ' . dinheiro($totais['desconto']) . ' de desconto)' : '') . ' para ' . $os->nomeCliente . '. A OS passa a Faturado e não pode mais ser alterada.'
        : 'Será lançada a receita desta OS. A OS passa a Faturado e não pode mais ser alterada.';
}
?>
<?= component('alert', ['variant' => $totais['total'] > 0 ? 'info' : 'warning', 'message' => $mensagem]) ?>
