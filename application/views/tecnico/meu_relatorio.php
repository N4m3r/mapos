<?php
$this->load->view('tecnico/_topo', [
    'titulo' => 'Meu relatório',
    'header_sub' => 'O que você registrou nos projetos',
]);

$projetos = isset($relatorio['projetos']) ? $relatorio['projetos'] : [];
$totais   = isset($relatorio['totais']) ? $relatorio['totais'] : [];
$tot = function ($k) use ($totais) {
    return (int) ($totais[$k] ?? 0);
};
$dd = function ($d) {
    return $d ? date('d/m', strtotime($d)) : '';
};
$qtd = function ($v) {
    return rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
};
$url = function ($tipo, $data) {
    return site_url('tecnico/meu_relatorio?tipo=' . $tipo . '&data=' . $data);
};
$hoje = date('Y-m-d');
$ref = $periodo['inicio'];
// Uma linha por avanço de ponto: "29/10 14:05 · CAM-07 (Corredor B) → Cabo passado · 35 m".
$linhaAvanco = function (array $av) use ($qtd) {
    $hora = !empty($av['data']) ? date('d/m H:i', strtotime($av['data'])) : '';
    $evento = $av['evento'] ?? 'status';
    // Repasse e assumir (ADR-014): "29/10 14:05 · CAM-07 repassado para Maria" / "· assumiu CAM-07"
    if ($evento === 'repasse') {
        return $hora . ' · ' . ($av['identificacao'] ?? '') . ' repassado para ' . (($av['destinatario'] ?? '') ?: 'a equipe');
    }
    if ($evento === 'assumiu') {
        return $hora . ' · assumiu ' . ($av['identificacao'] ?? '');
    }
    $linha = $hora . ' · ' . ($av['identificacao'] ?? '');
    if (!empty($av['local'])) {
        $linha .= ' (' . $av['local'] . ')';
    }
    $linha .= ' → ' . ($av['para_rotulo'] ?? '');
    if ((float) ($av['metragem_cabo'] ?? 0) > 0) {
        $linha .= ' · ' . $qtd($av['metragem_cabo']) . ' m';
    }
    return $linha;
};

// Texto do resumo para compartilhar (montado no servidor).
$txt = "Meu relatório - " . $periodo['rotulo'] . "\n";
$txt .= $tot('registros') . ' registro(s), ' . $tot('projetos') . ' projeto(s), ' . $tot('fotos') . ' foto(s), ' . $tot('ocorrencias') . " ocorrência(s)\n";
$txt .= $tot('avancos') . ' ponto(s) avançado(s), ' . $qtd($totais['cabo_m'] ?? 0) . " m de cabo\n";
foreach ($projetos as $pj) {
    $txt .= "\n" . $pj['obra']['nome'] . "\n";
    foreach ($pj['registros'] as $r) {
        $txt .= '- ' . $dd($r['data']) . ': ' . trim(preg_replace('/\s+/', ' ', (string) $r['atividades'])) . "\n";
        if (trim((string) $r['ocorrencias']) !== '') {
            $txt .= '  Ocorrência: ' . trim(preg_replace('/\s+/', ' ', (string) $r['ocorrencias'])) . "\n";
        }
    }
    if (!empty($pj['avancos'] ?? [])) {
        $txt .= "Pontos avançados:\n";
        foreach ($pj['avancos'] as $av) {
            $txt .= '- ' . $linhaAvanco($av) . "\n";
        }
    }
}
?>

