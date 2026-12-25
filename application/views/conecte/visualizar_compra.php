<?php
/**
 * Compra do cliente (#2848). Só leitura: status, valores
 * (vendas/partes/totais), dados da venda, produtos (vendas/partes/produtos,
 * sem as ações do painel), as observações ao cliente e o PIX. As observações
 * internas da venda não aparecem aqui.
 *
 * @var object      $venda
 * @var array       $totais
 * @var list<object> $produtos
 * @var string|null $garantia_ate
 * @var array|null  $pix
 * @var object|null $emitente Dados da assistência (conecte/partes/emitente)
 */
$idVenda = (int) $venda->idVendas;
$garantia = vendaGarantiaPill($garantia_ate);

$dados = array_filter([
    'Data da compra' => dataBr($venda->dataVenda),
    'Vendedor' => (string) $venda->nome,
    'Garantia' => $garantia === null ? null : (int) $venda->garantia . ' dias, ' . lcfirst($garantia['label']),
], static fn ($valor) => $valor !== null && $valor !== '');

$clienteEndereco = trim(implode(', ', array_filter([
    trim(implode(', ', array_filter([$venda->rua ?? '', $venda->numero ?? '', $venda->complemento ?? '']))),
    $venda->bairro ?? '',
    trim(implode(' / ', array_filter([$venda->cidade ?? '', $venda->estado ?? '']))),
    ! empty($venda->cep) ? 'CEP ' . $venda->cep : '',
])));
$cliente = array_filter([
    'Nome' => (string) ($venda->nomeCliente ?? ''),
    'CPF ou CNPJ' => (string) ($venda->documento ?? ''),
    'Endereço' => $clienteEndereco,
    'E-mail' => (string) ($venda->emailCliente ?? ''),
    'Contato' => (string) ($venda->contato_cliente ?? ''),
    'Celular' => (string) ($venda->celular ?? ''),
], static fn ($valor) => $valor !== '');

$observacoes = trim(strip_tags((string) $venda->observacoes_cliente)) !== '' ? osTextoExibicao($venda->observacoes_cliente) : null;
?>
<div class="flex flex-col gap-4">
    <section class="overflow-hidden rounded-xl border border-border bg-surface shadow-card" aria-labelledby="doc-venda-titulo">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-border bg-surface-subtle px-4 py-3">
            <div class="flex flex-wrap items-center gap-3">
                <h1 id="doc-venda-titulo" class="flex items-center gap-2 text-heading-sm text-text"><?= icon('shopping-cart', ['class' => 'size-5 text-muted']) ?><?= e('Venda #' . $idVenda) ?></h1>
                <?= component('pill-status', osStatusPill($venda->status)) ?>
                <span class="text-caption text-muted"><?= e('Compra de ' . dataBr($venda->dataVenda)) ?></span>
            </div>
            <?= component('button', ['label' => 'Imprimir', 'icon' => 'printer', 'variant' => 'dark', 'size' => 'sm', 'href' => site_url('mine/imprimirCompra/' . $idVenda), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
        </header>

        <div class="flex flex-col gap-4 p-4 sm:p-6">
            <?php $this->load->view('conecte/partes/emitente'); ?>

            <dl class="grid gap-x-6 gap-y-3 border-y border-border py-3 sm:grid-cols-3">
                <?php foreach ($dados as $rotulo => $valor) { ?>
                    <div>
                        <dt class="text-caption font-semibold text-muted uppercase"><?= e($rotulo) ?></dt>
                        <dd class="text-body-md [overflow-wrap:anywhere] text-text"><?= e($valor) ?></dd>
                    </div>
                <?php } ?>
            </dl>

            <section aria-labelledby="secao-cliente">
                <h2 id="secao-cliente" class="text-heading-sm text-text">Cliente</h2>
                <dl class="mt-2 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <?php foreach ($cliente as $rotulo => $valor) { ?>
                        <div>
                            <dt class="text-caption font-semibold text-muted uppercase"><?= e($rotulo) ?></dt>
                            <dd class="text-body-md [overflow-wrap:anywhere] text-text"><?= e($valor) ?></dd>
                        </div>
                    <?php } ?>
                </dl>
            </section>

            <section aria-labelledby="secao-observacoes">
                <h2 id="secao-observacoes" class="text-heading-sm text-text">Observações</h2>
                <?php if ($observacoes === null) { ?>
                    <p class="mt-2 text-caption text-muted">Nenhuma observação nesta compra.</p>
                <?php } else { ?>
                    <div class="mt-2 text-body-md [overflow-wrap:anywhere] text-text"><?= componenteConteudo($observacoes) ?></div>
                <?php } ?>
            </section>

            <section class="flex flex-col gap-2" aria-labelledby="secao-produtos">
                <h2 id="secao-produtos" class="text-heading-sm text-text">Produtos</h2>
                <?php $this->load->view('vendas/partes/produtos'); ?>
            </section>

            <?php $this->load->view('vendas/partes/totais'); ?>
        </div>
    </section>

    <?php $this->load->view('conecte/partes/pix'); ?>
</div>
