<?php
/**
 * Valor no modal "Gerar cobrança" da venda (data-os-parte="cobraraviso"):
 * acompanha o total enquanto os produtos mudam.
 *
 * @var array $totais
 */
?>
<p class="mt-2 text-caption text-muted">A cobrança de <?= e(dinheiro($totais['total'])) ?> é criada no gateway escolhido.</p>
