<?php
/**
 * Diálogos do atendimento (v5): chegada, conclusão, checklist e foto do serviço.
 * Ligados por assets/js/modules/checkin/atendimento.js (montado por tecnico/os).
 *
 * @var bool   $nao_programada  Assinatura do cliente opcional na conclusão
 */
$nao_programada = ! empty($nao_programada);
$secao = 'flex flex-col gap-3 border-b border-border pb-4 last:border-b-0 last:pb-0';
$titulo = 'text-label-md text-text';

$abrir = static function (string $id, string $titulo, string $naoProgramada = '') {
    ?>
<dialog id="<?= e($id) ?>" <?= js_module('componentes/modal') ?> aria-labelledby="<?= e($id) ?>-titulo" <?= $naoProgramada !== '' ? 'data-nao-programada="' . e($naoProgramada) . '"' : '' ?> class="m-auto w-[calc(100%-1rem)] max-w-2xl rounded-xl border border-border bg-surface p-0 text-text shadow-overlay backdrop:bg-backdrop">
    <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-border bg-surface px-4 py-3">
        <h2 id="<?= e($id) ?>-titulo" class="text-heading-sm"><?= e($titulo) ?></h2>
        <button type="button" data-modal-fechar class="inline-flex size-11 items-center justify-center rounded-md text-muted hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring"><?= icon('x', ['class' => 'size-5']) ?><span class="sr-only">Fechar</span></button>
    </div>
<?php
};
$fechar = static function () {
    echo '</dialog>';
};
$rodape = static function (string $conteudo) {
    echo componenteConteudo(new HtmlSeguro('<div class="sticky bottom-0 flex flex-wrap items-center justify-end gap-2 border-t border-border bg-surface-subtle px-4 py-3">' . $conteudo . '</div>'));
};
$areaFoto = static function (string $etapa) use ($titulo) {
    ?>
    <div class="flex flex-col gap-3">
        <input type="file" id="fotos-<?= e($etapa) ?>-input" class="checkin-foto-input hidden" data-etapa="<?= e($etapa) ?>" accept="image/*">
        <div class="flex flex-wrap gap-2 rounded-md border-2 border-dashed border-input bg-surface-subtle p-3">
            <?= component('button', ['label' => 'Tirar foto', 'icon' => 'camera', 'variant' => 'blue', 'attrs' => ['data-foto-camera' => $etapa]]) ?>
            <?= component('button', ['label' => 'Escolher da galeria', 'icon' => 'image', 'variant' => 'outline', 'attrs' => ['data-foto-galeria' => $etapa]]) ?>
            <p class="w-full text-caption text-muted">Máximo 10MB por foto (JPG, PNG, HEIC).</p>
        </div>
        <div id="preview-fotos-<?= e($etapa) ?>" class="flex flex-wrap gap-2"></div>
    </div>
<?php
};
$geo = static function (string $p) {
    ?>
    <div class="hidden"><input type="hidden" id="<?= e($p) ?>-latitude"><input type="hidden" id="<?= e($p) ?>-longitude"></div>
    <p id="<?= e($p) ?>-geo-status" class="text-caption text-muted" role="status"></p>
<?php
};

// ---- Chegada
$abrir('modal-checkin', 'Cheguei no local');
?>
    <div class="flex flex-col gap-4 p-4">
        <?= component('alert', ['variant' => 'info', 'message' => 'Assine no quadro e toque em "Cheguei" para registrar sua chegada.']) ?>
        <form id="form-checkin" class="flex flex-col gap-4" novalidate data-bloquear-envio>
            <section class="<?= e($secao) ?>">
                <?php $this->load->view('checkin/assinatura_canvas', ['id' => 'assinatura-tecnico-entrada', 'titulo' => 'Assinatura do técnico', 'mostrar_campos' => false]); ?>
            </section>
            <section class="<?= e($secao) ?>">
                <h3 class="<?= e($titulo) ?>">Fotos de antes</h3>
                <?php $areaFoto('entrada'); ?>
            </section>
            <section class="<?= e($secao) ?>">
                <?= component('textarea', ['name' => 'checkin-observacao', 'id' => 'checkin-observacao', 'label' => 'Observações de entrada', 'rows' => 3, 'placeholder' => 'Estado inicial, equipamento recebido, etc.']) ?>
                <?php $geo('checkin'); ?>
            </section>
            <div id="formularios-iniciar"></div>
        </form>
    </div>
<?php
$rodape(component('button', ['label' => 'Cancelar', 'variant' => 'outline', 'attrs' => ['data-modal-fechar' => true]]) . component('button', ['label' => 'Cheguei', 'variant' => 'success', 'icon' => 'check', 'id' => 'btn-confirmar-checkin', 'attrs' => ['data-rotulo-carregando' => 'Iniciando...']]));
$fechar();

