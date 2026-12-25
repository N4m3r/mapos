<?php
/**
 * Painel do RH: o que precisa de ação hoje (kpi-card clicáveis), últimas
 * batidas e atalhos.
 */
$pt = $pend_tipo ?? ['ocorrencias' => 0, 'ausencias' => 0, 'lancamentos' => 0];
$competenciaPainel = $competencia ?? date('Y-m');
$kpis = [
    ['url' => 'rh/ocorrencias?status=pendente', 'rotulo' => 'Ocorrências pendentes', 'valor' => (int) $pt['ocorrencias'], 'extra' => 'Correções e justificativas a analisar', 'acento' => 'warning', 'icone' => 'circle-alert', 'mostrar' => true],
    ['url' => 'rh/ausencias?status=pendente', 'rotulo' => 'Ausências pendentes', 'valor' => (int) $pt['ausencias'], 'extra' => 'Férias, folgas e atestados a analisar', 'acento' => 'warning', 'icone' => 'archive', 'mostrar' => true],
    ['url' => 'rh/lancamentos?pendentes=1', 'rotulo' => 'Horas extras a aprovar', 'valor' => (int) $pt['lancamentos'], 'extra' => 'Lançamentos aguardando aprovação', 'acento' => 'info', 'icone' => 'banknote', 'mostrar' => ! empty($pode_financeiro)],
    ['url' => 'rh/colaboradores', 'rotulo' => 'Sem batida hoje', 'valor' => (int) ($sem_batida_hoje ?? 0), 'extra' => 'Ativos sem ponto registrado hoje (exceto afastados)', 'acento' => 'warning', 'icone' => 'fingerprint', 'mostrar' => true],
    ['url' => 'rh/folha/' . $competenciaPainel . '?holerite=nao', 'rotulo' => 'Holerites não liberados', 'valor' => (int) ($holerites_pendentes ?? 0), 'extra' => 'Competência ' . date('m/Y'), 'acento' => 'warning', 'icone' => 'receipt', 'mostrar' => $holerites_pendentes !== null],
];
$rotulosBatida = rhTiposBatida();
$atalhos = [
    ['rh/ocorrencias?status=pendente', 'Ocorrências', 'circle-alert', (int) $pt['ocorrencias'], true],
    ['rh/ausencias?status=pendente', 'Folgas e férias', 'archive', (int) $pt['ausencias'], true],
    ['rh/lancamentos?pendentes=1', 'Horas extras a aprovar', 'banknote', (int) $pt['lancamentos'], ! empty($pode_financeiro)],
    ['rh/folha', 'Folha e holerites', 'file-text', (int) ($holerites_pendentes ?? 0), ! empty($pode_financeiro)],
    ['rh/unidades', 'Unidades', 'house', 0, true],
    ['rh/jornadas', 'Jornadas', 'history', 0, true],
];
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none">
    <?php $this->load->view('rh/_subnav', ['ativo' => 'painel']); ?>

    <?= component('page-header', ['title' => 'RH — Painel', 'subtitle' => 'O que precisa de ação hoje. Toque em um quadro para abrir a lista já filtrada.', 'icon' => 'chart-column']) ?>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 xl:grid-cols-6">
        <?php foreach ($kpis as $k) { ?>
            <?php if (! $k['mostrar']) {
                continue;
            } ?>
            <?= component('kpi-card', [
                'flat' => true,
                'label' => $k['rotulo'],
                'value' => $k['valor'],
                'icon' => $k['icone'],
                'accent' => $k['valor'] > 0 ? $k['acento'] : 'success',
                'href' => site_url($k['url']),
                'caption' => $k['valor'] > 0 ? $k['extra'] : 'Nada pendente',
            ]) ?>
        <?php } ?>
        <?= component('kpi-card', [
                'flat' => true,
            'label' => 'Colaboradores ativos',
            'value' => (int) $total_colaboradores,
            'icon' => 'users',
            'accent' => 'success',
            'caption' => (int) $presentes_hoje . ' presentes agora',
        ]) ?>
    </div>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <?= component('card', [
            'title' => 'Últimas batidas',
            'padded' => false,
            'body' => component('data-table', [
                'caption' => 'Últimas batidas de ponto',
                'columns' => [
                    ['label' => 'Colaborador', 'render' => fn ($r) => $r->nome_colaborador ?: '#' . $r->colaborador_id],
                    ['label' => 'Tipo', 'nowrap' => true, 'render' => fn ($r) => $rotulosBatida[$r->tipo] ?? $r->tipo],
                    ['label' => 'Data/Hora', 'nowrap' => true, 'render' => fn ($r) => date('d/m H:i', strtotime($r->data_hora))],
                    ['label' => 'Local', 'nowrap' => true, 'render' => function ($r) {
                        if ($r->dentro_geofence === '1') {
                            return component('pill-status', ['label' => 'Na área', 'variant' => 'success']);
                        }
                        if ($r->dentro_geofence === '0') {
                            return component('pill-status', ['label' => 'Fora da área (' . (int) $r->distancia_metros . ' m)', 'variant' => 'danger']);
                        }

                        return '—';
                    }],
                ],
                'rows' => $ultimos_registros,
                'empty' => component('empty-state', [
                    'title' => 'Nenhuma batida registrada',
                    'message' => 'As batidas de ponto aparecem aqui assim que os colaboradores registrarem.',
                    'icon' => 'fingerprint',
                    'class' => 'border-0',
                ]),
            ]),
        ]) ?>

        <div class="flex flex-col gap-4">
            <?= component('card', [
                'title' => 'Aniversariantes do mês',
                'body' => empty($aniversariantes)
                    ? 'Nenhum aniversariante.'
                    : rhBloco('flex flex-col divide-y divide-border', array_map(
                        fn ($a) => rhBloco('flex items-center justify-between gap-3 py-2 first:pt-0 last:pb-0', [
                            rhBloco('text-body-md text-text', [(string) $a->nome], 'span'),
                            rhBloco('text-caption text-muted', [date('d/m', strtotime($a->data_nascimento))], 'span'),
                        ]),
                        $aniversariantes
                    )),
            ]) ?>

            <section class="rounded-xl border border-border bg-surface p-4" aria-labelledby="rh-atalhos">
                <h2 id="rh-atalhos" class="text-heading-sm text-text">Atalhos</h2>
                <div class="mt-3 flex flex-col gap-2">
                    <?php foreach ($atalhos as [$url, $rotulo, $icone, $qtd, $mostrar]) { ?>
                        <?php if (! $mostrar) {
                            continue;
                        } ?>
                        <a href="<?= e(site_url($url)) ?>" class="flex min-h-11 items-center gap-3 rounded-md border border-border px-3 py-2 text-label-md text-text hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring">
                            <?= icon($icone, ['class' => 'size-5 text-muted']) ?>
                            <span class="min-w-0 flex-1"><?= e($rotulo) ?></span>
                            <?php if ($qtd > 0) { ?><?= component('badge', ['label' => (string) $qtd]) ?><?php } ?>
                        </a>
                    <?php } ?>
                </div>
            </section>
        </div>
    </div>
</div>
