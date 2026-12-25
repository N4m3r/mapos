<?php
/**
 * Lista de projetos: filtro por status (chips), busca, tipo, responsável,
 * ordenação, "só atrasados" e exportação em CSV. Padrão das listagens da v5.
 *
 * @var list<object>   $results
 * @var array<string, mixed> $filtros     Do controller (filtrosLista)
 * @var int            $total
 * @var array          $paginacao
 * @var array{adicionar: bool, editar: bool, excluir: bool} $pode
 * @var list<string>   $tipos_projeto
 * @var list<object>   $responsaveis_projeto
 * @var array<int, array> $resumo         Avisos por projeto
 * @var array<string, int> $contagem_status
 */
$rotulos = ['planejamento' => 'Planejamento', 'em_execucao' => 'Em execução', 'paralisada' => 'Paralisado', 'concluida' => 'Concluído', 'entregue' => 'Entregue', 'cancelada' => 'Cancelado'];
$variantes = ['planejamento' => 'info', 'em_execucao' => 'success', 'paralisada' => 'warning', 'concluida' => 'azulescuro', 'entregue' => 'success', 'cancelada' => 'danger'];
$contagem = $contagem_status ?? [];

$statusAtual = (string) ($filtros['status'] ?? '');
$pesquisa = (string) ($filtros['pesquisa'] ?? '');
$tipoAtual = (string) ($filtros['tipo'] ?? '');
$respAtual = (int) ($filtros['responsavel'] ?? 0);
$atrasados = ! empty($filtros['atrasados']);
$ordemAtual = (string) ($filtros['ordem'] ?? '');
$dirAtual = strtolower((string) ($filtros['dir'] ?? '')) === 'desc' ? 'desc' : 'asc';
$ordens = ['' => 'Mais recentes', 'nome' => 'Nome', 'inicio' => 'Data de início', 'fim' => 'Data de fim prevista', 'progresso' => 'Progresso', 'status' => 'Status'];
if (! isset($ordens[$ordemAtual])) {
    $ordemAtual = '';
}

$extras = array_filter(
    ['tipo' => $tipoAtual, 'responsavel' => $respAtual ?: '', 'atrasados' => $atrasados ? 1 : '', 'ordem' => $ordemAtual, 'dir' => $ordemAtual !== '' ? $dirAtual : ''],
    static fn ($v) => $v !== '' && $v !== null
);
$temFiltro = $pesquisa !== '' || $statusAtual !== '' || $extras !== [];
$qs = function (string $status) use ($pesquisa, $extras) {
    $p = [];
    if ($pesquisa !== '') {
        $p['pesquisa'] = $pesquisa;
    }
    if ($status !== '') {
        $p['status'] = $status;
    }

    return site_url('obras/gerenciar') . listagemQuery($p + $extras);
};
$urlCsv = site_url('obras/exportarCsv') . listagemQuery(array_filter(['pesquisa' => $pesquisa, 'status' => $statusAtual] + $extras, static fn ($v) => $v !== '' && $v !== null));

$hoje = date('Y-m-d');
$prazo = function ($fim, $status) use ($hoje) {
    if (empty($fim) || $fim === '0000-00-00') {
        return ['sem prazo', 'neutral'];
    }
    if (in_array($status, ['concluida', 'entregue', 'cancelada'], true)) {
        return ['prazo ' . date('d/m/Y', strtotime($fim)), 'neutral'];
    }
    $d = (int) round((strtotime($fim) - strtotime($hoje)) / 86400);
    if ($d < 0) {
        return ['atrasado ' . abs($d) . (abs($d) === 1 ? ' dia' : ' dias'), 'danger'];
    }
    if ($d === 0) {
        return ['vence hoje', 'warning'];
    }

    return ['faltam ' . $d . ($d === 1 ? ' dia' : ' dias'), $d <= 7 ? 'warning' : 'neutral'];
};
$avisosDe = function ($r) use ($resumo) {
    $rs = $resumo[(int) $r->idObra] ?? [];
    $ativoProj = in_array($r->status, ['planejamento', 'em_execucao', 'paralisada'], true);
    $avisos = [];
    if ($r->status === 'em_execucao') {
        $ds = $rs['dias_sem_registro'] ?? null;
        if ($ds === null) {
            $avisos[] = 'sem nenhum registro ainda';
        } elseif ($ds >= 3) {
            $avisos[] = 'sem registro há ' . $ds . ' dias';
        }
    }
    $sos = (int) ($rs['etapas_sem_os'] ?? 0);
    if ($ativoProj && $sos > 0) {
        $avisos[] = $sos . ($sos === 1 ? ' etapa sem OS' : ' etapas sem OS');
    }
    $atr = (int) ($rs['etapas_atrasadas'] ?? 0);
    if ($ativoProj && $atr > 0) {
        $avisos[] = $atr . ($atr === 1 ? ' etapa atrasada' : ' etapas atrasadas');
    }

    return array_slice($avisos, 0, 2);
};

