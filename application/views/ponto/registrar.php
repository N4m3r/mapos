<?php
/**
 * Registrar ponto (Área do Colaborador): relógio, câmera, local, vínculo com OS ou
 * projeto, próxima batida e batidas de hoje. O módulo ponto/registrar cuida da
 * câmera, do GPS, do reconhecimento facial e do envio.
 *
 * @var object       $colaborador
 * @var list<object> $unidades
 * @var list<object> $minhas_os
 * @var list<object> $minhas_obras
 * @var list<object> $batidas_hoje
 * @var string       $proximo_tipo
 * @var array        $cfg
 */
$this->load->view('colaborador/_topo', [
    'titulo' => 'Registrar Ponto',
    'header_sub' => $colaborador->nome,
]);

$labelsTipo = [
    'entrada' => 'Entrada', 'saida' => 'Saída',
    'inicio_intervalo' => 'Início do intervalo', 'fim_intervalo' => 'Fim do intervalo',
];
$config = [
    'geofenceObrigatorio' => (int) $cfg['geofence_obrigatorio'],
    'faceObrigatorio' => (int) $cfg['face_obrigatorio'],
    'faceScoreMinimo' => (float) $cfg['face_score_minimo'],
    'modelsUrl' => base_url('assets/models/face'),
    'modelsCdn' => base_url('assets/vendor/face-api/model'),
    'registrarUrl' => site_url('ponto/registrar'),
    'descriptorUrl' => site_url('ponto/descriptor'),
    'baseUrl' => base_url(),
    'rotulos' => $labelsTipo,
];
$opcoesUnidades = [];
foreach ($unidades as $u) {
    $opcoesUnidades[] = '<option value="' . (int) $u->id . '" data-lat="' . e((string) $u->latitude) . '" data-lng="' . e((string) $u->longitude) . '" data-raio="' . e((string) $u->raio_metros) . '"' . ($u->id == $colaborador->unidade_id ? ' selected' : '') . '>' . e($u->nome) . '</option>';
}
$opcoesOs = ['' => '— Não, ponto normal —'];
foreach ($minhas_os ?? [] as $os) {
    $opcoesOs[(string) (int) $os->idOs] = 'OS #' . sprintf('%04d', $os->idOs) . ' — ' . ($os->nomeCliente ?: 'Cliente') . ' (' . $os->status . ')';
}
$opcoesObras = ['' => '— Não, ponto normal —'];
foreach ($minhas_obras ?? [] as $ob) {
    $opcoesObras[(string) (int) $ob->idObra] = $ob->nome . ' (' . str_replace('_', ' ', (string) $ob->status) . ')';
}
$rotuloProximo = $labelsTipo[$proximo_tipo] ?? 'Entrada';
$campoSelect = 'h-11 w-full rounded-md border border-input bg-field px-3 text-body-md text-text';
?>
<div class="mx-auto flex max-w-md flex-col gap-4" <?= js_module('ponto/registrar') ?> data-config="<?= e(json_encode($config, JSON_UNESCAPED_UNICODE)) ?>">
    <div class="rounded-xl border border-border bg-surface p-4 text-center shadow-elev-1">
        <div id="relogio" class="font-display text-heading-xl text-text" aria-live="off">--:--</div>
        <div id="data-hoje" class="text-body-md text-muted"></div>
    </div>

    <div class="relative aspect-3/4 overflow-hidden rounded-xl bg-ink" id="cam-box">
        <video id="cam" autoplay playsinline muted class="size-full -scale-x-100 object-cover"></video>
        <canvas id="canvas" hidden></canvas>
        <div id="cam-off" hidden class="absolute inset-0 flex flex-col items-center justify-center gap-2 p-6 text-center text-body-md text-on-dark"><?= icon('camera', ['class' => 'size-8']) ?><span>Câmera indisponível.<br>A batida seguirá só com GPS.</span></div>
        <span id="face-badge" class="absolute top-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-neutral-soft px-2.5 py-0.5 text-caption font-medium text-neutral-ink"><?= icon('user', ['class' => 'size-4']) ?>Facial: —</span>
        <span id="geo-badge" class="absolute right-3 bottom-3 left-3 inline-flex items-center gap-1.5 rounded-full bg-neutral-soft px-2.5 py-0.5 text-caption font-medium text-neutral-ink"><?= icon('map-pin', ['class' => 'size-4']) ?>Localizando…</span>
    </div>

    <?php if (count($unidades) > 0) { ?>
        <div class="flex flex-col gap-1">
            <label for="unidade" class="text-label-md text-text">Local de trabalho</label>
            <select id="unidade" class="<?= e($campoSelect) ?>"><?= componenteConteudo(new HtmlSeguro(implode("", $opcoesUnidades))) ?></select>
        </div>
    <?php } ?>

    <?php if (! empty($minhas_os)) { ?>
        <?= component('select', ['name' => 'os-vinculo', 'id' => 'os-vinculo', 'label' => 'Vincular a uma OS (atendimento em campo)', 'options' => $opcoesOs, 'help' => 'Ao vincular a uma OS, a localização é registrada como prova do atendimento (sem exigir estar na unidade).']) ?>
    <?php } ?>

    <?php if (! empty($minhas_obras)) { ?>
        <?= component('select', ['name' => 'obra-vinculo', 'id' => 'obra-vinculo', 'label' => 'Vincular a um projeto (canteiro)', 'options' => $opcoesObras, 'help' => 'Registra a presença no canteiro. Alimenta o efetivo/mão de obra do projeto.']) ?>
    <?php } ?>

    <div class="rounded-xl border border-border bg-surface p-4 text-center shadow-elev-1">
        <p class="text-caption text-muted">Próxima batida</p>
        <p id="proximo-tipo-label" class="text-heading-sm text-text"><?= e($rotuloProximo) ?></p>
    </div>

    <?= component('button', ['label' => 'Registrar ' . $rotuloProximo, 'icon' => 'circle-check', 'variant' => 'success', 'size' => 'xl', 'block' => true, 'attrs' => ['id' => 'btn-bater', 'data-tipo' => (string) $proximo_tipo]]) ?>
    <div class="flex flex-col gap-1">
        <?= component('button', ['label' => 'Encerrar turno (Saída)', 'icon' => 'log-out', 'variant' => 'outline', 'size' => 'xl', 'block' => true, 'attrs' => ['id' => 'btn-saida']]) ?>
        <small class="text-center text-caption text-muted">Use ao terminar o dia, na última OS atendida.</small>
    </div>

    <section aria-labelledby="batidas-titulo" class="flex flex-col gap-2">
        <h2 id="batidas-titulo" class="inline-flex items-center gap-2 text-lg font-extrabold text-text"><?= icon('clock', ['class' => 'size-5 text-azulescuro-ink']) ?>Batidas de hoje</h2>
        <div id="lista-batidas" class="flex flex-col gap-2">
            <?php if (empty($batidas_hoje)) { ?>
                <p class="text-body-md text-muted" id="sem-batidas">Nenhuma batida hoje.</p>
            <?php } else {
                foreach ($batidas_hoje as $b) { ?>
                <div class="flex items-center justify-between gap-2 rounded-lg border bg-surface px-3 py-2.5 text-body-md <?= $b->dentro_geofence === '0' ? 'border-warning' : 'border-border' ?>">
                    <span class="text-text"><?= e($labelsTipo[$b->tipo] ?? $b->tipo) ?>
                        <?php if (! empty($b->os_id)) { ?><small class="ml-2 text-caption text-muted">OS #<?= e(sprintf('%04d', $b->os_id)) ?></small>
                        <?php } elseif ($b->dentro_geofence === '0') { ?><small class="ml-2 text-caption text-muted">fora da área (<?= (int) $b->distancia_metros ?>m)</small><?php } ?>
                        <?php if (! empty($b->latitude) && ! empty($b->longitude)) { ?>
                            <a href="<?= e('https://www.google.com/maps?q=' . $b->latitude . ',' . $b->longitude) ?>" target="_blank" rel="noopener" title="Ver no mapa" class="ml-2 inline-flex align-middle text-muted"><?= icon('map-pin', ['class' => 'size-4']) ?><span class="sr-only">Ver no mapa</span></a>
                        <?php } ?>
                    </span>
                    <strong class="text-label-md text-text"><?= e(date('H:i', strtotime($b->data_hora))) ?></strong>
                </div>
            <?php }
                } ?>
        </div>
    </section>
</div>

<?php $this->load->view('colaborador/_nav', ['nav_ativo' => 'ponto', 'pode_bater_ponto' => true]); ?>
