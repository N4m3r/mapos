<?php
/**
 * Lista de contratos (padrão das listagens da v5: Clientes::gerenciar()).
 *
 * @var list<object>          $results
 * @var array<string, string> $filtros
 * @var int                   $total
 * @var array                 $paginacao
 * @var array{editar: bool, excluir: bool} $pode
 */
$temFiltro = $filtros !== [];
$tipos = ['mensal' => 'Mensal', 'trimestral' => 'Trimestral', 'semestral' => 'Semestral', 'anual' => 'Anual'];
$statusRotulos = ['ativo' => 'Ativo', 'suspenso' => 'Suspenso', 'encerrado' => 'Encerrado'];
$statusVariante = ['ativo' => 'success', 'suspenso' => 'warning', 'encerrado' => 'danger'];

$colunas = [
    ['label' => 'Código', 'nowrap' => true, 'render' => fn ($c) => $c->codigo ?: '#' . $c->idContrato],
    ['label' => 'Descrição', 'class' => 'min-w-40', 'render' => fn ($c) => component('link', ['label' => $c->descricao, 'href' => site_url('contratos/visualizar/' . $c->idContrato), 'class' => 'font-medium'])],
    ['label' => 'Cliente', 'hide_until' => 'md', 'render' => fn ($c) => $c->nomeCliente ?: '—'],
    ['label' => 'Tipo', 'nowrap' => true, 'hide_until' => 'xl', 'render' => fn ($c) => $tipos[$c->tipo] ?? $c->tipo],
    ['label' => 'Valor', 'nowrap' => true, 'render' => fn ($c) => 'R$ ' . obraNumero($c->valor)],
    ['label' => 'Venc.', 'nowrap' => true, 'hide_until' => 'xl', 'render' => fn ($c) => 'Dia ' . (int) $c->dia_vencimento],
    ['label' => 'Status', 'nowrap' => true, 'render' => fn ($c) => component('pill-status', ['label' => $statusRotulos[$c->status] ?? (string) $c->status, 'variant' => $statusVariante[$c->status] ?? 'neutral'])],
    ['label' => 'OS', 'nowrap' => true, 'hide_until' => 'lg', 'render' => fn ($c) => (string) (int) $c->total_os],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => function ($c) use ($pode) {
        $acoes = [component('button', ['label' => 'Ver contrato ' . $c->descricao, 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('contratos/visualizar/' . $c->idContrato)])];
        if ($pode['editar']) {
            $acoes[] = component('button', ['label' => 'Editar contrato ' . $c->descricao, 'icon' => 'pencil', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('contratos/editar/' . $c->idContrato)]);
        }
        if ($pode['excluir']) {
            $acoes[] = component('button', ['label' => 'Excluir contrato ' . $c->descricao, 'icon' => 'trash-2', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'class' => 'hover:text-danger-ink', 'attrs' => [
                'data-modal-abrir' => 'excluir-contrato',
                'data-valor-id' => (string) $c->idContrato,
                'data-valor-nome' => $c->descricao,
            ]]);
        }

        return $acoes;
    }],
];

$vazio = $temFiltro
    ? component('empty-state', [
        'title' => 'Nenhum contrato encontrado',
        'message' => 'Nada corresponde aos filtros. Ajuste a busca ou limpe os filtros.',
        'icon' => 'search-x',
        'action' => component('button', ['label' => 'Limpar filtros', 'variant' => 'outline', 'href' => site_url('contratos/gerenciar')]),
        'class' => 'border-0',
    ])
    : component('empty-state', [
        'title' => 'Nenhum contrato cadastrado',
        'message' => 'Os contratos de manutenção, com valor, vigência e SLA, aparecem aqui.',
        'icon' => 'file-text',
        'class' => 'border-0',
    ]);
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <section class="rounded-xl border border-border bg-surface p-4 shadow-card sm:p-5">
    <?= component('page-header', ['icon' => 'file-text', 'title' => 'Contratos', 'subtitle' => ($total === 1 ? '1 contrato' : number_format($total, 0, ',', '.') . ' contratos') . ($temFiltro ? ($total === 1 ? ' encontrado' : ' encontrados') . ' com os filtros' : ''), 'actions' => ! empty($pode['criar']) ? [component('button', ['label' => 'Contrato', 'icon' => 'plus', 'variant' => 'success', 'href' => site_url('contratos/adicionar')])] : null]) ?>

    <?php $this->load->view('contratos/_nav'); ?>

    <form method="get" action="<?= e(site_url('contratos/gerenciar')) ?>" role="search" aria-label="Filtrar contratos" class="mb-4 grid items-end gap-3 rounded-lg border border-border bg-surface-subtle p-3 sm:grid-cols-[minmax(0,1fr)_12rem_auto]">
        <?php if (($por_pagina ?? 10) !== 10) { ?><input type="hidden" name="por_pagina" value="<?= e((string) $por_pagina) ?>"><?php } ?>
        <?= component('input', ['name' => 'pesquisa', 'label' => 'Buscar', 'type' => 'search', 'value' => $filtros['pesquisa'] ?? null, 'placeholder' => 'Descrição, código ou cliente', 'attrs' => ['maxlength' => 100]]) ?>
        <?= component('select', ['name' => 'status', 'label' => 'Status', 'placeholder' => 'Todos os status', 'options' => $statusRotulos, 'selected' => $filtros['status'] ?? null]) ?>
        <div class="flex gap-2">
            <?= component('button', ['label' => 'Buscar', 'icon' => 'search', 'variant' => 'orange', 'type' => 'submit']) ?>
            <?php if ($temFiltro) { ?>
                <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url('contratos/gerenciar')]) ?>
            <?php } ?>
        </div>
    </form>

    <?= component('data-table', ['columns' => $colunas, 'rows' => $results, 'empty' => $vazio, 'caption' => 'Contratos', 'toolbar' => ['action' => site_url('contratos/gerenciar'), 'per_page' => $por_pagina ?? 10, 'search_name' => 'pesquisa', 'search' => $filtros['pesquisa'] ?? '', 'hidden' => array_diff_key($filtros, ['pesquisa' => 1])]]) ?>

    <?= component('pagination', $paginacao) ?>
    </section>
</div>

<?php if ($pode['excluir']) { ?>
    <form id="form-excluir-contrato" method="post" action="<?= e(site_url('contratos/excluir')) ?>" hidden>
        <?= componenteConteudo(obraCampoCsrf()) ?>
        <input type="hidden" name="idContrato" value="" data-modal-de="excluir-contrato" data-modal-valor="id">
    </form>
    <?= component('modal-confirm', [
        'id' => 'excluir-contrato',
        'title' => 'Excluir contrato?',
        'message' => [
            new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'),
            ' será removido. As OS vinculadas são apenas desvinculadas. Essa ação não pode ser desfeita.',
        ],
        'confirm_label' => 'Excluir',
        'confirm_attrs' => ['form' => 'form-excluir-contrato'],
    ]) ?>
<?php } ?>
