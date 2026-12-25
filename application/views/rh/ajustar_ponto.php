<?php
/**
 * Ajuste de ponto de um colaborador: batidas da competência, edição, exclusão
 * e batida manual (modais). A batida manual é a ação principal da topbar.
 *
 * @var object       $colaborador
 * @var string       $competencia
 * @var list<object> $registros
 */
$lblTipo = rhTiposBatida();
$dias = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
$origens = ['manual' => 'Manual', 'whatsapp' => 'WhatsApp', 'app_offline' => 'App (sem internet)'];
$f = fn (array $a = []) => ['form' => 'form-batida'] + $a;
$csrfN = $this->security->get_csrf_token_name();
$csrfH = $this->security->get_csrf_hash();
$colunas = [
    ['label' => 'Data', 'nowrap' => true, 'render' => fn ($r) => date('d/m', strtotime($r->data_hora)) . ' ' . $dias[(int) date('w', strtotime($r->data_hora))]],
    ['label' => 'Hora', 'nowrap' => true, 'render' => fn ($r) => date('H:i', strtotime($r->data_hora))],
    ['label' => 'Tipo', 'nowrap' => true, 'render' => fn ($r) => $lblTipo[$r->tipo] ?? $r->tipo],
    ['label' => 'Origem', 'hide_until' => 'md', 'render' => fn ($r) => $origens[$r->origem] ?? 'App'],
    ['label' => 'Situação', 'nowrap' => true, 'render' => fn ($r) => component('pill-status', $r->status === 'rejeitado' ? ['label' => 'Rejeitada', 'variant' => 'danger'] : ($r->status === 'ajustado' ? ['label' => 'Ajustada', 'variant' => 'warning'] : ['label' => 'Válida', 'variant' => 'success']))],
    ['label' => 'Local', 'hide_until' => 'lg', 'render' => fn ($r) => rhBloco('flex flex-wrap items-center gap-x-2 gap-y-1', array_filter([
        $r->dentro_geofence === '1' ? component('pill-status', ['label' => 'Na área', 'variant' => 'success']) : null,
        $r->dentro_geofence === '0' ? component('pill-status', ['label' => 'Fora (' . (int) $r->distancia_metros . ' m)', 'variant' => 'danger']) : null,
        ! empty($r->latitude) && ! empty($r->longitude) ? component('link', ['label' => 'Mapa', 'href' => rhMapaUrl($r->latitude, $r->longitude), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) : null,
        ! empty($r->os_id) ? rhBloco('text-caption text-muted', ['OS #' . sprintf('%04d', $r->os_id)], 'span') : null,
        $r->face_score !== null ? rhBloco('text-caption text-muted', ['facial ' . number_format($r->face_score, 2)], 'span') : null,
    ]))],
    ['label' => 'Ações', 'nowrap' => true, 'render' => fn ($r) => [
        component('button', ['label' => 'Editar batida', 'icon' => 'pencil', 'icon_only' => true, 'tone' => 'edit', 'size' => 'sm', 'attrs' => [
            'data-modal-abrir' => 'modal-batida',
            'data-rh-dados' => rhJson(['id' => $r->id, 'data_hora' => date('Y-m-d\TH:i', strtotime($r->data_hora)), 'tipo' => $r->tipo, 'status' => in_array($r->status, ['valido', 'rejeitado'], true) ? $r->status : 'ajustado', '_titulo' => 'Editar batida', '_action' => site_url('rh/editarBatida')]),
        ]]),
        component('button', ['label' => 'Excluir batida', 'icon' => 'trash-2', 'icon_only' => true, 'tone' => 'delete', 'size' => 'sm', 'attrs' => [
            'data-modal-abrir' => 'excluir-batida', 'data-valor-id' => (string) $r->id,
        ]]),
    ]],
];
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none" <?= js_module('rh/modal-dados') ?>>
    <?php $this->load->view('rh/_subnav', ['ativo' => 'colaboradores']); ?>
    <?= component('page-header', ['title' => 'Ajustar ponto', 'subtitle' => 'Colaborador: ' . ($colaborador->nome) . '. Corrija as batidas do dia.', 'icon' => 'clock']) ?>

    <div class="flex flex-wrap items-end justify-between gap-3" <?= js_module('rh/navegacao') ?>>
        <div class="w-full max-w-xs" data-rh-ir-base="<?= e(site_url('rh/ajustarPonto/' . $colaborador->id) . '/') ?>">
            <?= component('input', ['name' => 'competencia', 'label' => 'Competência', 'type' => 'month', 'value' => $competencia, 'attrs' => ['data-rh-ir-valor' => true]]) ?>
        </div>
        <?= component('button', ['label' => 'Batida manual', 'icon' => 'plus', 'variant' => 'success', 'attrs' => ['data-modal-abrir' => 'modal-batida', 'data-rh-novo' => true]]) ?>
    </div>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $registros,
        'caption' => 'Batidas da competência',
        'empty' => 'Nenhuma batida nesta competência.',
    ]) ?>

    <div class="flex flex-wrap gap-2">
        <?= component('button', ['label' => 'Voltar à ficha', 'icon' => 'chevron-left', 'variant' => 'orange', 'href' => site_url('rh/ficha/' . $colaborador->id)]) ?>
        <?= component('button', ['label' => 'Ver espelho', 'icon' => 'file-text', 'variant' => 'dark', 'href' => site_url('rh/espelho/' . $colaborador->id . '/' . $competencia)]) ?>
    </div>
