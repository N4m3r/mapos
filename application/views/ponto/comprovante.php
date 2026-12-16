<?php
$labels = [
    'entrada' => 'Entrada', 'saida' => 'Saída',
    'inicio_intervalo' => 'Início do intervalo', 'fim_intervalo' => 'Fim do intervalo',
];
$linha = 'flex justify-between gap-3 border-b border-dashed border-border py-1';
?><!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprovante de Ponto</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/dist/imprimir.css')) ?>">
    <script src="<?= e(base_url('assets/js/acoes.js')) ?>?v=<?= e(asset_versao('assets/js/acoes.js')) ?>" nonce="<?= e(csp_nonce()) ?>"></script>
</head>
<body>
    <div class="cupom">
        <h2 class="text-center text-sm font-bold">COMPROVANTE DE PONTO</h2>
        <p class="mb-3 text-center text-muted">Registro eletrônico</p>
        <p class="my-3 text-center text-3xl font-bold"><?= e(date('H:i', strtotime($registro->data_hora))) ?></p>
        <div class="<?= e($linha) ?>"><span class="text-muted">Tipo</span><span><?= e($labels[$registro->tipo] ?? $registro->tipo) ?></span></div>
        <div class="<?= e($linha) ?>"><span class="text-muted">Colaborador</span><span><?= e($colaborador->nome ?? '-') ?></span></div>
        <div class="<?= e($linha) ?>"><span class="text-muted">Data</span><span><?= e(date('d/m/Y', strtotime($registro->data_hora))) ?></span></div>
        <div class="<?= e($linha) ?>"><span class="text-muted">Registro nº</span><span>#<?= e(sprintf('%06d', $registro->id)) ?></span></div>
        <?php if ($registro->dentro_geofence !== null) { ?>
            <div class="<?= e($linha) ?>"><span class="text-muted">Localização</span><span><?= e($registro->dentro_geofence ? 'Dentro da área' : 'Fora (' . (int) $registro->distancia_metros . 'm)') ?></span></div>
        <?php } ?>
        <?php if ($registro->face_score !== null) { ?>
            <div class="<?= e($linha) ?>"><span class="text-muted">Facial</span><span><?= e(number_format($registro->face_score, 2)) ?></span></div>
        <?php } ?>
        <p class="mt-3 text-center text-muted">Emitido em <?= e(date('d/m/Y H:i')) ?></p>
        <button type="button" data-acao="imprimir" class="mt-3 w-full rounded-md bg-primary px-4 py-2.5 text-center text-button-cap text-on-primary print:hidden">Imprimir</button>
    </div>
</body>
</html>
