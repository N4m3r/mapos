<?php
/**
 * Detalhe de um caixa: totais, sangria/suprimento, fechamento e movimentos.
 *
 * @var object      $caixa
 * @var bool        $meu       O caixa é do usuário logado e está aberto
 * @var array       $formas
 * @var array       $totais
 * @var list<object> $movimentos
 */
$moeda = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$tipos = ['venda' => 'Venda', 'troco' => 'Troco', 'sangria' => 'Sangria', 'suprimento' => 'Suprimento'];
$token = e($this->security->get_csrf_token_name());
$hash = e($this->security->get_csrf_hash());

$linhas = [['Abertura (fundo de troco)', $moeda($caixa->valor_abertura), false]];
foreach ($formas as $chave => $nome) {
    $linhas[] = ['Vendas em ' . mb_strtolower($nome), $moeda($totais['por_forma'][$chave]), false];
}
$linhas[] = ['Suprimentos', $moeda($totais['suprimentos']), false];
$linhas[] = ['Sangrias', ($totais['sangrias'] > 0 ? '-' : '') . $moeda($totais['sangrias']), false];
$linhas[] = ['Total vendido', $moeda($totais['vendas']), true];
$linhas[] = ['Dinheiro esperado na gaveta', $moeda($totais['esperado_dinheiro']), true];
$dif = null;
if ($caixa->status === 'fechado') {
    $linhas[] = ['Dinheiro contado', $moeda($caixa->contado_dinheiro), false];
    $dif = (float) $caixa->contado_dinheiro - (float) $caixa->esperado_dinheiro;
}

