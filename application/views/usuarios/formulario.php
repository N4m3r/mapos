<?php
/**
 * Formulário de usuário, para cadastrar e editar (#2846), no padrão dos
 * formulários da v5 (#2851, views/clientes/formulario.php).
 *
 * - Obrigatórios: nome, CPF, e-mail, telefone, situação, grupo e, ao
 *   cadastrar, a senha (mínimo de 8 caracteres). Endereço e RG são opcionais.
 * - Ao editar, a senha em branco mantém a atual.
 * - O módulo usuarios/formulario (o mesmo dos clientes) preenche o endereço
 *   pelo CEP.
 * - O administrador principal e o próprio usuário logado não podem ser
 *   desativados (a situação fica bloqueada).
 *
 * @var object|null           $usuario  null ao cadastrar
 * @var array<string, string> $valores  usuarioValoresDoFormulario()
 * @var array<string, string> $erros
 * @var array<string, string> $grupos   id => nome
 * @var bool                  $protegido
 * @var bool                  $dois_fatores_ativo  O usuário editado tem o 2FA ativo (botão de redefinir)
 * @var int                   $bloqueio_segundos   Tempo que falta do bloqueio por tentativas de senha (0 = livre)
 */
$editando = $usuario !== null;
$erroGeral = $erros['_geral'] ?? null;
$errosDeCampo = array_diff_key($erros, ['_geral' => true]);

$campo = static fn (string $nome, array $props) => $props + [
    'name' => $nome,
    'value' => ($valores[$nome] ?? '') !== '' ? $valores[$nome] : null,
    'error' => $errosDeCampo[$nome] ?? null,
];