$colunas = [
    ['label' => 'Projeto', 'class' => 'min-w-48', 'render' => fn ($r) => [
        component('link', ['label' => $r->nome, 'href' => site_url('obras/visualizar/' . $r->idObra), 'class' => 'font-medium']),
        $r->codigo ? new HtmlSeguro('<span class="ml-1 text-caption text-muted">#' . e($r->codigo) . '</span>') : '',
    ]],
    ['label' => 'Cliente', 'hide_until' => 'md', 'render' => fn ($r) => $r->nomeCliente ?: 'Sem cliente'],
    ['label' => 'Status', 'nowrap' => true, 'render' => fn ($r) => component('pill-status', ['label' => $rotulos[$r->status] ?? (string) $r->status, 'variant' => $variantes[$r->status] ?? 'neutral'])],
    ['label' => 'Progresso', 'class' => 'min-w-32', 'render' => fn ($r) => new HtmlSeguro(
        '<div class="flex items-center gap-2">' . componenteConteudo(obraBarra($r->percentual_concluido, 'Progresso de ' . $r->nome)) . '<span class="text-caption text-muted tabular-nums">' . e(number_format((float) $r->percentual_concluido, 0, ',', '.')) . '%</span></div>'
    )],
    ['label' => 'Prazo', 'nowrap' => true, 'render' => function ($r) use ($prazo) {
        [$texto, $variante] = $prazo($r->data_fim_prevista ?? null, $r->status);

        return $variante === 'neutral' ? $texto : component('pill-status', ['label' => $texto, 'variant' => $variante]);
    }],
    ['label' => 'Avisos', 'hide_until' => 'xl', 'class' => 'min-w-40', 'render' => fn ($r) => implode(', ', $avisosDe($r)) ?: '—'],
    ['label' => 'Ações', 'nowrap' => true, 'render' => function ($r) use ($pode) {
        $acoes = [component('button', ['label' => 'Abrir ' . $r->nome, 'icon' => 'eye', 'icon_only' => true, 'tone' => 'view', 'size' => 'sm', 'href' => site_url('obras/visualizar/' . $r->idObra)])];
        if ($pode['editar']) {
            $acoes[] = component('button', ['label' => 'Editar ' . $r->nome, 'icon' => 'pencil', 'icon_only' => true, 'tone' => 'edit', 'size' => 'sm', 'href' => site_url('obras/editar/' . $r->idObra)]);
        }
        if ($pode['excluir']) {
            $acoes[] = component('button', ['label' => 'Excluir ' . $r->nome, 'icon' => 'trash-2', 'icon_only' => true, 'tone' => 'delete', 'size' => 'sm', 'attrs' => [
                'data-modal-abrir' => 'excluir-projeto',
                'data-valor-id' => (string) $r->idObra,
                'data-valor-nome' => $r->nome,
            ]]);
        }

        return $acoes;
    }],
];

$vazio = $temFiltro
    ? component('empty-state', [
        'title' => 'Nenhum projeto encontrado',
        'message' => 'Nada corresponde aos filtros. Ajuste a busca ou limpe os filtros.',
        'icon' => 'search-x',
        'action' => component('button', ['label' => 'Limpar filtros', 'variant' => 'outline', 'href' => site_url('obras/gerenciar')]),
        'class' => 'border-0',
    ])
    : component('empty-state', [
        'title' => 'Nenhum projeto ainda',
        'message' => 'Cadastre o primeiro projeto para acompanhar etapas, pontos e registros do dia.',
        'icon' => 'folder-open',
        'action' => $pode['adicionar'] ? component('button', ['label' => 'Novo projeto', 'icon' => 'plus', 'variant' => 'outline', 'href' => site_url('obras/adicionar')]) : null,
        'class' => 'border-0',
    ]);

