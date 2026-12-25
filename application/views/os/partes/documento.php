<?php
/**
 * Documento "Ordem de Serviço #000N" da ficha da OS, no padrão da versão
 * anterior: blocos CLIENTE e RESPONSÁVEL, linha de status/datas, linhas
 * rotuladas (DESCRIÇÃO, DEFEITO APRESENTADO, OBSERVAÇÕES, LAUDO TÉCNICO) e as
 * tabelas somente leitura de produtos e serviços com o total. A edição dos
 * itens continua nas abas Produtos e Serviços.
 *
 * @var object      $os
 * @var array       $totais
 * @var list<object> $produtos
 * @var list<object> $servicos
 * @var array<string, bool> $pode
 * @var string|null $garantia_ate
 * @var string      $endereco  Montado em os/visualizar
 * @var array<string, mixed> $textos
 */
$verValores = $pode['valores'] ?? true;
$rotulo = 'text-label-md font-semibold uppercase text-text';
$contatoCliente = array_filter([$os->contato_cliente ?? null, $os->celular_cliente ?? null, $os->telefone_cliente ?? null]);
$contatoTecnico = array_filter([$os->telefone_usuario ?? null]);
$tabelaItens = static function (string $titulo, array $itens, string $total) use ($verValores, $rotulo) { ?>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-body-md text-text">
            <caption class="sr-only"><?= e($titulo) ?></caption>
            <thead>
                <tr class="border-b border-border text-left <?= e($rotulo) ?>">
                    <th scope="col" class="px-3 py-2 font-semibold"><?= e($titulo) ?></th>
                    <th scope="col" class="px-3 py-2 text-right font-semibold">Qtd</th>
                    <?php if ($verValores) { ?>
                        <th scope="col" class="px-3 py-2 text-right font-semibold">Unt</th>
                        <th scope="col" class="px-3 py-2 text-right font-semibold">Subtotal</th>
                    <?php } ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($itens as $item) { ?>
                    <tr class="border-b border-border">
                        <td class="px-3 py-2 [overflow-wrap:anywhere]"><?= e((string) ($item->descricao ?? $item->nome ?? '')) ?></td>
                        <td class="px-3 py-2 text-right tabular-nums"><?= e((string) (0 + (float) $item->quantidade)) ?></td>
                        <?php if ($verValores) { ?>
                            <td class="px-3 py-2 text-right tabular-nums"><?= e(dinheiro((float) ($item->preco ?? 0) ?: (float) ($item->precoVenda ?? 0))) ?></td>
                            <td class="px-3 py-2 text-right font-medium tabular-nums"><?= e(dinheiro($item->subTotal ?? 0)) ?></td>
                        <?php } ?>
                    </tr>
                <?php } ?>
                <?php if ($verValores) { ?>
                    <tr><td colspan="4" class="px-3 py-2 text-right"><span class="<?= e($rotulo) ?>">Total:</span> <span class="font-semibold tabular-nums"><?= e($total) ?></span></td></tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
<?php };
?>
<section class="rounded-xl border border-border bg-surface p-4 shadow-card sm:p-6" aria-labelledby="secao-documento">
    <div class="flex flex-wrap items-center gap-3">
        <h2 id="secao-documento" class="flex items-center gap-2 font-display text-heading-lg text-text">
            <?= icon('file-text', ['class' => 'size-6 text-muted']) ?>
            Ordem de Serviço #<?= e(str_pad((string) (int) $os->idOs, 4, '0', STR_PAD_LEFT)) ?>
        </h2>
        <?= component('pill-status', osStatusPillOs($os->status)) ?>
    </div>

    <div class="mt-4"><?php $this->load->view('os/partes/projeto-selo'); ?></div>

    <div class="mt-4 grid gap-6 border-t border-border pt-4 md:grid-cols-2">
        <div>
            <h3 class="<?= e($rotulo) ?>">Cliente</h3>
            <ul class="mt-2 flex flex-col gap-1 text-body-md text-text">
                <li class="flex items-center gap-2 font-medium">
                    <?= icon('building', ['class' => 'size-4 shrink-0 text-muted']) ?>
                    <?= $pode['ver_cliente']
                        ? componenteConteudo(component('link', ['label' => (string) $os->nomeCliente, 'href' => site_url('clientes/visualizar/' . (int) $os->clientes_id)]))
                        : e((string) $os->nomeCliente) ?>
                </li>
                <?php if ($contatoCliente !== []) { ?><li class="flex items-center gap-2"><?= icon('phone', ['class' => 'size-4 shrink-0 text-muted']) ?><?= e(implode(' / ', $contatoCliente)) ?></li><?php } ?>
                <?php if ($endereco !== '') { ?><li class="flex items-center gap-2"><?= icon('map-pin', ['class' => 'size-4 shrink-0 text-muted']) ?><span class="[overflow-wrap:anywhere]"><?= e($endereco) ?></span></li><?php } ?>
                <?php if (! empty($os->email)) { ?><li class="flex items-center gap-2"><?= icon('mail', ['class' => 'size-4 shrink-0 text-muted']) ?><span class="[overflow-wrap:anywhere]"><?= e($os->email) ?></span></li><?php } ?>
                <?php if (! empty($os->chamado_id)) { ?><li class="text-muted">Chamado: <?= e((string) $os->chamado_id) ?></li><?php } ?>
            </ul>
        </div>
        <div>
            <h3 class="<?= e($rotulo) ?>">Responsável</h3>
            <ul class="mt-2 flex flex-col gap-1 text-body-md text-text">
                <li class="flex items-center gap-2 font-medium"><?= icon('user', ['class' => 'size-4 shrink-0 text-muted']) ?><?= e((string) $os->nome) ?></li>
                <?php if ($contatoTecnico !== []) { ?><li class="flex items-center gap-2"><?= icon('phone', ['class' => 'size-4 shrink-0 text-muted']) ?><?= e(implode(' / ', $contatoTecnico)) ?></li><?php } ?>
                <?php if (! empty($os->email_usuario)) { ?><li class="flex items-center gap-2"><?= icon('mail', ['class' => 'size-4 shrink-0 text-muted']) ?><span class="[overflow-wrap:anywhere]"><?= e($os->email_usuario) ?></span></li><?php } ?>
            </ul>
        </div>
    </div>

    <dl class="mt-4 grid grid-cols-2 gap-4 border-t border-border pt-4 md:grid-cols-5">
        <div><dt class="<?= e($rotulo) ?>">Status OS:</dt><dd class="text-body-md text-text"><?= e((string) $os->status) ?></dd></div>
        <div><dt class="<?= e($rotulo) ?>">Data inicial:</dt><dd class="text-body-md text-text"><?= e(dataBr($os->dataInicial)) ?></dd></div>
        <div><dt class="<?= e($rotulo) ?>">Data final:</dt><dd class="text-body-md text-text"><?= e(dataBr($os->dataFinal)) ?></dd></div>
        <div><dt class="<?= e($rotulo) ?>">Garantia:</dt><dd class="text-body-md text-text"><?= e((int) $os->garantia > 0 ? (int) $os->garantia . ' dia(s)' : 'Sem garantia') ?></dd></div>
        <div><dt class="<?= e($rotulo) ?>">Venc. da garantia:</dt><dd class="text-body-md text-text"><?= e($garantia_ate ? dataBr($garantia_ate) : '-') ?></dd></div>
    </dl>

    <dl class="mt-4 flex flex-col border-t border-border">
        <?php foreach ($textos as $titulo => $valor) { ?>
            <?php if ($valor === null && $titulo === 'Termo de garantia') {
                continue;
            } ?>
            <div class="border-b border-border py-2 text-body-md text-text [overflow-wrap:anywhere]">
                <dt class="inline <?= e($rotulo) ?>"><?= e($titulo) ?>:</dt>
                <dd class="inline<?= $valor === null ? ' text-muted' : '' ?>"><?= $valor === null ? 'Não informado' : componenteConteudo($valor) ?></dd>
            </div>
        <?php } ?>
    </dl>

    <?php if ($produtos !== [] || $servicos !== []) { ?>
        <div class="mt-4 flex flex-col gap-4">
            <?php if ($produtos !== []) { ?><?php $tabelaItens('Produto', $produtos, dinheiro($totais['produtos'])); ?><?php } ?>
            <?php if ($servicos !== []) { ?><?php $tabelaItens('Serviço', $servicos, dinheiro($totais['servicos'])); ?><?php } ?>
        </div>
    <?php } ?>
    <div class="mt-4" data-os-parte="totais"><?php $this->load->view('os/partes/totais'); ?></div>
</section>
