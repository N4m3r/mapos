<?php
/**
 * Editor de um modelo de e-mail (Emailtemplates::editar), fork N4m3r: assunto,
 * corpo HTML, tags clicáveis e pré-visualização num iframe.
 *
 * O módulo emails/editor insere a tag no último campo focado e envia o
 * formulário oculto de pré-visualização para o iframe (sandbox, sem scripts).
 * A ação principal é "Salvar modelo" (único button-primary).
 *
 * @var object       $template        Linha de email_templates (id, slug, nome, assunto, corpo, ativo)
 * @var list<string> $tagsDisponiveis
 */
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$voltar = site_url('notificacoes?aba=modelos');
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('emails/editor') ?>>
    <header>
        <h1 class="font-display text-heading-xl text-text">Editar modelo: <?= e($template->nome) ?></h1>
        <p class="text-caption text-muted">Ajuste assunto e corpo. As tags entre chaves são trocadas pelos dados reais no envio.</p>
    </header>

    <div class="grid grid-cols-[minmax(0,1fr)] gap-4 lg:grid-cols-3">
        <section class="<?= e($caixa) ?> lg:col-span-2" aria-labelledby="secao-modelo">
            <h2 id="secao-modelo" class="sr-only">Modelo</h2>
            <form method="post" action="<?= e(site_url('emailtemplates/salvar')) ?>" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
                <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
                <input type="hidden" name="id" value="<?= e((int) $template->id) ?>">

                <?= component('checkbox', ['name' => 'ativo', 'label' => 'Enviar este e-mail', 'checked' => (int) $template->ativo === 1, 'help' => 'Desmarque para não enviar este tipo de e-mail.']) ?>
                <?= component('input', ['name' => 'assunto', 'label' => 'Assunto', 'value' => $template->assunto, 'required' => true, 'attrs' => ['data-campo-tags' => '']]) ?>
                <?= component('textarea', ['name' => 'corpo', 'label' => 'Corpo do e-mail (HTML)', 'value' => $template->corpo, 'rows' => 18, 'class' => 'font-mono text-sm', 'help' => 'Este conteúdo é inserido dentro do layout global (cabeçalho, rodapé e CSS).', 'attrs' => ['data-campo-tags' => '']]) ?>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <?= component('button', ['label' => 'Voltar', 'variant' => 'ghost', 'href' => $voltar]) ?>
                    <?= component('button', ['label' => 'Pré-visualizar', 'icon' => 'eye', 'variant' => 'outline', 'attrs' => ['data-acao' => 'previsualizar']]) ?>
                    <?= component('button', ['label' => 'Salvar modelo', 'icon' => 'save', 'type' => 'submit']) ?>
                </div>
            </form>
        </section>

        <section class="<?= e($caixa) ?> lg:col-span-1" aria-labelledby="secao-tags">
            <h2 id="secao-tags" class="text-heading-sm text-text">Tags disponíveis</h2>
            <p class="mt-0.5 text-caption text-muted">Clique para inserir no campo selecionado (assunto ou corpo).</p>
            <ul class="mt-4 flex flex-wrap gap-2">
                <?php foreach ($tagsDisponiveis as $tag) { ?>
                    <li><?= component('button', ['label' => '{{' . $tag . '}}', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-tag' => '{{' . $tag . '}}']]) ?></li>
                <?php } ?>
                <?php if (! $tagsDisponiveis) { ?>
                    <li class="text-caption text-muted">Este modelo não tem tags.</li>
                <?php } ?>
            </ul>
        </section>
    </div>

    <section class="flex flex-col gap-3" aria-labelledby="secao-previa">
        <h2 id="secao-previa" class="text-heading-sm text-text">Pré-visualização</h2>
        <iframe name="previewFrame" title="Pré-visualização do e-mail" sandbox="" class="h-[32rem] w-full rounded-xl border border-border bg-white"></iframe>
    </section>

    <!-- Formulário oculto usado só para gerar a pré-visualização dentro do iframe. -->
    <form method="post" action="<?= e(site_url('emailtemplates/preview')) ?>" target="previewFrame" hidden data-previa>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="slug" value="<?= e($template->slug) ?>">
        <input type="hidden" name="assunto" value="">
        <input type="hidden" name="corpo" value="">
    </form>
</div>
