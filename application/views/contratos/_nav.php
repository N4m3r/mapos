<?php
/**
 * Abas de Contratos (painel e lista). A ação principal (Novo contrato) vai na
 * topbar, pelo controller.
 *
 * @var string $contrato_menu painel | contratos
 */
$aba = $contrato_menu ?? '';
?>
<?= component('tabs', [
    'label' => 'Contratos',
    'class' => 'mb-4',
    'items' => [
        ['label' => 'Painel', 'url' => site_url('contratos/painel'), 'active' => $aba === 'painel'],
        ['label' => 'Contratos', 'url' => site_url('contratos/gerenciar'), 'active' => $aba === 'contratos'],
    ],
]) ?>
