<?php
/**
 * Resumo do dia do painel (paridade com o painel do fork): indicadores do dia,
 * "Precisa de você" (OS em aberto com técnico responsável e WhatsApp do
 * cliente), situação das OS, cobrança atrasada, movimento dos últimos 14 dias,
 * estoque a repor e atalhos. Cada bloco só chega preenchido com a permissão
 * dele (Mapos::painelResumoDoDia).
 *
 * @var string                    $hoje
 * @var array<string, bool>       $pode
 * @var list<array>               $pi_status        Painel_inicio::resumoStatus()
 * @var list<array>               $pi_status_pontos Barras do gráfico de status
 * @var list<array>               $pi_serie         Colunas dos últimos 14 dias
 * @var list<object>              $pi_os            osEmAberto() (com nome_tecnico)
 * @var array|null                $pi_pendentes
 * @var list<object>              $pi_cobrar
 * @var array|null                $pi_mes
 * @var array|null                $pi_estoque
 * @var array|null                $pi_vendas_mes
 * @var list<array>               $pi_atalhos
 */
require_once APPPATH . 'libraries/Grafico_svg.php';

$pi_os ??= [];
$pi_status ??= [];
$pi_status_pontos ??= [];
$pi_serie ??= [];
$pi_cobrar ??= [];
$pi_atalhos ??= [];
$pi_pendentes ??= null;
$pi_mes ??= null;
$pi_estoque ??= null;
$pi_vendas_mes ??= null;
$pi_em_aberto ??= 0;
$pi_agenda ??= ['atrasadas' => 0, 'hoje' => 0];
$pi_movimento ??= ['os' => 0, 'vendas' => 0];

$piMoeda = static fn ($v) => Painel_inicio::moeda($v);
$piNum = static fn ($v) => Painel_inicio::numero($v);
$piVariante = ['info' => 'info', 'neutro' => 'neutral', 'alerta' => 'warning', 'sucesso' => 'success', 'perigo' => 'danger'];
$piPrazo = static function ($data) {
    [$texto, $tom] = Painel_inicio::prazo($data);

    return component('pill-status', [
        'label' => $texto,
        'variant' => ['perigo' => 'danger', 'alerta' => 'warning'][$tom] ?? 'neutral',
        'dot' => false,
    ]);
};
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$verOs = ! empty($pode['os']);
$rotaAgenda = $pi_rota_agenda ?? 'os';
$sufixoAgenda = $rotaAgenda === 'os/atribuir' ? '?aba=' : null;

