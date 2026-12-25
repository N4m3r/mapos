<?php
/**
 * Login da área do cliente (v5), como superfície de entrada do DESIGN.md
 * (#2918). Mesma moldura do login do painel (views/entrada/inicio.php e
 * fim.php), com o acesso da equipe na top nav em button-ghost-on-dark. Os
 * adesivos (celular e caixa, #2919) são decorativos, ficam na coluna do
 * título, fora do card, e somem no celular.
 *
 * O envio usa o mesmo módulo do painel, assets/js/modules/login/formulario.js:
 * mine/login responde no mesmo contrato {result, message, MAPOS_TOKEN}.
 *
 * @var string|null $erro     Mensagem de erro vinda de um redirect (flashdata)
 * @var string|null $sucesso  Mensagem de sucesso (cadastro, troca de senha)
 * @var string      $email    E-mail para preencher o campo (mine?e=...)
 */
$entrada = [
    'titulo' => 'Área do cliente',
    'secundaria' => ['label' => 'Acesso da equipe', 'href' => site_url('login'), 'icon' => 'log-in'],
];
include APPPATH . 'views/entrada/inicio.php';
?>
    <main class="mx-auto grid w-full max-w-6xl flex-1 items-center gap-8 px-4 py-6 lg:grid-cols-[1fr_26rem] lg:gap-16 lg:px-8 lg:py-12">
        <section class="relative flex flex-col items-start gap-4">
            <span class="inline-flex items-center gap-2 rounded-xs border border-danger bg-night px-2 py-1 font-mono text-caption tracking-wide text-on-dark uppercase"><span class="size-2 rounded-full bg-danger" aria-hidden="true"></span>Portal online</span>
            <h1 class="font-display text-display-hero-sm font-bold text-on-dark sm:text-display-large xl:text-display-hero">
                Área do<br><span class="text-accent-lime">Cliente</span>
            </h1>
            <p class="max-w-xl text-body-lg text-on-dark-muted">Acompanhe suas ordens de serviço, orçamentos e cobranças em um só lugar, a qualquer hora.</p>
            <ul class="flex flex-wrap gap-2 max-sm:hidden">
                <?php foreach ([['wrench', 'Status das OS em tempo real'], ['receipt', 'Orçamentos e cobranças'], ['shield-check', 'Documentos protegidos']] as [$icone, $texto]) { ?>
                    <li class="inline-flex items-center gap-2 rounded-md border border-hairline-violet bg-night px-3 py-1.5 text-caption text-on-dark"><?= icon($icone, ['class' => 'size-4 text-accent-lime']) ?><?= e($texto) ?></li>
                <?php } ?>
            </ul>
        </section>

        <section class="superficie-entrada relative w-full rounded-xxl border border-hairline-violet bg-night p-6 text-text sm:p-8" aria-labelledby="titulo-login">
            <?php /* Cantos de "visor" da câmera, como o cartão do login da versão anterior. */ ?>
            <span class="pointer-events-none absolute top-2 left-2 size-4 rounded-tl-md border-t-2 border-l-2 border-info" aria-hidden="true"></span>
            <span class="pointer-events-none absolute top-2 right-2 size-4 rounded-tr-md border-t-2 border-r-2 border-info" aria-hidden="true"></span>
            <span class="pointer-events-none absolute bottom-2 left-2 size-4 rounded-bl-md border-b-2 border-l-2 border-info" aria-hidden="true"></span>
            <span class="pointer-events-none absolute right-2 bottom-2 size-4 rounded-br-md border-r-2 border-b-2 border-info" aria-hidden="true"></span>
            <div class="mb-6 text-center">
                <h2 id="titulo-login" class="font-display text-heading-md text-text">Bem-vindo de volta</h2>
                <p class="text-caption text-muted">Entre com seus dados de acesso</p>
            </div>
            <?php if (! empty($sucesso)) { ?>
                <div class="mb-4"><?= component('alert', ['message' => (string) $sucesso, 'variant' => 'success']) ?></div>
            <?php } ?>

            <form id="formLogin" method="post" action="<?= e(site_url('mine/login?ajax=true')) ?>" novalidate class="flex flex-col gap-4" <?= js_module('login/formulario') ?> data-destino="<?= e(site_url('mine/painel')) ?>">
                <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

                <div data-login-mensagem<?= empty($erro) ? ' hidden' : '' ?>>
                    <?= component('alert', ['message' => new HtmlSeguro('<span data-login-texto>' . e($erro ?? '') . '</span>'), 'variant' => 'danger']) ?>
                </div>

                <?= component('input', [
                    'name' => 'email',
                    'id' => 'email',
                    'label' => 'E-mail',
                    'type' => 'email',
                    'value' => ($email ?? '') !== '' ? $email : null,
                    'required' => true,
                    'autocomplete' => 'username',
                    'placeholder' => 'voce@email.com.br',
                    'attrs' => ['autofocus' => ($email ?? '') === '', 'inputmode' => 'email', 'data-msg-vazio' => 'Informe o e-mail.', 'data-msg-invalido' => 'Informe um e-mail válido.'],
                ]) ?>

                <?= component('input', [
                    'name' => 'senha',
                    'id' => 'senha',
                    'label' => 'Senha',
                    'type' => 'password',
                    'required' => true,
                    'autocomplete' => 'current-password',
                    'attrs' => ['autofocus' => ($email ?? '') !== '', 'data-msg-vazio' => 'Informe a senha.'],
                ]) ?>

                <?= component('button', [
                    'label' => 'Acessar',
                    'type' => 'submit',
                    'size' => 'lg',
                    'icon' => 'chevron-right',
                    'variant' => 'blue',
                    'id' => 'btn-acessar',
                    // DESIGN.md: na superfície de entrada o button-primary leva o halo nível 3.
                    'class' => 'mt-2 w-full shadow-elev-3',
                    'attrs' => ['data-rotulo-carregando' => 'Entrando…'],
                ]) ?>
            </form>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 text-body-md">
                <a href="<?= e(site_url('mine/resetarSenha')) ?>" class="rounded-xs text-on-dark underline underline-offset-4 hover:decoration-2 focus-visible:outline-3 focus-visible:outline-ring max-sm:inline-flex max-sm:min-h-11 max-sm:items-center">Esqueceu a senha?</a>
                <a href="<?= e(site_url('mine/cadastrar')) ?>" class="rounded-xs text-on-dark underline underline-offset-4 hover:decoration-2 focus-visible:outline-3 focus-visible:outline-ring max-sm:inline-flex max-sm:min-h-11 max-sm:items-center">Criar conta</a>
            </div>
        </section>
    </main>
<?php include APPPATH . 'views/entrada/fim.php'; ?>
