<?php
/**
 * Espelho de ponto do colaborador: totais da semana e do mês e as batidas de
 * cada dia. A troca de mês vai pelo módulo colaborador/competencia.
 */
$this->load->view('colaborador/_topo', [
    'titulo' => 'Meu Espelho',
    'header_sub' => 'Competência ' . date('m/Y', strtotime($competencia . '-01')),
    'voltar_url' => site_url('colaborador'),
]);
$diasSemana = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
$lblBat = ['entrada' => 'Entrada', 'saida' => 'Saída', 'inicio_intervalo' => 'Início int.', 'fim_intervalo' => 'Fim int.'];
$sem = $totais_semana ?? [];
$saldoMes = (int) ($totais['saldo_banco_min'] ?? 0);
$min = static fn ($v) => $calc->minParaHoras($v);
$resumo = [
    ['Semana trab.', $min($sem['minutos_trabalhados'] ?? 0), ''],
    ['Semana deve', $min($sem['minutos_faltas'] ?? 0), 'text-danger-ink'],
    ['Banco (mês)', $min($saldoMes), $saldoMes < 0 ? 'text-danger-ink' : 'text-success-ink'],
    ['Extras 50%', $min($totais['minutos_extras_50'] ?? 0), ''],
    ['Extras 100%', $min($totais['minutos_extras_100'] ?? 0), ''],
    ['Faltas (mês)', $min($totais['minutos_faltas'] ?? 0), ''],
    ['Trabalhadas', $min($totais['minutos_trabalhados'] ?? 0), ''],
    ['Previstas', $min($totais['minutos_previstos'] ?? 0), ''],
];
?>
<div class="flex flex-col gap-4" <?= js_module('colaborador/competencia') ?> data-url-base="<?= e(site_url('colaborador/espelho')) ?>">
    <?= component('alert', ['variant' => 'info', 'message' => new HtmlSeguro('Confira suas batidas do mês. Se algo estiver errado, peça ajuste em <strong>Solicitar</strong>.')]) ?>

    <?= component('input', ['name' => 'competencia', 'id' => 'competencia', 'label' => 'Competência', 'type' => 'month', 'value' => $competencia, 'attrs' => ['data-competencia' => '']]) ?>

    <?php if (empty($ponto_inicio)) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => 'Sem data de início do controle: dias sem batida não geram dívida no banco.']) ?>
    <?php } ?>

    <dl class="grid grid-cols-2 gap-2 sm:grid-cols-4">
        <?php foreach ($resumo as [$rotulo, $valor, $cor]) { ?>
            <div class="rounded-lg border border-border bg-surface p-3 text-center">
                <dt class="text-caption text-muted"><?= e($rotulo) ?></dt>
                <dd class="text-label-md <?= e($cor ?: 'text-text') ?>"><?= e($valor) ?></dd>
            </div>
        <?php } ?>
    </dl>

    <div class="overflow-x-auto rounded-xl border border-border bg-surface">
        <table class="w-full text-left text-body-md">
            <caption class="sr-only">Batidas por dia da competência</caption>
            <thead class="bg-surface-subtle text-caption text-muted">
                <tr><th scope="col" class="px-3 py-2">Dia</th><th scope="col" class="px-3 py-2">Batidas</th><th scope="col" class="px-3 py-2">Trab.</th><th scope="col" class="px-3 py-2">Saldo</th></tr>
            </thead>
            <tbody>
                <?php foreach ($linhas as $l) {
                    $folga = ! empty($l['abonado']) || ! $l['eh_util'];
                    $falta = ! $folga && $l['calc']['falta'] > 0;
                    $d = (int) substr($l['data'], 8, 2);
                    ?>
                    <tr class="border-t border-border align-top <?= $folga ? 'bg-surface-subtle' : '' ?>">
                        <td class="px-3 py-2 whitespace-nowrap text-text"><?= e(sprintf('%02d', $d)) ?><br><small class="text-muted"><?= e($diasSemana[$l['dia_semana']]) ?></small><?php if ($falta) { ?><br><?= component('pill-status', ['label' => 'Falta', 'variant' => 'danger', 'dot' => false]) ?><?php } ?></td>
                        <td class="px-3 py-2 text-caption">
                            <?php if (! empty($l['abonado'])) { ?>
                                <?= component('pill-status', ['label' => 'Abono', 'variant' => 'info', 'dot' => false]) ?>
                            <?php } elseif (empty($l['batidas'])) { ?>
                                <span class="text-muted">—</span>
                            <?php } else { ?>
                                <?php foreach ($l['batidas'] as $b) { ?>
                                    <div class="my-0.5 flex items-center gap-1.5">
                                        <strong class="font-medium text-text"><?= e($lblBat[$b->tipo] ?? $b->tipo) ?></strong>
                                        <span class="text-text"><?= e(date('H:i', strtotime($b->data_hora))) ?></span>
                                        <?php if (! empty($b->latitude) && ! empty($b->longitude)) { ?>
                                            <a href="<?= e('https://www.google.com/maps?q=' . rawurlencode($b->latitude . ',' . $b->longitude)) ?>" target="_blank" rel="noopener" class="inline-flex min-h-8 items-center text-muted hover:text-text" title="Ver local" aria-label="Ver local da batida"><?= icon('map-pin', ['class' => 'size-4']) ?></a>
                                        <?php } ?>
                                    </div>
                                <?php } ?>
                            <?php } ?>
                            <?php if (strtotime($l['data']) <= strtotime(date('Y-m-d'))) { ?>
                                <a href="<?= e(site_url('colaborador/ocorrencias') . '?ref=' . $l['data']) ?>" class="inline-flex min-h-8 items-center gap-1 text-muted hover:text-text"><?= icon('pencil', ['class' => 'size-3.5']) ?>justificar</a>
                            <?php } ?>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-text"><?= e($min($l['calc']['trabalhado'])) ?></td>
                        <td class="px-3 py-2 whitespace-nowrap <?= $l['calc']['saldo'] < 0 ? 'text-danger-ink' : 'text-text' ?>"><?= e($min($l['calc']['saldo'])) ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php $this->load->view('colaborador/_nav', ['nav_ativo' => 'espelho', 'pode_bater_ponto' => $pode_bater_ponto]); ?>
