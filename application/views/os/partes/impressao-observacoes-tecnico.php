<?php
/**
 * Observações do técnico na impressão A4 (do fork): lista somente leitura com
 * data, autor e texto. Sem observações, não imprime nada.
 *
 * @var array $observacoes_tecnico
 */
if (empty($observacoes_tecnico)) {
    return;
}
?>
<div class="doc-subtitulo">OBSERVAÇÕES DO TÉCNICO</div>
<div class="doc-dados font-normal">
    <div class="w-full">
        <?php foreach ($observacoes_tecnico as $observacao) { ?>
            <div class="break-inside-avoid border-b border-hairline-cool py-1 last:border-b-0">
                <small class="text-muted"><?= e(date('d/m/Y H:i', strtotime((string) $observacao->data_hora))) ?> &middot; <?= e($observacao->nome_usuario ?: 'Técnico') ?></small><br>
                <?= nl2br(e((string) $observacao->texto)) ?>
            </div>
        <?php } ?>
    </div>
</div>
