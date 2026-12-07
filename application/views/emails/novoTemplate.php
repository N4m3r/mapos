<?php
/**
 * Novo modelo de e-mail (Emailtemplates::novo), fork N4m3r: o modelo nasce
 * como cópia de um existente (assunto, corpo e tags) e abre no editor. Depois
 * é só escolhê-lo no evento, em "Modelo de e-mail". A ação principal é
 * "Criar e editar" (único button-primary).
 *
 * @var list<object> $modelosBase Modelos existentes (slug, nome)
 */
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$opcoes = [];
foreach ($modelosBase as $modelo) {
    $opcoes[$modelo->slug] = $modelo->nome;
}
?>
<div class="flex max-w-3xl flex-col gap-4 pt-2 pb-8">
    <header>
        <h1 class="font-display text-heading-xl text-text">Novo modelo de e-mail</h1>
        <p class="text-caption text-muted">Dê um nome e escolha em qual modelo ele se baseia. O texto pode ser ajustado em seguida.</p>
    </header>

    <form method="post" action="<?= e(site_url('emailtemplates/criar')) ?>" novalidate class="<?= e($caixa) ?> flex flex-col gap-4" aria-label="Novo modelo de e-mail" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

        <?= component('input', ['name' => 'nome', 'label' => 'Nome do modelo', 'required' => true, 'placeholder' => 'Ex.: Aceite do serviço - clientes corporativos', 'attrs' => ['maxlength' => 120]]) ?>
        <?= component('input', ['name' => 'descricao', 'label' => 'Descrição', 'placeholder' => 'Quando este e-mail é usado', 'attrs' => ['maxlength' => 255]]) ?>
        <?= component('select', ['name' => 'base', 'label' => 'Baseado em', 'options' => $opcoes, 'selected' => isset($opcoes['os']) ? 'os' : null, 'required' => true, 'help' => 'O novo modelo copia o assunto, o corpo e as tags do modelo escolhido.']) ?>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <?= component('button', ['label' => 'Voltar', 'variant' => 'ghost', 'href' => site_url('notificacoes?aba=modelos')]) ?>
            <?= component('button', ['label' => 'Criar e editar', 'icon' => 'save', 'type' => 'submit']) ?>
        </div>
    </form>
</div>