$caixa = 'min-w-0 border-t border-border pt-4';
$grade = 'mt-4 grid gap-4 sm:grid-cols-2';
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('usuarios/formulario') ?>>
  <section class="rounded-xl border border-border bg-surface p-4 shadow-card sm:p-6">
    <?= component('page-header', ['icon' => 'users', 'title' => $editando ? 'Editar usuário' : 'Novo usuário', 'subtitle' => $editando ? $usuario->nome : 'Quem entra no painel. O grupo define o que a pessoa pode ver e fazer.']) ?>

    <?php if ($erroGeral !== null) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => $erroGeral]) ?>
    <?php } elseif ($errosDeCampo !== []) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => count($errosDeCampo) === 1 ? 'Confira o campo destacado.' : 'Confira os ' . count($errosDeCampo) . ' campos destacados.']) ?>
    <?php } ?>

    <form method="post" action="<?= e(current_url()) ?>" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-dados">
            <h2 id="secao-dados" class="border-b border-border pb-1 text-label-md font-semibold text-text">Dados pessoais</h2>
            <div class="<?= e($grade) ?>">
                <div class="sm:col-span-2">
                    <?= component('input', $campo('nome', ['label' => 'Nome', 'required' => true, 'autocomplete' => 'name', 'attrs' => ['maxlength' => 80, 'autofocus' => ! $editando, 'data-msg-vazio' => 'Informe o nome.']])) ?>
                </div>
                <?= component('input', $campo('cpf', ['label' => 'CPF', 'required' => true, 'attrs' => ['data-mascara' => 'documento', 'maxlength' => 20, 'inputmode' => 'numeric', 'autocomplete' => 'off', 'data-msg-vazio' => 'Informe o CPF.']])) ?>
                <?= component('input', $campo('rg', ['label' => 'RG', 'attrs' => ['maxlength' => 20]])) ?>
                <?= component('input', $campo('telefone', ['label' => 'Telefone', 'type' => 'tel', 'required' => true, 'autocomplete' => 'tel', 'attrs' => ['data-mascara' => 'telefone', 'maxlength' => 20, 'data-msg-vazio' => 'Informe o telefone.']])) ?>
                <?= component('input', $campo('celular', ['label' => 'Celular', 'type' => 'tel', 'autocomplete' => 'tel', 'attrs' => ['data-mascara' => 'telefone', 'maxlength' => 20]])) ?>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-acesso">
            <h2 id="secao-acesso" class="border-b border-border pb-1 text-label-md font-semibold text-text">Acesso</h2>
            <div class="<?= e($grade) ?>">
                <?= component('input', $campo('email', ['label' => 'E-mail', 'type' => 'email', 'required' => true, 'autocomplete' => 'username', 'help' => 'Usado para entrar no painel.', 'attrs' => ['maxlength' => 80, 'data-msg-vazio' => 'Informe o e-mail.']])) ?>
                <div <?= js_module('usuarios/forca-senha') ?>>
                <div class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-2">
                    <?= component('input', [
                        'name' => 'senha',
                        'label' => 'Senha',
                        'type' => 'password',
                        'required' => ! $editando,
                        'autocomplete' => 'new-password',
                        'error' => $errosDeCampo['senha'] ?? null,
                        'help' => $editando ? 'Deixe em branco para manter a senha atual. Mínimo de 8 caracteres.' : null,
                        'attrs' => ['data-forca-senha' => true, 'minlength' => USUARIO_SENHA_MINIMA, 'data-msg-vazio' => 'Informe a senha.', 'data-msg-invalido' => 'A senha tem pelo menos 8 caracteres.'],
                    ]) ?>
                    <?= component('button', ['label' => 'Mostrar senha', 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'class' => 'mt-7', 'attrs' => ['data-mostrar-senha' => 'campo-senha', 'aria-controls' => 'campo-senha', 'aria-pressed' => 'false']]) ?>
                </div>
                <progress class="mt-1 h-1.5 w-full" max="4" value="0" data-forca-barra aria-label="Segurança da senha digitada"></progress>
                <p class="mt-1 text-caption text-muted" data-forca-texto aria-live="polite"><?= e($editando ? '' : 'Mínimo de 8 caracteres. Misture letras, números e símbolos.') ?></p>
                </div>
                <?= component('select', [
                    'name' => 'permissoes_id',
                    'label' => 'Grupo de permissão',
                    'required' => true,
                    'placeholder' => 'Escolha',
                    'options' => $grupos,
                    'selected' => $valores['permissoes_id'] !== '' ? $valores['permissoes_id'] : null,
                    'error' => $errosDeCampo['permissoes_id'] ?? null,
                    'help' => 'Os grupos ficam em Configurações > Permissões.',
                    'attrs' => ['data-msg-vazio' => 'Escolha o grupo de permissão.'],
                ]) ?>
                <?= component('select', [
                    'name' => 'situacao',
                    'label' => 'Situação',
                    'required' => true,
                    'options' => ['1' => 'Ativo', '0' => 'Inativo'],
                    'selected' => $valores['situacao'] !== '' ? $valores['situacao'] : '1',
                    'error' => $errosDeCampo['situacao'] ?? null,
                    'disabled' => $protegido,
                    'help' => $protegido ? 'Este usuário não pode ser desativado.' : 'Inativo não entra no painel.',
                ]) ?>
                <?php if ($protegido) { ?>
                    <input type="hidden" name="situacao" value="1">
                <?php } ?>
                <?= component('input', $campo('dataExpiracao', ['label' => 'Acesso até', 'type' => 'date', 'help' => 'Opcional. Depois desta data o login é negado.'])) ?>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-endereco">
            <h2 id="secao-endereco" class="border-b border-border pb-1 text-label-md font-semibold text-text">Endereço</h2>
            <p class="mt-0.5 text-caption text-muted">Opcional. Digite o CEP para preencher o resto.</p>
            <div class="<?= e($grade) ?>">
                <?= component('input', $campo('cep', ['label' => 'CEP', 'autocomplete' => 'postal-code', 'attrs' => ['data-mascara' => 'cep', 'inputmode' => 'numeric', 'maxlength' => 9]])) ?>
                <div class="hidden sm:block" aria-hidden="true"></div>
                <?= component('input', $campo('rua', ['label' => 'Rua', 'autocomplete' => 'address-line1', 'attrs' => ['maxlength' => 70]])) ?>
                <?= component('input', $campo('numero', ['label' => 'Número', 'attrs' => ['maxlength' => 15]])) ?>
                <?= component('input', $campo('bairro', ['label' => 'Bairro', 'attrs' => ['maxlength' => 45]])) ?>
                <div class="grid grid-cols-[minmax(0,1fr)_7rem] gap-4">
                    <?= component('input', $campo('cidade', ['label' => 'Cidade', 'autocomplete' => 'address-level2', 'attrs' => ['maxlength' => 45]])) ?>
                    <?= component('select', [
                        'name' => 'estado',
                        'label' => 'UF',
                        'placeholder' => '—',
                        'options' => array_combine(array_keys(ufsDoBrasil()), array_keys(ufsDoBrasil())),
                        'selected' => $valores['estado'] !== '' ? strtoupper($valores['estado']) : null,
                        'error' => $errosDeCampo['estado'] ?? null,
                        'attrs' => ['autocomplete' => 'address-level1'],
                    ]) ?>
                </div>
            </div>
        </section>

        <div class="flex flex-wrap justify-center gap-2 border-t border-border pt-4">
            <?= component('button', ['label' => $editando ? 'Salvar alterações' : 'Adicionar', 'icon' => 'save', 'variant' => 'success', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
            <?= component('button', ['label' => 'Voltar', 'icon' => 'rotate-ccw', 'variant' => 'orange', 'href' => site_url('usuarios')]) ?>
        </div>
    </form>
  </section>

    <?php if ($editando) { ?>
        <?php
        [$forcaTexto, $forcaClasse] = senha_forca_rotulo($usuario->senha_forca ?? null);
        $variantesForca = ['perigo' => 'danger', 'alerta' => 'warning', 'info' => 'info', 'sucesso' => 'success', 'neutro' => 'neutral'];
        $bloqueioMin = (int) ceil((int) ($bloqueio_segundos ?? 0) / 60);
        $temporaria = ! empty($usuario->senha_temporaria);
        ?>
        <section class="rounded-xl border border-border bg-surface p-4 sm:p-6" aria-labelledby="secao-acesso">
            <h2 id="secao-acesso" class="text-heading-sm text-text">Acesso e senha</h2>
            <dl class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-caption text-muted">Cadastrado em</dt>
                    <dd class="text-body-md text-text"><?= e(dataBr($usuario->dataCadastro ?? null) ?: '—') ?></dd>
                </div>
                <div>
                    <dt class="text-caption text-muted">Último acesso</dt>
                    <dd class="text-body-md text-text"><?= e(dataBr($usuario->ultimo_acesso ?? null) ?: 'Nunca entrou') ?></dd>
                </div>
                <div>
                    <dt class="text-caption text-muted">Segurança da senha</dt>
                    <dd><?= component('pill-status', ['label' => $forcaTexto . ($temporaria ? ' (temporária)' : ''), 'variant' => $temporaria ? 'warning' : ($variantesForca[$forcaClasse] ?? 'neutral')]) ?></dd>
                </div>
                <div>
                    <dt class="text-caption text-muted">Tentativas de senha</dt>
                    <dd class="text-body-md text-text"><?= $bloqueioMin > 0 ? e('Bloqueado por mais ' . $bloqueioMin . ' min') : 'Sem bloqueio' ?></dd>
                </div>
            </dl>
            <?php if ($bloqueioMin > 0) { ?>
                <form method="post" action="<?= e(site_url('usuarios/liberarAcesso')) ?>" class="mt-4">
                    <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
                    <input type="hidden" name="id" value="<?= e((string) $usuario->idUsuarios) ?>">
                    <input type="hidden" name="voltar" value="editar">
                    <?= component('button', ['label' => 'Liberar acesso', 'icon' => 'key-round', 'variant' => 'outline', 'type' => 'submit']) ?>
                </form>
            <?php } ?>
        </section>
    <?php } ?>

    <?php if ($editando && ! empty($dois_fatores_ativo)) { ?>
        <section class="rounded-xl border border-border bg-surface p-4 sm:p-6" aria-labelledby="secao-2fa">
            <div class="flex flex-wrap items-center gap-2">
                <h2 id="secao-2fa" class="text-heading-sm text-text">Autenticação em dois fatores</h2>
                <?= component('pill-status', ['label' => 'Ativada', 'variant' => 'success']) ?>
            </div>
            <p class="mt-1 text-caption text-muted">Códigos de recuperação restantes: <strong class="font-medium text-text"><?= e((string) (int) ($codigos_restantes ?? 0)) ?></strong>.</p>
            <?php if ((int) ($codigos_restantes ?? 0) <= 3) { ?>
                <div class="mt-3"><?= component('alert', ['variant' => 'warning', 'message' => 'Restam poucos códigos. Peça à pessoa para gerar novos em Minha conta antes de acabar.']) ?></div>
            <?php } ?>
            <p class="mt-3 text-caption text-muted">Se este usuário perdeu o celular e os códigos de recuperação, redefina: ele volta a entrar só com a senha (e, se o grupo exigir o 2FA, ativa de novo).</p>
            <div class="mt-4">
                <?= component('button', ['label' => 'Redefinir o 2FA', 'icon' => 'shield-off', 'variant' => 'outline', 'attrs' => ['data-modal-abrir' => 'redefinir-2fa']]) ?>
            </div>
        </section>
        <form id="form-redefinir-2fa" method="post" action="<?= e(site_url('usuarios/redefinirDoisFatores')) ?>" hidden>
            <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
            <input type="hidden" name="id" value="<?= e((string) $usuario->idUsuarios) ?>">
        </form>
        <?= component('modal-confirm', ['id' => 'redefinir-2fa', 'title' => 'Redefinir o 2FA deste usuário?', 'message' => 'O 2FA e os códigos de recuperação dele são apagados. Faça isso só depois de confirmar quem está pedindo.', 'confirm_label' => 'Redefinir', 'icon' => 'triangle-alert', 'confirm_attrs' => ['form' => 'form-redefinir-2fa']]) ?>
    <?php } ?>
</div>
