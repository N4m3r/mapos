<?php
/**
 * Painel inicial (#2847), com os componentes da v5.
 *
 * - Botão de olho no cabeçalho (#3022): oculta os valores em dinheiro
 *   (saldo, balanço, lançamentos), só neste navegador.
 * Uma ordem só, do que se usa primeiro para o que se consulta: atalhos e
 * indicadores (partes/painel-inicio), OS (aba "Precisa de você" e uma por
 * status) ao lado da situação das OS, agenda e movimento, cobrança, balanço do
 * ano, vendas e estoque. Nenhum número aparece em dois blocos. Cada bloco só
 * com a permissão do módulo.
 *
 * O módulo painel/painel carrega o Chart.js e o FullCalendar de
 * assets/vendor só quando a tela tem gráfico ou agenda.
 *
 * @var string              $hoje
 * @var array<string, bool> $pode
 * @var bool                 $instalador_no_servidor Pasta install/ ainda existe (aviso a quem tem cSistema)
 * @var list<string>         $avisos_sistema Migrations pendentes e .env com valores antigos (só para quem tem cSistema)
 * @var array|null           $avisoJanelaIbscbs Janela de opção IBS/CBS do Simples perto de abrir ou aberta (só para quem tem cNfe)
 */
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';

// Cor da bolinha de contagem de cada aba, na variante do status (facilita
// identificar o status pela cor). Classes com nome completo para o Tailwind
// enxergar; variantes azulescuro/roxo só existem com as cores de status novas.
$contagemAbaCor = [
    'success' => 'bg-success-soft text-success-ink',
    'warning' => 'bg-warning-soft text-warning-ink',
    'danger' => 'bg-danger-soft text-danger-ink',
    'info' => 'bg-info-soft text-info-ink',
    'progress' => 'bg-progress-soft text-progress-ink',
    'neutral' => 'bg-neutral-soft text-neutral-ink',
    'azulescuro' => 'bg-azulescuro-soft text-azulescuro-ink',
    'roxo' => 'bg-roxo-soft text-roxo-ink',
];
$classeAba = 'relative inline-flex items-center gap-2 whitespace-nowrap rounded-t-md px-3 py-2.5 text-body-md leading-tight font-medium text-muted hover:text-text aria-selected:font-semibold aria-selected:text-text after:absolute after:inset-x-2.5 after:bottom-0 after:h-0.5 after:rounded-full after:bg-transparent aria-selected:after:bg-primary focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring';
$contagemAbaClasse = static fn (string $variante): string => 'inline-flex min-w-5 items-center justify-center rounded-full px-1.5 text-xs font-semibold leading-5 tabular-nums ' . ($contagemAbaCor[$variante] ?? $contagemAbaCor['neutral']);

// Tendência do "Saldo do mês": só com a série do ano (balanço) e no ano atual.
$saldoTrend = null;
if ($pode['lancamentos'] && $pode['balanco'] && isset($balanco['saldo'], $mes, $ano) && (int) $ano === (int) date('Y') && (int) date('n') > 1) {
    $saldoTrend = tendenciaKpi($mes['saldo'], $balanco['saldo'][(int) date('n') - 2], true, 'vs. mês anterior');
}
require_once APPPATH . 'libraries/Grafico_svg.php';

$pi_os ??= [];
$pi_cobrar ??= [];
$pi_serie ??= [];
$pi_estoque ??= null;
$pi_vendas_mes ??= null;
$pi_movimento ??= ['os' => 0, 'vendas' => 0];
// Mesma linha nas duas listas de lançamentos (atrasados e a vencer).
$itemLancamento = static function (object $lanc, string $prazo, string $tom, $valor): void { ?>
    <li class="flex items-start justify-between gap-3 py-2.5">
        <div class="min-w-0">
            <div class="font-medium text-text [overflow-wrap:anywhere]"><?= e($lanc->descricao ?: ucfirst((string) $lanc->tipo)) ?></div>
            <div class="mt-1 flex flex-wrap items-center gap-2 text-caption text-muted">
                <?= component('pill-status', ['label' => $prazo, 'variant' => $tom, 'dot' => false]) ?>
                <?php if ((string) ($lanc->cliente_fornecedor ?? '') !== '') { ?><span class="[overflow-wrap:anywhere]"><?= e($lanc->cliente_fornecedor) ?></span><?php } ?>
            </div>
        </div>
        <div class="shrink-0 text-right tabular-nums text-text">
            <?= component('pill-status', ['label' => $lanc->tipo === 'receita' ? 'Receita' : 'Despesa', 'variant' => $lanc->tipo === 'receita' ? 'info' : 'neutral', 'dot' => false]) ?>
            <div class="mt-1"><?= component('valor-sensivel', ['value' => dinheiro($valor)]) ?></div>
        </div>
    </li>
<?php };

