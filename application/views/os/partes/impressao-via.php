<?php
/**
 * Uma via da impressão A4 da OS (via do cliente ou via da empresa). Valores e
 * Pix só aparecem com $permissao_eOs (a impressão do técnico os oculta).
 *
 * @var object $result
 * @var string $rotuloVia
 * @var bool   $mostrarObservacoesTecnico
 */
$totalServico = 0;
$totalProdutos = 0;
$valores = ! empty($permissao_eOs);
?>
    <header class="doc-cabecalho">
        <?php $this->load->view('comum/_emitente_cabecalho', ['emitente' => $emitente, 'quem' => $result->nome ?? '', 'rotulo_quem' => 'Responsável']); ?>
    </header>
    <section class="w-full py-2.5">
        <div class="doc-titulo">
            <?php if ($configuration['control_2vias']) : ?><span class="doc-so-impressao absolute left-1 text-[13px]"><?= e($rotuloVia) ?></span><?php endif; ?>
            ORDEM DE SERVIÇO #<?= e(str_pad($result->idOs, 4, 0, STR_PAD_LEFT)) ?>
            <span class="absolute right-1 text-[13px]">Emissão: <?= date('d/m/Y H:i:s') ?></span>
        </div>

        <?php if ($result->dataInicial != null): ?>
            <div>
                <table class="doc-tabela">
                    <thead>
                        <tr>
                            <th class="text-center">STATUS</th>
                            <th class="text-center">DATA INICIAL</th>
                            <th class="text-center">DATA FINAL</th>
                            <?php if ($result->garantia) : ?>
                                <th class="text-center">GARANTIA</th>
                            <?php endif; ?>
                            <?php if (in_array($result->status, ['Finalizado', 'Faturado'])) : ?>
                                <th class="text-center">VENC. GARANTIA</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="text-center"><?= e($result->status) ?></td>
                            <td class="text-center"><?= e(dataBr($result->dataInicial)) ?></td>
                            <td class="text-center"><?= e(dataBr($result->dataFinal)) ?></td>
                            <?php if ($result->garantia) : ?>
                                <td class="text-center"><?= e($result->garantia . ' dia(s)') ?></td>
                            <?php endif; ?>
                            <?php if (in_array($result->status, ['Finalizado', 'Faturado'])) : ?>
                                <td class="text-center"><?= e(dateInterval($result->dataFinal, $result->garantia)) ?></td>
                            <?php endif; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="doc-subtitulo">DADOS DO CLIENTE</div>
        <div class="doc-dados">
            <div>
                <span><b><?= e($result->nomeCliente) ?></b></span><br />
                <span>CPF/CNPJ: <?= e($result->documento) ?></span><br />
                <span><?= e($result->contato_cliente.' '.$result->telefone) ?><?= e($result->telefone && $result->celular ? ' / '.$result->celular : $result->celular) ?></span><br />
                <span><?= e($result->email) ?></span><br />
                    <?php if (! empty($result->chamado_id)) : ?><span>Chamado: <b><?= e($result->chamado_id) ?></b></span><br /><?php endif; ?>
            </div>
            <div class="text-right">
                <?php /* Só as partes preenchidas, sem vírgulas e traços soltos. */ ?>
                <span><?= e(implode(', ', array_filter([$result->rua, $result->numero, $result->bairro]))) ?></span><br />
                <span><?= e(implode(' - ', array_filter([$result->complemento, $result->cidade, $result->estado]))) ?></span><br />
                <?php if (! empty($result->cep)) : ?><span>CEP: <?= e($result->cep) ?></span><br /><?php endif; ?>
            </div>
        </div>

        <?php if ($result->descricaoProduto) : ?>
            <div class="doc-subtitulo">DESCRIÇÃO</div>
            <div class="doc-dados">
                <div class="text-justify">
                    <?= printSafeHtml($result->descricaoProduto) ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($result->defeito) : ?>
            <div class="doc-subtitulo">DEFEITO APRESENTADO</div>
            <div class="doc-dados">
                <div class="text-justify">
                    <?= printSafeHtml($result->defeito) ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($result->observacoes) : ?>
            <div class="doc-subtitulo">OBSERVAÇÕES</div>
            <div class="doc-dados">
                <div class="text-justify">
                    <?= printSafeHtml($result->observacoes) ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($result->laudoTecnico) : ?>
					<div class="doc-subtitulo">PARECER TÉCNICO</div>
            <div class="doc-dados">
                <div class="text-justify">
    						<?= printSafeHtml($result->laudoTecnico) ?>
						</div>
            </div>
        <?php endif; ?>

        <?php if ($result->garantias_id) : ?>
            <div class="doc-subtitulo">TERMO DE GARANTIA</div>
            <div class="doc-dados">
                <div class="text-justify"><?= printSafeHtml($result->textoGarantia) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($produtos) : ?>
            <div>
                <table class="doc-tabela">
                    <thead>
                        <tr>
                            <th>PRODUTO(S)</th>
                            <th class="w-[12%] text-center">CÓD. FAB.</th>
                            <th class="w-[10%] text-center">NCM</th>
                            <th class="w-[12%] text-center">EAN</th>
                            <th class="w-[10%] text-center">QTD</th>
                            <?php if ($valores) : ?>
                                <th class="w-[10%] text-center">UNT</th>
                                <th class="w-[15%] text-right">SUBTOTAL</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produtos as $p) :
                            $totalProdutos = $totalProdutos + $p->subTotal;
                            echo '<tr>';
                            echo '  <td>' . e($p->descricao) . osDescontoItemNota($p) . '</td>';
                            echo '  <td class="text-center">' . e($p->cod_fabricante ?? '') . '</td>';
                            echo '  <td class="text-center">' . e($p->ncm ?? '') . '</td>';
                            echo '  <td class="text-center">' . e($p->ean ?? '') . '</td>';
                            echo '  <td class="text-center">' . e($p->quantidade) . '</td>';
                            if ($valores) {
                                echo '  <td class="text-center">' . number_format($p->preco ?: $p->precoVenda, 2, ',', '.') . '</td>';
                                echo '  <td class="text-right">R$ ' . number_format($p->subTotal, 2, ',', '.') . '</td>';
                            }
                            echo '</tr>';
                        endforeach; ?>
                        <?php if ($valores) : ?>
                            <tr>
                                <td colspan="6" class="text-right"><b>TOTAL PRODUTOS:</b></td>
                                <td class="text-right"><b>R$ <?= number_format($totalProdutos, 2, ',', '.') ?></b></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if ($servicos) : ?>
            <div>
                <table class="doc-tabela">
                    <thead>
                        <tr>
                            <th>SERVIÇO(S)</th>
                            <th class="w-[10%] text-center">QTD</th>
                            <?php if ($valores) : ?>
                                <th class="w-[10%] text-center">UNT</th>
                                <th class="w-[15%] text-right">SUBTOTAL</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        setlocale(LC_MONETARY, 'en_US');
            foreach ($servicos as $s) :
                $preco = $s->preco ?: $s->precoVenda;
                $subtotal = osValorDoItem($s);
                $totalServico = $totalServico + $subtotal;
                echo '<tr>';
                echo '  <td>' . e($s->nome) . osDescontoItemNota($s) . '</td>';
                echo '  <td class="text-center">' . e(($s->quantidade ?: 1)) . '</td>';
                if ($valores) {
                    echo '  <td class="text-center">' . number_format($preco, 2, ',', '.') . '</td>';
                    echo '  <td class="text-right">R$ ' . number_format($subtotal, 2, ',', '.') . '</td>';
                }
                echo '</tr>';
            endforeach; ?>
                        <?php if ($valores) : ?>
                            <tr>
                                <td colspan="3" class="text-right"><b>TOTAL SERVIÇOS:</b></td>
                                <td class="text-right"><b>R$ <?= number_format($totalServico, 2, ',', '.') ?></b></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if (($totalProdutos != 0 || $totalServico != 0) && $valores) : ?>
            <div class="flex items-center justify-between">
                <div class="flex justify-between">
                    <?php if ($this->data['configuration']['pix_key']) : ?>
                        <div><img class="w-[130px]" src="<?= e($qrCode) ?>" alt="QR Code de Pagamento" /></div>
                        <div class="flex flex-wrap content-center">
                            <div class="w-full text-center"><span class="flex justify-center text-muted"><?= icon('camera', ['class' => 'size-5']) ?></span>Escaneie o QRCode ao lado para pagar por Pix</div>
                            <div class="mt-2 w-full break-words text-center">Chave Pix: <b><?= e($chaveFormatada) ?></b></div>
                        </div>
                    <?php else: ?>
                        <div></div>
                        <div></div>
                    <?php endif; ?>
                </div>
                <div class="w-[400px] text-right">
                    <div>
                        <table class="doc-tabela">
                            <thead>
                                <tr>
                                    <th colspan="2">RESUMO DOS VALORES</th>
                                </tr>
                            </thead>
                            <tbody class="font-bold">
                                <?php if ($result->valor_desconto != 0) : ?>
                                    <tr>
                                        <td class="w-[65%]">SUBTOTAL</td>
                                        <td>R$ <b><?= number_format($totalProdutos + $totalServico, 2, ',', '.') ?></b></td>
                                    </tr>
                                    <tr>
                                        <td>DESCONTO</td>
                                        <td>R$ <b><?= number_format($result->valor_desconto != 0 ? $result->valor_desconto - ($totalProdutos + $totalServico) : 0.00, 2, ',', '.') ?></b></td>
                                    </tr>
                                    <tr>
                                        <td>TOTAL</td>
                                        <td>R$ <?= number_format($result->valor_desconto, 2, ',', '.') ?></td>
                                    </tr>
                                <?php else : ?>
                                    <tr>
                                        <td class="w-[290px]">TOTAL</td>
                                        <td>R$ <?= number_format($totalProdutos + $totalServico, 2, ',', '.') ?></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <?php if (! empty($mostrarObservacoesTecnico)) : ?>
            <?php $this->load->view('os/partes/impressao-observacoes-tecnico', ['observacoes_tecnico' => $observacoes_tecnico ?? []]); ?>
        <?php endif; ?>
        <?php $this->load->view('os/partes/aprovacao-info', ['os' => $result, 'impressao' => true]); ?>
    </section>
    <footer class="doc-rodape">
        <div class="flex justify-between">
            <span>Data inicial: <b><?= e(dataBr($result->dataInicial)) ?></b></span>
            <span>ORDEM DE SERVIÇO <b>#<?= e(str_pad($result->idOs, 4, 0, STR_PAD_LEFT)) ?></b></span>
            <span>Data final: <b><?= e(dataBr($result->dataFinal)) ?></b></span>
        </div>
        <?php $this->load->view('os/partes/impressao-assinaturas', ['assinaturas' => $assinaturas ?? []]); ?>
    </footer>