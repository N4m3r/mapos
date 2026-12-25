<?php
/**
 * Painel de cobrança dos chamados (OS).
 *
 * Dados: $itens, $kpis, $emAberto, $pontosStatus, $topClientes, $filtro, $disponivel.
 * Filtros por GET; ações em lote por POST com CSRF; JS em chamadoscobranca/painel.
 * Os gráficos são barras SVG feitas aqui com os tokens (acompanham o modo escuro).
 */
$perm = function ($p) {
    return $this->permission->checkPermission($this->session->userdata('permissao'), $p);
};
$brl = static fn ($v) => Chamado_cobranca::moeda($v);
$data = static fn ($d) => ! empty($d) && strpos((string) $d, '0000') !== 0 ? date('d/m/Y', strtotime($d)) : '—';
$selecionados = Chamado_cobranca::filtro((array) $filtro['status']);
$podeAprovar = $perm('vOs');
$podeCobranca = $perm('eCobranca');
$chips = Chamado_cobranca::STATUS;
$variante = ['alerta' => 'warning', 'info' => 'info', 'perigo' => 'danger', 'sucesso' => 'success', 'neutro' => 'neutral'];
$acento = ['alerta' => 'warning', 'info' => 'info', 'perigo' => 'warning', 'sucesso' => 'success', 'neutro' => 'neutral'];
$varianteDe = static fn ($status) => $variante[Chamado_cobranca::classe($status)] ?? 'neutral';
$tokenName = $this->security->get_csrf_token_name();
$tokenHash = $this->security->get_csrf_hash();
$temFiltro = $filtro['busca'] !== '' || $filtro['chamado'] !== '' || $selecionados !== [];

/** Lista de barras horizontais em SVG: pontos [['rotulo' => , 'valor' => ], ...]. */
$barras = static function (array $pontos) use ($brl) {
    $max = 0.0;
    foreach ($pontos as $p) {
        $max = max($max, (float) ($p['valor'] ?? 0));
    }
    $html = '<ul class="flex flex-col gap-2">';
    foreach ($pontos as $p) {
        $v = (float) ($p['valor'] ?? 0);
        $pct = $max > 0 ? round($v / $max * 100, 1) : 0;
        $html .= '<li class="flex flex-col gap-1"><span class="flex justify-between gap-2 text-caption text-text"><span>' . e((string) ($p['rotulo'] ?? '')) . '</span><span class="tabular-nums">' . e($brl($v)) . '</span></span>'
            . '<svg class="h-2 w-full" viewBox="0 0 100 8" preserveAspectRatio="none" role="img" aria-label="' . e(($p['rotulo'] ?? '') . ': ' . $brl($v)) . '"><rect width="100" height="8" rx="2" class="fill-surface-subtle"/><rect width="' . $pct . '" height="8" rx="2" class="fill-info"/></svg></li>';
    }

    return new HtmlSeguro($html . '</ul>');
};

