<?php
/**
 * Relatório de OS realizadas: diário, semanal ou mensal, com painel do
 * período (gráficos SVG de Grafico_svg), totais por técnico e, por OS, os
 * atendimentos e as fotos. Os filtros são um GET; ao imprimir, só o conteúdo
 * do relatório fica (print:hidden nos controles).
 *
 * Os gráficos SVG têm a própria paleta fixa e ficam em cartões claros, nos
 * dois modos de cor; o tooltip vem de assets/js/grafico-svg.js (sem dependências).
 *
 * @var array  $periodo    Relatorio_os_model::periodo()
 * @var array  $relatorio  totais, tecnicos, os
 * @var array  $filtro     tipo, data, usuario_id, cliente_id, status
 * @var array  $fotosPeriodo
 * @var string $fotosModo  12 | todas | 0
 * @var array  $dashboard
 */
$fmtNum = static fn ($v, int $d = 0) => number_format((float) $v, $d, ',', '.');
$fmtDataHora = static fn ($d) => ! empty($d) ? date('d/m/Y H:i', strtotime((string) $d)) : '—';
$tiposRotulo = ['diario' => 'Dia', 'semanal' => 'Semana', 'mensal' => 'Mês'];

$usuarioNome = 'Todos';
foreach ($usuarios as $u) {
    if ((int) $filtro['usuario_id'] === (int) $u->idUsuarios) {
        $usuarioNome = $u->nome;
    }
}
$clienteNome = 'Todos';
foreach ($clientes as $c) {
    if ((int) $filtro['cliente_id'] === (int) $c->idClientes) {
        $clienteNome = $c->nomeCliente;
    }
}
$statusNome = $filtro['status'] ?? 'Todos';

