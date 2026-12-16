<?php
/**
 * Notas fiscais (NF-e, NFS-e, NFC-e): listagem com filtros na URL, XML,
 * DANFE/DANFSe, cancelamento, retransmissão e substituição de NFS-e.
 * As ações (modais) rodam em assets/js/modules/nfe/acoes.js.
 *
 * @var list<object>          $results
 * @var array<string, mixed>  $filtros
 * @var array<string, int>    $contagemTipos
 * @var int                   $total
 * @var array                 $paginacao
 * @var object|null           $configNfe
 * @var array{configurar: bool, emitir: bool, cancelar: bool} $pode
 */
$filtros = array_filter($filtros ?? [], static fn ($v) => (string) $v !== '');
$contagemTipos = $contagemTipos ?? [];
$tipoAtual = $filtros['tipo'] ?? '';
$temFiltro = $filtros !== [];
$semTipo = array_diff_key($filtros, ['tipo' => 1]);
$urlTipo = static function (string $tipo) use ($semTipo): string {
    $params = $tipo === '' ? $semTipo : $semTipo + ['tipo' => $tipo];

    return site_url('nfe/gerenciar') . ($params ? '?' . http_build_query($params) : '');
};
$abas = [];
foreach ([
    '' => ['Todas', array_sum($contagemTipos)],
    'nfe' => ['NF-e', $contagemTipos['nfe'] ?? 0],
    'nfse' => ['NFS-e', $contagemTipos['nfse'] ?? 0],
    'nfce' => ['NFC-e', $contagemTipos['nfce'] ?? 0],
] as $valor => [$rotulo, $quantidade]) {
    if ($valor === 'nfce' && (int) $quantidade === 0 && $tipoAtual !== 'nfce') {
        continue;
    }
    $abas[] = ['label' => $rotulo, 'url' => $urlTipo((string) $valor), 'active' => $tipoAtual === (string) $valor, 'count' => (int) $quantidade];
}

$statusVariante = static fn (string $status): string => match ($status) {
    'autorizada' => 'success',
    'rejeitada', 'cancelada', 'erro' => 'danger',
    'substituida' => 'info',
    default => 'warning',
};
$rotuloDocumento = static fn (object $nota): string => $nota->tipo === 'nfe' ? 'DANFE' : 'DANFSe';

