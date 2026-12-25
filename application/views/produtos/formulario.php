<?php
/**
 * Formulário de produto, para cadastrar e editar (#2841), no padrão dos
 * formulários (#2851).
 *
 * O módulo produtos/formulario (no wrapper) calcula o preço de venda a partir
 * do preço de compra e do lucro, por markup (sobre a compra) ou margem (sobre
 * a venda), como na v4. O lucro não é salvo: só ajuda a chegar no preço.
 *
 * @var object|null                $produto  null ao cadastrar
 * @var array<string, string|bool> $valores
 * @var array<string, string>      $erros    Por campo; _geral para falha ao salvar
 * @var array<string, string>      $classificacao  classificacao_valores(): reforma tributária
 */
$editando = $produto !== null;
$erroGeral = $erros['_geral'] ?? null;
$errosDeCampo = array_diff_key($erros, ['_geral' => true]);

$unidades = unidadesDeMedida();
// Unidade gravada que não está na tabela continua aparecendo.
if ($valores['unidade'] !== '' && ! isset($unidades[$valores['unidade']])) {
    $unidades = [$valores['unidade'] => $valores['unidade']] + $unidades;
}

// Props do input com o valor e o erro do campo, para component('input', $campo(...)).
$campo = static fn (string $nome, array $props) => $props + [
    'name' => $nome,
    'value' => ($valores[$nome] ?? '') !== '' ? $valores[$nome] : null,
    'error' => $errosDeCampo[$nome] ?? null,
];
$caixa = 'min-w-0 border-t border-border pt-4';
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('produtos/formulario') ?>>
  <section class="rounded-xl border border-border bg-surface p-4 shadow-card sm:p-6">
    <?= component('page-header', ['icon' => 'shopping-basket', 'title' => $editando ? 'Editar produto' : 'Novo produto', 'subtitle' => $editando ? $produto->descricao : 'Peça, acessório ou item vendido e usado nas ordens de serviço.']) ?>

    <?php if ($erroGeral !== null) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => $erroGeral]) ?>
    <?php } elseif ($errosDeCampo !== []) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => count($errosDeCampo) === 1 ? 'Confira o campo destacado.' : 'Confira os ' . count($errosDeCampo) . ' campos destacados.']) ?>
    <?php } ?>

    <form method="post" action="<?= e(current_url()) ?>" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-produto">
            <h2 id="secao-produto" class="border-b border-border pb-1 text-label-md font-semibold text-text">Produto</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-[minmax(0,1fr)_14rem]">
                <?= component('input', $campo('descricao', [
                    'label' => 'Descrição',
                    'required' => true,
                    'attrs' => ['maxlength' => 80, 'autofocus' => ! $editando, 'data-msg-vazio' => 'Informe a descrição do produto.'],
                ])) ?>
                <?= component('select', [
                    'name' => 'unidade',
                    'label' => 'Unidade',
                    'required' => true,
                    'placeholder' => 'Selecione',
                    'options' => $unidades,
                    'selected' => $valores['unidade'] !== '' ? $valores['unidade'] : 'UNID',
                    'error' => $errosDeCampo['unidade'] ?? null,
                ]) ?>
                <?= component('input', $campo('codDeBarra', [
                    'label' => 'Código de barras',
                    'help' => 'EAN, código interno ou deixe em branco.',
                    'attrs' => ['maxlength' => 70, 'autocomplete' => 'off'],
                ])) ?>
                <fieldset class="flex flex-col gap-2">
                    <legend class="text-label-md text-text">Movimenta o estoque</legend>
                    <div class="flex flex-wrap gap-x-6 gap-y-2 pt-1">
                        <?= component('checkbox', ['name' => 'entrada', 'label' => 'Entrada', 'checked' => (bool) $valores['entrada']]) ?>
                        <?= component('checkbox', ['name' => 'saida', 'label' => 'Saída', 'checked' => (bool) $valores['saida']]) ?>
                    </div>
                </fieldset>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-fiscal">
            <h2 id="secao-fiscal" class="border-b border-border pb-1 text-label-md font-semibold text-text">Dados fiscais</h2>
            <p class="mt-0.5 text-caption text-muted">Usados na emissão da nota. Só números.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <?= component('input', $campo('ncm', [
                    'label' => 'NCM',
                    'help' => '8 dígitos; obrigatório para NF-e.',
                    'attrs' => ['maxlength' => 10, 'inputmode' => 'numeric', 'autocomplete' => 'off'],
                ])) ?>
                <?= component('input', $campo('cest', [
                    'label' => 'CEST',
                    'help' => 'Opcional; só para produtos com ST.',
                    'attrs' => ['maxlength' => 9, 'inputmode' => 'numeric', 'autocomplete' => 'off'],
                ])) ?>
                <?= component('input', $campo('cfop', [
                    'label' => 'CFOP',
                    'help' => 'Vazio usa o padrão da configuração fiscal.',
                    'attrs' => ['maxlength' => 5, 'inputmode' => 'numeric', 'autocomplete' => 'off'],
                ])) ?>
                <?= component('input', $campo('cod_fabricante', [
                    'label' => 'Código do fabricante',
                    'help' => 'Modelo ou part number. Aparece na OS.',
                    'attrs' => ['maxlength' => 60, 'autocomplete' => 'off'],
                ])) ?>
                <?= component('input', $campo('ean', [
                    'label' => 'EAN / GTIN',
                    'help' => '8, 12, 13 ou 14 dígitos. Só preencha se tiver o código confirmado.',
                    'attrs' => ['maxlength' => 14, 'inputmode' => 'numeric', 'autocomplete' => 'off'],
                ])) ?>
            </div>
        </section>

        <?php $this->load->view('tributacao/_classificacao_item', ['tipo' => 'produto', 'valores' => $classificacao, 'erros' => $errosDeCampo]); ?>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-precos">
            <h2 id="secao-precos" class="border-b border-border pb-1 text-label-md font-semibold text-text">Preços</h2>
            <p class="mt-0.5 text-caption text-muted">Informe o lucro para calcular o preço de venda, ou digite o preço direto.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <?= component('input', $campo('precoCompra', [
                    'label' => 'Preço de compra (R$)',
                    'required' => true,
                    'class' => 'text-right tabular-nums',
                    'attrs' => ['data-mascara' => 'dinheiro', 'inputmode' => 'decimal', 'maxlength' => 20, 'data-msg-vazio' => 'Informe o preço de compra.'],
                ])) ?>
                <?= component('select', [
                    'name' => 'lucro_tipo',
                    'label' => 'Lucro por',
                    'options' => ['markup' => 'Markup', 'margem' => 'Margem'],
                    'selected' => 'markup',
                    'help' => 'Markup: sobre a compra. Margem: sobre a venda.',
                ]) ?>
                <?= component('input', [
                    'name' => 'lucro',
                    'label' => 'Lucro (%)',
                    'type' => 'number',
                    'class' => 'text-right tabular-nums',
                    'attrs' => ['min' => 0, 'max' => 999, 'step' => '0.01', 'inputmode' => 'decimal'],
                ]) ?>
                <?= component('input', $campo('precoVenda', [
                    'label' => 'Preço de venda (R$)',
                    'required' => true,
                    'class' => 'text-right tabular-nums',
                    'attrs' => ['data-mascara' => 'dinheiro', 'inputmode' => 'decimal', 'maxlength' => 20, 'data-msg-vazio' => 'Informe o preço de venda.'],
                ])) ?>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-estoque">
            <h2 id="secao-estoque" class="border-b border-border pb-1 text-label-md font-semibold text-text">Estoque</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <?= component('input', $campo('estoque', [
                    'label' => $editando ? 'Quantidade em estoque' : 'Estoque inicial',
                    'type' => 'number',
                    'required' => true,
                    'help' => $editando ? 'Para entradas e saídas do dia a dia, use "Entrada de estoque" na ficha do produto.' : null,
                    'attrs' => ['min' => 0, 'max' => 99999999, 'step' => 1, 'inputmode' => 'numeric', 'data-msg-vazio' => 'Informe a quantidade em estoque.'],
                ])) ?>
                <?= component('input', $campo('estoqueMinimo', [
                    'label' => 'Estoque mínimo',
                    'type' => 'number',
                    'help' => 'Abaixo disso, o produto aparece como estoque baixo.',
                    'attrs' => ['min' => 0, 'max' => 99999999, 'step' => 1, 'inputmode' => 'numeric'],
                ])) ?>
            </div>
        </section>

        <div class="flex flex-wrap justify-center gap-2 border-t border-border pt-4">
            <?= component('button', ['label' => $editando ? 'Salvar alterações' : 'Adicionar', 'icon' => 'save', 'variant' => 'success', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
            <?= component('button', ['label' => 'Voltar', 'icon' => 'rotate-ccw', 'variant' => 'orange', 'href' => $editando ? site_url('produtos/visualizar/' . (int) $produto->idProdutos) : site_url('produtos')]) ?>
        </div>
    </form>
  </section>
</div>
