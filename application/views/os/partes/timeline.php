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
$formatarData = static function ($data): string {
    $momento = empty($data) ? false : strtotime((string) $data);
    if (! $momento) {
        return '';
    }

    return date('H:i', $momento) === '00:00' ? date('d/m/Y', $momento) : date('d/m/Y \à\s H:i', $momento);
};
?>
<section class="rounded-lg border border-border bg-surface p-4 shadow-card" aria-labelledby="secao-andamento">
    <h2 id="secao-andamento" class="flex items-center gap-2 text-label-md font-semibold text-text"><?= icon('history', ['class' => 'size-4 text-muted']) ?>Andamento da ordem de serviço</h2>
    <?php if (! empty($timeline['cancelado'])) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => 'Esta OS foi cancelada.', 'class' => 'mt-3']) ?>
    <?php } elseif (! empty($timeline['nao_realizado'])) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => 'Atendimento não realizado: aguardando reagendamento.', 'class' => 'mt-3']) ?>
    <?php } ?>
    <div class="mt-4">
        <?php
        $passos = [];
foreach ($timeline['stages'] as $etapa) {
    $estado = (string) ($etapa['estado'] ?? 'pendente');
    $data = $formatarData($etapa['data'] ?? null);
    $passos[] = [
        'label' => (string) ($etapa['label'] ?? ''),
        'date' => $data !== '' ? $data : ($estado === 'atual' ? 'em andamento' : '—'),
        'state' => match ($estado) {
            'concluida' => 'done',
            'atual' => 'current',
            default => 'pending',
        },
        'icon' => $iconesDasEtapas[$etapa['chave'] ?? ''] ?? 'circle-check',
    ];
}
?>
        <?php /* relative: os sr-only dos passos ficam presos à rolagem do stepper (no celular alargavam a página). */ ?>
        <?= component('stepper', ['steps' => $passos, 'class' => 'relative']) ?>
    </div>
</section>
