<?php
/**
 * Histórico de caixas do PDV.
 *
 * @var list<object> $caixas
 * @var object|null  $meuCaixa
 */
$moeda = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$colunas = [
    ['key' => 'id', 'label' => '#', 'align' => 'right', 'nowrap' => true],
    ['label' => 'Operador', 'class' => 'min-w-32', 'render' => static fn ($c) => $c->operador ?: '-'],
    ['label' => 'Aberto em', 'nowrap' => true, 'render' => static fn ($c) => date('d/m/Y H:i', strtotime($c->aberto_em))],
    ['label' => 'Fechado em', 'nowrap' => true, 'hide_until' => 'md', 'render' => static fn ($c) => $c->fechado_em ? date('d/m/Y H:i', strtotime($c->fechado_em)) : '-'],
    ['label' => 'Vendas', 'align' => 'right', 'render' => static fn ($c) => (string) (int) $c->vendas],
    ['label' => 'Vendido', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($c) => $moeda($c->total_vendas)],
    ['label' => 'Diferença (dinheiro)', 'align' => 'right', 'nowrap' => true, 'render' => static function ($c) use ($moeda) {
        if ($c->contado_dinheiro === null) {
            return '-';
        }
        $dif = (float) $c->contado_dinheiro - (float) $c->esperado_dinheiro;

        return component('pill-status', ['label' => $moeda($dif), 'variant' => abs($dif) < 0.01 ? 'success' : 'danger', 'dot' => false]);
    }],
    ['label' => 'Situação', 'nowrap' => true, 'render' => static fn ($c) => component('pill-status', ['label' => ucfirst((string) $c->status), 'variant' => $c->status === 'aberto' ? 'warning' : 'success'])],
    ['label' => 'Ações', 'align' => 'right', 'render' => static fn ($c) => component('button', ['label' => 'Ver detalhes do caixa ' . (int) $c->id, 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('caixa/ver/' . (int) $c->id)])],
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Caixas do PDV</h1>
            <p class="text-caption text-muted">Histórico de aberturas e fechamentos de caixa, com total vendido e diferença de dinheiro em cada turno.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if ($meuCaixa) { ?>
                <?= component('button', ['label' => 'Meu caixa aberto (#' . (int) $meuCaixa->id . ')', 'icon' => 'banknote', 'variant' => 'outline', 'href' => site_url('caixa/ver/' . (int) $meuCaixa->id)]) ?>
            <?php } ?>
            <?= component('button', ['label' => $meuCaixa ? 'Ir para o PDV' : 'Abrir caixa / PDV', 'icon' => 'shopping-cart', 'href' => site_url('pdv')]) ?>
        </div>
    </header>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $caixas,
        'caption' => 'Caixas do PDV',
        'empty' => component('empty-state', ['title' => 'Nenhum caixa ainda', 'message' => 'Abra o caixa no PDV para começar a registrar vendas.', 'icon' => 'banknote', 'class' => 'border-0']),
    ]) ?>
</div>