</div>

<form id="form-batida" method="post" action="<?= e(site_url('rh/registrarPontoManual')) ?>" hidden>
    <input type="hidden" name="<?= e($csrfN) ?>" value="<?= e($csrfH) ?>">
    <input type="hidden" name="id" value="">
    <input type="hidden" name="colaborador_id" value="<?= (int) $colaborador->id ?>">
    <input type="hidden" name="competencia" value="<?= e($competencia) ?>">
</form>
<?= component('modal', [
    'id' => 'modal-batida',
    'title' => 'Nova batida manual',
    'size' => 'sm',
    'attrs' => ['data-rh-formulario' => 'form-batida', 'data-acao-nova' => site_url('rh/registrarPontoManual')],
    'body' => [rhBloco('flex flex-col gap-4', [
        component('input', ['name' => 'data_hora', 'id' => 'b-dt', 'label' => 'Data e hora', 'type' => 'datetime-local', 'required' => true, 'attrs' => $f()]),
        component('select', ['name' => 'tipo', 'id' => 'b-tipo', 'label' => 'Tipo', 'options' => $lblTipo, 'attrs' => $f()]),
        component('select', ['name' => 'status', 'id' => 'b-status', 'label' => 'Situação (só ao editar)', 'options' => ['ajustado' => 'Ajustado', 'valido' => 'Válido', 'rejeitado' => 'Rejeitado (desconsiderar)'], 'attrs' => $f()]),
    ])],
    'footer' => [
        component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
        component('button', ['label' => 'Salvar', 'icon' => 'save', 'type' => 'submit', 'variant' => 'outline', 'attrs' => ['form' => 'form-batida']]),
    ],
]) ?>

<form id="form-excluir-batida" method="post" action="<?= e(site_url('rh/excluirBatida')) ?>" hidden>
    <input type="hidden" name="<?= e($csrfN) ?>" value="<?= e($csrfH) ?>">
    <input type="hidden" name="id" value="" data-modal-de="excluir-batida" data-modal-valor="id">
    <input type="hidden" name="colaborador_id" value="<?= (int) $colaborador->id ?>">
    <input type="hidden" name="competencia" value="<?= e($competencia) ?>">
</form>
<?= component('modal-confirm', [
    'id' => 'excluir-batida',
    'title' => 'Excluir batida?',
    'message' => 'A batida será removida do espelho de ponto.',
    'confirm_label' => 'Excluir',
    'confirm_attrs' => ['form' => 'form-excluir-batida'],
]) ?>