$colunas = [
    ['label' => 'Selecionar', 'class' => 'w-10', 'render' => function ($i) {
        if (! in_array($i['tipo'], ['os', 'cob'], true)) {
            return '';
        }

        return component('checkbox', ['name' => 'selecionados[]', 'id' => 'sel-' . md5($i['chave']), 'value' => (string) $i['chave'], 'label' => 'Selecionar ' . ($i['tipo'] === 'cob' ? 'cobrança #' : 'OS #') . (int) $i['ref_id'], 'class' => '[&>span:last-child]:sr-only']);
    }],
    ['label' => 'Chamado', 'nowrap' => true, 'render' => fn ($i) => $i['chamado'] ? (string) $i['chamado'] : '—'],
    ['label' => 'Documento', 'nowrap' => true, 'render' => fn ($i) => component('link', ['label' => match ($i['tipo']) {
        'cob' => 'Cobrança #', 'vend' => 'Venda #', default => 'OS #'
    } . (int) $i['ref_id'], 'href' => site_url($i['link'])])],
    ['label' => 'Cliente', 'class' => 'min-w-36 [overflow-wrap:anywhere]', 'render' => fn ($i) => (string) $i['cliente']],
    ['label' => 'Data', 'nowrap' => true, 'hide_until' => 'xl', 'render' => fn ($i) => $data($i['data_ref'])],
    ['label' => 'Valor', 'nowrap' => true, 'render' => fn ($i) => new HtmlSeguro('<strong class="font-semibold tabular-nums">' . e($brl($i['valor'])) . '</strong>')],
    ['label' => 'Situação', 'nowrap' => true, 'render' => fn ($i) => component('pill-status', ['label' => Chamado_cobranca::rotulo($i['status']), 'variant' => $varianteDe($i['status'])])],
    ['label' => 'Detalhe', 'class' => 'min-w-36 [overflow-wrap:anywhere]', 'hide_until' => 'xl', 'render' => fn ($i) => (string) $i['detalhe']],
    ['label' => 'Ações', 'align' => 'right', 'render' => function ($i) use ($podeAprovar) {
        $acoes = [];
        if ($i['tipo'] === 'os' && $podeAprovar) {
            $acoes[] = component('button', ['label' => 'Solicitar aprovação da OS #' . (int) $i['ref_id'], 'icon' => 'shield-check', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'type' => 'submit', 'name' => 'selecionados[]', 'value' => (string) $i['chave'], 'attrs' => ['formaction' => site_url('chamadoscobranca/solicitarAprovacao')]]);
        }
        $acoes[] = component('button', ['label' => $i['tipo'] === 'cob' ? 'Ver cobrança' : 'Abrir documento', 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url($i['link'])]);

        return $acoes;
    }],
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('chamadoscobranca/painel') ?>>
    <div class="hidden print:block">
        <h2 class="text-heading-md text-text">Cobrança dos chamados</h2>
        <p class="text-caption text-text">
            Situações: <?= e($selecionados ? implode(', ', array_map(fn ($s) => $chips[$s]['rotulo'], $selecionados)) : 'Todas') ?> |
            Cliente: <?= e($filtro['busca'] ?: 'Todos') ?> |
            Chamado: <?= e($filtro['chamado'] ?: 'Todos') ?> |
            Emitido em <?= e(date('d/m/Y H:i')) ?>
        </p>
    </div>

    <header class="flex flex-wrap items-start justify-between gap-3 print:hidden">
        <div>
            <h1 class="font-display text-heading-xl text-text">Cobrança dos chamados</h1>
            <p class="text-caption text-muted">O que aguarda aprovação, o que falta cobrar e o que está em cobrança, numa lista só.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?= component('button', ['label' => 'Imprimir', 'icon' => 'printer', 'variant' => 'outline', 'attrs' => ['data-acao' => 'imprimir']]) ?>
            <?= component('button', ['label' => 'CSV', 'icon' => 'download', 'variant' => 'outline', 'href' => site_url('chamadoscobranca/csv'), 'attrs' => ['data-csv' => '1']]) ?>
        </div>
    </header>

    <?php if (! $disponivel) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => new HtmlSeguro('O campo de chamado ainda não existe neste banco. Rode as migrations (<code>php index.php tools migrate</code>) para preencher e filtrar por ele.')]) ?>
    <?php } ?>

    <form method="get" action="<?= e(site_url('chamadoscobranca')) ?>" role="search" aria-label="Filtrar cobrança dos chamados" class="flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 print:hidden">
        <div class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]">
            <?= component('input', ['name' => 'q', 'label' => 'Cliente', 'type' => 'search', 'value' => $filtro['busca'] !== '' ? $filtro['busca'] : null, 'placeholder' => 'Nome do cliente']) ?>
            <?= component('input', ['name' => 'chamado', 'label' => 'Chamado', 'value' => $filtro['chamado'] !== '' ? $filtro['chamado'] : null, 'placeholder' => 'Número do chamado']) ?>
            <div class="flex gap-2">
                <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'outline', 'type' => 'submit']) ?>
                <?php if ($temFiltro) { ?>
                    <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url('chamadoscobranca')]) ?>
                <?php } ?>
            </div>
        </div>
        <fieldset class="flex flex-wrap gap-x-5 gap-y-2">
            <legend class="mb-2 text-label-md text-text">Situação</legend>
            <?php foreach ($chips as $chave => $cfg) { ?>
                <?= component('checkbox', ['name' => 'status[]', 'id' => 'status-' . $chave, 'value' => (string) $chave, 'label' => $cfg['rotulo'] . ' (' . (int) ($kpis[$chave]['qtd'] ?? 0) . ')', 'checked' => in_array($chave, $selecionados, true)]) ?>
            <?php } ?>
        </fieldset>
    </form>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <?php foreach ($chips as $chave => $cfg) { ?>
            <?= component('kpi-card', ['label' => $cfg['rotulo'], 'value' => $brl($kpis[$chave]['valor'] ?? 0), 'accent' => $acento[$cfg['classe']] ?? 'neutral', 'caption' => (int) ($kpis[$chave]['qtd'] ?? 0) . ' item(ns)', 'sensitive' => true]) ?>
        <?php } ?>
        <?= component('kpi-card', ['label' => 'Em aberto', 'value' => $brl($emAberto), 'icon' => 'banknote', 'accent' => 'info', 'caption' => 'Aguardando aprovação, a cobrar, a receber e vencidas', 'sensitive' => true]) ?>
    </div>

    <?php if ($pontosStatus || $topClientes) { ?>
        <div class="grid gap-4 lg:grid-cols-2 print:hidden">
            <?php if ($pontosStatus) { ?>
                <?= component('card', ['title' => 'Valor por situação', 'body' => $barras($pontosStatus)]) ?>
            <?php } ?>
            <?php if ($topClientes) { ?>
                <?= component('card', ['title' => 'Maiores saldos em aberto', 'body' => $barras($topClientes)]) ?>
            <?php } ?>
        </div>
    <?php } ?>

    <?php if (! $itens) { ?>
        <?= component('empty-state', ['title' => 'Nada pendente com estes filtros', 'message' => 'Ajuste o cliente, o chamado ou as situações.', 'icon' => 'circle-check']) ?>
    <?php } else { ?>
        <form method="post" action="<?= e(site_url('chamadoscobranca/cobrancasAcao')) ?>" id="form-lote" class="flex flex-col gap-3">
            <input type="hidden" name="<?= e($tokenName) ?>" value="<?= e($tokenHash) ?>">

            <div class="sticky top-0 z-10 flex flex-wrap items-center gap-2 rounded-xl border border-border bg-surface-subtle p-3 print:hidden" data-lote hidden>
                <strong class="mr-auto text-label-md text-text"><span data-lote-qtd>0</span> selecionado(s)</strong>
                <?php if ($podeAprovar) { ?>
                    <?= component('button', ['label' => 'Solicitar aprovação', 'icon' => 'shield-check', 'variant' => 'outline', 'size' => 'sm', 'type' => 'submit', 'attrs' => ['formaction' => site_url('chamadoscobranca/solicitarAprovacao')]]) ?>
                <?php } ?>
                <?php if ($podeCobranca) { ?>
                    <?= component('button', ['label' => 'Confirmar pagamento', 'icon' => 'circle-check', 'variant' => 'outline', 'size' => 'sm', 'type' => 'submit', 'name' => 'acao', 'value' => 'confirmar']) ?>
                    <?= component('button', ['label' => 'Cancelar cobrança', 'icon' => 'x', 'variant' => 'danger', 'size' => 'sm', 'type' => 'submit', 'name' => 'acao', 'value' => 'cancelar']) ?>
                <?php } ?>
            </div>

            <div class="print:hidden">
                <?= component('checkbox', ['name' => 'selecionar_todas', 'id' => 'cc-todos', 'value' => '1', 'label' => 'Selecionar todas as linhas', 'attrs' => ['data-selecionar-todas' => true]]) ?>
            </div>

            <?= component('data-table', ['columns' => $colunas, 'rows' => $itens, 'caption' => 'Cobrança dos chamados']) ?>
        </form>
    <?php } ?>
</div>
