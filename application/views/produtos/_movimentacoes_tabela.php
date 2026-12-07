<?php
/**
 * Tabela de movimentações de estoque (histórico), usada na ficha do produto e
 * na tela de movimentações.
 *
 * @var list<object> $movimentacoes
 * @var bool         $mostrarProduto  Coluna do produto (padrão: não)
 */
$tiposMov = [
    'os' => 'OS',
    'venda' => 'Venda',
    'tecnico' => 'Área do técnico',
    'projeto' => 'Projeto',
    'api' => 'API',
    'ajuste' => 'Ajuste manual',
    'cadastro' => 'Cadastro',
    'inventario' => 'Inventário',
];
$mostrarProduto = ! empty($mostrarProduto);
$numero = static fn ($valor) => rtrim(rtrim(number_format((float) $valor, 3, ',', '.'), '0'), ',');

$colunas = [
    ['label' => 'Data', 'nowrap' => true, 'render' => fn ($m) => date('d/m/Y H:i', strtotime((string) $m->criado_em))],
];
if ($mostrarProduto) {
    $colunas[] = ['label' => 'Produto', 'class' => 'min-w-32 [overflow-wrap:anywhere]', 'render' => fn ($m) => component('link', ['label' => $m->produto ?: '#' . $m->produtos_id, 'href' => site_url('produtos/visualizar/' . (int) $m->produtos_id)])];
}
$colunas[] = ['label' => 'Origem', 'nowrap' => true, 'render' => function ($m) use ($tiposMov) {
    $origem = $tiposMov[$m->tipo] ?? $m->tipo;
    $destino = null;
    if ($m->referencia_id && in_array($m->tipo, ['os', 'tecnico', 'api'], true)) {
        $destino = 'os/visualizar/';
    } elseif ($m->referencia_id && $m->tipo === 'venda') {
        $destino = 'vendas/visualizar/';
    } elseif ($m->referencia_id && $m->tipo === 'inventario') {
        $destino = 'inventarios/contar/';
    }
    if ($destino === null) {
        return $origem;
    }

    return component('link', ['label' => $origem . ' #' . (int) $m->referencia_id, 'href' => site_url($destino . (int) $m->referencia_id)]);
}];
$colunas[] = ['label' => 'Quantidade', 'align' => 'right', 'nowrap' => true, 'render' => function ($m) use ($numero) {
    $q = (float) $m->quantidade;

    return component('pill-status', ['label' => ($q > 0 ? '+' : '') . $numero($q), 'variant' => $q < 0 ? 'danger' : 'success']);
}];
$colunas[] = ['label' => 'Estoque', 'align' => 'right', 'nowrap' => true, 'hide_until' => 'md', 'render' => fn ($m) => $m->estoque_anterior === null ? '—' : $numero($m->estoque_anterior) . ' → ' . $numero($m->estoque_novo)];
$colunas[] = ['label' => 'Observação', 'class' => 'min-w-32 [overflow-wrap:anywhere]', 'hide_until' => 'lg', 'render' => fn ($m) => (string) ($m->observacao ?: '')];
$colunas[] = ['label' => 'Usuário', 'nowrap' => true, 'hide_until' => 'lg', 'render' => fn ($m) => (string) ($m->usuario ?: '—')];
?>
<?= component('data-table', [
    'caption' => 'Movimentações de estoque',
    'rows' => $movimentacoes,
    'columns' => $colunas,
    'empty' => component('empty-state', ['title' => 'Nenhuma movimentação registrada', 'message' => 'Entradas, saídas e ajustes de estoque aparecem aqui.', 'icon' => 'history', 'class' => 'border-0']),
]) ?>
