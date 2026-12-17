<?php
/**
 * Listagem de cobranças (#2844), no padrão das listagens da v5 (#2852, ver
 * views/clientes/clientes.php): filtros em GET (busca, status do gateway e
 * tipo), data-table que vira cartões abaixo de 640px, empty-state para "nada
 * ainda" e "nada encontrado" e paginação que mantém os filtros.
 *
 * As ações da linha mudam dados no gateway, então são POST com o token CSRF
 * (na v4, atualizar e e-mail eram links GET):
 *
 * - atualizar e enviar por e-mail: botões de envio do formulário oculto
 *   form-acao-cobranca, com formaction apontando para a cobrança;
 * - confirmar pagamento, cancelar e excluir: um modal por ação, preenchido
 *   pelo botão da linha (data-valor-*), com o id num formulário oculto.
 *
 * @var list<object>          $results
 * @var array<string, string> $filtros
 * @var int                   $total
 * @var array                 $paginacao
 * @var array<string, string> $status_opcoes
 * @var array                 $gateways
 * @var array{editar: bool, excluir: bool, cobrar: bool, config_cora: bool} $pode
 * @var string                $aba      cobrancas | acobrar (fila do que ainda falta cobrar)
 * @var array                 $kpis     cobranca_kpis(): a_receber, vencidas, pagas_mes
 * @var int                   $totalACobrar
 * @var string                $hoje     Y-m-d
 */
$naAbaACobrar = $aba === 'acobrar';
$temFiltro = array_diff_key($filtros, ['aba' => 1]) !== [];
$query = listagemQuery($filtros);
$urlBase = site_url('cobrancas/cobrancas');
$urlSemFiltros = $urlBase . ($naAbaACobrar ? '?aba=acobrar' : '');

$colunas = [
    ['key' => 'idCobranca', 'label' => 'Nº', 'align' => 'right', 'nowrap' => true],
    ['label' => 'Cliente', 'class' => 'min-w-36 [overflow-wrap:anywhere]', 'render' => fn ($c) => (string) ($c->nomeCliente ?? '')],
    ['label' => 'Referência', 'nowrap' => true, 'render' => function ($c) {
        if (! empty($c->os_id)) {
            return component('link', ['label' => 'OS #' . (int) $c->os_id, 'href' => site_url('os/visualizar/' . (int) $c->os_id)]);
        }
        if (! empty($c->vendas_id)) {
            return component('link', ['label' => 'Venda #' . (int) $c->vendas_id, 'href' => site_url('vendas/visualizar/' . (int) $c->vendas_id)]);
        }

        return '—';
    }],
    ['label' => 'Gateway', 'nowrap' => true, 'hide_until' => '2xl', 'render' => fn ($c) => (string) $c->payment_gateway],
    ['label' => 'Método', 'nowrap' => true, 'hide_until' => '2xl', 'render' => fn ($c) => (string) $c->payment_method],
    ['label' => 'Vencimento', 'align' => 'right', 'nowrap' => true, 'render' => function ($c) use ($hoje) {
        $data = e(dataBr($c->expire_at));
        $prazo = in_array($c->classe ?? '', ['pendente', 'vencida'], true) ? cobranca_prazo_texto($c->expire_at, $hoje) : '';

        return new HtmlSeguro($data . ($prazo !== '' ? '<small class="block text-caption text-muted">' . e($prazo) . '</small>' : ''));
    }],
    ['label' => 'Situação', 'nowrap' => true, 'render' => fn ($c) => component('pill-status', cobrancaStatusPill($c->status) + [
        'attrs' => ['title' => cobrancaDescricaoDoStatus($gateways, $c->payment_gateway, $c->status)],
    ])],
    ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => fn ($c) => dinheiro((float) $c->total / 100)],
    ['label' => 'Ações', 'align' => 'right', 'class' => 'max-w-44 sm:min-w-44', 'render' => function ($c) use ($pode, $query) {
        $nome = 'cobrança ' . $c->idCobranca;
        $acoes = [
            component('button', ['label' => 'Ver ' . $nome, 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('cobrancas/visualizar/' . $c->idCobranca)]),
        ];
        $link = cobrancaUrlSegura($c->link);
        if ($link !== null && $c->barcode !== null && $c->barcode !== '') {
            $acoes[] = component('button', ['label' => 'Abrir boleto da ' . $nome, 'icon' => 'barcode', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => $link, 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]);
        }
        if ($pode['editar']) {
            $acoes[] = component('button', ['label' => 'Enviar ' . $nome . ' por e-mail', 'icon' => 'mail', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'type' => 'submit', 'attrs' => [
                'form' => 'form-acao-cobranca',
                'formaction' => site_url('cobrancas/enviarEmail/' . $c->idCobranca) . $query,
            ]]);
            $acoes[] = component('button', ['label' => 'Atualizar status da ' . $nome, 'icon' => 'history', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'type' => 'submit', 'attrs' => [
                'form' => 'form-acao-cobranca',
                'formaction' => site_url('cobrancas/atualizar/' . $c->idCobranca) . $query,
            ]]);
            $acoes[] = component('button', ['label' => 'Confirmar pagamento da ' . $nome, 'icon' => 'circle-check', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'attrs' => [
                'data-modal-abrir' => 'confirmar-pagamento',
                'data-valor-id' => (string) $c->idCobranca,
                'data-valor-nome' => '#' . $c->idCobranca,
            ]]);
            $acoes[] = component('button', ['label' => 'Cancelar ' . $nome, 'icon' => 'x', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'class' => 'hover:text-danger-ink', 'attrs' => [
                'data-modal-abrir' => 'cancelar-cobranca',
                'data-valor-id' => (string) $c->idCobranca,
                'data-valor-nome' => '#' . $c->idCobranca,
            ]]);
        }
        if ($pode['excluir']) {
            $acoes[] = component('button', ['label' => 'Excluir ' . $nome, 'icon' => 'trash-2', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'class' => 'hover:text-danger-ink', 'attrs' => [
                'data-modal-abrir' => 'excluir-cobranca',
                'data-valor-id' => (string) $c->idCobranca,
                'data-valor-nome' => '#' . $c->idCobranca,
            ]]);
        }

        return $acoes;
    }],
];