<div class="flex flex-col gap-4" <?= js_module('tecnico/compartilhar') ?>>
    <section class="flex flex-col gap-3 rounded-xl border border-border bg-surface p-4" aria-label="Período do relatório">
        <div class="flex items-center justify-between gap-2">
            <?= component('button', ['label' => 'Período anterior', 'icon' => 'chevron-left', 'icon_only' => true, 'variant' => 'ghost', 'href' => $url($tipo, $periodo['anterior']), 'class' => 'min-h-12 min-w-12']) ?>
            <strong class="flex-1 text-center text-label-md text-text"><?= e($periodo['rotulo']) ?></strong>
            <?= component('button', ['label' => 'Próximo período', 'icon' => 'chevron-right', 'icon_only' => true, 'variant' => 'ghost', 'href' => $url($tipo, $periodo['proximo']), 'class' => 'min-h-12 min-w-12']) ?>
        </div>
        <div class="grid grid-cols-3 gap-2">
            <?php foreach (['diario' => 'Dia', 'semanal' => 'Semana', 'mensal' => 'Mês'] as $k => $nome) { ?>
                <a href="<?= e($url($k, $ref)) ?>" class="inline-flex min-h-12 items-center justify-center rounded-full border text-label-md focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring <?= $tipo === $k ? 'border-primary bg-primary-tint font-semibold text-text' : 'border-border text-muted hover:text-text' ?>"<?= $tipo === $k ? ' aria-current="true"' : '' ?>><?= e($nome) ?></a>
            <?php } ?>
        </div>
    </section>

    <div class="grid grid-cols-2 gap-3">
        <?php foreach ([['registros', 'Registros', 'pencil'], ['projetos', 'Projetos', 'folder-open'], ['fotos', 'Fotos', 'camera'], ['ocorrencias', 'Ocorrências', 'circle-alert'], ['avancos', 'Pontos avançados', 'git-branch'], ['cabo_m', 'Cabo (m)', 'ruler']] as $c) { ?>
            <?= component('kpi-card', ['label' => $c[1], 'value' => $c[0] === 'cabo_m' ? $qtd($totais['cabo_m'] ?? 0) : $tot($c[0]), 'icon' => $c[2], 'accent' => $c[0] === 'ocorrencias' ? 'warning' : 'neutral']) ?>
        <?php } ?>
    </div>

    <?php if (empty($projetos)) { ?>
        <?= component('empty-state', [
            'title' => 'Nenhum registro neste período',
            'icon' => 'folder-open',
            'action' => component('button', ['label' => 'Ir para meus projetos', 'icon' => 'folder-open', 'variant' => 'outline', 'href' => site_url('tecnico/projetos'), 'class' => 'min-h-12']),
        ]) ?>
    <?php } else { ?>
        <?php foreach ($projetos as $pj) {
            $o = $pj['obra'];
            $pct = max(0, min(100, (float) $o['percentual_concluido'])); ?>
            <article class="flex flex-col gap-3 rounded-xl border border-border bg-surface p-4">
                <header class="flex flex-col gap-1">
                    <h2 class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('folder-open', ['class' => 'size-4']) ?><?= e($o['nome']) ?></h2>
                    <p class="inline-flex items-center gap-2 text-body-md text-muted"><?= icon('user', ['class' => 'size-4']) ?><?= e($o['cliente'] ?: '—') ?></p>
                    <progress class="h-2 w-full" max="100" value="<?= (int) round($pct) ?>" aria-label="Progresso do projeto <?= e($o['nome']) ?>"></progress>
                    <span class="text-caption text-muted"><?= e(number_format((float) $o['percentual_concluido'], 1, ',', '.')) ?>% concluído</span>
                </header>

                <?php if (! empty($pj['avancos'] ?? [])) { ?>
                    <div class="border-t border-border pt-3">
                        <h3 class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('git-branch', ['class' => 'size-4']) ?>Pontos avançados</h3>
                        <?php foreach ($pj['avancos'] as $av) { ?>
                            <p class="mt-1 text-body-md text-muted"><?= e($linhaAvanco($av)) ?></p>
                        <?php } ?>
                    </div>
                <?php } ?>

                <?php foreach ($pj['registros'] as $r) { ?>
                    <div class="flex flex-col gap-2 border-t border-border pt-3">
                        <h3 class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('calendar', ['class' => 'size-4']) ?><?= e($dd($r['data'])) ?></h3>
                        <p class="text-body-md text-text"><?= nl2br(e((string) $r['atividades'])) ?></p>
                        <?php if (trim((string) $r['ocorrencias']) !== '') { ?>
                            <p class="rounded-md border-l-4 border-danger bg-danger-soft p-2 text-body-md text-danger-ink"><strong class="font-semibold">Ocorrência:</strong> <?= nl2br(e((string) $r['ocorrencias'])) ?></p>
                        <?php } ?>
                        <?php foreach (['materiais' => 'Material', 'servicos' => 'Serviço'] as $ch => $rot) { ?>
                            <?php if (! empty($r[$ch])) { ?>
                                <?php $partes = [];
                                foreach ($r[$ch] as $it) {
                                    $partes[] = ($it['descricao'] ?: '—') . ' (' . $qtd($it['quantidade']) . ')';
                                } ?>
                                <p class="text-body-md text-muted"><strong class="font-semibold text-text"><?= e($rot) ?>:</strong> <?= e(implode(', ', $partes)) ?></p>
                            <?php } ?>
                        <?php } ?>
                        <?php if (! empty($r['fotos'])) { ?>
                            <div class="flex flex-wrap gap-2">
                                <?php foreach ($r['fotos'] as $fid) { ?>
                                    <a href="<?= e(site_url('obras/fotoRdo/' . (int) $fid)) ?>" target="_blank" rel="noopener" class="focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring"><img src="<?= e(site_url('obras/fotoRdo/' . (int) $fid)) ?>" loading="lazy" alt="Foto do registro" class="size-21 rounded-md object-cover"></a>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>

                <div class="flex justify-end border-t border-border pt-3">
                    <?= component('button', ['label' => 'Abrir projeto', 'icon' => 'chevron-right', 'variant' => 'outline', 'href' => site_url('tecnico/projeto/' . (int) $o['idObra']), 'class' => 'min-h-11']) ?>
                </div>
            </article>
        <?php } ?>

        <?= component('button', ['label' => 'Compartilhar resumo', 'icon' => 'share-2', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-12 w-full', 'attrs' => ['data-compartilhar' => '']]) ?>
        <?= page_data('tec-resumo', $txt) ?>
    <?php } ?>
</div>

<?php $this->load->view('tecnico/_nav', ['nav_ativo' => 'projetos', 'pode_ver_sistema' => isset($pode_ver_sistema) ? $pode_ver_sistema : false]); ?>
