<?php
/**
 * Entradas (notas de compra) e créditos de IBS/CBS. A caixa de importação, a
 * de lançamento manual e o envio ao mudar a data ficam em
 * assets/js/modules/entradas/gerenciar.js.
 *
 * @var list<object> $results
 * @var string|null  $competencia  AAAA-MM
 * @var array|null   $credito
 * @var array|null   $pendente
 */
$fmt = static fn ($v) => number_format((float) $v, 2, ',', '.');
$token = e($this->security->get_csrf_token_name());
$hash = e($this->security->get_csrf_hash());
$urlApuracao = site_url('entradas/apuracao' . ($competencia ? '?competencia=' . urlencode($competencia) : ''));
$caixa = 'overflow-hidden rounded-lg border border-border bg-surface p-4 shadow-card';

$colunas = [
    ['label' => 'Emissão', 'nowrap' => true, 'render' => static fn ($e) => $e->data_emissao ? date('d/m/Y', strtotime($e->data_emissao)) : '—'],
    ['label' => 'Fornecedor', 'class' => 'min-w-40', 'render' => static fn ($e) => [(string) ($e->emitente_nome ?: '—'), ' ', component('badge', ['label' => (string) $e->emitente_cnpj, 'size' => 'sm'])]],
    ['label' => 'Nº / Modelo', 'nowrap' => true, 'render' => static fn ($e) => $e->numero . ' / ' . $e->modelo],
    ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($e) => $fmt($e->valor_total)],
    ['label' => 'IBS', 'align' => 'right', 'nowrap' => true, 'hide_until' => 'lg', 'render' => static fn ($e) => $fmt($e->v_ibs)],
    ['label' => 'CBS', 'align' => 'right', 'nowrap' => true, 'hide_until' => 'lg', 'render' => static fn ($e) => $fmt($e->v_cbs)],
    ['label' => 'ZFM', 'align' => 'right', 'nowrap' => true, 'hide_until' => 'xl', 'render' => static fn ($e) => $fmt($e->v_cred_pres_zfm)],
    ['label' => 'Fornecedor do Simples', 'render' => static fn ($e) => in_array((int) $e->emitente_crt, [1, 2, 4], true)
        ? [component('pill-status', ['label' => 'Sim', 'variant' => 'warning']), new HtmlSeguro('<span class="mt-1 block text-caption text-muted">crédito limitado ao que o fornecedor recolheu</span>')]
        : ($e->emitente_crt ? 'Não' : '—')],
    ['label' => 'Pago em', 'nowrap' => true, 'render' => static fn ($e) => [
        new HtmlSeguro('<form action="' . e(site_url('entradas/pagamento/' . $e->idEntrada)) . '" method="post" data-entradas-pagamento><input type="hidden" name="' . $token . '" value="' . $hash . '">'),
        component('input', ['name' => 'data_pagamento', 'id' => 'pagamento-' . (int) $e->idEntrada, 'label' => 'Data de pagamento', 'hide_label' => true, 'type' => 'date', 'value' => $e->data_pagamento ?: null]),
        new HtmlSeguro('</form>'),
        $e->credita && ! $e->data_pagamento ? new HtmlSeguro('<span class="mt-1 block text-caption text-warning-ink">crédito pendente de pagamento</span>') : '',
    ]],
    ['label' => 'Credita?', 'nowrap' => true, 'render' => static fn ($e) => component('pill-status', ['label' => $e->credita ? 'Sim' : 'Não', 'variant' => $e->credita ? 'success' : 'neutral', 'dot' => false])],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($e) => [
        new HtmlSeguro('<form action="' . e(site_url('entradas/toggleCredita/' . $e->idEntrada)) . '" method="post" class="inline"><input type="hidden" name="' . $token . '" value="' . $hash . '">'),
        component('button', ['label' => 'Alternar aproveitamento do crédito da nota ' . $e->numero, 'icon' => 'check', 'icon_only' => true, 'tone' => 'edit', 'size' => 'sm', 'type' => 'submit']),
        new HtmlSeguro('</form>'),
        component('button', ['label' => 'Excluir a entrada da nota ' . $e->numero, 'icon' => 'trash-2', 'icon_only' => true, 'size' => 'sm', 'tone' => 'delete', 'attrs' => ['data-modal-abrir' => 'excluir-entrada', 'data-valor-href' => site_url('entradas/excluir/' . $e->idEntrada)]]),
    ]],
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('entradas/gerenciar') ?>>
    <?= component('page-header', ['icon' => 'receipt', 'title' => 'Entradas e créditos de IBS/CBS', 'subtitle' => 'Notas de compra que geram crédito de imposto. Importe XML ou lance manualmente.']) ?>

    <?= component('alert', ['variant' => 'info', 'message' => 'Registre aqui as notas de compra dos seus fornecedores. É delas que sai o crédito de IBS/CBS que reduz o imposto a pagar. Veja o resultado em Apuração do período.']) ?>

    <div class="flex flex-wrap items-end gap-3">
        <form action="<?= e(site_url('entradas')) ?>" method="get" class="flex items-end gap-2" <?= js_module('entradas/enviar-ao-mudar') ?>>
            <?= component('input', ['name' => 'competencia', 'label' => 'Competência (AAAA-MM)', 'type' => 'month', 'value' => $competencia ?: null]) ?>
            <?php if ($competencia) { ?><?= component('button', ['label' => 'Limpar', 'variant' => 'ghost', 'href' => site_url('entradas')]) ?><?php } ?>
        </form>
        <?= component('button', ['label' => 'Importar XML', 'icon' => 'upload', 'variant' => 'success', 'attrs' => ['data-alternar' => 'boxImportar', 'aria-controls' => 'boxImportar']]) ?>
        <?= component('button', ['label' => 'Lançar manual', 'icon' => 'plus', 'variant' => 'blue', 'attrs' => ['data-alternar' => 'boxManual', 'aria-controls' => 'boxManual']]) ?>
        <?= component('button', ['label' => 'Apuração do período', 'icon' => 'percent', 'variant' => 'orange', 'href' => $urlApuracao]) ?>
    </div>

    <section id="boxImportar" class="hidden <?= e($caixa) ?>" aria-labelledby="titulo-importar">
        <h2 id="titulo-importar" class="-mx-4 -mt-4 mb-4 border-b border-border bg-surface-subtle px-4 py-2.5 text-heading-sm text-text">Importar NF-e de compra (XML)</h2>
        <form action="<?= e(site_url('entradas/importar')) ?>" method="post" enctype="multipart/form-data" novalidate <?= js_module('formulario/padrao') ?> class="mt-4 flex flex-col gap-3">
            <input type="hidden" name="<?= e($token) ?>" value="<?= e($hash) ?>">
            <div class="flex min-w-0 flex-col gap-1.5">
                <label for="xml-importar" class="text-label-md text-text">Arquivos XML <span class="text-danger-ink" aria-hidden="true">*</span></label>
                <input type="file" id="xml-importar" name="xml[]" accept=".xml" multiple required aria-describedby="xml-importar-ajuda" data-msg-vazio="Escolha ao menos um XML."
                       class="block w-full rounded-sm border border-input bg-field px-3 py-2 text-body-md text-text file:mr-3 file:rounded-sm file:border-0 file:bg-surface-subtle file:px-3 file:py-1 file:text-label-md file:text-text focus:outline-3 focus:outline-offset-0 focus:outline-ring">
                <p id="xml-importar-ajuda" class="text-caption text-muted">Selecione um ou vários XMLs de NF-e recebidas. A chave duplicada é ignorada automaticamente.</p>
            </div>
            <div><?= component('button', ['label' => 'Importar', 'icon' => 'upload', 'type' => 'submit', 'variant' => 'success']) ?></div>
        </form>
    </section>

    <section id="boxManual" class="hidden <?= e($caixa) ?>" aria-labelledby="titulo-manual">
        <h2 id="titulo-manual" class="-mx-4 -mt-4 mb-4 border-b border-border bg-surface-subtle px-4 py-2.5 text-heading-sm text-text">Lançar entrada manual (ex.: serviço sem XML)</h2>
        <form action="<?= e(site_url('entradas/salvarManual')) ?>" method="post" novalidate <?= js_module('formulario/padrao') ?> class="mt-4 flex flex-col gap-4">
            <input type="hidden" name="<?= e($token) ?>" value="<?= e($hash) ?>">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <?= component('input', ['name' => 'emitente_nome', 'label' => 'Fornecedor', 'required' => true, 'attrs' => ['data-msg-vazio' => 'Informe o fornecedor.']]) ?>
                <?= component('input', ['name' => 'emitente_cnpj', 'label' => 'CNPJ/CPF']) ?>
                <?= component('input', ['name' => 'numero', 'label' => 'Nº']) ?>
                <?= component('input', ['name' => 'serie', 'label' => 'Série']) ?>
                <?= component('input', ['name' => 'data_emissao', 'label' => 'Data emissão', 'type' => 'date', 'value' => date('Y-m-d'), 'required' => true, 'attrs' => ['data-msg-vazio' => 'Informe a data de emissão.']]) ?>
                <?= component('input', ['name' => 'valor_total', 'label' => 'Valor total', 'placeholder' => '0,00', 'attrs' => ['inputmode' => 'decimal']]) ?>
                <?= component('input', ['name' => 'v_bc_ibscbs', 'label' => 'Base IBS/CBS', 'placeholder' => '0,00', 'attrs' => ['inputmode' => 'decimal']]) ?>
                <?= component('input', ['name' => 'v_ibs', 'label' => 'Crédito IBS', 'placeholder' => '0,00', 'attrs' => ['inputmode' => 'decimal']]) ?>
                <?= component('input', ['name' => 'v_cbs', 'label' => 'Crédito CBS', 'placeholder' => '0,00', 'attrs' => ['inputmode' => 'decimal']]) ?>
                <?= component('input', ['name' => 'v_cred_pres_zfm', 'label' => 'Créd. presumido ZFM', 'placeholder' => '0,00', 'attrs' => ['inputmode' => 'decimal']]) ?>
                <?= component('input', ['name' => 'data_pagamento', 'label' => 'Data de pagamento', 'type' => 'date']) ?>
            </div>
            <?= component('checkbox', ['name' => 'credita', 'label' => 'Aproveitar este crédito', 'checked' => true]) ?>
            <?= component('input', ['name' => 'observacao', 'label' => 'Observação']) ?>
            <div><?= component('button', ['label' => 'Salvar entrada', 'icon' => 'save', 'type' => 'submit', 'variant' => 'success']) ?></div>
        </form>
    </section>

    <?php if ($competencia && $credito) { ?>
        <?php
        $resumo = 'Crédito de ' . $competencia . ': IBS R$ ' . $fmt($credito['v_ibs']) . ' + CBS R$ ' . $fmt($credito['v_cbs'])
            . ($credito['v_cred_pres_zfm'] > 0 ? ' + ZFM R$ ' . $fmt($credito['v_cred_pres_zfm']) : '')
            . ' = R$ ' . $fmt($credito['total']) . '.';
        ?>
        <?= component('alert', ['variant' => 'success', 'message' => $resumo]) ?>
        <?php if (! empty($pendente['qtd'])) { ?>
            <?= component('alert', ['variant' => 'warning', 'message' => 'Crédito pendente de pagamento: R$ ' . $fmt($pendente['total']) . ' (' . (int) $pendente['qtd'] . ' nota(s)). Só entra no crédito depois de informada a data de pagamento.']) ?>
        <?php } ?>
    <?php } ?>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $results,
        'caption' => 'Entradas de notas de compra',
        'empty' => component('empty-state', [
            'title' => 'Nenhuma entrada registrada' . ($competencia ? ' nesta competência' : ''),
            'message' => 'Importe o XML de uma nota de compra ou use "Lançar manual".',
            'icon' => 'file-text',
            'class' => 'border-0',
        ]),
    ]) ?>
</div>

<form id="form-excluir-entrada" method="post" action="" hidden><input type="hidden" name="<?= e($token) ?>" value="<?= e($hash) ?>"></form>
<?= component('modal-confirm', [
    'id' => 'excluir-entrada',
    'title' => 'Excluir esta entrada?',
    'message' => 'A nota deixa de gerar crédito de IBS/CBS. Essa ação não pode ser desfeita.',
    'confirm_label' => 'Excluir',
    'confirm_attrs' => ['data-excluir-entrada' => true],
]) ?>
