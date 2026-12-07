<?php
/**
 * Novo modelo de WhatsApp (Whatsapptemplates::novo). POST comum com CSRF para
 * Whatsapptemplates::criar; o módulo whatsapptemplates/formulario insere as
 * tags no texto.
 */
$tagsPadrao = array_filter(array_map('trim', explode(',', Whatsapp_templates_model::tagsPadraoOs())));
?>
<div class="flex max-w-4xl flex-col gap-4 pt-2 pb-8" <?= js_module('whatsapptemplates/formulario') ?>>
    <header>
        <h1 class="font-display text-heading-xl text-text">Novo modelo de WhatsApp</h1>
        <p class="text-caption text-muted">Crie uma mensagem reutilizável para usar nos eventos. As tags de OS abaixo são substituídas no envio.</p>
    </header>

    <form action="<?= e(site_url('whatsapptemplates/criar')) ?>" method="post" novalidate class="flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 sm:p-6" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="tags" value="<?= e(Whatsapp_templates_model::tagsPadraoOs()) ?>">

        <div class="grid gap-4 sm:grid-cols-2">
            <?= component('input', ['name' => 'nome', 'label' => 'Nome', 'required' => true, 'placeholder' => 'Ex.: Aviso de conclusão (curto)', 'attrs' => ['maxlength' => 100, 'autofocus' => true, 'data-msg-vazio' => 'Informe o nome do modelo.']]) ?>
            <?= component('input', ['name' => 'descricao', 'label' => 'Descrição', 'placeholder' => 'Quando/para que serve este modelo', 'attrs' => ['maxlength' => 255]]) ?>
        </div>

        <?= component('switch', ['name' => 'ativo', 'value' => '1', 'label' => 'Modelo ativo', 'checked' => true]) ?>

        <?= component('textarea', [
            'name' => 'conteudo',
            'label' => 'Mensagem',
            'rows' => 8,
            'placeholder' => 'Digite a mensagem. Use as tags abaixo.',
            'help' => 'Formatação do WhatsApp: *negrito*, _itálico_, ~riscado~. Enter cria nova linha.',
            'attrs' => ['data-whatsapp-mensagem' => true],
        ]) ?>

        <div class="flex flex-col gap-2">
            <p class="text-label-md text-text">Tags disponíveis</p>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($tagsPadrao as $tag) { ?>
                    <?= component('button', ['label' => $tag, 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-tag' => $tag]]) ?>
                <?php } ?>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <?= component('button', ['label' => 'Voltar', 'variant' => 'ghost', 'href' => site_url('notificacoes?aba=modelos')]) ?>
            <?= component('button', ['label' => 'Criar modelo', 'icon' => 'save', 'type' => 'submit']) ?>
        </div>
    </form>
</div>