$base = [
    'tipo' => $filtro['tipo'],
    'data' => $filtro['data'],
    'usuario_id' => $filtro['usuario_id'],
    'cliente_id' => $filtro['cliente_id'],
    'status' => $filtro['status'],
    'fotos' => $fotosModo !== '12' ? $fotosModo : null,
];
$link = static function (array $over = []) use ($base) {
    $q = array_filter(array_merge($base, $over), static fn ($v) => $v !== null && $v !== '');

    return site_url('relatorioos') . ($q ? '?' . http_build_query($q) : '');
};
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6 print:border-0 print:p-0';
$fotosPorOs = [];
foreach ($fotosPeriodo as $fp) {
    $fotosPorOs[(int) $fp['idOs']] = $fp;
}
$dashboard = $dashboard ?? [];
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('relatorioos/relatorio') ?>>
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="font-display text-heading-xl text-text">Relatório de OS realizadas</h1>
            <p class="text-caption text-muted"><?= e($periodo['rotulo']) ?></p>
            <p class="hidden text-caption text-muted print:block">
                Técnico: <?= e($usuarioNome) ?> | Cliente: <?= e($clienteNome) ?> | Status: <?= e($statusNome) ?> | Período: <?= e($tiposRotulo[$periodo['tipo']] ?? '') ?>
            </p>
        </div>
        <?= component('button', ['label' => 'Imprimir', 'icon' => 'printer', 'variant' => 'outline', 'class' => 'print:hidden', 'attrs' => ['data-acao' => 'imprimir']]) ?>
    </header>

    <form action="<?= e(site_url('relatorioos')) ?>" method="get" role="search" aria-label="Filtrar o relatório" class="flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 print:hidden">
        <input type="hidden" name="tipo" value="<?= e($filtro['tipo']) ?>">
        <div class="flex flex-wrap items-center gap-2">
            <?php foreach ($tiposRotulo as $chave => $rotulo) { ?>
                <?= component('button', ['label' => $rotulo, 'variant' => $filtro['tipo'] === $chave ? 'primary' : 'outline', 'size' => 'sm', 'href' => $link(['tipo' => $chave]), 'attrs' => $filtro['tipo'] === $chave ? ['aria-current' => 'true'] : []]) ?>
            <?php } ?>
            <span class="ml-auto flex gap-1">
                <?= component('button', ['label' => 'Período anterior', 'icon' => 'chevron-left', 'icon_only' => true, 'variant' => 'outline', 'size' => 'sm', 'href' => $link(['data' => $periodo['anterior']])]) ?>
                <?= component('button', ['label' => 'Próximo período', 'icon' => 'chevron-right', 'icon_only' => true, 'variant' => 'outline', 'size' => 'sm', 'href' => $link(['data' => $periodo['proximo']])]) ?>
            </span>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            <?= component('input', ['name' => 'data', 'label' => 'Data de referência', 'type' => 'date', 'value' => $filtro['data']]) ?>
            <?= component('select', ['name' => 'usuario_id', 'label' => 'Técnico', 'placeholder' => 'Todos', 'options' => array_column(array_map(static fn ($u) => [(string) (int) $u->idUsuarios, (string) $u->nome], $usuarios), 1, 0), 'selected' => $filtro['usuario_id'] ? (string) $filtro['usuario_id'] : null]) ?>
            <?= component('select', ['name' => 'cliente_id', 'label' => 'Cliente', 'placeholder' => 'Todos', 'options' => array_column(array_map(static fn ($c) => [(string) (int) $c->idClientes, (string) $c->nomeCliente], $clientes), 1, 0), 'selected' => $filtro['cliente_id'] ? (string) $filtro['cliente_id'] : null]) ?>
            <?= component('select', ['name' => 'status', 'label' => 'Status da OS', 'placeholder' => 'Todos', 'options' => array_combine($statusLista, $statusLista) ?: [], 'selected' => $filtro['status'] ?? null]) ?>
            <?= component('select', ['name' => 'fotos', 'label' => 'Fotos', 'options' => ['12' => 'até 12 por OS', 'todas' => 'todas', '0' => 'não mostrar'], 'selected' => $fotosModo]) ?>
        </div>
        <div class="flex gap-2">
            <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'type' => 'submit']) ?>
            <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url('relatorioos')]) ?>
        </div>
    </form>

    <?php if (! empty($dashboard) && ! empty($dashboard['kpis'])) {
        require_once APPPATH . 'libraries/Grafico_svg.php';
        $gn = static fn ($v, $d = 0) => Grafico_svg::num($v, $d);
        $dk = $dashboard['kpis'];
        $dka = $dashboard['kpis_anterior'] ?? [];
        $vsRotulo = ['diario' => 'dia anterior', 'semanal' => 'semana anterior', 'mensal' => 'mês anterior'][$periodo['tipo'] ?? ''] ?? 'período anterior';
        $igualA = (($periodo['tipo'] ?? '') === 'semanal' ? 'igual à ' : 'igual ao ') . $vsRotulo;
        $tiles = [
            ['os_atendidas', 'OS atendidas', 0, false, 'file-text'], ['atendimentos', 'Atendimentos', 0, false, 'wrench'], ['concluidos', 'Concluídos', 0, false, 'circle-check'],
            ['horas', 'Horas', 1, false, 'history'], ['fotos', 'Fotos', 0, false, 'camera'], ['finalizadas', 'Finalizadas', 0, false, 'check'],
            ['nao_realizadas', 'Não realizadas', 0, true, 'triangle-alert'], ['tecnicos', 'Técnicos', 0, false, 'users'],
        ];
        $delta = static function (string $k, int $dec, bool $ruim) use ($dk, $dka, $vsRotulo, $igualA, $gn): string {
            if (! isset($dka[$k])) {
                return '→ sem comparação';
            }
            $d = round((float) ($dk[$k] ?? 0) - (float) $dka[$k], $dec);
            if ($d == 0) {
                return '→ ' . $igualA;
            }

            return ($d > 0 ? '▲ +' : '▼ −') . $gn(abs($d), $dec) . ' vs ' . $vsRotulo;
        };

        $porDia = $dashboard['por_dia'] ?? [];
        $diasSemana = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
        $pontosDia = [];
        foreach ($porDia as $d) {
            $ts = strtotime($d['dia']);
            $rotDia = ($periodo['tipo'] ?? '') === 'mensal' ? date('d', $ts) : $diasSemana[(int) date('w', $ts)] . ' ' . date('d', $ts);
            $pontosDia[] = [
                'rotulo' => $rotDia, 'valor' => (int) $d['atendimentos'],
                'dica' => date('d/m/Y', $ts) . "\n" . $gn($d['atendimentos']) . ' atendimentos' . "\n" . $gn($d['concluidos']) . ' concluídos · ' . $gn($d['horas'], 1) . ' h · ' . $gn($d['fotos']) . ' fotos',
            ];
        }
        $statusOs = $dashboard['status_os'] ?? [];
        $pontosStatus = [];
        foreach ($statusOs as $so) {
            $pontosStatus[] = ['rotulo' => (string) $so['status'], 'valor' => (int) $so['total'], 'cor' => '#2a78d6', 'dica' => $so['status'] . "\n" . $gn($so['total']) . ' OS'];
        }
        $pontosHoras = [];
        foreach ($dashboard['horas_tecnico'] ?? [] as $ht) {
            $pontosHoras[] = ['rotulo' => $ht['nome'], 'valor' => (float) $ht['horas'], 'dica' => $ht['nome'] . "\n" . $gn($ht['horas'], 1) . ' h em atendimento' . "\n" . $gn($ht['atendimentos']) . ' atendimentos'];
        }
        $figura = 'overflow-x-auto rounded-xl border border-border bg-[#fcfcfb] p-4 text-[#0b0b0b] break-inside-avoid';
        ?>
        <section class="flex flex-col gap-4" aria-labelledby="pn-titulo">
            <h2 id="pn-titulo" class="text-heading-sm text-text">Painel do período</h2>
            <div class="grid grid-cols-[minmax(0,1fr)] gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <?php foreach ($tiles as [$k, $rot, $dec, $ruim, $icone]) { ?>
                    <?= component('kpi-card', ['label' => $rot, 'value' => $gn($dk[$k] ?? 0, $dec), 'icon' => $icone, 'accent' => $ruim ? 'warning' : 'neutral', 'caption' => $delta($k, $dec, $ruim)]) ?>
                <?php } ?>
            </div>

            <div class="grid gap-4 lg:grid-cols-2">
                <figure class="<?= e($figura) ?> lg:col-span-2">
                    <figcaption class="mb-2 text-label-md">Atendimentos por dia</figcaption>
                    <?= componenteConteudo(new HtmlSeguro(Grafico_svg::colunas($pontosDia, ['titulo' => 'Atendimentos por dia', 'descricao' => 'Colunas com o número de atendimentos em cada dia do período.']))) ?>
                    <details class="mt-2 print:hidden">
                        <summary class="cursor-pointer text-caption">Ver como tabela</summary>
                        <div class="mt-2"><?= component('data-table', ['dense' => true, 'rows' => $porDia, 'caption' => 'Atendimentos por dia', 'columns' => [
                            ['label' => 'Dia', 'render' => static fn ($d) => date('d/m/Y', strtotime($d['dia']))],
                            ['label' => 'Atendimentos', 'align' => 'right', 'render' => static fn ($d) => $gn($d['atendimentos'])],
                            ['label' => 'Concluídos', 'align' => 'right', 'render' => static fn ($d) => $gn($d['concluidos'])],
                            ['label' => 'Horas', 'align' => 'right', 'render' => static fn ($d) => $gn($d['horas'], 1)],
                            ['label' => 'Fotos', 'align' => 'right', 'render' => static fn ($d) => $gn($d['fotos'])],
                        ]]) ?></div>
                    </details>
                </figure>

                <?php if (! empty($pontosStatus)) { ?>
                    <figure class="<?= e($figura) ?>">
                        <figcaption class="mb-2 text-label-md">OS por status atual</figcaption>
                        <?= componenteConteudo(new HtmlSeguro(Grafico_svg::barrasHorizontais($pontosStatus, ['titulo' => 'OS por status atual', 'descricao' => 'Barras horizontais com a quantidade de OS atendidas no período em cada status atual.']))) ?>
                        <details class="mt-2 print:hidden">
                            <summary class="cursor-pointer text-caption">Ver como tabela</summary>
                            <div class="mt-2"><?= component('data-table', ['dense' => true, 'rows' => $statusOs, 'caption' => 'OS por status', 'columns' => [
                                ['label' => 'Status', 'render' => static fn ($s) => (string) $s['status']],
                                ['label' => 'OS', 'align' => 'right', 'render' => static fn ($s) => $gn($s['total'])],
                            ]]) ?></div>
                        </details>
                    </figure>
                <?php } ?>

                <?php if (! empty($pontosHoras)) { ?>
                    <figure class="<?= e($figura) ?>">
                        <figcaption class="mb-2 text-label-md">Horas em atendimento por técnico</figcaption>
                        <?= componenteConteudo(new HtmlSeguro(Grafico_svg::barrasHorizontais($pontosHoras, ['titulo' => 'Horas em atendimento por técnico', 'descricao' => 'Barras horizontais com as horas em atendimento de cada técnico no período.', 'decimais' => 1, 'sufixo' => ' h']))) ?>
                        <details class="mt-2 print:hidden">
                            <summary class="cursor-pointer text-caption">Ver como tabela</summary>
                            <div class="mt-2"><?= component('data-table', ['dense' => true, 'rows' => $dashboard['horas_tecnico'], 'caption' => 'Horas por técnico', 'columns' => [
                                ['label' => 'Técnico', 'render' => static fn ($h) => (string) $h['nome']],
                                ['label' => 'Horas', 'align' => 'right', 'render' => static fn ($h) => $gn($h['horas'], 1)],
                                ['label' => 'Atendimentos', 'align' => 'right', 'render' => static fn ($h) => $gn($h['atendimentos'])],
                            ]]) ?></div>
                        </details>
                    </figure>
                <?php } ?>
            </div>
        </section>
        <script src="<?= e(assetUrl('assets/js/grafico-svg.js')) ?>"></script>
    <?php } ?>

    <?php if (! empty($relatorio['tecnicos'])) { ?>
        <section class="flex flex-col gap-2" aria-labelledby="titulo-por-tecnico">
            <h2 id="titulo-por-tecnico" class="text-heading-sm text-text">Por técnico</h2>
            <?= component('data-table', ['caption' => 'Atendimentos por técnico', 'rows' => $relatorio['tecnicos'], 'columns' => [
                ['label' => 'Técnico', 'render' => static fn ($t) => (string) $t['nome']],
                ['label' => 'Atendimentos', 'align' => 'right', 'render' => static fn ($t) => $fmtNum($t['atendimentos'])],
                ['label' => 'Horas', 'align' => 'right', 'render' => static fn ($t) => $fmtNum($t['horas'], 1)],
            ]]) ?>
        </section>
    <?php } ?>

    <?php if (empty($relatorio['os'])) { ?>
        <?= component('empty-state', ['title' => 'Nenhuma OS atendida neste período', 'message' => 'Escolha outro período ou ajuste os filtros.', 'icon' => 'search-x']) ?>
    <?php } ?>

    <?php foreach ($relatorio['os'] as $os) { ?>
        <?php $fg = $fotosPorOs[(int) $os['idOs']] ?? null; ?>
        <section class="<?= e($caixa) ?> flex flex-col gap-3 break-inside-avoid" aria-labelledby="<?= e('os-' . (int) $os['idOs']) ?>">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                    <h2 id="<?= e('os-' . (int) $os['idOs']) ?>" class="text-heading-sm text-text">
                        <?= component('link', ['label' => 'OS #' . (int) $os['idOs'], 'href' => site_url('os/visualizar/' . (int) $os['idOs'])]) ?>
                        <span class="text-caption font-normal text-muted"><?= e($os['cliente']) ?></span>
                    </h2>
                    <?php if (trim((string) ($os['descricao'] ?? '')) !== '') { ?><p class="text-caption text-muted [overflow-wrap:anywhere]"><?= e($os['descricao']) ?></p><?php } ?>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <?= component('pill-status', osStatusPillOs((string) $os['status'])) ?>
                    <?php if (! empty($os['concluida'])) { ?><?= component('pill-status', ['label' => 'Concluída', 'variant' => 'success']) ?><?php } ?>
                    <?php if (! empty($os['finalizada'])) { ?><?= component('pill-status', ['label' => 'Finalizada', 'variant' => 'azulescuro']) ?><?php } ?>
                </div>
            </div>

            <p class="flex flex-wrap gap-x-4 text-caption text-muted">
                <span>Atendimentos: <strong class="text-text"><?= e($fmtNum(count($os['atendimentos']))) ?></strong></span>
                <span>Horas: <strong class="text-text"><?= e($fmtNum($os['horas'], 1)) ?></strong></span>
                <span>Fotos: <strong class="text-text"><?= e($fmtNum($os['fotos'])) ?></strong></span>
            </p>

            <?= component('data-table', ['caption' => 'Atendimentos da OS #' . (int) $os['idOs'], 'dense' => true, 'rows' => $os['atendimentos'], 'columns' => [
                ['label' => 'Entrada', 'nowrap' => true, 'render' => static fn ($a) => $fmtDataHora($a['entrada'])],
                ['label' => 'Saída', 'nowrap' => true, 'render' => static fn ($a) => ! empty($a['saida']) ? $fmtDataHora($a['saida']) : '—'],
                ['label' => 'Técnico', 'nowrap' => true, 'render' => static fn ($a) => (string) $a['tecnico']],
                ['label' => 'Horas', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($a) => $fmtNum($a['horas'], 1)],
                ['label' => 'Observação', 'class' => 'min-w-40 [overflow-wrap:anywhere]', 'render' => static fn ($a) => trim((string) ($a['observacao'] ?? '')) !== '' ? (string) $a['observacao'] : '—'],
            ]]) ?>

            <?php if ($fotosModo !== '0' && $fg && ! empty($fg['itens'])) { ?>
                <div>
                    <h3 class="mb-2 text-label-md text-text">Fotos do período (<?= e($fmtNum($fg['total'])) ?>)</h3>
                    <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
                        <?php foreach ($fg['itens'] as $ft) { ?>
                            <li class="break-inside-avoid">
                                <a href="<?= e((string) $ft['url']) ?>" target="_blank" rel="noopener" class="block rounded-md focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring">
                                    <img src="<?= e((string) $ft['url']) ?>" alt="<?= e((string) $ft['legenda']) ?>" loading="eager" decoding="sync" class="h-36 w-full rounded-md border border-border bg-surface-subtle object-cover print:h-[4.5cm]">
                                </a>
                                <p class="mt-1 text-caption font-medium text-text [overflow-wrap:anywhere]"><?= e((string) $ft['legenda']) ?></p>
                            </li>
                        <?php } ?>
                    </ul>
                    <?php if (($fg['restantes'] ?? 0) > 0) { ?>
                        <p class="mt-2 text-caption text-muted print:hidden"><?= component('link', ['label' => '+' . $fmtNum($fg['restantes']) . ' fotos (mostrar todas)', 'href' => $link(['fotos' => 'todas'])]) ?></p>
                    <?php } ?>
                </div>
            <?php } ?>
        </section>
    <?php } ?>
</div>
