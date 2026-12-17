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
<section class="rounded-xl border border-border bg-surface p-4 sm:p-6" aria-labelledby="secao-andamento">
    <h2 id="secao-andamento" class="text-heading-sm text-text">Andamento da ordem de serviço</h2>

    <?php if (! empty($timeline['cancelado'])) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => 'Esta OS foi cancelada.', 'class' => 'mt-3']) ?>
    <?php } elseif (! empty($timeline['nao_realizado'])) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => 'Atendimento não realizado: aguardando reagendamento.', 'class' => 'mt-3']) ?>
    <?php } ?>

    <ol class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($timeline['stages'] as $etapa) { ?>
            <?php
            $estado = $etapa['estado'] ?? 'pendente';
            $data = ! empty($etapa['data']) ? strtotime((string) $etapa['data']) : false;
            $dataTexto = $data ? (date('H:i', $data) === '00:00' ? date('d/m/Y', $data) : date('d/m/Y H:i', $data)) : ($estado === 'atual' ? 'em andamento' : '—');
            ?>
            <li class="flex items-start gap-3"<?= $estado === 'atual' ? ' aria-current="step"' : '' ?>>
                <span class="mt-0.5 inline-flex size-6 shrink-0 items-center justify-center rounded-full border-2 <?= e($marcas[$estado] ?? $marcas['pendente']) ?>" aria-hidden="true">
                    <?= $estado === 'concluida' ? icon('check', ['class' => 'size-3.5']) : '' ?>
                </span>
                <span class="min-w-0">
                    <span class="block text-body-md <?= $estado === 'atual' ? 'font-semibold' : 'font-medium' ?> text-text"><?= e($etapa['label']) ?><span class="sr-only"><?= e(' (' . ($estados[$estado] ?? $estado) . ')') ?></span></span>
                    <span class="block text-caption text-muted"><?= e($dataTexto) ?></span>
                </span>
            </li>
        <?php } ?>
    </ol>
</section>
