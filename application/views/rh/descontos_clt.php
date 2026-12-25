<?php
/**
 * Descontos CLT e horas extras: encargos, vale-transporte, horas extras, faltas e
 * as tabelas de INSS/IRRF (JSON). POST com CSRF; o controller valida os valores.
 *
 * @var array $cfg
 */
$cfg = $cfg ?? [];
$g = static fn (string $k, string $d = '') => (string) (isset($cfg[$k]) && $cfg[$k] !== null && $cfg[$k] !== '' ? $cfg[$k] : $d);
$chk = static fn (string $k) => ! empty($cfg[$k]) && $cfg[$k] !== '0';
$cartao = 'flex flex-col gap-3 rounded-xl border border-border bg-surface p-4';
$tit = 'text-heading-sm text-text';
$ajuda = 'text-caption text-muted';
$caixa = static fn (string $k, string $rotulo) => component('checkbox', ['name' => $k, 'id' => $k, 'label' => $rotulo, 'value' => '1', 'checked' => $chk($k)]);
$campo = static fn (string $k, string $rotulo, string $padrao) => component('input', ['name' => $k, 'id' => $k, 'label' => $rotulo, 'value' => $g($k, $padrao), 'attrs' => ['inputmode' => 'decimal']]);
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none" <?= js_module('formulario/padrao') ?>>
    <?php $this->load->view('rh/_subnav', ['ativo' => 'descontos']); ?>

    <?= component('page-header', ['title' => 'Descontos CLT e horas extras', 'subtitle' => 'Percentuais de encargos, vale-transporte e hora extra usados na folha.', 'icon' => 'percent']) ?>

    <?= component('alert', ['variant' => 'info', 'message' => new HtmlSeguro('Configuração conforme legislação trabalhista (CLT). Os valores e tabelas são <strong>editáveis</strong>: atualize anualmente as faixas de INSS/IRRF. Cálculo gerencial; o holerite contábil prevalece quando anexado.')]) ?>

    <form method="post" action="<?= e(site_url('rh/descontosClt')) ?>" novalidate class="flex flex-col gap-4">
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="salvar" value="1">

        <section class="<?= e($cartao) ?>" aria-labelledby="sec-encargos">
            <h2 id="sec-encargos" class="<?= e($tit) ?>">Encargos e descontos legais</h2>
            <div class="grid grid-cols-1 gap-2 md:grid-cols-3">
                <?= componenteConteudo($caixa('rh_clt_calcular_inss', 'Calcular INSS (progressivo)')) ?>
                <?= componenteConteudo($caixa('rh_clt_calcular_irrf', 'Calcular IRRF')) ?>
                <?= componenteConteudo($caixa('rh_clt_mostrar_fgts', 'Exibir FGTS (informativo, 8%)')) ?>
            </div>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <?= componenteConteudo($campo('rh_clt_fgts_aliquota', 'Alíquota FGTS (%)', '8')) ?>
                <?= componenteConteudo($campo('rh_clt_dependente_deducao', 'Dedução por dependente IRRF (R$)', '189.59')) ?>
                <?= componenteConteudo($campo('rh_clt_outras_deducoes', 'Outras deduções fixas (R$)', '0')) ?>
            </div>
        </section>

        <section class="<?= e($cartao) ?>" aria-labelledby="sec-vt">
            <h2 id="sec-vt" class="<?= e($tit) ?>">Vale-transporte (Dec. 95.247/87, máx. 6%)</h2>
            <?= componenteConteudo($caixa('rh_clt_vt_ativo', 'Aplicar desconto de vale-transporte')) ?>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <?= componenteConteudo($campo('rh_clt_vt_percentual', 'Percentual do salário (máx. 6%)', '6')) ?>
                <?= component('input', ['name' => 'rh_clt_vt_valor_fixo', 'id' => 'rh_clt_vt_valor_fixo', 'label' => 'Ou valor fixo (R$)', 'value' => $g('rh_clt_vt_valor_fixo', '0'), 'help' => 'Se maior que 0, ignora o percentual.', 'attrs' => ['inputmode' => 'decimal']]) ?>
            </div>
        </section>

        <section class="<?= e($cartao) ?>" aria-labelledby="sec-he">
            <h2 id="sec-he" class="<?= e($tit) ?>">Horas extras (CLT art. 59, mín. 50%)</h2>
            <?= componenteConteudo($caixa('rh_he_requer_aprovacao', 'Horas extras só entram no pagamento após aprovação do administrativo')) ?>
            <p class="<?= e($ajuda) ?>">Ao gerar extras no espelho ou lançar manualmente, o valor fica <strong class="font-semibold text-text">pendente</strong> até aprovação em Lançamentos.</p>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <?= componenteConteudo($campo('rh_he_percentual_50', 'Adicional dia útil (%)', '50')) ?>
                <?= componenteConteudo($campo('rh_he_percentual_100', 'Adicional folga/domingo (%)', '100')) ?>
            </div>
        </section>

        <section class="<?= e($cartao) ?>" aria-labelledby="sec-faltas">
            <h2 id="sec-faltas" class="<?= e($tit) ?>">Faltas e desconto em folha</h2>
            <?= componenteConteudo(component('checkbox', ['name' => 'rh_falta_desconto_automatico', 'id' => 'rh_falta_desconto_automatico', 'label' => 'Gerar desconto em R$ automaticamente nas faltas (lançamento aprovado)', 'value' => '1', 'checked' => $chk('rh_falta_desconto_automatico')])) ?>
            <p class="<?= e($ajuda) ?>"><strong class="font-semibold text-text">Desligado por padrão.</strong> Com a opção desligada, o sistema só mostra faltas e banco de horas no espelho (informativo). O desconto financeiro só roda depois que você marcar esta caixa e recalcular a competência. No cadastro do colaborador use "Início do controle de ponto" para não cobrar dias anteriores à implantação.</p>
        </section>

        <section class="<?= e($cartao) ?>" aria-labelledby="sec-tabelas">
            <h2 id="sec-tabelas" class="<?= e($tit) ?>">Tabelas INSS e IRRF (JSON)</h2>
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <?= component('textarea', ['name' => 'rh_clt_inss_tabela', 'id' => 'rh_clt_inss_tabela', 'label' => 'Tabela INSS (faixas progressivas)', 'rows' => 8, 'value' => $g('rh_clt_inss_tabela'), 'help' => 'Formato: [{"ate":1518,"aliquota":7.5}, ...]', 'class' => 'font-mono text-caption']) ?>
                <?= component('textarea', ['name' => 'rh_clt_irrf_tabela', 'id' => 'rh_clt_irrf_tabela', 'label' => 'Tabela IRRF', 'rows' => 8, 'value' => $g('rh_clt_irrf_tabela'), 'help' => 'Formato: [{"ate":2428.80,"aliquota":0,"deducao":0}, ...]', 'class' => 'font-mono text-caption']) ?>
            </div>
        </section>

        <div><?= component('button', ['label' => 'Salvar configurações', 'icon' => 'save', 'type' => 'submit', 'class' => 'min-h-11']) ?></div>
    </form>
</div>