$colunasACobrar = [
    ['label' => 'Cliente', 'class' => 'min-w-36 [overflow-wrap:anywhere]', 'render' => fn ($c) => (string) ($c->nomeCliente ?? '')],
    ['label' => 'Referência', 'nowrap' => true, 'render' => function ($c) {
        $ehOs = $c->tipo === 'os';

        return component('link', [
            'label' => ($ehOs ? 'Ordem de Serviço #' : 'Venda #') . (int) $c->ref_id,
            'href' => site_url(($ehOs ? 'os/visualizar/' : 'vendas/visualizar/') . (int) $c->ref_id),
        ]);
    }],
    ['label' => 'Data', 'align' => 'right', 'nowrap' => true, 'render' => fn ($c) => $c->data_ref ? dataBr($c->data_ref) : '—'],
    ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => function ($c) {
        $valor = e(dinheiro((float) $c->valor));

        return new HtmlSeguro('<strong class="font-semibold">' . $valor . '</strong>' . (! empty($c->parcial) ? '<small class="block text-caption text-muted">falta cobrar</small>' : ''));
    }],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => function ($c) use ($pode) {
        if (! $pode['cobrar']) {
            return '';
        }
        $rota = $c->tipo === 'os' ? 'os/visualizar/' : 'vendas/visualizar/';

        return component('button', ['label' => 'Cobrar', 'icon' => 'banknote', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url($rota . (int) $c->ref_id . '?cobrar=1')]);
    }],
];

$vazioACobrar = $temFiltro
    ? component('empty-state', [
        'title' => 'Nada encontrado',
        'message' => 'Nenhuma OS finalizada ou venda faturada a cobrar corresponde à busca.',
        'icon' => 'search-x',
        'action' => component('button', ['label' => 'Limpar busca', 'variant' => 'outline', 'href' => $urlSemFiltros]),
        'class' => 'border-0',
    ])
    : component('empty-state', [
        'title' => 'Nada a cobrar',
        'message' => 'Todas as OS finalizadas e vendas faturadas já têm cobrança.',
        'icon' => 'circle-check',
        'class' => 'border-0',
    ]);

