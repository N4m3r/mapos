<?php
/**
 * Andamento da OS na área do cliente ("onde estamos"): as etapas de
 * Os_model::getTimeline() (aberta, agendada, em atendimento, concluída,
 * aceite, faturada, paga) numa lista ordenada. A etapa atual leva o texto em
 * peso 600 além da marca, e o estado também vai por texto para leitor de tela.
 *
 * @var array|null $timeline
 */
$timeline = $timeline ?? null;
if (empty($timeline['stages'])) {
    return;
}

$estados = ['concluida' => 'concluída', 'atual' => 'em andamento', 'pendente' => 'pendente'];
$marcas = [
    'concluida' => 'border-success-ink bg-success-soft text-success-ink',
    'atual' => 'border-info-ink bg-info-soft text-info-ink',
    'pendente' => 'border-border bg-surface-subtle text-muted',
];
?>
<section class="overflow-hidden rounded-xl border border-border bg-surface shadow-card" aria-labelledby="secao-andamento">
    <h2 id="secao-andamento" class="flex items-center gap-2 border-b border-border bg-surface-subtle px-4 py-3 text-heading-sm text-text"><?= icon('clipboard-list', ['class' => 'size-5 text-muted']) ?>Andamento da ordem de serviço</h2>
<div class="p-4 sm:p-6">

    <?php if (! empty($timeline['cancelado'])) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => 'Esta OS foi cancelada.', 'class' => 'mt-3']) ?>
    <?php } elseif (! empty($timeline['nao_realizado'])) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => 'Atendimento não realizado: aguardando reagendamento.', 'class' => 'mt-3']) ?>
    <?php } ?>

    <ol class="mt-1 grid gap-3 sm:grid-cols-2 lg:flex lg:gap-0">
        <?php foreach ($timeline['stages'] as $etapa) { ?>
            <?php
            $estado = $etapa['estado'] ?? 'pendente';
            $data = ! empty($etapa['data']) ? strtotime((string) $etapa['data']) : false;
            $dataTexto = $data ? (date('H:i', $data) === '00:00' ? date('d/m/Y', $data) : date('d/m/Y H:i', $data)) : ($estado === 'atual' ? 'em andamento' : '—');
            ?>
            <li class="relative flex items-start gap-3 lg:flex-1 lg:flex-col lg:items-center lg:gap-1 lg:text-center lg:not-first:before:absolute lg:not-first:before:top-3 lg:not-first:before:right-1/2 lg:not-first:before:left-[-50%] lg:not-first:before:-z-0 lg:not-first:before:h-0.5 lg:not-first:before:bg-border"<?= $estado === 'atual' ? ' aria-current="step"' : '' ?>>
                <span class="relative z-10 mt-0.5 inline-flex size-6 bg-surface shrink-0 items-center justify-center rounded-full border-2 <?= e($marcas[$estado] ?? $marcas['pendente']) ?>" aria-hidden="true">
                    <?= $estado === 'concluida' ? icon('check', ['class' => 'size-3.5']) : '' ?>
                </span>
                <span class="min-w-0">
                    <span class="block text-body-md <?= $estado === 'atual' ? 'font-semibold' : 'font-medium' ?> text-text"><?= e($etapa['label']) ?><span class="sr-only"><?= e(' (' . ($estados[$estado] ?? $estado) . ')') ?></span></span>
                    <span class="block text-caption text-muted"><?= e($dataTexto) ?></span>
                </span>
            </li>
        <?php } ?>
    </ol>
</div>
</section>
