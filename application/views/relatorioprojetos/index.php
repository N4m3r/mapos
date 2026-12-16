<?php
/**
 * Relatório de acompanhamento de projetos (ADR-012): filtros por período, projeto
 * e técnico; painel do período (gráficos SVG acessíveis), totais, projetos sem
 * registro, por técnico e o detalhe de cada projeto. Imprime com ?imprimir=1
 * (módulo relatorioprojetos/imprimir); a moldura some no papel (app.css).
 */
$fmtData = static fn ($d) => (! empty($d) && $d !== '0000-00-00') ? date('d/m/Y', strtotime($d)) : '—';
$fmtNum = static fn ($v, $d = 0) => number_format((float) $v, $d, ',', '.');
$fmtQtd = static fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
$fmtDataHora = static fn ($d) => (! empty($d)) ? date('d/m/Y H:i', strtotime($d)) : '—';
$statusInfo = [
    'planejamento' => ['Planejamento', 'neutral'], 'em_execucao' => ['Em execução', 'info'], 'paralisada' => ['Paralisada', 'warning'],
    'concluida' => ['Concluída', 'success'], 'entregue' => ['Entregue', 'success'], 'cancelada' => ['Cancelada', 'danger'],
];
$etapaRotulo = ['pendente' => 'Pendente', 'em_andamento' => 'Em andamento', 'concluida' => 'Concluída', 'paralisada' => 'Paralisada'];
$condicaoRotulo = ['praticavel' => 'Normal', 'parcial' => 'Impedimento parcial', 'impraticavel' => 'Sem acesso'];
$varianteStatusPonto = ['previsto' => 'neutral', 'infra' => 'info', 'cabeado' => 'info', 'instalado' => 'warning', 'configurado' => 'warning', 'testado' => 'success'];
$tiposRotulo = ['diario' => 'Dia', 'semanal' => 'Semana', 'mensal' => 'Mês'];
$tot = $relatorio['totais'];
$fotosLimite = 6;

$obraNome = 'Todos';
$opcoesObras = [];
foreach ($obras as $o) {
    $opcoesObras[(string) (int) $o->idObra] = $o->nome;
    if ((int) $filtro['obra_id'] === (int) $o->idObra) {
        $obraNome = $o->nome;
    }
}
$usuarioNome = 'Todos';
$opcoesUsuarios = [];
foreach ($usuarios as $u) {
    $opcoesUsuarios[(string) (int) $u->idUsuarios] = $u->nome;
    if ((int) $filtro['usuario_id'] === (int) $u->idUsuarios) {
        $usuarioNome = $u->nome;
    }
}

// Monta links do proprio relatorio mantendo os demais filtros.
$base = [
    'tipo' => $filtro['tipo'], 'data' => $filtro['data'], 'obra_id' => $filtro['obra_id'], 'usuario_id' => $filtro['usuario_id'],
    'fotos' => $fotosModo !== '12' ? $fotosModo : null,
];
$link = function (array $over = []) use ($base) {
    $q = array_filter(array_merge($base, $over), fn ($v) => $v !== null && $v !== '');

    return site_url('relatorioprojetos') . ($q ? '?' . http_build_query($q) : '');
};

