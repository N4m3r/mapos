<?php
/**
 * Edição de um modelo de WhatsApp (Whatsapptemplates::editar). POST comum com
 * CSRF para Whatsapptemplates::salvar; o slug vai oculto e é conferido no
 * servidor.
 *
 * @var object $tpl
 */
$tags = array_filter(array_map('trim', explode(',', (string) $tpl->tags)));
?>
<div class="flex max-w-4xl flex-col gap-4 pt-2 pb-8" <?= js_module('whatsapptemplates/formulario') ?>>
    <header>
        <h1 class="font-display text-heading-xl text-text">Modelo de WhatsApp: <?= e($tpl->nome) ?></h1>
        <p class="text-caption text-muted"><?= e($tpl->descricao ?: 'Edite o texto da mensagem e as tags que ela usa.') ?></p>
    </header>

    <form action="<?= e(site_url('whatsapptemplates/salvar')) ?>" method="post" novalidate class="flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 sm:p-6" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="slug" value="<?= e($tpl->slug) ?>">

        <?= component('switch', ['name' => 'ativo', 'value' => '1', 'label' => 'Modelo ativo', 'checked' => (int) $tpl->ativo === 1, 'help' => 'Desligado, o sistema usa a mensagem padrão.']) ?>

        <?= component('textarea', [
            'name' => 'conteudo',
            'label' => 'Mensagem',
            'rows' => 8,
            'value' => (string) $tpl->conteudo !== '' ? $tpl->conteudo : null,
            'help' => 'Formatação do WhatsApp: *negrito*, _itálico_, ~riscado~. Enter cria nova linha.',
            'attrs' => ['data-whatsapp-mensagem' => true],
        ]) ?>

        <?php if ($tags) { ?>
            <div class="flex flex-col gap-2">
                <p class="text-label-md text-text">Tags disponíveis</p>
                <p class="text-caption text-muted">Clique para inserir no texto.</p>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($tags as $tag) { ?>
                        <?= component('button', ['label' => $tag, 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-tag' => $tag]]) ?>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <?= component('button', ['label' => 'Voltar', 'variant' => 'ghost', 'href' => site_url('notificacoes?aba=modelos')]) ?>
            <?= component('button', ['label' => 'Salvar modelo', 'icon' => 'save', 'type' => 'submit']) ?>
        </div>
    </form>
</div>
