<?php
/**
 * Listagem de ordens de serviço (#2842), no padrão das listagens da v5 (#2852,
 * ver views/clientes/clientes.php): filtros em GET, data-table que vira
 * cartões abaixo de 640px, empty-state para "nada cadastrado" e "nada
 * encontrado", paginação que mantém os filtros, "Nova OS" na topbar e exclusão
 * com um modal-confirm só, preenchido pelo gatilho da linha (data-valor-*).
 *
 * Do fork: filtros por nº do chamado e projeto, selo de tipo de serviço e de
 * projeto, troca rápida de status (modal), WhatsApp e impressões na linha,
 * "copiar para outro cliente/CNPJ" (modal) e atalhos para a Central de
 * Atendimento, Agenda e SLA. O módulo os/lista liga a troca de status.
 *
 * @var list<object>          $results
 * @var array<string, string> $filtros
 * @var int                   $total
 * @var bool                  $status_ocultos  Sem filtro, só os status marcados em Configurações aparecem
 * @var bool                  $controle_editos OS faturada/cancelada continua editável
 * @var array                 $paginacao
 * @var array{adicionar: bool, editar: bool, excluir: bool, ver: bool, duplicar: bool, nfe: bool, central: bool} $pode
 * @var list<object>          $projetosFiltro       Projetos (obras) do filtro
 * @var array<int, object>    $vinculosPorOs        os_id => vínculo com projeto/etapa
 * @var list<string>          $statusRapidos        Status da troca rápida (vazio sem eOs)
 * @var string                $texto_de_notificacao Modelo do WhatsApp (configuração notifica_whats)
 */
$this->load->helper('tipo_servico');
$temFiltro = $filtros !== [];
$statusTerminais = ['Finalizado', 'Faturado', 'Cancelado', 'Não Realizado'];

