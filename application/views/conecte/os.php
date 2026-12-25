<?php
/**
 * Ordens de serviço do cliente (#2848), no padrão das listagens (#2852):
 * data-table que vira cartões abaixo de 640px, paginação do componente e
 * "Abrir OS" como ação principal, na Top Nav.
 *
 * @var list<object> $results
 * @var int          $total
 * @var array        $paginacao
 * @var array|null   $filtros        Filtros do portal multi-CNPJ (partes/filtros)
 * @var array|null   $clientesFiltro
 */
$temFiltro = ! empty($filtros['cliente_id']) || ! empty($filtros['data_inicio']) || ! empty($filtros['data_fim']);
?>
<div class="flex flex-col gap-4">
    <h1 class="sr-only">Ordens de Serviço</h1>
    <?php $this->load->view('conecte/partes/filtros', ['acaoFiltro' => 'mine/os']); ?>

    <?= component('card', [
        'title' => 'Ordens de Serviço',
        'icon' => 'wrench',
        'subtitle' => $total === 1 ? '1 ordem de serviço' : number_format($total, 0, ',', '.') . ' ordens de serviço',
        'padded' => false,
        'body' => component('data-table', [
        'columns' => conecteColunasOs(true),
        'rows' => $results,
            'class' => 'rounded-none border-0 shadow-none',
            'toolbar' => ['action' => site_url('mine/os'), 'per_page' => $por_pagina ?? 10, 'hidden' => array_filter($filtros ?? [], static fn ($v) => $v !== null && $v !== '')],
        'caption' => 'Ordens de serviço',
        'empty' => $temFiltro
            ? component('empty-state', [
                'title' => 'Nenhuma OS encontrada',
                'message' => 'Nada corresponde ao filtro. Confira o período ou limpe o filtro.',
                'icon' => 'search-x',
                'action' => component('button', ['label' => 'Limpar filtro', 'variant' => 'outline', 'href' => site_url('mine/os')]),
                'class' => 'border-0',
            ])
            : component('empty-state', [
                'title' => 'Nenhuma ordem de serviço ainda',
                'message' => 'Precisa de conserto ou manutenção? Abra uma OS e a assistência entra em contato.',
                'icon' => 'wrench',
                'action' => component('button', ['label' => 'Abrir OS', 'icon' => 'plus', 'variant' => 'outline', 'href' => site_url('mine/adicionarOs')]),
                'class' => 'border-0',
            ]),
    ])]) ?>

    <?= component('pagination', $paginacao) ?>
</div>
