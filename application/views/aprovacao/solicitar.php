<?php
/**
 * Página pública para o cliente pedir o link de aprovação pelo número do
 * chamado. Substitui a orientação "fale com a empresa" quando a OS foi aberta
 * sem e-mail ou celular utilizável.
 *
 * Formulário HTML comum, com CSRF; o servidor (Aprovacao::enviarLink) responde
 * sempre a mesma coisa, exista ou não o chamado. A moldura vem de
 * publico/inicio.php e fim.php (visual da área do cliente).
 *
 * @var string|null $erro     Flashdata de erro
 * @var string|null $info     Flashdata de aviso
 * @var object|null $emitente
 */
$publico = ['titulo' => 'Aprovação por chamado', 'cor' => 'azul', 'emitente' => $emitente ?? null, 'largura' => 'max-w-xl'];
include APPPATH . 'views/publico/inicio.php';
?>
        <?php if (! empty($erro)) { ?>
            <?= component('alert', ['message' => (string) $erro, 'variant' => 'danger']) ?>
        <?php } ?>
        <?php if (! empty($info)) { ?>
            <?= component('alert', ['message' => (string) $info, 'variant' => 'info']) ?>
        <?php } ?>

        <section class="rounded-xl border border-border bg-surface p-5 sm:p-6" aria-labelledby="titulo-solicitar">
            <h1 id="titulo-solicitar" class="font-display text-heading-md text-text">Receber o link de aprovação</h1>
            <p class="mt-2 mb-5 text-caption text-muted">
                Informe o número do chamado que consta na sua Ordem de Serviço e o CPF/CNPJ do titular.
                Enviamos o link aos contatos já cadastrados — por segurança, ele não aparece nesta tela.
            </p>

            <form method="post" action="<?= e(site_url('aprovacao/enviarLink')) ?>" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
                <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

                <?= component('input', [
                    'name' => 'chamado',
                    'id' => 'chamado',
                    'label' => 'Número do chamado',
                    'value' => (string) $this->input->post('chamado') !== '' ? (string) $this->input->post('chamado') : null,
                    'placeholder' => 'Ex.: CH-2026/0042',
                    'required' => true,
                    'autocomplete' => 'off',
                    'attrs' => ['maxlength' => 60, 'data-msg-vazio' => 'Informe o número do chamado.'],
                ]) ?>

                <?= component('input', [
                    'name' => 'documento',
                    'id' => 'documento',
                    'label' => 'CPF ou CNPJ do titular',
                    'value' => (string) $this->input->post('documento') !== '' ? (string) $this->input->post('documento') : null,
                    'placeholder' => 'Somente números ou com pontuação',
                    'required' => true,
                    'autocomplete' => 'off',
                    'attrs' => ['maxlength' => 20, 'inputmode' => 'numeric', 'data-msg-vazio' => 'Informe o CPF ou CNPJ do titular.'],
                ]) ?>

                <?= component('button', [
                    'label' => 'Enviar o link',
                    'type' => 'submit',
                    'size' => 'lg',
                    'icon' => 'mail',
                    'class' => 'w-full sm:w-auto sm:self-start',
                    'attrs' => ['data-rotulo-carregando' => 'Enviando…'],
                ]) ?>
            </form>

            <p class="mt-5 text-caption text-muted">Já tem o link? Ele abre direto a página de aprovação, com o prazo e o valor do orçamento.</p>
            <?php if ($emitente && ! empty($emitente->telefone)) { ?>
                <p class="mt-2 text-caption text-muted">Dúvidas? Fale com <?= e((string) $emitente->nome) ?> · <?= e((string) $emitente->telefone) ?></p>
            <?php } ?>
        </section>
<?php include APPPATH . 'views/publico/fim.php'; ?>
