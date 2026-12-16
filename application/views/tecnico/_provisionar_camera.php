<?php
/**
 * Botão + janela "Configurar câmera pelo QR" (ADR-016) na página do projeto do técnico.
 * O módulo tecnico/provisionar-camera liga a leitura do QR e o passo a passo.
 *
 * Variáveis: $obra, $pontos, $cftv_pronto, $cftv_nvrs, $cftv_rede
 */
if (empty($cftv_rede) && empty($cftv_pronto)) {
    return;
}
$cameras = array_values(array_filter($pontos ?? [], fn ($p) => $p->tipo === 'camera' && $p->status !== 'testado'));
usort($cameras, fn ($a, $b) => (empty($a->serie) ? 0 : 1) <=> (empty($b->serie) ? 0 : 1) ?: strnatcasecmp($a->identificacao, $b->identificacao));
$podeLer = $cftv_pronto && $cameras;

$opcoesCameras = [];
foreach ($cameras as $c) {
    $opcoesCameras[(string) (int) $c->idPonto] = $c->identificacao . (! empty($c->local) ? ' — ' . $c->local : '') . (! empty($c->serie) ? ' (já tem série)' : '');
}
$opcoesNvrs = [];
foreach (($cftv_nvrs ?? []) as $n) {
    $opcoesNvrs[(string) (int) $n->idPonto] = $n->identificacao . ' · ' . $n->ip . (! empty($n->local) ? ' — ' . $n->local : '');
}
?>
<section class="flex items-center gap-3 rounded-xl border border-border bg-surface p-4" <?= $podeLer ? js_module('tecnico/provisionar-camera') : '' ?>>
    <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-md bg-surface-subtle text-text"><?= icon('qr-code', ['class' => 'size-6']) ?></span>
    <div class="min-w-0 flex-1">
        <h2 class="text-label-md text-text">Configurar câmera pelo QR</h2>
        <p class="text-caption text-muted">
            <?= $cftv_pronto
                ? 'Ligue UMA câmera nova por vez, leia o QR do serial e o sistema ativa, dá o IP e cadastra no gravador.'
                : 'O escritório ainda precisa cadastrar a rede de CFTV e o acesso ao gravador deste projeto.' ?>
        </p>
    </div>
    <?php if ($podeLer) { ?>
        <?= component('button', ['label' => 'Ler QR', 'icon' => 'qr-code', 'variant' => 'outline', 'class' => 'min-h-12', 'attrs' => ['id' => 'prov-abrir', 'data-modal-abrir' => 'prov-modal']]) ?>

        <?= component('modal', [
            'id' => 'prov-modal',
            'title' => 'Configurar câmera',
            'attrs' => [
                'data-iniciar' => site_url('provisionamento/iniciar'),
                'data-passo' => site_url('provisionamento/passo'),
                'data-repetir' => site_url('provisionamento/repetir'),
                'data-cancelar' => site_url('provisionamento/cancelar'),
                'data-obra' => (string) (int) $obra->idObra,
            ],
            'body' => [
                new HtmlSeguro('<div id="prov-form" class="flex flex-col gap-3">'),
                component('select', ['name' => 'prov-ponto', 'id' => 'prov-ponto', 'label' => 'Câmera (ponto)', 'options' => $opcoesCameras]),
                component('select', ['name' => 'prov-nvr', 'id' => 'prov-nvr', 'label' => 'Gravador', 'options' => $opcoesNvrs]),
                new HtmlSeguro('<div class="relative aspect-4/3 overflow-hidden rounded-xl bg-ink">'
                    . '<video id="prov-video" playsinline muted hidden class="size-full object-cover"></video>'
                    . '<p id="prov-video-dica" class="absolute inset-0 flex items-center justify-center p-5 text-center text-body-md text-on-dark">Toque em “Abrir câmera” e aponte para o QR da etiqueta da câmera.</p>'
                    . '<span class="pointer-events-none absolute inset-[18%] rounded-2xl border-[3px] border-on-dark"></span>'
                    . '</div><canvas id="prov-canvas" hidden></canvas>'),
                component('button', ['label' => 'Abrir câmera', 'icon' => 'camera', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-12 w-full', 'attrs' => ['id' => 'prov-scan']]),
                component('input', ['name' => 'prov-serial', 'id' => 'prov-serial', 'label' => 'Serial (lido do QR ou digitado)', 'placeholder' => 'ex.: K12345678', 'attrs' => ['autocomplete' => 'off', 'class' => 'font-mono uppercase']]),
                new HtmlSeguro('<input type="hidden" id="prov-qr"><p id="prov-erro" role="alert" hidden class="text-caption text-danger-ink"></p>'),
                component('button', ['label' => 'Configurar câmera', 'icon' => 'settings', 'type' => 'button', 'class' => 'min-h-12 w-full', 'attrs' => ['id' => 'prov-ir', 'disabled' => true]]),
                new HtmlSeguro('</div>'),
                new HtmlSeguro('<div id="prov-andamento" hidden class="flex flex-col gap-3">'
                    . '<p id="prov-camera-nome" class="text-label-md text-text"></p>'
                    . '<progress id="prov-barra" class="h-2.5 w-full" max="100" value="0" aria-label="Progresso da configuração"></progress>'
                    . '<ol id="prov-etapas"></ol>'
                    . '<p id="prov-msg" role="status" aria-live="polite" class="rounded-lg bg-surface-subtle p-3 text-body-md text-text"></p>'
                    . '<div class="flex gap-2">'
                    . component('button', ['label' => 'Tentar de novo', 'icon' => 'rotate-ccw', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-12 flex-1', 'attrs' => ['id' => 'prov-repetir', 'hidden' => true]])
                    . component('button', ['label' => 'Próxima câmera', 'icon' => 'plus', 'type' => 'button', 'class' => 'min-h-12 flex-1', 'attrs' => ['id' => 'prov-nova', 'hidden' => true]])
                    . '</div></div>'),
            ],
        ]) ?>
    <?php } ?>
</section>
<?php if ($podeLer) { ?>
    <script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/jsQR.js')) ?>?v=<?= e(asset_versao('assets/js/jsQR.js', '1')) ?>" defer></script>
<?php } ?>