$colunas = [
    ['label' => 'Hora', 'nowrap' => true, 'render' => static fn ($m) => date('d/m H:i', strtotime($m->criado_em))],
    ['label' => 'Tipo', 'nowrap' => true, 'render' => static fn ($m) => $tipos[$m->tipo] ?? $m->tipo],
    ['label' => 'Forma', 'render' => static fn ($m) => $formas[$m->forma] ?? $m->forma],
    ['label' => 'Descrição', 'class' => 'min-w-32', 'render' => static fn ($m) => $m->vendas_id ? component('link', ['label' => (string) $m->descricao, 'href' => site_url('vendas/visualizar/' . (int) $m->vendas_id)]) : (string) $m->descricao],
    ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($m) => component('pill-status', ['label' => $moeda($m->valor), 'variant' => $m->valor < 0 ? 'danger' : 'success', 'dot' => false])],
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <?= component('page-header', [
        'icon' => 'banknote',
        'title' => 'Caixa #' . (int) $caixa->id . ' - ' . ($caixa->operador ?: ''),
        'subtitle' => 'Aberto em ' . date('d/m/Y H:i', strtotime($caixa->aberto_em)) . ($caixa->fechado_em ? ' · fechado em ' . date('d/m/Y H:i', strtotime($caixa->fechado_em)) : '') . ($caixa->fechado_em ? '. Caixa encerrado: os totais ficam só para consulta.' : '. Confira os totais, registre sangria ou suprimento e feche o caixa no fim do turno.'),
        'badge' => component('pill-status', ['label' => ucfirst((string) $caixa->status), 'variant' => $caixa->status === 'aberto' ? 'warning' : 'success']),
        'actions' => array_filter([
            component('button', ['label' => 'Voltar aos caixas', 'icon' => 'chevron-left', 'variant' => 'orange', 'href' => site_url('caixa')]),
            $meu ? component('button', ['label' => 'Voltar ao PDV', 'icon' => 'shopping-cart', 'variant' => 'teal', 'href' => site_url('pdv')]) : null,
        ]),
    ]) ?>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
        <div class="flex flex-col gap-4">
            <section class="overflow-hidden rounded-lg border border-border bg-surface p-4 shadow-card" aria-labelledby="titulo-totais">
                <h2 id="titulo-totais" class="-mx-4 -mt-4 mb-4 border-b border-border bg-surface-subtle px-4 py-2.5 text-heading-sm text-text">Totais</h2>
                <dl class="mt-3 flex flex-col divide-y divide-border">
                    <?php foreach ($linhas as [$rotulo, $valor, $forte]) { ?>
                        <div class="flex justify-between gap-3 py-2 text-body-md text-text">
                            <dt class="<?= e($forte ? 'font-medium' : '') ?>"><?= e($rotulo) ?></dt>
                            <dd class="tabular-nums <?= e($forte ? 'font-medium' : '') ?>"><?= e($valor) ?></dd>
                        </div>
                    <?php } ?>
                    <?php if ($dif !== null) { ?>
                        <div class="flex items-center justify-between gap-3 py-2 text-body-md text-text">
                            <dt class="font-medium">Diferença</dt>
                            <dd><?= component('pill-status', ['label' => $moeda($dif), 'variant' => abs($dif) < 0.01 ? 'success' : 'danger', 'dot' => false]) ?></dd>
                        </div>
                    <?php } ?>
                </dl>
                <?php if ($caixa->observacao) { ?><p class="mt-3 text-body-md text-text"><strong class="font-medium">Observações:</strong> <span class="whitespace-pre-line"><?= e($caixa->observacao) ?></span></p><?php } ?>
            </section>

            <?php if ($meu) { ?>
                <section class="overflow-hidden rounded-lg border border-border bg-surface p-4 shadow-card" aria-labelledby="titulo-sangria">
                    <h2 id="titulo-sangria" class="-mx-4 -mt-4 mb-4 border-b border-border bg-surface-subtle px-4 py-2.5 text-heading-sm text-text">Sangria / suprimento</h2>
                    <p class="mt-1 text-caption text-muted">Sangria é retirada de dinheiro da gaveta; suprimento é reforço de troco.</p>
                    <form action="<?= e(site_url('caixa/movimentar')) ?>" method="post" novalidate <?= js_module('formulario/padrao') ?> class="mt-4 flex flex-col gap-3">
                        <input type="hidden" name="<?= e($token) ?>" value="<?= e($hash) ?>">
                        <input type="hidden" name="caixa_id" value="<?= (int) $caixa->id ?>">
                        <?= component('select', ['name' => 'tipo', 'label' => 'Tipo', 'options' => ['sangria' => 'Sangria (retirada)', 'suprimento' => 'Suprimento (reforço)'], 'selected' => 'sangria']) ?>
                        <?= component('input', ['name' => 'valor', 'label' => 'Valor (R$)', 'required' => true, 'attrs' => ['inputmode' => 'decimal', 'data-msg-vazio' => 'Informe o valor.']]) ?>
                        <?= component('input', ['name' => 'descricao', 'label' => 'Motivo', 'attrs' => ['maxlength' => 250]]) ?>
                        <div><?= component('button', ['label' => 'Registrar', 'variant' => 'outline', 'type' => 'submit']) ?></div>
                    </form>
                </section>

                <section class="overflow-hidden rounded-lg border border-border bg-surface p-4 shadow-card" aria-labelledby="titulo-fechar">
                    <h2 id="titulo-fechar" class="-mx-4 -mt-4 mb-4 border-b border-border bg-surface-subtle px-4 py-2.5 text-heading-sm text-text">Fechar caixa</h2>
                    <form id="form-fechar-caixa" action="<?= e(site_url('caixa/fechar')) ?>" method="post" novalidate class="mt-4 flex flex-col gap-3">
                        <input type="hidden" name="<?= e($token) ?>" value="<?= e($hash) ?>">
                        <input type="hidden" name="caixa_id" value="<?= (int) $caixa->id ?>">
                        <?= component('input', ['name' => 'contado_dinheiro', 'label' => 'Dinheiro contado na gaveta (R$)', 'required' => true, 'attrs' => ['inputmode' => 'decimal']]) ?>
                        <?= component('input', ['name' => 'observacao', 'label' => 'Observação', 'attrs' => ['maxlength' => 250]]) ?>
                        <div><?= component('button', ['label' => 'Fechar caixa', 'icon' => 'x', 'variant' => 'danger', 'attrs' => ['data-modal-abrir' => 'fechar-caixa']]) ?></div>
                    </form>
                </section>
                <?= component('modal-confirm', [
                    'id' => 'fechar-caixa',
                    'title' => 'Fechar o caixa?',
                    'message' => 'Depois disso não é possível vender com ele.',
                    'confirm_label' => 'Fechar caixa',
                    'icon' => 'x',
                    'confirm_attrs' => ['form' => 'form-fechar-caixa'],
                ]) ?>
            <?php } ?>
        </div>

        <section aria-labelledby="titulo-movimentos">
            <h2 id="titulo-movimentos" class="mb-2 text-heading-sm text-text">Movimentos</h2>
            <?= component('data-table', [
                'columns' => $colunas,
                'rows' => $movimentos,
                'caption' => 'Movimentos do caixa',
                'empty' => component('empty-state', ['title' => 'Nenhum movimento ainda', 'message' => 'As vendas e retiradas deste caixa aparecem aqui.', 'icon' => 'banknote', 'class' => 'border-0']),
            ]) ?>
        </section>
    </div>
</div>
