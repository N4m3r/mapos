<?php
/**
 * Perfil do técnico: resumo do mês, dados de trabalho, contato editável e atalhos.
 *
 * @var object      $usuario
 * @var object|null $colab
 * @var list<object> $equipes
 * @var string      $mes_ref
 * @var int         $os_mes
 * @var int         $pontos_mes
 */
$this->load->view('tecnico/_topo', [
    'titulo' => 'Meu perfil',
    'header_sub' => 'Seus dados e atalhos',
]);
$this->load->helper('menu_tecnico');

$menu = menu_tecnico_dados(true);
$campo = static fn ($v) => new HtmlSeguro(trim((string) $v) !== '' ? e((string) $v) : '<span class="text-muted">não informado</span>');
$pode_rh = $this->permission->checkPermission($this->session->userdata('permissao'), 'vAreaColaborador') && $colab;
?>
<div class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
    <section class="flex items-center gap-4 rounded-xl border border-border bg-surface shadow-elev-1 p-4">
        <?php if ($menu['foto_url']) { ?>
            <img class="size-16 shrink-0 rounded-full object-cover" src="<?= e($menu['foto_url']) ?>" alt="Sua foto">
        <?php } else { ?>
            <span class="inline-flex size-16 shrink-0 items-center justify-center rounded-full bg-surface-subtle text-heading-sm text-text" aria-hidden="true"><?= e($menu['iniciais']) ?></span>
        <?php } ?>
        <div class="min-w-0">
            <h2 class="text-heading-sm text-text"><?= e($usuario->nome ?? $menu['nome']) ?></h2>
            <?php if ($menu['cargo'] !== '') { ?><p class="text-body-md text-muted"><?= e($menu['cargo']) ?></p><?php } ?>
            <p class="text-caption break-all text-muted"><?= e($usuario->email ?? '') ?></p>
        </div>
    </section>

    <section aria-labelledby="perfil-mes" class="flex flex-col gap-2">
        <h2 id="perfil-mes" class="inline-flex items-center gap-2 text-lg font-extrabold text-text"><?= icon('calendar', ['class' => 'size-5 text-azulescuro-ink']) ?>Neste mês (<?= e($mes_ref) ?>)</h2>
        <div class="grid grid-cols-2 gap-3">
            <?= component('kpi-card', ['flat' => true, 'label' => 'OS atendidas', 'value' => (int) $os_mes, 'icon' => 'file-text', 'accent' => 'success']) ?>
            <?= component('kpi-card', ['flat' => true, 'label' => 'Pontos avançados', 'value' => (int) $pontos_mes, 'icon' => 'circle-check', 'accent' => 'info']) ?>
        </div>
    </section>

    <section aria-labelledby="perfil-trabalho" class="flex flex-col gap-2">
        <h2 id="perfil-trabalho" class="inline-flex items-center gap-2 text-lg font-extrabold text-text"><?= icon('wrench', ['class' => 'size-5 text-azulescuro-ink']) ?>Trabalho</h2>
        <div class="flex flex-col gap-3 rounded-xl border border-border bg-surface shadow-elev-1 p-4">
            <?php if ($colab) { ?>
                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-body-md">
                    <dt class="text-muted">Função / cargo</dt><dd class="text-text"><?= componenteConteudo($campo($colab->cargo ?? '')) ?></dd>
                    <dt class="text-muted">Unidade</dt><dd class="text-text"><?= componenteConteudo($campo($colab->nome_unidade ?? '')) ?></dd>
                    <dt class="text-muted">Jornada</dt><dd class="text-text"><?= componenteConteudo($campo($colab->nome_jornada ?? '')) ?></dd>
                </dl>
            <?php } else { ?>
                <p class="text-body-md text-muted">Seu usuário ainda não está vinculado a um cadastro de RH. Peça ao administrador.</p>
            <?php } ?>
            <h3 class="text-label-md text-text">Equipes de obra</h3>
            <?php if (! empty($equipes)) { ?>
                <ul class="flex flex-col gap-1 text-body-md">
                    <?php foreach ($equipes as $eq) { ?>
                        <li class="flex justify-between gap-2"><span class="text-text"><?= e($eq->nome) ?></span><span class="text-muted"><?= ! empty($eq->encarregado) ? 'Encarregado' : 'Membro' ?></span></li>
                    <?php } ?>
                </ul>
            <?php } else { ?>
                <p class="text-body-md text-muted">Você não está em nenhuma equipe ativa.</p>
            <?php } ?>
        </div>
    </section>

    <section aria-labelledby="perfil-contato" class="flex flex-col gap-2">
        <h2 id="perfil-contato" class="inline-flex items-center gap-2 text-lg font-extrabold text-text"><?= icon('phone', ['class' => 'size-5 text-azulescuro-ink']) ?>Contato</h2>
        <form method="post" action="<?= e(site_url('tecnico/salvar_perfil')) ?>" novalidate class="flex flex-col gap-3 rounded-xl border border-border bg-surface shadow-elev-1 p-4">
            <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
            <?= component('input', ['name' => 'telefone', 'label' => 'Telefone', 'type' => 'tel', 'value' => menu_tecnico_telefone($usuario->telefone ?? '')['valor'], 'placeholder' => '(11) 3456-7890', 'autocomplete' => 'tel', 'attrs' => ['maxlength' => 20, 'inputmode' => 'tel']]) ?>
            <?= component('input', ['name' => 'celular', 'label' => 'Celular', 'type' => 'tel', 'value' => menu_tecnico_telefone($usuario->celular ?? '')['valor'], 'placeholder' => '(11) 91234-5678', 'autocomplete' => 'tel', 'attrs' => ['maxlength' => 20, 'inputmode' => 'tel']]) ?>
            <p class="text-caption text-muted">Nome, e-mail e dados de RH só podem ser alterados pelo administrador ou pelo RH.</p>
            <?= component('button', ['label' => 'Salvar contato', 'icon' => 'save', 'variant' => 'blue', 'size' => 'xl', 'block' => true, 'type' => 'submit']) ?>
        </form>
    </section>

    <section aria-labelledby="perfil-atalhos" class="flex flex-col gap-2">
        <h2 id="perfil-atalhos" class="inline-flex items-center gap-2 text-lg font-extrabold text-text"><?= icon('link', ['class' => 'size-5 text-azulescuro-ink']) ?>Atalhos</h2>
        <div class="flex flex-col gap-2">
            <?= component('button', ['label' => 'Alterar senha (Minha conta)', 'icon' => 'key-round', 'variant' => 'outline', 'size' => 'xl', 'block' => true, 'href' => site_url('mapos/minhaConta')]) ?>
            <?php if ($pode_rh) { ?>
                <?= component('button', ['label' => 'Meus dados de RH', 'icon' => 'id-card', 'variant' => 'outline', 'size' => 'xl', 'block' => true, 'href' => site_url('colaborador/meusDados')]) ?>
            <?php } ?>
        </div>
    </section>
</div>

<?php $this->load->view('tecnico/_nav', ['nav_ativo' => '', 'pode_ver_sistema' => isset($pode_ver_sistema) ? $pode_ver_sistema : false]); ?>
