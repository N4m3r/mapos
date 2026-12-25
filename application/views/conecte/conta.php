<?php
/**
 * Conta do cliente (#2848): os dados do cadastro, "Editar dados" como ação
 * principal e, abaixo de lg (com a tabbar), os atalhos que não cabem na tabbar (cobranças e
 * sair).
 *
 * @var object $cliente
 */
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$endereco = trim(implode(', ', array_filter([
    trim(implode(', ', array_filter([$cliente->rua, $cliente->numero, $cliente->complemento]))),
    $cliente->bairro,
    trim(implode(' / ', array_filter([$cliente->cidade, $cliente->estado]))),
    $cliente->cep,
])));

$secoes = [
    'Identificação' => ['Nome' => $cliente->nomeCliente, 'CPF ou CNPJ' => $cliente->documento, 'Pessoa de contato' => $cliente->contato, 'Cliente desde' => dataBr($cliente->dataCadastro)],
    'Contato' => ['E-mail (login)' => $cliente->email, 'Celular' => $cliente->celular, 'Telefone' => $cliente->telefone],
    'Endereço' => ['Endereço' => $endereco],
];
$classeAtalho = 'flex min-h-12 items-center gap-3 rounded-md px-3 text-body-md text-text hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring';
?>
<div class="flex flex-col gap-4">
    <?php /* Ficha em seções recolhíveis (<details>), como o acordeão "Dados Pessoais / Contatos / Endereço" da versão anterior. */ ?>
    <section class="overflow-hidden rounded-xl border border-border bg-surface shadow-card" aria-labelledby="conta-titulo">
        <header class="flex flex-wrap items-center gap-3 border-b border-border bg-surface-subtle px-4 py-2">
            <h1 id="conta-titulo" class="rounded-md bg-surface px-3 py-1.5 text-label-md text-text shadow-card">Meus Dados</h1>
            <?= component('button', ['label' => 'Editar', 'icon' => 'pencil', 'variant' => 'success', 'size' => 'sm', 'href' => site_url('mine/editarDados')]) ?>
            <p class="ml-auto text-caption [overflow-wrap:anywhere] text-muted"><?= e($cliente->email) ?></p>
        </header>
        <div class="flex flex-col gap-3 p-4">
            <?php $primeira = true;
foreach ($secoes as $titulo => $campos) { ?>
                <details class="group overflow-hidden rounded-md border border-border bg-surface"<?= $primeira ? ' open' : '' ?>>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 bg-info-soft px-4 py-3 text-heading-sm text-text focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring [&::-webkit-details-marker]:hidden">
                        <span><?= e($titulo) ?></span>
                        <?= icon('chevron-down', ['class' => 'size-5 text-muted transition-transform group-open:rotate-180']) ?>
                    </summary>
                    <dl>
                        <?php foreach ($campos as $rotulo => $valor) { ?>
                            <div class="grid grid-cols-1 gap-1 border-t border-border px-4 py-2.5 sm:grid-cols-[12rem_minmax(0,1fr)] sm:gap-4">
                                <dt class="text-label-md text-text sm:text-right"><?= e($rotulo) ?></dt>
                                <dd class="text-body-md [overflow-wrap:anywhere] text-text"><?= e(trim((string) $valor) !== '' ? $valor : '—') ?></dd>
                            </div>
                        <?php } ?>
                    </dl>
                </details>
            <?php $primeira = false;
} ?>
        </div>
    </section>
    <nav class="rounded-xl border border-border bg-surface p-2 lg:hidden" aria-label="Atalhos da conta">
        <a href="<?= e(site_url('mine/cobrancas')) ?>" class="<?= e($classeAtalho) ?>"><?= icon('receipt', ['class' => 'size-5 text-muted']) ?><span class="flex-1">Cobranças</span><?= icon('chevron-right', ['class' => 'size-4 text-muted']) ?></a>
        <a href="<?= e(site_url('mine/sair')) ?>" class="<?= e($classeAtalho) ?>"><?= icon('log-out', ['class' => 'size-5 text-muted']) ?><span class="flex-1">Sair</span></a>
    </nav>
</div>
