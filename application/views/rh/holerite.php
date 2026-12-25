<?php
/**
 * Holerite de um colaborador (RH): demonstrativo da competência, PDF oficial
 * anexado, liberação para o colaborador e remoção. Confirmações por modal-confirm.
 *
 * @var object      $colaborador
 * @var string      $competencia
 * @var object|null $holerite
 * @var array       $resumo
 */
$lblTipo = ['hora_extra' => 'Horas extras', 'adicional' => 'Adicional', 'comissao' => 'Comissão', 'bonus' => 'Bônus', 'adiantamento' => 'Adiantamento', 'desconto' => 'Desconto', 'falta' => 'Falta', 'vale' => 'Vale', 'inss' => 'INSS', 'irrf' => 'IRRF', 'vale_transporte' => 'Vale-transporte', 'salario' => 'Salário base'];
$liberado = $holerite && ! empty($holerite->liberado_colaborador);
$temArquivo = $holerite && ! empty($holerite->arquivo_base64);
$brl = static fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
$csrf = new HtmlSeguro('<input type="hidden" name="' . e($this->security->get_csrf_token_name()) . '" value="' . e($this->security->get_csrf_hash()) . '">');
$ocultos = new HtmlSeguro('<input type="hidden" name="colaborador_id" value="' . (int) $colaborador->id . '"><input type="hidden" name="competencia" value="' . e($competencia) . '">');
$cartao = 'flex flex-col gap-3 rounded-xl border border-border bg-surface p-4';
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none" <?= js_module('colaborador/competencia') ?> data-url-base="<?= e(site_url('rh/holerite/' . (int) $colaborador->id)) ?>">
    <?php $this->load->view('rh/_subnav', ['ativo' => $rh_ativo ?? 'folha']); ?>
    <?php $this->load->view('rh/_migalha', ['atual' => 'Holerite de ' . $colaborador->nome]); ?>

    <?= component('page-header', ['title' => 'Holerite: ' . ($colaborador->nome), 'subtitle' => 'Competência ' . (date('m/Y', strtotime($competencia . '-01'))) . '. Gere o holerite pelo sistema ou anexe o PDF da contabilidade e libere para o colaborador.', 'icon' => 'receipt']) ?>

    <div class="flex flex-wrap items-end justify-between gap-3">
        <?= component('input', ['name' => 'competencia_nav', 'id' => 'competencia', 'label' => 'Competência', 'type' => 'month', 'value' => $competencia, 'attrs' => ['data-competencia' => '']]) ?>
        <div class="flex flex-wrap gap-2">
            <?= component('button', ['label' => 'Pré-visualizar PDF', 'icon' => 'printer', 'variant' => 'dark', 'href' => site_url('rh/holeritePdf/' . (int) $colaborador->id . '/' . $competencia), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            <?= component('button', ['label' => 'Gerar e liberar para o colaborador', 'icon' => 'send', 'variant' => 'success', 'type' => 'button', 'attrs' => ['data-modal-abrir' => 'gerar-liberar']]) ?>
        </div>
    </div>

    <?php if ($liberado) { ?>
        <?= component('alert', ['variant' => 'success', 'message' => [new HtmlSeguro('Holerite <strong>liberado</strong> para o colaborador'), ! empty($holerite->liberado_em) ? ' em ' . date('d/m/Y H:i', strtotime($holerite->liberado_em)) : '', '.']]) ?>
    <?php } elseif ($temArquivo) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => new HtmlSeguro('Arquivo anexado, mas <strong>ainda não liberado</strong> para o colaborador.')]) ?>
    <?php } ?>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <section class="<?= e($cartao) ?>" aria-labelledby="sec-demo">
            <div class="flex items-center justify-between gap-2">
                <h2 id="sec-demo" class="text-heading-sm text-text">Demonstrativo (lançamentos + CLT)</h2>
                <?= component('button', ['label' => 'Editar lançamentos', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('rh/lancamentos') . '?competencia=' . rawurlencode($competencia) . '&colaborador_id=' . (int) $colaborador->id]) ?>
            </div>
            <?php if (empty($resumo['itens'])) { ?>
                <p class="text-body-md text-muted">Nenhum lançamento aprovado nesta competência.</p>
            <?php } else { ?>
                <table class="w-full text-body-md">
                    <caption class="sr-only">Lançamentos da competência</caption>
                    <tbody>
                        <?php foreach ($resumo['itens'] as $it) { ?>
                            <tr class="border-b border-border last:border-b-0">
                                <td class="py-1.5 text-text"><?= e($it->descricao ?: ($lblTipo[$it->tipo] ?? $it->tipo)) ?></td>
                                <td class="py-1.5 text-right whitespace-nowrap <?= $it->natureza === 'desconto' ? 'text-danger-ink' : 'text-success-ink' ?>"><?= $it->natureza === 'desconto' ? '−' : '+' ?> <?= e($brl($it->valor)) ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
                <dl class="flex flex-col gap-1 border-t border-border pt-3 text-body-md">
                    <div class="flex justify-between"><dt class="text-muted">Proventos</dt><dd class="font-medium text-success-ink"><?= e($brl($resumo['proventos'])) ?></dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Descontos</dt><dd class="font-medium text-danger-ink"><?= e($brl($resumo['descontos'])) ?></dd></div>
                    <div class="flex justify-between text-heading-sm"><dt class="text-text">Líquido</dt><dd class="font-semibold text-text"><?= e($brl($resumo['liquido'])) ?></dd></div>
                </dl>
            <?php } ?>
            <p class="text-caption text-muted">Descontos legais em <?= component('link', ['label' => 'Descontos CLT', 'href' => site_url('rh/descontosClt')]) ?>. Use <strong class="font-semibold text-text">Gerar e liberar</strong> para o colaborador ver o holerite.</p>
        </section>

        <section class="<?= e($cartao) ?>" aria-labelledby="sec-pdf">
            <h2 id="sec-pdf" class="text-heading-sm text-text">Holerite oficial (PDF)</h2>
            <?php if ($temArquivo) { ?>
                <p class="inline-flex flex-wrap items-center gap-2 rounded-lg bg-success-soft p-3 text-body-md text-success-ink"><?= icon('circle-check', ['class' => 'size-5']) ?>Anexado: <strong><?= e($holerite->arquivo_nome) ?></strong> <?= component('link', ['label' => 'abrir', 'href' => site_url('rh/baixarHolerite/' . (int) $colaborador->id . '/' . $competencia), 'external' => true]) ?></p>
                <form method="post" action="<?= e(site_url('rh/liberarHolerite')) ?>" class="flex gap-2">
                    <?= componenteConteudo($csrf) ?><?= componenteConteudo($ocultos) ?>
                    <input type="hidden" name="liberar" value="<?= $liberado ? '0' : '1' ?>">
                    <?= component('button', ['label' => $liberado ? 'Ocultar do colaborador' : 'Liberar para o colaborador', 'variant' => 'outline', 'type' => 'submit']) ?>
                </form>
            <?php } else { ?>
                <p class="text-body-md text-muted">Nenhum holerite oficial anexado. Gere pelo botão acima ou anexe o PDF da contabilidade.</p>
            <?php } ?>

            <form id="form-holerite" method="post" action="<?= e(site_url('rh/salvarHolerite')) ?>" enctype="multipart/form-data" novalidate class="flex flex-col gap-3" <?= js_module('formulario/padrao') ?>>
                <?= componenteConteudo($csrf) ?><?= componenteConteudo($ocultos) ?>
                <?= component('input', ['name' => 'arquivo', 'id' => 'hol-arquivo', 'label' => 'Arquivo PDF' . ($temArquivo ? ' (enviar substitui o atual)' : ''), 'type' => 'file', 'attrs' => ['accept' => 'application/pdf,image/*']]) ?>
                <?= component('input', ['name' => 'valor_liquido', 'id' => 'hol-liquido', 'label' => 'Valor líquido (opcional)', 'value' => $holerite && $holerite->valor_liquido ? number_format($holerite->valor_liquido, 2, ',', '.') : '', 'placeholder' => '0,00', 'attrs' => ['inputmode' => 'decimal', 'data-mascara' => 'dinheiro']]) ?>
                <?= component('textarea', ['name' => 'observacao', 'id' => 'hol-obs', 'label' => 'Observação', 'rows' => 2, 'value' => $holerite ? (string) $holerite->observacao : '']) ?>
                <?= component('checkbox', ['name' => 'liberar_colaborador', 'id' => 'hol-liberar', 'label' => 'Liberar para o colaborador ao salvar', 'value' => '1', 'checked' => $liberado, 'help' => 'Marcado: o colaborador passa a ver este holerite na área dele. Desmarcado: fica guardado só para o RH.']) ?>
                <div class="flex flex-wrap gap-2">
                    <?= component('button', ['label' => 'Salvar', 'icon' => 'save', 'variant' => 'success', 'type' => 'submit']) ?>
                    <?php if ($holerite) { ?><?= component('button', ['label' => 'Remover', 'variant' => 'danger', 'type' => 'button', 'attrs' => ['data-modal-abrir' => 'remover-holerite']]) ?><?php } ?>
                </div>
            </form>
        </section>
    </div>

    <div><?= component('button', ['label' => $rh_voltar_rotulo ?? 'Voltar à ficha', 'icon' => 'chevron-left', 'variant' => 'orange', 'href' => (string) ($rh_voltar_url ?? site_url('rh/ficha/' . (int) $colaborador->id))]) ?></div>
</div>

<?= component('modal-confirm', ['id' => 'gerar-liberar', 'title' => 'Gerar e liberar?', 'message' => 'Gera o holerite e libera para o colaborador ver na área dele.', 'confirm_label' => 'Gerar e liberar', 'confirm_attrs' => ['form' => 'form-gerar-liberar']]) ?>
<form id="form-gerar-liberar" method="post" action="<?= e(site_url('rh/holeritePdf/' . (int) $colaborador->id . '/' . $competencia)) ?>">
    <?= componenteConteudo($csrf) ?>
    <input type="hidden" name="liberar" value="1">
</form>
<?php if ($holerite) { ?>
    <?= component('modal-confirm', ['id' => 'remover-holerite', 'title' => 'Remover holerite?', 'message' => 'Remove o holerite desta competência.', 'confirm_label' => 'Remover', 'confirm_attrs' => ['form' => 'form-holerite', 'formaction' => site_url('rh/excluirHolerite')]]) ?>
<?php } ?>
