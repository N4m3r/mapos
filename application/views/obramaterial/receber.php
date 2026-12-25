<?php
/**
 * Recebimento de material no almoxarifado da obra.
 * O módulo obramaterial/material liga o leitor, os itens, as fotos e a assinatura.
 *
 * @var object $obra
 */
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none" id="obra-material" <?= js_module('obramaterial/material') ?> data-buscar-url="<?= e(site_url('obramaterial/buscarProduto')) ?>" data-modo="receber">
    <?= component('page-header', ['title' => 'Receber material', 'subtitle' => 'Projeto: ' . ($obra->nome) . '. Registre a entrada de material no almoxarifado da obra.', 'icon' => 'download']) ?>

    <form action="<?= e(current_url()) ?>" method="post" class="flex flex-col gap-4">
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-[12rem_1fr_1fr]">
            <?= component('select', ['name' => 'origem', 'label' => 'Origem', 'options' => ['cliente' => 'Material do cliente', 'compra' => 'Compra própria', 'transferencia' => 'Transferência', 'doacao' => 'Doação']]) ?>
            <?= component('input', ['name' => 'fornecedor_nome', 'label' => 'Fornecedor / quem entregou']) ?>
            <?= component('input', ['name' => 'documento', 'label' => 'Documento (NF/romaneio)']) ?>
        </div>
        <p class="inline-flex items-center gap-2 text-caption text-muted"><?= icon('info', ['class' => 'size-4']) ?><span>Em <strong>Compra própria</strong>, informe o <strong>valor unitário</strong>: o material comprado pela empresa entra no custo realizado do projeto.</span></p>

        <?php $this->load->view('obramaterial/_leitor', ['modo' => 'receber', 'rotulo_qtd' => 'Qtd. recebida', 'rotulo_assinatura' => 'Assinatura de quem entregou', 'rotulo_fotos' => 'Fotos do material / romaneio']); ?>

        <div class="flex flex-wrap justify-center gap-2">
            <?= component('button', ['label' => 'Confirmar recebimento', 'icon' => 'save', 'variant' => 'success', 'type' => 'submit']) ?>
            <?= component('button', ['label' => 'Voltar', 'variant' => 'orange', 'href' => site_url('obras/visualizar/' . (int) $obra->idObra)]) ?>
        </div>
    </form>
</div>
