<?php
$fmt = function ($min) {
    return $this->rh_calculo->minParaHoras($min);
};
$brl = function ($v) {
    return number_format($v, 2, ',', '.');
};
$compLabel = date('m/Y', strtotime($competencia . '-01'));
$this->load->view('rh/partes/pdf-inicio');
$this->load->view('rh/partes/pdf-cabecalho', ['emitente' => $emitente ?? null, 'titulo' => 'FOLHA DE PAGAMENTO', 'linha2' => 'Competência: ' . $compLabel]);
?>
<table class="w-full">
    <thead>
        <tr>
            <th class="rel-th">Colaborador</th>
            <th class="rel-th">Cargo</th>
            <th class="rel-th">Trab.</th>
            <th class="rel-th">Extras</th>
            <th class="rel-th">Faltas</th>
            <th class="rel-th">Salário base</th>
            <th class="rel-th">Proventos</th>
            <th class="rel-th">Descontos</th>
            <th class="rel-th">Líquido</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($linhas as $l) {
        $c = $l['colaborador']; ?>
        <tr>
            <td class="rel-td"><?= e($c->nome) ?></td>
            <td class="rel-td"><?= e($c->cargo ?: '-') ?></td>
            <td class="rel-td text-right"><?= e($fmt($l['horas']['minutos_trabalhados'] ?? 0)) ?></td>
            <td class="rel-td text-right"><?= e($fmt(($l['horas']['minutos_extras_50'] ?? 0) + ($l['horas']['minutos_extras_100'] ?? 0))) ?></td>
            <td class="rel-td text-right"><?= e($fmt($l['horas']['minutos_faltas'] ?? 0)) ?></td>
            <td class="rel-td text-right"><?= e($brl($l['salario_base'])) ?></td>
            <td class="rel-td text-right"><?= e($brl($l['proventos'])) ?></td>
            <td class="rel-td text-right"><?= e($brl($l['descontos'])) ?></td>
            <td class="rel-td text-right"><?= e($brl($l['liquido'])) ?></td>
        </tr>
    <?php } ?>
    </tbody>
    <tfoot>
        <tr>
            <td class="rel-total" colspan="2">TOTAIS (<?= count($linhas) ?> colaboradores)</td>
            <td class="rel-total text-right"><?= e($fmt($tot['trab'])) ?></td>
            <td class="rel-total text-right"><?= e($fmt($tot['extras'])) ?></td>
            <td class="rel-total text-right"><?= e($fmt($tot['faltas'])) ?></td>
            <td class="rel-total text-right"><?= e($brl($tot['salario'])) ?></td>
            <td class="rel-total text-right"><?= e($brl($tot['proventos'])) ?></td>
            <td class="rel-total text-right"><?= e($brl($tot['descontos'])) ?></td>
            <td class="rel-total text-right"><?= e($brl($tot['liquido'])) ?></td>
        </tr>
    </tfoot>
</table>
<div class="mt-2 text-xs text-muted">
    Relatório gerencial — proventos = salário base + lançamentos aprovados. Não inclui encargos fiscais (INSS/IRRF/FGTS).
    Emitido em <?= date('d/m/Y H:i') ?>.
</div>
<?php $this->load->view('rh/partes/pdf-fim'); ?>
