<?php
/**
 * Folha de pagamento da competência: horas, proventos, descontos e líquido por
 * colaborador, situação do holerite e totais. O filtro "só não liberados" e a
 * competência navegam pela URL (módulo rh/navegacao).
 */
$fmt = function ($min) {
    return $this->rh_calculo->minParaHoras($min);
};
$compLabel = date('m/Y', strtotime($competencia . '-01'));
$holerites = $holerites ?? [];
$soNaoLiberados = $this->input->get('holerite') === 'nao';
$totalLinhas = count($linhas);
if ($soNaoLiberados) {
    $linhas = array_values(array_filter($linhas, function ($l) use ($holerites) {
        return ($holerites[(int) $l['colaborador']->id] ?? '') !== 'liberado';
    }));
}
$voltarFolha = '?voltar=' . rawurlencode('rh/folha/' . $competencia);
$selos = [
    '' => ['Sem holerite', 'neutral'],
    'anexado' => ['Anexado, não liberado', 'warning'],
    'liberado' => ['Liberado', 'success'],
];
$colunas = [
    ['label' => 'Colaborador', 'class' => 'min-w-40', 'render' => fn ($l) => rhBloco('flex flex-col', [
        component('link', ['label' => (string) $l['colaborador']->nome, 'href' => site_url('rh/ficha/' . $l['colaborador']->id . $voltarFolha), 'class' => 'font-medium']),
        rhBloco('text-caption text-muted', [$l['colaborador']->cargo ?: '-'], 'span'),
    ], 'span')],
    ['label' => 'Trab.', 'align' => 'right', 'hide_until' => 'lg', 'nowrap' => true, 'render' => fn ($l) => $fmt($l['horas']['minutos_trabalhados'] ?? 0)],
    ['label' => 'Extras', 'align' => 'right', 'hide_until' => 'xl', 'nowrap' => true, 'render' => fn ($l) => $fmt(($l['horas']['minutos_extras_50'] ?? 0) + ($l['horas']['minutos_extras_100'] ?? 0))],
    ['label' => 'Faltas', 'align' => 'right', 'hide_until' => 'xl', 'nowrap' => true, 'render' => fn ($l) => $fmt($l['horas']['minutos_faltas'] ?? 0)],
    ['label' => 'Salário base', 'align' => 'right', 'hide_until' => 'lg', 'nowrap' => true, 'render' => fn ($l) => rhBrl($l['salario_base'])],
    ['label' => 'Proventos', 'align' => 'right', 'nowrap' => true, 'render' => fn ($l) => rhBloco('text-success-ink', [rhBrl($l['proventos'])], 'span')],
    ['label' => 'Descontos', 'align' => 'right', 'nowrap' => true, 'render' => fn ($l) => rhBloco('text-danger-ink', [rhBrl($l['descontos'])], 'span')],
    ['label' => 'Líquido', 'align' => 'right', 'nowrap' => true, 'render' => fn ($l) => rhBloco('font-medium', [rhBrl($l['liquido'])], 'span')],
    ['label' => 'Holerite', 'nowrap' => true, 'render' => function ($l) use ($holerites, $selos) {
        $s = $selos[$holerites[(int) $l['colaborador']->id] ?? ''];

        return component('pill-status', ['label' => $s[0], 'variant' => $s[1]]);
    }],
    ['label' => 'Ações', 'nowrap' => true, 'render' => fn ($l) => [
        component('button', ['label' => 'Holerite em PDF de ' . $l['colaborador']->nome, 'icon' => 'printer', 'icon_only' => true, 'tone' => 'print', 'size' => 'sm', 'href' => site_url('rh/holeritePdf/' . $l['colaborador']->id . '/' . $competencia), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]),
        component('button', ['label' => 'Gerenciar holerite de ' . $l['colaborador']->nome, 'icon' => 'receipt', 'icon_only' => true, 'tone' => 'more', 'size' => 'sm', 'href' => site_url('rh/holerite/' . $l['colaborador']->id . '/' . $competencia) . $voltarFolha]),
        component('button', ['label' => 'Espelho de ponto de ' . $l['colaborador']->nome, 'icon' => 'file-text', 'icon_only' => true, 'tone' => 'view', 'size' => 'sm', 'href' => site_url('rh/espelho/' . $l['colaborador']->id . '/' . $competencia) . $voltarFolha]),
    ]],
];
// Linha de totais dentro da tabela (como na versão anterior): uma linha extra
// marcada com __total, cujas células vêm de $totais.
$totais = [
    'Colaborador' => 'TOTAIS (' . $totalLinhas . ')' . ($soNaoLiberados ? ', folha completa' : ''),
    'Trab.' => $fmt($tot['trab']), 'Extras' => $fmt($tot['extras']), 'Faltas' => $fmt($tot['faltas']),
    'Salário base' => rhBrl($tot['salario']), 'Proventos' => rhBrl($tot['proventos']), 'Descontos' => rhBrl($tot['descontos']), 'Líquido' => rhBrl($tot['liquido']),
];
foreach ($colunas as $i => $col) {
    $original = $col['render'];
    $rotuloCol = $col['label'];
    $colunas[$i]['render'] = fn ($l) => ! empty($l['__total']) ? rhBloco('font-semibold', [$totais[$rotuloCol] ?? ''], 'span') : $original($l);
}
$linhasTabela = $linhas;
if ($linhas) {
    $linhasTabela[] = ['__total' => true];
}
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none" <?= js_module('rh/navegacao') ?>>
    <?php $this->load->view('rh/_subnav', ['ativo' => 'folha']); ?>
    <?= component('page-header', ['title' => 'Folha de pagamento', 'subtitle' => 'Competência ' . ($compLabel), 'icon' => 'file-text']) ?>

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-4" data-rh-ir-base="<?= e(site_url('rh/folha') . '/') ?>">
            <div class="w-48">
                <?= component('input', ['name' => 'competencia', 'label' => 'Competência', 'type' => 'month', 'value' => $competencia, 'attrs' => ['data-rh-ir-valor' => true]]) ?>
            </div>
            <div class="pb-2">
                <?= component('checkbox', ['name' => 'so_nao_liberados', 'value' => '1', 'label' => 'Só holerites não liberados', 'checked' => $soNaoLiberados, 'attrs' => ['data-rh-ir-flag' => 'holerite=nao']]) ?>
            </div>
        </div>
        <?= component('button', ['label' => 'Folha em PDF', 'icon' => 'printer', 'variant' => 'dark', 'href' => site_url("rh/folhaPdf/{$competencia}"), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
    </div>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $linhasTabela,
        'caption' => 'Folha de pagamento',
        'empty' => component('empty-state', [
            'title' => $soNaoLiberados && $totalLinhas > 0 ? 'Todos os holerites desta competência já foram liberados' : 'Nenhum colaborador ativo',
            'icon' => 'file-text',
            'action' => $soNaoLiberados ? component('button', ['label' => 'Ver a folha completa', 'variant' => 'outline', 'href' => site_url('rh/folha/' . $competencia)]) : null,
            'class' => 'border-0',
        ]),
    ]) ?>

    <p class="text-caption text-muted">
        Relatório gerencial. Proventos = salário base + lançamentos aprovados; não inclui encargos fiscais (INSS/IRRF/FGTS), que ficam com a contabilidade.
    </p>
</div>