$cartao = 'break-inside-avoid rounded-xl border border-border bg-surface';
$tabela = 'w-full text-left text-body-md print:text-[11px]';
$th = 'px-2 py-2';
$td = 'px-2 py-2 align-top';
$sub = 'mt-4 mb-1.5 text-label-md text-text';
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('relatorioprojetos/imprimir') ?>>
    <div class="print:hidden"><?php $this->load->view('obras/_nav'); ?></div>

    <div class="hidden print:block">
        <h2 class="text-heading-md text-text">Relatório de acompanhamento · <?= e($periodo['rotulo']) ?></h2>
        <p class="text-caption text-text">Projeto: <?= e($obraNome) ?> | Técnico: <?= e($usuarioNome) ?> | Período: <?= e($tiposRotulo[$periodo['tipo']] ?? '') ?></p>
    </div>

    <header class="flex flex-wrap items-start justify-between gap-3 print:hidden">
        <div>
            <h1 class="font-display text-heading-xl text-text">Relatório de acompanhamento</h1>
            <p class="text-caption text-muted"><?= e($periodo['rotulo']) ?></p>
        </div>
        <?= component('button', ['label' => 'Imprimir', 'icon' => 'printer', 'variant' => 'outline', 'type' => 'button', 'attrs' => ['data-acao' => 'imprimir']]) ?>
    </header>

    <form action="<?= e(site_url('relatorioprojetos')) ?>" method="get" role="search" aria-label="Filtrar relatório" class="flex flex-col gap-3 rounded-xl border border-border bg-surface p-4 print:hidden">
        <input type="hidden" name="tipo" value="<?= e($filtro['tipo']) ?>">
        <div class="flex flex-wrap items-center gap-2">
            <?php foreach ($tiposRotulo as $chave => $rotulo) { ?>
                <a href="<?= e($link(['tipo' => $chave])) ?>" class="inline-flex min-h-11 items-center rounded-full border px-4 text-label-md focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring <?= $filtro['tipo'] === $chave ? 'border-primary bg-primary-tint font-semibold text-text' : 'border-border text-muted hover:text-text' ?>"<?= $filtro['tipo'] === $chave ? ' aria-current="true"' : '' ?>><?= e($rotulo) ?></a>
            <?php } ?>
            <?= component('button', ['label' => 'Período anterior', 'icon' => 'chevron-left', 'icon_only' => true, 'variant' => 'ghost', 'href' => $link(['data' => $periodo['anterior']]), 'class' => 'min-h-11 min-w-11']) ?>
            <?= component('button', ['label' => 'Próximo período', 'icon' => 'chevron-right', 'icon_only' => true, 'variant' => 'ghost', 'href' => $link(['data' => $periodo['proximo']]), 'class' => 'min-h-11 min-w-11']) ?>
        </div>
        <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 xl:grid-cols-[repeat(4,minmax(0,1fr))_auto]">
            <?= component('input', ['name' => 'data', 'id' => 'data', 'label' => 'Data de referência', 'type' => 'date', 'value' => $filtro['data']]) ?>
            <?= component('select', ['name' => 'obra_id', 'id' => 'obra_id', 'label' => 'Projeto', 'placeholder' => 'Todos', 'options' => $opcoesObras, 'selected' => $filtro['obra_id'] ?: null]) ?>
            <?= component('select', ['name' => 'usuario_id', 'id' => 'usuario_id', 'label' => 'Técnico', 'placeholder' => 'Todos', 'options' => $opcoesUsuarios, 'selected' => $filtro['usuario_id'] ?: null]) ?>
            <?= component('select', ['name' => 'fotos', 'id' => 'fotos', 'label' => 'Fotos', 'options' => ['12' => 'até 12 por projeto', 'todas' => 'todas', '0' => 'não mostrar'], 'selected' => $fotosModo]) ?>
            <div class="flex gap-2">
                <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'outline', 'type' => 'submit']) ?>
                <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url('relatorioprojetos')]) ?>
            </div>
        </div>
    </form>

    <?php
    // Painel do periodo (graficos SVG acessiveis; dados de Projeto_acompanhamento_model::dashboardPeriodo)
    $dashboard = $dashboard ?? [];
    if (! empty($dashboard) && ! empty($dashboard['kpis'])) {
        require_once APPPATH . 'libraries/Grafico_svg.php';
        $gn = static fn ($v, $d = 0) => Grafico_svg::num($v, $d);
        $dk = $dashboard['kpis'];
        $dka = $dashboard['kpis_anterior'] ?? [];
        $vsRotulo = ['diario' => 'dia anterior', 'semanal' => 'semana anterior', 'mensal' => 'mês anterior'][$periodo['tipo'] ?? ''] ?? 'período anterior';
        $igualA = (($periodo['tipo'] ?? '') === 'semanal' ? 'igual à ' : 'igual ao ') . $vsRotulo;
        $tiles = [
            ['projetos', 'Projetos', 0, false], ['registros', 'Registros', 0, false], ['fotos', 'Fotos', 0, false],
            ['horas', 'Horas', 1, false], ['avancos', 'Avanços', 0, false], ['testados', 'Testados', 0, false],
            ['ocorrencias', 'Ocorrências', 0, true],
        ];
        $delta = function (string $k, int $dec, bool $ruim) use ($dk, $dka, $vsRotulo, $igualA, $gn) {
            if (! isset($dka[$k])) {
                return ['→', 'sem comparação', false];
            }
            $d = round((float) ($dk[$k] ?? 0) - (float) $dka[$k], $dec);
            if ($d == 0) {
                return ['→', $igualA, false];
            }

            return [$d > 0 ? '▲' : '▼', ($d > 0 ? '+' : '−') . $gn(abs($d), $dec) . ' vs ' . $vsRotulo, $ruim && $d > 0];
        };

        $porDia = $dashboard['por_dia'] ?? [];
        $diasSemana = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
        $pontosDia = [];
        foreach ($porDia as $d) {
            $ts = strtotime($d['dia']);
            $rotDia = ($periodo['tipo'] ?? '') === 'mensal' ? date('d', $ts) : $diasSemana[(int) date('w', $ts)] . ' ' . date('d', $ts);
            $pontosDia[] = [
                'rotulo' => $rotDia, 'valor' => (int) $d['avancos'],
                'dica' => date('d/m/Y', $ts) . "\n" . $gn($d['avancos']) . ' avanços' . "\n" . $gn($d['registros']) . ' registros · ' . $gn($d['fotos']) . ' fotos',
            ];
        }

        $nomesStatus = ['previsto' => 'Previsto', 'infra' => 'Infra', 'cabeado' => 'Cabeado', 'instalado' => 'Instalado', 'configurado' => 'Configurado', 'testado' => 'Testado'];
        $coresStatus = ['infra' => '#86b6ef', 'cabeado' => '#5598e7', 'instalado' => '#2a78d6', 'configurado' => '#1c5cab', 'testado' => '#104281'];
        $linhasStatus = [];
        foreach ($dashboard['status_pontos'] ?? [] as $sp) {
            $total = (int) $sp['total'];
            $ps = $sp['por_status'] ?? [];
            $tes = (int) ($ps['testado'] ?? 0);
            $segs = [];
            foreach ($coresStatus as $chave => $cor) {
                $q = (int) ($ps[$chave] ?? 0);
                $segs[] = ['rotulo' => $nomesStatus[$chave], 'valor' => $q, 'cor' => $cor, 'dica' => $sp['nome'] . "\n" . $nomesStatus[$chave] . ': ' . $gn($q) . ' de ' . $gn($total) . ' pontos'];
            }
            $linhasStatus[] = ['rotulo' => $sp['nome'], 'total' => $total, 'segmentos' => $segs, 'texto' => $total > 0 ? $gn($tes / $total * 100) . '% testado · ' . $gn($tes) . ' de ' . $gn($total) : 'sem pontos'];
        }
        $legendaStatus = [['rotulo' => 'Previsto', 'cor' => null]];
        foreach ($coresStatus as $chave => $cor) {
            $legendaStatus[] = ['rotulo' => $nomesStatus[$chave], 'cor' => $cor];
        }
        $pontosHoras = [];
        foreach ($dashboard['horas_tecnico'] ?? [] as $ht) {
            $pontosHoras[] = ['rotulo' => $ht['nome'], 'valor' => (float) $ht['horas'], 'dica' => $ht['nome'] . "\n" . $gn($ht['horas'], 1) . ' h apontadas' . "\n" . $gn($ht['avancos']) . ' avanços'];
        }
        $figura = 'break-inside-avoid rounded-xl border border-border bg-surface p-3';
        $detalhes = static fn (string $cabecalhos, string $linhas) => new HtmlSeguro('<details class="mt-2 print:hidden"><summary class="min-h-9 cursor-pointer text-caption text-muted">Ver como tabela</summary><table class="mt-2 w-full text-left text-caption"><thead class="text-muted">' . $cabecalhos . '</thead><tbody>' . $linhas . '</tbody></table></details>');
        ?>
        <section class="flex flex-col gap-3" aria-labelledby="pn-titulo">
            <h2 class="text-heading-md text-text" id="pn-titulo">Painel do período</h2>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-7 print:grid-cols-7">
                <?php foreach ($tiles as [$k, $rot, $dec, $ruim]) {
                    [$seta, $txt, $atencao] = $delta($k, $dec, $ruim); ?>
                    <div class="break-inside-avoid rounded-lg border border-border bg-surface px-3 py-2">
                        <div class="text-caption text-muted"><?= e($rot) ?></div>
                        <div class="font-display text-heading-md text-text"><?= e($gn($dk[$k] ?? 0, $dec)) ?></div>
                        <div class="text-caption <?= $atencao ? 'font-semibold text-warning-ink' : 'text-muted' ?>"><span aria-hidden="true"><?= e($seta) ?></span> <?= e($txt) ?></div>
                    </div>
                <?php } ?>
            </div>

            <div class="grid grid-cols-1 gap-3 xl:grid-cols-2 print:block">
                <figure class="<?= e($figura) ?> xl:col-span-2 print:mb-2">
                    <figcaption class="mb-1.5 text-label-md text-text">Avanços por dia</figcaption>
                    <?= componenteConteudo(new HtmlSeguro(Grafico_svg::colunas($pontosDia, ['titulo' => 'Avanços por dia', 'descricao' => 'Colunas com o número de avanços de pontos em cada dia do período.']))) ?>
                    <?php
                    $linhasDia = '';
                    foreach ($porDia as $d) {
                        $linhasDia .= '<tr class="border-t border-border"><td class="py-1">' . e(date('d/m/Y', strtotime($d['dia']))) . '</td><td>' . e($gn($d['avancos'])) . '</td><td>' . e($gn($d['registros'])) . '</td><td>' . e($gn($d['fotos'])) . '</td></tr>';
                    }
                    ?>
                    <?= componenteConteudo($detalhes('<tr><th class="py-1">Dia</th><th>Avanços</th><th>Registros</th><th>Fotos</th></tr>', $linhasDia)) ?>
                </figure>

                <?php if (! empty($linhasStatus)) { ?>
                    <figure class="<?= e($figura) ?> print:mb-2">
                        <figcaption class="mb-1.5 text-label-md text-text">Status dos pontos por projeto</figcaption>
                        <?= componenteConteudo(new HtmlSeguro(Grafico_svg::empilhada100($linhasStatus, ['titulo' => 'Status dos pontos por projeto', 'descricao' => 'Barra por projeto mostrando a proporção de pontos em cada etapa, de infra a testado.', 'legenda' => $legendaStatus]))) ?>
                        <?php
                        $cabStatus = '<tr><th class="py-1">Projeto</th>';
                        foreach ($nomesStatus as $nm) {
                            $cabStatus .= '<th>' . e($nm) . '</th>';
                        }
                        $cabStatus .= '<th>Total</th></tr>';
                        $linhasSt = '';
                        foreach ($dashboard['status_pontos'] as $sp) {
                            $linhasSt .= '<tr class="border-t border-border"><td class="py-1">' . e($sp['nome']) . '</td>';
                            foreach ($nomesStatus as $ch => $nm) {
                                $linhasSt .= '<td>' . e($gn($sp['por_status'][$ch] ?? 0)) . '</td>';
                            }
                            $linhasSt .= '<td>' . e($gn($sp['total'])) . '</td></tr>';
                        }
                        ?>
                        <?= componenteConteudo($detalhes($cabStatus, $linhasSt)) ?>
                    </figure>
                <?php } ?>

                <?php if (! empty($pontosHoras)) { ?>
                    <figure class="<?= e($figura) ?> print:mb-2">
                        <figcaption class="mb-1.5 text-label-md text-text">Horas por técnico</figcaption>
                        <?= componenteConteudo(new HtmlSeguro(Grafico_svg::barrasHorizontais($pontosHoras, ['titulo' => 'Horas apontadas por técnico', 'descricao' => 'Barras horizontais com as horas apontadas por cada técnico no período.', 'decimais' => 1, 'sufixo' => ' h']))) ?>
                        <?php
                        $linhasHt = '';
                        foreach ($dashboard['horas_tecnico'] as $ht) {
                            $linhasHt .= '<tr class="border-t border-border"><td class="py-1">' . e($ht['nome']) . '</td><td>' . e($gn($ht['horas'], 1)) . '</td><td>' . e($gn($ht['avancos'])) . '</td></tr>';
                        }
                        ?>
                        <?= componenteConteudo($detalhes('<tr><th class="py-1">Técnico</th><th>Horas</th><th>Avanços</th></tr>', $linhasHt)) ?>
                    </figure>
                <?php } ?>
            </div>
        </section>
        <script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/grafico-svg.js')) ?>"></script>
    <?php } ?>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-6 print:grid-cols-6">
        <?php foreach ([
            ['Projetos', $fmtNum($tot['projetos']), 'folder-open', 'info', 'com registro no período'],
            ['Registros', $fmtNum($tot['registros']), 'file-text', 'neutral', 'registros de execução'],
            ['Fotos', $fmtNum($tot['fotos']), 'camera', 'neutral', null],
            ['Ocorrências', $fmtNum($tot['ocorrencias']), 'circle-alert', (int) $tot['ocorrencias'] > 0 ? 'warning' : 'neutral', null],
            ['Horas', $fmtNum($tot['horas'], 1), 'clock', 'neutral', 'apontadas'],
            ['Técnicos', $fmtNum($tot['tecnicos']), 'users', 'neutral', null],
            ['Avanços', $fmtNum($tot['avancos'] ?? 0), 'chevron-right', 'neutral', 'pontos avançados'],
            ['Testados', $fmtNum($tot['testados'] ?? 0), 'circle-check', 'success', 'pontos certificados'],
            ['Cabo (m)', $fmtNum($tot['cabo_m'] ?? 0, 1), 'ruler', 'neutral', 'metros passados'],
            ['Repasses', $fmtNum($tot['repasses'] ?? 0), 'upload', 'neutral', 'entre técnicos'],
            ['Tempo médio até configurar', ($tot['tempo_medio_config_h'] ?? null) === null ? '—' : $fmtNum($tot['tempo_medio_config_h'], 1) . ' h', 'clock', 'neutral', null],
        ] as [$rot, $val, $ico, $acento, $cap]) { ?>
            <?= component('kpi-card', ['label' => $rot, 'value' => $val, 'icon' => $ico, 'accent' => $acento, 'caption' => $cap, 'class' => 'break-inside-avoid']) ?>
        <?php } ?>
    </div>

    <?php if (! empty($relatorio['sem_registro'])) { ?>
        <section class="rounded-xl border border-danger bg-danger-soft p-4 print:border-text print:bg-surface" aria-labelledby="sem-reg">
            <h2 id="sem-reg" class="mb-2 inline-flex items-center gap-2 text-label-md text-danger-ink"><?= icon('triangle-alert', ['class' => 'size-5']) ?>Projetos em execução sem registro no período</h2>
            <ul class="list-disc pl-5 text-body-md text-text">
                <?php foreach ($relatorio['sem_registro'] as $sr) { ?>
                    <li><?= component('link', ['label' => (string) $sr['nome'], 'href' => site_url('obras/visualizar/' . (int) $sr['idObra'])]) ?><?= ! empty($sr['cliente']) ? e(' — ' . $sr['cliente']) : '' ?> — último registro: <?= e($fmtData($sr['ultimo_registro'] ?? null)) ?></li>
                <?php } ?>
            </ul>
        </section>
    <?php } ?>

    <?php if (! empty($relatorio['tecnicos'])) { ?>
        <section class="<?= e($cartao) ?> overflow-x-auto" aria-labelledby="por-tec">
            <h2 id="por-tec" class="border-b border-border px-4 py-3 text-heading-sm text-text">Por técnico</h2>
            <table class="<?= e($tabela) ?>">
                <thead class="bg-surface-subtle text-caption text-muted"><tr><th class="<?= e($th) ?>">Técnico</th><th class="<?= e($th) ?>">Registros</th><th class="<?= e($th) ?>">Avanços</th><th class="<?= e($th) ?>">Projetos</th><th class="<?= e($th) ?>">Dias</th><th class="<?= e($th) ?>">Último registro</th></tr></thead>
                <tbody>
                    <?php foreach ($relatorio['tecnicos'] as $t) { ?>
                        <tr class="border-t border-border"><td class="<?= e($td) ?>"><?= e($t['nome']) ?></td><td class="<?= e($td) ?>"><?= e($fmtNum($t['registros'])) ?></td><td class="<?= e($td) ?>"><?= e($fmtNum($t['avancos'] ?? 0)) ?></td><td class="<?= e($td) ?>"><?= e($fmtNum($t['projetos'])) ?></td><td class="<?= e($td) ?>"><?= e($fmtNum($t['dias'])) ?></td><td class="<?= e($td) ?>"><?= e($fmtData($t['ultimo'] ?? null)) ?></td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </section>
    <?php } ?>

    <?php if (empty($relatorio['projetos']) && empty($relatorio['sem_registro'])) { ?>
        <?= component('empty-state', ['title' => 'Nenhum registro neste período', 'message' => 'Escolha outro período ou ajuste os filtros.', 'icon' => 'search-x']) ?>
    <?php } ?>

    <?php foreach ($relatorio['projetos'] as $proj) {
        $o = $proj['obra'];
        $t = $proj['totais'];
        $st = $statusInfo[$o['status']] ?? [$o['status'], 'neutral'];
        $perc = max(0, min(100, (float) $o['percentual_concluido']));
        $pontos = $proj['pontos'] ?? [];
        $porTipo = $pontos['por_tipo'] ?? [];
        $avancos = $proj['avancos'] ?? [];
        ?>
        <section class="<?= e($cartao) ?> overflow-hidden">
            <header class="flex flex-wrap items-start justify-between gap-2 border-b border-border px-4 py-3">
                <div>
                    <h2 class="text-heading-sm text-text"><?= component('link', ['label' => (string) $o['nome'], 'href' => site_url('obras/visualizar/' . (int) $o['idObra'])]) ?><?php if (! empty($o['codigo'])) { ?> <small class="text-caption font-normal text-muted">#<?= e($o['codigo']) ?></small><?php } ?></h2>
                    <p class="text-caption text-muted">Cliente: <?= e($o['cliente'] ?? '—') ?> | Responsável: <?= e($o['responsavel'] ?? '—') ?> | Previsão de término: <?= e($fmtData($o['data_fim_prevista'] ?? null)) ?></p>
                </div>
                <?= component('pill-status', ['label' => (string) $st[0], 'variant' => $st[1]]) ?>
            </header>

            <div class="flex flex-col gap-3 px-4 py-3">
                <div class="flex items-center gap-3">
                    <progress class="h-2 flex-1" max="100" value="<?= (int) round($perc) ?>" aria-label="Progresso do projeto"></progress>
                    <strong class="text-label-md text-text"><?= e($fmtNum($perc, 1)) ?>%</strong>
                </div>

                <p class="flex flex-wrap gap-x-4 gap-y-1 text-caption text-muted">
                    <?php foreach ([['Registros', $fmtNum($t['registros'])], ['Fotos', $fmtNum($t['fotos'])], ['Ocorrências', $fmtNum($t['ocorrencias'])], ['Horas', $fmtNum($t['horas'], 1)], ['Dias com registro', $fmtNum($t['dias_com_registro'])], ['Técnicos', $fmtNum($t['tecnicos'])], ['Avanços', $fmtNum($t['avancos'] ?? 0)], ['Testados', $fmtNum($t['testados'] ?? 0)], ['Cabo', $fmtNum($t['cabo_m'] ?? 0, 1) . ' m']] as [$rot, $val]) { ?>
                        <span><?= e($rot) ?>: <strong class="text-body-md font-semibold text-text"><?= e($val) ?></strong></span>
                    <?php } ?>
                </p>

                <div class="break-inside-avoid">
                    <h3 class="<?= e($sub) ?>">Pontos: <?= e($fmtNum($pontos['por_status']['testado'] ?? 0)) ?> de <?= e($fmtNum($pontos['total'] ?? 0)) ?> testados</h3>
                    <?php if ($porTipo) { ?>
                        <ul class="flex flex-col gap-2 text-caption">
                            <?php foreach ($porTipo as $pt) {
                                $pctTipo = ((int) $pt['total']) > 0 ? (int) round((int) $pt['testados'] / (int) $pt['total'] * 100) : 0; ?>
                                <li class="grid grid-cols-[minmax(8rem,1fr)_auto] gap-x-3 gap-y-1">
                                    <span class="text-text"><?= e($pt['rotulo'] ?? '') ?></span>
                                    <span class="font-semibold text-text"><?= e($fmtNum($pt['testados'])) ?>/<?= e($fmtNum($pt['total'])) ?> testados</span>
                                    <progress class="col-span-2 h-1.5 w-full" max="100" value="<?= (int) $pctTipo ?>" aria-label="<?= e($pt['rotulo'] ?? '') ?> testados"></progress>
                                </li>
                            <?php } ?>
                        </ul>
                    <?php } else { ?>
                        <p class="text-caption text-muted">Nenhum ponto cadastrado neste projeto.</p>
                    <?php } ?>
                </div>

                <?php if ($avancos) { ?>
                    <div class="break-inside-avoid">
                        <h3 class="<?= e($sub) ?>">Avanços nos pontos no período</h3>
                        <div class="overflow-x-auto rounded-lg border border-border">
                            <table class="<?= e($tabela) ?>">
                                <thead class="bg-surface-subtle text-caption text-muted"><tr><th class="<?= e($th) ?>">Data/hora</th><th class="<?= e($th) ?>">Ponto</th><th class="<?= e($th) ?>">Tipo</th><th class="<?= e($th) ?>">Local</th><th class="<?= e($th) ?>">De → Para</th><th class="<?= e($th) ?>">Técnico</th><th class="<?= e($th) ?>">Metros</th></tr></thead>
                                <tbody>
                                    <?php foreach ($avancos as $av) { ?>
                                        <tr class="border-t border-border">
                                            <td class="<?= e($td) ?> whitespace-nowrap"><?= e($fmtDataHora($av['data'])) ?></td>
                                            <td class="<?= e($td) ?>"><?= e($av['identificacao']) ?><?php if ((int) ($av['fotos'] ?? 0) > 0) { ?> <span class="inline-flex items-center gap-1 text-caption text-muted" title="Fotos do ponto neste avanço"><?= icon('camera', ['class' => 'size-3.5']) ?><?= e($fmtNum($av['fotos'])) ?></span><?php } ?></td>
                                            <td class="<?= e($td) ?>"><?= e($av['tipo_rotulo']) ?></td>
                                            <td class="<?= e($td) ?>"><?= e($av['local'] !== '' ? $av['local'] : '—') ?></td>
                                            <td class="<?= e($td) ?>">
                                                <?php if (($av['evento'] ?? 'status') === 'repasse') { ?>
                                                    <?= component('pill-status', ['label' => 'Repassado para ' . (($av['destinatario'] ?? '') !== '' ? $av['destinatario'] : 'Equipe'), 'variant' => 'info', 'dot' => false]) ?>
                                                <?php } elseif (($av['evento'] ?? 'status') === 'assumiu') { ?>
                                                    <?= component('pill-status', ['label' => 'Assumiu', 'variant' => 'neutral', 'dot' => false]) ?>
                                                <?php } else { ?>
                                                    <?= component('pill-status', ['label' => (string) $av['de_rotulo'], 'variant' => $varianteStatusPonto[$av['de']] ?? 'neutral', 'dot' => false]) ?> →
                                                    <?= component('pill-status', ['label' => (string) $av['para_rotulo'], 'variant' => $varianteStatusPonto[$av['para']] ?? 'neutral', 'dot' => false]) ?>
                                                <?php } ?>
                                            </td>
                                            <td class="<?= e($td) ?>"><?= e($av['usuario'] !== '' ? $av['usuario'] : '—') ?></td>
                                            <td class="<?= e($td) ?> whitespace-nowrap"><?= $av['metragem_cabo'] > 0 ? e($fmtNum($av['metragem_cabo'], 1)) . ' m' : '—' ?></td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php } ?>

                <div class="overflow-x-auto rounded-lg border border-border">
                    <table class="<?= e($tabela) ?>">
                        <caption class="sr-only">Registros de execução do projeto</caption>
                        <thead class="bg-surface-subtle text-caption text-muted"><tr><th class="<?= e($th) ?>">Data</th><th class="<?= e($th) ?>">Nº</th><th class="<?= e($th) ?>">Responsável</th><th class="<?= e($th) ?>">Atividades</th><th class="<?= e($th) ?>">Ocorrências</th><th class="<?= e($th) ?>">Materiais e serviços</th><th class="<?= e($th) ?>">Fotos</th></tr></thead>
                        <tbody>
                            <?php foreach ($proj['registros'] as $r) { ?>
                                <tr class="break-inside-avoid border-t border-border">
                                    <td class="<?= e($td) ?> whitespace-nowrap"><?= e($fmtData($r['data'])) ?></td>
                                    <td class="<?= e($td) ?>"><?= e($r['numero']) ?></td>
                                    <td class="<?= e($td) ?>"><?= e($r['responsavel'] ?? '—') ?>
                                        <div class="text-caption text-muted"><?php if (! empty($r['condicao'])) { ?>Condição: <?= e($condicaoRotulo[$r['condicao']] ?? $r['condicao']) ?><br><?php } ?>Técnicos no local: <?= e($fmtNum($r['efetivo_total'])) ?></div>
                                    </td>
                                    <td class="<?= e($td) ?>"><?= nl2br(e($r['atividades'])) ?></td>
                                    <td class="<?= e($td) ?>"><?php if (trim((string) ($r['ocorrencias'] ?? '')) !== '') { ?><div class="rounded-sm border-l-[3px] border-warning bg-warning-soft px-1.5 py-1 font-semibold text-warning-ink"><?= nl2br(e($r['ocorrencias'])) ?></div><?php } else { ?>—<?php } ?></td>
                                    <td class="<?= e($td) ?>">
                                        <?php foreach ($r['materiais'] as $m) { ?><div>Material: <?= e($m['descricao']) ?> (<?= e($fmtQtd($m['quantidade'])) ?>)</div><?php } ?>
                                        <?php foreach ($r['servicos'] as $sv) { ?><div>Serviço: <?= e($sv['descricao']) ?> (<?= e($fmtQtd($sv['quantidade'])) ?>)</div><?php } ?>
                                        <?php if (empty($r['materiais']) && empty($r['servicos'])) { ?>—<?php } ?>
                                    </td>
                                    <td class="<?= e($td) ?>">
                                        <?php $fotos = $r['fotos'] ?? []; ?>
                                        <?php if ($fotos) { ?>
                                            <div class="flex flex-wrap items-center gap-1">
                                                <?php foreach (array_slice($fotos, 0, $fotosLimite) as $fid) { ?>
                                                    <a href="<?= e(site_url('obras/fotoRdo/' . (int) $fid)) ?>" target="_blank" rel="noopener"><img class="size-14 rounded-sm border border-border object-cover print:size-10" src="<?= e(site_url('obras/fotoRdo/' . (int) $fid)) ?>" loading="eager" alt="Foto do registro"></a>
                                                <?php } ?>
                                                <?php if (count($fotos) > $fotosLimite) { ?><span class="text-caption font-semibold text-muted">+<?= e(count($fotos) - $fotosLimite) ?></span><?php } ?>
                                            </div>
                                        <?php } else { ?>—<?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <?php $fg = $fotosPeriodo[(int) $o['idObra']] ?? null; ?>
                <?php if ($fotosModo !== '0' && $fg && $fg['itens']) { ?>
                    <div>
                        <h3 class="<?= e($sub) ?> break-after-avoid">Fotos do período (<?= e($fmtNum($fg['total'])) ?>)</h3>
                        <div class="grid grid-cols-2 gap-3 md:grid-cols-4 print:grid-cols-3">
                            <?php foreach ($fg['itens'] as $ft) {
                                $leg = Projeto_acompanhamento_model::legendaFoto($ft);
                                $urlFoto = site_url($ft['url']); ?>
                                <figure class="break-inside-avoid text-caption">
                                    <a href="<?= e($urlFoto) ?>" target="_blank" rel="noopener" class="block"><img class="h-36 w-full rounded-sm border border-border bg-surface-subtle object-cover print:h-[4.5cm]" src="<?= e($urlFoto) ?>" loading="eager" decoding="sync" alt="<?= e($leg['titulo']) ?>"></a>
                                    <figcaption class="mt-1"><strong class="block text-text"><?= e($leg['titulo']) ?></strong><span class="text-muted"><?= e($leg['detalhe']) ?></span></figcaption>
                                </figure>
                            <?php } ?>
                        </div>
                        <?php if ($fg['restantes'] > 0) { ?><p class="mt-2 text-caption text-muted print:hidden"><?= component('link', ['label' => '+' . $fmtNum($fg['restantes']) . ' fotos', 'href' => $link(['fotos' => 'todas'])]) ?> (mostrar todas)</p><?php } ?>
                    </div>
                <?php } ?>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <?php foreach ([['Materiais no período', $proj['materiais'], 'Nenhum material lançado.', 'qtd'], ['Serviços no período', $proj['servicos'], 'Nenhum serviço lançado.', 'qtd'], ['Horas por pessoa', $proj['horas'], 'Nenhuma hora apontada.', 'horas']] as [$tituloLista, $itens, $vazioLista, $modo]) { ?>
                        <div class="break-inside-avoid">
                            <h3 class="<?= e($sub) ?>"><?= e($tituloLista) ?></h3>
                            <?php if ($itens) { ?>
                                <ul class="text-caption">
                                    <?php foreach ($itens as $it) { ?>
                                        <li class="flex justify-between gap-2 border-b border-dashed border-border py-1"><span class="text-text"><?= e($modo === 'horas' ? $it['nome'] : $it['descricao']) ?></span><strong class="text-text"><?= e($modo === 'horas' ? $fmtNum($it['horas'], 1) . ' h' : $fmtQtd($it['quantidade'])) ?></strong></li>
                                    <?php } ?>
                                </ul>
                            <?php } else { ?>
                                <p class="text-caption text-muted"><?= e($vazioLista) ?></p>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </div>

                <?php if ($proj['etapas']) { ?>
                    <div class="break-inside-avoid">
                        <h3 class="<?= e($sub) ?>">Etapas</h3>
                        <div class="overflow-x-auto rounded-lg border border-border">
                            <table class="<?= e($tabela) ?>">
                                <thead class="bg-surface-subtle text-caption text-muted"><tr><th class="<?= e($th) ?>">Etapa</th><th class="<?= e($th) ?>">Concluído</th><th class="<?= e($th) ?>">Situação</th><th class="<?= e($th) ?>">Fim previsto</th><th class="<?= e($th) ?>">Atraso</th></tr></thead>
                                <tbody>
                                    <?php foreach ($proj['etapas'] as $et) { ?>
                                        <tr class="border-t border-border"><td class="<?= e($td) ?>"><?= e($et['nome']) ?></td><td class="<?= e($td) ?>"><?= e($fmtNum($et['percentual_concluido'], 1)) ?>%</td><td class="<?= e($td) ?>"><?= e($etapaRotulo[$et['status']] ?? $et['status']) ?></td><td class="<?= e($td) ?>"><?= e($fmtData($et['data_fim_prevista'] ?? null)) ?></td><td class="<?= e($td) ?>"><?= ! empty($et['atrasada']) ? component('pill-status', ['label' => 'Atrasada', 'variant' => 'danger', 'dot' => false]) : '—' ?></td></tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php } ?>

                <?php if ($proj['os']) { ?>
                    <div class="break-inside-avoid">
                        <h3 class="<?= e($sub) ?>">OS vinculadas</h3>
                        <ul class="text-caption text-muted">
                            <?php foreach ($proj['os'] as $os) { ?>
                                <li><?= component('link', ['label' => 'OS #' . (int) $os['idOs'], 'href' => site_url('os/visualizar/' . (int) $os['idOs'])]) ?> — <?= e($os['status']) ?><?= ! empty($os['descricao']) ? e(' — ' . $os['descricao']) : '' ?></li>
                            <?php } ?>
                        </ul>
                    </div>
                <?php } ?>
            </div>
        </section>
    <?php } ?>
</div>
