<?php
/**
 * Cabeçalho dos PDFs do RH: empresa à esquerda, título e competência à direita.
 *
 * @var object|null $emitente
 * @var string      $titulo   Ex.: "FOLHA DE PAGAMENTO"
 * @var string|null $linha2   Ex.: "Competência: 12/2026"
 */
$emp = $emitente ?? null;
?>
<table class="mb-3 w-full border-b-2 border-ink">
    <tr>
        <td class="pb-2 align-top">
            <b class="text-base"><?= e($emp->nome ?? 'Empresa') ?></b>
            <?php if (! empty($emp->cnpj)) { ?><br>CNPJ: <?= e($emp->cnpj) ?><?php } ?>
        </td>
        <td class="pb-2 text-right align-top">
            <b><?= e($titulo) ?></b>
            <?php if (! empty($linha2)) { ?><br><?= e($linha2) ?><?php } ?>
        </td>
    </tr>
</table>