$indicadores = [];
if ($verOs) {
    $indicadores[] = ['label' => 'OS em aberto', 'value' => $piNum($pi_em_aberto), 'icon' => 'file', 'accent' => 'info', 'href' => site_url('os'), 'caption' => $piNum($pi_movimento['os']) . ' abertas hoje'];
    $indicadores[] = ['label' => 'Atrasadas', 'value' => $piNum($pi_agenda['atrasadas']), 'icon' => 'circle-alert', 'accent' => (int) $pi_agenda['atrasadas'] > 0 ? 'warning' : 'neutral', 'href' => site_url($rotaAgenda) . ($sufixoAgenda ? $sufixoAgenda . 'atrasados' : ''), 'caption' => 'Data combinada já venceu'];
    $indicadores[] = ['label' => 'Para hoje', 'value' => $piNum($pi_agenda['hoje']), 'icon' => 'calendar-clock', 'accent' => (int) $pi_agenda['hoje'] > 0 ? 'warning' : 'neutral', 'href' => site_url($rotaAgenda) . ($sufixoAgenda ? $sufixoAgenda . 'hoje' : ''), 'caption' => 'Visitas marcadas'];
}
if ($pi_mes !== null) {
    $indicadores[] = ['label' => 'Resultado do mês', 'value' => $piMoeda($pi_mes['liquido']), 'icon' => 'chart-column', 'accent' => $pi_mes['liquido'] >= 0 ? 'success' : 'warning', 'href' => site_url('financeiro/lancamentos'), 'caption' => $piMoeda($pi_mes['receita']) . ' entrou · ' . $piMoeda($pi_mes['despesa']) . ' saiu', 'sensitive' => true];
}
if ($pi_pendentes !== null) {
    $indicadores[] = ['label' => 'A receber vencido', 'value' => $piMoeda($pi_pendentes['receita_vencida']), 'icon' => 'banknote', 'accent' => $pi_pendentes['receita_vencida'] > 0 ? 'warning' : 'neutral', 'href' => site_url('financeiro/lancamentos') . '?status=0', 'caption' => $piMoeda($pi_pendentes['receita_avencer']) . ' ainda vai vencer', 'sensitive' => true];
    $indicadores[] = ['label' => 'A pagar vencido', 'value' => $piMoeda($pi_pendentes['despesa_vencida']), 'icon' => 'receipt', 'accent' => $pi_pendentes['despesa_vencida'] > 0 ? 'warning' : 'neutral', 'href' => site_url('financeiro/lancamentos') . '?tipo=despesa&status=0', 'caption' => $piNum($pi_pendentes['itens']) . ' lançamentos pendentes', 'sensitive' => true];
}
if ($pi_vendas_mes !== null) {
    $indicadores[] = ['label' => 'Vendas do mês', 'value' => $piNum($pi_vendas_mes['quantidade']), 'icon' => 'shopping-cart', 'accent' => 'success', 'href' => site_url('vendas'), 'caption' => $piMoeda($pi_vendas_mes['total']) . ' em vendas', 'sensitive' => true];
}
if ($pi_estoque !== null) {
    $indicadores[] = ['label' => 'Estoque no mínimo', 'value' => $piNum($pi_estoque['total']), 'icon' => 'package', 'accent' => (int) $pi_estoque['total'] > 0 ? 'warning' : 'success', 'href' => site_url('produtos'), 'caption' => 'Produtos para repor'];
}
?>
<?php if ($indicadores !== []) { ?>
    <section aria-label="Resumo do dia" data-painel-resumo-dia>
        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <?php foreach ($indicadores as $indicador) { ?>
                <?= component('kpi-card', $indicador) ?>
            <?php } ?>
        </div>
    </section>
<?php } ?>

