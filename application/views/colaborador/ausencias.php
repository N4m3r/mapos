<?php
/**
 * Folga / férias / atestado / licença: pedido ao RH e histórico das solicitações.
 *
 * @var list<object> $ausencias
 */
$this->load->helper('tecnico_ui');
$this->load->view('colaborador/_topo', [
    'titulo' => 'Folga / Férias',
    'voltar_url' => site_url('colaborador'),
]);
$tipos = ['folga' => 'Folga', 'ferias' => 'Férias', 'atestado' => 'Atestado', 'licenca' => 'Licença'];
$variantes = ['pendente' => 'warning', 'aprovado' => 'success', 'aprovada' => 'success', 'recusado' => 'danger', 'recusada' => 'danger', 'rejeitado' => 'danger', 'rejeitada' => 'danger'];
?>
<div class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
    <?= component('alert', ['variant' => 'info', 'message' => 'Preencha o tipo e o período e envie. Acompanhe o andamento da solicitação na lista abaixo.']) ?>

    <form method="post" action="<?= e(site_url('colaborador/solicitarAusencia')) ?>" enctype="multipart/form-data" novalidate class="flex flex-col gap-3 rounded-xl border border-border bg-surface p-4">
        <?= tecnicoCsrf() ?>
        <h2 class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('plus', ['class' => 'size-4']) ?>Nova solicitação</h2>
        <?= component('select', ['name' => 'tipo', 'label' => 'Tipo', 'options' => $tipos]) ?>
        <div class="grid grid-cols-2 gap-3">
            <?= component('input', ['name' => 'data_inicio', 'label' => 'Início', 'type' => 'date', 'required' => true]) ?>
            <?= component('input', ['name' => 'data_fim', 'label' => 'Fim', 'type' => 'date']) ?>
        </div>
        <?= component('textarea', ['name' => 'motivo', 'label' => 'Motivo', 'rows' => 2]) ?>
        <?= component('input', ['name' => 'anexo', 'label' => 'Anexo (ex.: atestado), opcional', 'type' => 'file', 'attrs' => ['accept' => 'image/*,application/pdf']]) ?>
        <?= component('button', ['label' => 'Enviar ao RH', 'icon' => 'send', 'type' => 'submit', 'class' => 'min-h-12 w-full']) ?>
    </form>

    <h2 class="inline-flex items-center gap-2 text-heading-sm text-text"><?= icon('history', ['class' => 'size-5']) ?>Minhas solicitações</h2>
    <?php if (empty($ausencias)) { ?>
        <?= component('empty-state', ['title' => 'Nenhuma solicitação ainda', 'icon' => 'inbox']) ?>
    <?php } else { ?>
        <ul class="flex flex-col gap-3">
            <?php foreach ($ausencias as $a) { ?>
                <li class="flex flex-col gap-1 rounded-xl border border-border bg-surface p-4">
                    <div class="flex items-center justify-between gap-2">
                        <strong class="text-label-md text-text"><?= e($tipos[$a->tipo] ?? $a->tipo) ?></strong>
                        <?= component('pill-status', ['label' => ucfirst((string) $a->status), 'variant' => $variantes[strtolower((string) $a->status)] ?? 'neutral']) ?>
                    </div>
                    <p class="text-caption text-muted"><?= e(date('d/m/Y', strtotime($a->data_inicio))) ?> a <?= e(date('d/m/Y', strtotime($a->data_fim))) ?> (<?= (int) $a->dias ?> dia<?= $a->dias > 1 ? 's' : '' ?>)</p>
                    <?php if ($a->motivo) { ?><p class="text-body-md text-text"><?= nl2br(e($a->motivo)) ?></p><?php } ?>
                    <?php if (! empty($a->anexo_base64)) { ?><?= component('link', ['label' => 'Ver anexo', 'href' => site_url('colaborador/anexo/ausencia/' . (int) $a->id), 'external' => true, 'class' => 'text-caption']) ?><?php } ?>
                    <?php if ($a->resposta) { ?><p class="text-caption text-success-ink">RH: <?= e($a->resposta) ?></p><?php } ?>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
</div>
<?php $this->load->view('colaborador/_nav', ['nav_ativo' => 'solicitacoes', 'pode_bater_ponto' => $pode_bater_ponto]); ?>
