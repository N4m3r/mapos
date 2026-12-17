<?php
/**
 * Apuração assistida de IBS/CBS do mês: débitos, créditos, pendentes e saldo.
 * O botão Imprimir (abre os detalhes e chama window.print) está em
 * assets/js/modules/entradas/apuracao.js.
 *
 * @var string $competencia  AAAA-MM
 * @var array  $apuracao     debitos, creditos, pendentes, saldo
 * @var array  $debito       linhas
 * @var array  $linhasCred
 * @var array  $linhasPend
 */
$fmt = static fn ($v) => number_format((float) $v, 2, ',', '.');
$d = $apuracao['debitos'];
$c = $apuracao['creditos'];
$p = $apuracao['pendentes'];
$s = $apuracao['saldo'];

$colunas = [
    ['label' => 'Documento', 'render' => static fn ($l) => (string) $l['documento']],
    ['label' => 'Número', 'nowrap' => true, 'render' => static fn ($l) => (string) $l['numero']],
    ['label' => 'Data', 'nowrap' => true, 'render' => static fn ($l) => (string) $l['data']],
    ['label' => 'IBS estadual', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($l) => $fmt($l['v_ibs_uf'] ?? 0)],
    ['label' => 'IBS municipal', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($l) => $fmt($l['v_ibs_mun'] ?? 0)],
    ['label' => 'CBS', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($l) => $fmt($l['v_cbs'] ?? 0)],
    ['label' => 'Créd. presumido ZFM', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($l) => $fmt($l['v_zfm'] ?? 0)],
];
$quadro = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('entradas/apuracao') ?>>
    <header>
        <h1 class="font-display text-heading-xl text-text">Apuração de IBS/CBS: <?= e($competencia) ?></h1>
        <p class="text-caption text-muted">O imposto das suas vendas e serviços, menos o imposto das compras já pagas.</p>
    </header>

    <div class="flex flex-wrap items-end gap-3 print:hidden">
        <form action="<?= e(site_url('entradas/apuracao')) ?>" method="get" <?= js_module('entradas/enviar-ao-mudar') ?>>
            <?= component('input', ['name' => 'competencia', 'label' => 'Mês', 'type' => 'month', 'value' => $competencia]) ?>
        </form>
        <?= component('button', ['label' => 'Baixar CSV', 'icon' => 'download', 'variant' => 'outline', 'href' => site_url('entradas/apuracaoCsv?competencia=' . urlencode($competencia))]) ?>
        <?= component('button', ['label' => 'Imprimir', 'icon' => 'printer', 'variant' => 'outline', 'attrs' => ['data-apuracao-imprimir' => true]]) ?>
        <?= component('button', ['label' => 'Voltar às entradas', 'icon' => 'chevron-left', 'variant' => 'ghost', 'href' => site_url('entradas?competencia=' . urlencode($competencia))]) ?>
    </div>

    <?= component('alert', ['variant' => 'warning', 'title' => 'Apuração assistida', 'message' => 'Confira com a apuração oficial da Receita/CG-IBS e com o seu contador. Em 2026 os valores são de teste e não são recolhidos.']) ?>

    <div class="grid gap-4 md:grid-cols-3">
        <?php foreach ([['Débitos das vendas e serviços', $d, (int) $d['qtd'] . ' nota(s) autorizada(s) (NF-e, NFC-e, NFS-e)', 'warning'], ['Créditos das compras pagas', $c, (int) $c['qtd'] . ' nota(s) de compra', 'success']] as [$titulo, $t, $rodape, $variante]) { ?>
            <section class="<?= e($quadro) ?>" aria-label="<?= e($titulo) ?>">
                <h2 class="flex flex-wrap items-center gap-2 text-body-strong text-text"><?= e($titulo) ?> <?= component('pill-status', ['label' => $variante === 'success' ? 'Crédito' : 'Débito', 'variant' => $variante]) ?></h2>
                <div class="mt-2 flex flex-col gap-0.5 text-body-md text-text">
                    <div>IBS estadual: R$ <?= e($fmt($t['ibs_uf'])) ?></div>
                    <div>IBS municipal: R$ <?= e($fmt($t['ibs_mun'])) ?></div>
                    <div>CBS: R$ <?= e($fmt($t['cbs'])) ?></div>
                    <?php if ($t['zfm'] > 0) { ?><div>Crédito presumido ZFM: R$ <?= e($fmt($t['zfm'])) ?></div><?php } ?>
                    <div class="mt-2 text-heading-sm text-text">R$ <?= e($fmt($t['total'])) ?></div>
                </div>
                <p class="mt-1 text-caption text-muted"><?= e($rodape) ?></p>
            </section>
        <?php } ?>
        <section class="<?= e($quadro) ?> border-2" aria-label="Saldo">
            <h2 class="text-body-strong text-text">Saldo</h2>
            <div class="mt-2 flex flex-col gap-0.5 text-body-md text-text">
                <?php foreach ([['IBS estadual', 'ibs_uf'], ['IBS municipal', 'ibs_mun'], ['CBS', 'cbs']] as [$rotulo, $k]) { ?>
                    <div class="flex flex-wrap items-center gap-2"><?= e($rotulo) ?>:
                        <?php if ($s[$k]['credor'] > 0) { ?>
                            <?= component('pill-status', ['label' => 'crédito de R$ ' . $fmt($s[$k]['credor']), 'variant' => 'success', 'dot' => false]) ?>
                        <?php } else { ?>
                            <?= component('pill-status', ['label' => 'a recolher R$ ' . $fmt($s[$k]['a_recolher']), 'variant' => 'warning', 'dot' => false]) ?>
                        <?php } ?>
                    </div>
                <?php } ?>
                <div class="mt-2 text-heading-sm text-text">
                    <?= e($s['total']['credor'] > 0 ? 'Crédito a transportar: R$ ' . $fmt($s['total']['credor']) : 'A recolher: R$ ' . $fmt($s['total']['a_recolher'])) ?>
                </div>
            </div>
            <p class="mt-1 text-caption text-muted">Débitos − créditos</p>
        </section>
    </div>

    <p class="text-body-md text-warning-ink">
        Crédito pendente de pagamento: R$ <?= e($fmt($p['total'])) ?> (<?= (int) $p['qtd'] ?> nota(s)).
        Só vira crédito depois de informada a data de pagamento da nota de compra.
    </p>

    <?php foreach ([['Detalhe dos débitos', $d['qtd'], $debito['linhas']], ['Detalhe dos créditos (compras pagas)', $c['qtd'], $linhasCred], ['Detalhe do crédito pendente', $p['qtd'], $linhasPend]] as [$titulo, $qtd, $linhas]) { ?>
        <details class="rounded-xl border border-border bg-surface p-4 print:border-0" data-apuracao-detalhe>
            <summary class="cursor-pointer text-body-strong text-text"><?= e($titulo) ?> (<?= (int) $qtd ?>)</summary>
            <div class="mt-3">
                <?= component('data-table', ['columns' => $colunas, 'rows' => $linhas, 'caption' => $titulo, 'dense' => true, 'empty' => 'Nenhum documento neste mês.']) ?>
            </div>
        </details>
    <?php } ?>
</div>