$colunas = [
    ['label' => 'Nº / Série', 'nowrap' => true, 'render' => static fn ($n) => $n->numero . ' / ' . $n->serie],
    ['label' => 'Tipo', 'nowrap' => true, 'render' => static function ($n) {
        $rotulo = ['nfe' => 'NF-e', 'nfce' => 'NFC-e'][$n->tipo] ?? 'NFS-e';

        return $n->ambiente == 2
            ? [$rotulo . ' ', component('pill-status', ['label' => 'Homolog.', 'variant' => 'warning', 'dot' => false])]
            : $rotulo;
    }],
    ['label' => 'Origem', 'nowrap' => true, 'render' => static function ($n) {
        if ($n->tipo !== 'nfse' && ! empty($n->vendas_id)) {
            return component('link', ['label' => 'Venda ' . (int) $n->vendas_id, 'href' => site_url('vendas/visualizar/' . (int) $n->vendas_id)]);
        }

        return component('link', ['label' => 'OS ' . (int) $n->os_id, 'href' => site_url('os/visualizar/' . (int) $n->os_id)]);
    }],
    ['label' => 'Cliente', 'class' => 'min-w-36', 'render' => static fn ($n) => (string) $n->nomeCliente],
    ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($n) => 'R$ ' . number_format((float) $n->valor_total, 2, ',', '.')],
    ['label' => 'Emissão', 'nowrap' => true, 'hide_until' => 'lg', 'render' => static fn ($n) => $n->data_emissao ? date('d/m/Y H:i', strtotime($n->data_emissao)) : '-'],
    ['label' => 'Status', 'nowrap' => true, 'render' => static fn ($n) => component('pill-status', ['label' => ucfirst((string) $n->status), 'variant' => $statusVariante((string) $n->status)])],
    ['label' => 'Retorno', 'class' => 'min-w-40 max-w-64 text-caption text-muted', 'hide_until' => 'xl', 'render' => static fn ($n) => mb_substr((string) $n->motivo, 0, 160)],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => function ($n) use ($pode, $rotuloDocumento) {
        $acoes = [];
        $icone = static fn (string $rotulo, string $icone, array $extra = []) => component('button', array_merge(['label' => $rotulo, 'icon' => $icone, 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm'], $extra));

        if ($n->status === 'autorizada' || $n->status === 'cancelada') {
            $acoes[] = $icone('Baixar XML da nota ' . $n->numero, 'download', ['href' => site_url('nfe/xml/' . $n->idNota)]);
            if ($n->status === 'autorizada') {
                $acoes[] = $icone('Imprimir ' . $rotuloDocumento($n) . ' da nota ' . $n->numero, 'printer', ['href' => site_url('nfe/danfe/' . $n->idNota), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]);
                if ($n->tipo === 'nfse' && $pode['emitir']) {
                    $acoes[] = $icone('Substituir NFS-e ' . $n->numero, 'copy', ['attrs' => ['data-modal-abrir' => 'modal-substituir-nota', 'data-valor-nota' => (string) $n->idNota, 'data-valor-numero' => 'nº ' . $n->numero]]);
                }
                if ($pode['cancelar']) {
                    $acoes[] = $icone('Cancelar nota ' . $n->numero, 'x', ['class' => 'hover:text-danger-ink', 'attrs' => ['data-modal-abrir' => 'modal-cancelar-nota', 'data-valor-nota' => (string) $n->idNota, 'data-valor-numero' => 'nº ' . $n->numero]]);
                }
            }
        } elseif (in_array($n->status, ['rejeitada', 'erro'], true)) {
            // Editar a origem (OS ou venda) para corrigir os dados.
            $editar = ($n->tipo === 'nfe' && ! empty($n->vendas_id))
                ? site_url('vendas/editar/' . $n->vendas_id)
                : site_url('os/editar/' . $n->os_id);
            $acoes[] = $icone('Editar a origem para corrigir os dados', 'pencil', ['href' => $editar]);

            // Retransmitir mantém o mesmo número.
            if ($pode['emitir']) {
                if ($n->tipo === 'nfse') {
                    $endpoint = site_url('nfe/emitirNfse/' . $n->os_id);
                } elseif (! empty($n->os_id)) {
                    $endpoint = site_url('nfe/emitirNfeOs/' . $n->os_id);
                } else {
                    $endpoint = site_url('nfe/emitirNfe/' . $n->vendas_id);
                }
                $acoes[] = $icone('Retransmitir (mantém o nº ' . $n->numero . ')', 'upload', ['attrs' => ['data-modal-abrir' => 'modal-retransmitir', 'data-valor-endpoint' => $endpoint, 'data-valor-numero' => 'nº ' . $n->numero]]);
            }
        }

        return $acoes;
    }],
];

$vazio = $temFiltro
    ? component('empty-state', [
        'title' => 'Nenhuma nota encontrada',
        'message' => 'Nada corresponde aos filtros. Confira a busca ou limpe os filtros.',
        'icon' => 'search-x',
        'action' => component('button', ['label' => 'Limpar filtros', 'variant' => 'outline', 'href' => site_url('nfe/gerenciar')]),
        'class' => 'border-0',
    ])
    : component('empty-state', [
        'title' => 'Nenhuma nota fiscal encontrada',
        'message' => 'As notas emitidas a partir de uma OS ou venda aparecerão aqui.',
        'icon' => 'receipt',
        'class' => 'border-0',
    ]);

$estaticoRetorno = static fn (string $id) => new HtmlSeguro('<div id="' . $id . '" class="mt-3 flex flex-col gap-2" role="status" aria-live="polite" data-nfe-retorno></div>');
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Notas fiscais</h1>
            <p class="text-caption text-muted" aria-live="polite">
                Acompanhe NF-e e NFS-e emitidas, baixe XML, imprima e corrija notas rejeitadas.
                <?= e(($total === 1 ? '1 nota' : number_format((int) $total, 0, ',', '.') . ' notas') . ($temFiltro ? ($total === 1 ? ' encontrada' : ' encontradas') . ' com os filtros' : '')) ?>
            </p>
        </div>
        <?php if ($pode['configurar']) { ?>
            <?= component('button', ['label' => 'Configurações fiscais', 'icon' => 'settings', 'variant' => 'outline', 'href' => site_url('nfe/configuracoes')]) ?>
        <?php } ?>
    </header>

    <?php if (isset($configNfe) && (int) $configNfe->ambiente === 2) { ?>
        <?= component('alert', ['variant' => 'warning', 'title' => 'Ambiente de homologação', 'message' => 'As notas emitidas são apenas de teste e não têm valor fiscal. Mude para produção em Configurações fiscais quando estiver pronto.']) ?>
    <?php } ?>

    <?= component('tabs', ['items' => $abas, 'label' => 'Tipo de nota']) ?>

    <form method="get" action="<?= e(site_url('nfe/gerenciar')) ?>" id="nfe-filtros" role="search" aria-label="Filtrar notas fiscais" <?= js_module('nfe/filtros') ?> class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_11rem_10rem_10rem_auto]">
        <?php if ($tipoAtual !== '') { ?>
            <input type="hidden" name="tipo" value="<?= e($tipoAtual) ?>">
        <?php } ?>
        <?= component('input', ['name' => 'q', 'label' => 'Buscar', 'type' => 'search', 'value' => $filtros['q'] ?? null, 'placeholder' => 'Nº da nota, cliente, OS ou venda', 'autocomplete' => 'off', 'attrs' => ['maxlength' => 80]]) ?>
        <?= component('select', [
            'name' => 'status',
            'label' => 'Status',
            'placeholder' => 'Todos os status',
            'options' => array_combine(['autorizada', 'rejeitada', 'cancelada', 'substituida', 'erro', 'pendente'], ['Autorizada', 'Rejeitada', 'Cancelada', 'Substituída', 'Erro', 'Pendente']),
            'selected' => $filtros['status'] ?? null,
        ]) ?>
        <?= component('input', ['name' => 'de', 'label' => 'Emissão de', 'type' => 'date', 'value' => $filtros['de'] ?? null]) ?>
        <?= component('input', ['name' => 'ate', 'label' => 'Até', 'type' => 'date', 'value' => $filtros['ate'] ?? null]) ?>
        <div class="flex gap-2">
            <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'outline', 'type' => 'submit']) ?>
            <?php if ($temFiltro) { ?>
                <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url('nfe/gerenciar')]) ?>
            <?php } ?>
        </div>
    </form>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $results,
        'empty' => $vazio,
        'caption' => 'Notas fiscais',
    ]) ?>

    <?= component('pagination', $paginacao) ?>
