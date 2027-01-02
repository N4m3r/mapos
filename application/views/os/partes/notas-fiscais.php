<?php
/**
 * Aba "Notas fiscais" da OS (do fork): as notas emitidas (NFS-e e NF-e), com o
 * boleto/PIX (Cora) de cada uma. Os botões abrem os modais de
 * partes/modais-fiscal.php e são ligados por assets/js/modules/os/fiscal.js:
 * [data-modal-abrir="emitir-nota"] (corrigir e retransmitir),
 * [data-modal-abrir="gerar-boleto"], [data-os-boleto-verificar],
 * [data-os-boleto-simular] e [data-os-pix-copiar].
 *
 * @var object       $os
 * @var list<object> $notasFiscais     Linhas de notas_fiscais da OS
 * @var array<int, list<object>> $boletosPorNota  nota_id => cobranças (parcelas)
 * @var bool         $coraStage        Cora em homologação: libera "simular pagamento"
 * @var object|null  $configNfe
 * @var array<string, bool> $pode
 */
$notas = (array) ($notasFiscais ?? []);
$boletosPorNota = (array) ($boletosPorNota ?? []);
$proximaParcela = (array) ($proximaParcela ?? []);
$configNfe = $configNfe ?? null;
$coraStage = ! empty($coraStage);

$this->load->config('payment_gateways');
$gateways = $this->config->item('payment_gateways') ?: [];

$statusDaNota = ['autorizada' => 'success', 'rejeitada' => 'danger', 'cancelada' => 'neutral', 'substituida' => 'progress', 'erro' => 'warning'];
$quitados = ['PAID', 'RECEIVED', 'CONFIRMED'];
$problemas = ['LATE', 'CANCELLED', 'OVERDUE'];

$colunaBoleto = static function ($nota) use ($boletosPorNota, $gateways, $pode, $configNfe, $coraStage, $quitados, $problemas, $proximaParcela) {
    // Cobrança a prazo: parcela da nota ainda sem boleto.
    $cobrarProxima = null;
    $proxima = $proximaParcela[$nota->idNota] ?? null;
    if ($proxima && ! empty($pode['gerar_boleto'])) {
        $cobrarProxima = component('button', ['label' => 'Cobrar parcela ' . $proxima['parcela'] . '/' . $proxima['de'] . ' (R$ ' . number_format($proxima['cents'] / 100, 2, ',', '.') . ')', 'icon' => 'barcode', 'variant' => 'outline', 'size' => 'sm', 'attrs' => [
            'data-os-boleto-saldo' => true,
            'data-nota-id' => (string) $nota->idNota,
            'data-url' => site_url('cobrancas/gerarPorNota'),
        ]]);
    }
    $ativos = array_values(array_filter($boletosPorNota[$nota->idNota] ?? [], static fn ($b) => ! in_array($b->status, ['CANCELLED', 'cancelada'], true)));
    if ($ativos === []) {
        if ($cobrarProxima !== null) {
            return $cobrarProxima;
        }
        if ($nota->status === 'autorizada' && ! empty($pode['gerar_boleto'])) {
            $valores = boletoValoresNota($nota, $configNfe);

            return component('button', ['label' => 'Gerar boleto/PIX', 'icon' => 'barcode', 'variant' => 'outline', 'size' => 'sm', 'attrs' => [
                'data-modal-abrir' => 'gerar-boleto',
                'data-valor-nota' => (string) $nota->idNota,
                'data-valor-bruto' => number_format($valores['bruto'], 2, '.', ''),
                'data-valor-iss' => number_format($valores['iss'], 2, '.', ''),
                'data-valor-liquido' => number_format($valores['liquido'], 2, '.', ''),
            ]]);
        }

        return '—';
    }

    $partes = [];
    foreach ($ativos as $indice => $boleto) {
        $pago = in_array($boleto->status, $quitados, true);
        try {
            $rotulo = (string) getCobrancaTransactionStatus($gateways, $boleto->payment_gateway, $boleto->status);
        } catch (Throwable) {
            $rotulo = (string) $boleto->status;
        }
        $partes[] = component('pill-status', ['label' => $rotulo, 'variant' => $pago ? 'success' : (in_array($boleto->status, $problemas, true) ? 'danger' : 'warning'), 'attrs' => ['data-os-boleto-status' => (string) $boleto->idCobranca]]);
        $partes[] = ($indice + 1) . '/' . count($ativos) . ' · R$ ' . number_format($boleto->total / 100, 2, ',', '.')
            . (! empty($boleto->expire_at) ? ' · venc. ' . date('d/m/Y', strtotime($boleto->expire_at)) : '')
            . ((float) $boleto->valor_iss_retido > 0 ? ' · ISS ret. R$ ' . number_format($boleto->valor_iss_retido, 2, ',', '.') : '');
        if (! empty($boleto->pdf)) {
            $partes[] = component('button', ['label' => 'Baixar boleto (PDF)', 'icon' => 'barcode', 'icon_only' => true, 'tone' => 'more', 'size' => 'sm', 'href' => (string) $boleto->pdf, 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]);
        }
        if (! empty($boleto->pix)) {
            $partes[] = component('button', ['label' => 'Copiar código PIX', 'icon' => 'qr-code', 'icon_only' => true, 'tone' => 'more', 'size' => 'sm', 'attrs' => ['data-os-pix-copiar' => true, 'data-pix' => (string) $boleto->pix]]);
        }
        if (! $pago && ! empty($pode['ver_cobranca_nfe'])) {
            $partes[] = component('button', ['label' => 'Verificar pagamento', 'icon' => 'search', 'icon_only' => true, 'tone' => 'more', 'size' => 'sm', 'attrs' => ['data-os-boleto-verificar' => true, 'data-id' => (string) $boleto->idCobranca, 'data-url' => site_url('cobrancas/verificarPagamento')]]);
            if ($coraStage) {
                $partes[] = component('button', ['label' => 'Simular pagamento (homologação)', 'icon' => 'circle-check', 'icon_only' => true, 'tone' => 'more', 'size' => 'sm', 'attrs' => ['data-os-boleto-simular' => true, 'data-id' => (string) $boleto->idCobranca, 'data-url' => site_url('cobrancas/simularPagamentoCora')]]);
            }
        }
        $partes[] = new HtmlSeguro('<span class="basis-full"></span>');
    }
    array_pop($partes);
    if ($cobrarProxima !== null) {
        $partes[] = new HtmlSeguro('<span class="basis-full"></span>');
        $partes[] = $cobrarProxima;
    }

    return $partes;
};

