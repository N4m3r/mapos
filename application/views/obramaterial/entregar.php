<?php
/**
 * Entrega de material do almoxarifado da obra a uma equipe.
 * O módulo obramaterial/material liga o leitor, os itens, as fotos e a assinatura.
 *
 * @var object       $obra
 * @var list<object> $equipes
 * @var list<object> $etapas
 * @var list<object> $saldos
 */
$opcoesEquipes = [];
foreach ($equipes as $q) {
    $opcoesEquipes[(string) (int) $q->equipe_id] = $q->nome;
}
$opcoesEtapas = [];
foreach ($etapas as $et) {
    $opcoesEtapas[(string) (int) $et->idEtapa] = $et->nome;
}
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none" id="obra-material" <?= js_module('obramaterial/material') ?> data-buscar-url="<?= e(site_url('obramaterial/buscarProduto')) ?>" data-modo="entregar">
    <?= component('page-header', ['title' => 'Entregar material à equipe', 'subtitle' => 'Projeto: ' . ($obra->nome) . '. Registre a saída do material do almoxarifado para uma equipe.', 'icon' => 'upload']) ?>

    <?php if ($saldos) { ?>
        <section aria-label="Saldo disponível" class="flex flex-wrap items-center gap-2 text-caption text-muted">
            Saldo disponível:
            <?php foreach ($saldos as $s) { ?>
                <?= component('pill-status', ['label' => $s->descricao . ': ' . rtrim(rtrim(number_format((float) $s->saldo, 3, ',', '.'), '0'), ',') . ($s->unidade ? ' ' . $s->unidade : ''), 'variant' => 'neutral', 'dot' => false]) ?>
            <?php } ?>
        </section>
    <?php } ?>

    <form action="<?= e(current_url()) ?>" method="post" class="flex flex-col gap-4">
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
            <?= component('select', ['name' => 'equipe_id', 'label' => 'Equipe', 'placeholder' => '— Selecione —', 'options' => $opcoesEquipes]) ?>
            <?= component('input', ['name' => 'recebedor_nome', 'label' => 'Recebedor (nome)']) ?>
            <?= component('select', ['name' => 'etapa_id', 'label' => 'Etapa (opcional)', 'placeholder' => '—', 'options' => $opcoesEtapas]) ?>
        </div>

        <?php $this->load->view('obramaterial/_leitor', ['modo' => 'entregar', 'rotulo_qtd' => 'Qtd. entregue', 'rotulo_assinatura' => 'Assinatura do recebedor', 'rotulo_fotos' => 'Fotos (opcional)']); ?>

        <div class="flex flex-wrap justify-center gap-2">
            <?= component('button', ['label' => 'Confirmar entrega', 'icon' => 'save', 'variant' => 'success', 'type' => 'submit']) ?>
            <?= component('button', ['label' => 'Voltar', 'variant' => 'orange', 'href' => site_url('obras/visualizar/' . (int) $obra->idObra)]) ?>
        </div>
    </form>
</div>
