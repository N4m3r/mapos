<?php
/**
 * Corpo comum de entregar/receber material da obra: leitor de código de
 * barras, tabela de itens, fotos, assinatura e observação. O módulo
 * obramaterial/material liga tudo (ids abaixo).
 *
 * @var string $modo            'entregar' | 'receber'
 * @var string $rotulo_qtd      Cabeçalho da coluna de quantidade
 * @var string $rotulo_assinatura
 * @var string $rotulo_fotos
 */
$receber = $modo === 'receber';
?>
<div class="flex flex-col gap-3 rounded-xl border border-border bg-surface-subtle p-4">
    <div class="flex flex-wrap items-end gap-2">
        <div class="min-w-56 flex-1">
            <?= component('input', ['name' => 'cod-barras', 'id' => 'cod-barras', 'label' => 'Código de barras', 'placeholder' => 'Leia ou digite o código de barras', 'attrs' => ['autocomplete' => 'off']]) ?>
        </div>
        <?= component('button', ['label' => 'Adicionar', 'icon' => 'plus', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-11', 'attrs' => ['id' => 'btn-add-cod']]) ?>
        <?= component('button', ['label' => 'Ler código', 'icon' => 'camera', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-11', 'attrs' => ['id' => 'btn-scan']]) ?>
        <?= component('button', ['label' => 'Item manual', 'icon' => 'package-plus', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-11', 'attrs' => ['id' => 'btn-add-manual']]) ?>
    </div>
    <p id="scanner-status" role="status" aria-live="polite" class="text-caption text-muted"></p>
    <video id="scanner-video" hidden playsinline class="max-h-64 w-full rounded-lg bg-ink object-cover"></video>
</div>

<div class="overflow-x-auto rounded-xl border border-border bg-surface">
    <table class="w-full text-left text-body-md">
        <caption class="sr-only">Itens do <?= $receber ? 'recebimento' : 'envio' ?></caption>
        <thead class="bg-surface-subtle text-caption text-muted">
            <tr>
                <th scope="col" class="px-2 py-2">Descrição</th>
                <th scope="col" class="px-2 py-2">Cód. barras</th>
                <th scope="col" class="px-2 py-2">Un.</th>
                <th scope="col" class="px-2 py-2"><?= e($rotulo_qtd) ?></th>
                <?php if ($receber) { ?><th scope="col" class="px-2 py-2">Valor unit. (R$)</th><?php } ?>
                <th scope="col" class="px-2 py-2"><span class="sr-only">Remover</span></th>
            </tr>
        </thead>
        <tbody id="itens-tbody"></tbody>
    </table>
</div>

<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div class="flex flex-col gap-2">
        <label for="fotos-input" class="text-label-md text-text"><?= e($rotulo_fotos) ?></label>
        <input id="fotos-input" type="file" accept="image/*" capture="environment" multiple class="block w-full rounded-md border border-input bg-field p-2 text-body-md text-text">
        <div id="fotos-hidden"></div>
        <div id="fotos-prev" class="flex flex-wrap gap-2"></div>
    </div>
    <div class="flex flex-col gap-2">
        <span class="text-label-md text-text"><?= e($rotulo_assinatura) ?></span>
        <canvas id="assinatura" width="420" height="150" class="w-full touch-none rounded-lg border-2 border-dashed border-input bg-field text-text" aria-label="Quadro de assinatura"></canvas>
        <input type="hidden" name="assinatura" id="assinatura_hidden">
        <?= component('button', ['label' => 'Limpar assinatura', 'icon' => 'x', 'variant' => 'outline', 'size' => 'sm', 'type' => 'button', 'class' => 'self-start', 'attrs' => ['id' => 'assinatura_limpar']]) ?>
    </div>
</div>

<?= component('textarea', ['name' => 'observacao', 'label' => 'Observação', 'rows' => 2]) ?>
