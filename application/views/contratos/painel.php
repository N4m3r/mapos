<?php
/**
 * Painel de contratos: ativos, receita recorrente (MRR) e SLA estourado.
 *
 * @var array{ativos: int, mrr: float, sla_estourados: int} $kpis
 * @var list<object> $recentes Contratos ativos recentes
 */
$tipos = ['mensal' => 'Mensal', 'trimestral' => 'Trimestral', 'semestral' => 'Semestral', 'anual' => 'Anual'];

$colunas = [
    ['label' => 'Código', 'nowrap' => true, 'render' => fn ($c) => $c->codigo ?: '#' . $c->idContrato],
    ['label' => 'Descrição', 'class' => 'min-w-40', 'render' => fn ($c) => component('link', ['label' => $c->descricao, 'href' => site_url('contratos/visualizar/' . $c->idContrato), 'class' => 'font-medium'])],
    ['label' => 'Cliente', 'hide_until' => 'md', 'render' => fn ($c) => $c->nomeCliente ?: '—'],
    ['label' => 'Tipo', 'nowrap' => true, 'hide_until' => 'lg', 'render' => fn ($c) => $tipos[$c->tipo] ?? $c->tipo],
    ['label' => 'Valor', 'nowrap' => true, 'render' => fn ($c) => 'R$ ' . obraNumero($c->valor)],
    ['label' => 'OS', 'nowrap' => true, 'render' => fn ($c) => (string) (int) $c->total_os],
    ['label' => 'Abrir', 'align' => 'right', 'nowrap' => true, 'render' => fn ($c) => component('button', ['label' => 'Abrir contrato ' . $c->descricao, 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('contratos/visualizar/' . $c->idContrato)])],
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <?= component('page-header', ['icon' => 'file-text', 'title' => 'Painel de contratos', 'subtitle' => 'Visão geral dos contratos ativos, receita recorrente e SLA em atraso.', 'actions' => ! empty($pode_criar) ? [component('button', ['label' => 'Contrato', 'icon' => 'plus', 'variant' => 'success', 'href' => site_url('contratos/adicionar')])] : null]) ?>

    <?php $this->load->view('contratos/_nav', ['contrato_menu' => 'painel']); ?>

    <div class="grid gap-4 sm:grid-cols-3">
        <?= component('kpi-card', ['label' => 'Contratos ativos', 'value' => (string) (int) $kpis['ativos'], 'icon' => 'file-text', 'accent' => 'progress']) ?>
        <?= component('kpi-card', ['label' => 'Receita recorrente por mês (MRR)', 'value' => 'R$ ' . obraNumero($kpis['mrr']), 'icon' => 'banknote', 'accent' => 'success', 'sensitive' => true]) ?>
        <?= component('kpi-card', ['label' => 'SLA estourado (em aberto)', 'value' => (string) (int) $kpis['sla_estourados'], 'icon' => 'triangle-alert', 'accent' => (int) $kpis['sla_estourados'] > 0 ? 'warning' : 'neutral']) ?>
    </div>

    <section aria-labelledby="titulo-ativos" class="flex flex-col gap-2">
        <h2 id="titulo-ativos" class="text-heading-sm text-text">Contratos ativos</h2>
        <?= component('data-table', [
            'columns' => $colunas,
            'rows' => $recentes,
            'caption' => 'Contratos ativos',
            'empty' => component('empty-state', ['title' => 'Nenhum contrato ativo', 'message' => 'Cadastre o primeiro contrato.', 'icon' => 'file-text', 'class' => 'border-0']),
        ]) ?>
    </section>
</div>
