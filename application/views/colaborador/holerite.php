<?php
/**
 * Holerite do colaborador: PDF oficial (quando liberado) e demonstrativo da competência.
 */
$this->load->view('colaborador/_topo', [
    'titulo' => 'Holerite',
    'header_sub' => 'Competência ' . date('m/Y', strtotime($competencia . '-01')),
    'voltar_url' => site_url('colaborador'),
]);
$labelTipo = [
    'hora_extra' => 'Horas extras', 'adicional' => 'Adicional', 'comissao' => 'Comissão', 'bonus' => 'Bônus',
    'adiantamento' => 'Adiantamento', 'desconto' => 'Desconto', 'falta' => 'Falta', 'vale' => 'Vale',
    'inss' => 'INSS', 'irrf' => 'IRRF', 'vale_transporte' => 'Vale-transporte', 'salario' => 'Salário base',
];
$brl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
?>
<div class="flex flex-col gap-4" <?= js_module('colaborador/competencia') ?> data-url-base="<?= e(site_url('colaborador/holerite')) ?>">
    <?= component('input', ['name' => 'competencia', 'id' => 'competencia', 'label' => 'Competência', 'type' => 'month', 'value' => $competencia, 'attrs' => ['data-competencia' => '']]) ?>

    <?php if (! empty($holerite) && ! empty($holerite->arquivo_base64)) { ?>
        <?= component('button', ['label' => 'Ver / baixar holerite (PDF)', 'icon' => 'download', 'href' => site_url('colaborador/baixarHolerite/' . $competencia), 'class' => 'min-h-12 w-full', 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
        <?php if (! empty($holerite->liberado_em)) { ?>
            <p class="text-center text-caption text-success-ink">Liberado em <?= e(date('d/m/Y H:i', strtotime($holerite->liberado_em))) ?></p>
        <?php } ?>
    <?php } else { ?>
        <?= component('empty-state', ['title' => 'Holerite ainda não liberado', 'message' => 'O holerite oficial desta competência ainda não foi liberado pelo RH.', 'icon' => 'shield-off']) ?>
    <?php } ?>

    <section class="flex flex-col gap-3 rounded-xl border border-border bg-surface p-4" aria-labelledby="demonstrativo">
        <h2 id="demonstrativo" class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('banknote', ['class' => 'size-4']) ?>Demonstrativo</h2>
        <?php if (empty($resumo['itens'])) { ?>
            <p class="text-body-md text-muted">Nenhum lançamento aprovado nesta competência.</p>
        <?php } else { ?>
            <table class="w-full text-body-md">
                <caption class="sr-only">Lançamentos da competência</caption>
                <tbody>
                    <?php foreach ($resumo['itens'] as $it) { ?>
                        <tr class="border-b border-border last:border-b-0">
                            <td class="py-1.5 text-text"><?= e($it->descricao ?: ($labelTipo[$it->tipo] ?? $it->tipo)) ?></td>
                            <td class="py-1.5 text-right whitespace-nowrap <?= $it->natureza === 'desconto' ? 'text-danger-ink' : 'text-success-ink' ?>"><?= $it->natureza === 'desconto' ? '−' : '+' ?> <?= e($brl($it->valor)) ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
            <dl class="flex flex-col gap-1 border-t border-border pt-3 text-body-md">
                <div class="flex justify-between"><dt class="text-muted">Proventos</dt><dd class="font-medium text-success-ink"><?= e($brl($resumo['proventos'])) ?></dd></div>
                <div class="flex justify-between"><dt class="text-muted">Descontos</dt><dd class="font-medium text-danger-ink"><?= e($brl($resumo['descontos'])) ?></dd></div>
                <div class="flex justify-between text-heading-sm"><dt class="text-text">Líquido</dt><dd class="font-semibold text-text"><?= e($brl($resumo['liquido'])) ?></dd></div>
                <?php if (! empty($resumo['fgts']) && $resumo['fgts'] > 0) { ?>
                    <div class="flex justify-between text-caption"><dt class="text-muted">FGTS (informativo)</dt><dd class="text-muted"><?= e($brl($resumo['fgts'])) ?></dd></div>
                <?php } ?>
            </dl>
        <?php } ?>
    </section>

    <p class="text-center text-caption text-muted">Demonstrativo com descontos legais (CLT). O PDF oficial é liberado pelo RH.</p>
</div>
<?php $this->load->view('colaborador/_nav', ['nav_ativo' => '', 'pode_bater_ponto' => $pode_bater_ponto]); ?>
