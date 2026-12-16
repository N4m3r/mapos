<?php
/**
 * Assinatura do solicitante da OS (técnico): assinar no aparelho ou gerar o
 * link público. O módulo tecnico/assinatura-solicitante liga as duas formas.
 *
 * @var object       $os
 * @var object       $cliente
 * @var list<object> $assinaturas
 * @var bool         $aceite_suportado
 * @var string|null  $aceite_link
 */
$this->load->helper('tecnico_ui');
$this->load->view('tecnico/_topo', [
    'titulo' => 'Assinatura do Solicitante',
    'header_sub' => 'OS #' . sprintf('%04d', $os->idOs),
    'voltar_url' => site_url('tecnico/visualizar/' . $os->idOs),
]);

$fone = ! empty($cliente->celular) ? $cliente->celular : (! empty($cliente->telefone) ? $cliente->telefone : '');
$emailCliente = ! empty($cliente->email) ? $cliente->email : '';
$cartao = 'flex flex-col gap-3 rounded-xl border border-border bg-surface p-4';
$classeAba = 'inline-flex min-h-12 flex-1 items-center justify-center gap-2 rounded-xl border text-label-md focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring';
?>
<div class="flex flex-col gap-4" <?= js_module('tecnico/assinatura-solicitante') ?> data-os-id="<?= (int) $os->idOs ?>" data-url-base="<?= e(site_url('tecnico')) ?>">
    <?= component('alert', ['variant' => 'info', 'message' => 'Peça ao solicitante para assinar no quadro abaixo e confirme para concluir.']) ?>

    <p id="asg-msg" role="status" aria-live="polite" hidden></p>

    <?php if (! empty($assinaturas)) { ?>
        <section class="<?= e($cartao) ?>" aria-labelledby="asg-registradas">
            <h2 id="asg-registradas" class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('shield-check', ['class' => 'size-4']) ?>Assinaturas registradas</h2>
            <div class="flex flex-wrap gap-4">
                <?php foreach ($assinaturas as $a) { ?>
                    <figure class="min-w-36 flex-1 text-center">
                        <figcaption class="mb-2 text-caption text-muted"><?= e(ucfirst(str_replace('_', ' ', $a->tipo))) ?></figcaption>
                        <div class="rounded-lg border border-border bg-field p-1">
                            <?php if (! empty($a->is_base64)) { ?>
                                <img src="<?= e($a->url_visualizacao) ?>" alt="Assinatura" class="mx-auto max-w-full">
                            <?php } elseif (! empty($a->assinatura) && (file_exists($a->assinatura) || file_exists(FCPATH . $a->assinatura))) { ?>
                                <img src="<?= e(base_url($a->assinatura)) ?>" alt="Assinatura" class="mx-auto max-w-full">
                            <?php } else { ?>
                                <span class="text-caption text-muted">Indisponível</span>
                            <?php } ?>
                        </div>
                    </figure>
                <?php } ?>
            </div>
        </section>
    <?php } ?>

    <section class="<?= e($cartao) ?>" aria-labelledby="asg-coletar">
        <h2 id="asg-coletar" class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('pencil', ['class' => 'size-4']) ?>Coletar assinatura do solicitante</h2>

        <div class="flex gap-2" role="tablist" aria-label="Forma de coletar">
            <button type="button" role="tab" aria-selected="true" data-asg-aba="pane-local" class="<?= e($classeAba) ?> border-primary bg-primary-tint font-semibold text-text"><?= icon('smartphone', ['class' => 'size-4']) ?>Assinar aqui</button>
            <button type="button" role="tab" aria-selected="false" data-asg-aba="pane-link" class="<?= e($classeAba) ?> border-border text-muted"><?= icon('link', ['class' => 'size-4']) ?>Enviar link</button>
        </div>

        <div id="pane-local" role="tabpanel" class="flex flex-col gap-3">
            <?= component('input', ['name' => 'asg-nome', 'id' => 'asg-nome', 'label' => 'Nome do solicitante (opcional)', 'value' => $cliente->nomeCliente]) ?>
            <?= component('input', ['name' => 'asg-doc', 'id' => 'asg-doc', 'label' => 'Documento CPF/RG (opcional)']) ?>
            <p class="inline-flex items-center gap-2 text-caption text-muted"><?= icon('info', ['class' => 'size-4']) ?>Entregue o aparelho ao solicitante para assinar abaixo.</p>
            <div class="min-h-55 touch-none rounded-xl border-2 border-dashed border-input bg-field">
                <canvas id="asg-canvas" class="block w-full cursor-crosshair touch-none rounded-lg"></canvas>
            </div>
            <div class="flex gap-2">
                <?= component('button', ['label' => 'Desfazer', 'icon' => 'rotate-ccw', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-13', 'attrs' => ['id' => 'asg-desfazer']]) ?>
                <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-13', 'attrs' => ['id' => 'asg-limpar']]) ?>
                <?= component('button', ['label' => 'Confirmar', 'icon' => 'check', 'type' => 'button', 'class' => 'min-h-13 flex-1', 'attrs' => ['id' => 'asg-salvar']]) ?>
            </div>
        </div>

        <div id="pane-link" role="tabpanel" hidden class="flex flex-col gap-3">
            <p class="inline-flex items-center gap-2 text-caption text-muted"><?= icon('info', ['class' => 'size-4']) ?>Gere um link para o solicitante assinar no próprio celular.</p>
            <?php if (! $aceite_suportado) { ?>
                <?= component('alert', ['variant' => 'danger', 'message' => 'Recurso de link não disponível neste sistema.']) ?>
            <?php } else { ?>
                <?= component('button', ['label' => $aceite_link ? 'Gerar novo link' : 'Gerar link de assinatura', 'icon' => 'link', 'type' => 'button', 'class' => 'min-h-12 w-full', 'attrs' => ['id' => 'asg-gerar-link']]) ?>

                <div id="asg-link-container" <?= $aceite_link ? '' : 'hidden' ?> class="flex flex-col gap-4">
                    <p class="rounded-lg bg-surface-subtle p-3 text-caption break-all text-text" id="asg-link-text"><?= e($aceite_link) ?></p>
                    <?= component('button', ['label' => 'Copiar link', 'icon' => 'copy', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-12 w-full', 'attrs' => ['id' => 'asg-copiar']]) ?>

                    <div class="flex items-end gap-2">
                        <div class="flex-1"><?= component('input', ['name' => 'asg-wa-num', 'id' => 'asg-wa-num', 'label' => 'Enviar por WhatsApp', 'type' => 'tel', 'value' => $fone, 'placeholder' => 'Número com DDD']) ?></div>
                        <?= component('button', ['label' => 'Abrir WhatsApp', 'icon' => 'message-circle', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-11', 'attrs' => ['id' => 'asg-whats']]) ?>
                    </div>

                    <div class="flex items-end gap-2">
                        <div class="flex-1"><?= component('input', ['name' => 'asg-email', 'id' => 'asg-email', 'label' => 'Enviar por e-mail', 'type' => 'email', 'value' => $emailCliente, 'placeholder' => 'email@exemplo.com']) ?></div>
                        <?= component('button', ['label' => 'Enviar e-mail', 'icon' => 'send', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-11', 'attrs' => ['id' => 'asg-enviar-email']]) ?>
                    </div>
                </div>
            <?php } ?>
        </div>
    </section>
</div>

<?php $this->load->view('tecnico/_nav', ['nav_ativo' => 'os', 'pode_ver_sistema' => isset($pode_ver_sistema) ? $pode_ver_sistema : false]); ?>
<script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/assinatura-canvas.js')) ?>?v=<?= e(asset_versao('assets/js/assinatura-canvas.js', '4')) ?>"></script>
