<?php
/**
 * Aba Material: compras, saldo do almoxarifado, consumo, recebimentos e entregas.
 * Incluída por obras/visualizar.php (compartilha as variáveis e os helpers dele).
 */
$qtdFmt = static fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
$vazioT = static fn (string $t, string $icone) => component('empty-state', ['title' => $t, 'icon' => $icone, 'class' => 'border-0']);
$colSaldo = [
    ['label' => 'Item', 'render' => fn ($s) => (string) $s->descricao],
    ['label' => 'Cód. barras', 'render' => fn ($s) => (string) $s->cod_barras],
    ['label' => 'Un.', 'render' => fn ($s) => (string) $s->unidade],
    ['label' => 'Origem', 'nowrap' => true, 'render' => fn ($s) => $s->do_cliente ? component('pill-status', ['label' => 'Cliente', 'variant' => 'info', 'dot' => false]) : 'Próprio'],
    ['label' => 'Saldo', 'align' => 'right', 'render' => fn ($s) => component('pill-status', ['label' => $qtdFmt($s->saldo), 'variant' => 'neutral', 'dot' => false])],
];
$colConsumo = [
    ['label' => 'Data', 'nowrap' => true, 'render' => fn ($c) => $data_br($c['data'])],
    ['label' => 'Tipo', 'render' => fn ($c) => $c['tipo'] === 'servico' ? 'Serviço' : 'Material'],
    ['label' => 'Descrição', 'render' => fn ($c) => (string) $c['descricao']],
    ['label' => 'Qtd.', 'align' => 'right', 'render' => fn ($c) => $qtdFmt($c['quantidade'])],
    ['label' => 'Origem', 'nowrap' => true, 'render' => fn ($c) => $c['os_id']
        ? component('link', ['label' => (string) $c['origem_rotulo'], 'href' => site_url('os/visualizar/' . (int) $c['os_id'])])
        : component('pill-status', ['label' => (string) $c['origem_rotulo'], 'variant' => 'neutral', 'dot' => false])],
    ['label' => 'Quem', 'render' => fn ($c) => $c['usuario'] ?: '—'],
];
?>
<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <h2 class="text-heading-md text-text">Material</h2>
        <div class="flex flex-wrap gap-2">
            <?php if ($perm('rObraMaterial')) { ?><?= component('button', ['label' => 'Receber material', 'icon' => 'download', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('obramaterial/receber/' . $obra->idObra)]) ?><?php } ?>
            <?php if ($perm('sObraMaterial')) { ?><?= component('button', ['label' => 'Entregar à equipe', 'icon' => 'upload', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('obramaterial/entregar/' . $obra->idObra)]) ?><?php } ?>
        </div>
    </div>

    <?= component('kpi-card', ['label' => 'Comprado pela empresa neste projeto', 'value' => 'R$ ' . $fmt($compras['total']), 'icon' => 'shopping-cart', 'accent' => 'info', 'caption' => (int) $compras['recebimentos'] . ' recebimento(s) por compra própria. Entra no custo realizado.']) ?>

    <section class="flex flex-col gap-2" aria-labelledby="pj-t-saldo">
        <h3 id="pj-t-saldo" class="text-heading-sm text-text">Saldo no almoxarifado</h3>
        <?= component('data-table', ['columns' => $colSaldo, 'rows' => $saldos, 'caption' => 'Saldo no almoxarifado', 'empty' => component('empty-state', ['title' => 'Sem material em estoque', 'message' => 'Quando o material chegar, use Receber material.', 'icon' => 'package', 'class' => 'border-0'])]) ?>
    </section>

    <section class="flex flex-col gap-2" aria-labelledby="pj-t-consumo">
        <h3 id="pj-t-consumo" class="text-heading-sm text-text">Consumo registrado</h3>
        <?= component('data-table', ['columns' => $colConsumo, 'rows' => $consumo_projeto, 'caption' => 'Consumo registrado', 'empty' => component('empty-state', ['title' => 'Nenhum consumo registrado ainda', 'message' => 'Material e serviço usados no Registro do dia ou na OS aparecem aqui.', 'icon' => 'package', 'class' => 'border-0'])]) ?>
    </section>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <section class="flex flex-col gap-2" aria-labelledby="pj-t-rec">
            <h3 id="pj-t-rec" class="text-label-md text-text">Recebimentos</h3>
            <?= component('data-table', ['columns' => [
                ['label' => 'Nº', 'render' => fn ($r) => (string) $r->numero],
                ['label' => 'Data', 'nowrap' => true, 'render' => fn ($r) => $data_br($r->data)],
                ['label' => 'Origem', 'render' => fn ($r) => (string) $r->origem],
                ['label' => 'Doc.', 'render' => fn ($r) => (string) $r->documento],
            ], 'rows' => $recebimentos, 'caption' => 'Recebimentos', 'empty' => $vazioT('Nenhum recebimento', 'download')]) ?>
        </section>
        <section class="flex flex-col gap-2" aria-labelledby="pj-t-ent">
            <h3 id="pj-t-ent" class="text-label-md text-text">Entregas à equipe</h3>
            <?= component('data-table', ['columns' => [
                ['label' => 'Nº', 'render' => fn ($r) => (string) $r->numero],
                ['label' => 'Data', 'nowrap' => true, 'render' => fn ($r) => $data_br($r->data)],
                ['label' => 'Equipe', 'render' => fn ($r) => $r->equipe ?: '—'],
                ['label' => 'Recebedor', 'render' => fn ($r) => (string) $r->recebedor_nome],
            ], 'rows' => $entregas, 'caption' => 'Entregas à equipe', 'empty' => $vazioT('Nenhuma entrega', 'upload')]) ?>
        </section>
    </div>
</div>
