<?php
/**
 * Motivos de "Não realizado" (cadastro simples). Mensagens de sucesso/erro
 * aparecem como toast, pela moldura (tecnico/_nav).
 *
 * @var list<object> $motivos
 */
$this->load->helper('tecnico_ui');
$this->load->view('tecnico/_topo', [
    'titulo' => 'Motivos de Não Realizado',
    'voltar_url' => site_url('tecnico/nao_realizadas'),
]);
?>
<div class="flex flex-col gap-4">
    <section class="rounded-xl border border-border bg-surface shadow-elev-1 p-4" aria-labelledby="novo-motivo">
        <h2 id="novo-motivo" class="mb-3 text-label-md text-text">Novo motivo</h2>
        <form method="post" action="<?= e(site_url('tecnico/salvar_motivo_nao_realizado')) ?>" <?= js_module('formulario/padrao') ?> novalidate class="flex items-end gap-2">
            <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
            <div class="flex-1">
                <?= component('input', ['name' => 'nome', 'label' => 'Motivo', 'placeholder' => 'Ex.: Falta de energia no local', 'required' => true, 'attrs' => ['maxlength' => 120]]) ?>
            </div>
            <?= component('button', ['label' => 'Adicionar motivo', 'icon' => 'plus', 'icon_only' => true, 'type' => 'submit', 'class' => 'min-h-11']) ?>
        </form>
    </section>

    <h2 class="text-heading-sm text-text">Motivos cadastrados</h2>

    <?php if (empty($motivos)) { ?>
        <?= component('empty-state', ['title' => 'Nenhum motivo cadastrado', 'icon' => 'inbox']) ?>
    <?php } else { ?>
        <ul class="flex flex-col gap-2">
            <?php foreach ($motivos as $m) { ?>
                <li class="flex items-center justify-between gap-3 rounded-xl border border-border bg-surface shadow-elev-1 p-3 <?= empty($m->ativo) ? 'opacity-70' : '' ?>">
                    <span class="flex min-w-0 items-center gap-2 text-body-md text-text">
                        <?= e($m->nome) ?>
                        <form method="post" action="<?= e(site_url('tecnico/' . (empty($m->ativo) ? 'reativar' : 'remover') . '_motivo_nao_realizado/' . (int) $m->idMotivo)) ?>" <?= empty($m->ativo) ? '' : 'data-confirmar="Remover este motivo? Se já foi usado, ele apenas será desativado."' ?>>
                        <?= tecnicoCsrf() ?>
                        <?php if (empty($m->ativo)) { ?>
                            <?= component('button', ['label' => 'Reativar ' . $m->nome, 'icon' => 'rotate-ccw', 'icon_only' => true, 'variant' => 'ghost', 'type' => 'submit', 'class' => 'min-h-11 min-w-11']) ?>
                        <?php } else { ?>
                            <?= component('button', ['label' => 'Remover ' . $m->nome, 'icon' => 'trash-2', 'icon_only' => true, 'variant' => 'ghost', 'type' => 'submit', 'class' => 'min-h-11 min-w-11 hover:text-danger-ink']) ?>
                        <?php } ?>
                    </form>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>

    <p class="text-caption text-muted">Motivos já usados em registros são desativados (não apagados) para preservar o histórico.</p>
</div>

<?php $this->load->view('tecnico/_nav', ['nav_ativo' => 'os', 'pode_ver_sistema' => isset($pode_ver_sistema) ? $pode_ver_sistema : false]); ?>
