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
    <header>
        <h1 class="font-display text-heading-xl text-text">Ordens de serviço</h1>
        <p class="text-caption text-muted" aria-live="polite"><?= e($total === 1 ? '1 ordem de serviço' : number_format($total, 0, ',', '.') . ' ordens de serviço') ?></p>
    </header>

    <?php $this->load->view('conecte/partes/filtros', ['acaoFiltro' => 'mine/os']); ?>

    <?= component('data-table', [
        'columns' => conecteColunasOs(true),
        'rows' => $results,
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
    ]) ?>

    <?= component('pagination', $paginacao) ?>
</div>
