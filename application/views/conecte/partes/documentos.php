<?php
/**
 * Notas fiscais autorizadas e boletos de uma OS, na área do cliente. O DANFE
 * abre em outra aba (Mine::notaDanfe(), que confere a posse); o boleto abre o
 * link do gateway só quando a URL é http(s) (cobrancaUrlSegura()). PIX copia e
 * cola e linha digitável usam o botão de copiar do módulo conecte/copiar.
 *
 * @var list<object>|null        $notasFiscais
 * @var array<int, object>|null  $boletosPorNota Cobrança por idNota
 */
$notasFiscais = $notasFiscais ?? [];
$boletosPorNota = $boletosPorNota ?? [];

$notas = array_values(array_filter($notasFiscais, static fn ($n) => ($n->status ?? '') === 'autorizada'));
$boletos = [];
foreach ($notasFiscais as $nota) {
    $boleto = $boletosPorNota[$nota->idNota] ?? null;
    if ($boleto !== null && ($boleto->status ?? '') !== 'CANCELLED') {
        $boletos[] = $boleto;
    }
}

if ($notas === [] && $boletos === []) {
    return;
}
?>
<section class="flex flex-col gap-3" aria-labelledby="secao-documentos" <?= js_module('conecte/copiar') ?>>
    <h2 id="secao-documentos" class="text-heading-sm text-text">Nota fiscal e boleto</h2>

    <?php if ($notas !== []) { ?>
        <?= component('data-table', [
            'caption' => 'Notas fiscais da OS',
            'rows' => $notas,
            'columns' => [
                ['label' => 'Número', 'nowrap' => true, 'render' => fn ($n) => $n->numero . ($n->serie ? '/' . $n->serie : '')],
                ['label' => 'Tipo', 'nowrap' => true, 'render' => fn ($n) => $n->tipo === 'nfe' ? 'NF-e' : 'NFS-e'],
                ['label' => 'Emissão', 'align' => 'right', 'nowrap' => true, 'render' => fn ($n) => dataBr($n->data_autorizacao ?: $n->data_emissao)],
                ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => fn ($n) => dinheiro($n->valor_total)],
                ['label' => 'Documento', 'align' => 'right', 'nowrap' => true, 'render' => fn ($n) => component('button', ['label' => 'Ver ou imprimir', 'icon' => 'printer', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('mine/notaDanfe/' . (int) $n->idNota), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']])],
            ],
        ]) ?>
    <?php } ?>

    <?php foreach ($boletos as $indice => $boleto) { ?>
        <?php
        $link = cobrancaUrlSegura($boleto->link ?? null) ?? cobrancaUrlSegura($boleto->payment_url ?? null) ?? cobrancaUrlSegura($boleto->pdf ?? null);
        $pill = cobrancaStatusPill($boleto->status);
        $idPix = 'boleto-pix-' . $indice;
        $idLinha = 'boleto-linha-' . $indice;
        ?>
        <article class="rounded-xl border border-border bg-surface p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-heading-sm tabular-nums text-text"><?= e(dinheiro(((float) $boleto->total) / 100)) ?></p>
                    <p class="text-caption text-muted"><?= e('Vencimento: ' . dataBr($boleto->expire_at)) ?></p>
                </div>
                <div class="flex items-center gap-2">
                    <?= component('pill-status', $pill) ?>
                    <?php if ($link !== null && ! in_array($pill['label'], ['Paga', 'Cancelada', 'Estornada'], true)) { ?>
                        <?= component('button', ['label' => 'Abrir ou pagar o boleto', 'icon' => 'external-link', 'size' => 'sm', 'href' => $link, 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
                    <?php } ?>
                </div>
            </div>
            <?php foreach ([[$idPix, 'PIX copia e cola', $boleto->pix ?? null], [$idLinha, 'Linha digitável', $boleto->barcode ?? null]] as [$idCampo, $rotulo, $valor]) { ?>
                <?php if (! empty($valor)) { ?>
                    <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:items-end">
                        <div class="min-w-0 flex-1">
                            <?= component('input', ['name' => $idCampo, 'id' => $idCampo, 'label' => $rotulo, 'value' => $valor, 'readonly' => true, 'class' => 'font-mono text-caption']) ?>
                        </div>
                        <?= component('button', ['label' => 'Copiar', 'icon' => 'copy', 'variant' => 'outline', 'attrs' => ['data-copiar' => $idCampo, 'aria-label' => 'Copiar ' . mb_strtolower($rotulo)]]) ?>
                    </div>
                <?php } ?>
            <?php } ?>
        </article>
    <?php } ?>
</section>
