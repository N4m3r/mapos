<?php
/**
 * OS em PDF para download (mPDF): mesmo conteúdo e ordem da impressão A4
 * (os/imprimirOs e os/partes/impressao-via). Mudou lá, muda aqui. O mPDF só
 * entende CSS simples, por isso o layout é feito com tabelas.
 *
 * Variáveis: $result (Os_model::getById), $produtos, $servicos, $emitente,
 * $semValores (técnico de campo: sem preços, totais nem Pix) e, opcionais,
 * $duasVias, $assinaturas, $observacoesTecnico, $qrCode e $chavePix.
 */
require_once APPPATH . 'helpers/emitente_helper.php';
require_once APPPATH . 'helpers/os_pdf_helper.php';

$valores = empty($semValores);
$dinheiro = static fn ($v): string => 'R$ ' . number_format((float) $v, 2, ',', '.');
$numero = str_pad((string) $result->idOs, 4, '0', STR_PAD_LEFT);
$dataInicial = ! empty($result->dataInicial) ? dataBr($result->dataInicial) : '';
$dataFinal = ! empty($result->dataFinal) ? dataBr($result->dataFinal) : '';
$encerrada = in_array($result->status ?? '', ['Finalizado', 'Faturado'], true);

$totalProdutos = 0.0;
foreach ($produtos as $p) {
    $totalProdutos += (float) $p->subTotal;
}
$totalServicos = 0.0;
foreach ($servicos as $s) {
    $totalServicos += (float) osValorDoItem($s);
}
$total = $totalProdutos + $totalServicos;
$comDesconto = (float) ($result->valor_desconto ?? 0);

$logo = trim((string) ($emitente->url_logo ?? ''));
$logo = $logo !== '' ? convertUrlToUploadsPath($logo) : null;
$logo = $logo && is_file($logo) ? $logo : null;

$textos = [
    'DESCRIÇÃO' => $result->descricaoProduto ?? null,
    'DEFEITO APRESENTADO' => $result->defeito ?? null,
    'OBSERVAÇÕES' => $result->observacoes ?? null,
    'PARECER TÉCNICO' => $result->laudoTecnico ?? null,
    'TERMO DE GARANTIA' => ! empty($result->garantias_id) ? ($result->textoGarantia ?? null) : null,
];
$temAprovacao = in_array($result->aprovacao_status ?? '', ['aprovado', 'reprovado'], true);
$temAceite = in_array($result->aceite_status ?? '', ['aceito', 'recusado'], true);
$quando = static fn ($data): string => ! empty($data) ? ' em ' . date('d/m/Y H:i', strtotime((string) $data)) : '';

