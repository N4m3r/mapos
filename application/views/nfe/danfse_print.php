<?php
// DANFSe no leiaute oficial (NT 008/2026, Anexo I). Dados prontos de danfse_oficial().
$qr = danfse_qrcode($d['chave']);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <title>DANFSe - NFS-e <?= e($d['numero']) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        @page { size: A4 portrait; margin: 5mm; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Microsoft Sans Serif', Arial, Helvetica, sans-serif; font-size: 7pt; color: #000; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .pagina { width: 200mm; min-height: 286mm; display: flex; flex-direction: column; border: 1pt solid #000; background: #fff; }
        @media screen { body { background: #d9d9d9; } .pagina { margin: 12px auto; } }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .bloco { border-top: .5pt solid #000; }
        td { padding: .6mm 1mm; vertical-align: top; overflow-wrap: anywhere; }
        .bloco td { height: 6.3mm; }
        .l { font: bold 6pt Arial, Helvetica, sans-serif; }
        .id .l { font-size: 7pt; }
        .titulo { background: #f2f2f2; font: bold 7pt Arial, Helvetica, sans-serif; }
        .cinza { background: #f2f2f2; }
        .bloco td.descricao { height: 12mm; white-space: pre-line; }
        .bloco td.faixa { height: auto; text-align: center; }
        .topo { background: #f2f2f2; }
        .topo td { height: 11.6mm; vertical-align: middle; }
        .topo img { width: 38mm; }
        .nome { text-align: center; font: bold 9pt Arial, Helvetica, sans-serif; }
        .invalida { color: #f00; }
        .qr { text-align: center; font-size: 6pt; }
        .qr img { width: 17mm; height: 17mm; margin: 1mm 0; }
        .canhoto { margin-top: auto; }
    </style>
</head>

<body>
    <div class="pagina">
        <table class="topo">
            <colgroup><col style="width:22%"><col style="width:50%"><col style="width:28%"></colgroup>
            <tr>
                <td><img src="<?= e(base_url('assets/img/logo-nfse.png')) ?>" alt="NFS-e"></td>
                <td class="nome">
                    DANFSe v2.1<br>Documento Auxiliar da NFS-e
                    <?php if ($d['homologacao']) : ?><div class="invalida">NFS-e SEM VALIDADE JURÍDICA</div><?php endif; ?>
                </td>
                <td>
                    <div style="font-size:8pt"><?= e($d['municipio']) ?></div>
                    <div style="font-size:6pt"><?= e($d['ambienteGerador']) ?><br><?= e($d['tipoAmbiente']) ?></div>
                </td>
            </tr>
        </table>

        <table class="bloco id">
            <colgroup><col style="width:25%"><col style="width:25%"><col style="width:25%"><col style="width:25%"></colgroup>
            <?php foreach ($d['identificacao'] as $i => $linha) : ?>
                <tr>
                    <?php foreach ($linha as [$titulo, $valor, $colunas, $classe]) : ?>
                        <td colspan="<?= (int) $colunas ?>" class="<?= e($classe) ?>"><div class="l"><?= e($titulo) ?></div><?= e($valor) ?></td>
                    <?php endforeach; ?>
                    <?php if ($i === 0) : ?>
                        <td rowspan="4" class="qr">
                            <?php if ($qr !== '') : ?><img src="<?= e($qr) ?>" alt="QR Code"><?php endif; ?>
                            <div>A autenticidade desta NFS-e pode ser verificada pela leitura deste código QR ou pela consulta da chave de acesso no portal nacional da NFS-e</div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </table>

        <?php foreach ($d['blocos'] as $bloco) : ?>
            <table class="bloco">
                <colgroup><col style="width:25%"><col style="width:25%"><col style="width:25%"><col style="width:25%"></colgroup>
                <?php if (isset($bloco['faixa'])) : ?>
                    <tr><td colspan="4" class="faixa"><?= e($bloco['faixa']) ?></td></tr>
                <?php else : ?>
                    <?php foreach ($bloco['linhas'] as $linha) : ?>
                        <tr>
                            <?php foreach ($linha as [$titulo, $valor, $colunas, $classe]) : ?>
                                <?php if ($classe === 'titulo') : ?>
                                    <td class="titulo"><?= e($valor) ?></td>
                                <?php elseif ($classe === 'descricao') : ?>
                                    <td colspan="<?= (int) $colunas ?>" class="descricao"><span class="l"><?= e($titulo) ?></span>
<?= e($valor) ?></td>
                                <?php else : ?>
                                    <td colspan="<?= (int) $colunas ?>" class="<?= e($classe) ?>"><div class="l"><?= e($titulo) ?></div><?= e($valor) ?></td>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </table>
        <?php endforeach; ?>

        <table class="bloco">
            <tr><td class="titulo">INFORMAÇÕES COMPLEMENTARES</td></tr>
            <tr><td><?= e($d['complementares']) ?></td></tr>
        </table>

        <table class="bloco canhoto">
            <colgroup><col style="width:25%"><col style="width:25%"><col style="width:50%"></colgroup>
            <tr>
                <td><div class="l">DATA CIENTIFICAÇÃO:</div></td>
                <td><div class="l">IDENTIFICAÇÃO E ASSINATURA</div></td>
                <td><div class="l">Nº NFS-e / CHAVE NFS-e</div><?= e($d['numero'] . ' / ' . $d['chave']) ?></td>
            </tr>
        </table>
    </div>

    <script src="<?= e(base_url('assets/js/imprimir.js')) ?>"></script>
</body>

</html>
