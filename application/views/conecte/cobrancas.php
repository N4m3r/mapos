<?php
/**
 * Cobranças do cliente (#2848): a que se referem (OS ou venda), vencimento,
 * status em pill-status (cobrancaStatusPill()) e o valor. "Pagar" abre o
 * boleto ou o link do gateway, só quando a URL é http(s)
 * (cobrancaUrlSegura()); cobrança paga, cancelada ou estornada não mostra.
 *
 * @var list<object> $results
 * @var int          $total
 * @var array        $paginacao
 * @var array|null   $filtros        Filtros do portal multi-CNPJ (partes/filtros)
 * @var array|null   $clientesFiltro
 * @var array|null   $gateways       Config payment_gateways (nome do gateway e descrição do status)
 */
$gateways = $gateways ?? [];
$temFiltro = ! empty($filtros['cliente_id']) || ! empty($filtros['data_inicio']) || ! empty($filtros['data_fim']);
$colunas = [
    ['label' => 'Nº', 'nowrap' => true, 'render' => fn ($c) => (string) ($c->charge_id ?: $c->idCobranca)],
    ['label' => 'Referência', 'nowrap' => true, 'render' => function ($c) {
        $referencia = conecteReferenciaDaCobranca($c);

        return $referencia['href'] === null ? $referencia['label'] : component('link', ['label' => $referencia['label'], 'href' => $referencia['href'], 'class' => 'font-medium']);
    }],
    ['label' => 'Gateway', 'nowrap' => true, 'hide_until' => 'lg', 'render' => fn ($c) => (string) ($gateways[(string) $c->payment_gateway]['name'] ?? $c->payment_gateway) ?: '—'],
    ['label' => 'Vencimento', 'align' => 'right', 'nowrap' => true, 'render' => fn ($c) => dataBr($c->expire_at)],
    ['label' => 'Status', 'nowrap' => true, 'render' => fn ($c) => component('pill-status', cobrancaStatusPill($c->status) + ['attrs' => ['title' => cobrancaDescricaoDoStatus($gateways, $c->payment_gateway, $c->status)]])],
    ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => fn ($c) => dinheiro(((float) $c->total) / 100)],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => function ($c) {
        $pill = cobrancaStatusPill($c->status);
        $link = cobrancaUrlSegura($c->link) ?? cobrancaUrlSegura($c->payment_url ?? null);
        $pdf = cobrancaUrlSegura($c->pdf ?? null);
        $acoes = [];

        if (! in_array($pill['label'], ['Paga', 'Cancelada', 'Estornada'], true)) {
            if ($link !== null) {
                $acoes[] = component('button', ['label' => 'Pagar', 'icon' => 'external-link', 'variant' => 'outline', 'size' => 'sm', 'href' => $link, 'attrs' => ['target' => '_blank', 'rel' => 'noopener', 'aria-label' => 'Pagar a cobrança de ' . dinheiro(((float) $c->total) / 100) . ' (abre o site do pagamento)']]);
            }
        }
        if ($pdf !== null) {
            $acoes[] = component('button', ['label' => 'Baixar o boleto em PDF', 'icon' => 'download', 'icon_only' => true, 'tone' => 'view', 'size' => 'sm', 'href' => $pdf, 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]);
        }

        return $acoes === [] ? '—' : $acoes;
    }],
];
?>
<div class="flex flex-col gap-4">
    <h1 class="sr-only">Cobranças</h1>
    <?php $this->load->view('conecte/partes/filtros', ['acaoFiltro' => 'mine/cobrancas']); ?>

    <?= component('card', [
        'title' => 'Cobranças',
        'icon' => 'receipt',
        'subtitle' => $total === 1 ? '1 cobrança' : number_format($total, 0, ',', '.') . ' cobranças',
        'padded' => false,
        'body' => component('data-table', [
        'columns' => $colunas,
        'rows' => $results,
            'class' => 'rounded-none border-0 shadow-none',
            'toolbar' => ['action' => site_url('mine/cobrancas'), 'per_page' => $por_pagina ?? 10, 'hidden' => array_filter($filtros ?? [], static fn ($v) => $v !== null && $v !== '')],
        'caption' => 'Cobranças',
        'empty' => $temFiltro
            ? component('empty-state', [
                'title' => 'Nenhuma cobrança encontrada',
                'message' => 'Nada corresponde ao filtro. Confira o período ou limpe o filtro.',
                'icon' => 'search-x',
                'action' => component('button', ['label' => 'Limpar filtro', 'variant' => 'outline', 'href' => site_url('mine/cobrancas')]),
                'class' => 'border-0',
            ])
            : component('empty-state', [
                'title' => 'Nenhuma cobrança',
                'message' => 'Os boletos e links de pagamento das suas OS e compras aparecem aqui.',
                'icon' => 'receipt',
                'class' => 'border-0',
            ]),
    ])]) ?>

    <?= component('pagination', $paginacao) ?>
</div>
