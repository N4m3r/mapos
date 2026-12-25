<?php
/**
 * Desconto da OS (#2842), em R$ ou %. O servidor calcula o total com
 * desconto (Os::adicionarDesconto(), osCalcularDesconto()); o módulo os/tela
 * envia sem recarregar e troca este trecho e os totais.
 *
 * Só aparece com a OS editável: depois de faturada, o desconto fica no
 * kpi-card dos totais.
 *
 * @var object $os
 * @var array  $totais
 * @var array<string, bool> $pode
 */
if (! $pode['editar'] || ! ($pode['valores'] ?? true)) {
    return;
}

$valorAtual = $totais['desconto'] > 0 ? rtrim(rtrim(number_format($totais['informado'], 2, ',', ''), '0'), ',') : null;
?>
<details class="group rounded-lg border border-border bg-surface shadow-card"<?= $totais['desconto'] > 0 ? ' open' : '' ?>>
    <summary class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 rounded-lg px-4 text-label-md text-text focus-visible:outline-3 focus-visible:outline-ring [&::-webkit-details-marker]:hidden">
        <span>Desconto <span class="font-normal text-muted"><?= e($totais['desconto'] > 0 ? dinheiro($totais['desconto']) : 'sem desconto') ?></span></span>
        <?= icon('chevron-down', ['class' => 'size-4 shrink-0 text-muted group-open:rotate-180']) ?>
    </summary>
    <div class="border-t border-border p-4">
    <p class="text-caption text-muted">
        <?= e($totais['desconto'] > 0
            ? 'Desconto de ' . dinheiro($totais['desconto']) . '. Total da OS: ' . dinheiro($totais['total']) . '.'
            : 'Adicionar ou remover produtos e serviços também tira o desconto.') ?>
    </p>
    <form method="post" action="<?= e(site_url('os/adicionarDesconto')) ?>" novalidate class="mt-3 flex flex-col gap-3" data-os-acao="desconto">
        <input type="hidden" name="idOs" value="<?= e((int) $os->idOs) ?>">
        <?= component('select', [
            'name' => 'tipoDesconto',
            'id' => 'desconto-tipo',
            'label' => 'Tipo',
            'options' => ['real' => 'Em reais (R$)', 'porcento' => 'Em porcentagem (%)'],
            'selected' => $totais['tipo'] ?? 'real',
            'required' => true,
        ]) ?>
        <?= component('input', [
            'name' => 'desconto',
            'id' => 'desconto-valor',
            'label' => 'Desconto',
            'value' => $valorAtual,
            'placeholder' => '0,00',
            'required' => true,
            'help' => 'Informe 0 para tirar o desconto.',
            'attrs' => [
                'inputmode' => 'decimal',
                'pattern' => '^\d+([.,]\d{1,2})?$',
                'data-msg-vazio' => 'Informe o desconto, ou 0 para tirar.',
                'data-msg-invalido' => 'Use só números, como 10 ou 10,50.',
            ],
        ]) ?>
        <div>
            <?= component('button', ['label' => 'Aplicar desconto', 'icon' => 'percent', 'variant' => 'outline', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Aplicando…']]) ?>
        </div>
    </form>
    </div>
</details>
