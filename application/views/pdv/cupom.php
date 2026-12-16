<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprovante - venda #<?= (int) $venda->idVendas ?></title>
    <link rel="stylesheet" href="<?= e(base_url('assets/dist/imprimir.css')) ?>">
</head>
<body>
    <div class="cupom">
        <div class="text-center">
            <strong><?= e($emitente->nome ?? '') ?></strong><br>
            <?= e($emitente->cnpj ?? '') ?><br>
            <?= e(trim(($emitente->rua ?? '') . ', ' . ($emitente->numero ?? '') . ' - ' . ($emitente->cidade ?? ''), ' ,-')) ?><br>
            <?= e($emitente->telefone ?? '') ?>
        </div>
        <hr class="my-1.5 border-t border-dashed border-text">
        <div class="text-center"><strong>COMPROVANTE DE VENDA #<?= (int) $venda->idVendas ?></strong><br>NÃO É DOCUMENTO FISCAL</div>
        <div class="text-center"><?= e(date('d/m/Y H:i')) ?></div>
        <hr class="my-1.5 border-t border-dashed border-text">
        <table class="cupom-tabela">
            <?php foreach ($itens as $i) { ?>
                <tr><td colspan="2"><?= e($i->descricao) ?></td></tr>
                <tr><td><?= (int) $i->quantidade ?> x <?= e(number_format((float) $i->preco, 2, ',', '.')) ?></td><td class="text-right"><?= e(number_format((float) $i->subTotal, 2, ',', '.')) ?></td></tr>
            <?php } ?>
        </table>
        <hr class="my-1.5 border-t border-dashed border-text">
        <table class="cupom-tabela">
            <tr><td>Subtotal</td><td class="text-right"><?= e(number_format((float) $venda->valorTotal, 2, ',', '.')) ?></td></tr>
            <?php if ((float) $venda->desconto > 0) { ?><tr><td>Desconto</td><td class="text-right">-<?= e(number_format((float) $venda->desconto, 2, ',', '.')) ?></td></tr><?php } ?>
            <tr class="text-sm font-bold"><td>TOTAL</td><td class="text-right">R$ <?= e(number_format((float) $venda->valorTotal - (float) $venda->desconto, 2, ',', '.')) ?></td></tr>
            <?php foreach ($pagamentos['pagamentos'] as $p) { ?>
                <tr><td><?= e($formas[$p['forma']] ?? $p['forma']) ?></td><td class="text-right"><?= e(number_format($p['valor'], 2, ',', '.')) ?></td></tr>
            <?php } ?>
            <?php if ($pagamentos['troco'] > 0) { ?><tr><td>Troco</td><td class="text-right"><?= e(number_format($pagamentos['troco'], 2, ',', '.')) ?></td></tr><?php } ?>
        </table>
        <hr class="my-1.5 border-t border-dashed border-text">
        <div class="text-center">
            Cliente: <?= e($venda->nomeCliente) ?><br>
            <?php if (! empty($venda->observacoes)) { ?><?= e($venda->observacoes) ?><br><?php } ?>
            Obrigado pela preferência!
        </div>
    </div>
    <script src="<?= e(base_url('assets/js/imprimir.js')) ?>"></script>
</body>
</html>
