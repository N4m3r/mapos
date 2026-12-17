<?php
/** Fragmento (sem layout) com os detalhes de um ponto. Variáveis: ver Obras::pontoDetalhes(). */
$this->load->helper('tecnico_ui');
$vazio = '—';
$val = static fn ($v) => trim((string) $v) === '' ? $vazio : trim((string) $v);
$dt = static function ($d) use ($vazio) {
    $ts = (! empty($d) && strpos((string) $d, '0000-00-00') !== 0) ? strtotime((string) $d) : false;

    return $ts ? date('d/m/Y H:i', $ts) : $vazio;
};
$tipo = $tipos[$ponto->tipo] ?? ['rotulo' => $ponto->tipo];
$st = $status_lista[$ponto->status] ?? ['rotulo' => $ponto->status];
$rotAg = Obra_pontos_model::rotuloAguardando($ponto->aguardando ?? null);
$comNome = trim((string) ($ponto->responsavel_nome ?? ''));
$com = $comNome !== '' ? $comNome : (! empty($ponto->aguardando) ? 'Equipe' : '');
$dt_dd = 'text-text';
$secao = 'mt-4 mb-1 text-label-md text-text';
$linhas = [
    ['IP', $val($ponto->ip)],
    ['Canal', $val($ponto->canal)],
    ['Porta', $val($ponto->porta)],
    ['Modelo', $val($ponto->modelo ?? '')],
    ['Série / MAC', $val($ponto->serie ?? '')],
    ['Cabo', (float) $ponto->metragem_cabo > 0 ? number_format((float) $ponto->metragem_cabo, 2, ',', '.') . ' m' : $vazio],
    ['Com quem', $val($com) . ($rotAg !== '' ? ' (' . $rotAg . ')' : '')],
];
if (trim((string) ($ponto->instrucao ?? '')) !== '') {
    $linhas[] = ['Instrução', (string) $ponto->instrucao];
}
if (trim((string) ($ponto->observacao ?? '')) !== '') {
    $linhas[] = ['Observação', (string) $ponto->observacao];
}
$linhas[] = ['Cadastrado em', $dt($ponto->data_cadastro ?? null)];
$linhas[] = ['Última atualização', $dt($ponto->atualizado_em ?? null) . ($atualizado_por_nome !== '' ? ' por ' . $atualizado_por_nome : '')];
?>
<div class="flex flex-col text-body-md">
    <div class="flex flex-wrap items-center gap-2">
        <h4 class="inline-flex items-center gap-2 text-heading-sm text-text"><?= icon(tecnicoIconeTipo((string) $ponto->tipo), ['class' => 'size-5']) ?><?= e($ponto->identificacao) ?></h4>
        <span class="text-caption text-muted"><?= e($tipo['rotulo']) ?></span>
        <?= component('pill-status', ['label' => (string) $st['rotulo'], 'variant' => 'info']) ?>
        <?php if (trim((string) $ponto->local) !== '') { ?><span class="inline-flex items-center gap-1 text-caption text-muted"><?= icon('map-pin', ['class' => 'size-4']) ?><?= e($ponto->local) ?></span><?php } ?>
    </div>

    <h5 class="<?= e($secao) ?>">Dados da instalação</h5>
    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1">
        <?php foreach ($linhas as [$rotulo, $valor]) { ?>
            <dt class="text-muted"><?= e($rotulo) ?></dt><dd class="<?= e($dt_dd) ?>"><?= e($valor) ?></dd>
        <?php } ?>
    </dl>

    <h5 class="<?= e($secao) ?>">Fotos</h5>
    <?php if (! $fotos_por_etapa) { ?>
        <p class="text-muted">Nenhuma foto ainda.</p>
    <?php } else {
        foreach ($fotos_por_etapa as $etapa => $fotos) { ?>
        <p class="mt-2 font-medium text-text"><?= e($status_lista[$etapa]['rotulo'] ?? ($etapa !== '' ? $etapa : 'Sem etapa')) ?></p>
        <ul class="flex flex-wrap gap-3">
            <?php foreach ($fotos as $f) {
                $etq = $f->legenda === Obra_pontos_model::LEGENDA_ETIQUETA;
                $quem = trim((string) $f->usuario);
                $url = site_url('obras/fotoPonto/' . (int) $f->idFoto); ?>
                <li class="flex w-24 flex-col gap-1">
                    <a href="<?= e($url) ?>" target="_blank" rel="noopener" title="Abrir foto inteira em nova aba" class="focus-visible:outline-3 focus-visible:outline-ring">
                        <img src="<?= e($url) ?>" alt="Foto de <?= e($ponto->identificacao . ($etq ? ' (etiqueta)' : '')) ?>" width="96" height="96" loading="lazy" class="size-24 rounded-lg border border-border object-cover">
                    </a>
                    <?php if ($etq) { ?><?= component('pill-status', ['label' => 'Etiqueta', 'variant' => 'info', 'dot' => false]) ?><?php } ?>
                    <small class="text-caption text-muted"><?= e(($quem !== '' ? $quem . ' · ' : '') . $dt($f->data)) ?></small>
                </li>
            <?php } ?>
        </ul>
    <?php }
        } ?>

    <?php if ($ponto->tipo === 'camera') { ?>
        <h5 class="<?= e($secao) ?>">Teste de imagem</h5>
        <?php if (! $teste) { ?>
            <p class="text-muted">Ainda não testada.</p>
        <?php } else { ?>
            <ul class="flex flex-col gap-0.5">
                <?php foreach (Obra_pontos_model::TESTE_ITENS as $k => $rot) {
                    $ok = ! empty($teste->itens[$k]); ?>
                    <li class="inline-flex items-center gap-2 <?= $ok ? 'text-success-ink' : 'text-danger-ink' ?>"><?= icon($ok ? 'circle-check' : 'circle-alert', ['class' => 'size-4']) ?><?= e($rot) ?><span class="sr-only"><?= $ok ? ' (ok)' : ' (não)' ?></span></li>
                <?php } ?>
            </ul>
            <p class="mt-1 text-caption text-muted">Retenção: <?= e($teste->retencao_dias ? (int) $teste->retencao_dias . ' dias' : $vazio) ?> · Testado por <?= e($val($teste->usuario ?? '')) ?> em <?= e($dt($teste->data)) ?></p>
        <?php } ?>
    <?php } ?>

    <h5 class="<?= e($secao) ?>">Histórico</h5>
    <?php if (! $historico) { ?>
        <p class="text-muted">Sem registros.</p>
    <?php } else { ?>
        <ul class="flex flex-col gap-2">
            <?php foreach ($historico as $h) { ?>
                <li>
                    <span class="text-caption text-muted"><?= e($h['quando']) ?></span>
                    <strong class="font-medium text-text"><?= e($h['titulo']) ?></strong><?= e($h['usuario'] !== '' ? ' · ' . $h['usuario'] : '') ?>
                    <?php if ($h['texto'] !== '') { ?><div class="text-caption text-muted"><?= e($h['texto']) ?></div><?php } ?>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>

    <h5 class="<?= e($secao) ?>">OS vinculadas</h5>
    <?php if (! $oss) { ?>
        <p class="text-muted">Nenhuma OS vinculada.</p>
    <?php } else { ?>
        <ul class="flex flex-col gap-1">
            <?php foreach ($oss as $o) { ?>
                <li class="flex items-center gap-2"><?= component('link', ['label' => 'OS #' . (int) $o->idOs, 'href' => site_url('os/visualizar/' . (int) $o->idOs), 'external' => true]) ?><?= component('pill-status', osStatusPillOs((string) $o->status)) ?></li>
            <?php } ?>
        </ul>
    <?php } ?>
</div>
