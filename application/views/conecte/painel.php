<?php
/**
 * Início da área do cliente (#2848): resumo em kpi-card e as últimas OS e
 * compras. "Abrir OS" é a ação principal, na Top Nav. No celular, as
 * cobranças (fora da tabbar) têm o atalho no cartão de resumo.
 *
 * @var list<object> $os
 * @var list<object> $compras
 * @var array{os_em_andamento: int, os: int, compras: int, cobrancas: int} $resumo
 * @var list<object>|null $pendentesAprovacao OS à espera da decisão do cliente (portal multi-CNPJ)
 * @var string $cliente_nome
 */
$qtdPendentes = count($pendentesAprovacao ?? []);
$primeiroNome = strtok(trim($cliente_nome), ' ') ?: $cliente_nome;
$quantos = static fn (int $n, string $um, string $varios) => $n === 0 ? 'Nenhuma ainda' : $n . ' ' . ($n === 1 ? $um : $varios);
$verTodas = static fn (string $rotulo, string $url) => component('link', ['label' => $rotulo, 'href' => site_url($url)]);
?>
<div class="flex flex-col gap-6">
    <?php if ($qtdPendentes > 0) { ?>
        <?= component('alert', [
            'variant' => 'warning',
            'title' => $qtdPendentes === 1 ? 'Uma ordem de serviço espera a sua aprovação' : $qtdPendentes . ' ordens de serviço esperam a sua aprovação',
            'message' => component('link', ['label' => 'Revisar agora', 'href' => site_url('mine/aprovacoes')]),
        ]) ?>
    <?php } ?>

    <?php /* Atalhos coloridos do painel da versão anterior: um por área, com o número ao lado. */ ?>
    <nav class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-7" aria-label="Áreas do portal">
        <?php foreach ([
            ['Ordens de Serviço', 'wrench', 'mine/os', 'bg-info text-on-dark', $resumo['os_em_andamento'] . ' em andamento'],
            ['Compras', 'shopping-cart', 'mine/compras', 'bg-warning text-ink', $quantos($resumo['compras'], 'compra', 'compras')],
            ['Cobranças', 'receipt', 'mine/cobrancas', 'bg-azulescuro text-on-dark', $quantos($resumo['cobrancas'], 'cobrança', 'cobranças')],
            ['Notas Fiscais', 'file-text', 'mine/notas', 'bg-danger text-on-dark', 'Ver notas'],
            ['Aprovações', 'circle-check', 'mine/aprovacoes', 'bg-success text-on-dark', $qtdPendentes > 0 ? $qtdPendentes . ' pendente(s)' : 'Nenhuma pendente'],
            ['Atendimento', 'clipboard-list', 'mine/atendimentos', 'bg-neutral text-on-dark', 'Relatório'],
            ['Minha Conta', 'circle-user', 'mine/conta', 'bg-roxo text-on-dark', 'Meus dados'],
        ] as [$rotulo, $icone, $rota, $cor, $legenda]) { ?>
            <a href="<?= e(site_url($rota)) ?>" class="flex min-h-28 flex-col items-center justify-center gap-1 rounded-xl p-3 text-center shadow-card transition-opacity hover:opacity-90 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring <?= e($cor) ?>">
                <?= icon($icone, ['class' => 'size-7']) ?>
                <span class="text-label-md"><?= e($rotulo) ?></span>
                <span class="text-caption"><?= e($legenda) ?></span>
            </a>
        <?php } ?>
    </nav>
    <section class="overflow-hidden rounded-xl border border-border bg-surface shadow-card" aria-labelledby="titulo-ultimas-os">
        <div class="flex items-baseline justify-between gap-3 border-b border-border bg-surface-subtle px-4 py-3">
            <h2 id="titulo-ultimas-os" class="flex items-center gap-2 text-heading-sm text-text"><?= icon('wrench', ['class' => 'size-5 text-muted']) ?>Últimas Ordens de Serviço</h2>
            <?php if ($os !== []) { ?>
                <?= component('link', ['label' => 'Ver todas', 'href' => site_url('mine/os')]) ?>
            <?php } ?>
        </div>
        <?= component('data-table', [
            'class' => 'rounded-none border-0 shadow-none',
            'columns' => conecteColunasOs(false),
            'rows' => $os,
            'caption' => 'Últimas ordens de serviço',
            'empty' => component('empty-state', [
                'title' => 'Nenhuma ordem de serviço ainda',
                'message' => 'Quando você deixar um equipamento na assistência ou abrir uma OS por aqui, ela aparece nesta lista.',
                'icon' => 'wrench',
                'class' => 'border-0',
            ]),
        ]) ?>
    </section>

    <section class="overflow-hidden rounded-xl border border-border bg-surface shadow-card" aria-labelledby="titulo-ultimas-compras">
        <div class="flex items-baseline justify-between gap-3 border-b border-border bg-surface-subtle px-4 py-3">
            <h2 id="titulo-ultimas-compras" class="flex items-center gap-2 text-heading-sm text-text"><?= icon('shopping-cart', ['class' => 'size-5 text-muted']) ?>Últimas Compras</h2>
            <?php if ($compras !== []) { ?>
                <?= component('link', ['label' => 'Ver todas', 'href' => site_url('mine/compras')]) ?>
            <?php } ?>
        </div>
        <?= component('data-table', [
            'class' => 'rounded-none border-0 shadow-none',
            'columns' => conecteColunasCompras(false),
            'rows' => $compras,
            'caption' => 'Últimas compras',
            'empty' => component('empty-state', [
                'title' => 'Nenhuma compra ainda',
                'message' => 'As compras feitas na loja aparecem aqui, com a garantia de cada uma.',
                'icon' => 'shopping-cart',
                'class' => 'border-0',
            ]),
        ]) ?>
    </section>
</div>
