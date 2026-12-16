<?php
/**
 * Abertura do caixa do PDV: valor de abertura (fundo de troco) e observação.
 * POST com CSRF; a validação do valor é do controller (Pdv::abrirCaixa).
 */
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('formulario/padrao') ?>>
    <header>
        <h1 class="font-display text-heading-xl text-text">PDV: abrir caixa</h1>
        <p class="text-caption text-muted">Para vender no PDV, abra o seu caixa informando o dinheiro que está na gaveta (fundo de troco).</p>
    </header>

    <form action="<?= e(site_url('pdv/abrirCaixa')) ?>" method="post" novalidate class="flex max-w-md flex-col gap-4 rounded-xl border border-border bg-surface p-4">
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <?= component('input', ['name' => 'valor_abertura', 'label' => 'Valor de abertura (R$)', 'value' => '0,00', 'attrs' => ['inputmode' => 'decimal', 'data-mascara' => 'dinheiro', 'class' => 'text-right text-lg']]) ?>
        <?= component('input', ['name' => 'observacao', 'label' => 'Observação (opcional)', 'attrs' => ['maxlength' => 200]]) ?>
        <div class="flex flex-wrap gap-2">
            <?= component('button', ['label' => 'Abrir caixa', 'icon' => 'check', 'type' => 'submit']) ?>
            <?= component('button', ['label' => 'Histórico de caixas', 'icon' => 'history', 'variant' => 'outline', 'href' => site_url('caixa')]) ?>
        </div>
    </form>
</div>
