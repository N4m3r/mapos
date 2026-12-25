<?php
/**
 * Topo do painel: os atalhos grandes (como na v4.52, com a tecla e o total de
 * cada cadastro) e um único conjunto de indicadores. Cada item só chega com a
 * permissão dele (Mapos::index / painelResumoDoDia).
 *
 * @var array<string, bool>  $pode
 * @var list<array>          $pi_tiles    Atalhos grandes
 * @var list<array>          $pi_atalhos  Atalhos secundários
 * @var array|null           $pi_pendentes
 * @var array|null           $saldoTrend
 */
$pi_tiles ??= [];
$pi_atalhos ??= [];
$pi_pendentes ??= null;
$pi_agenda ??= ['atrasadas' => 0, 'hoje' => 0];
$pi_movimento ??= ['os' => 0, 'vendas' => 0];
$pi_em_aberto ??= 0;
$verOs = ! empty($pode['os']);
$piMoeda = static fn ($v) => Painel_inicio::moeda($v);
$piNum = static fn ($v) => Painel_inicio::numero($v);
$rotaAgenda = $pi_rota_agenda ?? 'os';
$filtroAgenda = static fn (string $aba) => site_url($rotaAgenda) . ($rotaAgenda === 'os/atribuir' ? '?aba=' . $aba : '');
$tituloTile = [
    'success' => 'bg-act-success text-act-success-on',
    'teal' => 'bg-act-teal text-act-teal-on',
    'orange' => 'bg-act-orange text-act-orange-on',
    'blue' => 'bg-act-blue text-act-blue-on',
    'dark' => 'bg-act-dark text-act-dark-on',
    'red' => 'bg-act-red text-act-red-on',
];

$indicadores = [];
if ($verOs) {
    $porStatus = $os_por_status ?? [];
    $aguardando = (int) ($porStatus['Aguardando Peças'] ?? 0);
    $indicadores[] = ['label' => 'OS em aberto', 'value' => $piNum($pi_em_aberto), 'icon' => 'file', 'accent' => 'info', 'href' => site_url('os'), 'caption' => $piNum($pi_movimento['os']) . ' abertas hoje' . ($aguardando > 0 ? ' · ' . $aguardando . ' aguardando peças' : '')];
    $indicadores[] = ['label' => 'Atrasadas', 'value' => $piNum($pi_agenda['atrasadas']), 'icon' => 'circle-alert', 'accent' => (int) $pi_agenda['atrasadas'] > 0 ? 'warning' : 'neutral', 'href' => $filtroAgenda('atrasados'), 'caption' => 'Data combinada já venceu'];
    $indicadores[] = ['label' => 'Para hoje', 'value' => $piNum($pi_agenda['hoje']), 'icon' => 'calendar-clock', 'accent' => (int) $pi_agenda['hoje'] > 0 ? 'warning' : 'neutral', 'href' => $filtroAgenda('hoje'), 'caption' => 'Visitas marcadas'];
    $indicadores[] = ['label' => 'Orçamentos', 'value' => $piNum(painelSomar($porStatus, PAINEL_OS_ORCAMENTO)), 'icon' => 'file-text', 'accent' => 'info', 'href' => site_url('os') . listagemQuery(['status' => 'orcamento']), 'caption' => 'Em orçamento ou negociação'];
}
if (! empty($pode['vendas'])) {
    $indicadores[] = ['label' => 'Vendas em aberto', 'value' => $piNum(painelSomar($vendas_por_status ?? [], PAINEL_VENDAS_ABERTAS)), 'icon' => 'shopping-cart', 'accent' => 'success', 'href' => site_url('vendas') . listagemQuery(['status' => 'abertas']), 'caption' => 'Ainda não faturadas'];
}
if (! empty($pode['lancamentos']) && isset($mes)) {
    $indicadores[] = [
        'label' => 'Saldo do mês',
        'value' => dinheiro($mes['saldo']),
        'icon' => 'circle-dollar-sign',
        'accent' => $mes['saldo'] >= 0 ? 'success' : 'warning',
        'href' => site_url('financeiro/lancamentos') . listagemQuery(['periodo' => 'mes']),
        'caption' => 'Entrou ' . dinheiro($mes['receitas']) . ' · saiu ' . dinheiro($mes['despesas']),
        'sensitive' => true,
        'trend' => $saldoTrend ?? null,
    ];
}
if ($pi_pendentes !== null) {
    $indicadores[] = ['label' => 'A receber vencido', 'value' => $piMoeda($pi_pendentes['receita_vencida']), 'icon' => 'banknote', 'accent' => $pi_pendentes['receita_vencida'] > 0 ? 'warning' : 'neutral', 'href' => site_url('financeiro/lancamentos') . '?tipo=receita&status=0', 'caption' => 'A vencer: ' . $piMoeda($pi_pendentes['receita_avencer']), 'sensitive' => true];
    $indicadores[] = ['label' => 'A pagar vencido', 'value' => $piMoeda($pi_pendentes['despesa_vencida']), 'icon' => 'receipt', 'accent' => $pi_pendentes['despesa_vencida'] > 0 ? 'warning' : 'neutral', 'href' => site_url('financeiro/lancamentos') . '?tipo=despesa&status=0', 'caption' => 'A vencer: ' . $piMoeda($pi_pendentes['despesa_avencer']), 'sensitive' => true];
}
?>
<?php if ($pi_tiles !== [] || $pi_atalhos !== []) { ?>
    <nav aria-label="Atalhos" data-painel-atalhos>
        <h2 class="sr-only">Atalhos</h2>
        <?php if ($pi_tiles !== []) { ?>
            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
                <?php foreach ($pi_tiles as $tile) { ?>
                    <li class="min-w-0">
                        <a class="ui-lift relative flex h-full items-center gap-2.5 rounded-lg px-3 py-3 shadow-card focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring <?= e($tituloTile[$tile['cor']] ?? $tituloTile['dark']) ?>" href="<?= e($tile['href']) ?>">
                            <?= icon($tile['icon'], ['class' => 'size-6 shrink-0']) ?>
                            <span class="min-w-0 flex-1">
                                <span class="block text-body-md font-semibold"><?= e($tile['label']) ?></span>
                                <span class="block text-caption"><?= ! empty($tile['sensivel']) ? component('valor-sensivel', ['value' => $tile['detalhe']]) : e($tile['detalhe']) ?></span>
                            </span>
                            <kbd class="absolute top-1.5 right-2 hidden font-sans text-[0.6875rem] font-medium sm:inline" title="Atalho de teclado"><?= e($tile['tecla']) ?></kbd>
                        </a>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
        <?php if ($pi_atalhos !== []) { ?>
            <div class="mt-2 flex flex-wrap gap-2">
                <?php foreach ($pi_atalhos as $atalho) { ?>
                    <?= component('button', ['label' => $atalho['label'], 'icon' => $atalho['icon'], 'variant' => 'outline', 'size' => 'sm', 'href' => $atalho['href']]) ?>
                <?php } ?>
            </div>
        <?php } ?>
    </nav>
<?php } ?>

<?php if ($indicadores !== []) { ?>
    <section aria-label="Resumo do dia" data-painel-resumo-dia>
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <?php foreach ($indicadores as $indicador) { ?>
                <?= component('kpi-card', $indicador) ?>
            <?php } ?>
        </div>
    </section>
<?php } ?>
