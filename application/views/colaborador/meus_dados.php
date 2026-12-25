<?php
/**
 * Meus dados do colaborador: leitura de nome, cargo e admissão; contato e PIX editáveis.
 * Mensagens de sucesso aparecem como toast, pela moldura.
 */
$this->load->helper('tecnico_ui');
$this->load->view('colaborador/_topo', [
    'titulo' => 'Meus Dados',
    'voltar_url' => site_url('colaborador'),
]);
?>
<div class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 rounded-xl border border-border bg-surface shadow-elev-1 p-4 text-body-md">
        <dt class="text-muted">Nome</dt><dd class="font-medium text-text"><?= e($colaborador->nome) ?></dd>
        <dt class="text-muted">Cargo</dt><dd class="text-text"><?= e($colaborador->cargo ?: '-') ?></dd>
        <dt class="text-muted">Admissão</dt><dd class="text-text"><?= e($colaborador->admissao ? date('d/m/Y', strtotime($colaborador->admissao)) : '-') ?></dd>
    </dl>

    <form method="post" action="<?= e(site_url('colaborador/meusDados')) ?>" novalidate class="flex flex-col gap-3 rounded-xl border border-border bg-surface shadow-elev-1 p-4">
        <?= tecnicoCamposOcultos(['salvar' => 1]) ?>
        <?= component('input', ['name' => 'email', 'label' => 'E-mail', 'type' => 'email', 'value' => $colaborador->email]) ?>
        <?= component('input', ['name' => 'celular', 'label' => 'Celular', 'type' => 'tel', 'value' => $colaborador->celular]) ?>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_2fr]">
            <?= component('input', ['name' => 'pix_tipo', 'label' => 'Tipo PIX', 'value' => $colaborador->pix_tipo, 'placeholder' => 'CPF, e-mail...']) ?>
            <?= component('input', ['name' => 'pix_chave', 'label' => 'Chave PIX', 'value' => $colaborador->pix_chave]) ?>
        </div>
        <?= component('button', ['label' => 'Salvar', 'icon' => 'save', 'type' => 'submit', 'class' => 'min-h-12 w-full']) ?>
    </form>
</div>
<?php $this->load->view('colaborador/_nav', ['nav_ativo' => '', 'pode_bater_ponto' => $pode_bater_ponto]); ?>
