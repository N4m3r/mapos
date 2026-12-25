<?php
/**
 * OS pendentes de aprovação (portal multi-CNPJ): o cliente confere cada
 * orçamento e aprova ou reprova, com observação opcional. Reprovar pede
 * confirmação (modal-confirm). A decisão é gravada por Mine::aprovarOs(), que
 * confere se a OS é de um dos CNPJs do login.
 *
 * @var list<object> $results
 */
?>
<div class="flex flex-col gap-4">
    <h1 class="sr-only">Aprovações</h1>
    <?php /* Corpo com formulários (POST + CSRF): não cabe no slot do card, então o cartão é escrito à mão com as mesmas classes. */ ?>
    <section class="overflow-hidden rounded-lg border border-border bg-surface text-text shadow-card" aria-labelledby="aprov-titulo">
    <header class="flex items-center gap-2 border-b border-border px-4 py-3">
        <?= icon('circle-check', ['class' => 'size-4.5 shrink-0 text-muted']) ?>
        <div class="min-w-0">
            <h2 id="aprov-titulo" class="text-heading-sm text-text">Ordens de Serviço pendentes de aprovação</h2>
        </div>
    </header>
    <div class="flex flex-col gap-4 p-4">
        <?= component('alert', ['variant' => 'info', 'message' => 'Confira cada orçamento e toque em Aprovar ou Reprovar. A observação é opcional.']) ?>
    <?php if ($results === []) { ?>
        <?= component('empty-state', [
            'title' => 'Nenhuma OS pendente de aprovação',
            'message' => 'Quando a assistência pedir a sua aprovação de um orçamento, ele aparece aqui.',
            'icon' => 'circle-check',
        ]) ?>
    <?php } else { ?>
        <ul class="flex flex-col gap-4" aria-label="OS pendentes de aprovação">
            <?php foreach ($results as $os) { ?>
                <?php
                $idOs = (int) $os->idOs;
                $documento = trim((string) $os->documento);
                ?>
                <li class="rounded-md border border-border bg-surface-subtle p-4 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="text-heading-sm text-text"><?= component('link', ['label' => 'OS #' . $idOs, 'href' => site_url('mine/visualizarOs/' . $idOs)]) ?></h2>
                            <p class="text-caption text-muted"><?= e(trim($os->nomeCliente . ($documento !== '' ? ' (' . $documento . ')' : '') . ' · ' . dataBr($os->dataInicial))) ?></p>
                        </div>
                        <?= component('pill-status', ['label' => 'Pendente', 'variant' => 'warning']) ?>
                    </div>
                    <p class="mt-2 text-body-md [overflow-wrap:anywhere] text-text"><?= e(osTextoCurto($os->descricaoProduto) ?: '—') ?></p>

                    <form id="<?= e('form-aprovacao-' . $idOs) ?>" method="post" action="<?= e(site_url('mine/aprovarOs')) ?>" class="mt-4 flex flex-col gap-3">
                        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
                        <input type="hidden" name="idOs" value="<?= e((string) $idOs) ?>">
                        <?= component('input', ['name' => 'obs', 'id' => 'obs-' . $idOs, 'label' => 'Observação (opcional)', 'attrs' => ['maxlength' => 500]]) ?>
                        <div class="flex flex-wrap gap-2">
                            <?= component('button', ['label' => 'Aprovar', 'icon' => 'circle-check', 'variant' => 'success', 'type' => 'submit', 'attrs' => ['name' => 'decisao', 'value' => 'aprovado']]) ?>
                            <?= component('button', ['label' => 'Reprovar', 'icon' => 'x', 'variant' => 'red', 'attrs' => ['data-modal-abrir' => 'reprovar-' . $idOs]]) ?>
                        </div>
                    </form>

                    <?= component('modal-confirm', [
                        'id' => 'reprovar-' . $idOs,
                        'title' => 'Reprovar a OS #' . $idOs . '?',
                        'message' => 'A assistência será avisada de que você não aprovou este orçamento.',
                        'confirm_label' => 'Reprovar',
                        'confirm_attrs' => ['form' => 'form-aprovacao-' . $idOs, 'name' => 'decisao', 'value' => 'reprovado'],
                    ]) ?>
                </li>
            <?php } ?>
        </ul>
    <?php } ?>
    </div>
    </section>
</div>
