<?php
/**
 * Cadastro da biometria facial de referência (câmera do aparelho + face-api no
 * navegador). O módulo rh/biometria faz a captura e envia o código facial e a
 * selfie para Rh::salvarBiometria.
 *
 * @var object $colaborador
 * @var bool   $tem_biometria
 */
?>
<div class="max-w-xl mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none"
     <?= js_module('rh/biometria') ?>
     data-colaborador="<?= (int) $colaborador->id ?>"
     data-salvar-url="<?= e(site_url('rh/salvarBiometria')) ?>"
     data-voltar-url="<?= e(site_url('rh/colaboradores')) ?>"
     data-modelos-url="<?= e(base_url('assets/models/face')) ?>"
     data-site-base="<?= e(base_url()) ?>">
    <?= component('page-header', ['title' => 'Biometria facial', 'subtitle' => 'Colaborador: ' . ($colaborador->nome) . '.', 'icon' => 'fingerprint']) ?>

    <section class="flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 sm:p-6">
        <p class="text-body-md text-text">
            Posicione o rosto do colaborador na câmera, com boa iluminação, e toque em <strong class="font-semibold">Capturar rosto</strong>.
            O sistema gera um código facial (não guarda a imagem como "senha"); a selfie fica só como referência.
        </p>

        <?php if (! empty($tem_biometria)) { ?>
            <?= component('alert', ['variant' => 'info', 'message' => 'Este colaborador já possui biometria cadastrada. Capturar novamente substitui a anterior.']) ?>
        <?php } ?>

        <div class="relative mx-auto aspect-[3/4] w-full max-w-sm overflow-hidden rounded-xl bg-canvas-dark">
            <video autoplay playsinline muted class="size-full object-cover" data-bio-video></video>
            <canvas hidden data-bio-canvas></canvas>
            <span class="absolute top-3 left-3 max-w-[calc(100%-1.5rem)] rounded-full bg-canvas-dark/80 px-3 py-1 text-caption text-on-dark" role="status" aria-live="polite" data-bio-status>Carregando modelos…</span>
        </div>

        <div class="flex flex-wrap gap-2">
            <?= component('button', ['label' => 'Capturar rosto', 'icon' => 'camera', 'variant' => 'outline', 'class' => 'flex-1', 'disabled' => true, 'attrs' => ['data-bio-capturar' => true]]) ?>
            <?= component('button', ['label' => 'Salvar', 'icon' => 'save', 'class' => 'flex-1', 'disabled' => true, 'attrs' => ['data-bio-salvar' => true]]) ?>
        </div>
        <div>
            <?= component('button', ['label' => 'Voltar', 'icon' => 'chevron-left', 'variant' => 'ghost', 'href' => site_url('rh/editarColaborador/' . $colaborador->id)]) ?>
        </div>
    </section>
</div>
