<?php
/**
 * Justificar / corrigir ponto: pedido ao RH e histórico. O módulo
 * colaborador/ocorrencias mostra o bloco da correção e carrega as batidas do dia.
 *
 * @var list<object> $ocorrencias
 */
$this->load->helper('tecnico_ui');
$this->load->view('colaborador/_topo', [
    'titulo' => 'Justificar / Corrigir',
    'voltar_url' => site_url('colaborador'),
]);
$tipos = ['correcao_ponto' => 'Correção de ponto', 'justificativa_falta' => 'Justificativa de falta', 'abono' => 'Pedido de abono'];
$lblBat = ['entrada' => 'Entrada', 'saida' => 'Saída', 'inicio_intervalo' => 'Início do intervalo', 'fim_intervalo' => 'Fim do intervalo'];
$variantes = ['pendente' => 'warning', 'aprovado' => 'success', 'aprovada' => 'success', 'recusado' => 'danger', 'recusada' => 'danger', 'rejeitado' => 'danger', 'rejeitada' => 'danger'];
$refData = $ref_data ?? ($this->input->get('ref') ?: '');
$batidasRef = $batidas_ref ?? [];
$opcoesBatidas = ['' => '— nenhuma / batida faltante —'];
foreach ($batidasRef as $b) {
    $opcoesBatidas[(string) (int) $b->id] = ($lblBat[$b->tipo] ?? $b->tipo) . ' · ' . date('H:i', strtotime($b->data_hora)) . (! empty($b->latitude) ? ' · com local' : '');
}
?>
<div class="flex flex-col gap-4" <?= js_module('colaborador/ocorrencias') ?> data-url-batidas="<?= e(site_url('colaborador/batidasDoDia')) ?>">
    <form method="post" action="<?= e(site_url('colaborador/solicitarOcorrencia')) ?>" enctype="multipart/form-data" novalidate class="flex flex-col gap-3 rounded-xl border border-border bg-surface p-4">
        <?= tecnicoCsrf() ?>
        <h2 class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('plus', ['class' => 'size-4']) ?>Nova solicitação</h2>
        <?= component('select', ['name' => 'tipo', 'id' => 'oc-tipo', 'label' => 'Tipo', 'options' => $tipos, 'selected' => $refData ? 'correcao_ponto' : null]) ?>
        <?= component('input', ['name' => 'data_referencia', 'id' => 'oc-data', 'label' => 'Data de referência', 'type' => 'date', 'value' => $refData]) ?>
        <?= component('select', ['name' => 'justificar_tipo', 'id' => 'oc-justificar', 'label' => 'O que deseja justificar / corrigir?', 'placeholder' => '— selecione —', 'options' => $lblBat, 'help' => 'Escolha se é entrada, intervalo ou saída.']) ?>
        <?php // O módulo troca as opções ao escolher a data; os atributos data-tipo vêm do carregamento via JS.?>
        <?= component('select', ['name' => 'registro_id', 'id' => 'oc-registro', 'label' => 'Batida registrada neste dia (opcional)', 'options' => $opcoesBatidas, 'help' => 'Selecione a batida que quer justificar (carrega ao escolher a data).']) ?>

        <div id="bloco-correcao" hidden class="flex flex-col gap-2">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <?= component('select', ['name' => 'correcao_tipo', 'id' => 'oc-correcao-tipo', 'label' => 'Tipo da batida desejada', 'options' => $lblBat]) ?>
                <?= component('input', ['name' => 'correcao_data_hora', 'id' => 'oc-correcao-dh', 'label' => 'Data e hora desejada', 'type' => 'datetime-local']) ?>
            </div>
            <p class="text-caption text-muted">Se o RH aprovar, essa batida é lançada/corrigida automaticamente no seu ponto.</p>
        </div>

        <?= component('textarea', ['name' => 'descricao', 'label' => 'Descrição', 'rows' => 3, 'placeholder' => 'Explique o motivo...', 'required' => true]) ?>
        <?= component('input', ['name' => 'anexo', 'label' => 'Anexo (atestado/comprovante), opcional', 'type' => 'file', 'attrs' => ['accept' => 'image/*,application/pdf']]) ?>
        <?= component('button', ['label' => 'Enviar ao RH', 'icon' => 'send', 'type' => 'submit', 'class' => 'min-h-12 w-full']) ?>
    </form>

    <h2 class="inline-flex items-center gap-2 text-heading-sm text-text"><?= icon('history', ['class' => 'size-5']) ?>Minhas solicitações</h2>
    <?php if (empty($ocorrencias)) { ?>
        <?= component('empty-state', ['title' => 'Nenhuma solicitação ainda', 'icon' => 'inbox']) ?>
    <?php } else { ?>
        <ul class="flex flex-col gap-3">
            <?php foreach ($ocorrencias as $o) { ?>
                <li class="flex flex-col gap-1 rounded-xl border border-border bg-surface p-4">
                    <div class="flex items-center justify-between gap-2">
                        <strong class="text-label-md text-text"><?= e($tipos[$o->tipo] ?? $o->tipo) ?></strong>
                        <?= component('pill-status', ['label' => ucfirst((string) $o->status), 'variant' => $variantes[strtolower((string) $o->status)] ?? 'neutral']) ?>
                    </div>
                    <?php if ($o->data_referencia) { ?><p class="text-caption text-muted">Ref: <?= e(date('d/m/Y', strtotime($o->data_referencia))) ?></p><?php } ?>
                    <?php if (! empty($o->correcao_tipo)) { ?>
                        <p class="text-caption text-muted">Batida: <?= e($lblBat[$o->correcao_tipo] ?? $o->correcao_tipo) ?><?= ! empty($o->correcao_data_hora) ? e(' → ' . date('d/m/Y H:i', strtotime($o->correcao_data_hora))) : '' ?></p>
                    <?php } ?>
                    <p class="text-body-md text-text"><?= nl2br(e($o->descricao)) ?></p>
                    <?php if (! empty($o->anexo_base64)) { ?><?= component('link', ['label' => 'Ver anexo', 'href' => site_url('colaborador/anexo/ocorrencia/' . (int) $o->id), 'external' => true, 'class' => 'text-caption']) ?><?php } ?>
                    <?php if ($o->resposta) { ?><p class="text-caption text-success-ink">RH: <?= e($o->resposta) ?></p><?php } ?>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
</div>
<?php $this->load->view('colaborador/_nav', ['nav_ativo' => 'solicitacoes', 'pode_bater_ponto' => $pode_bater_ponto]); ?>
