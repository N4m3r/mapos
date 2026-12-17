<?php
// Checklist de teste de imagem da camera (Obra_pontos_model::TESTE_ITENS). Incluir dentro de um <form>.
defined('BASEPATH') or exit('No direct script access allowed');
?>
<fieldset class="mt-3 flex flex-col gap-1 rounded-xl border border-border p-3">
    <legend class="px-1.5 text-label-md text-text">Teste de imagem (obrigatório)</legend>
    <?php foreach (Obra_pontos_model::TESTE_ITENS as $k => $rotuloTeste) { ?>
        <?= component('checkbox', [
            'name' => 'teste_itens[' . $k . ']',
            'label' => $rotuloTeste,
            'value' => '1',
            'required' => in_array($k, Obra_pontos_model::TESTE_OBRIGATORIOS, true),
            'class' => 'min-h-10',
        ]) ?>
    <?php } ?>
    <?= component('input', [
        'name' => 'retencao_dias',
        'label' => 'Retenção da gravação (dias)',
        'type' => 'number',
        'required' => true,
        'attrs' => ['min' => 1, 'max' => (int) Obra_pontos_model::TESTE_RETENCAO_MAX, 'step' => 1, 'inputmode' => 'numeric'],
    ]) ?>
</fieldset>
