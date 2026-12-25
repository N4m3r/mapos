<?php
/**
 * Início da Área do Colaborador: banco de horas, extras, batidas de hoje e atalhos.
 */
$this->load->view('colaborador/_topo', [
    'titulo' => 'Minha Área',
    'header_sub' => $colaborador->nome,
]);
$labels = ['entrada' => 'Entrada', 'saida' => 'Saída', 'inicio_intervalo' => 'Início intervalo', 'fim_intervalo' => 'Fim intervalo'];
$mes = $totais_mes ?? [];
$sem = $totais_semana ?? [];
$extraTotal = (int) ($mes['minutos_extras_50'] ?? 0) + (int) ($mes['minutos_extras_100'] ?? 0);
$saldoNegativo = ($mes['saldo_banco_min'] ?? 0) < 0;
?>
<div class="flex flex-col gap-4">
    <?php if ($pode_bater_ponto) { ?>
        <?= component('button', ['label' => 'Bater ponto', 'icon' => 'fingerprint', 'variant' => 'teal', 'size' => 'xl', 'block' => true, 'href' => site_url('ponto')]) ?>
    <?php } ?>

    <?php if (empty($ponto_inicio)) { ?>
        <?= component('alert', ['variant' => 'info', 'message' => new HtmlSeguro('O controle de faltas ainda não foi iniciado pelo RH. Seus dias sem batida <strong>não geram dívida</strong> no banco de horas.')]) ?>
    <?php } ?>

    <div class="grid grid-cols-2 gap-3">
        <?= component('kpi-card', ['flat' => true,
            'label' => 'Semana (seg–dom)',
            'value' => $calc->minParaHoras($sem['minutos_trabalhados'] ?? 0),
            'icon' => 'clock',
            'accent' => 'info',
            'caption' => (! empty($sem['inicio']) ? date('d/m', strtotime($sem['inicio'])) . '–' . date('d/m', strtotime($sem['fim'])) . ' · ' : '') . 'Deve: ' . $calc->minParaHoras($sem['minutos_faltas'] ?? 0),
        ]) ?>
        <?= component('kpi-card', ['flat' => true,
            'label' => 'Banco de horas (mês)',
            'value' => $calc->minParaHoras($mes['saldo_banco_min'] ?? 0),
            'icon' => 'banknote',
            'accent' => $saldoNegativo ? 'warning' : 'success',
            'caption' => 'Faltas: ' . $calc->minParaHoras($mes['minutos_faltas'] ?? 0),
        ]) ?>
        <?= component('kpi-card', ['flat' => true,
            'label' => 'Extras (mês)',
            'value' => $calc->minParaHoras($extraTotal),
            'icon' => 'circle-check',
            'accent' => 'neutral',
            'caption' => '50% ' . $calc->minParaHoras($mes['minutos_extras_50'] ?? 0) . ' · 100% ' . $calc->minParaHoras($mes['minutos_extras_100'] ?? 0),
        ]) ?>
        <?= component('kpi-card', ['flat' => true,
            'label' => 'Horas no mês',
            'value' => $calc->minParaHoras($mes['minutos_trabalhados'] ?? ($horas->minutos_trabalhados ?? 0)),
            'icon' => 'history',
            'accent' => 'neutral',
            'caption' => 'Solic. pendentes: ' . (int) $pendentes,
        ]) ?>
    </div>

    <section class="flex flex-col gap-2" aria-labelledby="batidas-hoje">
        <h2 id="batidas-hoje" class="inline-flex items-center gap-2 text-lg font-extrabold text-text"><?= icon('clock', ['class' => 'size-5 text-azulescuro-ink']) ?>Batidas de hoje</h2>
        <?php if (empty($batidas_hoje)) { ?>
            <p class="text-body-md text-muted">Nenhuma batida hoje.</p>
        <?php } else { ?>
            <ul class="flex flex-col gap-2">
                <?php foreach ($batidas_hoje as $b) { ?>
                    <li class="flex items-center justify-between gap-2 rounded-lg border border-border bg-surface px-3 py-2.5 text-body-md">
                        <span class="text-text"><?= e($labels[$b->tipo] ?? $b->tipo) ?></span>
                        <span class="flex items-center gap-2">
                            <?php if ($b->dentro_geofence === '0') { ?><?= component('pill-status', ['label' => 'Fora do local', 'variant' => 'warning']) ?><?php } ?>
                            <strong class="text-label-md text-text"><?= e(date('H:i', strtotime($b->data_hora))) ?></strong>
                        </span>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </section>

    <nav class="grid grid-cols-2 gap-3" aria-label="Atalhos">
        <?php foreach ([['colaborador/espelho', 'Espelho de ponto', 'circle-check'], ['colaborador/holerite', 'Holerite', 'receipt'], ['colaborador/ocorrencias', 'Justificar/Corrigir', 'circle-alert'], ['colaborador/ausencias', 'Folga / Férias', 'calendar']] as [$rota, $rotulo, $icone]) { ?>
            <a href="<?= e(site_url($rota)) ?>" class="flex min-h-24 flex-col items-center justify-center gap-2 rounded-xl border border-border bg-surface shadow-elev-1 p-3 text-center text-label-md text-text shadow-elev-1 hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring"><?= icon($icone, ['class' => 'size-6 text-azulescuro-ink']) ?><?= e($rotulo) ?></a>
        <?php } ?>
    </nav>
</div>
<?php $this->load->view('colaborador/_nav', ['nav_ativo' => 'home', 'pode_bater_ponto' => $pode_bater_ponto]); ?>
