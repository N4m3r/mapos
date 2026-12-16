<?php
/**
 * Aba Execução: registros do dia, mão de obra e OS vinculadas.
 * Incluída por obras/visualizar.php (compartilha as variáveis e os helpers dele).
 */
$podeRdo = $perm('cObraRdo');
$secao = 'flex flex-col gap-3';
$cabSecao = 'flex flex-wrap items-start justify-between gap-3';

// Junta os registros do dia (RDO) com a atividade vinda de OS vinculada
// (check-in/checkout, mão de obra e consumo com os_id) - ADR-012/ADR-015 fase 4.
$execRegistros = [];
foreach ($rdos as $r) {
    $execRegistros[] = ['data' => (string) $r->data, 'ordem' => (int) $r->idRdo, 'tipo' => 'rdo', 'obj' => $r];
}
foreach ($atividades_os as $a) {
    $execRegistros[] = ['data' => (string) $a['data'], 'ordem' => 0, 'tipo' => 'os', 'obj' => (object) $a];
}
usort($execRegistros, fn ($x, $y) => strcmp($y['data'], $x['data']) ?: ($y['ordem'] <=> $x['ordem']));

$colunasReg = [
    ['label' => 'Origem', 'nowrap' => true, 'render' => fn ($i) => $i['tipo'] === 'rdo'
        ? component('pill-status', ['label' => 'Registro do dia', 'variant' => 'neutral', 'dot' => false, 'attrs' => ['title' => 'Registro do dia nº ' . $i['obj']->numero]])
        : component('link', ['label' => 'OS #' . (int) $i['obj']->os_id, 'href' => site_url('os/visualizar/' . (int) $i['obj']->os_id)])],
    ['label' => 'Data', 'nowrap' => true, 'render' => fn ($i) => $data_br($i['obj']->data)],
    ['label' => 'O que foi feito', 'render' => fn ($i) => $i['tipo'] === 'rdo' ? (mb_strimwidth((string) $i['obj']->atividades, 0, 80, '…') ?: '—') : (string) $i['obj']->atividades],
    ['label' => 'Condição', 'render' => fn ($i) => $i['tipo'] === 'rdo' ? ($condicoesRdo[$i['obj']->condicao] ?? (string) $i['obj']->condicao) : '—'],
    ['label' => 'Técnicos', 'align' => 'right', 'render' => fn ($i) => $i['tipo'] === 'rdo' ? (string) (int) $i['obj']->efetivo_total : '—'],
    ['label' => 'Responsável', 'render' => fn ($i) => (string) ($i['obj']->responsavel ?: '—')],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => fn ($i) => $i['tipo'] === 'rdo'
        ? component('button', ['label' => 'Imprimir registro ' . $i['obj']->numero, 'icon' => 'printer', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('obras/imprimirRdo/' . $i['obj']->idRdo), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']])
        : component('button', ['label' => 'Ver a OS ' . (int) $i['obj']->os_id, 'icon' => 'external-link', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os/visualizar/' . (int) $i['obj']->os_id)])],
];

$colunasMo = [
    ['label' => 'Data', 'nowrap' => true, 'render' => fn ($ap) => $data_br($ap->data)],
    ['label' => 'Colaborador', 'render' => fn ($ap) => $ap->nome ?: ('#' . $ap->colaborador_id)],
    ['label' => 'Função', 'render' => fn ($ap) => (string) $ap->funcao],
    ['label' => 'Horas', 'align' => 'right', 'render' => fn ($ap) => $fmt($ap->horas)],
    ['label' => 'Diária', 'align' => 'right', 'render' => fn ($ap) => $ap->diaria ? '1' : '—'],
    ['label' => 'Origem', 'nowrap' => true, 'render' => fn ($ap) => ! empty($ap->os_id)
        ? component('link', ['label' => 'OS #' . (int) $ap->os_id, 'href' => site_url('os/visualizar/' . (int) $ap->os_id)])
        : component('pill-status', ['label' => $ap->origem === 'ponto_facial' ? 'Ponto' : 'Manual', 'variant' => 'neutral', 'dot' => false])],
];
if ($verValor) {
    $colunasMo[] = ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => fn ($ap) => 'R$ ' . $fmt($ap->valor)];
}
if ($podeRdo) {
    $colunasMo[] = ['label' => 'Ações', 'align' => 'right', 'render' => fn ($ap) => component('button', ['label' => 'Remover apontamento', 'icon' => 'trash-2', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'class' => 'hover:text-danger-ink', 'attrs' => ['data-modal-abrir' => 'excluir-apontamento', 'data-valor-id' => (string) (int) $ap->idApontamento]])];
}

$colunasOs = [
    ['label' => 'OS', 'nowrap' => true, 'render' => fn ($o) => component('link', ['label' => '#' . (int) $o->idOs, 'href' => site_url('os/visualizar/' . (int) $o->idOs), 'class' => 'font-medium'])],
    ['label' => 'Cliente', 'render' => fn ($o) => $o->nomeCliente ?: '—'],
    ['label' => 'Técnico', 'render' => fn ($o) => $o->tecnico ?: '—'],
    ['label' => 'Status', 'nowrap' => true, 'render' => fn ($o) => component('pill-status', ['label' => (string) ($o->status ?: '—'), 'variant' => $coresOs[$o->status] ?? 'neutral'])],
    ['label' => 'Etapa', 'render' => fn ($o) => $o->etapa_nome ?: '—'],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => function ($o) use ($ptEdita) {
        $acoes = [component('button', ['label' => 'Executar', 'icon' => 'play', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('tecnico/visualizar/' . $o->idOs), 'attrs' => ['title' => 'Executar em campo']])];
        if ($ptEdita) {
            $acoes[] = component('button', ['label' => 'Desvincular OS ' . (int) $o->idOs, 'icon' => 'x', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'class' => 'hover:text-danger-ink', 'attrs' => ['data-modal-abrir' => 'desvincular-os', 'data-valor-id' => (string) (int) $o->idVinculo, 'data-valor-nome' => '#' . (int) $o->idOs]]);
        }

        return $acoes;
    }],
];
$simples = static fn (string $rotulo) => [
    ['label' => 'OS', 'render' => fn ($x) => '#' . (int) $x->os_id],
    ['label' => $rotulo, 'render' => fn ($x) => $x->nome ?: '—'],
    ['label' => 'Qtd.', 'align' => 'right', 'render' => fn ($x) => $fmt($x->quantidade)],
];
?>
<div class="flex flex-col gap-8">
    <section class="<?= e($secao) ?>" id="registros" aria-labelledby="pj-t-reg">
        <div class="<?= e($cabSecao) ?>">
            <h2 id="pj-t-reg" class="text-heading-md text-text">Registros do dia</h2>
            <div class="flex flex-wrap gap-2">
                <?php if (! empty($pode_executar)) { ?><?= component('button', ['label' => 'Registrar execução', 'icon' => 'circle-check', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'modal-registro']]) ?><?php } ?>
                <?php if ($podeRdo) { ?><?= component('button', ['label' => 'Registro completo', 'icon' => 'plus', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'modal-rdo']]) ?><?php } ?>
            </div>
        </div>
        <?= component('data-table', ['columns' => $colunasReg, 'rows' => $execRegistros, 'caption' => 'Registros do dia', 'empty' => component('empty-state', ['title' => 'Nenhum registro do dia ainda', 'message' => 'Registre o que foi feito para o histórico e o cliente acompanharem.', 'icon' => 'file-text', 'class' => 'border-0'])]) ?>
    </section>

    <section class="<?= e($secao) ?>" id="maodeobra" aria-labelledby="pj-t-mo">
        <div class="<?= e($cabSecao) ?>">
            <h2 id="pj-t-mo" class="text-heading-md text-text">Mão de obra<?php if ($verValor) { ?> <small class="text-caption font-normal text-muted">total R$ <?= e($fmt($apontamento_total)) ?></small><?php } ?></h2>
            <?php if ($podeRdo) { ?>
                <form action="<?= e(site_url('obras/consolidarPonto')) ?>" method="post" class="flex flex-wrap items-end gap-2">
                    <?= componenteConteudo($csrf) ?>
                    <input type="hidden" name="obra_id" value="<?= (int) $obra->idObra ?>">
                    <?= component('input', ['name' => 'data', 'id' => 'pj-cons-data', 'label' => 'Data do ponto', 'type' => 'date', 'value' => date('Y-m-d')]) ?>
                    <?= component('button', ['label' => 'Consolidar ponto do dia', 'icon' => 'history', 'variant' => 'outline', 'size' => 'sm', 'type' => 'button', 'class' => 'min-h-11', 'attrs' => ['data-confirmar-envio' => 'Consolidar as batidas de ponto vinculadas a este projeto nesse dia?', 'title' => 'Transforma as batidas de ponto (facial/GPS) do dia em horas e custo de mão de obra']]) ?>
                </form>
            <?php } ?>
        </div>
        <?= component('data-table', ['columns' => $colunasMo, 'rows' => $apontamentos, 'caption' => 'Apontamentos de mão de obra', 'empty' => component('empty-state', ['title' => 'Nenhum apontamento ainda', 'message' => 'Consolide o ponto do dia ou lance manualmente abaixo.', 'icon' => 'clock', 'class' => 'border-0'])]) ?>
        <?php if ($podeRdo) { ?>
            <form action="<?= e(site_url('obras/salvarApontamento')) ?>" method="post" novalidate class="flex flex-col gap-3 rounded-xl border border-border bg-surface p-4">
                <?= componenteConteudo($csrf) ?>
                <input type="hidden" name="obra_id" value="<?= (int) $obra->idObra ?>">
                <strong class="text-label-md text-text">Lançar horas manualmente</strong>
                <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6 xl:items-end">
                    <?= component('input', ['name' => 'data', 'id' => 'ap-data', 'label' => 'Data', 'type' => 'date', 'value' => date('Y-m-d')]) ?>
                    <?= component('input', ['name' => 'nome', 'id' => 'ap-nome', 'label' => 'Colaborador', 'placeholder' => 'Nome']) ?>
                    <?= component('input', ['name' => 'funcao', 'id' => 'ap-funcao', 'label' => 'Função']) ?>
                    <?= component('input', ['name' => 'horas', 'id' => 'ap-horas', 'label' => 'Horas', 'type' => 'number', 'value' => '0', 'attrs' => ['step' => '0.5']]) ?>
                    <?= component('input', ['name' => 'valor', 'id' => 'ap-valor', 'label' => 'Valor (R$)', 'type' => 'number', 'value' => '0', 'attrs' => ['step' => '0.01']]) ?>
                    <?= component('checkbox', ['name' => 'diaria', 'id' => 'ap-diaria', 'label' => 'Diária', 'value' => '1', 'class' => 'min-h-11']) ?>
                </div>
                <div><?= component('button', ['label' => 'Lançar', 'icon' => 'plus', 'variant' => 'outline', 'type' => 'submit']) ?></div>
            </form>
        <?php } ?>
    </section>

    <section class="<?= e($secao) ?>" id="os" aria-labelledby="pj-t-osv">
        <div class="<?= e($cabSecao) ?>">
            <h2 id="pj-t-osv" class="text-heading-md text-text">OS vinculadas <?php if ($os_vinculadas) { ?><small class="text-caption font-normal text-muted"><?= count($os_vinculadas) ?></small><?php } ?></h2>
            <?php if ($ptEdita) { ?><?= component('button', ['label' => 'Vincular OS existente', 'icon' => 'link', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'modal-vincular-os']]) ?><?php } ?>
        </div>
        <?= component('data-table', ['columns' => $colunasOs, 'rows' => $os_vinculadas, 'caption' => 'OS vinculadas ao projeto', 'empty' => component('empty-state', ['title' => 'Nenhuma OS vinculada', 'message' => 'Gere as OS pelo Planejamento ou vincule uma OS que já existe.', 'icon' => 'wrench', 'class' => 'border-0'])]) ?>

        <?php if ($os_vinculadas) { ?>
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <div class="flex flex-col gap-2">
                    <h3 class="text-label-md text-text">O que executar (serviços)</h3>
                    <?= component('data-table', ['columns' => $simples('Serviço'), 'rows' => $os_servicos, 'caption' => 'Serviços lançados nas OS', 'empty' => component('empty-state', ['title' => 'Sem serviços lançados nas OS', 'class' => 'border-0'])]) ?>
                </div>
                <div class="flex flex-col gap-2">
                    <h3 class="text-label-md text-text">Material a utilizar (produtos)</h3>
                    <?= component('data-table', ['columns' => $simples('Produto'), 'rows' => $os_produtos, 'caption' => 'Produtos lançados nas OS', 'empty' => component('empty-state', ['title' => 'Sem produtos lançados nas OS', 'class' => 'border-0'])]) ?>
                </div>
            </div>
        <?php } ?>
    </section>
</div>
