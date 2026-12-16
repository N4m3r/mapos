<?php
/**
 * Relatório de atendimentos (check-ins dos técnicos): filtros por período e
 * técnico num GET, indicadores, quatro gráficos (Chart.js 4, módulo
 * relatorioatendimentos/graficos) e a lista paginada no servidor. A
 * exportação (CSV para Excel) usa os mesmos filtros.
 *
 * @var array $results data_inicio, data_fim, usuario_id, tecnicos, atendimentos,
 *                     total, estatisticas, graficos, exportar
 * @var array $paginacao Props do componente pagination
 */
$r = $results;
$est = $r['estatisticas'];
$tempo = static function ($a): string {
    if (! $a->data_saida) {
        return '-';
    }
    $i = (new DateTime($a->data_entrada))->diff(new DateTime($a->data_saida));

    return sprintf('%02d:%02d', $i->days * 24 + $i->h, $i->i);
};
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$graficos = [
    ['atendimentos-dia', 'Atendimentos por dia', 'Linha com o número de atendimentos em cada dia do período.'],
    ['atendimentos-tecnico', 'Atendimentos por técnico', 'Barras com o número de atendimentos de cada técnico.'],
    ['status', 'Distribuição por status', 'Rosca com a divisão entre atendimentos finalizados e em andamento.'],
    ['tempo-medio', 'Tempo médio por técnico (horas)', 'Barras com o tempo médio de atendimento de cada técnico, em horas.'],
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('relatorioatendimentos/graficos') ?>>
    <?= page_data('relatorioatendimentos-dados', $r['graficos']) ?>

    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="font-display text-heading-xl text-text">Relatório de atendimentos</h1>
            <p class="text-caption text-muted">Histórico de check-ins e atendimentos dos técnicos: filtre por período e técnico e exporte os dados.</p>
        </div>
        <?= component('button', ['label' => 'Exportar Excel', 'icon' => 'download', 'variant' => 'outline', 'href' => $r['exportar']]) ?>
    </header>

    <form method="get" action="<?= e(site_url('relatorioatendimentos')) ?>" role="search" aria-label="Filtrar atendimentos" class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-2 lg:grid-cols-[repeat(3,minmax(0,1fr))_auto]">
        <?= component('input', ['name' => 'data_inicio', 'label' => 'Data início', 'type' => 'date', 'value' => $r['data_inicio']]) ?>
        <?= component('input', ['name' => 'data_fim', 'label' => 'Data fim', 'type' => 'date', 'value' => $r['data_fim']]) ?>
        <?= component('select', ['name' => 'usuario_id', 'label' => 'Técnico', 'placeholder' => 'Todos os técnicos', 'options' => array_column(array_map(static fn ($t) => [(string) (int) $t->idUsuarios, (string) $t->nome], $r['tecnicos']), 1, 0), 'selected' => $r['usuario_id'] ? (string) $r['usuario_id'] : null]) ?>
        <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'type' => 'submit']) ?>
    </form>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <?= component('kpi-card', ['label' => 'Total de atendimentos', 'value' => (int) ($est->total_atendimentos ?? 0), 'icon' => 'file-text', 'accent' => 'info']) ?>
        <?= component('kpi-card', ['label' => 'Tempo médio', 'value' => number_format((float) ($est->tempo_medio_horas ?? 0), 1, ',', '.') . ' h', 'icon' => 'history']) ?>
        <?= component('kpi-card', ['label' => 'Finalizados', 'value' => (int) ($est->finalizados ?? 0), 'icon' => 'circle-check', 'accent' => 'success']) ?>
        <?= component('kpi-card', ['label' => 'Em andamento', 'value' => (int) ($est->em_andamento ?? 0), 'icon' => 'wrench', 'accent' => 'progress']) ?>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <?php foreach ($graficos as [$id, $titulo, $descricao]) { ?>
            <section class="<?= e($caixa) ?>" aria-labelledby="<?= e('titulo-' . $id) ?>">
                <h2 id="<?= e('titulo-' . $id) ?>" class="text-heading-sm text-text"><?= e($titulo) ?></h2>
                <div class="relative mt-3 h-64">
                    <canvas data-grafico="<?= e($id) ?>" role="img" aria-label="<?= e($descricao) ?>"></canvas>
                </div>
            </section>
        <?php } ?>
    </div>

    <section class="flex flex-col gap-2" aria-labelledby="titulo-lista">
        <h2 id="titulo-lista" class="text-heading-sm text-text">Lista de atendimentos <span class="text-caption font-normal text-muted">(<?= e((string) $r['total']) ?>)</span></h2>
        <?= component('data-table', [
            'caption' => 'Atendimentos do período',
            'rows' => $r['atendimentos'],
            'empty' => component('empty-state', ['title' => 'Nenhum atendimento no período', 'message' => 'Ajuste as datas ou o técnico.', 'icon' => 'search-x', 'class' => 'border-0']),
            'columns' => [
                ['key' => 'idCheckin', 'label' => 'ID', 'align' => 'right', 'nowrap' => true, 'hide_until' => 'md'],
                ['label' => 'OS', 'nowrap' => true, 'render' => static fn ($a) => component('link', ['label' => '#' . (int) $a->os_id, 'href' => site_url('os/visualizar/' . (int) $a->os_id), 'class' => 'font-medium'])],
                ['label' => 'Técnico', 'class' => 'min-w-32', 'render' => static fn ($a) => (string) $a->nome_tecnico],
                ['label' => 'Entrada', 'nowrap' => true, 'render' => static fn ($a) => date('d/m/Y H:i', strtotime($a->data_entrada))],
                ['label' => 'Saída', 'nowrap' => true, 'hide_until' => 'md', 'render' => static fn ($a) => $a->data_saida ? date('d/m/Y H:i', strtotime($a->data_saida)) : '-'],
                ['label' => 'Tempo', 'align' => 'right', 'nowrap' => true, 'render' => $tempo],
                ['label' => 'Status', 'nowrap' => true, 'render' => static fn ($a) => component('pill-status', $a->data_saida ? ['label' => 'Finalizado', 'variant' => 'success'] : ['label' => 'Em andamento', 'variant' => 'warning'])],
                ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($a) => component('button', ['label' => 'Ver OS #' . (int) $a->os_id, 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os/visualizar/' . (int) $a->os_id)])],
            ],
        ]) ?>
        <?= component('pagination', $paginacao) ?>
    </section>
</div>
