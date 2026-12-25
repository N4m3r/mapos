<?php if (! empty($vinculo_projeto)) {
    $v = $vinculo_projeto; ?>
    <section class="rounded-xl border border-border bg-surface shadow-elev-1 p-4" aria-labelledby="selo-projeto-titulo">
        <h2 id="selo-projeto-titulo" class="mb-2 inline-flex items-center gap-2 text-label-md text-text"><?= icon('folder-open', ['class' => 'size-4']) ?> Projeto</h2>
        <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-body-md">
            <dt class="text-muted">Projeto</dt>
            <dd class="text-text">
                <?php if (! empty($pode_ver_projeto)) { ?>
                    <?= component('link', ['label' => $v->obra_nome, 'href' => site_url('obras/visualizar/' . (int) $v->idObra)]) ?>
                <?php } else { ?>
                    <?= e($v->obra_nome) ?>
                <?php } ?>
            </dd>
            <?php if (! empty($v->etapa_nome)) { ?>
                <dt class="text-muted">Etapa</dt>
                <dd class="text-text"><?= e(trim(($v->codigo_eap ?: '') . ' ' . $v->etapa_nome)) ?></dd>
            <?php } ?>
        </dl>
    </section>
<?php } ?>
