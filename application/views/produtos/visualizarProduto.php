<div class="ui-cabecalho">
    <div>
        <h1 class="ui-titulo"><i class="bx bx-package"></i> <?= html_escape($result->descricao) ?></h1>
        <p class="ui-subtitulo">Dados do produto e últimas movimentações de estoque.</p>
    </div>
</div>
<div class="accordion" id="collapse-group">
    <div class="accordion-item">
        <h2 class="accordion-header">
            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseGOne" aria-expanded="true" aria-controls="collapseGOne">
                <i class="fas fa-shopping-bag me-2"></i> Dados do Produto
            </button>
        </h2>
        <div class="accordion-collapse collapse show" id="collapseGOne" data-bs-parent="#collapse-group">
            <div class="accordion-body">
                <table class="table table-bordered">
                    <tbody>
                        <tr>
                            <td style="text-align: center; width: 30%"><strong>Código de Barra</strong></td>
                            <td>
                                <?php echo html_escape($result->codDeBarra); ?>
                            </td>
                        </tr>
                        <tr>
                            <td style="text-align: right; width: 30%"><strong>Código do fabricante</strong></td>
                            <td><?php echo html_escape($result->cod_fabricante ?? ''); ?></td>
                        </tr>
                        <tr>
                            <td style="text-align: right"><strong>NCM</strong></td>
                            <td><?php echo html_escape($result->ncm ?? ''); ?></td>
                        </tr>
                        <tr>
                            <td style="text-align: right"><strong>EAN</strong></td>
                            <td><?php echo html_escape($result->ean ?? ''); ?></td>
                        </tr>
                        <tr>
                            <td style="text-align: right; width: 30%"><strong>Descrição</strong></td>
                            <td>
                                <?php echo html_escape($result->descricao); ?>
                            </td>
                        </tr>
                        <tr>
                            <td style="text-align: right"><strong>Unidade</strong></td>
                            <td>
                                <?php echo html_escape($result->unidade); ?>
                            </td>
                        </tr>
                        <tr>
                            <td style="text-align: right"><strong>Preço de Compra</strong></td>
                            <td>R$
                                <?php echo $result->precoCompra; ?>
                            </td>
                        </tr>
                        <tr>
                            <td style="text-align: right"><strong>Preço de Venda</strong></td>
                            <td>R$
                                <?php echo $result->precoVenda; ?>
                            </td>
                        </tr>
                        <tr>
                            <td style="text-align: right"><strong>Estoque</strong></td>
                            <td>
                                <?php echo $result->estoque; ?>
                            </td>
                        </tr>
                        <tr>
                            <td style="text-align: right"><strong>Estoque Mínimo</strong></td>
                            <td>
                                <?php echo $result->estoqueMinimo; ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="widget-box">
    <div class="widget-title" style="margin: -20px 0 0">
        <span class="icon"><i class="bx bx-transfer"></i></span>
        <h5>Últimas movimentações de estoque</h5>
    </div>
    <div class="widget-content nopadding">
        <?php $this->load->view('produtos/_movimentacoes_tabela', ['movimentacoes' => $movimentacoes]); ?>
        <div style="padding:0 10px 10px"><a href="<?= site_url('produtos/movimentacoes?produto=' . (int) $result->idProdutos) ?>">Ver histórico completo</a></div>
    </div>
</div>
