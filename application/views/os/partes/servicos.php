<?php
/**
 * Serviços da OS (#2842). Serviço sem preço usa o do cadastro, e sem
 * quantidade conta 1, como em Os_model::valorTotalOS().
 *
 * @var list<object> $servicos
 * @var array        $totais
 * @var array<string, bool> $pode
 */
$preco = static fn ($s) => (float) ($s->preco ?: $s->precoVenda);
$quantidade = static fn ($s) => (float) ($s->quantidade ?: 1);

$verValores = $pode['valores'] ?? true;
$colunas = [
    ['label' => 'Serviço', 'class' => 'min-w-48 [overflow-wrap:anywhere]', 'render' => fn ($s) => (string) $s->nome],
    ['label' => 'Qtd.', 'align' => 'right', 'nowrap' => true, 'render' => fn ($s) => rtrim(rtrim(number_format($quantidade($s), 2, ',', '.'), '0'), ',')],
    ['label' => 'Preço', 'align' => 'right', 'nowrap' => true, 'render' => fn ($s) => dinheiro($preco($s))],
];

// Desconto individual do item (#2880): a coluna só aparece quando algum item tem.
if (array_filter($servicos, static fn ($s) => (float) ($s->desconto ?? 0) > 0) !== []) {
    $colunas[] = osColunaDescontoDoItem();
}
$colunas[] = ['label' => 'Subtotal', 'align' => 'right', 'nowrap' => true, 'render' => fn ($s) => dinheiro(osValorDoItem($s))];

if ($pode['editar']) {
    $colunas[] = ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => fn ($s) => [
        component('button', [
            'label' => 'Editar ' . $s->nome,
            'icon' => 'pencil',
            'icon_only' => true,
            'tone' => 'edit',
            'size' => 'sm',
            'attrs' => ['data-modal-abrir' => 'editar-servico', 'data-valor-id' => (string) $s->idServicos_os, 'data-valor-nome' => (string) $s->nome, 'data-valor-quantidade' => str_replace('.', ',', (string) $quantidade($s)), 'data-valor-preco' => $verValores ? number_format($preco($s), 2, ',', '') : ''],
        ]),
        osBotaoDescontoDoItem($s, 'servico', (int) $s->idServicos_os, (string) $s->nome),
        component('button', [
            'label' => 'Excluir ' . $s->nome,
            'icon' => 'trash-2',
            'icon_only' => true,
            'tone' => 'delete',
            'size' => 'sm',
            'attrs' => ['data-modal-abrir' => 'excluir-servico', 'data-valor-id' => (string) $s->idServicos_os, 'data-valor-nome' => (string) $s->nome],
        ]),
    ]];
}
// Quem não vê valores (técnico do painel) só vê o item e a quantidade.
if (! $verValores) {
    $colunas = array_values(array_filter($colunas, static fn ($c) => ! in_array($c['label'], ['Preço', 'Desconto', 'Subtotal'], true)));
}
?>
<div class="flex flex-col gap-2">
    <?= component('data-table', [
        'caption' => 'Serviços da OS',
        'rows' => $servicos,
        'columns' => $colunas,
        'empty' => component('empty-state', [
            'title' => 'Nenhum serviço na OS',
            'message' => $pode['editar'] ? 'Adicione a mão de obra e os serviços pelo formulário acima.' : 'Esta OS não tem serviços.',
            'icon' => 'wrench',
            'class' => 'border-0',
        ]),
    ]) ?>
    <?php if ($servicos !== [] && $verValores) { ?>
        <p class="text-right text-body-md text-text">Total de serviços: <span class="font-medium tabular-nums"><?= e(dinheiro($totais['servicos'])) ?></span></p>
    <?php } ?>
</div>
