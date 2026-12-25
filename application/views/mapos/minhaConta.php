<?php
/**
 * Minha conta (#2855): dados do usuário logado, a foto (modal de envio) e a
 * troca de senha, no padrão dos formulários (#2851): POST comum, validação no
 * navegador e no servidor, erro em cada campo.
 *
 * @var object                $usuario
 * @var string                $avatar    URL da foto, ou da imagem padrão
 * @var bool                  $tem_foto
 * @var bool                  $pode_foto Permissão cUsuario (a mesma da ação de enviar)
 * @var array<string, string> $erros     oldSenha, novaSenha, confirmarSenha
 */
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$dados = array_filter([
    'Nome' => (string) $usuario->nome,
    'E-mail' => (string) $usuario->email,
    'Telefone' => (string) $usuario->telefone,
    'Celular' => (string) ($usuario->celular ?? ''),
    'Nível de acesso' => (string) $usuario->permissao,
    'Acesso expira em' => dataBr($usuario->dataExpiracao) ?: 'Sem data de expiração',
], static fn ($valor) => trim($valor) !== '');
$errosDeCampo = $erros;
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <?= component('page-header', ['icon' => 'circle-user', 'title' => 'Minha Conta', 'subtitle' => 'Seus dados, foto, aparência do painel, senha e verificação em duas etapas.']) ?>

    <?php if ($errosDeCampo !== []) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => count($errosDeCampo) === 1 ? 'Confira o campo destacado.' : 'Confira os ' . count($errosDeCampo) . ' campos destacados.']) ?>
    <?php } ?>

    <div class="grid items-start gap-4 lg:grid-cols-[20rem_minmax(0,1fr)]">
        <section class="<?= e($caixa) ?> self-start" aria-labelledby="secao-dados">
            <h2 id="secao-dados" class="sr-only">Meus dados</h2>
            <div class="flex flex-col items-center gap-1 text-center">
                <?php if ($tem_foto) { ?>
                    <img src="<?= e($avatar) ?>" alt="Sua foto" class="size-24 shrink-0 rounded-full border border-border object-cover">
                <?php } else { ?>
                    <span class="inline-flex size-24 shrink-0 items-center justify-center rounded-full bg-accent-violet-mid font-display text-heading-lg text-on-dark" aria-hidden="true"><?= e(layoutIniciais((string) $usuario->nome)) ?></span>
                <?php } ?>
                <?php if ($pode_foto) { ?>
                    <?= component('button', ['label' => $tem_foto ? 'Trocar foto' : 'Enviar foto', 'icon' => 'camera', 'variant' => 'teal', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'trocar-foto']]) ?>
                <?php } ?>
                <p class="mt-2 text-heading-sm font-semibold text-text [overflow-wrap:anywhere]"><?= e((string) $usuario->nome) ?></p>
                <p class="text-caption text-muted [overflow-wrap:anywhere]"><?= e((string) $usuario->email) ?></p>
                <?= component('pill-status', ['label' => (string) $usuario->permissao, 'variant' => 'neutral', 'dot' => false]) ?>
            </div>
            <dl class="mt-4 divide-y divide-border border-t border-border">
                <?php foreach (array_diff_key($dados, ['Nome' => 1, 'E-mail' => 1, 'Nível de acesso' => 1]) as $rotulo => $valor) { ?>
                    <div class="flex items-center justify-between gap-3 py-2">
                        <dt class="text-caption font-medium text-text"><?= e($rotulo) ?></dt>
                        <dd class="text-caption text-muted [overflow-wrap:anywhere]"><?= e($valor) ?></dd>
                    </div>
                <?php } ?>
                <div class="flex items-center justify-between gap-3 py-2">
                    <dt class="text-caption font-medium text-text">Verificação em duas etapas</dt>
                    <dd><?= component('pill-status', ['label' => $dois_fatores_ativo ? 'Ativa' : 'Desativada', 'variant' => $dois_fatores_ativo ? 'success' : 'warning']) ?></dd>
                </div>
            </dl>
        </section>

        <div class="flex min-w-0 flex-col gap-4">
        <section class="<?= e($caixa) ?>" aria-labelledby="secao-aparencia" data-conta-aparencia>
            <h2 id="secao-aparencia" class="text-heading-sm text-text">Aparência</h2>
            <p class="mt-0.5 text-caption text-muted">Vale só para você. É o mesmo que o botão de modo e a cor do tema no topo.</p>
            <div class="mt-4 grid sm:grid-cols-2 gap-2" role="group" aria-label="Modo de cor do painel">
                <?php foreach (['claro' => ['Claro', 'sun'], 'escuro' => ['Escuro', 'moon'], 'preto' => ['Preto', 'contrast'], 'sistema' => ['Como o sistema', 'monitor']] as $modo => [$rotulo, $icone]) { ?>
                    <?= component('button', [
                        'label' => $rotulo,
                        'icon' => $icone,
                        'variant' => 'outline',
                        'class' => 'w-full aria-pressed:bg-surface-subtle aria-pressed:font-semibold aria-pressed:text-text',
                        'attrs' => ['data-tema-escolher' => $modo, 'aria-pressed' => 'false'],
                    ]) ?>
                <?php } ?>
            </div>
            <p class="mt-4 text-label-md text-text">Cor do tema</p>
            <div class="mt-2 flex flex-wrap items-center gap-1" role="group" aria-label="Cor do tema">
                <?php foreach (temaCoresRotulos() as $cor => $rotulo) { ?>
                    <button type="button" data-tema-cor-escolher="<?= e($cor) ?>" aria-pressed="false" aria-label="<?= e($rotulo) ?>" title="<?= e($rotulo) ?>" class="group inline-flex size-9 items-center justify-center rounded-full border border-transparent hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring aria-pressed:border-text">
                        <span data-tema="<?= e($cor) ?>" class="inline-flex size-6 items-center justify-center rounded-full bg-primary text-on-primary"><?= icon('check', ['class' => 'size-3.5 opacity-0 group-aria-pressed:opacity-100']) ?></span>
                    </button>
                <?php } ?>
            </div>
        </section>

            <div class="grid gap-4 xl:grid-cols-2">
        <section class="<?= e($caixa) ?>" aria-labelledby="secao-senha">
            <h2 id="secao-senha" class="text-heading-sm text-text">Alterar minha senha</h2>
            <p class="mt-0.5 text-caption text-muted">A nova senha precisa de pelo menos 8 caracteres.</p>

            <form method="post" action="<?= e(site_url('mapos/alterarSenha')) ?>" novalidate class="mt-4 flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
                <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
                <div class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-2">
                    <?= component('input', [
                        'name' => 'oldSenha',
                        'label' => 'Senha atual',
                        'type' => 'password',
                        'required' => true,
                        'autocomplete' => 'current-password',
                        'error' => $errosDeCampo['oldSenha'] ?? null,
                        'attrs' => ['maxlength' => 72, 'data-msg-vazio' => 'Informe a senha atual.'],
                    ]) ?>
                    <?= component('button', ['label' => 'Mostrar senha', 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'class' => 'mt-7', 'attrs' => ['data-mostrar-senha' => 'campo-oldSenha', 'aria-controls' => 'campo-oldSenha', 'aria-pressed' => 'false']]) ?>
                </div>
                <div <?= js_module('usuarios/forca-senha') ?>>
                    <div class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-2">
                        <?= component('input', [
                            'name' => 'novaSenha',
                            'label' => 'Nova senha',
                            'type' => 'password',
                            'required' => true,
                            'autocomplete' => 'new-password',
                            'error' => $errosDeCampo['novaSenha'] ?? null,
                            'attrs' => ['data-forca-senha' => true, 'minlength' => 8, 'maxlength' => 72, 'data-msg-vazio' => 'Crie uma senha nova.', 'data-msg-invalido' => 'A senha precisa de pelo menos 8 caracteres.'],
                        ]) ?>
                        <?= component('button', ['label' => 'Mostrar senha', 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'class' => 'mt-7', 'attrs' => ['data-mostrar-senha' => 'campo-novaSenha', 'aria-controls' => 'campo-novaSenha', 'aria-pressed' => 'false']]) ?>
                    </div>
                    <progress class="mt-1 h-1.5 w-full" max="4" value="0" data-forca-barra aria-label="Segurança da senha digitada"></progress>
                    <p class="mt-1 text-caption text-muted" data-forca-texto aria-live="polite">Mínimo de 8 caracteres. Misture letras, números e símbolos.</p>
                </div>
                <?= component('input', [
                    'name' => 'confirmarSenha',
                    'label' => 'Repita a nova senha',
                    'type' => 'password',
                    'required' => true,
                    'autocomplete' => 'new-password',
                    'error' => $errosDeCampo['confirmarSenha'] ?? null,
                    'attrs' => ['maxlength' => 72, 'data-msg-vazio' => 'Repita a senha nova para confirmar.'],
                ]) ?>
                <div class="flex sm:justify-end">
                    <?= component('button', ['label' => 'Alterar senha', 'icon' => 'key-round', 'variant' => 'blue', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
                </div>
            </form>
        </section>
        <section class="<?= e($caixa) ?>" aria-labelledby="secao-2fa">
            <div class="flex flex-wrap items-center gap-2">
                <h2 id="secao-2fa" class="text-heading-sm text-text">Autenticação em dois fatores</h2>
                <?= component('pill-status', ['label' => $dois_fatores_ativo ? 'Ativada' : 'Desativada', 'variant' => $dois_fatores_ativo ? 'success' : 'neutral']) ?>
            </div>
            <p class="mt-0.5 text-caption text-muted">Além da senha, o login pede um código do aplicativo autenticador no seu celular.</p>
            <?php if ($dois_fatores_ativo) { ?>
                <p class="mt-3 text-body-md text-text">Códigos de recuperação restantes: <strong class="font-semibold"><?= e((string) (int) ($codigos_restantes ?? 0)) ?></strong></p>
                <?php if ((int) ($codigos_restantes ?? 0) <= 3) { ?>
                    <div class="mt-3"><?= component('alert', ['variant' => 'warning', 'message' => 'Restam poucos códigos de recuperação. Gere novos.']) ?></div>
                <?php } ?>
            <?php } ?>
            <div class="mt-4"><?= component('button', ['label' => $dois_fatores_ativo ? 'Gerenciar' : 'Configurar', 'icon' => 'shield-check', 'variant' => $dois_fatores_ativo ? 'dark' : 'success', 'href' => site_url('mapos/doisFatores')]) ?></div>
        </section>
            </div>
        <?php $acessosRecentes = $acessosRecentes ?? []; ?>
        <section class="<?= e($caixa) ?>" aria-labelledby="secao-acessos">
            <h2 id="secao-acessos" class="text-heading-sm text-text">Acessos recentes</h2>
            <p class="mt-0.5 text-caption text-muted">Os últimos logins da sua conta. Se algum não foi você, troque a senha.</p>
            <?php if ($acessosRecentes === []) { ?>
                <p id="acessosVazio" class="mt-4 text-body-md text-muted">Nenhum acesso registrado ainda.</p>
            <?php } else { ?>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-body-md">
                        <thead>
                            <tr class="border-b border-border bg-surface-subtle text-caption font-semibold uppercase text-muted">
                                <th scope="col" class="px-3 py-2">Data</th>
                                <th scope="col" class="px-3 py-2">Hora</th>
                                <th scope="col" class="px-3 py-2">IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border text-text">
                            <?php foreach ($acessosRecentes as $acesso) { ?>
                                <tr>
                                    <td class="px-3 py-2 tabular-nums"><?= e(dataBr((string) $acesso->data)) ?></td>
                                    <td class="px-3 py-2 tabular-nums"><?= e(substr((string) $acesso->hora, 0, 5)) ?></td>
                                    <td class="px-3 py-2 tabular-nums text-muted"><?= e((string) $acesso->ip) ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>
        </div>
    </div>
</div>

<?php if ($pode_foto) { ?>
    <form id="form-foto" method="post" action="<?= e(site_url('mapos/uploadUserImage')) ?>" enctype="multipart/form-data" hidden>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
    </form>
    <?= component('modal', [
        'id' => 'trocar-foto',
        'title' => 'Foto do usuário',
        'size' => 'sm',
        'body' => [
            new HtmlSeguro('<div class="flex flex-col gap-1.5">'),
            new HtmlSeguro('<label for="foto-arquivo" class="text-label-md text-text">Imagem <span class="text-danger-ink" aria-hidden="true">*</span></label>'),
            new HtmlSeguro('<input type="file" id="foto-arquivo" name="userfile" form="form-foto" required accept=".png,.jpg,.jpeg,.bmp" aria-describedby="foto-ajuda" class="block w-full rounded-sm border border-input bg-field px-3 py-2 text-body-md text-text file:mr-3 file:rounded-sm file:border-0 file:bg-surface-subtle file:px-3 file:py-1 file:text-label-md file:text-text focus:outline-3 focus:outline-offset-0 focus:outline-ring">'),
            new HtmlSeguro('<p id="foto-ajuda" class="text-caption text-muted">PNG, JPG ou BMP, até 2 MB. Tamanho indicado: 130 × 130 px.</p>'),
            new HtmlSeguro('</div>'),
        ],
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Enviar foto', 'icon' => 'upload', 'type' => 'submit', 'attrs' => ['form' => 'form-foto', 'data-rotulo-carregando' => 'Enviando…']]),
        ],
    ]) ?>
<?php } ?>