<?php if ($verOs || $pi_pendentes !== null || $pi_atalhos !== []) { ?>
    <div class="grid gap-4 xl:grid-cols-2">
        <?php if ($verOs) { ?>
            <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-precisa-de-voce" data-painel-precisa-de-voce>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="titulo-precisa-de-voce" class="text-heading-sm text-text">Precisa de você <span class="text-caption font-normal text-muted">(<?= e($piNum(count($pi_os))) ?>)</span></h2>
                    <?= component('button', ['label' => 'Ver todas', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os')]) ?>
                </div>
                <?php if ($pi_os === []) { ?>
                    <?= component('empty-state', ['title' => 'Nada pendente', 'message' => 'Nenhuma OS em aberto agora. Bom momento para adiantar o resto.', 'icon' => 'circle-check', 'class' => 'border-0']) ?>
                <?php } else { ?>
                    <ul class="mt-3 divide-y divide-border">
                        <?php foreach ($pi_os as $os) {
                            $dataCombinada = $os->data_agendamento ?? null;
                            if (empty($dataCombinada)) {
                                $dataCombinada = $os->dataFinal ?: $os->dataInicial;
                            }
                            $fone = preg_replace('/\D/', '', (string) ($os->celular ?: $os->telefone));
                            ?>
                            <li class="flex flex-wrap items-center justify-between gap-2 py-3">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-medium text-text">OS #<?= e((string) (int) $os->idOs) ?></span>
                                        <?= component('pill-status', osStatusPill($os->status)) ?>
                                        <?= componenteConteudo($piPrazo($dataCombinada)) ?>
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-caption text-muted">
                                        <span class="inline-flex items-center gap-1 [overflow-wrap:anywhere]"><?= icon('user', ['class' => 'size-4']) ?> <?= e($os->nomeCliente ?? 'Cliente removido') ?></span>
                                        <?php if (! empty($os->nome_tecnico)) { ?>
                                            <span class="inline-flex items-center gap-1"><?= icon('wrench', ['class' => 'size-4']) ?> <?= e($os->nome_tecnico) ?></span>
                                        <?php } elseif (property_exists($os, 'tecnico_responsavel') && empty($os->tecnico_responsavel)) { ?>
                                            <span class="inline-flex items-center gap-1"><?= icon('user-x', ['class' => 'size-4']) ?> Sem técnico</span>
                                        <?php } ?>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1">
                                    <?= component('button', ['label' => 'Ver OS ' . $os->idOs, 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os/visualizar/' . (int) $os->idOs)]) ?>
                                    <?php if ($fone !== '') { ?>
                                        <?= component('button', ['label' => 'WhatsApp do cliente', 'icon' => 'message-circle', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => 'https://wa.me/' . (strlen($fone) <= 11 ? '55' . $fone : $fone), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
                                    <?php } ?>
                                </div>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>
            </section>

            <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-situacao-os" data-painel-situacao-os>
                <h2 id="titulo-situacao-os" class="text-heading-sm text-text">Situação das OS</h2>
                <ul class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3">
                    <?php foreach ($pi_status as $linha) { ?>
                        <li>
                            <a class="flex items-center justify-between gap-2 rounded-md border border-border px-3 py-2 text-caption hover:bg-surface-subtle focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring <?= $linha['total'] === 0 ? 'text-muted' : 'text-text' ?>" href="<?= e($linha['total'] === 0 ? site_url('os') : site_url('os/gerenciar') . '?status=' . rawurlencode($linha['status'])) ?>">
                                <span><?= e($linha['status']) ?></span>
                                <span class="font-semibold tabular-nums"><?= e($piNum($linha['total'])) ?></span>
                            </a>
                        </li>
                    <?php } ?>
                </ul>
                <?php if ($pi_status_pontos !== []) { ?>
                    <figure class="mt-4">
                        <figcaption class="text-caption text-muted">Quantidade por status</figcaption>
                        <?= componenteConteudo(new HtmlSeguro(Grafico_svg::barrasHorizontais($pi_status_pontos, [
                            'titulo' => 'OS por status atual',
                            'descricao' => 'Barras horizontais com a quantidade de ordens de serviço em cada status.',
                        ]))) ?>
                    </figure>
                <?php } ?>
            </section>
        <?php } ?>

        <?php if ($pi_pendentes !== null) { ?>
            <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-cobranca-atrasada" data-painel-cobranca>
                <h2 id="titulo-cobranca-atrasada" class="text-heading-sm text-text">Cobrança atrasada</h2>
                <dl class="mt-3 grid grid-cols-2 gap-3">
                    <div class="rounded-md border border-border p-3">
                        <dt class="text-caption text-muted">Receber vencido</dt>
                        <dd class="text-heading-sm tabular-nums text-text"><?= component('valor-sensivel', ['value' => $piMoeda($pi_pendentes['receita_vencida'])]) ?></dd>
                    </div>
                    <div class="rounded-md border border-border p-3">
                        <dt class="text-caption text-muted">Pagar vencido</dt>
                        <dd class="text-heading-sm tabular-nums text-text"><?= component('valor-sensivel', ['value' => $piMoeda($pi_pendentes['despesa_vencida'])]) ?></dd>
                    </div>
                </dl>
                <?php if ($pi_cobrar === []) { ?>
                    <?= component('empty-state', ['title' => 'Nada vencido', 'message' => 'Nenhum lançamento em atraso.', 'icon' => 'circle-check', 'class' => 'border-0']) ?>
                <?php } else { ?>
                    <ul class="mt-3 divide-y divide-border">
                        <?php foreach ($pi_cobrar as $lanc) { ?>
                            <li class="flex items-start justify-between gap-3 py-3">
                                <div class="min-w-0">
                                    <div class="font-medium text-text [overflow-wrap:anywhere]"><?= e($lanc->descricao ?: ucfirst((string) $lanc->tipo)) ?></div>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-caption text-muted">
                                        <span><?= e($lanc->cliente_fornecedor ?: '—') ?></span>
                                        <?= componenteConteudo($piPrazo($lanc->data_vencimento)) ?>
                                    </div>
                                </div>
                                <div class="shrink-0 text-right tabular-nums text-text">
                                    <?= component('pill-status', ['label' => $lanc->tipo === 'receita' ? 'Receita' : 'Despesa', 'variant' => $lanc->tipo === 'receita' ? 'info' : 'neutral', 'dot' => false]) ?>
                                    <div class="mt-1"><?= component('valor-sensivel', ['value' => $piMoeda(Painel_inicio::valorLancamento($lanc))]) ?></div>
                                </div>
                            </li>
                        <?php } ?>
                    </ul>
                    <div class="mt-2">
                        <?= component('button', ['label' => 'Abrir lançamentos pendentes', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('financeiro/lancamentos') . '?status=0']) ?>
                    </div>
                <?php } ?>
            </section>
        <?php } ?>

        <?php if ($verOs && $pi_serie !== []) { ?>
            <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-movimento" data-painel-movimento>
                <h2 id="titulo-movimento" class="text-heading-sm text-text">Movimento dos últimos 14 dias</h2>
                <figure class="mt-3">
                    <figcaption class="text-caption text-muted">OS abertas por dia</figcaption>
                    <?= componenteConteudo(new HtmlSeguro(Grafico_svg::colunas($pi_serie, [
                        'titulo' => 'OS abertas por dia',
                        'descricao' => 'Colunas com a quantidade de ordens de serviço abertas em cada um dos últimos 14 dias.',
                        'rotulos_x' => 7,
                    ]))) ?>
                </figure>
                <p class="mt-2 text-caption text-muted"><?= e($piNum($pi_movimento['os'])) ?> OS e <?= e($piNum($pi_movimento['vendas'])) ?> vendas registradas hoje.</p>
            </section>
        <?php } ?>

        <?php if ($pi_estoque !== null) { ?>
            <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-repor-estoque" data-painel-repor-estoque>
                <h2 id="titulo-repor-estoque" class="text-heading-sm text-text">Repor estoque</h2>
                <?php if (empty($pi_estoque['itens'])) { ?>
                    <?= component('empty-state', ['title' => 'Estoque em dia', 'message' => 'Nenhum produto abaixo do mínimo.', 'icon' => 'circle-check', 'class' => 'border-0']) ?>
                <?php } else { ?>
                    <ul class="mt-3 divide-y divide-border">
                        <?php foreach ($pi_estoque['itens'] as $p) {
                            $minimo = max(1, (int) $p->estoqueMinimo);
                            $pct = min(100, max(0, (int) round((int) $p->estoque * 100 / $minimo))); ?>
                            <li class="py-3">
                                <div class="font-medium text-text [overflow-wrap:anywhere]"><?= e($p->descricao) ?></div>
                                <div class="text-caption text-muted"><?= e($piNum($p->estoque)) ?> em estoque · mínimo <?= e($piNum($p->estoqueMinimo)) ?></div>
                                <progress class="mt-1 h-1.5 w-full" max="100" value="<?= e((string) $pct) ?>" aria-label="Estoque em relação ao mínimo"></progress>
                            </li>
                        <?php } ?>
                    </ul>
                    <?php if ((int) $pi_estoque['total'] > count($pi_estoque['itens'])) { ?>
                        <div class="mt-2">
                            <?= component('button', ['label' => 'Ver os ' . $piNum($pi_estoque['total']) . ' produtos abaixo do mínimo', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('produtos')]) ?>
                        </div>
                    <?php } ?>
                <?php } ?>
            </section>
        <?php } ?>

        <?php if ($pi_atalhos !== []) { ?>
            <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-atalhos" data-painel-atalhos>
                <h2 id="titulo-atalhos" class="text-heading-sm text-text">Atalhos</h2>
                <div class="mt-3 flex flex-wrap gap-2">
                    <?php foreach ($pi_atalhos as $atalho) { ?>
                        <?= component('button', ['label' => $atalho['label'], 'icon' => $atalho['icon'], 'variant' => 'outline', 'size' => 'sm', 'href' => $atalho['href']]) ?>
                    <?php } ?>
                </div>
            </section>
        <?php } ?>
    </div>
<?php } ?>
<?php if (($verOs && ($pi_status_pontos !== [] || $pi_serie !== []))) { ?>
    <?= js_lib('grafico-svg') ?>
<?php } ?>
