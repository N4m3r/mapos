<?php
/**
 * Nova atividade não programada (técnico): cliente, descrição, serviços,
 * produtos, fotos e assinatura do solicitante. O módulo tecnico/nova-atividade
 * liga as buscas e as quantidades; as mensagens do servidor saem como toast.
 */
$this->load->helper('tecnico_ui');
$this->load->view('tecnico/_topo', [
    'titulo' => 'Nova Atividade',
    'header_sub' => 'Atividade não programada',
    'voltar_url' => site_url('tecnico'),
]);

$lista = 'absolute inset-x-0 top-full z-30 mt-1 max-h-60 divide-y divide-border overflow-y-auto rounded-lg border border-border bg-surface shadow-overlay';
$cartao = 'flex flex-col gap-3 rounded-xl border border-border bg-surface p-4';
?>
<div class="flex flex-col gap-4" <?= js_module('tecnico/nova-atividade') ?> data-url-base="<?= e(site_url('tecnico')) ?>">
    <?= component('alert', ['variant' => 'info', 'message' => 'Use para registrar um atendimento que não estava na agenda. Preencha cliente e descrição.']) ?>

    <p id="atv-erro" role="alert" hidden class="rounded-lg bg-danger-soft p-3 text-label-md text-danger-ink"></p>

    <form id="form-atividade" method="post" action="<?= e(site_url('tecnico/salvar_atividade')) ?>" class="flex flex-col gap-4">
        <?= tecnicoCsrf() ?>

        <section class="<?= e($cartao) ?>" aria-labelledby="atv-cliente">
            <h2 id="atv-cliente" class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('user', ['class' => 'size-4']) ?>Cliente</h2>
            <div class="relative" id="ac-cliente-wrap">
                <?= component('input', ['name' => 'ac-cliente', 'id' => 'ac-cliente', 'label' => 'Buscar cliente', 'type' => 'search', 'placeholder' => 'Nome, telefone ou documento...', 'help' => 'Digite ao menos 2 letras para buscar.', 'attrs' => ['autocomplete' => 'off']]) ?>
                <div id="ac-cliente-list" class="<?= e($lista) ?>" hidden></div>
            </div>
            <div id="cliente-selecionado" hidden class="flex items-center justify-between gap-2 rounded-lg bg-info-soft px-3 py-2 text-label-md text-info-ink">
                <span class="inline-flex items-center gap-2"><?= icon('user-check', ['class' => 'size-4']) ?><span id="cliente-nome"></span></span>
                <?= component('button', ['label' => 'Remover cliente', 'icon' => 'x', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'type' => 'button', 'class' => 'min-h-11 min-w-11', 'attrs' => ['id' => 'cliente-remover']]) ?>
            </div>
            <input type="hidden" name="clientes_id" id="clientes_id" value="">
        </section>

        <section class="<?= e($cartao) ?>" aria-labelledby="atv-descricao">
            <h2 id="atv-descricao" class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('file-text', ['class' => 'size-4']) ?>Descrição da atividade</h2>
            <?= component('textarea', ['name' => 'descricaoProduto', 'label' => 'O que será feito', 'rows' => 3, 'placeholder' => 'Descreva o serviço a ser realizado...']) ?>
            <?= component('textarea', ['name' => 'defeito', 'label' => 'Defeito / motivo (opcional)', 'rows' => 3, 'placeholder' => 'Defeito relatado ou motivo do atendimento...']) ?>
            <div>
                <label id="chamado-rotulo" for="chamado_id" class="mb-1 block text-label-md text-text">Nº do chamado (opcional)</label>
                <?= component('input', ['name' => 'chamado_id', 'id' => 'chamado_id', 'label' => 'Nº do chamado', 'hide_label' => true, 'placeholder' => 'Protocolo informado pelo cliente', 'attrs' => ['maxlength' => 60]]) ?>
                <p id="chamado-aviso" hidden class="mt-1 text-caption text-danger-ink">Este cliente exige o Nº do chamado.</p>
            </div>
            <?= component('textarea', ['name' => 'atividade_realizada', 'label' => 'Atividade realizada / observações do técnico', 'rows' => 4, 'placeholder' => 'Descreva o que foi feito...', 'attrs' => ['maxlength' => 2000]]) ?>
            <?= component('textarea', ['name' => 'observacoes', 'label' => 'Observações (opcional)', 'rows' => 3, 'placeholder' => 'Anotações internas...']) ?>
        </section>

        <?php foreach ([['servico', 'Serviços', 'wrench', 'Buscar serviço...', 'Nenhum serviço adicionado.'], ['produto', 'Produtos', 'package', 'Buscar produto...', 'Nenhum produto adicionado.']] as [$chave, $titulo, $icone, $busca, $vazio]) { ?>
            <section class="<?= e($cartao) ?>" aria-labelledby="atv-<?= e($chave) ?>">
                <h2 id="atv-<?= e($chave) ?>" class="inline-flex items-center gap-2 text-label-md text-text"><?= icon($icone, ['class' => 'size-4']) ?><?= e($titulo) ?></h2>
                <div class="relative">
                    <?= component('input', ['name' => 'ac-' . $chave, 'id' => 'ac-' . $chave, 'label' => $busca, 'hide_label' => true, 'type' => 'search', 'placeholder' => $busca, 'attrs' => ['autocomplete' => 'off']]) ?>
                    <div id="ac-<?= e($chave) ?>-list" class="<?= e($lista) ?>" hidden></div>
                </div>
                <ul id="<?= e($chave) ?>s-lista" class="flex flex-col gap-2"></ul>
                <p id="<?= e($chave) ?>s-vazio" class="text-caption text-muted"><?= e($vazio) ?></p>
            </section>
        <?php } ?>

        <section class="<?= e($cartao) ?>" aria-labelledby="atv-fotos">
            <h2 id="atv-fotos" class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('camera', ['class' => 'size-4']) ?>Fotos (opcional)</h2>
            <div><?= tecnicoBlocoFoto('Tirar ou escolher fotos') ?></div>
            <p class="text-caption text-muted">Até 6 fotos. São reduzidas automaticamente antes do envio.</p>
        </section>

        <section class="<?= e($cartao) ?>" aria-labelledby="atv-ass">
            <h2 id="atv-ass" class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('pencil', ['class' => 'size-4']) ?>Assinatura do solicitante (opcional)</h2>
            <?= component('checkbox', ['name' => 'quer_assinatura', 'id' => 'atv-quer-assinatura', 'label' => 'Coletar assinatura agora', 'value' => '1', 'class' => 'min-h-11']) ?>
            <div id="atv-assinatura-box" hidden class="flex flex-col gap-2">
                <p class="text-caption text-muted">Entregue o aparelho ao solicitante para assinar abaixo.</p>
                <div class="touch-none rounded-xl border-2 border-dashed border-input bg-field">
                    <canvas id="atv-assinatura-canvas" class="block w-full touch-none rounded-lg"></canvas>
                </div>
                <?= component('input', ['name' => 'assinatura_nome', 'label' => 'Nome de quem assinou (opcional)', 'attrs' => ['maxlength' => 100]]) ?>
                <?= component('button', ['label' => 'Limpar assinatura', 'icon' => 'x', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-12', 'attrs' => ['id' => 'atv-assinatura-limpar']]) ?>
            </div>
            <input type="hidden" name="assinatura" id="atv-assinatura-hidden">
        </section>

        <div class="flex flex-col gap-2 pb-4">
            <?= component('button', ['label' => 'Abrir atividade', 'icon' => 'check', 'type' => 'submit', 'class' => 'min-h-12 w-full', 'attrs' => ['id' => 'btn-salvar-atividade']]) ?>
            <?= component('button', ['label' => 'Cancelar', 'variant' => 'outline', 'href' => site_url('tecnico'), 'class' => 'min-h-12 w-full']) ?>
        </div>
    </form>
</div>

<?php $this->load->view('tecnico/_nav', ['nav_ativo' => '', 'pode_ver_sistema' => isset($pode_ver_sistema) ? $pode_ver_sistema : false]); ?>
<script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/assinatura-canvas.js')) ?>?v=<?= e(asset_versao('assets/js/assinatura-canvas.js', '3')) ?>"></script>
<script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/foto-compacta.js')) ?>?v=<?= e(asset_versao('assets/js/foto-compacta.js', '2')) ?>"></script>
