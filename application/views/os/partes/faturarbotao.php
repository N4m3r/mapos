<?php
/**
 * Botão de envio do modal "Faturar OS" (data-os-parte="faturarbotao"):
 * habilita assim que a OS passa a ter total, sem recarregar a página.
 *
 * @var array $totais
 */
?>
<?= component('button', ['label' => 'Faturar', 'icon' => 'circle-dollar-sign', 'variant' => 'success', 'type' => 'submit', 'disabled' => $totais['total'] <= 0, 'attrs' => ['form' => 'form-faturar', 'data-rotulo-carregando' => 'Faturando…']]) ?>
