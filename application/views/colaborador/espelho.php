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

    <?= component('data-table', [
        'caption' => 'Batidas por dia da competência',
        'rows' => $linhas,
        'dense' => true,
        'columns' => [
            ['label' => 'Dia', 'nowrap' => true, 'render' => static function ($l) use ($diasSemana) {
                $folga = ! empty($l['abonado']) || ! $l['eh_util'];
                $falta = ! $folga && $l['calc']['falta'] > 0;
                $partes = [sprintf('%02d', (int) substr($l['data'], 8, 2)) . ' ' . $diasSemana[$l['dia_semana']]];
                if ($falta) {
                    $partes[] = component('pill-status', ['label' => 'Falta', 'variant' => 'danger', 'dot' => false]);
                }

                return $partes;
            }],
            ['label' => 'Batidas', 'class' => 'min-w-40', 'render' => static function ($l) use ($lblBat) {
                if (! empty($l['abonado'])) {
                    return component('pill-status', ['label' => 'Abono', 'variant' => 'info', 'dot' => false]);
                }
                $partes = [];
                foreach ($l['batidas'] ?? [] as $b) {
                    $partes[] = ($lblBat[$b->tipo] ?? $b->tipo) . ' ' . date('H:i', strtotime($b->data_hora));
                    if (! empty($b->latitude) && ! empty($b->longitude)) {
                        $partes[] = component('button', ['label' => 'Ver local da batida', 'icon' => 'map-pin', 'icon_only' => true, 'tone' => 'more', 'size' => 'sm', 'href' => 'https://www.google.com/maps?q=' . rawurlencode($b->latitude . ',' . $b->longitude), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]);
                    }
                }
                if ($partes === []) {
                    $partes[] = '—';
                }
                if (strtotime($l['data']) <= strtotime(date('Y-m-d'))) {
                    $partes[] = component('link', ['label' => 'justificar', 'href' => site_url('colaborador/ocorrencias') . '?ref=' . $l['data'], 'class' => 'text-caption']);
                }

                return $partes;
            }],
            ['label' => 'Trab.', 'nowrap' => true, 'render' => static fn ($l) => $min($l['calc']['trabalhado'])],
            ['label' => 'Saldo', 'nowrap' => true, 'render' => static fn ($l) => $min($l['calc']['saldo'])],
        ],
    ]) ?>
</div>
<?php $this->load->view('colaborador/_nav', ['nav_ativo' => 'espelho', 'pode_bater_ponto' => $pode_bater_ponto]); ?>
