<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Gestão do técnico no mapa: aba Tempo real (posições ao vivo) e aba Percurso
 * (histórico por técnico e período, com OS do dia). O módulo localizacao/gestao
 * liga o mapa (Leaflet, carregado como script clássico logo abaixo).
 *
 * @var list<object> $tecnicos
 */
$opcoesTecnicos = [];
foreach ($tecnicos as $t) {
    $opcoesTecnicos[(string) (int) $t->usuarios_id] = $t->nome;
}
$abaClasse = 'inline-flex min-h-10 items-center gap-2 rounded-full border-2 px-4 text-label-md focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring';
$mapa = 'relative z-0 h-[66vh] min-h-96 w-full rounded-lg border border-border';
$kpis = [['kpi-osdia', 'OS do dia'], ['kpi-visitadas', 'Visitadas'], ['kpi-semvisita', 'Sem visita'], ['kpi-posicoes', 'Posições'], ['kpi-distancia', 'Distância'], ['kpi-tempo', 'Tempo em campo']];
$ponto = static fn (string $cor, string $rotulo) => new HtmlSeguro('<span class="inline-flex items-center gap-1.5"><span class="inline-block size-3 rounded-full border border-border" style="background:' . e($cor) . '"></span>' . e($rotulo) . '</span>');
?>
<link rel="stylesheet" href="<?= e(base_url('assets/plugins/leaflet/leaflet.css')) ?>">

