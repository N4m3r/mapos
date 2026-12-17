<?php
/**
 * Aba Financeiro: contrato, custos e medições.
 * Incluída por obras/visualizar.php (compartilha as variáveis e os helpers dele).
 */
$cPrev = (float) $custo['previsto'];
$cReal = (float) $custo['realizado'];
$cPct = $cPrev > 0 ? min(100, (int) round($cReal * 100 / $cPrev)) : 0;
$cartao = 'flex flex-col gap-3 rounded-xl border border-border bg-surface p-4';
$colMed = [
    ['label' => 'Nº', 'render' => fn ($m) => (string) $m->numero],
    ['label' => 'Período', 'nowrap' => true, 'render' => fn ($m) => $data_br($m->periodo_inicio) . ' a ' . $data_br($m->periodo_fim)],
    ['label' => '% acumulado', 'align' => 'right', 'render' => fn ($m) => $fmt($m->percentual_acumulado) . '%'],
    ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => fn ($m) => 'R$ ' . $fmt($m->valor_medido)],
    ['label' => 'Status', 'nowrap' => true, 'render' => fn ($m) => component('pill-status', ['label' => (string) $m->status, 'variant' => $m->status === 'aberta' ? 'warning' : 'success'])],
    ['label' => 'Ações', 'align' => 'right', 'render' => function ($m) use ($perm, $obra, $csrf) {
        if ($m->status !== 'aberta' || ! $perm('aObraMedicao')) {
            return '';
        }

        return new HtmlSeguro('<form action="' . e(site_url('obras/aprovarMedicao')) . '" method="post" class="inline">' . $csrf
            . '<input type="hidden" name="obra_id" value="' . (int) $obra->idObra . '"><input type="hidden" name="idMedicao" value="' . (int) $m->idMedicao . '">'
            . component('button', ['label' => 'Aprovar', 'icon' => 'check', 'size' => 'sm', 'type' => 'button', 'attrs' => ['data-confirmar-envio' => 'Aprovar medição?']]) . '</form>');
    }],
];
?>
<div class="flex flex-col gap-6">
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <section class="<?= e($cartao) ?>" aria-labelledby="pj-t-fin">
            <h2 id="pj-t-fin" class="text-heading-sm text-text">Contrato</h2>
            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-body-md">
                <dt class="text-muted">Valor do contrato</dt><dd class="text-text">R$ <?= e($fmt($obra->valor_contrato)) ?></dd>
                <dt class="text-muted">BDI</dt><dd class="text-text"><?= e($fmt($obra->bdi_percentual)) ?>% <small class="text-caption text-muted">margem aplicada sobre o custo</small></dd>
                <dt class="text-muted">Contrato nº</dt><dd class="text-text"><?= e($obra->contrato_numero ?: '—') ?></dd>
            </dl>
        </section>
        <section class="<?= e($cartao) ?>" aria-labelledby="pj-t-custo">
            <h2 id="pj-t-custo" class="text-heading-sm text-text">Custos</h2>
            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-body-md">
                <dt class="text-muted">Previsto</dt><dd class="text-text">R$ <?= e($fmt($cPrev)) ?></dd>
                <dt class="text-muted">Realizado</dt><dd class="text-text">R$ <?= e($fmt($cReal)) ?> <?php if ($cPrev > 0) { ?><?= component('pill-status', ['label' => (int) round($cReal * 100 / $cPrev) . '% do previsto', 'variant' => $cReal > $cPrev ? 'danger' : 'neutral', 'dot' => false]) ?><?php } ?></dd>
            </dl>
            <?php if ($cPrev > 0) { ?><progress class="h-2 w-full" max="100" value="<?= (int) $cPct ?>" aria-label="Custo realizado sobre o previsto"></progress><?php } ?>
        </section>
    </div>

    <section class="flex flex-col gap-3" id="medicao" aria-labelledby="pj-t-med">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <h2 id="pj-t-med" class="text-heading-md text-text">Medições</h2>
            <?php if ($perm('cObraMedicao') && $etapas) { ?><?= component('button', ['label' => 'Nova medição', 'icon' => 'plus', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'modal-medicao']]) ?><?php } ?>
        </div>
        <?= component('alert', ['variant' => 'info', 'message' => 'Medição é a cobrança parcial do que foi executado. Informe o novo percentual de cada etapa e o valor é calculado.' . (! $etapas ? ' Crie as etapas no Planejamento para poder medir.' : '')]) ?>
        <?= component('data-table', ['columns' => $colMed, 'rows' => $medicoes, 'caption' => 'Medições', 'empty' => component('empty-state', ['title' => 'Nenhuma medição ainda', 'message' => 'Faça a primeira quando houver etapas executadas para cobrar.', 'icon' => 'receipt', 'class' => 'border-0'])]) ?>
    </section>
</div>
