<?php
/**
 * Jornadas e escalas: lista e cadastro em modal (modal-dados preenche a edição).
 *
 * @var list<object> $jornadas
 */
$dsem = [0 => 'Dom', 1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb'];
$f = fn (array $a = []) => ['form' => 'form-jornada'] + $a;
$colunas = [
    ['label' => 'Nome', 'render' => fn ($j) => (string) $j->nome],
    ['label' => 'Carga por dia', 'nowrap' => true, 'render' => fn ($j) => Rh_admin::minutosParaHoras($j->carga_diaria_min) . ' h'],
    ['label' => 'Dias', 'render' => fn ($j) => implode(', ', array_map(fn ($d) => $dsem[(int) $d] ?? $d, array_map('trim', explode(',', (string) $j->dias_semana))))],
    ['label' => 'Horário', 'nowrap' => true, 'hide_until' => 'md', 'render' => fn ($j) => $j->hora_entrada ? substr($j->hora_entrada, 0, 5) . ' - ' . substr((string) $j->hora_saida, 0, 5) : '-'],
    ['label' => 'Tolerância', 'nowrap' => true, 'hide_until' => 'lg', 'render' => fn ($j) => (int) $j->tolerancia_min . ' min'],
    ['label' => 'Situação', 'nowrap' => true, 'render' => fn ($j) => component('pill-status', $j->situacao ? ['label' => 'Ativa', 'variant' => 'success'] : ['label' => 'Inativa', 'variant' => 'neutral'])],
    ['label' => 'Ações', 'nowrap' => true, 'render' => fn ($j) => [
        component('button', ['label' => 'Editar ' . $j->nome, 'icon' => 'pencil', 'icon_only' => true, 'tone' => 'edit', 'size' => 'sm', 'attrs' => [
            'data-modal-abrir' => 'modal-jornada',
            'data-rh-dados' => rhJson([
                'id' => $j->id, 'nome' => $j->nome, 'carga_diaria_min' => Rh_admin::minutosParaHoras($j->carga_diaria_min),
                'intervalo_min' => $j->intervalo_min, 'tolerancia_min' => $j->tolerancia_min,
                'hora_entrada' => substr((string) $j->hora_entrada, 0, 5), 'hora_saida' => substr((string) $j->hora_saida, 0, 5),
                'dias_semana' => array_map('trim', explode(',', (string) $j->dias_semana)), 'situacao' => (string) $j->situacao, '_titulo' => 'Editar jornada',
            ]),
        ]]),
        component('button', ['label' => 'Excluir ' . $j->nome, 'icon' => 'trash-2', 'icon_only' => true, 'tone' => 'delete', 'size' => 'sm', 'attrs' => [
            'data-modal-abrir' => 'excluir-jornada', 'data-valor-id' => (string) $j->id, 'data-valor-nome' => (string) $j->nome,
        ]]),
    ]],
];
$checks = [];
foreach ($dsem as $n => $rot) {
    $checks[] = component('checkbox', ['name' => 'dias_semana[]', 'id' => 'jornada-dia-' . $n, 'value' => (string) $n, 'label' => $rot, 'checked' => in_array($n, [1, 2, 3, 4, 5], true), 'attrs' => $f()]);
}
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none" <?= js_module('rh/modal-dados') ?>>
    <?php $this->load->view('rh/_subnav', ['ativo' => 'jornadas']); ?>
    <?= component('page-header', ['title' => 'Jornadas e escalas', 'subtitle' => 'Modelos de jornada aplicados aos colaboradores.', 'icon' => 'history']) ?>
    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $jornadas,
        'caption' => 'Jornadas',
        'empty' => component('empty-state', [
            'title' => 'Nenhuma jornada cadastrada',
            'message' => 'Crie uma jornada para definir carga horária, dias e horários dos colaboradores.',
            'icon' => 'history',
            'action' => component('button', ['label' => 'Nova jornada', 'icon' => 'plus', 'variant' => 'outline', 'attrs' => ['data-modal-abrir' => 'modal-jornada', 'data-rh-novo' => true]]),
            'class' => 'border-0',
        ]),
    ]) ?>
</div>

<form id="form-jornada" method="post" action="<?= e(site_url('rh/salvarJornada')) ?>" hidden>
    <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
    <input type="hidden" name="id" value="">
</form>
<?= component('modal', [
    'id' => 'modal-jornada',
    'title' => 'Nova jornada',
    'attrs' => ['data-rh-formulario' => 'form-jornada'],
    'body' => [rhBloco('grid gap-4 sm:grid-cols-3', [
        rhBloco('sm:col-span-3', [component('input', ['name' => 'nome', 'id' => 'j-nome', 'label' => 'Nome', 'required' => true, 'attrs' => $f(['maxlength' => 100])])]),
        component('input', ['name' => 'carga_diaria_min', 'id' => 'j-carga', 'label' => 'Carga diária (hh:mm)', 'value' => '08:00', 'required' => true, 'placeholder' => '08:48', 'attrs' => $f(['inputmode' => 'numeric', 'pattern' => '\\d{1,2}:[0-5]\\d', 'title' => 'Horas e minutos, por exemplo 08:48'])]),
        component('input', ['name' => 'intervalo_min', 'id' => 'j-intervalo', 'label' => 'Intervalo (min)', 'type' => 'number', 'value' => 60, 'attrs' => $f(['min' => 0])]),
        component('input', ['name' => 'tolerancia_min', 'id' => 'j-tol', 'label' => 'Tolerância (min)', 'type' => 'number', 'value' => 10, 'attrs' => $f(['min' => 0])]),
        component('input', ['name' => 'hora_entrada', 'id' => 'j-entrada', 'label' => 'Entrada', 'type' => 'time', 'attrs' => $f()]),
        component('input', ['name' => 'hora_saida', 'id' => 'j-saida', 'label' => 'Saída', 'type' => 'time', 'attrs' => $f()]),
        component('select', ['name' => 'situacao', 'id' => 'j-situacao', 'label' => 'Situação', 'options' => ['1' => 'Ativa', '0' => 'Inativa'], 'attrs' => $f()]),
        rhBloco('flex flex-col gap-2 sm:col-span-3', [
            rhBloco('text-label-md text-text', ['Dias da semana'], 'p'),
            rhBloco('flex flex-wrap gap-x-5 gap-y-2', $checks),
        ]),
    ])],
    'footer' => [
        component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
        component('button', ['label' => 'Salvar', 'icon' => 'save', 'type' => 'submit', 'attrs' => ['form' => 'form-jornada']]),
    ],
]) ?>

<form id="form-excluir-jornada" method="post" action="<?= e(site_url('rh/excluirJornada')) ?>" hidden>
    <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
    <input type="hidden" name="id" value="" data-modal-de="excluir-jornada" data-modal-valor="id">
</form>
<?= component('modal-confirm', [
    'id' => 'excluir-jornada',
    'title' => 'Excluir jornada?',
    'message' => [new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'), ' será removida.'],
    'confirm_label' => 'Excluir',
    'confirm_attrs' => ['form' => 'form-excluir-jornada'],
]) ?>
