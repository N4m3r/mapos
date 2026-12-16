<?php $totalServico = 0;
$totalProdutos = 0; ?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <title>Map_OS_<?php echo $result->idOs ?>_<?php echo html_escape($result->nomeCliente); ?></title>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="<?php echo base_url(); ?>assets/css/bootstrap.min.css?v=<?= asset_versao('assets/css/bootstrap.min.css') ?>" />
    <link rel="stylesheet" href="<?php echo base_url(); ?>assets/css/matrix-style.css?v=<?= asset_versao('assets/css/matrix-style.css') ?>" />
    <link href="<?php echo base_url(); ?>assets/font-awesome/css/font-awesome.css" rel="stylesheet" />
    <link href="<?= base_url('assets/css/custom.css'); ?>?v=<?= asset_versao('assets/css/custom.css') ?>" rel="stylesheet">
    <link href='https://fonts.googleapis.com/css?family=Open+Sans:400,700,800' rel='stylesheet' type='text/css'>
    <style>
        .table {

            width: 72mm;
            margin: auto;
        }

        body {
            width: 100%;
            height: 100%;
            margin: 0;
            padding: 0;
            background-color: #FAFAFA;
        }

        * {
            box-sizing: border-box;
            -moz-box-sizing: border-box;
        }

        .page {
            width: 80mm;
            min-height: 30cm;
            padding: 2mm;
            margin: 1mm auto;
            border: 1px #D3D3D3 solid;
            border-radius: 5px;
            background: white;
            box-shadow: 0 0 5px rgba(0, 0, 0, 0.1);
        }

        .subpage {
            padding: 0cm;
            border: 0px red solid;
            outline: 2cm #FFEAEA solid;
        }

        @page {
            size: auto;
            margin: 0;
        }

        @media print {

            html,
            body {
                width: 80mm;
                height: 30cm;
            }

            .page {
                margin: 0;
                border: initial;
                border-radius: initial;
                width: initial;
                min-height: initial;
                box-shadow: initial;
                background: initial;
                page-break-after: always;
            }
        }
    </style>
</head>