$colunas = [
    ['label' => 'Nº', 'align' => 'right', 'nowrap' => true, 'render' => function ($o) use ($vinculosPorOs) {
        $partes = [(string) $o->idOs];
        $vinculo = $vinculosPorOs[(int) $o->idOs] ?? null;
        if ($vinculo) {
            $partes[] = component('badge', ['label' => 'Projeto', 'size' => 'sm', 'attrs' => ['title' => $vinculo->obra_nome . ($vinculo->etapa_nome ? ' › ' . $vinculo->etapa_nome : '')]]);
        }
        if (! empty($o->tipo_servico) && tipo_servico_valido($o->tipo_servico)) {
            $partes[] = component('badge', ['label' => tipo_servico_rotulo($o->tipo_servico), 'size' => 'sm', 'attrs' => ['title' => 'Tipo de serviço']]);
        }

        return $partes;
    }],
    ['label' => 'Chamado', 'nowrap' => true, 'hide_until' => 'xl', 'render' => fn ($o) => ! empty($o->chamado_id) ? (string) $o->chamado_id : '-'],
    ['label' => 'Cliente', 'class' => 'min-w-40', 'render' => fn ($o) => $o->nomeCliente !== null
        ? component('link', ['label' => $o->nomeCliente, 'href' => site_url('clientes/visualizar/' . $o->clientes_id), 'class' => 'font-medium'])
        : 'Cliente removido'],
    // A descrição pode ter HTML (vinha do editor); aqui só um resumo em texto.
    ['label' => 'Equipamento', 'hide_until' => 'lg', 'class' => 'max-w-64', 'render' => fn ($o) => osTextoCurto($o->descricaoProduto, 60)],
    ['key' => 'responsavel', 'label' => 'Responsável', 'nowrap' => true, 'hide_until' => '2xl'],
    ['label' => 'Entrada', 'align' => 'right', 'nowrap' => true, 'hide_until' => 'xl', 'render' => fn ($o) => dataBr($o->dataInicial)],
    ['label' => 'Entrega', 'align' => 'right', 'nowrap' => true, 'hide_until' => 'xl', 'render' => fn ($o) => dataBr($o->dataFinal)],
    ['label' => 'Garantia', 'nowrap' => true, 'hide_until' => '2xl', 'render' => function ($o) {
        if (! isset($o->garantia) || ! is_numeric($o->garantia)) {
            return '-';
        }
        if ((int) $o->garantia <= 0) {
            return 'Sem garantia';
        }
        $ate = osVencimentoGarantia($o->dataFinal, $o->garantia, $o->status);

        return $ate === null
            ? (int) $o->garantia . ' dias'
            : component('pill-status', ['label' => 'Até ' . dataBr($ate), 'variant' => $ate >= date('Y-m-d') ? 'success' : 'danger', 'dot' => false]);
    }],
    ['label' => 'Status', 'nowrap' => true, 'render' => function ($o) use ($statusRapidos, $statusTerminais) {
        $pill = component('pill-status', osStatusPillOs($o->status));
        // Troca rápida: só os status de fluxo (os que mexem em estoque ou faturamento
        // continuam só pela tela da OS).
        if ($statusRapidos === [] || in_array($o->status, $statusTerminais, true)) {
            return $pill;
        }

        // O selo continua visível (é o que diz o status); o lápis é só o atalho para trocá-lo.
        return [$pill, component('button', [
            'label' => 'Alterar o status da OS ' . $o->idOs . ' (agora ' . $o->status . ')',
            'icon' => 'pencil',
            'icon_only' => true,
            'variant' => 'ghost',
            'size' => 'sm',
            'attrs' => ['data-modal-abrir' => 'status-rapido', 'data-valor-id' => (string) $o->idOs, 'data-valor-numero' => (string) $o->idOs, 'data-valor-atual' => (string) $o->status],
        ])];
    }],
];
if ($pode['editar']) {
    $colunas[] = ['label' => 'Total', 'align' => 'right', 'nowrap' => true, 'render' => function ($o) {
        $bruto = (float) $o->totalProdutos + (float) $o->totalServicos;
        $texto = [dinheiro($o->total)];
        if ((float) $o->valor_desconto > 0 && (float) $o->desconto > 0) {
            $texto[] = component('badge', ['label' => 'de ' . dinheiro($bruto), 'size' => 'sm']);
        }
        if ((int) $o->faturado === 1) {
            $texto[] = component('badge', ['label' => 'faturado', 'size' => 'sm']);
        }

        return $texto;
    }];
}
$colunas[] = ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'fixa' => true, 'render' => function ($o) use ($pode, $controle_editos, $texto_de_notificacao) {
    $numero = 'OS ' . $o->idOs;
    $editavel = osEditavel($o, $pode['editar'], $controle_editos);
    $acoes = [];
    if ($pode['ver']) {
        $acoes[] = component('button', ['label' => 'Ver ' . $numero, 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os/visualizar/' . $o->idOs)]);
    }
    if ($editavel) {
        $acoes[] = component('button', ['label' => 'Editar ' . $numero, 'icon' => 'pencil', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os/editar/' . $o->idOs)]);
    }
    if ($pode['ver']) {
        // WhatsApp com o mesmo texto do botão da tela da OS.
        $telefone = osTelefoneWhatsApp($o->celular_cliente ?? null);
        if ($telefone !== null && trim((string) $texto_de_notificacao) !== '') {
            $texto = osTextoWhatsApp($texto_de_notificacao, [
                '{CLIENTE_NOME}' => (string) $o->nomeCliente,
                '{NUMERO_OS}' => (string) $o->idOs,
                '{STATUS_OS}' => (string) $o->status,
                '{VALOR_OS}' => dinheiro($o->total),
                '{DESCRI_PRODUTOS}' => (string) $o->descricaoProduto,
                '{DATA_FINAL}' => dataBr($o->dataFinal),
                '{DATA_INICIAL}' => dataBr($o->dataInicial),
            ]);
            $acoes[] = component('button', ['label' => 'WhatsApp da ' . $numero, 'icon' => 'message-circle', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => 'https://wa.me/' . $telefone . '?text=' . rawurlencode($texto), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]);
        }
        $acoes[] = component('button', ['label' => 'Imprimir A4 da ' . $numero, 'icon' => 'printer', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os/imprimir/' . $o->idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]);
        $acoes[] = component('button', ['label' => 'Imprimir cupom não fiscal da ' . $numero, 'icon' => 'receipt', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os/imprimirTermica/' . $o->idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]);
    }
    if ($pode['duplicar']) {
        $acoes[] = component('button', ['label' => 'Copiar ' . $numero . ' para outro cliente ou CNPJ', 'icon' => 'copy', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'duplicar-os', 'data-valor-id' => (string) $o->idOs, 'data-valor-numero' => (string) $o->idOs]]);
    }
    if ($pode['nfe'] && in_array($o->status, ['Finalizado', 'Faturado', 'Aprovado'], true)) {
        $acoes[] = component('button', ['label' => 'Notas fiscais da ' . $numero . ' (emitir NFS-e e NF-e)', 'icon' => 'file-text', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os/visualizar/' . $o->idOs . '?aba=notas')]);
    }
    // Como na v4: excluir exige dOs e uma OS que ainda pode ser editada.
    if ($pode['excluir'] && $editavel) {
        $acoes[] = component('button', ['label' => 'Excluir ' . $numero, 'icon' => 'trash-2', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'class' => 'hover:text-danger-ink', 'attrs' => [
            'data-modal-abrir' => 'excluir-os',
            'data-valor-id' => (string) $o->idOs,
            'data-valor-numero' => (string) $o->idOs,
            'data-valor-cliente' => (string) ($o->nomeCliente ?? 'cliente removido'),
        ]]);
    }

    return $acoes;
}];

$vazio = $temFiltro
    ? component('empty-state', [
        'title' => 'Nenhuma OS encontrada',
        'message' => 'Nada corresponde aos filtros. Confira a busca ou limpe os filtros.',
        'icon' => 'search-x',
        'action' => component('button', ['label' => 'Limpar filtros', 'variant' => 'outline', 'href' => site_url('os')]),
        'class' => 'border-0',
    ])
    : component('empty-state', [
        'title' => $status_ocultos ? 'Nenhuma OS nos status exibidos' : 'Nenhuma OS cadastrada',
        'message' => $status_ocultos
            ? 'A listagem mostra só os status marcados em Configurações. Filtre por outro status para ver as demais.'
            : 'As ordens de serviço cadastradas aparecem aqui.',
        'icon' => 'file-text',
        'action' => $pode['adicionar'] ? component('button', ['label' => 'Cadastrar OS', 'icon' => 'plus', 'variant' => 'outline', 'href' => site_url('os/adicionar')]) : null,
        'class' => 'border-0',
    ]);

$resumo = ($total === 1 ? '1 ordem de serviço' : number_format($total, 0, ',', '.') . ' ordens de serviço')
    . ($temFiltro ? ($total === 1 ? ' encontrada' : ' encontradas') . ' com os filtros' : '')
    . ($status_ocultos ? ' nos status marcados em Configurações' : '');

$opcoesProjeto = [];
foreach ($projetosFiltro as $projeto) {
    $opcoesProjeto[(string) (int) $projeto->idObra] = (string) $projeto->nome;
}
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('os/lista') ?>>
    <header class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="font-display text-heading-xl text-text">Ordens de serviço</h1>
            <p class="text-caption text-muted" aria-live="polite"><?= e($resumo) ?></p>
        </div>
        <?php if ($pode['adicionar'] || $pode['central']) { ?>
            <div class="flex flex-wrap gap-2">
                <?php if ($pode['central']) { ?>
                    <?= component('button', ['label' => 'Central de atendimento', 'icon' => 'users', 'variant' => 'outline', 'href' => site_url('os/atribuir')]) ?>
                <?php } ?>
                <?php if ($pode['adicionar']) { ?>
                    <?= component('button', ['label' => 'Agenda', 'icon' => 'history', 'variant' => 'ghost', 'href' => site_url('agenda'), 'attrs' => ['title' => 'Agenda da equipe']]) ?>
                    <?= component('button', ['label' => 'SLA', 'icon' => 'shield-check', 'variant' => 'ghost', 'href' => site_url('sla'), 'attrs' => ['title' => 'Painel de SLA']]) ?>
                <?php } ?>
            </div>
        <?php } ?>
    </header>

    <form method="get" action="<?= e(site_url('os')) ?>" role="search" aria-label="Filtrar ordens de serviço" class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_9rem_11rem_11rem_9rem_9rem_auto]">
        <?= component('input', [
            'name' => 'pesquisa',
            'label' => 'Buscar',
            'type' => 'search',
            'value' => $filtros['pesquisa'] ?? null,
            'placeholder' => 'Nº, cliente, documento ou equipamento',
            'attrs' => ['maxlength' => 100],
        ]) ?>
        <?= component('input', [
            'name' => 'chamado',
            'label' => 'Chamado',
            'value' => $filtros['chamado'] ?? null,
            'placeholder' => 'Nº do chamado',
            'attrs' => ['maxlength' => 100],
        ]) ?>
        <?= component('select', [
            'name' => 'status',
            'label' => 'Status',
            'placeholder' => 'Todos',
            'options' => ['andamento' => 'Em andamento (todos)', 'orcamento' => 'Orçamento e negociação'] + array_combine([...array_keys(OS_STATUS_VARIANTES), ...array_keys(OS_STATUS_FORK)], [...array_keys(OS_STATUS_VARIANTES), ...array_keys(OS_STATUS_FORK)]),
            'selected' => $filtros['status'] ?? null,
        ]) ?>
        <?= component('select', [
            'name' => 'obra_id',
            'label' => 'Projeto',
            'placeholder' => 'Todos',
            'options' => $opcoesProjeto,
            'selected' => $filtros['obra_id'] ?? null,
        ]) ?>
        <?= component('input', [
            'name' => 'de',
            'label' => 'Entrada a partir de',
            'type' => 'date',
            'value' => $filtros['de'] ?? null,
        ]) ?>
        <?= component('input', [
            'name' => 'ate',
            'label' => 'Entrega até',
            'type' => 'date',
            'value' => $filtros['ate'] ?? null,
        ]) ?>
        <div class="flex gap-2">
            <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'outline', 'type' => 'submit']) ?>
            <?php if ($temFiltro) { ?>
                <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url('os')]) ?>
            <?php } ?>
        </div>
    </form>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $results,
        'empty' => $vazio,
        'caption' => 'Ordens de serviço',
    ]) ?>

    <?= component('pagination', $paginacao) ?>
</div>

<?php if ($pode['excluir']) { ?>
    <form id="form-excluir-os" method="post" action="<?= e(site_url('os/excluir') . listagemQuery($filtros)) ?>" hidden>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="id" value="" data-modal-de="excluir-os" data-modal-valor="id">
    </form>
    <?= component('modal-confirm', [
        'id' => 'excluir-os',
        'title' => 'Excluir OS?',
        // Nº e cliente entram pelo modal.js (textContent) a partir do
        // data-valor-* do botão da linha; aqui só os marcadores vazios.
        'message' => [
            'A OS ',
            new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="numero"></strong>'),
            ' de ',
            new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="cliente"></strong>'),
            ' será removida com os produtos, serviços, anexos e anotações. O estoque dos produtos volta e a fatura, se houver, é excluída. Essa ação não pode ser desfeita.',
        ],
        'confirm_label' => 'Excluir',
        'confirm_attrs' => ['form' => 'form-excluir-os'],
    ]) ?>
<?php } ?>

<?php if ($pode['duplicar']) { ?>
    <?php /* Copiar a OS para outro cliente/CNPJ (os/duplicar): cliente de destino pelo autocomplete. */ ?>
    <form id="form-duplicar-os" method="post" action="<?= e(site_url('os/duplicar')) ?>" novalidate hidden>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="idOs" value="" data-modal-de="duplicar-os" data-modal-valor="id">
    </form>
    <?= component('modal', [
        'id' => 'duplicar-os',
        'title' => 'Copiar OS para outro cliente ou CNPJ',
        'body' => [
            new HtmlSeguro('<p class="text-body-md text-text">A OS <strong class="font-semibold" data-modal-valor="numero"></strong> é copiada com os itens como rascunho (Orçamento), sem estoque, assinaturas, cobranças nem notas fiscais.</p>'),
            new HtmlSeguro('<div class="relative mt-4" data-autocomplete="' . e(site_url('os/autoCompleteCliente')) . '" data-autocomplete-alvo="duplicar-cliente-id">'),
            component('input', ['name' => 'cliente', 'id' => 'duplicar-cliente', 'label' => 'Cliente de destino', 'required' => true, 'autocomplete' => 'off', 'placeholder' => 'Nome, documento ou telefone', 'attrs' => ['form' => 'form-duplicar-os', 'data-msg-vazio' => 'Escolha o cliente de destino.', 'data-msg-invalido' => 'Escolha um cliente da lista.']]),
            new HtmlSeguro('<input type="hidden" id="duplicar-cliente-id" name="clientes_id" value="" form="form-duplicar-os"></div>'),
        ],
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Copiar OS', 'icon' => 'copy', 'type' => 'submit', 'attrs' => ['form' => 'form-duplicar-os']]),
        ],
    ]) ?>
<?php } ?>

