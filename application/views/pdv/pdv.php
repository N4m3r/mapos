<?php
/**
 * PDV: caixa aberto, busca/leitura de produto, carrinho, pagamentos e finalização.
 * O módulo pdv/pdv liga tudo (ids pdv*); os endpoints são pdv/produtos,
 * pdv/clientes e pdv/finalizar.
 *
 * @var object $caixa
 * @var array  $totais
 * @var array  $formas
 * @var bool   $nfceDisponivel
 */
$resultados = 'absolute inset-x-0 top-full z-30 mt-1 max-h-80 divide-y divide-border overflow-y-auto rounded-lg border border-border bg-surface shadow-overlay';
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('pdv/pdv') ?> data-url-base="<?= e(site_url()) ?>" data-formas="<?= e(json_encode($formas, JSON_UNESCAPED_UNICODE)) ?>">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">PDV: caixa #<?= (int) $caixa->id ?></h1>
            <p class="text-caption text-muted">Leia o código de barras ou busque o produto, escolha a forma de pagamento e finalize a venda.</p>
        </div>
        <?= component('button', ['label' => 'Caixa (sangria, suprimento, fechar)', 'icon' => 'banknote', 'variant' => 'outline', 'href' => site_url('caixa/ver/' . (int) $caixa->id)]) ?>
    </header>

    <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-body-md text-muted">
        <span>Aberto em <?= e(date('d/m/Y H:i', strtotime($caixa->aberto_em))) ?></span>
        <span>Vendido: <strong class="text-text">R$ <?= e(number_format($totais['vendas'], 2, ',', '.')) ?></strong></span>
        <span>Dinheiro na gaveta: <strong class="text-text">R$ <?= e(number_format($totais['esperado_dinheiro'], 2, ',', '.')) ?></strong></span>
    </p>

    <div class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(20rem,1fr)]">
        <section class="flex flex-col gap-3" aria-label="Carrinho">
            <div class="relative">
                <?= component('input', ['name' => 'pdvBusca', 'id' => 'pdvBusca', 'label' => 'Produto (F2)', 'type' => 'search', 'placeholder' => 'Código de barras ou nome do produto (F2)', 'attrs' => ['autocomplete' => 'off', 'autofocus' => true, 'class' => 'text-lg']]) ?>
                <div id="pdvResultados" hidden class="<?= e($resultados) ?>"></div>
            </div>
            <div class="overflow-x-auto rounded-xl border border-border bg-surface">
                <table class="w-full text-left text-body-md">
                    <caption class="sr-only">Itens da venda</caption>
                    <thead class="bg-surface-subtle text-caption text-muted"><tr><th scope="col" class="px-3 py-2">Produto</th><th scope="col" class="w-24 px-2 py-2 text-center">Qtd</th><th scope="col" class="w-28 px-3 py-2 text-right">Unitário</th><th scope="col" class="w-28 px-3 py-2 text-right">Subtotal</th><th scope="col" class="w-12 px-2 py-2"><span class="sr-only">Remover</span></th></tr></thead>
                    <tbody id="pdvItens"></tbody>
                </table>
            </div>
        </section>

        <aside class="flex flex-col gap-3 rounded-xl border border-border bg-surface p-4 xl:sticky xl:top-4" aria-label="Pagamento">
            <p class="flex items-center justify-between text-body-md"><span class="text-muted">Itens</span><strong id="pdvQtdItens" class="text-text">0</strong></p>
            <p class="flex items-center justify-between text-body-md"><span class="text-muted">Subtotal</span><strong id="pdvSubtotal" class="text-text">R$ 0,00</strong></p>
            <?= component('input', ['name' => 'pdvDesconto', 'id' => 'pdvDesconto', 'label' => 'Desconto (R$)', 'value' => '0,00', 'attrs' => ['inputmode' => 'decimal', 'class' => 'text-right']]) ?>
            <p id="pdvTotal" class="text-right font-display text-heading-xl text-text" aria-live="polite">R$ 0,00</p>

            <hr class="border-border">
            <div class="relative">
                <?= component('input', ['name' => 'pdvCliente', 'id' => 'pdvCliente', 'label' => 'Cliente (opcional)', 'placeholder' => 'Buscar cliente...', 'attrs' => ['autocomplete' => 'off']]) ?>
                <div id="pdvClientes" hidden class="<?= e($resultados) ?>"></div>
            </div>
            <?= component('input', ['name' => 'pdvCpf', 'id' => 'pdvCpf', 'label' => 'CPF/CNPJ na nota (opcional)', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 18, 'data-mascara' => 'documento']]) ?>

            <hr class="border-border">
            <strong class="text-label-md text-text">Pagamento</strong>
            <div class="grid grid-cols-2 gap-2">
                <?php foreach ($formas as $chave => $nome) { ?>
                    <?= component('button', ['label' => (string) $nome, 'variant' => 'outline', 'size' => 'sm', 'type' => 'button', 'class' => 'min-h-11', 'attrs' => ['data-forma' => (string) $chave]]) ?>
                <?php } ?>
            </div>
            <div id="pdvPagamentos"></div>
            <p class="flex items-center justify-between text-body-md"><span class="text-muted">Falta</span><strong id="pdvFalta" class="text-text">R$ 0,00</strong></p>
            <p class="flex items-center justify-between text-body-md"><span class="text-muted">Troco</span><strong id="pdvTroco" class="text-success-ink">R$ 0,00</strong></p>

            <p id="pdvErro" role="alert" hidden class="rounded-lg bg-danger-soft p-3 text-label-md text-danger-ink"></p>
            <?= component('button', ['label' => 'Finalizar venda (F4)', 'icon' => 'check', 'type' => 'button', 'class' => 'min-h-12 w-full', 'attrs' => ['id' => 'pdvFinalizar', 'disabled' => true]]) ?>
            <?= component('button', ['label' => 'Cancelar venda', 'variant' => 'outline', 'size' => 'sm', 'type' => 'button', 'class' => 'min-h-11 w-full', 'attrs' => ['id' => 'pdvCancelar']]) ?>
            <p class="text-caption text-muted">F2 busca · Enter adiciona · F4 finaliza · Esc limpa a busca</p>
        </aside>
    </div>
