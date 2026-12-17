<?php
/**
 * Histórico de movimentações de estoque (todos os produtos, ou um só com
 * ?produto=ID), filtrável por origem e período, no padrão das listagens.
 *
 * @var array<string, string> $filtros   tipo, de, ate
 * @var object|null           $produto   Produto filtrado
 * @var int                   $total
 * @var list<object>          $movimentacoes
 * @var array                 $paginacao
 * @var array{inventarios: bool} $pode
 */
$temFiltro = array_filter($filtros) !== [];
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Movimentações de estoque</h1>
            <p class="text-caption text-muted" aria-live="polite">
                <?= e(($produto ? $produto->descricao . ' · ' : '') . ($total === 1 ? '1 movimentação' : number_format($total, 0, ',', '.') . ' movimentações')) ?>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if ($produto) { ?>
                <?= component('button', ['label' => 'Todos os produtos', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url('produtos/movimentacoes')]) ?>
            <?php } ?>
            <?php if ($pode['inventarios']) { ?>
                <?= component('button', ['label' => 'Inventários', 'icon' => 'package', 'variant' => 'outline', 'href' => site_url('inventarios')]) ?>
            <?php } ?>
        </div>
    </header>

    <form method="get" action="<?= e(site_url('produtos/movimentacoes')) ?>" role="search" aria-label="Filtrar movimentações" class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-2 lg:grid-cols-[12rem_10rem_10rem_auto]">
        <?php if ($produto) { ?>
            <input type="hidden" name="produto" value="<?= e((string) (int) $produto->idProdutos) ?>">
        <?php } ?>
        <?= component('select', [
            'name' => 'tipo',
            'label' => 'Origem',
            'placeholder' => 'Todas',
            'options' => ['os' => 'OS', 'venda' => 'Venda', 'tecnico' => 'Área do técnico', 'projeto' => 'Projeto', 'api' => 'API', 'ajuste' => 'Ajuste manual', 'cadastro' => 'Cadastro', 'inventario' => 'Inventário'],
            'selected' => $filtros['tipo'] !== '' ? $filtros['tipo'] : null,
        ]) ?>
        <?= component('input', ['name' => 'de', 'label' => 'De', 'type' => 'date', 'value' => $filtros['de'] !== '' ? $filtros['de'] : null]) ?>
        <?= component('input', ['name' => 'ate', 'label' => 'Até', 'type' => 'date', 'value' => $filtros['ate'] !== '' ? $filtros['ate'] : null]) ?>
        <div class="flex gap-2">
            <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'outline', 'type' => 'submit']) ?>
            <?php if ($temFiltro) { ?>
                <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url('produtos/movimentacoes') . ($produto ? '?produto=' . (int) $produto->idProdutos : '')]) ?>
            <?php } ?>
        </div>
    </form>

    <?php $this->load->view('produtos/_movimentacoes_tabela', ['movimentacoes' => $movimentacoes, 'mostrarProduto' => ! $produto]); ?>

    <?= component('pagination', $paginacao) ?>
</div>
