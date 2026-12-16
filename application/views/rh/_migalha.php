<?php
/**
 * Trilha "RH › Seção › Nome" das telas de detalhe (component breadcrumb).
 * Variável: $atual (texto da página atual). Seção vem do controller ($rh_secao_*).
 */
?>
<div class="mb-3">
    <?= component('breadcrumb', ['label' => 'Você está em', 'items' => [
        ['label' => 'RH', 'url' => site_url('rh')],
        ['label' => (string) ($rh_secao_rotulo ?? 'Colaboradores'), 'url' => (string) ($rh_secao_url ?? site_url('rh/colaboradores'))],
        ['label' => (string) ($atual ?? '')],
    ]]) ?>
</div>
