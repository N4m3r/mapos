<?php
/**
 * Custo real e margem por OS (ADR-008).
 *
 * @var array $res            totais, tecnicos, clientes, os, avisos, tem_checkin
 * @var array $filtro         dataInicial, dataFinal
 * @var bool  $podeConfigurar
 * @var float $custoHora
 */
$m = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$p = static fn ($v) => $v === null ? '—' : number_format((float) $v, 1, ',', '.') . '%';
$h = static fn ($v) => number_format((float) $v, 2, ',', '.') . ' h';
$pilulaMargem = static fn ($v, string $texto) => component('pill-status', ['label' => $texto, 'variant' => $v < 0 ? 'danger' : 'success', 'dot' => false]);
$t = $res['totais'];

$colunasGrupo = [
    ['label' => 'Nome', 'class' => 'min-w-32', 'render' => static fn ($g) => $g['nome'] ?: '—'],
    ['label' => 'OS', 'align' => 'right', 'render' => static fn ($g) => (string) (int) $g['os']],
    ['label' => 'Receita', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($g) => $m($g['receita'])],
    ['label' => 'Custo', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($g) => $m($g['custo'])],
    ['label' => 'Horas', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($g) => $h($g['horas'])],
    ['label' => 'Margem', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($g) => $pilulaMargem($g['margem'], $m($g['margem']))],
    ['label' => 'Margem %', 'align' => 'right', 'render' => static fn ($g) => $p($g['margem_pct'])],
];
$colunasOs = [
    ['label' => 'OS', 'nowrap' => true, 'render' => static fn ($o) => component('link', ['label' => '#' . (int) $o['id'], 'href' => site_url('os/visualizar/' . (int) $o['id']), 'attrs' => ['title' => 'Abrir OS #' . (int) $o['id']]])],
    ['label' => 'Conclusão', 'nowrap' => true, 'render' => static fn ($o) => $o['dataFinal'] ? date('d/m/Y', strtotime($o['dataFinal'])) : '—'],
    ['label' => 'Cliente', 'class' => 'min-w-32', 'render' => static fn ($o) => $o['cliente'] ?: '—'],
    ['label' => 'Técnico', 'hide_until' => 'lg', 'render' => static fn ($o) => $o['tecnico'] ?: '—'],
    ['label' => 'Receita', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($o) => $m($o['receita'])],
    ['label' => 'Peças', 'align' => 'right', 'nowrap' => true, 'hide_until' => 'xl', 'render' => static fn ($o) => $m($o['custo_pecas'])],
    ['label' => 'Horas', 'align' => 'right', 'nowrap' => true, 'hide_until' => 'xl', 'render' => static fn ($o) => $h($o['horas'])],
    ['label' => 'MO', 'align' => 'right', 'nowrap' => true, 'hide_until' => 'xl', 'render' => static fn ($o) => $m($o['custo_mo'])],
    ['label' => 'Margem', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($o) => $pilulaMargem($o['margem'], $m($o['margem']))],
    ['label' => '%', 'align' => 'right', 'render' => static fn ($o) => $p($o['margem_pct'])],
    ['label' => 'Avisos', 'nowrap' => true, 'render' => static fn ($o) => [
        $o['pecas_sem_custo'] ? component('pill-status', ['label' => 'Custo?', 'variant' => 'warning', 'dot' => false, 'attrs' => ['title' => 'Peça sem preço de compra']]) : '',
        $o['sem_checkin'] ? component('pill-status', ['label' => 'Sem horas', 'variant' => 'neutral', 'dot' => false, 'attrs' => ['title' => 'Sem check-in concluído']]) : '',
    ]],
];
$vazio = static fn (string $msg = '') => component('empty-state', ['title' => 'Nenhuma OS concluída no período', 'message' => $msg ?: null, 'icon' => 'folder-open', 'class' => 'border-0']);
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header>
        <h1 class="font-display text-heading-xl text-text">Custo real e margem por OS</h1>
        <p class="text-caption text-muted">Receita menos custo de peças e mão de obra das OS concluídas, por técnico e por cliente.</p>
    </header>

    <form action="<?= e(site_url('margem')) ?>" method="get" role="search" aria-label="Filtrar período" class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-[12rem_12rem_auto]">
        <?= component('input', ['name' => 'dataInicial', 'label' => 'OS concluídas de', 'type' => 'date', 'value' => $filtro['dataInicial']]) ?>
        <?= component('input', ['name' => 'dataFinal', 'label' => 'Até', 'type' => 'date', 'value' => $filtro['dataFinal']]) ?>
        <div><?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'outline', 'type' => 'submit']) ?></div>
    </form>

    <?php if ($podeConfigurar) { ?>
        <form action="<?= e(site_url('margem/salvarCustoHora')) ?>" method="post" novalidate class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-[14rem_auto]">
            <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
            <?= component('input', ['name' => 'custo_hora_tecnico', 'label' => 'Custo-hora do técnico (R$)', 'value' => number_format($custoHora, 2, '.', ''), 'attrs' => ['inputmode' => 'decimal']]) ?>
            <div><?= component('button', ['label' => 'Salvar', 'icon' => 'save', 'variant' => 'outline', 'type' => 'submit']) ?></div>
        </form>
    <?php } else { ?>
        <p class="text-body-md text-text">Custo-hora do técnico: <strong class="font-medium"><?= e($m($custoHora)) ?></strong></p>
    <?php } ?>

    <?php if ($custoHora <= 0) { ?>
        <?= component('alert', ['variant' => 'info', 'message' => 'Custo-hora não configurado: o custo de mão de obra está zerado.']) ?>
    <?php } ?>
    <?php if (! $res['tem_checkin']) { ?>
        <?= component('alert', ['variant' => 'info', 'message' => 'Tabela de check-in inexistente: horas não contabilizadas.']) ?>
    <?php } ?>
    <?php if ($res['avisos']['os_pecas_sem_custo'] > 0) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => (int) $res['avisos']['os_pecas_sem_custo'] . ' OS com peças sem preço de compra (custo subestimado).']) ?>
    <?php } ?>
    <?php if ($res['avisos']['os_sem_checkin'] > 0) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => (int) $res['avisos']['os_sem_checkin'] . ' OS sem check-in concluído (mão de obra não contabilizada).']) ?>
    <?php } ?>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <?= component('kpi-card', ['label' => 'OS concluídas', 'value' => (string) (int) $t['os'], 'icon' => 'wrench', 'accent' => 'info']) ?>
        <?= component('kpi-card', ['label' => 'Receita', 'value' => $m($t['receita']), 'icon' => 'banknote']) ?>
        <?= component('kpi-card', ['label' => 'Custo de peças', 'value' => $m($t['custo_pecas']), 'icon' => 'package']) ?>
        <?= component('kpi-card', ['label' => 'Mão de obra', 'value' => $m($t['custo_mo']), 'caption' => $h($t['horas']), 'icon' => 'users']) ?>
        <?= component('kpi-card', ['label' => 'Margem', 'value' => $m($t['margem']), 'caption' => $p($t['margem_pct']), 'icon' => 'percent', 'accent' => $t['margem'] < 0 ? 'warning' : 'success']) ?>
    </div>

    <?php foreach ([['Por técnico', $res['tecnicos']], ['Por cliente', $res['clientes']]] as [$titulo, $grupo]) { ?>
        <section aria-label="<?= e($titulo) ?>">
            <h2 class="mb-2 text-heading-sm text-text"><?= e($titulo) ?></h2>
            <?= component('data-table', ['columns' => $colunasGrupo, 'rows' => $grupo, 'caption' => $titulo, 'empty' => $vazio()]) ?>
        </section>
    <?php } ?>

    <section aria-label="Por OS">
        <h2 class="mb-2 text-heading-sm text-text">Por OS</h2>
        <?= component('data-table', ['columns' => $colunasOs, 'rows' => $res['os'], 'caption' => 'Margem por OS', 'empty' => $vazio('Ajuste as datas do filtro.')]) ?>
    </section>
</div>
