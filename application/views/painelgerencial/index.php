<?php
/**
 * Painel gerencial (ADR-008, item 1): indicadores de atendimento e
 * faturamento das OS no período. As barras são <progress>-like de tokens
 * (largura em % no atributo data-largura, aplicada por painelgerencial/barras).
 *
 * @var array{dataInicial: string, dataFinal: string} $filtro
 * @var array $ind Painelgerencial_model::indicadores()
 */
$moeda = static fn ($v) => dinheiro($v);
$num = static fn ($v, int $d = 1, string $suf = '') => $v === null ? '—' : number_format((float) $v, $d, ',', '.') . $suf;
$maxTec = $ind['porTecnico'] ? max(array_column($ind['porTecnico'], 'valor')) : 0;
$maxSrv = $ind['topServicos'] ? max(array_column($ind['topServicos'], 'valor')) : 0;
$kpis = [
    ['OS abertas', (int) $ind['abertas'], 'info', 'file-text', null],
    ['OS concluídas', (int) $ind['concluidas'], 'success', 'circle-check', null],
    ['Tempo médio de atendimento', $ind['checkin'] ? $num($ind['tempoAtendimentoH'], 1, ' h') : 'sem check-in', 'neutral', 'history', null],
    ['Abertura → conclusão', $num($ind['tempoConclusaoDias'], 1, ' dias'), 'neutral', 'history', null],
    ['Retrabalho (30 dias)', $num($ind['retrabalhoPct'], 1, '%'), 'warning', 'triangle-alert', $ind['retrabalhoQtd'] ? (int) $ind['retrabalhoQtd'] . ' OS' : null],
    ['Ticket médio', $ind['ticketMedio'] === null ? '—' : $moeda($ind['ticketMedio']), 'success', 'receipt', null],
];
$pct = static fn (float $valor, float $max): int => $max > 0 ? (int) round($valor * 100 / $max) : 0;
$caixa = 'rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6';
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('painelgerencial/barras') ?>>
    <?= component('page-header', [
        'title' => 'Painel gerencial',
        'icon' => 'chart-column',
        'subtitle' => 'Indicadores de atendimento e faturamento das ordens de serviço no período escolhido.',
    ]) ?>

    <form action="<?= e(site_url('painelgerencial')) ?>" method="get" role="search" aria-label="Período" class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:grid-cols-[repeat(2,minmax(0,12rem))_auto]">
        <?= component('input', ['name' => 'dataInicial', 'label' => 'De', 'type' => 'date', 'value' => $filtro['dataInicial']]) ?>
        <?= component('input', ['name' => 'dataFinal', 'label' => 'Até', 'type' => 'date', 'value' => $filtro['dataFinal']]) ?>
        <div><?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'orange', 'type' => 'submit']) ?></div>
    </form>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <?php foreach ($kpis as [$rotulo, $valor, $acento, $icone, $legenda]) { ?>
            <?= component('kpi-card', ['flat' => true, 'label' => $rotulo, 'value' => $valor, 'accent' => $acento, 'icon' => $icone, 'caption' => $legenda]) ?>
        <?php } ?>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="<?= e($caixa) ?>" aria-labelledby="titulo-tecnicos">
            <h2 id="titulo-tecnicos" class="text-heading-sm text-text">Faturamento por técnico</h2>
            <p class="mt-1 text-caption text-muted">Total no período: <strong class="text-text"><?= e($moeda($ind['faturamento'])) ?></strong></p>
            <?php if (! $ind['porTecnico']) { ?>
                <?= component('empty-state', ['title' => 'Sem OS concluídas no período', 'icon' => 'users', 'class' => 'mt-3 border-0']) ?>
            <?php } ?>
            <ul class="mt-3 flex flex-col gap-3">
                <?php foreach ($ind['porTecnico'] as $t) { ?>
                    <li class="text-body-md text-text">
                        <?= e($t['tecnico']) ?> — <?= e($moeda($t['valor'])) ?> <span class="text-muted">(<?= (int) $t['qtd'] ?> OS)</span>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-press-light" role="presentation"><span class="block h-full rounded-full bg-primary" data-largura="<?= e((string) $pct((float) $t['valor'], (float) $maxTec)) ?>"></span></div>
                    </li>
                <?php } ?>
            </ul>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="titulo-servicos">
            <h2 id="titulo-servicos" class="text-heading-sm text-text">Top 10 serviços</h2>
            <?php if (! $ind['topServicos']) { ?>
                <?= component('empty-state', ['title' => 'Sem serviços no período', 'icon' => 'wrench', 'class' => 'mt-3 border-0']) ?>
            <?php } ?>
            <ul class="mt-3 flex flex-col gap-3">
                <?php foreach ($ind['topServicos'] as $s) { ?>
                    <li class="text-body-md text-text">
                        <?= e($s['nome'] ?: 'Serviço removido') ?> — <?= e($num($s['qtd'], 0)) ?> un. — <?= e($moeda($s['valor'])) ?>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-press-light" role="presentation"><span class="block h-full rounded-full bg-primary" data-largura="<?= e((string) $pct((float) $s['valor'], (float) $maxSrv)) ?>"></span></div>
                    </li>
                <?php } ?>
            </ul>
        </section>
    </div>
</div>
