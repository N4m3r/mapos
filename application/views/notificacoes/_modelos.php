<?php
/**
 * Aba Modelos da Central de Notificações.
 *
 * Atalho único para os textos enviados: modelos de e-mail (com o layout global)
 * e modelos de WhatsApp. A edição continua na tela própria de cada modelo.
 *
 * Variáveis: $modelosEmail, $modelosWhatsapp, $whatsappSlugsCore, $podeEmail,
 * $podeSistema
 */
?>

<?= component('alert', [
    'variant' => 'info',
    'message' => new HtmlSeguro('Os modelos abaixo preenchem o texto de cada aviso. Use as tags dos próprios modelos para inserir dados do cliente, da OS e da cobrança. Um evento pode apontar para um modelo específico na aba <strong>Eventos</strong>.'),
]) ?>

<?php if ($podeEmail) { ?>
<section class="flex flex-col gap-3" aria-labelledby="modelos-email">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="modelos-email" class="flex flex-wrap items-center gap-2 text-heading-sm text-text">
            <?= icon('mail', ['class' => 'size-5 text-muted']) ?> E-mail
            <?= component('pill-status', ['label' => count($modelosEmail) . ' modelo(s)', 'variant' => 'neutral']) ?>
        </h2>
        <div class="flex flex-wrap gap-2">
            <?= component('button', ['label' => 'Novo modelo de e-mail', 'icon' => 'plus', 'variant' => 'outline', 'href' => site_url('emailtemplates/novo')]) ?>
            <?= component('button', ['label' => 'Layout e CSS dos e-mails', 'icon' => 'settings', 'variant' => 'outline', 'href' => site_url('emailtemplates/editarLayout')]) ?>
        </div>
    </div>

    <?php if (empty($modelosEmail)) { ?>
        <?= component('empty-state', [
            'title' => 'Nenhum modelo de e-mail cadastrado',
            'message' => 'Rode a atualização do banco para criar os modelos padrão.',
            'icon' => 'mail',
        ]) ?>
    <?php } else { ?>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            <?php foreach ($modelosEmail as $m) { ?>
                <article class="flex flex-col gap-2 rounded-xl border border-border bg-surface p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-label-md text-text"><?= e($m->nome) ?></h3>
                        <?= component('pill-status', ['label' => (int) $m->ativo === 1 ? 'Ativo' : 'Desligado', 'variant' => (int) $m->ativo === 1 ? 'success' : 'neutral']) ?>
                    </div>
                    <p class="text-caption text-muted"><?= e($m->descricao ?: 'Sem descrição.') ?></p>
                    <div>
                        <?= component('button', ['label' => 'Editar texto', 'icon' => 'pencil', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('emailtemplates/editar/' . (int) $m->id)]) ?>
                    </div>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
</section>
<?php } ?>

<?php if ($podeSistema) { ?>
<section class="flex flex-col gap-3" aria-labelledby="modelos-whatsapp">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="modelos-whatsapp" class="flex flex-wrap items-center gap-2 text-heading-sm text-text">
            <?= icon('message-circle', ['class' => 'size-5 text-muted']) ?> WhatsApp
            <?= component('pill-status', ['label' => count($modelosWhatsapp) . ' modelo(s)', 'variant' => 'neutral']) ?>
        </h2>
        <?= component('button', ['label' => 'Novo modelo de WhatsApp', 'icon' => 'plus', 'variant' => 'outline', 'href' => site_url('whatsapptemplates/novo')]) ?>
    </div>

    <?php if (empty($modelosWhatsapp)) { ?>
        <?= component('empty-state', [
            'title' => 'Nenhum modelo de WhatsApp cadastrado',
            'message' => 'Rode a atualização do banco para criar os modelos padrão.',
            'icon' => 'message-circle',
        ]) ?>
    <?php } else { ?>
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            <?php foreach ($modelosWhatsapp as $t) { ?>
                <?php
                $previa = trim((string) $t->conteudo);
                if (mb_strlen($previa) > 160) {
                    $previa = mb_substr($previa, 0, 160) . '...';
                }
                ?>
                <article class="flex flex-col gap-2 rounded-xl border border-border bg-surface p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-label-md text-text"><?= e($t->nome) ?></h3>
                        <?= component('pill-status', ['label' => (int) $t->ativo === 1 ? 'Ativo' : 'Desligado', 'variant' => (int) $t->ativo === 1 ? 'success' : 'neutral']) ?>
                    </div>
                    <p class="text-caption text-muted"><?= e($t->descricao ?: 'Sem descrição.') ?></p>
                    <?php if ($previa !== '') { ?>
                        <p class="rounded-sm bg-surface-subtle p-2 text-caption whitespace-pre-line text-text [overflow-wrap:anywhere]"><?= e($previa) ?></p>
                    <?php } ?>
                    <div class="flex flex-wrap gap-2">
                        <?= component('button', ['label' => 'Editar', 'icon' => 'pencil', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('whatsapptemplates/editar/' . rawurlencode((string) $t->slug))]) ?>
                        <?php if (! in_array($t->slug, $whatsappSlugsCore ?? [], true)) { ?>
                            <?= component('button', ['label' => 'Excluir o modelo ' . $t->nome, 'icon' => 'trash-2', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'class' => 'hover:text-danger-ink', 'attrs' => [
                                'data-modal-abrir' => 'excluir-notificacao',
                                'data-acao-url' => site_url('whatsapptemplates/excluir/' . rawurlencode((string) $t->slug)),
                                'data-valor-texto' => "O modelo '" . $t->nome . "' será excluído. Essa ação não pode ser desfeita.",
                            ]]) ?>
                        <?php } ?>
                    </div>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
</section>
<?php } ?>