<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('localizacao/gestao') ?> data-base="<?= e(base_url()) ?>">
    <?= component('page-header', [
        'title' => 'Gestão do Técnico no Mapa',
        'icon' => 'map-pin',
        'subtitle' => 'Acompanhe a localização dos técnicos em tempo real e o histórico de deslocamento.',
    ]) ?>

    <div class="flex flex-wrap gap-2" role="tablist" aria-label="Visões do mapa">
        <button type="button" role="tab" aria-selected="true" data-tab="tempo-real" class="<?= e($abaClasse) ?> border-azulescuro bg-azulescuro font-semibold text-on-dark"><?= icon('map-pin', ['class' => 'size-4']) ?>Tempo real</button>
        <button type="button" role="tab" aria-selected="false" data-tab="percurso" class="<?= e($abaClasse) ?> border-border bg-surface text-text"><?= icon('history', ['class' => 'size-4']) ?>Percurso (histórico)</button>
    </div>

    <section id="pane-tempo-real" role="tabpanel" class="flex flex-col gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <p class="inline-flex items-center rounded-full bg-azulescuro px-3 py-1 text-caption font-semibold text-on-dark"><span id="loc-total">0</span>&nbsp;técnico(s) em campo</p>
            <div class="min-w-52"><?= component('select', ['name' => 'loc-tecnico', 'id' => 'loc-tecnico', 'label' => 'Técnico', 'hide_label' => true, 'placeholder' => 'Todos os técnicos', 'options' => $opcoesTecnicos]) ?></div>
            <span class="text-caption text-muted">Atualizado: <span id="loc-atualizado">—</span></span>
            <?= component('checkbox', ['name' => 'loc-auto', 'id' => 'loc-auto', 'label' => 'Atualização automática', 'value' => '1', 'checked' => true, 'class' => 'min-h-11']) ?>
            <?= component('button', ['label' => 'Atualizar agora', 'icon' => 'rotate-ccw', 'variant' => 'outline', 'size' => 'sm', 'type' => 'button', 'attrs' => ['id' => 'loc-refresh']]) ?>
            <?= component('button', ['label' => 'Enquadrar', 'icon' => 'map-pin', 'variant' => 'outline', 'size' => 'sm', 'type' => 'button', 'attrs' => ['id' => 'loc-fit']]) ?>
        </div>

        <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-caption text-muted">
            <?= componenteConteudo($ponto('#27ae60', 'Em atendimento')) ?>
            <?= componenteConteudo($ponto('#2980b9', 'Em deslocamento')) ?>
            <?= componenteConteudo($ponto('#e67e22', 'Sinal antigo (5–15 min)')) ?>
            <?= componenteConteudo($ponto('#c0392b', 'Sem sinal (>15 min)')) ?>
            <span id="loc-inativos" class="font-semibold text-danger-ink"></span>
        </p>

        <div id="mapa-tecnicos" class="<?= e($mapa) ?>"></div>
        <p id="loc-vazio" class="hidden py-6 text-center text-body-md text-muted">Nenhum técnico com atendimento ativo no momento.</p>
    </section>

    <section id="pane-percurso" role="tabpanel" hidden class="flex flex-col gap-3">
        <div class="flex flex-wrap items-end gap-3">
            <div class="min-w-52"><?= component('select', ['name' => 'traj-tecnico', 'id' => 'traj-tecnico', 'label' => 'Técnico', 'placeholder' => '— selecione —', 'options' => $opcoesTecnicos]) ?></div>
            <?= component('input', ['name' => 'traj-data', 'id' => 'traj-data', 'label' => 'Data inicial', 'type' => 'date', 'value' => date('Y-m-d')]) ?>
            <?= component('input', ['name' => 'traj-data-fim', 'id' => 'traj-data-fim', 'label' => 'Data final', 'type' => 'date', 'value' => date('Y-m-d')]) ?>
            <div class="w-32"><?= component('input', ['name' => 'traj-os', 'id' => 'traj-os', 'label' => 'OS (opcional)', 'type' => 'number', 'placeholder' => 'nº da OS', 'attrs' => ['min' => 1]]) ?></div>
            <?= component('button', ['label' => 'Ver percurso', 'icon' => 'search', 'type' => 'button', 'class' => 'min-h-11', 'attrs' => ['id' => 'traj-buscar']]) ?>
            <?= component('button', ['label' => 'GPX', 'icon' => 'download', 'variant' => 'outline', 'size' => 'sm', 'type' => 'button', 'class' => 'min-h-11', 'attrs' => ['id' => 'traj-gpx', 'disabled' => true]]) ?>
            <?= component('button', ['label' => 'KML', 'icon' => 'download', 'variant' => 'outline', 'size' => 'sm', 'type' => 'button', 'class' => 'min-h-11', 'attrs' => ['id' => 'traj-kml', 'disabled' => true]]) ?>
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <?= component('checkbox', ['name' => 'traj-rota-plan', 'id' => 'traj-rota-plan', 'label' => 'Rota planejada', 'value' => '1', 'class' => 'min-h-11']) ?>
            <?= component('checkbox', ['name' => 'traj-vias', 'id' => 'traj-vias', 'label' => 'Seguir vias (OSRM)', 'value' => '1', 'class' => 'min-h-11']) ?>
            <?= component('checkbox', ['name' => 'traj-heat', 'id' => 'traj-heat', 'label' => 'Heatmap', 'value' => '1', 'class' => 'min-h-11']) ?>
            <?= component('button', ['label' => 'Sugerir roteiro', 'icon' => 'list', 'variant' => 'outline', 'size' => 'sm', 'type' => 'button', 'class' => 'min-h-11', 'attrs' => ['id' => 'traj-otimizar', 'disabled' => true]]) ?>
            <?= component('button', ['label' => 'Replay', 'icon' => 'play', 'variant' => 'outline', 'size' => 'sm', 'type' => 'button', 'class' => 'min-h-11', 'attrs' => ['id' => 'traj-replay-btn', 'disabled' => true]]) ?>
        </div>

        <dl id="traj-kpis" class="hidden flex-wrap gap-2">
            <?php foreach ($kpis as [$id, $rotulo]) { ?>
                <div class="flex min-w-28 flex-1 flex-col-reverse rounded-lg border border-border bg-surface-subtle px-3 py-2"><dt class="text-micro-cap text-muted uppercase"><?= e($rotulo) ?></dt><dd id="<?= e($id) ?>" class="font-display text-heading-sm <?= $id === 'kpi-semvisita' ? 'text-danger-ink' : 'text-text' ?>">0</dd></div>
            <?php } ?>
        </dl>

        <p id="traj-resumo" class="hidden text-body-md text-text"></p>

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[minmax(0,1fr)_19rem]">
            <div class="flex flex-col gap-2">
                <div id="mapa-trajeto" class="<?= e($mapa) ?>"></div>
                <div id="traj-replay" class="hidden items-center gap-2 text-caption text-muted">
                    <?= component('button', ['label' => 'Reproduzir', 'icon' => 'play', 'icon_only' => true, 'variant' => 'outline', 'size' => 'sm', 'type' => 'button', 'attrs' => ['id' => 'rp-play']]) ?>
                    <input type="range" id="rp-range" min="0" max="0" value="0" aria-label="Posição do replay" class="flex-1">
                    <span id="rp-hora" class="min-w-12 font-semibold text-text">—</span>
                </div>
                <div id="traj-legenda" class="text-caption text-muted"></div>
                <p id="traj-vazio" class="hidden py-6 text-center text-body-md text-muted">Nenhum registro de localização para este técnico no período.</p>
            </div>
            <aside class="flex flex-col gap-2" aria-label="OS do dia">
                <h2 class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('file-text', ['class' => 'size-4']) ?>OS do dia <span id="os-dia-contador"></span></h2>
                <div id="os-dia-lista" class="flex max-h-[66vh] flex-col gap-2 overflow-y-auto"></div>
                <p id="os-dia-vazio" class="py-3 text-caption text-muted">Selecione um técnico e clique em “Ver percurso”.</p>
            </aside>
        </div>
    </section>
</div>

<script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/plugins/leaflet/leaflet.js')) ?>"></script>
