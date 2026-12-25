<?php
/**
 * Painel de SLA das OS (ADR-005, F6): prazos de resposta e solução das OS com
 * contrato. Os indicadores filtram a lista (GET); a situação de cada prazo é
 * um pill-status com a palavra.
 *
 * @var array        $kpis       Sla_model::indicadores()
 * @var list<object> $lista
 * @var array        $filtros    tecnico, contrato, prioridade, situacao
 * @var array|null   $paginacao  props do componente pagination
 * @var array        $busca      q, por_pagina (barra do data-table)
 * @var bool         $disponivel
 * @var list<object> $tecnicos
 * @var list<object> $contratos
 * @var list<string> $prioridades
 */
$rotulos = [
    'estourado' => ['Estourado', 'danger'],
    'risco' => ['Em risco', 'warning'],
    'no_prazo' => ['No prazo', 'success'],
    'cumprido' => ['Cumprido', 'neutral'],
    'atrasado' => ['Cumprido com atraso', 'roxo'],
];
$selo = static fn ($situacao) => $situacao === null || ! isset($rotulos[$situacao]) ? '' : component('pill-status', ['label' => $rotulos[$situacao][0], 'variant' => $rotulos[$situacao][1]]);
$falta = static function ($ts): string {
    if ($ts === null) {
        return '-';
    }
    $seg = $ts - time();
    $abs = abs($seg);
    $txt = $abs >= 86400 ? floor($abs / 86400) . 'd ' . floor(($abs % 86400) / 3600) . 'h' : floor($abs / 3600) . 'h ' . floor(($abs % 3600) / 60) . 'min';

    return ($seg < 0 ? 'há ' : 'em ') . $txt;
};
$link = static fn ($situacao) => site_url('sla') . '?' . http_build_query(array_filter(array_merge($filtros, ['situacao' => $situacao])));
$prazo = static fn ($data, $situacao) => $data ? [date('d/m H:i', strtotime((string) $data)), $selo($situacao)] : '-';
$temFiltro = array_filter($filtros) !== [];
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <?= component('page-header', [
        'title' => 'Painel de SLA',
        'icon' => 'history',
        'subtitle' => 'Prazos de resposta e solução das OS com contrato. Clique num indicador para filtrar a lista.',
        'actions' => [component('button', ['label' => 'Agenda da equipe', 'icon' => 'calendar', 'variant' => 'teal', 'href' => site_url('agenda')])],
    ]) ?>

    <?php if (! $disponivel) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => 'Os campos de SLA ainda não existem no banco. Rode as migrations (Configurações > Atualizar banco de dados).']) ?>
    <?php } ?>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <?= component('kpi-card', ['flat' => true, 'label' => 'OS abertas com SLA', 'value' => (int) $kpis['abertas'], 'icon' => 'file-text', 'href' => $link(null), 'caption' => $filtros['situacao'] === null ? 'Mostrando todas' : null]) ?>
        <?= component('kpi-card', ['flat' => true, 'label' => 'Estourados', 'value' => (int) $kpis['estourado'], 'icon' => 'triangle-alert', 'accent' => 'warning', 'href' => $link('estourado'), 'caption' => $filtros['situacao'] === 'estourado' ? 'Filtro ativo' : null]) ?>
        <?= component('kpi-card', ['flat' => true, 'label' => 'Vencem em até ' . Sla_model::HORAS_RISCO . 'h', 'value' => (int) $kpis['risco'], 'icon' => 'history', 'accent' => 'info', 'href' => $link('risco'), 'caption' => $filtros['situacao'] === 'risco' ? 'Filtro ativo' : null]) ?>
        <?= component('kpi-card', ['flat' => true, 'label' => 'Solução no prazo (mês)', 'value' => $kpis['percentual_mes'] === null ? '-' : $kpis['percentual_mes'] . '%', 'icon' => 'circle-check', 'accent' => 'success', 'caption' => (int) $kpis['cumpridas_mes'] . ' de ' . (int) $kpis['solucionadas_mes'] . ' OS solucionadas']) ?>
    </div>

    <form method="get" action="<?= e(site_url('sla')) ?>" role="search" aria-label="Filtrar o painel de SLA" class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:grid-cols-2 lg:grid-cols-[repeat(3,minmax(0,1fr))_auto]">
        <?= component('select', ['name' => 'tecnico', 'label' => 'Técnico', 'placeholder' => 'Todos', 'options' => array_column(array_map(static fn ($t) => [(string) (int) $t->idUsuarios, (string) $t->nome], $tecnicos), 1, 0), 'selected' => $filtros['tecnico'] ? (string) $filtros['tecnico'] : null]) ?>
        <?= component('select', ['name' => 'contrato', 'label' => 'Contrato', 'placeholder' => 'Todos', 'options' => array_column(array_map(static fn ($c) => [(string) (int) $c->id, trim(($c->codigo ? $c->codigo . ' - ' : '') . $c->descricao)], $contratos), 1, 0), 'selected' => $filtros['contrato'] ? (string) $filtros['contrato'] : null]) ?>
        <?= component('select', ['name' => 'prioridade', 'label' => 'Prioridade', 'placeholder' => 'Todas', 'options' => array_combine($prioridades, $prioridades), 'selected' => $filtros['prioridade']]) ?>
        <?php if ($filtros['situacao']) { ?><input type="hidden" name="situacao" value="<?= e($filtros['situacao']) ?>"><?php } ?>
        <div class="flex gap-2">
            <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'orange', 'type' => 'submit']) ?>
            <?php if ($temFiltro) { ?>
                <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url('sla')]) ?>
            <?php } ?>
        </div>
    </form>

    <?= component('data-table', [
        'caption' => 'OS abertas com SLA',
        'toolbar' => [
            'action' => site_url('sla'),
            'per_page' => $busca['por_pagina'] ?? 25,
            'per_page_name' => 'por_pagina',
            'search_name' => 'q',
            'search' => $busca['q'] ?? '',
            'hidden' => array_filter($filtros),
        ],
        'rows' => $lista,
        'empty' => component('empty-state', ['title' => 'Nenhuma OS aberta com SLA' . ($filtros['situacao'] ? ' nesta situação' : ''), 'message' => 'O SLA é calculado quando a OS tem contrato e prioridade.', 'icon' => 'shield-check', 'class' => 'border-0']),
        'columns' => [
            ['label' => 'OS', 'nowrap' => true, 'render' => static fn ($o) => component('link', ['label' => '#' . (int) $o->idOs, 'href' => site_url('os/visualizar/' . (int) $o->idOs), 'class' => 'font-medium'])],
            ['label' => 'Cliente', 'class' => 'min-w-32 [overflow-wrap:anywhere]', 'render' => static fn ($o) => [(string) $o->nomeCliente, component('pill-status', osStatusPill((string) $o->status))]],
            ['label' => 'Prioridade', 'nowrap' => true, 'hide_until' => 'md', 'render' => static fn ($o) => (string) ($o->prioridade ?: '-')],
            ['label' => 'Contrato', 'hide_until' => 'xl', 'render' => static fn ($o) => trim(($o->contrato_codigo ? $o->contrato_codigo . ' - ' : '') . $o->contrato) ?: '-'],
            ['label' => 'Técnico', 'nowrap' => true, 'hide_until' => 'lg', 'render' => static fn ($o) => (string) ($o->tecnico ?: '-')],
            ['label' => 'Resposta', 'nowrap' => true, 'hide_until' => 'lg', 'render' => static fn ($o) => $prazo($o->sla_resposta_prazo, $o->situacao_resposta)],
            ['label' => 'Solução', 'nowrap' => true, 'hide_until' => 'lg', 'render' => static fn ($o) => $prazo($o->sla_solucao_prazo, $o->situacao_solucao)],
            ['label' => 'Próximo prazo', 'nowrap' => true, 'hide_until' => 'md', 'render' => static fn ($o) => $falta($o->proximo_prazo)],
            ['label' => 'Situação', 'nowrap' => true, 'render' => static fn ($o) => $selo($o->situacao) ?: '-'],
        ],
    ]) ?>
    <?php if (! empty($paginacao)) { ?>
        <?= component('pagination', $paginacao) ?>
    <?php } ?>
</div>
