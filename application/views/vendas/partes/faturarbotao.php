<?php
/**
 * Botão de envio do modal "Faturar venda" (data-os-parte="faturarbotao"):
 * habilita assim que a venda passa a ter total, sem recarregar a página.
 *
 * @var array $totais
 */
?>
<?= component('button', ['label' => 'Faturar', 'icon' => 'circle-dollar-sign', 'type' => 'submit', 'disabled' => $totais['total'] <= 0, 'attrs' => ['form' => 'form-faturar', 'data-rotulo-carregando' => 'Faturando…']]) ?>
