<?php
$diasSemana = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
$fmt = function ($min) {
    return $this->rh_calculo->minParaHoras($min);
};
$lblBat = ['entrada' => 'E', 'saida' => 'S', 'inicio_intervalo' => 'II', 'fim_intervalo' => 'FI'];
$this->load->view('rh/partes/pdf-inicio');
$this->load->view('rh/partes/pdf-cabecalho', ['emitente' => $emitente ?? null, 'titulo' => 'ESPELHO DE PONTO', 'linha2' => 'Competência: ' . date('m/Y', strtotime($competencia . '-01'))]);
?>
<div class="text-xs">
    <b>Colaborador:</b> <?= e($colaborador->nome) ?>
    &nbsp; <b>Cargo:</b> <?= e($colaborador->cargo ?: '-') ?>
    <?php if (! empty($jornada)) { ?>&nbsp; <b>Jornada:</b> <?= e($jornada->nome) ?><?php } ?>
</div>

<table class="mt-2 w-full">
    <thead>
        <tr>
            <th class="rel-th">Dia</th>
            <th class="rel-th">Sem.</th>
            <th class="rel-th">Batidas (tipo/hora/local)</th>
            <th class="rel-th">Trab.</th>
            <th class="rel-th">Extra</th>
            <th class="rel-th">Falta</th>
            <th class="rel-th">Saldo</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($linhas as $l) {
        // Folga: fundo neutro; dia útil com falta: fundo de erro (e a coluna Falta mostra o tempo).
        $cls = ! $l['eh_util'] ? 'bg-surface-subtle text-muted' : ($l['calc']['falta'] > 0 ? 'bg-danger-soft' : ''); ?>
        <tr class="<?= e($cls) ?>">
            <td class="rel-td text-center"><?= (int) substr($l['data'], 8, 2) ?></td>
            <td class="rel-td text-center"><?= e($diasSemana[$l['dia_semana']]) ?></td>
            <td class="rel-td text-left"><?php
                if (empty($l['batidas'])) {
                    echo '—';
                } else {
                    $parts = [];
                    foreach ($l['batidas'] as $b) {
                        $t = $lblBat[$b->tipo] ?? $b->tipo;
                        $p = $t . ' ' . date('H:i', strtotime($b->data_hora));
                        if (! empty($b->latitude) && ! empty($b->longitude)) {
                            $p .= ' [' . round((float) $b->latitude, 4) . ',' . round((float) $b->longitude, 4) . ']';
                        }
                        $parts[] = $p;
                    }
                    echo e(implode(' · ', $parts));
                }
        ?></td>
            <td class="rel-td text-center"><?= e($fmt($l['calc']['trabalhado'])) ?></td>
            <td class="rel-td text-center"><?= e($fmt($l['calc']['extra50'] + $l['calc']['extra100'])) ?></td>
            <td class="rel-td text-center"><?= e($fmt($l['calc']['falta'])) ?></td>
            <td class="rel-td text-center"><?= e($fmt($l['calc']['saldo'])) ?></td>
        </tr>
    <?php } ?>
    </tbody>
</table>
<div class="mt-1 text-xs text-muted">Legenda: E=Entrada · II=Início intervalo · FI=Fim intervalo · S=Saída · [lat,lng]=local GPS</div>

<table class="my-2 w-full">
    <tr>
        <td class="px-2 py-1"><b>Trabalhadas:</b> <?= e($fmt($totais['minutos_trabalhados'] ?? 0)) ?></td>
        <td class="px-2 py-1"><b>Previstas:</b> <?= e($fmt($totais['minutos_previstos'] ?? 0)) ?></td>
        <td class="px-2 py-1"><b>Extra 50%:</b> <?= e($fmt($totais['minutos_extras_50'] ?? 0)) ?></td>
        <td class="px-2 py-1"><b>Extra 100%:</b> <?= e($fmt($totais['minutos_extras_100'] ?? 0)) ?></td>
    </tr>
    <tr>
        <td class="px-2 py-1"><b>Faltas:</b> <?= e($fmt($totais['minutos_faltas'] ?? 0)) ?></td>
        <td class="px-2 py-1"><b>Dias trab.:</b> <?= (int) ($totais['dias_trabalhados'] ?? 0) ?></td>
        <td class="px-2 py-1" colspan="2"><b>Saldo banco:</b> <?= e($fmt($totais['saldo_banco_min'] ?? 0)) ?></td>
    </tr>
</table>

<table class="mt-10 w-full">
    <tr>
        <td class="w-72 border-t border-ink pt-1 text-center">Colaborador</td>
        <td class="w-12"></td>
        <td class="w-72 border-t border-ink pt-1 text-center">Responsável / RH</td>
    </tr>
</table>
<div class="rel-rodape">Emitido em <?= date('d/m/Y H:i') ?></div>
<?php $this->load->view('rh/partes/pdf-fim'); ?>