<?php if ($statusRapidos !== []) { ?>
    <?php /* Troca rápida de status (os/alterarStatusAction): o módulo os/lista envia sem recarregar a página. */ ?>
    <form id="form-status-rapido" method="post" action="<?= e(site_url('os/alterarStatusAction')) ?>" novalidate hidden data-os-status-rapido>
        <input type="hidden" name="os_id" value="" data-modal-de="status-rapido" data-modal-valor="id">
    </form>
    <?= component('modal', [
        'id' => 'status-rapido',
        'title' => 'Alterar o status da OS',
        'size' => 'sm',
        'body' => [
            new HtmlSeguro('<p class="text-body-md text-text">OS <strong class="font-semibold" data-modal-valor="numero"></strong>, agora em <strong class="font-semibold" data-modal-valor="atual"></strong>. Cancelar, finalizar ou faturar continuam pela tela da OS.</p>'),
            new HtmlSeguro('<div class="mt-4">'),
            component('select', ['name' => 'status', 'id' => 'status-rapido-novo', 'label' => 'Novo status', 'options' => array_combine($statusRapidos, $statusRapidos), 'placeholder' => 'Escolha', 'required' => true, 'attrs' => ['form' => 'form-status-rapido']]),
            new HtmlSeguro('</div><p class="mt-3 text-caption text-danger-ink" data-os-status-erro role="alert" hidden></p>'),
        ],
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Alterar status', 'icon' => 'check', 'type' => 'submit', 'attrs' => ['form' => 'form-status-rapido', 'data-rotulo-carregando' => 'Alterando…']]),
        ],
    ]) ?>
<?php } ?>
