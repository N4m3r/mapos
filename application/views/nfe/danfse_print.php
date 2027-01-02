<?php
// DANFSe no mesmo estilo da impressão da OS (CSS próprio, sem framework).
$fmt = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$dt = function ($iso) {
    $t = strtotime((string) $iso);
    return $t ? date('d/m/Y H:i', $t) : $iso;
};
$homolog = (string) ($d['ambiente'] ?? '') === '2';
$regimeSN = match ((string) ($d['opSimpNac'] ?? '')) {
    '1' => 'Não optante',
    '2' => 'Optante - MEI',
    '3' => 'Optante pelo Simples Nacional - ME/EPP',
    default => '-',
};
$retencao = match ((string) ($d['tpRet'] ?? '')) {
    '1' => 'Não retido',
    '2' => 'Retido pelo tomador',
    default => '-',
};
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <title>DANFSe - NFS-e <?= html_escape($d['numero']) ?> - <?= html_escape($d['tomaNome']) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <style>
        @page { size: A4; margin: 10mm; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #000; }
        header { display: flex; align-items: center; gap: 12px; border-bottom: 2px solid #000; padding-bottom: 6px; }
        header .emitente { flex: 1; }
        header .contatoEmitente { text-align: right; }
        .emissao { float: right; font-size: 11px; font-weight: normal; }
        .subtitle { break-after: avoid; }
        tr { break-inside: avoid; }
        .text-center { text-align: center; }
        .align-middle { vertical-align: middle; }
        .img-fluid, .imgLogo { max-width: 100%; height: auto; }
        .title { font-size: 15px; font-weight: bold; margin: 4px 0; }
        .subtitle { font-size: 11px; font-weight: bold; text-transform: uppercase; background: #eee; padding: 3px 6px; margin: 8px 0 0; border: 1px solid #000; }
        .table { width: 100%; border-collapse: collapse; margin: 0; }
        .table-bordered th, .table-bordered td { border: 1px solid #000; padding: 3px 6px; vertical-align: top; }
        .table-secondary th, .table-secondary td { background: #eee; }
        .alert-danger { border: 1px solid #000; padding: 6px; margin: 6px 0; font-weight: bold; }
        .via { display: none; }
        .danfse-chave { font-family: monospace; letter-spacing: 1px; word-break: break-all; text-align: center; }
        .tarja-homolog { background: #fff3cd; border: 1px solid #ffe08a; padding: 6px; text-align: center; font-weight: bold; margin: 6px 0; }
    </style>
</head>

<body>
    <div class="main-page">
        <div class="sub-page">
            <header>
                <?php if ($emitente == null) : ?>
                    <div class="alert alert-danger" role="alert">Configure os dados do emitente.</div>
                <?php else : ?>
                    <div class="imgLogo" class="align-middle">
                        <?php if (!empty($emitente->url_logo)) : ?>
                            <img src="<?= e($emitente->url_logo) ?>" class="img-fluid" style="width:140px;">
                        <?php endif; ?>
                    </div>
                    <div class="emitente">
                        <span style="font-size: 16px;"><b><?= html_escape($emitente->nome) ?></b></span></br>
                        <?php if ($emitente->cnpj != "00.000.000/0000-00") : ?>
                            <span class="align-middle">CNPJ: <?= html_escape($emitente->cnpj) ?></span></br>
                        <?php endif; ?>
                        <span class="align-middle">
                            <?= html_escape($emitente->rua . ', ' . $emitente->numero . ', ' . $emitente->bairro) ?><br>
                            <?= html_escape($emitente->cidade . ' - ' . $emitente->uf . ' - ' . $emitente->cep) ?>
                        </span>
                    </div>
                    <div class="contatoEmitente">
                        <span style="font-weight: bold;">Tel: <?= html_escape($emitente->telefone) ?></span></br>
                        <span style="font-weight: bold;"><?= html_escape($emitente->email) ?></span></br>
                        <?php if (!empty(trim($d['prestIM']))) : ?>
                            <span>Insc. Municipal: <b><?= html_escape(trim($d['prestIM'])) ?></b></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </header>

            <section>
                <div class="title">
                    NFS-e Nº <?= html_escape($d['numero']) ?>
                    <span class="emissao">Emissão: <?= html_escape($dt($d['dhProc'])) ?></span>
                </div>

                <?php if ($homolog) : ?>
                    <div class="tarja-homolog">AMBIENTE DE HOMOLOGAÇÃO — SEM VALOR FISCAL</div>
                <?php endif; ?>

                <div class="subtitle">DADOS DA NFS-e</div>
                <div class="tabela">
                    <table class="table table-bordered">
                        <tbody>
                            <tr>
                                <td><b>Competência:</b> <?= html_escape(date('m/Y', strtotime($d['competencia']))) ?></td>
                                <td><b>DPS:</b> Nº <?= html_escape($d['nDPS']) ?> / Série <?= html_escape($d['serieDps']) ?></td>
                                <td><b>Nº DFSe:</b> <?= html_escape($d['nDFSe']) ?></td>
                            </tr>
                            <tr>
                                <td><b>Município de Incidência do ISS:</b> <?= html_escape($d['municipioIncid']) ?> (<?= html_escape($d['cLocIncid']) ?>)</td>
                                <td><b>Local da Prestação:</b> <?= html_escape($d['municipioPrest']) ?></td>
                                <td><b>Data de Emissão:</b> <?= html_escape($dt($d['dhEmi'])) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="subtitle">CHAVE DE ACESSO DA NFS-e</div>
                <div class="tabela">
                    <table class="table table-bordered">
                        <tbody>
                            <tr><td class="danfse-chave"><?= html_escape($d['chave']) ?></td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="subtitle">DADOS DO TOMADOR</div>
                <div class="tabela">
                    <table class="table table-bordered">
                        <tbody>
                            <tr>
                                <td style="width:70%"><b>Nome/Razão Social:</b> <?= html_escape($d['tomaNome']) ?></td>
                                <td><b>CNPJ/CPF:</b> <?= html_escape(danfe_documento($d['tomaDoc'])) ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="subtitle">SERVIÇO PRESTADO</div>
                <div class="tabela">
                    <table class="table table-bordered">
                        <tbody>
                            <tr>
                                <td style="width:50%"><b>Cód. Tributação Nacional:</b> <?= html_escape($d['cTribNac']) ?></td>
                                <td><b>Cód. Tributação Municipal:</b> <?= html_escape($d['cTribMun']) ?></td>
                            </tr>
                            <tr>
                                <td colspan="2"><b>Discriminação:</b><br><?= nl2br(html_escape(danfse_discriminacao($d['servDesc']))) ?></td>
                            </tr>
                            <?php if (!empty($d['xTribNac'])) : ?>
                                <tr><td colspan="2"><b>Item da lista:</b> <?= html_escape($d['xTribNac']) ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="subtitle">TRIBUTAÇÃO</div>
                <div class="tabela">
                    <table class="table table-bordered">
                        <tbody>
                            <tr>
                                <td style="width:50%"><b>Regime de Tributação:</b> <?= html_escape($regimeSN) ?></td>
                                <td><b>Retenção do ISS:</b> <?= html_escape($retencao) ?></td>
                            </tr>
                            <?php if ($d['pTotTribSN'] !== '') : ?>
                                <tr>
                                    <td colspan="2"><b>Total aprox. de tributos (Simples Nacional):</b> <?= number_format((float) $d['pTotTribSN'], 2, ',', '.') ?>% — conforme Lei 12.741/2012</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php
                $ib = $d['ibscbs'] ?? [];
$aliq = fn ($v) => $v !== '' ? preg_replace('/(,\d\d)0+$/', '$1', number_format((float) $v, 4, ',', '.')) . '%' : '-';
$valor = fn ($v) => $v !== '' ? $fmt($v) : '-';
?>
                <?php if (!empty($ib)) : ?>
                    <div class="subtitle">TRIBUTAÇÃO IBS/CBS (REFORMA TRIBUTÁRIA)</div>
                    <div class="tabela">
                        <table class="table table-bordered">
                            <tbody>
                                <tr>
                                    <td style="width:50%"><b>CST IBS/CBS:</b> <?= html_escape($ib['cst'] ?: '-') ?></td>
                                    <td><b>cClassTrib:</b> <?= html_escape($ib['cClassTrib'] ?: '-') ?></td>
                                </tr>
                                <tr>
                                    <td><b>Indicador de operação (cIndOp):</b> <?= html_escape($ib['cIndOp'] ?: '-') ?></td>
                                    <td><b>Município de incidência:</b> <?= html_escape($ib['cLocIncid'] ?: '-') ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="subtitle">VALORES IBS/CBS</div>
                    <div class="tabela">
                        <table class="table table-bordered">
                            <thead>
                                <tr class="table-secondary">
                                    <th class="text-center">TRIBUTO</th>
                                    <th class="text-center">ALÍQUOTA</th>
                                    <th class="text-center">VALOR</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="text-center">IBS - Estado (UF)</td>
                                    <td class="text-center"><?= e($aliq($ib['pIBSUF'])) ?></td>
                                    <td class="text-center"><?= e($valor($ib['vIBSUF'])) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-center">IBS - Município</td>
                                    <td class="text-center"><?= e($aliq($ib['pIBSMun'])) ?></td>
                                    <td class="text-center"><?= e($valor($ib['vIBSMun'])) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-center">CBS</td>
                                    <td class="text-center"><?= e($aliq($ib['pCBS'])) ?></td>
                                    <td class="text-center"><?= e($valor($ib['vCBS'])) ?></td>
                                </tr>
                                <?php if ($ib['vIBS'] !== '') : ?>
                                    <tr>
                                        <td class="text-center"><b>IBS - Total</b></td>
                                        <td class="text-center">-</td>
                                        <td class="text-center"><b><?= e($fmt($ib['vIBS'])) ?></b></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <div class="subtitle">VALORES</div>
                <div class="tabela">
                    <table class="table table-bordered">
                        <thead>
                            <tr class="table-secondary">
                                <th class="text-center">VALOR DO SERVIÇO</th>
                                <th class="text-center">ALÍQUOTA ISS</th>
                                <th class="text-center">VALOR DO ISS</th>
                                <th class="text-center">VALOR LÍQUIDO</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-center"><?= e($fmt($d['vServ'])) ?></td>
                                <td class="text-center"><?= $d['pAliq'] !== '' ? number_format((float) $d['pAliq'], 2, ',', '.') . '%' : '-' ?></td>
                                <td class="text-center"><?= e($d['vISS'] !== '' ? $fmt($d['vISS']) : 'R$ 0,00') ?></td>
                                <td class="text-center"><b><?= e($fmt($d['vLiq'] !== '' ? $d['vLiq'] : $d['vServ'])) ?></b></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="font-size:11px;color:#555;margin-top:8px">
                    Documento gerado pelo MapOS a partir do XML autorizado pelo Sistema Nacional NFS-e.
                    Consulte a autenticidade pela chave de acesso em nfse.gov.br.
                </div>
            </section>
        </div>
    </div>

    <script src="<?= e(base_url('assets/js/imprimir.js')) ?>"></script>
</body>

</html>