$colunas = [
    ['label' => 'Tipo', 'nowrap' => true, 'render' => static fn ($n) => [$n->tipo === 'nfe' ? 'NF-e (produtos)' : 'NFS-e (serviços)'] + ((int) $n->ambiente === 2 ? [1 => component('badge', ['label' => 'Homolog.', 'size' => 'sm'])] : [])],
    ['label' => 'Nº / série', 'nowrap' => true, 'render' => static fn ($n) => $n->numero . ' / ' . $n->serie],
    ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($n) => dinheiro($n->valor_total)],
    ['label' => 'Emissão', 'nowrap' => true, 'hide_until' => 'lg', 'render' => static fn ($n) => $n->data_emissao ? date('d/m/Y H:i', strtotime($n->data_emissao)) : '—'],
    ['label' => 'Status', 'nowrap' => true, 'render' => static fn ($n) => component('pill-status', ['label' => ucfirst((string) $n->status), 'variant' => $statusDaNota[$n->status] ?? 'warning'])],
    ['label' => 'Chave / retorno', 'hide_until' => 'xl', 'class' => 'max-w-60 text-caption [overflow-wrap:anywhere]', 'render' => static fn ($n) => trim(($n->chave ?: '') . ($n->motivo ? "\n" . mb_substr((string) $n->motivo, 0, 140) : '')) ?: '—'],
    ['label' => 'Boleto / PIX', 'class' => 'min-w-40 text-caption', 'render' => $colunaBoleto],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => static function ($n) use ($pode) {
        $botoes = [];
        if (in_array($n->status, ['autorizada', 'cancelada'], true)) {
            $botoes[] = component('button', ['label' => 'Baixar XML da nota ' . $n->numero, 'icon' => 'download', 'icon_only' => true, 'tone' => 'view', 'size' => 'sm', 'href' => site_url('nfe/xml/' . (int) $n->idNota)]);
        }
        if ($n->status === 'autorizada') {
            $botoes[] = component('button', ['label' => 'Imprimir ' . ($n->tipo === 'nfe' ? 'DANFE' : 'DANFSe') . ' da nota ' . $n->numero, 'icon' => 'printer', 'icon_only' => true, 'tone' => 'print', 'size' => 'sm', 'href' => site_url('nfe/danfe/' . (int) $n->idNota), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]);
            if (! empty($pode['cancelar_nfe'])) {
                $botoes[] = component('button', ['label' => 'Cancelar a nota ' . $n->numero . ' (na tela de notas fiscais)', 'icon' => 'x', 'icon_only' => true, 'tone' => 'delete', 'size' => 'sm', 'href' => site_url('nfe/gerenciar?status=autorizada')]);
            }
        }
        if (in_array($n->status, ['rejeitada', 'erro'], true) && ! empty($pode['emitir_nfe']) && ! empty($n->os_id)) {
            $botoes[] = component('button', ['label' => 'Corrigir e retransmitir', 'icon' => 'upload', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'emitir-nota', 'data-valor-os' => (string) $n->os_id, 'data-valor-tipo' => $n->tipo === 'nfe' ? 'nfe' : 'nfse']]);
        }

        return $botoes === [] ? '—' : $botoes;
    }],
];
?>
<div class="flex flex-col gap-3">
    <?= component('data-table', [
        'caption' => 'Notas fiscais da OS',
        'rows' => $notas,
        'columns' => $colunas,
        'empty' => component('empty-state', [
            'title' => 'Nenhuma nota fiscal emitida para esta OS',
            'message' => ! empty($pode['emitir_nfe']) ? 'Use "Emitir NFS-e" ou "Emitir NF-e" no topo da tela quando a OS estiver aprovada, finalizada ou faturada.' : null,
            'icon' => 'receipt',
            'class' => 'border-0',
        ]),
    ]) ?>
    <?php if (! empty($pode['ver_nfe'])) { ?>
        <div class="text-right">
            <?= component('button', ['label' => 'Gerenciar notas fiscais', 'icon' => 'list', 'variant' => 'dark', 'block' => true, 'href' => site_url('nfe/gerenciar')]) ?>
        </div>
    <?php } ?>
</div>