</div>

<?= component('modal', [
    'id' => 'pdv-pagamento',
    'title' => 'Valor do pagamento',
    'size' => 'sm',
    'body' => [
        new HtmlSeguro('<form id="pdv-pag-form" novalidate class="flex flex-col gap-3"><p class="text-body-md text-text">Forma: <strong id="pdv-pag-forma"></strong></p>'),
        component('input', ['name' => 'pdv-pag-valor', 'id' => 'pdv-pag-valor', 'label' => 'Valor (R$)', 'attrs' => ['inputmode' => 'decimal', 'class' => 'text-right text-lg']]),
        new HtmlSeguro('</form>'),
    ],
    'footer' => [
        component('button', ['label' => 'Cancelar', 'variant' => 'outline', 'type' => 'button', 'attrs' => ['data-modal-fechar' => '']]),
        component('button', ['label' => 'Adicionar pagamento', 'icon' => 'plus', 'type' => 'submit', 'attrs' => ['form' => 'pdv-pag-form']]),
    ],
]) ?>

<?= component('modal-confirm', ['id' => 'pdv-cancelar', 'title' => 'Cancelar a venda?', 'message' => 'Os itens e pagamentos lançados serão descartados.', 'confirm_label' => 'Cancelar venda', 'confirm_attrs' => ['type' => 'button', 'id' => 'pdv-cancelar-ok']]) ?>

<?= component('modal', [
    'id' => 'pdvFinal',
    'title' => 'Venda registrada',
    'size' => 'sm',
    'body' => new HtmlSeguro('<div class="flex flex-col items-center gap-2 text-center"><p class="text-body-md text-text">Venda <strong id="pdvFinalNumero"></strong></p><p class="text-heading-sm text-text">Total: <strong id="pdvFinalTotal"></strong></p><p id="pdvFinalTroco" class="text-heading-md text-success-ink"></p><p id="pdvFinalNfce" class="text-caption text-muted" role="status"></p></div>'),
    'footer' => [
        component('button', ['label' => 'Comprovante', 'icon' => 'printer', 'variant' => 'outline', 'href' => '#', 'attrs' => ['id' => 'pdvFinalCupom', 'target' => '_blank', 'rel' => 'noopener']]),
        $nfceDisponivel ? component('button', ['label' => 'Emitir NFC-e', 'icon' => 'receipt', 'variant' => 'outline', 'type' => 'button', 'attrs' => ['id' => 'pdvEmitirNfce']]) : '',
        component('button', ['label' => 'Nova venda (Enter)', 'icon' => 'plus', 'type' => 'button', 'attrs' => ['id' => 'pdvNovaVenda']]),
    ],
]) ?>
