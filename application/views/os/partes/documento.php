<?php
/**
 * Corpo da ficha da OS: os textos preenchidos (os vazios viram uma linha só) e
 * as tabelas de produtos e serviços com o total. Cliente e prazos ficam na
 * coluna lateral (os/partes/resumo-lateral). A edição dos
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
$rotulo = 'text-label-md text-muted';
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
<section class="rounded-lg border border-border bg-surface p-4 shadow-card sm:p-5" aria-label="Dados da OS">
    <?php $this->load->view('os/partes/projeto-selo'); ?>

    <?php
    // Só o que tem conteúdo ocupa espaço; o que falta vira uma linha.
    $preenchidos = array_filter($textos, static fn ($valor) => $valor !== null);
$vazios = array_keys(array_filter($textos, static fn ($valor, $titulo) => $valor === null && $titulo !== 'Termo de garantia', ARRAY_FILTER_USE_BOTH));
?>
    <?php if ($preenchidos !== []) { ?>
        <dl class="mt-4 flex flex-col gap-3 first:mt-0">
            <?php foreach ($preenchidos as $titulo => $valor) { ?>
                <div class="text-body-md text-text [overflow-wrap:anywhere]">
                    <dt class="<?= e($rotulo) ?>"><?= e($titulo) ?></dt>
                    <dd><?= componenteConteudo($valor) ?></dd>
                </div>
            <?php } ?>
        </dl>
    <?php } ?>
    <?php if ($vazios !== []) { ?>
        <p class="mt-3 text-caption text-muted">Não informado: <?= e(implode(', ', $vazios)) ?>.</p>
    <?php } ?>

    <?php if ($produtos !== [] || $servicos !== []) { ?>
        <div class="mt-4 flex flex-col gap-4">
            <?php if ($produtos !== []) { ?><?php $tabelaItens('Produto', $produtos, dinheiro($totais['produtos'])); ?><?php } ?>
            <?php if ($servicos !== []) { ?><?php $tabelaItens('Serviço', $servicos, dinheiro($totais['servicos'])); ?><?php } ?>
        </div>
    <?php } ?>
    <div class="mt-4" data-os-parte="totais"><?php $this->load->view('os/partes/totais'); ?></div>
</section>
