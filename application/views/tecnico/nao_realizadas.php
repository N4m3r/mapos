<?php
/**
 * Visitas que o técnico não conseguiu fazer: reagendar ou tentar de novo.
 * O módulo tecnico/nao-realizadas liga os dois modais (JSON, com CSRF).
 *
 * @var list<object> $ocorrencias
 * @var bool         $pode_gerenciar_motivos
 */
$this->load->view('tecnico/_topo', [
    'titulo' => 'Não deu para fazer',
    'voltar_url' => site_url('tecnico'),
]);
?>
<div class="flex flex-col gap-4" <?= js_module('tecnico/nao-realizadas') ?> data-url-base="<?= e(site_url('tecnico')) ?>">
    <p class="text-body-md text-muted">
        Visitas que não foi possível fazer. Escolha <strong class="font-semibold text-text">Reagendar</strong> para marcar outra data
        ou <strong class="font-semibold text-text">Tentar de novo</strong> para fazer o serviço agora. Nada se perde.
    </p>

    <?php if (! empty($pode_gerenciar_motivos)) { ?>
        <?= component('button', ['label' => 'Gerenciar motivos', 'icon' => 'settings', 'variant' => 'outline', 'href' => site_url('tecnico/motivos_nao_realizado'), 'class' => 'min-h-11 self-start']) ?>
    <?php } ?>

    <?php if (empty($ocorrencias)) { ?>
        <?= component('empty-state', ['title' => 'Nada pendente', 'message' => 'Tudo certo por aqui!', 'icon' => 'circle-check']) ?>
    <?php } else { ?>
        <ul class="flex flex-col gap-3">
            <?php foreach ($ocorrencias as $oc) { ?>
                <li class="flex flex-col gap-2 rounded-xl border border-border bg-surface shadow-elev-1 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <?= component('link', ['label' => 'OS ' . sprintf('%04d', (int) $oc->os_id), 'href' => site_url('tecnico/visualizar/' . (int) $oc->os_id), 'class' => 'text-label-md']) ?>
                        <?= component('pill-status', ['label' => 'Não deu para fazer', 'variant' => 'danger']) ?>
                    </div>
                    <h2 class="text-heading-sm text-text"><?= e($oc->nomeCliente ?: 'Cliente') ?></h2>
                    <?php if (! empty($oc->motivo_texto)) { ?>
                        <p class="text-body-md text-text"><span class="font-medium">Motivo:</span> <?= e($oc->motivo_texto) ?></p>
                    <?php } ?>
                    <?php if (! empty($oc->observacao)) { ?>
                        <p class="text-body-md text-muted"><?= e(character_limiter(strip_tags($oc->observacao), 120)) ?></p>
                    <?php } ?>
                    <p class="inline-flex items-center gap-2 text-caption text-muted"><?= icon('clock', ['class' => 'size-4']) ?>Registrado em <?= e(! empty($oc->data_registro) ? date('d/m/Y H:i', strtotime($oc->data_registro)) : '--') ?></p>
                    <div class="mt-1 flex flex-wrap gap-2">
                        <?= component('button', ['label' => 'Reagendar', 'icon' => 'calendar', 'variant' => 'outline', 'class' => 'min-h-11 flex-1', 'attrs' => ['data-modal-abrir' => 'reagendar-visita', 'data-valor-ocorrencia' => (string) (int) $oc->idOcorrencia]]) ?>
                        <?= component('button', ['label' => 'Tentar de novo', 'icon' => 'rotate-ccw', 'class' => 'min-h-11 flex-1', 'attrs' => ['data-modal-abrir' => 'reabrir-visita', 'data-valor-ocorrencia' => (string) (int) $oc->idOcorrencia]]) ?>
                    </div>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
</div>

<?= component('modal', [
    'id' => 'reagendar-visita',
    'title' => 'Reagendar visita',
    'size' => 'sm',
    'body' => [
        new HtmlSeguro('<input type="hidden" id="reag-ocorrencia" data-modal-valor="ocorrencia">'),
        new HtmlSeguro('<p class="mb-3 text-body-md text-muted">Escolha a nova data. A visita volta para a sua agenda.</p>'),
        component('input', ['name' => 'reag-data', 'id' => 'reag-data', 'label' => 'Nova data', 'type' => 'date', 'value' => date('Y-m-d'), 'attrs' => ['min' => date('Y-m-d')]]),
        new HtmlSeguro('<p class="mt-2 text-caption text-danger-ink" data-nr-erro hidden role="alert"></p>'),
    ],
    'footer' => [
        component('button', ['label' => 'Cancelar', 'variant' => 'outline', 'type' => 'button', 'attrs' => ['data-modal-fechar' => '']]),
        component('button', ['label' => 'Reagendar', 'icon' => 'check', 'type' => 'button', 'attrs' => ['data-nr-confirmar' => '']]),
    ],
]) ?>

<?= component('modal-confirm', [
    'id' => 'reabrir-visita',
    'title' => 'Tentar de novo?',
    'message' => [
        'A visita volta para atendimento para você fazer o serviço agora.',
        new HtmlSeguro('<input type="hidden" id="reabrir-ocorrencia" data-modal-valor="ocorrencia"><span class="mt-2 block text-danger-ink" data-nr-erro hidden role="alert"></span>'),
    ],
    'confirm_label' => 'Tentar de novo',
    'confirm_attrs' => ['type' => 'button', 'data-nr-confirmar' => ''],
]) ?>

<?php $this->load->view('tecnico/_nav', ['nav_ativo' => 'os', 'pode_ver_sistema' => isset($pode_ver_sistema) ? $pode_ver_sistema : false]); ?>
