<?php
/**
 * Cadastro/edição de formulário de atendimento. O módulo formularios/form
 * monta os campos dinâmicos (dados por page_data) e valida que há ao menos um.
 *
 * @var object|null $formulario
 * @var array       $etapas
 * @var array       $tipos
 * @var list<object> $campos
 */
$isEdit = ! empty($formulario);
$comOpcoes = $tiposComOpcoes ?? ['select', 'radio', 'checkbox'];
$opcoesTipoServico = [];
foreach (tipos_servico() as $k => $t) {
    $opcoesTipoServico[(string) $k] = $t['rotulo'];
}
$camposExistentes = array_map(function ($c) {
    $opcoes = $c->opcoes ? json_decode($c->opcoes, true) : [];

    return [
        'label' => $c->label,
        'tipo' => $c->tipo,
        'opcoes' => is_array($opcoes) ? implode("\n", $opcoes) : '',
        'placeholder' => $c->placeholder,
        'ajuda' => $c->ajuda,
        'obrigatorio' => (int) $c->obrigatorio,
    ];
}, $campos);
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('formularios/form') ?>>
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text"><?= $isEdit ? 'Editar formulário' : 'Novo formulário' ?></h1>
            <p class="text-caption text-muted">Defina o nome, quando o formulário aparece e os campos que o técnico preenche.</p>
        </div>
        <?= component('button', ['label' => 'Voltar', 'icon' => 'chevron-left', 'variant' => 'outline', 'href' => site_url('formularios')]) ?>
    </header>

    <?= page_data('formulario-dados', ['tipos' => $tipos, 'comOpcoes' => array_values($comOpcoes), 'campos' => $camposExistentes]) ?>

    <form action="<?= e(site_url('formularios/salvar')) ?>" method="post" id="form-formulario" class="flex flex-col gap-4">
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <?php if ($isEdit) { ?><input type="hidden" name="idFormulario" value="<?= (int) $formulario->idFormulario ?>"><?php } ?>

        <section class="flex flex-col gap-3 rounded-xl border border-border bg-surface p-4" aria-label="Dados do formulário">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-[2fr_1fr]">
                <?= component('input', ['name' => 'nome', 'id' => 'frm-nome', 'label' => 'Nome do formulário', 'required' => true, 'placeholder' => 'Ex.: Vistoria de chegada', 'value' => $isEdit ? $formulario->nome : '', 'attrs' => ['maxlength' => 150]]) ?>
                <?= component('select', ['name' => 'etapa', 'id' => 'frm-etapa', 'label' => 'Etapa do atendimento', 'options' => $etapas, 'selected' => $isEdit ? $formulario->etapa : null]) ?>
            </div>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-[1fr_1fr_8rem_auto]">
                <?= component('select', ['name' => 'tipo_servico', 'id' => 'frm-tipo', 'label' => 'Tipo de serviço', 'placeholder' => 'Todos', 'options' => $opcoesTipoServico, 'selected' => $isEdit ? ($formulario->tipo_servico ?? '') : null]) ?>
                <?= component('input', ['name' => 'descricao', 'id' => 'frm-desc', 'label' => 'Descrição (opcional)', 'placeholder' => 'Uma breve explicação exibida ao técnico', 'value' => $isEdit ? $formulario->descricao : '', 'attrs' => ['maxlength' => 255]]) ?>
                <?= component('input', ['name' => 'ordem', 'id' => 'frm-ordem', 'label' => 'Ordem', 'type' => 'number', 'value' => $isEdit ? (string) (int) $formulario->ordem : '0']) ?>
                <div class="flex flex-col justify-end">
                    <?= component('checkbox', ['name' => 'ativo', 'id' => 'form-ativo', 'label' => 'Ativo', 'value' => '1', 'checked' => ! $isEdit || (int) $formulario->ativo === 1]) ?>
                    <?= component('checkbox', ['name' => 'obrigatorio', 'id' => 'form-obrigatorio', 'label' => 'Obrigatório', 'value' => '1', 'checked' => $isEdit && (int) $formulario->obrigatorio === 1]) ?>
                </div>
            </div>
        </section>

        <section class="flex flex-col gap-3" aria-labelledby="campos-titulo">
            <div>
                <h2 id="campos-titulo" class="text-heading-sm text-text">Campos do formulário</h2>
                <p class="text-caption text-muted">Adicione os campos que o técnico vai preencher. Para <em>Seleção suspensa</em>, <em>Escolha única</em> e <em>Múltipla escolha</em>, informe uma opção por linha.</p>
            </div>
            <div id="lista-campos" class="flex flex-col gap-3"></div>
            <?= component('button', ['label' => 'Adicionar campo', 'icon' => 'plus', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-12 w-full border-dashed', 'attrs' => ['id' => 'btn-add-campo']]) ?>
            <p id="form-erro" role="alert" hidden class="text-label-md text-danger-ink"></p>
        </section>

        <div class="flex flex-wrap gap-2">
            <?= component('button', ['label' => 'Salvar formulário', 'icon' => 'save', 'type' => 'submit', 'class' => 'min-h-11']) ?>
            <?= component('button', ['label' => 'Voltar', 'variant' => 'outline', 'href' => site_url('formularios'), 'class' => 'min-h-11']) ?>
        </div>
    </form>
</div>