$osPendentes = ($os_status_ativo ?? 'pendentes') === 'pendentes';

$dadosDoModulo = [];
if ($pode['balanco']) {
    $dadosDoModulo['balanco'] = $balanco;
}
if ($pode['os']) {
    $dadosDoModulo['os'] = $os_grafico;
}
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('painel/painel') ?>>
    <header class="flex flex-wrap items-start justify-between gap-3">
        <?php
        $piHora = (int) date('H');
$piSaudacao = $piHora < 12 ? 'Bom dia' : ($piHora < 18 ? 'Boa tarde' : 'Boa noite');
?>
        <div class="flex items-center gap-3">
            <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-primary-tint text-body-md font-semibold text-text" aria-hidden="true"><?= e($pi_iniciais ?? '?') ?></span>
            <div>
                <h1 class="text-heading-sm font-semibold text-text"><?= e($piSaudacao . (($pi_nome ?? '') !== '' ? ', ' . $pi_nome : '')) ?></h1>
                <p class="text-caption text-muted"><?= e(ucfirst(painelDataPorExtenso($hoje))) ?> · o que precisa da sua atenção hoje, em uma tela só.</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <?php if (! empty($pi_nova_os)) { ?>
                <?= component('button', ['label' => 'Nova OS', 'icon' => 'plus', 'variant' => 'success', 'size' => 'sm', 'href' => site_url('os/adicionar')]) ?>
            <?php } elseif (! empty($pi_nova_venda)) { ?>
                <?= component('button', ['label' => 'Nova venda', 'icon' => 'plus', 'variant' => 'success', 'size' => 'sm', 'href' => site_url('vendas/adicionar')]) ?>
            <?php } ?>
            <?php if ($pode['os'] && ! empty($pi_central)) { ?>
                <?= component('button', ['label' => 'Central de atendimento', 'icon' => 'users', 'variant' => 'dark', 'size' => 'sm', 'href' => site_url('os/atribuir')]) ?>
            <?php } ?>
        </div>
        <?php if ($pode['lancamentos'] || $pode['balanco']) { ?>
            <?php // Os dois botões se alternam por CSS (html[data-valores]); o módulo só troca o atributo e guarda a escolha no navegador.?>
            <div>
                <?= component('button', ['label' => 'Ocultar valores', 'icon' => 'eye-off', 'variant' => 'ghost', 'class' => 'painel-valores-ocultar', 'attrs' => ['data-valores-alternar' => true]]) ?>
                <?= component('button', ['label' => 'Mostrar valores', 'icon' => 'eye', 'variant' => 'ghost', 'class' => 'painel-valores-mostrar', 'attrs' => ['data-valores-alternar' => true]]) ?>
            </div>
        <?php } ?>
    </header>

    <?php foreach ($avisos_sistema ?? [] as $aviso) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => $aviso]) ?>
    <?php } ?>

    <?php if (! empty($avisoJanelaIbscbs)) { ?>
        <?php $janela = $avisoJanelaIbscbs; ?>
        <?= component('alert', ['variant' => 'warning', 'message' => [
    $janela['rotulo'] . ': ' . ($janela['aberta'] ? 'aberta até ' . date('d/m/Y', strtotime($janela['fim'])) : 'abre em ' . date('d/m/Y', strtotime($janela['inicio']))) . '. ',
    component('link', ['label' => 'Ver em Configurações Fiscais', 'href' => site_url('nfe/configuracoes')]),
]]) ?>
    <?php } ?>

    <?php if (! empty($instalador_no_servidor)) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => 'A pasta install ainda está no servidor. Ela já não funciona, mas apague-a do servidor para não deixar arquivos desnecessários expostos.']) ?>
    <?php } ?>

    <?php $this->load->view('mapos/partes/painel-inicio', ['saldoTrend' => $saldoTrend]); ?>

    <?php if ($pode['os']) { ?>
        <div class="grid items-start gap-4 xl:grid-cols-3">
            <div class="min-w-0 xl:col-span-2">
            <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-lista-os">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="titulo-lista-os" class="text-heading-sm text-text">Ordens de serviço</h2>
                    <?= component('button', ['label' => 'Ver todas', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os')]) ?>
                </div>
                <div role="tablist" aria-label="Status das ordens de serviço" data-painel-abas="os" data-painel-url="<?= e(site_url('mapos/painelOs')) ?>" class="relative mt-3 flex gap-1 overflow-x-auto shadow-[inset_0_-1px_0_var(--color-border)] [scrollbar-width:none]">
                    <button type="button" role="tab" id="aba-os-pendentes" aria-selected="<?= $osPendentes ? 'true' : 'false' ?>" aria-controls="painel-lista-os" tabindex="<?= $osPendentes ? '0' : '-1' ?>" data-painel-aba data-status="pendentes" class="<?= e($classeAba) ?>">
                        Precisa de você<span class="<?= e($contagemAbaClasse('neutral')) ?>"><?= e((string) count($pi_os)) ?></span>
                    </button>
                    <?php foreach (painelStatusAbas(painelAbasStatus(PAINEL_OS_ABAS), $os_abas_contagem, $os_status_ativo) as $aba) { ?>
                        <button type="button" role="tab" id="aba-os-<?= e(md5($aba['status'])) ?>" aria-selected="<?= $aba['active'] ? 'true' : 'false' ?>" aria-controls="painel-lista-os" tabindex="<?= $aba['active'] ? '0' : '-1' ?>" data-painel-aba data-status="<?= e($aba['status']) ?>" class="<?= e($classeAba) ?>">
                            <?= e($aba['status']) ?><span class="<?= e($contagemAbaClasse($aba['variante'])) ?>" data-painel-aba-contagem="<?= e($aba['status']) ?>"><?= e((string) $aba['count']) ?></span>
                        </button>
                    <?php } ?>
                </div>
                <div id="painel-lista-os" role="tabpanel" aria-label="Lista de ordens de serviço" aria-live="polite" class="mt-3 min-h-40" data-painel-lista="os">
                    <?php if ($osPendentes) {
                        $this->load->view('mapos/partes/painel-os-precisa', ['pi_os' => $pi_os]);
                    } else {
                        $this->load->view('mapos/partes/painel-os', ['os_lista' => $os_lista, 'hoje' => $hoje, 'acoes_os' => $acoes_os]);
                    } ?>
                </div>
            </section>
            </div>
            <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-os-status">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="titulo-os-status" class="text-heading-sm text-text">Situação das OS</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <?php // Mês atual ⇄ mês passado (#3037): troca a série do gráfico (mapos/painelGraficoOs).?>
                        <div class="inline-flex rounded-md border border-border p-0.5" role="group" aria-label="Período da situação das OS" data-grafico-mes data-grafico-mes-url="<?= e(site_url('mapos/painelGraficoOs')) ?>">
                            <button type="button" data-grafico-mes-opcao="todas" aria-pressed="<?= ($os_mes ?? 'atual') === 'todas' ? 'true' : 'false' ?>" class="rounded px-2.5 py-1 text-caption font-medium text-muted hover:text-text aria-pressed:bg-surface-subtle aria-pressed:font-semibold aria-pressed:text-text focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring">Todas</button>
                            <button type="button" data-grafico-mes-opcao="atual" aria-pressed="<?= ($os_mes ?? 'atual') === 'atual' ? 'true' : 'false' ?>" class="rounded px-2.5 py-1 text-caption font-medium text-muted hover:text-text aria-pressed:bg-surface-subtle aria-pressed:font-semibold aria-pressed:text-text focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring">Mês atual</button>
                            <button type="button" data-grafico-mes-opcao="passado" aria-pressed="<?= ($os_mes ?? 'atual') === 'passado' ? 'true' : 'false' ?>" class="rounded px-2.5 py-1 text-caption font-medium text-muted hover:text-text aria-pressed:bg-surface-subtle aria-pressed:font-semibold aria-pressed:text-text focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring">Mês passado</button>
                        </div>
                        <?php // Qtd. ⇄ R$ (#3037): quantidade ou valor; em R$ o botão de ocultar valores desabilita o modo (painel/painel.js).?>
                        <div class="inline-flex rounded-md border border-border p-0.5" role="group" aria-label="Medida do gráfico de OS" data-grafico-toggle="os">
                            <button type="button" data-grafico-modo="qtd" aria-pressed="true" class="rounded px-2.5 py-1 text-caption font-medium text-muted hover:text-text aria-pressed:bg-surface-subtle aria-pressed:font-semibold aria-pressed:text-text focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring">Qtd.</button>
                            <button type="button" data-grafico-modo="valor" aria-pressed="false" class="rounded px-2.5 py-1 text-caption font-medium text-muted hover:text-text aria-pressed:bg-surface-subtle aria-pressed:font-semibold aria-pressed:text-text focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring disabled:pointer-events-none disabled:opacity-40">R$</button>
                        </div>
                    </div>
                </div>
                <div class="relative mx-auto mt-4 aspect-square max-w-52" data-grafico-os-area>
                    <canvas data-grafico="os" role="img" aria-label="Gráfico de OS por status"></canvas>
                    <p data-grafico-os-vazio hidden class="absolute inset-0 flex items-center justify-center text-center text-caption text-muted">Nenhuma OS neste mês.</p>
                </div>
                <div class="mt-4" data-grafico-os-tabela>
                    <?php $this->load->view('mapos/partes/painel-os-tabela', ['os_grafico' => $os_grafico]); ?>
                </div>
            </section>
        </div>

        <div class="grid items-start gap-4 xl:grid-cols-3">
            <section class="<?= e($caixa) ?> min-w-0 xl:col-span-2" aria-labelledby="titulo-agenda">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 id="titulo-agenda" class="text-heading-sm text-text">Agenda de entregas</h2>
                        <p class="text-caption text-muted">OS pela data final. Clique numa OS para ver os detalhes.</p>
                    </div>
                    <div class="sm:w-56">
                        <?= component('select', [
                    'name' => 'status',
                    'id' => 'agenda-status',
                    'label' => 'Status',
                    'placeholder' => 'Todos os status',
                    'options' => array_combine(array_keys(OS_STATUS_VARIANTES), array_keys(OS_STATUS_VARIANTES)),
                    'attrs' => ['data-agenda-status' => true],
                ]) ?>
                    </div>
                </div>
                <div class="painel-agenda mt-4 min-h-96" data-agenda="<?= e(site_url('mapos/calendario')) ?>" aria-live="polite">
                    <p class="text-caption text-muted" data-agenda-carregando>Carregando a agenda…</p>
                </div>
            </section>

            <?php if ($pi_serie !== []) { ?>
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
                    <p class="mt-2 text-caption text-muted"><?= e(Painel_inicio::numero($pi_movimento['os'])) ?> OS e <?= e(Painel_inicio::numero($pi_movimento['vendas'])) ?> vendas registradas hoje.</p>
                </section>
                <?= js_lib('grafico-svg') ?>
            <?php } ?>
        </div>
    <?php } ?>

    <?php if ($pode['lancamentos']) { ?>
        <div class="grid items-start gap-4 xl:grid-cols-2">
            <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-cobranca-atrasada" data-painel-cobranca>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="titulo-cobranca-atrasada" class="text-heading-sm text-text">Cobrança atrasada</h2>
                    <?= component('button', ['label' => 'Ver pendentes', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('financeiro/lancamentos') . '?status=0']) ?>
                </div>
                <?php if ($pi_cobrar === []) { ?>
                    <?= component('empty-state', ['title' => 'Nada vencido', 'message' => 'Nenhum lançamento em atraso.', 'icon' => 'circle-check', 'class' => 'border-0']) ?>
                <?php } else { ?>
                    <ul class="mt-3 divide-y divide-border">
                        <?php foreach ($pi_cobrar as $lanc) {
                            [$prazo] = Painel_inicio::prazo($lanc->data_vencimento);
                            $itemLancamento($lanc, $prazo, 'warning', Painel_inicio::valorLancamento($lanc));
                        } ?>
                    </ul>
                <?php } ?>
            </section>

            <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-lista-lancamentos">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="titulo-lista-lancamentos" class="text-heading-sm text-text">Lançamentos a vencer</h2>
                    <?= component('button', ['label' => 'Ver todos', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('financeiro/lancamentos') . listagemQuery(['periodo' => 'ano', 'status' => 'pendente'])]) ?>
                </div>
                <?php if ($lancamentos_lista === []) { ?>
                    <?= component('empty-state', ['title' => 'Nenhum lançamento a vencer', 'message' => 'Receitas a receber e despesas a pagar aparecem aqui.', 'icon' => 'circle-dollar-sign', 'class' => 'border-0']) ?>
                <?php } else { ?>
                    <ul class="mt-3 divide-y divide-border">
                        <?php foreach ($lancamentos_lista as $lanc) {
                            $vencido = substr((string) $lanc->data_vencimento, 0, 10) < $hoje;
                            $itemLancamento($lanc, ($vencido ? 'Vencido · ' : 'Vence ') . dataBr($lanc->data_vencimento), $vencido ? 'warning' : 'neutral', $lanc->liquido);
                        } ?>
                    </ul>
                <?php } ?>
            </section>
        </div>
    <?php } ?>

    <?php if ($pode['balanco']) { ?>
        <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-balanco">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="titulo-balanco" class="text-heading-sm text-text"><?= e('Balanço de ' . $ano) ?></h2>
                    <p class="text-caption text-muted">Receitas e despesas pagas, pelo mês do pagamento.</p>
                </div>
                <form method="get" action="<?= e(site_url('mapos')) ?>" class="flex items-end gap-2">
                    <div class="w-32">
                        <?= component('select', [
                    'name' => 'ano',
                    'id' => 'balanco-ano',
                    'label' => 'Ano',
                    'options' => array_combine(array_map('strval', $anos), array_map('strval', $anos)),
                    'selected' => (string) $ano,
                ]) ?>
                    </div>
                    <?= component('button', ['label' => 'Ver', 'variant' => 'outline', 'type' => 'submit']) ?>
                </form>
            </div>
            <?php if (array_sum($balanco['receitas']) + array_sum($balanco['despesas']) == 0) { ?>
                <?= component('empty-state', ['title' => 'Nada pago em ' . $ano, 'message' => 'Os lançamentos pagos do ano aparecem aqui, mês a mês.', 'icon' => 'chart-column', 'class' => 'border-0']) ?>
            <?php } else { ?>
                <div class="relative mt-4 h-72" data-valor-grafico>
                    <canvas data-grafico="balanco" role="img" aria-label="<?= e('Gráfico do balanço de ' . $ano) ?>"></canvas>
                </div>
                <p class="painel-valores-aviso mt-4 h-72 items-center justify-center text-caption text-muted">Valores ocultos.</p>
                <details class="mt-4" data-painel-balanco-tabela>
                    <summary class="cursor-pointer text-caption text-muted hover:text-text">Ver como tabela</summary>
                    <div class="mt-2 overflow-x-auto"><table class="w-full text-caption">
                        <caption class="sr-only"><?= e('Balanço de ' . $ano) ?></caption>
                        <thead><tr class="text-left text-muted"><th scope="col" class="py-1 pr-2 font-medium">Mês</th><th scope="col" class="px-2 py-1 text-right font-medium">Receitas</th><th scope="col" class="px-2 py-1 text-right font-medium">Despesas</th><th scope="col" class="py-1 pl-2 text-right font-medium">Saldo</th></tr></thead>
                        <tbody>
                            <?php foreach ($balanco['meses'] as $i => $mesNome) { ?>
                                <tr class="border-t border-border"><td class="py-1 pr-2 text-text"><?= e($mesNome) ?></td><td class="px-2 py-1 text-right tabular-nums text-text"><?= component('valor-sensivel', ['value' => dinheiro($balanco['receitas'][$i])]) ?></td><td class="px-2 py-1 text-right tabular-nums text-text"><?= component('valor-sensivel', ['value' => dinheiro($balanco['despesas'][$i])]) ?></td><td class="py-1 pl-2 text-right tabular-nums text-text"><?= component('valor-sensivel', ['value' => dinheiro($balanco['saldo'][$i])]) ?></td></tr>
                            <?php } ?>
                        </tbody>
                    </table></div>
                </details>
            <?php } ?>
        </section>
    <?php } ?>

    <div class="grid items-start gap-4 xl:grid-cols-2">
        <?php if ($pode['vendas']) { ?>
            <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-lista-vendas">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="titulo-lista-vendas" class="text-heading-sm text-text">Vendas</h2>
                    <?= component('button', ['label' => 'Ver todas', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('vendas')]) ?>
                </div>
                <?php if ($pi_vendas_mes !== null) { ?>
                    <p class="text-caption text-muted"><?= e(Painel_inicio::numero($pi_vendas_mes['quantidade']) . ' vendas no mês · ') ?><?= component('valor-sensivel', ['value' => Painel_inicio::moeda($pi_vendas_mes['total'])]) ?></p>
                <?php } ?>
                <div role="tablist" aria-label="Status das vendas" data-painel-abas="vendas" data-painel-url="<?= e(site_url('mapos/painelVendas')) ?>" class="relative mt-3 flex gap-1 overflow-x-auto shadow-[inset_0_-1px_0_var(--color-border)] [scrollbar-width:none]">
                    <?php foreach (painelStatusAbas(painelAbasStatus(PAINEL_VENDAS_ABAS), $vendas_por_status, $vendas_status_ativo) as $aba) { ?>
                        <button type="button" role="tab" id="aba-vendas-<?= e(md5($aba['status'])) ?>" aria-selected="<?= $aba['active'] ? 'true' : 'false' ?>" aria-controls="painel-lista-vendas" tabindex="<?= $aba['active'] ? '0' : '-1' ?>" data-painel-aba data-status="<?= e($aba['status']) ?>" class="<?= e($classeAba) ?>">
                            <?= e($aba['status']) ?><span class="<?= e($contagemAbaClasse($aba['variante'])) ?>"><?= e((string) $aba['count']) ?></span>
                        </button>
                    <?php } ?>
                </div>
                <div id="painel-lista-vendas" role="tabpanel" aria-label="Lista de vendas" aria-live="polite" class="mt-3 min-h-40" data-painel-lista="vendas">
                    <?php $this->load->view('mapos/partes/painel-vendas', ['vendas_lista' => $vendas_lista, 'acoes_vendas' => $acoes_vendas]); ?>
                </div>
            </section>
        <?php } ?>

        <?php if ($pode['produtos']) { ?>
            <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-lista-estoque" data-painel-repor-estoque>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="titulo-lista-estoque" class="text-heading-sm text-text">Repor estoque</h2>
                    <?= component('button', ['label' => 'Ver todos', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('produtos') . listagemQuery(['estoque' => 'baixo'])]) ?>
                </div>
                <div class="mt-3">
                    <?= component('data-table', [
                'caption' => 'Produtos no estoque mínimo ou abaixo',
                'dense' => true,
                'rows' => $estoque_lista,
                'columns' => [
                    ['label' => 'Produto', 'class' => 'min-w-40 [overflow-wrap:anywhere]', 'render' => fn ($p) => component('link', ['label' => (string) $p->descricao, 'href' => site_url('produtos/visualizar/' . (int) $p->idProdutos)])],
                    ['label' => 'Estoque', 'align' => 'right', 'nowrap' => true, 'render' => fn ($p) => (string) (int) $p->estoque],
                    ['label' => 'Mínimo', 'align' => 'right', 'nowrap' => true, 'render' => fn ($p) => (string) (int) $p->estoqueMinimo],
                    ['label' => 'Situação', 'nowrap' => true, 'render' => fn ($p) => component('pill-status', (int) $p->estoque <= 0 ? ['label' => 'Sem estoque', 'variant' => 'warning'] : ['label' => 'Baixo', 'variant' => 'warning'])],
                ],
                'empty' => component('empty-state', ['title' => 'Nenhum produto com estoque baixo', 'message' => 'Produtos no estoque mínimo ou abaixo aparecem aqui.', 'icon' => 'package', 'class' => 'border-0']),
            ]) ?>
                </div>
                <?php if ($pi_estoque !== null && (int) $pi_estoque['total'] > count($estoque_lista)) { ?>
                    <?= component('button', ['label' => 'Ver os ' . Painel_inicio::numero($pi_estoque['total']) . ' produtos abaixo do mínimo', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('produtos') . listagemQuery(['estoque' => 'baixo'])]) ?>
                <?php } ?>
            </section>
        <?php } ?>
    </div>

    <?php if ($pode === array_fill_keys(array_keys($pode), false)) { ?>
        <?= component('empty-state', ['title' => 'Bem-vindo ao Map-OS', 'message' => 'Seu usuário ainda não tem permissão para ver os módulos do painel. Fale com o administrador.', 'icon' => 'house']) ?>
    <?php } ?>
</div>

<?php if ($dadosDoModulo !== []) { ?>
    <?= page_data('painel-dados', $dadosDoModulo) ?>
<?php } ?>

<?php if ($pode['os']) { ?>
    <?= component('modal', [
'id' => 'agenda-os',
'title' => 'OS',
'size' => 'md',
// Marcação estática; os dados entram por textContent (módulo
// painel/painel). Um pill-status por status, escondidos: o módulo
// mostra o da OS clicada.
'body' => [
    new HtmlSeguro('<div class="flex flex-col gap-3"><div>'),
    array_map(static fn ($status) => component('pill-status', osStatusPill($status) + ['attrs' => ['data-agenda-pill' => $status, 'hidden' => true]]), array_keys(OS_STATUS_VARIANTES)),
    new HtmlSeguro('</div>'
    . '<dl class="grid gap-3 sm:grid-cols-2">'
    . '<div class="sm:col-span-2"><dt class="text-caption text-muted">Cliente</dt><dd class="text-body-md [overflow-wrap:anywhere] text-text" data-agenda-campo="cliente"></dd></div>'
    . '<div><dt class="text-caption text-muted">Entrada</dt><dd class="text-body-md tabular-nums text-text" data-agenda-campo="dataInicial"></dd></div>'
    . '<div><dt class="text-caption text-muted">Entrega</dt><dd class="text-body-md tabular-nums text-text" data-agenda-campo="dataFinal"></dd></div>'
    . '<div class="sm:col-span-2"><dt class="text-caption text-muted">Equipamento</dt><dd class="text-body-md [overflow-wrap:anywhere] text-text" data-agenda-campo="equipamento"></dd></div>'
    . '<div><dt class="text-caption text-muted">Total</dt><dd class="text-body-md tabular-nums text-text" data-agenda-campo="total"></dd></div>'
    . '<div><dt class="text-caption text-muted">Faturada</dt><dd class="text-body-md text-text" data-agenda-campo="faturado"></dd></div>'
    . '</dl></div>'),
],
'footer' => [
    component('button', ['label' => 'Fechar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
    component('button', ['label' => 'Editar OS', 'icon' => 'pencil', 'variant' => 'outline', 'href' => site_url('os'), 'attrs' => ['data-agenda-link' => 'urlEditar', 'hidden' => true]]),
    component('button', ['label' => 'Ver OS', 'icon' => 'eye', 'variant' => 'outline', 'href' => site_url('os'), 'attrs' => ['data-agenda-link' => 'url']]),
],
    ]) ?>
<?php } ?>