// ---- Conclusão
$abrir('modal-checkout', 'Concluir atendimento', $nao_programada ? '1' : '0');
?>
    <div class="flex flex-col gap-4 p-4">
        <?= component('alert', ['variant' => 'warning', 'message' => 'Peça a assinatura do cliente, confira e toque em "Concluir". Depois disso o atendimento é encerrado.']) ?>
        <form id="form-checkout" class="flex flex-col gap-4" novalidate data-bloquear-envio>
            <section class="<?= e($secao) ?> sm:grid sm:grid-cols-2">
                <?php $this->load->view('checkin/assinatura_canvas', ['id' => 'assinatura-tecnico-saida', 'titulo' => 'Assinatura do técnico', 'mostrar_campos' => false]); ?>
                <?php $this->load->view('checkin/assinatura_canvas', ['id' => 'assinatura-cliente-saida', 'titulo' => $nao_programada ? 'Assinatura do cliente (opcional)' : 'Assinatura do cliente', 'mostrar_campos' => true, 'campos' => ['nome' => true, 'documento' => true]]); ?>
            </section>
            <section class="<?= e($secao) ?>">
                <h3 class="<?= e($titulo) ?>">Fotos de depois</h3>
                <?php $areaFoto('saida'); ?>
            </section>
            <section class="<?= e($secao) ?>">
                <?= component('textarea', ['name' => 'checkout-observacao', 'id' => 'checkout-observacao', 'label' => 'Observações de saída', 'rows' => 3, 'placeholder' => 'Serviço realizado, peças trocadas, recomendações, etc.']) ?>
                <?php $geo('checkout'); ?>
            </section>
            <div id="formularios-durante"></div>
            <div id="formularios-finalizar"></div>
        </form>
    </div>
<?php
$rodape(component('button', ['label' => 'Cancelar', 'variant' => 'outline', 'attrs' => ['data-modal-fechar' => true]]) . component('button', ['label' => 'Concluir atendimento', 'variant' => 'success', 'icon' => 'check', 'id' => 'btn-confirmar-checkout', 'attrs' => ['data-rotulo-carregando' => 'Finalizando...']]));
$fechar();

// ---- Checklist
$abrir('modal-checklist', 'Checklist do serviço');
?>
    <div class="flex flex-col gap-3 p-4">
        <div id="formularios-checklist"></div>
        <p id="checklist-erro" class="rounded-md bg-danger-soft p-3 text-caption text-danger-ink" role="alert" hidden></p>
    </div>
<?php
$rodape(component('button', ['label' => 'Fechar', 'variant' => 'outline', 'attrs' => ['data-modal-fechar' => true]]) . component('button', ['label' => 'Salvar checklist', 'variant' => 'success', 'icon' => 'check', 'id' => 'btn-salvar-checklist', 'attrs' => ['data-rotulo-carregando' => 'Salvando...']]));
$fechar();

// ---- Foto do serviço (etapa "durante"): várias fotos, envio uma a uma
$abrir('modal-foto-servico', 'Foto do serviço');
?>
    <div class="flex flex-col gap-4 p-4" data-module="checkin/foto-servico">
        <input type="file" id="fs-input" class="hidden" accept="image/*" multiple>
        <div class="flex flex-col gap-2 rounded-md border-2 border-dashed border-input bg-surface-subtle p-3">
            <?= component('button', ['label' => 'Tirar ou escolher fotos', 'icon' => 'camera', 'variant' => 'blue', 'attrs' => ['data-fs-escolher' => true]]) ?>
            <p class="text-caption text-muted">Pode escolher várias. As fotos são reduzidas antes do envio.</p>
        </div>
        <div id="fs-lista" class="grid grid-cols-[repeat(auto-fill,minmax(96px,1fr))] gap-2"></div>
        <p id="fs-aviso" class="text-caption font-medium text-danger-ink" role="alert" hidden></p>
        <?= component('textarea', ['name' => 'fs-descricao', 'id' => 'fs-descricao', 'label' => 'Descrição (opcional)', 'rows' => 2, 'placeholder' => 'Ex.: peça trocada, etapa concluída, etc.']) ?>
        <div id="fs-enviadas-wrap" hidden>
            <h3 class="<?= e($titulo) ?>">Enviadas nesta sessão</h3>
            <div id="fs-enviadas" class="mt-2 flex flex-wrap gap-2"></div>
        </div>
    </div>
<?php
$rodape(component('button', ['label' => 'Fechar', 'variant' => 'outline', 'attrs' => ['data-modal-fechar' => true]]) . component('button', ['label' => 'Enviar fotos', 'variant' => 'success', 'icon' => 'upload', 'id' => 'btn-fs-enviar', 'disabled' => true]));
$fechar();