$vazio = $temFiltro
    ? component('empty-state', [
        'title' => 'Nenhuma cobrança encontrada',
        'message' => 'Nada corresponde aos filtros. Confira a busca ou limpe os filtros.',
        'icon' => 'search-x',
        'action' => component('button', ['label' => 'Limpar filtros', 'variant' => 'outline', 'href' => $urlSemFiltros]),
        'class' => 'border-0',
    ])
    : component('empty-state', [
        'title' => 'Nenhuma cobrança gerada',
        'message' => 'As cobranças são geradas na tela de uma OS ou de uma venda (ou na aba "A cobrar") e aparecem aqui.',
        'icon' => 'banknote',
        'class' => 'border-0',
    ]);

$unidade = $naAbaACobrar ? ['1 documento a cobrar', ' documentos a cobrar'] : ['1 cobrança', ' cobranças'];
$resumo = ($total === 1 ? $unidade[0] : number_format($total, 0, ',', '.') . $unidade[1])
    . ($temFiltro ? ($total === 1 ? ' encontrada' : ' encontradas') . ' com os filtros' : '');
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Cobranças</h1>
            <p class="text-caption text-muted" aria-live="polite"><?= e($resumo) ?></p>
        </div>
        <?php if ($pode['config_cora']) { ?>
            <?= component('button', ['label' => 'Configurar Cobrança Cora', 'icon' => 'settings', 'variant' => 'outline', 'href' => site_url('cobrancas/configCora')]) ?>
        <?php } ?>
    </header>

    <div class="grid gap-3 sm:grid-cols-3">
        <?= component('kpi-card', [
            'label' => 'A receber',
            'value' => dinheiro((float) ($kpis['a_receber']['total'] ?? 0)),
            'icon' => 'history',
            'accent' => 'warning',
            'caption' => (int) ($kpis['a_receber']['qtd'] ?? 0) . ' cobrança(s) no prazo',
            'sensitive' => true,
        ]) ?>
        <?= component('kpi-card', [
            'label' => 'Vencidas',
            'value' => dinheiro((float) ($kpis['vencidas']['total'] ?? 0)),
            'icon' => 'triangle-alert',
            'accent' => 'warning',
            'caption' => (int) ($kpis['vencidas']['qtd'] ?? 0) . ' cobrança(s) em atraso',
            'href' => $urlBase . '?situacao=vencida',
            'sensitive' => true,
        ]) ?>
        <?= component('kpi-card', [
            'label' => 'Pagas no mês',
            'value' => dinheiro((float) ($kpis['pagas_mes']['total'] ?? 0)),
            'icon' => 'circle-check',
            'accent' => 'success',
            'caption' => (int) ($kpis['pagas_mes']['qtd'] ?? 0) . ' cobrança(s) recebida(s)',
            'href' => $urlBase . '?situacao=paga',
            'sensitive' => true,
        ]) ?>
    </div>

    <?= component('tabs', [
        'label' => 'Seções das cobranças',
        'items' => [
            ['label' => 'Cobranças', 'url' => $urlBase, 'active' => ! $naAbaACobrar],
            ['label' => 'A cobrar (' . (int) $totalACobrar . ')', 'url' => $urlBase . '?aba=acobrar', 'active' => $naAbaACobrar],
            ['label' => 'Painel dos chamados', 'url' => site_url('chamadoscobranca')],
        ],
    ]) ?>

    <form method="get" action="<?= e($urlBase) ?>" role="search" aria-label="Filtrar cobranças" class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-2 <?= $naAbaACobrar ? 'xl:grid-cols-[minmax(0,1fr)_auto]' : 'xl:grid-cols-[minmax(0,1fr)_12rem_14rem_10rem_auto]' ?>">
        <?php if ($naAbaACobrar) { ?>
            <input type="hidden" name="aba" value="acobrar">
        <?php } ?>
        <?= component('input', [
            'name' => 'pesquisa',
            'label' => 'Buscar',
            'type' => 'search',
            'value' => $filtros['pesquisa'] ?? null,
            'placeholder' => $naAbaACobrar ? 'Cliente' : 'Nº da cobrança, id no gateway ou cliente',
            'attrs' => ['maxlength' => 100],
        ]) ?>
        <?php if (! $naAbaACobrar) { ?>
        <?= component('select', [
            'name' => 'situacao',
            'label' => 'Situação',
            'placeholder' => 'Todas',
            'options' => ['pendente' => 'A receber', 'vencida' => 'Vencidas', 'paga' => 'Pagas', 'cancelada' => 'Canceladas'],
            'selected' => $filtros['situacao'] ?? null,
        ]) ?>
        <?= component('select', [
            'name' => 'status',
            'label' => 'Status no gateway',
            'placeholder' => 'Todas',
            'options' => $status_opcoes,
            'selected' => $filtros['status'] ?? null,
        ]) ?>
        <?= component('select', [
            'name' => 'tipo',
            'label' => 'Origem',
            'placeholder' => 'Todas',
            'options' => ['os' => 'Ordem de serviço', 'venda' => 'Venda'],
            'selected' => $filtros['tipo'] ?? null,
        ]) ?>
        <?php } ?>
        <div class="flex gap-2">
            <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'outline', 'type' => 'submit']) ?>
            <?php if ($temFiltro) { ?>
                <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => $urlSemFiltros]) ?>
            <?php } ?>
        </div>
    </form>

    <?= component('data-table', [
        'columns' => $naAbaACobrar ? $colunasACobrar : $colunas,
        'rows' => $results,
        'empty' => $naAbaACobrar ? $vazioACobrar : $vazio,
        'caption' => $naAbaACobrar ? 'OS e vendas a cobrar' : 'Cobranças',
    ]) ?>

    <?= component('pagination', $paginacao) ?>