$porTipo = [];
foreach ($assinaturas ?? [] as $assinatura) {
    $porTipo[$assinatura->tipo] = $assinatura;
}
$campos = ['cliente_saida' => ['Assinatura do cliente', 'Cliente'], 'tecnico_saida' => ['Assinatura do técnico', 'Técnico']];
$vias = ! empty($duasVias) ? ['Via cliente', 'Via Empresa'] : [''];
?>
<html>
<head>
<meta charset="utf-8">
<style>
    /* Medidas da impressão A4 (assets/src/imprimir.css): 12px = 9pt, margem de 5mm + 7mm. */
    @page { margin: 12mm; }
    body { font-family: rubik; font-size: 9pt; line-height: 1.5; color: #1f1633; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: middle; }
    .caixa { border: 0.2mm solid #cfcfdb; }
    .caixa td { padding: 9px 7px; line-height: 1.6; }
    .titulo { border: 0.2mm solid #cfcfdb; background: #f3f4f6; margin-top: 10px; }
    .titulo td { padding: 8px 4px; font-weight: bold; }
    .subtitulo { border: 0.2mm solid #cfcfdb; background: #f3f4f6; padding: 6px; margin-top: 10px; font-weight: bold; }
    .dados { border: 0.2mm solid #cfcfdb; padding: 7px 6px; font-weight: bold; }
    .grade { margin-top: 10px; }
    .grade th { background: #f3f4f6; border: 0.2mm solid #cfcfdb; padding: 3px 8px; text-align: center; font-weight: bold; }
    .grade td { border: 0.2mm solid #cfcfdb; padding: 3px 8px; }
    .centro { text-align: center; }
    .direita { text-align: right; }
    .suave { color: #6b6b80; font-size: 8pt; }
</style>
</head>
<body>
<?php foreach ($vias as $indice => $via) { ?>
    <?php if ($indice > 0) { ?><pagebreak /><?php } ?>

    <table class="caixa">
        <tr>
            <?php if ($logo) { ?><td width="29%"><img src="<?= e($logo) ?>" style="max-width: 47mm; max-height: 25mm;"></td><?php } ?>
            <td style="padding-left: 12px;">
                <b style="font-size: 12pt;"><?= e(emitente_nome_exibicao($emitente)) ?></b><br>
                <?php if (! empty($emitente->nome_fantasia) && trim($emitente->nome_fantasia) !== trim((string) $emitente->nome)) { ?><span class="suave"><?= e($emitente->nome) ?></span><br><?php } ?>
                <?php foreach (emitente_cabecalho($emitente) as $linha) { ?><?= e($linha) ?><br><?php } ?>
            </td>
            <td width="24%" class="direita">
                <?php if (! empty($emitente->telefone)) { ?><b>Tel: <?= e($emitente->telefone) ?></b><br><?php } ?>
                <?php if (! empty($emitente->email)) { ?><b><?= e($emitente->email) ?></b><br><?php } ?>
                <?php if (! empty($result->nome)) { ?>Responsável: <b><?= e($result->nome) ?></b><?php } ?>
            </td>
        </tr>
    </table>

    <table class="titulo">
        <tr>
            <td width="30%"><?= e($via) ?></td>
            <td class="centro" style="font-size: 13.5pt;">ORDEM DE SERVIÇO #<?= e($numero) ?></td>
            <td width="30%" class="direita" style="font-size: 9pt;">Emissão: <?= e(date('d/m/Y H:i:s')) ?></td>
        </tr>
    </table>

    <?php if ($dataInicial !== '') { ?>
        <table class="grade">
            <tr>
                <th>STATUS</th><th>DATA INICIAL</th><th>DATA FINAL</th>
                <?php if (! empty($result->garantia)) { ?><th>GARANTIA</th><?php } ?>
                <?php if ($encerrada) { ?><th>VENC. GARANTIA</th><?php } ?>
            </tr>
            <tr>
                <td class="centro"><?= e($result->status) ?></td>
                <td class="centro"><?= e($dataInicial) ?></td>
                <td class="centro"><?= e($dataFinal) ?></td>
                <?php if (! empty($result->garantia)) { ?><td class="centro"><?= e($result->garantia . ' dia(s)') ?></td><?php } ?>
                <?php if ($encerrada) { ?><td class="centro"><?= e(dateInterval($result->dataFinal, $result->garantia ?? '')) ?></td><?php } ?>
            </tr>
        </table>
    <?php } ?>

    <div class="subtitulo">DADOS DO CLIENTE</div>
    <div class="dados">
        <table>
            <tr>
                <td width="55%" style="vertical-align: top; font-weight: bold;">
                    <b><?= e($result->nomeCliente ?? '') ?></b><br>
                    <b>CPF/CNPJ: <?= e($result->documento ?? '') ?></b><br>
                    <?= e(trim(($result->contato_cliente ?? '') . ' ' . ($result->telefone ?? ''))) ?><?= e(! empty($result->telefone) && ! empty($result->celular) ? ' / ' . $result->celular : ($result->celular ?? '')) ?><br>
                    <?= e($result->email ?? '') ?>
                    <?php if (! empty($result->chamado_id)) { ?><br>Chamado: <b><?= e($result->chamado_id) ?></b><?php } ?>
                </td>
                <td class="direita" style="vertical-align: top; font-weight: bold;">
                    <?= e(implode(', ', array_filter([$result->rua ?? '', $result->numero ?? '', $result->bairro ?? '']))) ?><br>
                    <?= e(implode(' - ', array_filter([$result->complemento ?? '', $result->cidade ?? '', $result->estado ?? '']))) ?><br>
                    <?php if (! empty($result->cep)) { ?>CEP: <?= e($result->cep) ?><?php } ?>
                </td>
            </tr>
        </table>
    </div>

    <?php foreach ($textos as $rotulo => $texto) {
        if (trim((string) $texto) === '') {
            continue;
        } ?>
        <div class="subtitulo"><?= e($rotulo) ?></div>
        <div class="dados"><?= printSafeHtml($texto) ?></div>
    <?php } ?>

    <?php if ($produtos) { ?>
        <table class="grade">
            <tr>
                <th>PRODUTO(S)</th><th width="12%">CÓD. FAB.</th><th width="10%">NCM</th><th width="13%">EAN</th><th width="7%">QTD</th>
                <?php if ($valores) { ?><th width="10%">UNT</th><th width="14%" class="direita">SUBTOTAL</th><?php } ?>
            </tr>
            <?php foreach ($produtos as $p) { ?>
                <tr>
                    <td><?= e($p->descricao) ?><?= printSafeHtml(osDescontoItemNota($p)) ?></td>
                    <td class="centro"><?= e($p->cod_fabricante ?? '') ?></td>
                    <td class="centro"><?= e($p->ncm ?? '') ?></td>
                    <td class="centro"><?= e($p->ean ?? '') ?></td>
                    <td class="centro"><?= e($p->quantidade) ?></td>
                    <?php if ($valores) { ?>
                        <td class="centro"><?= e(number_format((float) ($p->preco ?: ($p->precoVenda ?? 0)), 2, ',', '.')) ?></td>
                        <td class="direita"><?= e($dinheiro($p->subTotal)) ?></td>
                    <?php } ?>
                </tr>
            <?php } ?>
            <?php if ($valores) { ?>
                <tr><td colspan="6" class="direita"><b>TOTAL PRODUTOS:</b></td><td class="direita"><b><?= e($dinheiro($totalProdutos)) ?></b></td></tr>
            <?php } ?>
        </table>
    <?php } ?>

    <?php if ($servicos) { ?>
        <table class="grade">
            <tr>
                <th>SERVIÇO(S)</th><th width="10%">QTD</th>
                <?php if ($valores) { ?><th width="10%">UNT</th><th width="15%" class="direita">SUBTOTAL</th><?php } ?>
            </tr>
            <?php foreach ($servicos as $s) { ?>
                <tr>
                    <td><?= e($s->nome) ?><?= printSafeHtml(osDescontoItemNota($s)) ?></td>
                    <td class="centro"><?= e($s->quantidade ?: 1) ?></td>
                    <?php if ($valores) { ?>
                        <td class="centro"><?= e(number_format((float) ($s->preco ?: ($s->precoVenda ?? 0)), 2, ',', '.')) ?></td>
                        <td class="direita"><?= e($dinheiro(osValorDoItem($s))) ?></td>
                    <?php } ?>
                </tr>
            <?php } ?>
            <?php if ($valores) { ?>
                <tr><td colspan="3" class="direita"><b>TOTAL SERVIÇOS:</b></td><td class="direita"><b><?= e($dinheiro($totalServicos)) ?></b></td></tr>
            <?php } ?>
        </table>
    <?php } ?>

    <?php if ($total != 0 && $valores) { ?>
        <table style="margin-top: 8px;">
            <tr>
                <td width="18%"><?php if (! empty($qrCode)) { ?><img src="<?= e($qrCode) ?>" style="width: 32mm;"><?php } ?></td>
                <td width="30%" class="centro">
                    <?php if (! empty($qrCode)) { ?>Escaneie o QRCode ao lado para pagar por Pix<br><br>Chave Pix: <b><?= e($chavePix ?? '') ?></b><?php } ?>
                </td>
                <td width="4%"></td>
                <td style="vertical-align: middle;">
                    <table class="grade">
                        <tr><th colspan="2">RESUMO DOS VALORES</th></tr>
                        <?php if ($comDesconto != 0) { ?>
                            <tr><td width="65%"><b>SUBTOTAL</b></td><td><b><?= e($dinheiro($total)) ?></b></td></tr>
                            <tr><td><b>DESCONTO</b></td><td><b><?= e($dinheiro($comDesconto - $total)) ?></b></td></tr>
                            <tr><td><b>TOTAL</b></td><td><b><?= e($dinheiro($comDesconto)) ?></b></td></tr>
                        <?php } else { ?>
                            <tr><td width="65%"><b>TOTAL</b></td><td><b><?= e($dinheiro($total)) ?></b></td></tr>
                        <?php } ?>
                    </table>
                </td>
            </tr>
        </table>
    <?php } ?>

    <?php if ($indice === 0 && ! empty($observacoesTecnico)) { ?>
        <div class="subtitulo">OBSERVAÇÕES DO TÉCNICO</div>
        <div class="dados">
            <?php foreach ($observacoesTecnico as $observacao) { ?>
                <span class="suave"><?= e(date('d/m/Y H:i', strtotime((string) $observacao->data_hora))) ?> · <?= e($observacao->nome_usuario ?: 'Técnico') ?></span><br>
                <?php foreach (explode("\n", (string) $observacao->texto) as $linha) { ?><?= e($linha) ?><br><?php } ?>
            <?php } ?>
        </div>
    <?php } ?>

    <?php if ($temAprovacao || $temAceite) { ?>
        <div class="subtitulo">REGISTRO DE APROVAÇÃO DO CLIENTE</div>
        <div class="dados">
            <?php if ($temAprovacao) { ?>
                Orçamento <b><?= e($result->aprovacao_status === 'aprovado' ? 'APROVADO' : 'REPROVADO') ?></b> por <b><?= e($result->aprovacao_nome ?: '—') ?></b><?= e($quando($result->aprovacao_data ?? null) . (! empty($result->aprovacao_ip) ? ' (IP ' . $result->aprovacao_ip . ')' : '')) ?><br>
                <?php if (! empty($result->aprovacao_obs)) { ?><i>Motivo: <?= e($result->aprovacao_obs) ?></i><br><?php } ?>
            <?php } ?>
            <?php if ($temAceite) { ?>
                Serviço <b><?= e($result->aceite_status === 'aceito' ? 'ACEITO' : 'RECUSADO') ?></b> por <b><?= e($result->aceite_nome ?: '—') ?></b><?= e($quando($result->aceite_data ?? null) . (! empty($result->aceite_ip) ? ' (IP ' . $result->aceite_ip . ')' : '')) ?><br>
                <?php if (! empty($result->aceite_obs)) { ?><i>Observação: <?= e($result->aceite_obs) ?></i><?php } ?>
            <?php } ?>
        </div>
    <?php } ?>

    <div style="page-break-inside: avoid; border: 0.2mm solid #d1d5db; padding: 6px; margin-top: 10px;">
        <table>
            <tr>
                <td width="33%">Data inicial: <b><?= e($dataInicial) ?></b></td>
                <td width="34%" class="centro">ORDEM DE SERVIÇO <b>#<?= e($numero) ?></b></td>
                <td class="direita">Data final: <b><?= e($dataFinal) ?></b></td>
            </tr>
        </table>
        <?php
        $assinados = [];
    foreach ($campos as $tipo => [$rotulo, $padrao]) {
        $assinatura = $porTipo[$tipo] ?? null;
        $assinados[] = [
            'imagem' => $assinatura ? osPdfImagem((string) ($assinatura->assinatura ?? '')) : null,
            'texto' => $assinatura ? ($assinatura->nome_assinante ?: $padrao) : $rotulo,
        ];
    } ?>
        <table style="margin-top: 6mm;">
            <tr>
                <?php foreach ($assinados as $campo) { ?>
                    <td width="5%"></td>
                    <td width="40%" class="centro" style="height: 16mm; vertical-align: bottom; border-bottom: 0.2mm solid #141413;">
                        <?php if ($campo['imagem'] !== null) { ?><img src="<?= e($campo['imagem']) ?>" style="max-height: 15mm; max-width: 40mm;"><?php } ?>
                    </td>
                    <td width="5%"></td>
                <?php } ?>
            </tr>
            <tr>
                <?php foreach ($assinados as $campo) { ?>
                    <td></td><td class="centro"><?= e($campo['texto']) ?></td><td></td>
                <?php } ?>
            </tr>
        </table>
    </div>
<?php } ?>
</body>
</html>
