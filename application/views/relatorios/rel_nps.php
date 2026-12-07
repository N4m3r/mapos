<?php
/**
 * Satisfação dos clientes (NPS), fork N4m3r (ADR-007): notas dadas no link de
 * acompanhamento da OS. Filtro por período em GET; a ação principal é
 * "Filtrar" (único button-primary).
 *
 * @var array{dataInicial: string, dataFinal: string} $filtro
 * @var array{total: int, nps: int|float|null, promotores: int, neutros: int, detratores: int, porTecnico: list<array>, avaliacoes: list<object>} $resumo
 */
$percentual = static fn ($n): string => $resumo['total'] ? round($n * 100 / $resumo['total']) . '%' : '—';
$acentoNps = static function ($nps): string {
    if ($nps === null) {
        return 'neutral';
    }

    return $nps >= 50 ? 'success' : 'warning';
};
$varianteNps = static fn ($nps): string => $nps >= 50 ? 'success' : ($nps >= 0 ? 'warning' : 'danger');
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header>
        <h1 class="font-display text-heading-xl text-text">Satisfação dos clientes (NPS)</h1>
        <p class="text-caption text-muted">Notas dadas pelos clientes após o atendimento: quanto mais promotores, melhor.</p>
    </header>

    <section class="<?= e($caixa) ?>" aria-labelledby="secao-filtro">
        <h2 id="secao-filtro" class="sr-only">Período</h2>
        <form method="get" action="<?= e(site_url('relatorios/nps')) ?>" class="flex flex-col gap-4 sm:flex-row sm:items-end" aria-label="Período das avaliações">
            <div class="grid flex-1 gap-4 sm:grid-cols-2">
                <?= component('input', ['name' => 'dataInicial', 'label' => 'Avaliações de', 'type' => 'date', 'value' => $filtro['dataInicial']]) ?>
                <?= component('input', ['name' => 'dataFinal', 'label' => 'Até', 'type' => 'date', 'value' => $filtro['dataFinal']]) ?>
            </div>
            <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'type' => 'submit']) ?>
        </form>
    </section>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <?= component('kpi-card', ['label' => 'NPS', 'value' => $resumo['nps'] === null ? '—' : $resumo['nps'], 'icon' => 'chart-column', 'accent' => $acentoNps($resumo['nps']), 'caption' => (int) $resumo['total'] . ' avaliações']) ?>
        <?= component('kpi-card', ['label' => 'Promotores (9-10)', 'value' => $percentual($resumo['promotores']), 'icon' => 'circle-check', 'accent' => 'success']) ?>
        <?= component('kpi-card', ['label' => 'Neutros (7-8)', 'value' => $percentual($resumo['neutros']), 'icon' => 'info', 'accent' => 'info']) ?>
        <?= component('kpi-card', ['label' => 'Detratores (0-6)', 'value' => $percentual($resumo['detratores']), 'icon' => 'triangle-alert', 'accent' => 'warning']) ?>
    </div>

    <?= component('alert', ['variant' => 'info', 'message' => 'O cliente avalia pelo link de acompanhamento da OS (botão "Acompanhamento" na OS ou a tag {LINK_ACOMPANHAR} nos modelos de WhatsApp), depois que a OS fica Finalizada ou Faturada.']) ?>

    <?php if ($resumo['porTecnico']) { ?>
        <section class="flex flex-col gap-3" aria-labelledby="secao-tecnicos">
            <h2 id="secao-tecnicos" class="text-heading-sm text-text">Por técnico</h2>
            <?= component('data-table', [
                'caption' => 'Avaliações por técnico',
                'rows' => $resumo['porTecnico'],
                'columns' => [
                    ['key' => 'tecnico', 'label' => 'Técnico'],
                    ['key' => 'total', 'label' => 'Avaliações'],
                    ['label' => 'Média', 'render' => static fn ($t) => number_format((float) $t['media'], 1, ',', '')],
                    ['label' => 'NPS', 'nowrap' => true, 'render' => static fn ($t) => component('pill-status', ['label' => (string) (int) $t['nps'], 'variant' => $varianteNps($t['nps'])])],
                ],
            ]) ?>
        </section>
    <?php } ?>

    <section class="flex flex-col gap-3" aria-labelledby="secao-avaliacoes">
        <h2 id="secao-avaliacoes" class="text-heading-sm text-text">Avaliações</h2>
        <?= component('data-table', [
            'caption' => 'Avaliações do período',
            'empty' => component('empty-state', ['title' => 'Nenhuma avaliação no período', 'message' => 'Ajuste as datas do filtro.', 'icon' => 'search-x', 'class' => 'border-0']),
            'rows' => $resumo['avaliacoes'],
            'columns' => [
                ['label' => 'Data', 'nowrap' => true, 'render' => static fn ($a) => date('d/m/Y H:i', strtotime((string) $a->criado_em))],
                ['label' => 'OS', 'nowrap' => true, 'render' => static fn ($a) => component('link', ['label' => '#' . (int) $a->idOs, 'href' => site_url('os/visualizar/' . (int) $a->idOs)])],
                ['key' => 'nomeCliente', 'label' => 'Cliente'],
                ['key' => 'tecnico', 'label' => 'Técnico', 'hide_until' => 'lg'],
                ['label' => 'Nota', 'nowrap' => true, 'render' => static fn ($a) => component('pill-status', ['label' => (string) (int) $a->nota, 'variant' => $varianteNps($a->nota >= 9 ? 100 : ($a->nota >= 7 ? 0 : -1))])],
                ['label' => 'Comentário', 'class' => 'min-w-48 [overflow-wrap:anywhere] whitespace-pre-line', 'render' => static fn ($a) => (string) ($a->comentario ?? '')],
            ],
        ]) ?>
    </section>
</div>