<body id=body class="body" style="background-color: rgba(0,0,0,.4)">
<div id ="principal">
    <div class="container-fluid page">
        <div class="row subpage">
            <div class="col-md-12">
                <div class="invoice-content">
                    <div class="invoice-head" style="margin-bottom: 0">
                        <table class="table table-sm">
                            <tbody>
                                <?php if ($emitente == null) { ?>
                                    <tr>
                                        <td colspan="5" class="alert">Você precisa configurar os dados do emitente. >>><a href="<?php echo base_url(); ?>index.php/mapos/emitente">Configurar</a>
                                            <<<</td> </tr> <?php } else { ?> 
                                    <td style="width: 25% ;text-align: center" ><img src="<?php echo $emitente->url_logo; ?>" style="max-height: 100px"></td>
                                    <tr>
                                        <td colspan="5" style="text-align: center; font-size: 11px;" >
                                            <span style="font-size: 12px; text-transform: uppercase"><b><?php echo html_escape($emitente->nome); ?></b></br></span>
                                            <?php if($emitente->cnpj != "00.000.000/0000-00") { ?><span class="icon"><i class="fas fa-fingerprint" style="margin:5px 1px"></i> <?php echo html_escape($emitente->cnpj); ?></span></br><?php } ?>
                                            <span><?php echo html_escape($emitente->rua . ', ' . $emitente->numero) . '</br>' . html_escape($emitente->bairro . ', ' . $emitente->cidade . ' - ' . $emitente->uf); ?></span></br>
                                            <span><?php echo html_escape($emitente->email); ?> - <?php echo html_escape($emitente->telefone); ?></span>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        <table class="table table-condensend">
                            <tbody>
                                <tr>
                                    <td style="width: 50%; padding-left: 0; font-size: 11px;">
                                        <ul>
                                            <li>
                                                <span><b>CLIENTE</b></br></span>
                                                <span><?php echo html_escape($result->nomeCliente); ?></br></span>
                                                <?= !empty($result->contato_cliente) ? '<span>' . $result->contato_cliente . ' </span>' : '' ?>
                                                    <?php if ($result->celular_cliente == $result->telefone_cliente) { ?>
                                                        <span><?= html_escape($result->celular_cliente) ?></span></br>
                                                    <?php } else { ?>
                                                        <?= !empty($result->telefone_cliente) ? $result->telefone_cliente : "" ?>
                                                        <?= !empty($result->celular_cliente) && !empty($result->telefone_cliente) ? ' / ' : "" ?>
                                                        <?= !empty($result->celular_cliente) ? $result->celular_cliente : "" ?></br>
                                                    <?php } ?>
                                                </span>
                                                <?php if (!empty($result->email)) : ?>
                                                        <span><?php echo html_escape($result->email); ?></span><br>
                                                <?php endif; ?>
                                                <span><?php
                                                    $retorno_end = array_filter([$result->rua, $result->numero, $result->complemento, $result->bairro]);
                                                    $endereco = implode(', ', $retorno_end);
                                                    if (!empty($endereco)) {echo html_escape($endereco) . '<br>';}
                                                    if (!empty($result->cidade) || !empty($result->estado) || !empty($result->cep)) { echo '<span>' . html_escape("{$result->cidade} - {$result->estado}, {$result->cep}") . '</span><br>';}
                                                ?></span>
                                            </li>
                                        </ul>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="text-align: center; width: 100%; font-size: 12px;">
                                        <b>N° OS: </b><span><?php echo $result->idOs ?></span>
                                        <span style="padding-left: 5%;"><b>Status: </b><?php echo $result->status ?></span></br>
                                        <b>Emissão:</b> <?php echo date('d/m/Y H:i:s') ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div style="margin-top: 0; padding-top: 0; font-size: 12px;">
                        <table class="table table-sm">
                            <tbody>
                                <?php if ($result->dataInicial != null) { ?>
                                    <tr>
                                        <td><b>Inicial: </b><?php echo date('d/m/Y', strtotime($result->dataInicial)); ?></td>
                                        <td><b>Final: </b><?php echo $result->dataFinal ? date('d/m/Y', strtotime($result->dataFinal)) : ''; ?></td>
                                        <?php if ($result->garantia != null) { ?><td><b>Garantia:</b></br><?php echo html_escape($result->garantia . ' dia(s)'); ?><?php } ?></td>
                                    </tr>
                                <?php } ?>
                                
                                <?php if ($result->descricaoProduto != null) { ?>
                                    <tr>
                                        <td colspan="5"><b>Descrição: </b><?php echo html_seguro($result->descricaoProduto) ?></td>
                                    </tr>
                                <?php } ?>
                                <?php if ($result->defeito != null) { ?>
                                    <tr>
                                        <td colspan="5"><b>Defeito Apresentado: </b><?php echo html_seguro($result->defeito) ?></td>
                                    </tr>
                                <?php } ?>
                                <?php if ($result->observacoes != null) { ?>
                                    <tr>
                                        <td colspan="5"><b>Observações: </b><?php echo html_seguro($result->observacoes) ?></td>
                                    </tr>
                                <?php } ?>
                                <?php if ($result->status != 'Aberto') { ?>
                                    <?php if ($result->laudoTecnico != null) { ?>
                                        <tr>
                                            <td colspan="5"><b>Laudo Técnico: </b><?php echo html_seguro($result->laudoTecnico) ?></td>
                                        </tr>
                                    <?php } ?>
                                <?php } ?>
                                <?php if ($result->garantias_id != null) { ?>
                                    <tr>
                                        <td colspan="5">
                                            <strong>Termo de Garantia: </strong><br>
                                            <?php echo html_seguro($result->textoGarantia) ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    <?php if ($produtos != null) { ?>
                        <table style='font-size: 11px;' class="table table-bordered table-sm" id="tblProdutos">
                            <thead>
                                <tr>
                                    <th>Qtd</th>
                                    <th>Produto</th>
                                    <th>Cód. fab.</th>
                                    <th>NCM</th>
                                    <th>EAN</th>
                                    <?php if ($permissao_eOs) : ?>
                                    <th>Unitário</th>
                                    <th>Subtotal</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                foreach ($produtos as $p) {
                                    $totalProdutos = $totalProdutos + $p->subTotal;
                                    echo '<tr>';
                                    echo '<td>' . $p->quantidade . '</td>';
                                    echo '<td>' . $p->descricao . '</td>';
                                    echo '<td>' . html_escape($p->cod_fabricante ?? '') . '</td>';
                                    echo '<td>' . html_escape($p->ncm ?? '') . '</td>';
                                    echo '<td>' . html_escape($p->ean ?? '') . '</td>';
                                    if ($permissao_eOs) {
                                        echo '<td>R$ ' . $p->preco ?: $p->precoVenda . '</td>';
                                        echo '<td>R$ ' . number_format($p->subTotal, 2, ',', '.') . '</td>';
                                    }
                                    echo '</tr>';
                                } ?>
                                <?php if ($permissao_eOs) : ?>
                                <tr>
                                    <td colspan="6" style="text-align: right"><strong>Total:</strong></td>
                                    <td><strong>R$ <?php echo number_format($totalProdutos, 2, ',', '.'); ?></strong></td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    <?php } ?>
                    <?php if ($servicos != null) { ?>
                        <table style='font-size: 11px;' class="table table-bordered table-sm">
                            <thead>
                                <tr>
                                    <th>Qtd</th>
                                    <th>Serviço</th>
                                    <?php if ($permissao_eOs) : ?>
                                    <th>Unitário</th>
                                    <th>Subtotal</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php setlocale(LC_MONETARY, 'en_US'); foreach ($servicos as $s) {
                                    $preco = $s->preco ?: $s->precoVenda;
                                    $subtotal = $preco * ($s->quantidade ?: 1);
                                    $totalServico = $totalServico + $subtotal;
                                    echo '<tr>';
                                    echo '<td>' . ($s->quantidade ?: 1) . '</td>';
                                    echo '<td>' . $s->nome . '</td>';
                                    if ($permissao_eOs) {
                                        echo '<td>R$ ' . $preco . '</td>';
                                        echo '<td>R$ ' . number_format($subtotal, 2, ',', '.') . '</td>';
                                    }
                                    echo '</tr>';
                                } ?>
                                <?php if ($permissao_eOs) : ?>
                                <tr>
                                    <td colspan="3" style="text-align: right"><strong>Total:</strong></td>
                                    <td><strong>R$ <?php echo number_format($totalServico, 2, ',', '.'); ?></strong></td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    <?php } ?>
                    <?php if ($permissao_eOs) : ?>
                    <table class="table table-bordered table-sm">
                        <tbody>
                            <tr>
                                <td colspan="5"> <?php
                                    if ($totalProdutos != 0 || $totalServico != 0) {
                                        if ($result->valor_desconto != 0) {
                                            echo "<h4 style='text-align: right; font-size: 13px;'>Subtotal: R$ " . number_format($totalProdutos + $totalServico, 2, ',', '.') . "</h4>";
                                            echo $result->valor_desconto != 0 ? "<h4 style='text-align: right; font-size: 13px;'> Desconto: R$ " . number_format($result->valor_desconto != 0 ? $result->valor_desconto - ($totalProdutos + $totalServico) : 0.00, 2, ',', '.') . "</h4>" : "";
                                            echo $result->valor_desconto != 0 ? "<h4 style='text-align: right; font-size: 13px;'> Total: R$ " . number_format($result->valor_desconto, 2, ',', '.') . "</h4>" : "";
                                        } else { echo "<h4 style='text-align: right; font-size: 13px;'>Total: R$ " . number_format($totalProdutos + $totalServico, 2, ',', '.') . "</h4>"; }
                                    } ?>
                                </td>
                            </tr>
                        </tbody>
                    <?php endif; ?>
                        <?php if (($result->status == 'Finalizado' || $result->status == 'Orçamento') && $permissao_eOs) { ?>
                            <?php if ($qrCode) : ?>
                                <td style="width: 15%; padding: 0;text-align:center;">
                                    <img style="margin:12px 0px 0px 0px" src="<?php echo base_url(); ?>assets/img/logo_pix.png" width="64px" alt="QR Code de Pagamento" /></br>
                                    <img style="margin:5px 0px 0px 0px" width="94px" src="<?= $qrCode ?>" alt="QR Code de Pagamento" /></br>
                                    <?php echo '<span style="margin:0px;font-size: 80%;text-align:center;">Chave PIX: ' . $chaveFormatada . '</span><hr>' ;?>
                                </td>
                            <?php endif ?>
                        <?php } ?>
                    </table>
                    <?php $this->load->view('os/_aprovacao_info', ['result' => $result]); ?>
                    <table class="table table-bordered table-sm" style="font-size: 15px">
                        <tbody>
                            <tr>
                                <td colspan="5">
                                    <b><p class="text-center">Assinatura do Cliente</p></b><br />
                                    <hr>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                      
                <!-- Via Da Empresa  -->
                <?php $totalServico = 0; $totalProdutos = 0; ?>
                    <div id="ViaEmpresa" <?php echo (!$configuration['control_2vias']) ? "style='display: none;'" : "style='display: block;'" ?>>
                        <div class="invoice-head" style="margin-bottom: 0">
                            <table class="table table-sm">
                                <tbody>
                                    <?php if ($emitente == null) { ?>
                                        <tr>
                                            <td colspan="5" class="alert">Você precisa configurar os dados do emitente. >>><a href="<?php echo base_url(); ?>index.php/mapos/emitente">Configurar</a><<<</td>
                                        </tr>
                                    <?php } else { ?>
                                        <td style="width: 25% ;text-align: center" ><img src="<?php echo $emitente->url_logo; ?>" style="max-height: 100px"></td>
                                    <tr>
                                        <td colspan="5" style="text-align: center; font-size: 11px;" >
                                            <span style="font-size: 12px; text-transform: uppercase"><b><?php echo html_escape($emitente->nome); ?></b></br></span>
                                            <?php if($emitente->cnpj != "00.000.000/0000-00") { ?><span class="icon"><i class="fas fa-fingerprint" style="margin:5px 1px"></i> <?php echo html_escape($emitente->cnpj); ?></span></br><?php } ?>
                                            <span><?php echo html_escape($emitente->rua . ', ' . $emitente->numero) . '</br>' . html_escape($emitente->bairro . ', ' . $emitente->cidade . ' - ' . $emitente->uf); ?></span></br>
                                            <span><?php echo html_escape($emitente->email); ?> - <?php echo html_escape($emitente->telefone); ?></span>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        <table class="table table-condensend">
                            <tbody>
                                <tr>
                                    <td style="width: 50%; padding-left: 0; font-size: 11px;">
                                        <ul>
                                            <li>
                                                <span><b>CLIENTE</b></br></span>
                                                <span><?php echo html_escape($result->nomeCliente); ?></br></span>
                                                <?= !empty($result->contato_cliente) ? '<span>' . $result->contato_cliente . ' </span>' : '' ?>
                                                    <?php if ($result->celular_cliente == $result->telefone_cliente) { ?>
                                                        <span><?= html_escape($result->celular_cliente) ?></span></br>
                                                    <?php } else { ?>
                                                        <?= !empty($result->telefone_cliente) ? $result->telefone_cliente : "" ?>
                                                        <?= !empty($result->celular_cliente) && !empty($result->telefone_cliente) ? ' / ' : "" ?>
                                                        <?= !empty($result->celular_cliente) ? $result->celular_cliente : "" ?></br>
                                                    <?php } ?>
                                                </span>
                                                <?php if (!empty($result->email)) : ?>
                                                        <span><?php echo html_escape($result->email); ?></span><br>
                                                <?php endif; ?>
                                                <span><?php
                                                    $retorno_end = array_filter([$result->rua, $result->numero, $result->complemento, $result->bairro]);
                                                    $endereco = implode(', ', $retorno_end);
                                                    if (!empty($endereco)) {echo html_escape($endereco) . '<br>';}
                                                    if (!empty($result->cidade) || !empty($result->estado) || !empty($result->cep)) { echo '<span>' . html_escape("{$result->cidade} - {$result->estado}, {$result->cep}") . '</span><br>';}
                                                ?></span>
                                            </li>
                                        </ul>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="text-align: center; width: 100%; font-size: 12px;">
                                        <b>N° OS: </b><span><?php echo $result->idOs ?></span>
                                        <span style="padding-left: 5%;"><b>Status: </b><?php echo $result->status ?></span></br>
                                        <b>Emissão:</b> <?php echo date('d/m/Y') ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                        <div style="margin-top: 0; padding-top: 0">
                                <table class="table table-sm">
                                    <tbody>
                                        <?php if ($result->dataInicial != null) { ?>
                                            <tr>
                                                <td>
                                                    <b>Inicial: </b>
                                                    <?php echo date('d/m/Y', strtotime($result->dataInicial)); ?>
                                                </td>
                                                <td>
                                                    <b>Final: </b>
                                                    <?php echo $result->dataFinal ? date('d/m/Y', strtotime($result->dataFinal)) : ''; ?>
                                                </td>
                                                <td>
                                                    <?php if ($result->garantia != null) { ?>
                                                        <b>Garantia: </b><?php echo html_escape($result->garantia . ' dia(s)'); ?>
                                                    <?php } ?>
                                                </td>
                                        <?php } ?>
                                        <?php if ($result->descricaoProduto != null) { ?>
                                            <tr>
                                                <td colspan="5">
                                                    <b>Descrição: </b><?php echo html_seguro($result->descricaoProduto) ?>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                        <?php if ($result->defeito != null) { ?>
                                            <tr>
                                                <td colspan="5">
                                                    <b>Defeito Apresentado: </b><?php echo html_seguro($result->defeito) ?>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                        <?php if ($result->observacoes != null) { ?>
                                            <tr>
                                                <td colspan="5">
                                                    <b>Observações: </b><?php echo html_seguro($result->observacoes) ?>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    <?php if ($result->status != 'Aberto') { ?>
                                        <?php if ($result->laudoTecnico != null) { ?>
                                            <tr>
                                                <td colspan="5">
                                                    <b>Laudo Técnico: </b><?php echo html_seguro($result->laudoTecnico) ?>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    <?php } ?>
                                    <?php if ($result->garantias_id != null) { ?>
                                    <tr>
                                        <td colspan="5">
                                            <strong>Termo de Garantia: </strong><br><?php echo html_seguro($result->textoGarantia) ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                                    </tbody>
                                </table>
                                <?php if ($produtos != null) { ?>
                            <table style='font-size: 11px;' class="table table-bordered table-sm" id="tblProdutos">
                                <thead>
                                    <tr>
                                        <th>Qtd</th>
                                        <th>Produto</th>
                                        <th>Cód. fab.</th>
                                        <th>NCM</th>
                                        <th>EAN</th>
                                        <?php if ($permissao_eOs) : ?>
                                        <th>Unitário</th>
                                        <th>Subtotal</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    foreach ($produtos as $p) {
                                        $totalProdutos = $totalProdutos + $p->subTotal;
                                        echo '<tr>';
                                        echo '<td>' . $p->quantidade . '</td>';
                                        echo '<td>' . $p->descricao . '</td>';
                                        echo '<td>' . html_escape($p->cod_fabricante ?? '') . '</td>';
                                        echo '<td>' . html_escape($p->ncm ?? '') . '</td>';
                                        echo '<td>' . html_escape($p->ean ?? '') . '</td>';
                                        if ($permissao_eOs) {
                                            echo '<td>R$ ' . $p->preco ?: $p->precoVenda . '</td>';
                                            echo '<td>R$ ' . number_format($p->subTotal, 2, ',', '.') . '</td>';
                                        }
                                        echo '</tr>';
                                    } ?>
                                    <?php if ($permissao_eOs) : ?>
                                    <tr>
                                        <td colspan="6" style="text-align: right"><strong>Total:</strong></td>
                                        <td><strong>R$ <?php echo number_format($totalProdutos, 2, ',', '.'); ?></strong></td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        <?php } ?>

                        <?php if ($servicos != null) { ?>
                            <table style='font-size: 11px;' class="table table-bordered table-sm">
                                <thead>
                                    <tr>
                                        <th>Qtd</th>
                                        <th>Serviço</th>
                                        <?php if ($permissao_eOs) : ?>
                                        <th>Unitário</th>
                                        <th>Subtotal</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php setlocale(LC_MONETARY, 'en_US'); foreach ($servicos as $s) {
                                        $preco = $s->preco ?: $s->precoVenda;
                                        $subtotal = $preco * ($s->quantidade ?: 1);
                                        $totalServico = $totalServico + $subtotal;
                                        echo '<tr>';
                                        echo '<td>' . ($s->quantidade ?: 1) . '</td>';
                                        echo '<td>' . $s->nome . '</td>';
                                        if ($permissao_eOs) {
                                            echo '<td>R$ ' . $preco . '</td>';
                                            echo '<td>R$ ' . number_format($subtotal, 2, ',', '.') . '</td>';
                                        }
                                        echo '</tr>';
                                    } ?>
                                    <?php if ($permissao_eOs) : ?>
                                    <tr>
                                        <td colspan="3" style="text-align: right"><strong>Total:</strong></td>
                                        <td><strong>R$ <?php echo number_format($totalServico, 2, ',', '.'); ?></strong></td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        <?php } ?>

                        <?php if ($permissao_eOs) : ?>
                        <table class="table table-bordered table-sm">
                            <tbody>
                                <tr>
                                    <td colspan="5"> <?php
                                        if ($totalProdutos != 0 || $totalServico != 0) {
                                            if ($result->valor_desconto != 0) {
                                                echo "<h4 style='text-align: right; font-size: 13px;'>Subtotal: R$ " . number_format($totalProdutos + $totalServico, 2, ',', '.') . "</h4>";
                                                echo $result->valor_desconto != 0 ? "<h4 style='text-align: right; font-size: 13px;'> Desconto: R$ " . number_format($result->valor_desconto != 0 ? $result->valor_desconto - ($totalProdutos + $totalServico) : 0.00, 2, ',', '.') . "</h4>" : "";
                                                echo $result->valor_desconto != 0 ? "<h4 style='text-align: right; font-size: 13px;'> Total: R$ " . number_format($result->valor_desconto, 2, ',', '.') . "</h4>" : "";
                                            } else { echo "<h4 style='text-align: right; font-size: 13px;'>Total: R$ " . number_format($totalProdutos + $totalServico, 2, ',', '.') . "</h4>"; }
                                        } ?>
                                    </td>
                                </tr>
                            </tbody>
                        <?php endif; ?>
                            <?php if (($result->status == 'Finalizado' || $result->status == 'Orçamento') && $permissao_eOs) { ?>
                                <?php if ($qrCode) : ?>
                                    <td style="width: 15%; padding: 0;text-align:center;">
                                        <img style="margin:12px 0px 0px 0px" src="<?php echo base_url(); ?>assets/img/logo_pix.png" width="64px" alt="QR Code de Pagamento" /></br>
                                        <img style="margin:5px 0px 0px 0px" width="94px" src="<?= $qrCode ?>" alt="QR Code de Pagamento" /></br>
                                        <?php echo '<span style="margin:0px;font-size: 80%;text-align:center;">Chave PIX: ' . $chaveFormatada . '</span><hr>' ;?>
                                    </td>
                                <?php endif ?>
                            <?php } ?>
                        </table>
                        <?php $this->load->view('os/_aprovacao_info', ['result' => $result]); ?>
                        <table class="table table-bordered table-sm" style="font-size: 15px">
                            <tbody>
                                <tr>

                                    <td colspan="5">
                                        <b><p class="text-center">Assinatura do Recebedor</p></b><br />
                                        <hr>
                                    </td>

                                </tr>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script nonce="<?= csp_nonce() ?>" type="text/javascript">
    // Aguarda o carregamento completo de todas as imagens antes de imprimir
    document.addEventListener('DOMContentLoaded', function() {
        var imagens = document.querySelectorAll('img');
        var totalImagens = imagens.length;
        var imagensCarregadas = 0;
        var imagensComErro = 0;

        function verificarImagens() {
            if (imagensCarregadas + imagensComErro === totalImagens) {
                // Pequeno delay adicional para garantir renderização completa
                setTimeout(function() {
                    window.print();
                }, 500);
            }
        }

        if (totalImagens === 0) {
            // Se não houver imagens, imprime após pequeno delay
            setTimeout(function() {
                window.print();
            }, 500);
        } else {
            imagens.forEach(function(img) {
                if (img.complete) {
                    imagensCarregadas++;
                    verificarImagens();
                } else {
                    img.addEventListener('load', function() {
                        imagensCarregadas++;
                        verificarImagens();
                    });
                    img.addEventListener('error', function() {
                        imagensComErro++;
                        // Define uma imagem placeholder para imagens que falharam
                        this.src = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTQwIiBoZWlnaHQ9IjE0MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTQwIiBoZWlnaHQ9IjE0MCIgZmlsbD0iI2YwZjBmMCIvPjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTIiIGZpbGw9IiM5OTkiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGR5PSIuM2VtIj5JbWFnZW0mbmJzcDtuw6NvJm5ic3A7Y2FycmVnYWRhPC90ZXh0Pjwvc3ZnPg==';
                        verificarImagens();
                    });
                }
            });
        }
    });
</script>
</body>
    <?= jquery_tags() ?>
    <script nonce="<?= csp_nonce() ?>" src="<?php echo base_url(); ?>assets/js/bootstrap.bundle.min.js"></script>
    <script nonce="<?= csp_nonce() ?>" src="<?php echo base_url(); ?>assets/js/bootstrap-jquery.js"></script>
    <script nonce="<?= csp_nonce() ?>" src="<?php echo base_url(); ?>assets/js/matrix.js"></script>

</html>
