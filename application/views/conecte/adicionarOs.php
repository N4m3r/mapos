<?php
/**
 * Abrir uma OS pela área do cliente (#2848), no padrão dos formulários
 * (#2851): POST comum, validação no navegador (formulario/padrao) e no
 * servidor, erro em cada campo. Só a descrição é obrigatória.
 *
 * @var array<string, string> $valores
 * @var array<string, string> $erros  Por campo; _geral para falha ao salvar
 */
$erroGeral = $erros['_geral'] ?? null;
$errosDeCampo = array_diff_key($erros, ['_geral' => true]);
// Props do textarea com o valor e o erro do campo, para component('textarea', $texto(...)).
$texto = static fn (string $nome, array $props) => [
    'name' => $nome,
    'value' => ($valores[$nome] ?? '') !== '' ? $valores[$nome] : null,
    'error' => $errosDeCampo[$nome] ?? null,
    'attrs' => ['maxlength' => 2000] + ($props['attrs'] ?? []),
] + $props;
?>
<div class="flex max-w-3xl flex-col gap-4">
    <?php if ($erroGeral !== null) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => $erroGeral]) ?>
    <?php } elseif ($errosDeCampo !== []) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => count($errosDeCampo) === 1 ? 'Confira o campo destacado.' : 'Confira os ' . count($errosDeCampo) . ' campos destacados.']) ?>
    <?php } ?>

    <form method="post" action="<?= e(site_url('mine/adicionarOs')) ?>" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

        <section class="overflow-hidden rounded-xl border border-border bg-surface shadow-card" aria-labelledby="pedido-titulo">
            <header class="border-b border-border bg-surface-subtle px-4 py-3">
                <h1 id="pedido-titulo" class="flex items-center gap-2 text-heading-sm text-text"><?= icon('plus', ['class' => 'size-4.5 text-muted']) ?>Cadastro de OS</h1>
            </header>
            <p class="border-b border-border bg-surface-subtle px-4 pt-2"><span class="inline-block rounded-t-md border border-b-0 border-border bg-surface px-3 py-1.5 text-label-md text-text">Detalhes da OS</span></p>
            <div class="flex flex-col gap-4 p-4 sm:p-6">
                <?= component('alert', ['variant' => 'info', 'message' => 'Preencha os campos abaixo detalhando o que você precisa. Campos com asterisco são obrigatórios.']) ?>
            <?= component('textarea', $texto('descricaoProduto', [
                'label' => 'Descrição Produto/Serviço',
                'rows' => 3,
                'required' => true,
                'placeholder' => 'Ex.: notebook Dell Inspiron 15, cinza',
                'help' => 'Marca, modelo e o que mais ajudar a identificar.',
                'attrs' => ['autofocus' => true, 'data-msg-vazio' => 'Descreva o equipamento ou o serviço.'],
            ])) ?>
            <?= component('textarea', $texto('defeito', [
                'label' => 'Defeito',
                'rows' => 4,
                'placeholder' => 'Ex.: não liga depois que caiu café no teclado',
            ])) ?>
            <?= component('textarea', $texto('observacoes', [
                'label' => 'Observações',
                'rows' => 3,
                'help' => 'Acessórios que vão junto, melhor horário para contato…',
            ])) ?>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <?= component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'href' => site_url('mine/os')]) ?>
            <?= component('button', ['label' => 'Abrir OS', 'icon' => 'plus', 'variant' => 'success', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Enviando…']]) ?>
        </div>
    </form>
</div>
