<?php
/**
 * Relatório de atendimento (portal do cliente): OS com atendimento do técnico
 * registrado (check-in ou formulários). "Ver relatório" abre o relatório
 * imprimível em outra aba (Mine::relatorioAtendimento()).
 *
 * @var list<object> $results
 */
$colunas = [
    ['label' => 'OS', 'nowrap' => true, 'render' => fn ($o) => component('link', ['label' => 'OS #' . (int) $o->idOs, 'href' => site_url('mine/visualizarOs/' . (int) $o->idOs), 'class' => 'font-medium'])],
    ['label' => 'Descrição', 'class' => 'min-w-40 [overflow-wrap:anywhere]', 'render' => fn ($o) => osTextoCurto($o->descricaoProduto) ?: '—'],
    ['label' => 'Abertura', 'align' => 'right', 'nowrap' => true, 'render' => fn ($o) => dataBr($o->dataInicial)],
    ['label' => 'Status', 'nowrap' => true, 'render' => fn ($o) => component('pill-status', osStatusPill($o->status))],
    ['label' => 'Relatório', 'align' => 'right', 'nowrap' => true, 'render' => fn ($o) => component('button', ['label' => 'Ver relatório', 'icon' => 'printer', 'variant' => 'teal', 'size' => 'sm', 'href' => site_url('mine/relatorioAtendimento/' . (int) $o->idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener', 'aria-label' => 'Ver o relatório de atendimento da OS #' . (int) $o->idOs]])],
];
?>
<div class="flex flex-col gap-4">
    <h1 class="sr-only">Relatório de Atendimento</h1>
    <?= component('card', [
        'title' => 'Relatório de Atendimento',
        'icon' => 'clipboard-list',
        'subtitle' => 'Ordens de serviço com atendimento registrado: histórico, fotos, assinaturas e formulários preenchidos.',
        'padded' => false,
        'body' => component('data-table', [
        'columns' => $colunas,
        'rows' => $results,
            'class' => 'rounded-none border-0 shadow-none',
        'caption' => 'Relatório de atendimento',
        'empty' => component('empty-state', [
            'title' => 'Nenhum atendimento registrado',
            'message' => 'Quando o técnico registrar o atendimento de uma OS sua, o relatório aparece aqui.',
            'icon' => 'wrench',
            'class' => 'border-0',
        ]),
    ])]) ?>
</div>