</div>

<form id="form-acao-cobranca" method="post" action="<?= e(site_url('cobrancas/cobrancas')) ?>" hidden>
    <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
</form>

<?php if ($pode['editar']) { ?>
    <form id="form-confirmar-pagamento" method="post" action="<?= e(site_url('cobrancas/confirmarPagamento') . $query) ?>" hidden>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="id" value="" data-modal-de="confirmar-pagamento" data-modal-valor="id">
    </form>
    <?= component('modal', [
        'id' => 'confirmar-pagamento',
        'title' => 'Confirmar pagamento?',
        'size' => 'sm',
        'body' => [
            'A cobrança ',
            new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'),
            ' será marcada como paga no gateway.',
        ],
        'footer' => [
            component('button', ['label' => 'Voltar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Confirmar', 'icon' => 'circle-check', 'type' => 'submit', 'attrs' => ['form' => 'form-confirmar-pagamento', 'data-rotulo-carregando' => 'Confirmando…']]),
        ],
    ]) ?>

    <form id="form-cancelar-cobranca" method="post" action="<?= e(site_url('cobrancas/cancelar') . $query) ?>" hidden>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="id" value="" data-modal-de="cancelar-cobranca" data-modal-valor="id">
    </form>
    <?= component('modal-confirm', [
        'id' => 'cancelar-cobranca',
        'title' => 'Cancelar cobrança?',
        'message' => [
            'A cobrança ',
            new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'),
            ' será cancelada no gateway e o cliente não poderá mais pagá-la.',
        ],
        'confirm_label' => 'Cancelar cobrança',
        'cancel_label' => 'Voltar',
        'confirm_attrs' => ['form' => 'form-cancelar-cobranca'],
    ]) ?>
<?php } ?>

<?php if ($pode['excluir']) { ?>
    <form id="form-excluir-cobranca" method="post" action="<?= e(site_url('cobrancas/excluir') . $query) ?>" hidden>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="id" value="" data-modal-de="excluir-cobranca" data-modal-valor="id">
    </form>
    <?= component('modal-confirm', [
        'id' => 'excluir-cobranca',
        'title' => 'Excluir cobrança?',
        'message' => [
            'A cobrança ',
            new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'),
            ' será cancelada no gateway e removida do Map-OS. Essa ação não pode ser desfeita.',
        ],
        'confirm_label' => 'Excluir',
        'confirm_attrs' => ['form' => 'form-excluir-cobranca'],
    ]) ?>
<?php } ?>
