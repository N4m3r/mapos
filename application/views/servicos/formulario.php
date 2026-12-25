<?php
/**
 * Formulário de serviço, para cadastrar e editar (#2841), no padrão dos
 * formulários (#2851): POST comum, validação no navegador e no servidor com
 * o erro em cada campo, preço com a máscara de dinheiro.
 *
 * @var object|null           $servico  null ao cadastrar
 * @var array<string, string> $valores
 * @var array<string, string> $erros    Por campo; _geral para falha ao salvar
 * @var array<string, string> $classificacao  classificacao_valores(): reforma tributária
 */
$editando = $servico !== null;
$erroGeral = $erros['_geral'] ?? null;
$errosDeCampo = array_diff_key($erros, ['_geral' => true]);
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
  <section class="rounded-xl border border-border bg-surface p-4 shadow-card sm:p-6">
    <?= component('page-header', ['icon' => 'wrench', 'title' => $editando ? 'Editar serviço' : 'Novo serviço', 'subtitle' => $editando ? $servico->nome : 'Mão de obra ou serviço cobrado nas ordens de serviço.']) ?>

    <?php if ($erroGeral !== null) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => $erroGeral]) ?>
    <?php } elseif ($errosDeCampo !== []) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => count($errosDeCampo) === 1 ? 'Confira o campo destacado.' : 'Confira os ' . count($errosDeCampo) . ' campos destacados.']) ?>
    <?php } ?>

    <form method="post" action="<?= e(current_url()) ?>" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

        <section class="grid gap-4 border-t border-border pt-4 sm:grid-cols-[minmax(0,1fr)_12rem]" aria-label="Dados do serviço">
            <?= component('input', [
                'name' => 'nome',
                'label' => 'Nome',
                'required' => true,
                'value' => $valores['nome'] !== '' ? $valores['nome'] : null,
                'error' => $errosDeCampo['nome'] ?? null,
                'attrs' => ['maxlength' => 45, 'autofocus' => ! $editando, 'data-msg-vazio' => 'Informe o nome do serviço.'],
            ]) ?>
            <?= component('input', [
                'name' => 'preco',
                'label' => 'Preço (R$)',
                'required' => true,
                'value' => $valores['preco'] !== '' ? $valores['preco'] : null,
                'error' => $errosDeCampo['preco'] ?? null,
                'class' => 'text-right tabular-nums',
                'attrs' => ['data-mascara' => 'dinheiro', 'inputmode' => 'decimal', 'maxlength' => 20, 'data-msg-vazio' => 'Informe o preço.'],
            ]) ?>
            <div class="sm:col-span-2">
                <?= component('input', [
                    'name' => 'descricao',
                    'label' => 'Descrição',
                    'help' => 'Aparece junto do nome na OS. Até 45 caracteres.',
                    'value' => $valores['descricao'] !== '' ? $valores['descricao'] : null,
                    'error' => $errosDeCampo['descricao'] ?? null,
                    'attrs' => ['maxlength' => 45],
                ]) ?>
            </div>
        </section>

        <section class="grid gap-4 border-t border-border pt-4 sm:grid-cols-2" aria-labelledby="secao-nfse">
            <div class="sm:col-span-2">
                <h2 id="secao-nfse" class="border-b border-border pb-1 text-label-md font-semibold text-text">NFS-e</h2>
                <p class="mt-0.5 text-caption text-muted">Códigos usados na emissão da nota de serviço.</p>
            </div>
            <?= component('input', [
                'name' => 'codigo_servico_municipio',
                'label' => 'Código de tributação nacional',
                'help' => 'Digite para ver sugestões (ex.: 010701).',
                'value' => $valores['codigo_servico_municipio'] !== '' ? $valores['codigo_servico_municipio'] : null,
                'error' => $errosDeCampo['codigo_servico_municipio'] ?? null,
                'attrs' => ['maxlength' => 6, 'list' => 'listaCtribnac', 'autocomplete' => 'off', 'inputmode' => 'numeric'],
            ]) ?>
            <?= component('input', [
                'name' => 'codigo_tributacao_municipal',
                'label' => 'Código de tributação municipal',
                'help' => '3 dígitos, quando o município exigir.',
                'value' => $valores['codigo_tributacao_municipal'] !== '' ? $valores['codigo_tributacao_municipal'] : null,
                'error' => $errosDeCampo['codigo_tributacao_municipal'] ?? null,
                'attrs' => ['maxlength' => 3, 'inputmode' => 'numeric'],
            ]) ?>
            <?php $this->load->view('nfe/_datalist_ctribnac'); ?>
        </section>

        <?php $this->load->view('tributacao/_classificacao_item', ['tipo' => 'servico', 'valores' => $classificacao, 'erros' => $errosDeCampo]); ?>

        <div class="flex flex-wrap justify-center gap-2 border-t border-border pt-4">
            <?= component('button', ['label' => $editando ? 'Salvar alterações' : 'Adicionar', 'icon' => 'save', 'variant' => 'success', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
            <?= component('button', ['label' => 'Voltar', 'icon' => 'rotate-ccw', 'variant' => 'orange', 'href' => site_url('servicos')]) ?>
        </div>
    </form>
  </section>
</div>
