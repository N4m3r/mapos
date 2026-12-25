<?php
/**
 * Layout e CSS globais dos e-mails (Emailtemplates::editarLayout), fork
 * N4m3r: o HTML que envolve o conteúdo de todos os modelos, com
 * pré-visualização num iframe (módulo emails/editor). A ação principal é
 * "Salvar layout" (único button-primary).
 *
 * @var string $email_layout HTML do layout ({{conteudo}} e {{css}})
 * @var string $css    CSS global
 */
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('emails/editor') ?>>
    <header>
        <h1 class="font-display text-heading-xl text-text">Layout e CSS global dos e-mails</h1>
        <p class="text-caption text-muted">Cabeçalho, rodapé e estilos aplicados a todos os e-mails enviados.</p>
    </header>

    <section class="<?= e($caixa) ?>" aria-labelledby="secao-layout">
        <h2 id="secao-layout" class="sr-only">Layout</h2>
        <p class="text-body-md text-muted">
            O HTML abaixo envolve o conteúdo de todos os e-mails. Use <code>{{conteudo}}</code> onde o corpo do modelo
            deve aparecer e <code>{{css}}</code> onde o CSS deve ser injetado. Também é possível usar as tags da empresa,
            por exemplo <code>{{empresa_nome}}</code> e <code>{{empresa_logo_img}}</code>.
        </p>

        <form method="post" action="<?= e(site_url('emailtemplates/salvarLayout')) ?>" novalidate class="mt-4 flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
            <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

            <div class="grid grid-cols-[minmax(0,1fr)] gap-4 lg:grid-cols-2">
                <?= component('textarea', ['name' => 'email_layout', 'label' => 'HTML do layout', 'value' => $email_layout, 'rows' => 20, 'class' => 'font-mono text-sm']) ?>
                <?= component('textarea', ['name' => 'email_css', 'label' => 'CSS', 'value' => $css, 'rows' => 20, 'class' => 'font-mono text-sm']) ?>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <?= component('button', ['label' => 'Voltar', 'variant' => 'ghost', 'href' => site_url('notificacoes?aba=modelos')]) ?>
                <?= component('button', ['label' => 'Pré-visualizar', 'icon' => 'eye', 'variant' => 'outline', 'attrs' => ['data-acao' => 'previsualizar']]) ?>
                <?= component('button', ['label' => 'Salvar layout', 'icon' => 'save', 'type' => 'submit']) ?>
            </div>
        </form>
    </section>

    <section class="flex flex-col gap-3" aria-labelledby="secao-previa">
        <h2 id="secao-previa" class="text-heading-sm text-text">Pré-visualização</h2>
        <iframe name="previewFrame" title="Pré-visualização do layout" sandbox="" class="h-[35rem] w-full rounded-xl border border-border bg-white"></iframe>
    </section>

    <!-- Formulário oculto usado só para gerar a pré-visualização dentro do iframe. -->
    <form method="post" action="<?= e(site_url('emailtemplates/preview')) ?>" target="previewFrame" hidden data-previa>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="email_layout" value="">
        <input type="hidden" name="email_css" value="">
    </form>
</div>