$opcoesTipo = [];
foreach (($tipos_projeto ?? []) as $t) {
    $opcoesTipo[(string) $t] = (string) $t;
}
$opcoesResp = [];
foreach (($responsaveis_projeto ?? []) as $u) {
    $opcoesResp[(string) (int) $u->idUsuarios] = $u->nome;
}
$chip = 'inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-caption';
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none">
    <?= component('page-header', ['title' => 'Projetos', 'subtitle' => (($total === 1 ? '1 projeto' : number_format($total, 0, ',', '.') . ' projetos') . ($temFiltro ? ($total === 1 ? ' encontrado' : ' encontrados') . ' com os filtros' : '') . '. Abra um projeto para ver etapas, pontos e registros do dia.'), 'icon' => 'folder-open', 'actions' => $pode['adicionar'] ? [component('button', ['label' => 'Novo projeto', 'icon' => 'plus', 'variant' => 'success', 'href' => site_url('obras/adicionar')])] : []]) ?>

    <?php $this->load->view('obras/_nav'); ?>

    <nav class="flex flex-wrap gap-2" aria-label="Filtrar por status">
        <a href="<?= e($qs('')) ?>" class="<?= e($chip . ($statusAtual === '' ? ' border-primary bg-primary-tint font-semibold text-text' : ' border-border text-muted hover:bg-surface-subtle')) ?>"<?= $statusAtual === '' ? ' aria-current="true"' : '' ?>>Todos <strong class="font-semibold"><?= e((int) array_sum($contagem)) ?></strong></a>
        <?php foreach ($rotulos as $k => $v) {
            $n = (int) ($contagem[$k] ?? 0);
            if ($n === 0 && $statusAtual !== $k) {
                continue;
            } ?>
            <a href="<?= e($qs($k)) ?>" class="<?= e($chip . ($statusAtual === $k ? ' border-primary bg-primary-tint font-semibold text-text' : ' border-border text-muted hover:bg-surface-subtle')) ?>"<?= $statusAtual === $k ? ' aria-current="true"' : '' ?>><?= e($v) ?> <strong class="font-semibold"><?= e($n) ?></strong></a>
        <?php } ?>
    </nav>

    <form method="get" action="<?= e(site_url('obras/gerenciar')) ?>" role="search" aria-label="Filtrar projetos" class="grid items-end gap-3 rounded-lg border border-border bg-surface-subtle p-3 sm:grid-cols-2 lg:grid-cols-4">
        <?php if ($statusAtual !== '') { ?><input type="hidden" name="status" value="<?= e($statusAtual) ?>"><?php } ?>
        <div class="sm:col-span-2">
            <?= component('input', ['name' => 'pesquisa', 'label' => 'Buscar', 'type' => 'search', 'value' => $pesquisa !== '' ? $pesquisa : null, 'placeholder' => 'Nome, código ou cliente', 'attrs' => ['maxlength' => 100]]) ?>
        </div>
        <?= component('select', ['name' => 'tipo', 'label' => 'Tipo', 'placeholder' => 'Todos os tipos', 'options' => $opcoesTipo, 'selected' => $tipoAtual !== '' ? $tipoAtual : null]) ?>
        <?= component('select', ['name' => 'responsavel', 'label' => 'Responsável', 'placeholder' => 'Todos os responsáveis', 'options' => $opcoesResp, 'selected' => $respAtual ? (string) $respAtual : null]) ?>
        <?= component('select', ['name' => 'ordem', 'label' => 'Ordenar por', 'options' => $ordens, 'selected' => $ordemAtual]) ?>
        <?= component('select', ['name' => 'dir', 'label' => 'Sentido', 'options' => ['asc' => 'Crescente', 'desc' => 'Decrescente'], 'selected' => $dirAtual]) ?>
        <?= component('checkbox', ['name' => 'atrasados', 'value' => '1', 'label' => 'Só atrasados', 'checked' => $atrasados]) ?>
        <div class="flex flex-wrap gap-2 lg:col-span-2 lg:justify-end">
            <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'orange', 'type' => 'submit']) ?>
            <?php if ($temFiltro) { ?><?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url('obras/gerenciar')]) ?><?php } ?>
            <?= component('button', ['label' => 'Exportar CSV', 'icon' => 'download', 'variant' => 'ghost', 'href' => $urlCsv]) ?>
        </div>
    </form>

    <?= component('data-table', ['columns' => $colunas, 'rows' => $results, 'empty' => $vazio, 'caption' => 'Projetos', 'toolbar' => [
        'action' => site_url('obras/gerenciar'),
        'per_page' => (int) $por_pagina,
        'search_name' => 'pesquisa',
        'search' => $pesquisa,
        'hidden' => array_filter(['status' => $statusAtual] + $extras, static fn ($v) => $v !== '' && $v !== null),
    ]]) ?>

    <?= component('pagination', $paginacao) ?>
</div>

<?php if ($pode['excluir']) { ?>
    <form id="form-excluir-projeto" method="post" action="<?= e(site_url('obras/excluir')) ?>" hidden>
        <?= componenteConteudo(obraCampoCsrf()) ?>
        <input type="hidden" name="idObra" value="" data-modal-de="excluir-projeto" data-modal-valor="id">
    </form>
    <?= component('modal-confirm', [
        'id' => 'excluir-projeto',
        'title' => 'Excluir projeto?',
        'message' => [
            new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'),
            ' e todos os seus dados (etapas, pontos, registros do dia, medições e material) serão removidos. Essa ação não pode ser desfeita.',
        ],
        'confirm_label' => 'Excluir',
        'confirm_attrs' => ['form' => 'form-excluir-projeto'],
    ]) ?>
<?php } ?>
