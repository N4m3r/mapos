<?php
/**
 * Simulador: continuar no DAS ou usar o regime regular de IBS/CBS.
 * O cálculo roda no navegador (assets/js/modules/tributacao/simulador.js),
 * espelhando simulador_ibscbs() do PHP.
 *
 * @var array<string, float|int> $padrao
 * @var bool                     $parametros_estimado
 */
$campos = [
    ['faturamento_mensal', 'Faturamento mensal (R$)', 'Média dos últimos 6 meses das notas autorizadas.'],
    ['perc_clientes_empresa', 'Clientes empresa (%)', 'Parte das vendas para CNPJ, que aproveitam crédito.'],
    ['aliquota_das_efetiva', 'Alíquota efetiva do DAS (%)', 'Vem das Configurações Fiscais.'],
    ['parcela_ibscbs_no_das', 'Parte do DAS que é IBS/CBS (%)', 'Estimativa: depende da tabela/Anexo do Simples. Confirme com o contador.'],
    ['aliquota_cbs', 'Alíquota CBS (%)', 'Do ano de 2027.'],
    ['aliquota_ibs', 'Alíquota IBS (%)', 'Estadual + municipal do ano.'],
    ['creditos_compras_mensais', 'Créditos das compras por mês (R$)', 'Média do IBS/CBS das compras pagas.'],
];
$quadros = [
    'das' => 'Continuar no DAS',
    'regular' => 'Regime regular de IBS/CBS',
];
$linhas = [
    'imposto_total' => 'Imposto total do mês',
    'credito_cliente' => 'Crédito que o cliente empresa recebe',
    'custo_efetivo' => 'Custo efetivo (imposto − crédito do cliente)',
    'perc_faturamento' => 'Em % do faturamento',
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('tributacao/simulador') ?> data-parcela-padrao="<?= e((string) (float) SIMULADOR_PARCELA_IBSCBS_DAS_PADRAO) ?>">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Simulador: continuar no DAS ou usar o regime regular?</h1>
            <p class="text-caption text-muted">A escolha do Simples é feita uma vez por semestre (de 1 a 31 de março de 2027). Altere os valores e veja o resultado.</p>
        </div>
        <?= component('button', ['label' => 'Central da Reforma', 'icon' => 'shield-check', 'variant' => 'ghost', 'href' => site_url('tributacao/central')]) ?>
    </header>

    <?php if (! empty($parametros_estimado)) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => 'As alíquotas de 2027 ainda não foram confirmadas no sistema; estamos usando uma estimativa.']) ?>
    <?php } ?>

    <section class="grid gap-4 rounded-xl border border-border bg-surface p-4 sm:grid-cols-2 lg:grid-cols-3 sm:p-6" aria-label="Valores da simulação">
        <?php foreach ($campos as [$chave, $rotulo, $dica]) { ?>
            <?= component('input', [
                'name' => $chave,
                'id' => 'sim-' . $chave,
                'label' => $rotulo,
                'type' => 'number',
                'value' => (string) $padrao[$chave],
                'help' => $dica,
                'attrs' => ['step' => '0.01', 'min' => '0', 'inputmode' => 'decimal', 'data-sim' => $chave],
            ]) ?>
        <?php } ?>
    </section>

    <div class="grid gap-4 md:grid-cols-2">
        <?php foreach ($quadros as $chave => $titulo) { ?>
            <section id="sim-q-<?= e($chave) ?>" class="rounded-xl border border-border bg-surface p-4 sm:p-6 data-[melhor]:border-success data-[melhor]:ring-2 data-[melhor]:ring-success" aria-labelledby="sim-q-<?= e($chave) ?>-titulo">
                <h2 id="sim-q-<?= e($chave) ?>-titulo" class="flex flex-wrap items-center gap-2 text-heading-sm text-text">
                    <?= e($titulo) ?>
                    <span class="hidden" data-melhor-pill><?= component('pill-status', ['label' => 'Melhor opção', 'variant' => 'success']) ?></span>
                </h2>
                <dl class="mt-3 flex flex-col gap-1">
                    <?php foreach ($linhas as $campo => $rotulo) { ?>
                        <div class="flex justify-between gap-3 py-1 text-body-md text-text">
                            <dt><?= e($rotulo) ?></dt>
                            <dd class="font-medium tabular-nums" data-out="<?= e($chave . '.' . $campo) ?>"></dd>
                        </div>
                    <?php } ?>
                </dl>
            </section>
        <?php } ?>
    </div>

    <p id="sim-reco" class="rounded-xl bg-info-soft p-4 text-body-md text-info-ink" role="status" aria-live="polite"></p>
</div>
