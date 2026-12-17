<?php
/**
 * Dados da assistência (emitente) no alto da OS do cliente: logo, nome,
 * CNPJ, endereço e contato. Sem emitente configurado, o bloco não aparece
 * (o cliente não pode configurar nada aqui).
 *
 * @var object|null $emitente
 */
$emitente = $emitente ?? null;
if (empty($emitente)) {
    return;
}

$this->load->helper('emitente');
$linhas = emitente_cabecalho($emitente);
$contato = array_filter([
    ! empty($emitente->email) ? $emitente->email : null,
    ! empty($emitente->telefone) ? $emitente->telefone : null,
]);
?>
<section class="flex items-center gap-4 rounded-xl border border-border bg-surface p-4 sm:p-6" aria-labelledby="secao-emitente">
    <?php if (! empty($emitente->url_logo)) { ?>
        <img src="<?= e(componenteUrl((string) $emitente->url_logo)) ?>" alt="" class="max-h-16 w-auto max-w-32 shrink-0 object-contain">
    <?php } ?>
    <div class="min-w-0">
        <h2 id="secao-emitente" class="text-label-md text-text"><?= e(emitente_nome_exibicao($emitente)) ?></h2>
        <?php foreach ($linhas as $linha) { ?>
            <p class="text-caption [overflow-wrap:anywhere] text-muted"><?= e($linha) ?></p>
        <?php } ?>
        <?php if ($contato !== []) { ?>
            <p class="text-caption [overflow-wrap:anywhere] text-muted"><?= e(implode(' · ', $contato)) ?></p>
        <?php } ?>
    </div>
</section>
