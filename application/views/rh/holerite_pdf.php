<?php
$fmt = function ($min) {
    return $this->rh_calculo->minParaHoras($min);
};
$brl = function ($v) {
    return number_format($v, 2, ',', '.');
};
$emp = $emitente ?? null;
$compLabel = date('m/Y', strtotime($competencia . '-01'));
$lblTipo = ['hora_extra' => 'Horas extras', 'adicional' => 'Adicional', 'comissao' => 'Comissão', 'bonus' => 'Bônus', 'adiantamento' => 'Adiantamento', 'desconto' => 'Desconto', 'falta' => 'Falta', 'vale' => 'Vale', 'inss' => 'INSS', 'irrf' => 'IRRF', 'vale_transporte' => 'Vale-transporte'];
$itens = $dados['resumo']['itens'];
$proventosItens = array_filter($itens, function ($i) {
    return $i->natureza !== 'desconto';
});
$descontosItens = array_filter($itens, function ($i) {
    return $i->natureza === 'desconto';
});
$h = $dados['horas'];
$fgts = $dados['fgts'] ?? ($dados['resumo']['fgts'] ?? 0);
$this->load->view('rh/partes/pdf-inicio');
$this->load->view('rh/partes/pdf-cabecalho', ['emitente' => $emp, 'titulo' => 'RECIBO DE PAGAMENTO', 'linha2' => 'Competência: ' . $compLabel]);
?>
<table class="w-full">
    <tr>
        <td class="px-1 py-1"><b>Colaborador:</b> <?= e($colaborador->nome) ?></td>
        <td class="px-1 py-1"><b>Cargo:</b> <?= e($colaborador->cargo ?: '-') ?></td>
    </tr>
    <tr>
        <td class="px-1 py-1"><b>Admissão:</b> <?= $colaborador->admissao ? e(date('d/m/Y', strtotime($colaborador->admissao))) : '-' ?></td>
        <td class="px-1 py-1"><b>Contrato:</b> <?= e($colaborador->tipo_contrato ?? '-') ?></td>
    </tr>
</table>

<table class="mt-2 w-full">
    <thead>
        <tr>
            <th class="rel-th text-left">Descrição</th>
            <th class="rel-th w-30 text-right">Proventos</th>
            <th class="rel-th w-30 text-right">Descontos</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="rel-td">Salário base</td>
            <td class="rel-td text-right"><?= e($brl($dados['salario_base'])) ?></td>
            <td class="rel-td text-right">—</td>
        </tr>
        <?php foreach ($proventosItens as $it) { ?>
            <tr>
                <td class="rel-td"><?= e($it->descricao ?: ($lblTipo[$it->tipo] ?? $it->tipo)) ?></td>
                <td class="rel-td text-right"><?= e($brl($it->valor)) ?></td>
                <td class="rel-td text-right">—</td>
            </tr>
        <?php } ?>
        <?php foreach ($descontosItens as $it) { ?>
            <tr>
                <td class="rel-td"><?= e($it->descricao ?: ($lblTipo[$it->tipo] ?? $it->tipo)) ?></td>
                <td class="rel-td text-right">—</td>
                <td class="rel-td text-right"><?= e($brl($it->valor)) ?></td>
            </tr>
        <?php } ?>
    </tbody>
    <tfoot>
        <tr>
            <td class="rel-total text-right">Totais</td>
            <td class="rel-total text-right"><?= e($brl($dados['proventos'])) ?></td>
            <td class="rel-total text-right"><?= e($brl($dados['descontos'])) ?></td>
        </tr>
        <tr>
            <td class="rel-total text-right" colspan="2">LÍQUIDO A RECEBER</td>
            <td class="rel-total text-right">R$ <?= e($brl($dados['liquido'])) ?></td>
        </tr>
    </tfoot>
</table>

<div class="mt-3"><b>Resumo de horas (competência):</b></div>
<table class="mt-1 w-full">
    <tr>
        <td class="rel-td">Trabalhadas: <?= e($fmt($h['minutos_trabalhados'] ?? 0)) ?></td>
        <td class="rel-td">Extras 50%: <?= e($fmt($h['minutos_extras_50'] ?? 0)) ?></td>
        <td class="rel-td">Extras 100%: <?= e($fmt($h['minutos_extras_100'] ?? 0)) ?></td>
        <td class="rel-td">Faltas: <?= e($fmt($h['minutos_faltas'] ?? 0)) ?></td>
        <td class="rel-td">Saldo banco: <?= e($fmt($h['saldo_banco_min'] ?? 0)) ?></td>
    </tr>
</table>

<?php if ($fgts > 0) { ?>
<div class="mt-3 text-xs">
    <b>FGTS (depósito do empregador — não descontado do colaborador):</b> R$ <?= e($brl($fgts)) ?>
</div>
<?php } ?>

<table class="mt-12 w-full">
    <tr>
        <td class="w-72 border-t border-ink pt-1 text-center">Colaborador</td>
        <td class="w-12"></td>
        <td class="w-72 border-t border-ink pt-1 text-center"><?= e($emp->nome ?? 'Empresa') ?></td>
    </tr>
</table>

<div class="rel-rodape">
    Demonstrativo com descontos legais configurados (CLT). Emitido em <?= date('d/m/Y H:i') ?>.
</div>
<?php $this->load->view('rh/partes/pdf-fim'); ?>
