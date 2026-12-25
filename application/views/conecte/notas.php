<?php
/**
 * Notas fiscais autorizadas dos CNPJs que o login enxerga (portal multi-CNPJ):
 * ver o DANFE/DANFSe em outra aba e baixar o XML. A posse da nota é conferida
 * em Mine::notaDanfe() e Mine::notaXml().
 *
 * @var list<object> $results
 */
$colunas = [
    ['label' => 'Nº', 'nowrap' => true, 'render' => fn ($n) => (string) $n->numero],
    ['label' => 'Tipo', 'nowrap' => true, 'render' => fn ($n) => strtolower((string) $n->tipo) === 'nfe' ? 'NF-e' : 'NFS-e'],
    ['label' => 'Cliente / CNPJ', 'class' => 'min-w-40 [overflow-wrap:anywhere]', 'render' => fn ($n) => trim((string) $n->nomeCliente . ((string) $n->documento !== '' ? ' (' . $n->documento . ')' : ''))],
    ['label' => 'Emissão', 'align' => 'right', 'nowrap' => true, 'render' => fn ($n) => dataBr($n->data_emissao ?: $n->data_autorizacao)],
    ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => fn ($n) => dinheiro($n->valor_total)],
    ['label' => 'Status', 'nowrap' => true, 'render' => fn ($n) => component('pill-status', ['label' => ucfirst((string) $n->status), 'variant' => $n->status === 'autorizada' ? 'success' : 'neutral'])],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => fn ($n) => [
        component('button', ['label' => 'Ver ou imprimir a nota ' . $n->numero, 'icon' => 'printer', 'icon_only' => true, 'tone' => 'print', 'size' => 'sm', 'href' => site_url('mine/notaDanfe/' . (int) $n->idNota), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]),
        component('button', ['label' => 'Baixar o XML da nota ' . $n->numero, 'icon' => 'download', 'icon_only' => true, 'tone' => 'view', 'size' => 'sm', 'href' => site_url('mine/notaXml/' . (int) $n->idNota)]),
    ]],
];
?>
<div class="flex flex-col gap-4">
    <h1 class="sr-only">Notas Fiscais</h1>
    <?= component('card', [
        'title' => 'Notas Fiscais',
        'icon' => 'file-text',
        'subtitle' => count($results) === 1 ? '1 nota autorizada' : count($results) . ' notas autorizadas',
        'padded' => false,
        'body' => component('data-table', [
        'columns' => $colunas,
        'rows' => $results,
            'class' => 'rounded-none border-0 shadow-none',
        'caption' => 'Notas fiscais',
        'empty' => component('empty-state', [
            'title' => 'Nenhuma nota fiscal',
            'message' => 'As notas fiscais autorizadas das suas OS e compras aparecem aqui.',
            'icon' => 'file-text',
            'class' => 'border-0',
        ]),
    ])]) ?>
</div>
