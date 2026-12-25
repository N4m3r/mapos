<?php
/**
 * Espelho de ponto do colaborador: resumo (semana, banco, extras), dia a dia
 * com as batidas e o local, e ações de ajuste, recálculo e PDF.
 */
$fmt = function ($min) {
    return $this->rh_calculo->minParaHoras($min);
};
$dias = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
$podeFin = $this->permission->checkPermission($this->session->userdata('permissao'), 'vRhFinanceiro');
$podeEditar = $this->permission->checkPermission($this->session->userdata('permissao'), 'eRh');
$lblBat = rhTiposBatidaCurtos();
$sem = $totais_semana ?? [];
$saldo = (int) ($totais['saldo_banco_min'] ?? 0);
$qs = $rh_voltar_qs ?? '';
$extrasUrl = site_url("rh/recalcular/{$colaborador->id}/{$competencia}?extras=1" . ($qs ? '&' . substr($qs, 1) : ''));
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none" <?= js_module('rh/navegacao') ?>>
    <?php $this->load->view('rh/_subnav', ['ativo' => $rh_ativo ?? 'colaboradores']); ?>
    <?php $this->load->view('rh/_migalha', ['atual' => 'Espelho de ponto de ' . $colaborador->nome]); ?>

    <?= component('page-header', ['title' => 'Espelho de ponto — ' . ($colaborador->nome), 'subtitle' => 'Batidas, horas trabalhadas e saldo do banco de horas por dia.', 'icon' => 'file-text']) ?>

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="w-full max-w-xs" data-rh-ir-base="<?= e(site_url('rh/espelho/' . $colaborador->id) . '/') ?>" data-rh-ir-sufixo="<?= e($qs) ?>">
            <?= component('input', ['name' => 'competencia', 'label' => 'Competência', 'type' => 'month', 'value' => $competencia, 'attrs' => ['data-rh-ir-valor' => true]]) ?>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if ($podeEditar) { ?>
                <?= component('button', ['label' => 'Ajustar ponto', 'icon' => 'pencil', 'variant' => 'orange', 'href' => site_url("rh/ajustarPonto/{$colaborador->id}/{$competencia}")]) ?>
                <?= component('button', ['label' => 'Recalcular horas', 'icon' => 'history', 'variant' => 'blue', 'href' => site_url("rh/recalcular/{$colaborador->id}/{$competencia}") . $qs, 'attrs' => ['title' => 'Recalcula as horas e o banco de horas desta competência']]) ?>
                <?php if ($podeFin) { ?>
                    <?= component('button', ['label' => 'Gerar horas extras', 'icon' => 'banknote', 'variant' => 'success', 'attrs' => ['data-modal-abrir' => 'gerar-extras']]) ?>
                <?php } ?>
            <?php } ?>
            <?= component('button', ['label' => 'PDF', 'icon' => 'printer', 'variant' => 'dark', 'href' => site_url("rh/espelhoPdf/{$colaborador->id}/{$competencia}"), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
        </div>
    </div>

    <?php if (empty($ponto_inicio)) { ?>
        <?= component('alert', ['variant' => 'info', 'title' => 'Controle de ponto ainda não habilitado', 'message' => [
            'Dias sem batida não geram falta nem horas negativas. Defina a data em ',
            component('link', ['label' => 'Editar colaborador, Início do controle de ponto', 'href' => site_url('rh/editarColaborador/' . $colaborador->id)]),
            '.',
        ]]) ?>
    <?php } else { ?>
        <p class="text-caption text-muted">
            Controle de ponto desde <strong class="font-semibold text-text"><?= e(date('d/m/Y', strtotime($ponto_inicio))) ?></strong>
            · Desconto em R$ automático: <strong class="font-semibold text-text"><?= e(! empty($desconto_auto) ? 'ligado' : 'desligado') ?></strong>
            <?php if (empty($desconto_auto)) { ?>(faltas só no banco/espelho; ative em RH, Descontos CLT)<?php } ?>
        </p>
    <?php } ?>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <?= component('kpi-card', ['flat' => true, 'label' => 'Semana (seg–dom)', 'value' => $fmt($sem['minutos_trabalhados'] ?? 0), 'icon' => 'history', 'accent' => 'progress',
            'caption' => 'Deve ' . $fmt($sem['minutos_faltas'] ?? 0) . ' · saldo ' . $fmt($sem['saldo_banco_min'] ?? 0) . (! empty($sem['inicio']) ? ' · ' . date('d/m', strtotime($sem['inicio'])) . '–' . date('d/m', strtotime($sem['fim'])) : '')]) ?>
        <?= component('kpi-card', ['flat' => true, 'label' => 'Banco de horas (mês)', 'value' => $fmt($saldo), 'icon' => 'banknote', 'accent' => $saldo < 0 ? 'warning' : 'success', 'caption' => 'Faltas no mês: ' . $fmt($totais['minutos_faltas'] ?? 0)]) ?>
        <?= component('kpi-card', ['flat' => true, 'label' => 'Extras (mês)', 'value' => $fmt(($totais['minutos_extras_50'] ?? 0) + ($totais['minutos_extras_100'] ?? 0)), 'icon' => 'circle-dollar-sign', 'accent' => 'info', 'caption' => '50% ' . $fmt($totais['minutos_extras_50'] ?? 0) . ' · 100% ' . $fmt($totais['minutos_extras_100'] ?? 0)]) ?>
    </div>

    <dl class="grid grid-cols-2 gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-3 lg:grid-cols-6">
        <?php foreach ([['Trabalhadas', $totais['minutos_trabalhados'] ?? 0], ['Previstas', $totais['minutos_previstos'] ?? 0], ['Extra 50%', $totais['minutos_extras_50'] ?? 0], ['Extra 100%', $totais['minutos_extras_100'] ?? 0], ['Faltas (banco)', $totais['minutos_faltas'] ?? 0], ['Saldo do banco', $saldo]] as [$rotulo, $min]) { ?>
            <div>
                <dt class="text-caption text-muted"><?= e($rotulo) ?></dt>
                <dd class="text-label-md text-text tabular-nums"><?= e($fmt($min)) ?></dd>
            </div>
        <?php } ?>
    </dl>

    <p class="text-caption text-muted">Legenda: Entrada, Início int., Fim int. e Saída são as batidas do dia; <em>mapa</em> abre o local da batida e <em>sem GPS</em> indica batida sem localização.</p>

    <?= component('data-table', [
        'caption' => 'Dias da competência',
        'dense' => true,
        'rows' => $linhas,
        'columns' => [
            ['label' => 'Dia', 'nowrap' => true, 'render' => fn ($l) => (int) substr($l['data'], 8, 2) . ' ' . $dias[$l['dia_semana']]],
            ['label' => 'Batidas', 'render' => function ($l) use ($lblBat) {
                $itens = [];
                if (! empty($l['abonado'])) {
                    $itens[] = component('pill-status', ['label' => 'Abono: ' . ($l['tipo_abono'] ?? 'ausência'), 'variant' => 'info']);
                }
                foreach ($l['batidas'] as $b) {
                    $itens[] = rhBloco('inline-flex items-center gap-1.5 rounded-sm border border-border px-2 py-0.5 text-caption', array_filter([
                        rhBloco('font-medium text-text', [$lblBat[$b->tipo] ?? $b->tipo], 'span'),
                        date('H:i', strtotime($b->data_hora)),
                        ! empty($b->latitude) && ! empty($b->longitude) ? component('link', ['label' => 'mapa', 'href' => rhMapaUrl($b->latitude, $b->longitude), 'attrs' => ['target' => '_blank', 'rel' => 'noopener', 'title' => 'Local da batida: lat ' . $b->latitude . ', lng ' . $b->longitude]]) : rhBloco('text-muted', ['sem GPS'], 'span', ['title' => 'Sem GPS']),
                        ! empty($b->os_id) ? 'OS#' . sprintf('%04d', $b->os_id) : null,
                    ]), 'span');
                }
                if ($itens === []) {
                    $itens[] = strtotime($l['data']) < strtotime(date('Y-m-d')) && ! empty($l['eh_util']) && empty($l['cobra_falta']) ? '— (sem cobrança)' : '—';
                }

                return rhBloco('flex flex-wrap items-center gap-1.5', $itens);
            }],
            ['label' => 'Trab.', 'align' => 'right', 'nowrap' => true, 'render' => fn ($l) => $fmt($l['calc']['trabalhado'])],
            ['label' => 'Extra', 'align' => 'right', 'nowrap' => true, 'hide_until' => 'md', 'render' => fn ($l) => $fmt($l['calc']['extra50'] + $l['calc']['extra100'])],
            ['label' => 'Falta', 'align' => 'right', 'nowrap' => true, 'hide_until' => 'md', 'render' => fn ($l) => $fmt($l['calc']['falta'])],
            ['label' => 'Saldo', 'align' => 'right', 'nowrap' => true, 'render' => fn ($l) => rhBloco($l['calc']['saldo'] < 0 ? 'text-danger-ink' : 'text-text', [$fmt($l['calc']['saldo'])], 'span')],
        ],
    ]) ?>

    <div>
        <?= component('button', ['label' => (string) ($rh_voltar_rotulo ?? 'Voltar'), 'icon' => 'chevron-left', 'variant' => 'ghost', 'href' => (string) ($rh_voltar_url ?? site_url('rh/colaboradores'))]) ?>
    </div>
</div>

<?php if ($podeEditar && $podeFin) { ?>
    <?= component('modal', [
        'id' => 'gerar-extras',
        'title' => 'Gerar horas extras?',
        'size' => 'sm',
        'body' => 'As horas extras do período viram lançamentos pendentes de aprovação.',
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Gerar extras', 'variant' => 'outline', 'href' => $extrasUrl]),
        ],
    ]) ?>
<?php } ?>
