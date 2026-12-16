<?php
/**
 * Andamento da OS (do fork): "onde estamos" em sete etapas (aberta, agendada,
 * em atendimento, concluída, aceite, faturada, paga), de Os_model::getTimeline().
 * Etapa concluída leva o ícone de check; a atual ganha o anel da cor de ação;
 * a pendente fica apagada. O estado nunca é só cor: cada etapa traz o rótulo e
 * a data (ou "em andamento"/"—"), e o leitor de tela recebe o estado.
 *
 * @var array{stages?: list<array<string, mixed>>, cancelado?: bool, nao_realizado?: bool}|null $timeline
 */
$timeline = $timeline ?? null;
if (empty($timeline) || empty($timeline['stages'])) {
    return;
}

$iconesDasEtapas = [
    'aberta' => 'folder-open',
    'agendada' => 'history',
    'em_atendimento' => 'wrench',
    'concluida' => 'circle-check',
    'aceite' => 'shield-check',
    'faturada' => 'receipt',
    'paga' => 'circle-dollar-sign',
];
$estadosRotulo = ['concluida' => 'concluída', 'atual' => 'etapa atual', 'pendente' => 'pendente'];
$formatarData = static function ($data): string {
    $momento = empty($data) ? false : strtotime((string) $data);
    if (! $momento) {
        return '';
    }

    return date('H:i', $momento) === '00:00' ? date('d/m/Y', $momento) : date('d/m/Y \à\s H:i', $momento);
};
?>
<section class="rounded-xl border border-border bg-surface p-4 sm:p-6" aria-labelledby="secao-andamento">
    <h2 id="secao-andamento" class="text-heading-sm text-text">Andamento da ordem de serviço</h2>
    <?php if (! empty($timeline['cancelado'])) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => 'Esta OS foi cancelada.', 'class' => 'mt-3']) ?>
    <?php } elseif (! empty($timeline['nao_realizado'])) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => 'Atendimento não realizado: aguardando reagendamento.', 'class' => 'mt-3']) ?>
    <?php } ?>
    <ol class="mt-4 grid gap-4 sm:grid-cols-4 lg:grid-cols-7" aria-label="Etapas da OS">
        <?php foreach ($timeline['stages'] as $etapa) {
            $estado = (string) ($etapa['estado'] ?? 'pendente');
            $data = $formatarData($etapa['data'] ?? null);
            $iconeEtapa = $iconesDasEtapas[$etapa['chave'] ?? ''] ?? 'circle-check';
            $classeCirculo = match ($estado) {
                'concluida' => 'bg-success-soft text-success-ink',
                'atual' => 'bg-primary-tint text-primary-strong ring-2 ring-primary',
                default => 'bg-surface-subtle text-muted',
            };
            ?>
            <li class="flex items-center gap-3 sm:flex-col sm:text-center"<?= componenteAtributos(['aria-current' => $estado === 'atual' ? 'step' : null]) ?>>
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full <?= e($classeCirculo) ?>" aria-hidden="true">
                    <?= icon($estado === 'concluida' ? 'check' : $iconeEtapa, ['class' => 'size-5']) ?>
                </span>
                <span class="min-w-0">
                    <span class="block text-label-md <?= e($estado === 'pendente' ? 'text-muted' : 'text-text') ?><?= e($estado === 'atual' ? ' font-semibold' : '') ?>"><?= e((string) ($etapa['label'] ?? '')) ?></span>
                    <span class="block text-caption text-muted"><?= e($data !== '' ? $data : ($estado === 'atual' ? 'em andamento' : '—')) ?></span>
                    <span class="sr-only"><?= e($estadosRotulo[$estado] ?? '') ?></span>
                </span>
            </li>
        <?php } ?>
    </ol>
</section>
