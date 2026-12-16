<?php
/**
 * Quadro de assinatura (v5). O módulo checkin/assinatura liga os botões e a
 * tela cheia; o canvas é desenhado por assets/js/assinatura-canvas.js
 * (AssinaturaManager), criado quando o quadro fica visível (checkin/atendimento).
 *
 * Uso: $this->load->view('checkin/assinatura_canvas', [
 *     'id' => 'assinatura-tecnico',
 *     'titulo' => 'Assinatura do Técnico',
 *     'mostrar_campos' => false,
 *     'campos' => ['nome' => true, 'documento' => false],
 * ]);
 *
 * @var string $id
 * @var string $titulo
 * @var bool   $mostrar_campos
 * @var array  $campos
 */
$id = isset($id) ? (string) $id : 'assinatura-canvas';
$titulo = isset($titulo) ? (string) $titulo : 'Assinatura Digital';
$mostrar_campos = isset($mostrar_campos) ? (bool) $mostrar_campos : true;
$campos = isset($campos) ? (array) $campos : ['nome' => true, 'documento' => true];
$canvasId = $id . '-canvas';
$previewId = $id . '-preview';
?>
<div class="assinatura-container group flex flex-col gap-3" id="<?= e($id) ?>" <?= js_module('checkin/assinatura') ?>>
    <h3 class="text-label-md text-text"><?= e($titulo) ?></h3>

    <div class="relative overflow-hidden rounded-md border-2 border-input bg-white touch-none">
        <canvas id="<?= e($canvasId) ?>" width="400" height="150" class="block h-auto w-full cursor-crosshair touch-none select-none" aria-label="<?= e($titulo) ?>"></canvas>
        <button type="button" data-assinatura-acao="ampliar" data-titulo="<?= e($titulo) ?>" class="assinatura-tap-hint absolute inset-0 hidden items-center justify-center gap-2 bg-white/80 p-2 text-center text-label-md text-info-ink max-lg:flex group-data-[assinado]:bg-white/30">
            <?= icon('pencil', ['class' => 'size-5']) ?><span data-assinatura-dica>Toque para assinar em tela cheia</span>
        </button>
    </div>

    <div class="flex flex-wrap gap-2">
        <?= component('button', ['label' => 'Assinar em tela cheia', 'icon' => 'pencil', 'variant' => 'outline', 'attrs' => ['data-assinatura-acao' => 'ampliar', 'data-titulo' => $titulo]]) ?>
        <?= component('button', ['label' => 'Desfazer', 'icon' => 'chevron-left', 'variant' => 'ghost', 'attrs' => ['data-assinatura-acao' => 'desfazer']]) ?>
        <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'attrs' => ['data-assinatura-acao' => 'limpar']]) ?>
        <?= component('button', ['label' => 'Pré-visualizar', 'icon' => 'eye', 'variant' => 'ghost', 'attrs' => ['data-assinatura-acao' => 'preview']]) ?>
    </div>

    <div id="<?= e($previewId) ?>" hidden data-assinatura-preview>
        <p class="text-caption text-muted">Pré-visualização</p>
        <img src="" alt="Assinatura" class="max-w-full rounded-md border border-input bg-white">
    </div>

    <?php if ($mostrar_campos) { ?>
        <div class="grid gap-3 sm:grid-cols-2">
            <?php if (! empty($campos['nome'])) { ?>
                <?= component('input', ['name' => $id . '-nome', 'id' => $id . '-nome', 'label' => 'Nome', 'placeholder' => 'Digite o nome', 'class' => 'assinatura-nome']) ?>
            <?php } ?>
            <?php if (! empty($campos['documento'])) { ?>
                <?= component('input', ['name' => $id . '-documento', 'id' => $id . '-documento', 'label' => 'Documento', 'placeholder' => 'CPF/RG', 'class' => 'assinatura-documento']) ?>
            <?php } ?>
        </div>
    <?php } ?>
</div>
