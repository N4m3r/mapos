<?php
/**
 * Relatório de cobrança do mês por cliente (ADR-011), com a classificação
 * (não cobrado, pendente, cobrado, pago...) vinda de Relatorio_cobranca_model.
 * Filtros por GET; impressão pelo módulo relatoriocobranca/relatorio.
 *
 * Variáveis: $competencia, $filtro, $resumo, $clientes, $situacoes, $origens
 */
$moeda = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$fmtData = static fn ($d) => $d ? date('d/m/Y', strtotime($d)) : '—';
$totalQtd = static fn ($k) => (int) ($resumo['totais'][$k]['qtd'] ?? 0);
$totalValor = static fn ($k) => (float) ($resumo['totais'][$k]['valor'] ?? 0);
$cobrarQtd = $totalQtd('nao_cobrado') + $totalQtd('pendente');
$cobrarValor = $totalValor('nao_cobrado') + $totalValor('pendente');

$mesTitulo = date('m/Y', strtotime($competencia . '-01'));
$clienteNome = 'Todos';
$opcoesClientes = [];
foreach ($clientes as $c) {
    $opcoesClientes[] = ['value' => (string) (int) $c->idClientes, 'label' => (string) $c->nomeCliente];
    if ($filtro['clientes_id'] !== null && (int) $filtro['clientes_id'] === (int) $c->idClientes) {
        $clienteNome = $c->nomeCliente;
    }
}
$origemTexto = $filtro['origem'] !== '' ? $origens[$filtro['origem']] : 'Todas';
$situacaoTexto = $filtro['situacao']
    ? implode(', ', array_map(fn ($k) => $situacoes[$k]['rotulo'], $filtro['situacao']))
    : 'Todas';
$temFiltro = $filtro['clientes_id'] !== null || $filtro['origem'] !== '' || $filtro['situacao'] !== [];

$variante = ['alerta' => 'warning', 'info' => 'info', 'perigo' => 'danger', 'sucesso' => 'success', 'neutro' => 'neutral', 'progresso' => 'progress'];
$varianteDe = static fn ($classe) => $variante[$classe] ?? 'neutral';

