<?php
/**
 * Filtro do portal multi-CNPJ nas listagens do cliente (OS, compras e
 * cobranças): CNPJ/cliente vinculado e período. O seletor de CNPJ só aparece
 * quando o login enxerga mais de um cliente. GET comum: os filtros seguem nos
 * links da paginação (paginacaoProps 'params').
 *
 * @var array|null $filtros        ['cliente_id', 'data_inicio', 'data_fim']
 * @var array|null $clientesFiltro Clientes/CNPJs acessíveis (getClientesByIds())
 * @var string     $acaoFiltro     Rota da listagem (ex.: 'mine/os')
 */
$filtros = $filtros ?? [];
$clientesFiltro = $clientesFiltro ?? [];
$acaoFiltro = $acaoFiltro ?? 'mine/os';
$temFiltro = ! empty($filtros['cliente_id']) || ! empty($filtros['data_inicio']) || ! empty($filtros['data_fim']);
$multiCnpj = count($clientesFiltro) > 1;

$opcoes = [];
foreach ($clientesFiltro as $cliente) {
    $opcoes[(string) $cliente->idClientes] = $cliente->nomeCliente . ($cliente->documento ? ' (' . $cliente->documento . ')' : '');
}
?>
<form method="get" action="<?= e(site_url($acaoFiltro)) ?>" role="search" aria-label="Filtrar a listagem" class="grid items-end gap-3 rounded-xl border border-border bg-surface-subtle p-4 shadow-card <?= $multiCnpj ? 'sm:grid-cols-[minmax(0,1fr)_10rem_10rem_auto]' : 'sm:grid-cols-[10rem_10rem_auto]' ?>">
    <?php if ($multiCnpj) { ?>
        <?= component('select', [
            'name' => 'cliente_id',
            'label' => 'CNPJ / Cliente',
            'placeholder' => 'Todos',
            'options' => $opcoes,
            'selected' => $filtros['cliente_id'] ?? null,
        ]) ?>
    <?php } ?>
    <?= component('input', ['name' => 'data_inicio', 'label' => 'De', 'type' => 'date', 'value' => $filtros['data_inicio'] ?? null]) ?>
    <?= component('input', ['name' => 'data_fim', 'label' => 'Até', 'type' => 'date', 'value' => $filtros['data_fim'] ?? null]) ?>
    <div class="flex gap-2">
        <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'blue', 'type' => 'submit']) ?>
        <?php if ($temFiltro) { ?>
            <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url($acaoFiltro)]) ?>
        <?php } ?>
    </div>
</form>