</div>

<?php if ($pode['cancelar'] || $pode['emitir']) { ?>
    <div <?= js_module('nfe/acoes') ?> data-url-cancelar="<?= e(site_url('nfe/cancelar')) ?>" data-url-substituir="<?= e(site_url('nfe/substituirNfse')) ?>">
        <?php if ($pode['cancelar']) { ?>
            <?= component('modal', [
                'id' => 'modal-cancelar-nota',
                'title' => 'Cancelar nota fiscal',
                'body' => [
                    new HtmlSeguro('<input type="hidden" value="" data-modal-valor="nota" data-nfe-campo="nota">'),
                    new HtmlSeguro('<p class="mb-3 text-body-md text-text">Cancelar a nota <strong class="font-semibold" data-modal-valor="numero"></strong>? Esta ação é registrada na SEFAZ/Sefin e não pode ser desfeita.</p>'),
                    component('textarea', ['name' => 'justificativa', 'id' => 'justificativa', 'label' => 'Justificativa (mínimo 15 caracteres)', 'rows' => 3, 'attrs' => ['maxlength' => 255, 'data-nfe-campo' => 'justificativa']]),
                    $estaticoRetorno('cancelarRetorno'),
                ],
                'footer' => [
                    component('button', ['label' => 'Fechar', 'variant' => 'outline', 'attrs' => ['data-modal-fechar' => true]]),
                    component('button', ['label' => 'Cancelar nota', 'variant' => 'danger', 'attrs' => ['data-nfe-confirmar' => 'cancelar']]),
                ],
            ]) ?>
        <?php } ?>

        <?php if ($pode['emitir']) { ?>
            <?= component('modal', [
                'id' => 'modal-retransmitir',
                'title' => 'Retransmitir nota fiscal',
                'body' => [
                    new HtmlSeguro('<input type="hidden" value="" data-modal-valor="endpoint" data-nfe-campo="endpoint">'),
                    new HtmlSeguro('<p class="text-body-md text-text">Retransmitir a nota <strong class="font-semibold" data-modal-valor="numero"></strong>? O <strong class="font-semibold">mesmo número</strong> será reaproveitado. Corrija os dados na origem (OS ou venda) antes, se necessário.</p>'),
                    $estaticoRetorno('retransmitirRetorno'),
                    new HtmlSeguro('<p class="mt-3 hidden" data-nfe-danfe><a href="#" target="_blank" rel="noopener" class="font-medium text-primary-strong underline">Imprimir a nota retransmitida</a></p>'),
                ],
                'footer' => [
                    component('button', ['label' => 'Fechar', 'variant' => 'outline', 'attrs' => ['data-modal-fechar' => true]]),
                    component('button', ['label' => 'Retransmitir', 'icon' => 'upload', 'attrs' => ['data-nfe-confirmar' => 'retransmitir']]),
                ],
            ]) ?>

            <?= component('modal', [
                'id' => 'modal-substituir-nota',
                'title' => 'Substituir NFS-e',
                'body' => [
                    new HtmlSeguro('<input type="hidden" value="" data-modal-valor="nota" data-nfe-campo="nota">'),
                    new HtmlSeguro('<p class="mb-3 text-body-md text-text">Substituir a NFS-e <strong class="font-semibold" data-modal-valor="numero"></strong> por uma <strong class="font-semibold">nova</strong> NFS-e (com os dados atuais da OS). A original ficará marcada como substituída.</p>'),
                    new HtmlSeguro('<div class="flex flex-col gap-4">'),
                    component('select', [
                        'name' => 'substituirMotivo',
                        'id' => 'substituirMotivo',
                        'label' => 'Motivo da substituição',
                        'options' => [
                            '99' => '99 - Outros (descreva abaixo)',
                            '1' => '01 - Desenquadramento de NFS-e do Simples Nacional',
                            '2' => '02 - Enquadramento de NFS-e no Simples Nacional',
                            '3' => '03 - Inclusão retroativa de imunidade/isenção',
                            '4' => '04 - Exclusão retroativa de imunidade/isenção',
                            '5' => '05 - Rejeição da NFS-e pelo tomador/intermediário',
                        ],
                        'selected' => '99',
                        'attrs' => ['data-nfe-campo' => 'motivo'],
                    ]),
                    component('textarea', ['name' => 'substituirDescricao', 'id' => 'substituirDescricao', 'label' => 'Descrição do motivo (mín. 15 caracteres para "Outros")', 'rows' => 2, 'placeholder' => 'Ex.: correção de valor/descrição do serviço', 'attrs' => ['maxlength' => 255, 'data-nfe-campo' => 'descricao']]),
                    new HtmlSeguro('</div>'),
                    $estaticoRetorno('substituirRetorno'),
                ],
                'footer' => [
                    component('button', ['label' => 'Fechar', 'variant' => 'outline', 'attrs' => ['data-modal-fechar' => true]]),
                    component('button', ['label' => 'Substituir', 'icon' => 'copy', 'attrs' => ['data-nfe-confirmar' => 'substituir']]),
                ],
            ]) ?>
        <?php } ?>
    </div>
<?php } ?>