$colunas = [
    ['label' => 'Data', 'nowrap' => true, 'render' => fn ($i) => $fmtData($i['data_ref'])],
    ['label' => 'Origem', 'nowrap' => true, 'hide_until' => 'lg', 'render' => fn ($i) => (string) ($origens[$i['origem']] ?? $i['origem'])],
    ['label' => 'Descrição', 'class' => 'min-w-40 [overflow-wrap:anywhere]', 'render' => fn ($i) => component('link', ['label' => (string) $i['descricao'], 'href' => site_url($i['link'])])],
    ['label' => 'Situação', 'nowrap' => true, 'render' => function ($i) use ($situacoes, $varianteDe) {
        $sit = $situacoes[$i['situacao']] ?? ['rotulo' => $i['situacao'], 'classe' => 'neutro'];

        return component('pill-status', ['label' => (string) $sit['rotulo'], 'variant' => $varianteDe($sit['classe'])]);
    }],
    ['label' => 'Detalhe', 'class' => 'min-w-32 [overflow-wrap:anywhere]', 'hide_until' => 'xl', 'render' => fn ($i) => (string) $i['detalhe']],
    ['label' => 'Vencimento', 'nowrap' => true, 'hide_until' => 'lg', 'render' => fn ($i) => $fmtData($i['vencimento'] ?? null)],
    ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => fn ($i) => $moeda($i['valor'])],
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('relatoriocobranca/relatorio') ?>>
    <div class="hidden print:block">
        <h2 class="text-heading-md text-text">Cobrança do mês <?= e($mesTitulo) ?></h2>
        <p class="text-caption text-text">Cliente: <?= e($clienteNome) ?> | Origem: <?= e($origemTexto) ?> | Situação: <?= e($situacaoTexto) ?></p>
    </div>

    <header class="flex flex-wrap items-start justify-between gap-3 print:hidden">
        <div>
            <h1 class="font-display text-heading-xl text-text">Cobrança do mês</h1>
            <p class="text-caption text-muted">O que foi feito, o que está pendente e o que ainda não foi cobrado, por cliente, no mês escolhido.</p>
        </div>
        <?= component('button', ['label' => 'Imprimir', 'icon' => 'printer', 'variant' => 'outline', 'attrs' => ['data-acao' => 'imprimir']]) ?>
    </header>

    <form action="<?= e(site_url('relatoriocobranca')) ?>" method="get" role="search" aria-label="Filtrar a cobrança do mês" class="flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 print:hidden">
        <div class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[12rem_minmax(0,1fr)_14rem_auto]">
            <?= component('input', ['name' => 'competencia', 'label' => 'Mês', 'type' => 'text', 'value' => $competencia, 'attrs' => ['type' => 'month']]) ?>
            <?= component('select', ['name' => 'clientes_id', 'label' => 'Cliente', 'placeholder' => 'Todos', 'options' => $opcoesClientes, 'selected' => $filtro['clientes_id'] !== null ? (string) $filtro['clientes_id'] : null]) ?>
            <?= component('select', ['name' => 'origem', 'label' => 'Origem', 'placeholder' => 'Todas', 'options' => $origens, 'selected' => $filtro['origem']]) ?>
            <div class="flex gap-2">
                <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'outline', 'type' => 'submit']) ?>
                <?php if ($temFiltro) { ?>
                    <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url('relatoriocobranca')]) ?>
                <?php } ?>
            </div>
        </div>
        <fieldset class="flex flex-wrap gap-x-5 gap-y-2">
            <legend class="mb-2 text-label-md text-text">Situação (marque para filtrar a tabela)</legend>
            <?php foreach ($situacoes as $chave => $s) { ?>
                <?= component('checkbox', ['name' => 'situacao[]', 'id' => 'situacao-' . $chave, 'value' => (string) $chave, 'label' => $s['rotulo'] . ' (' . $totalQtd($chave) . ')', 'checked' => in_array($chave, $filtro['situacao'], true)]) ?>
            <?php } ?>
        </fieldset>
    </form>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <?php foreach ($situacoes as $chave => $s) { ?>
            <?= component('kpi-card', ['label' => (string) $s['rotulo'], 'value' => $moeda($totalValor($chave)), 'accent' => ['alerta' => 'warning', 'info' => 'info', 'perigo' => 'warning', 'sucesso' => 'success', 'progresso' => 'progress'][$s['classe']] ?? 'neutral', 'caption' => $totalQtd($chave) . ' item(ns)', 'sensitive' => true]) ?>
        <?php } ?>
        <?= component('kpi-card', ['label' => 'Total a cobrar', 'value' => $moeda($cobrarValor), 'icon' => 'banknote', 'accent' => 'info', 'caption' => $cobrarQtd . ' item(ns) não cobrado ou pendente', 'sensitive' => true]) ?>
    </div>

    <?php if (! $resumo['clientes']) { ?>
        <?= component('empty-state', ['title' => 'Nenhum item neste mês', 'message' => 'Escolha outro mês ou ajuste os filtros.', 'icon' => 'search-x']) ?>
    <?php } ?>

    <?php
    // Clientes cadastrados primeiro; lançamentos sem cliente no fim.
    $blocos = $resumo['clientes'];
    usort($blocos, fn ($a, $b) => (empty($a['clientes_id']) <=> empty($b['clientes_id'])) ?: strcasecmp($a['cliente'], $b['cliente']));
    foreach ($blocos as $cli) { ?>
        <section class="flex flex-col gap-2 print:break-inside-avoid" aria-label="<?= e($cli['cliente']) ?>">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-heading-sm text-text"><?= e($cli['cliente']) ?></h2>
                <strong class="text-label-md text-text tabular-nums">Total a cobrar: <?= e($moeda($cli['total_a_cobrar'])) ?></strong>
            </div>
            <?= component('data-table', ['columns' => $colunas, 'rows' => $cli['itens'], 'caption' => 'Itens de ' . $cli['cliente']]) ?>
            <dl class="ml-auto grid grid-cols-[auto_auto] gap-x-6 gap-y-1 text-caption text-text">
                <?php foreach ($situacoes as $chave => $s) { ?>
                    <?php if (! empty($cli['totais'][$chave]) && (float) $cli['totais'][$chave] != 0) { ?>
                        <dt class="text-muted">Subtotal: <?= e($s['rotulo']) ?></dt>
                        <dd class="text-right tabular-nums"><?= e($moeda($cli['totais'][$chave])) ?></dd>
                    <?php } ?>
                <?php } ?>
                <dt class="text-label-md">Total a cobrar</dt>
                <dd class="text-right text-label-md tabular-nums"><?= e($moeda($cli['total_a_cobrar'])) ?></dd>
            </dl>
        </section>
    <?php } ?>
</div>
