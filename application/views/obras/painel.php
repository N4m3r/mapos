<?php
/**
 * Painel de projetos: o que precisa de atenção hoje, números principais e
 * blocos recolhíveis (situação de cada projeto, atividade de 7 dias, técnicos,
 * fila de repasse, pontos por tipo, ocorrências, execução, medições e RDO).
 *
 * @var array $kpis
 * @var array $acomp          Projeto_acompanhamento_model::painel()
 * @var list<object> $obras_execucao
 * @var list<object> $medicoes_abertas
 * @var list<object> $rdos_recentes
 */
$statusLabels = ['planejamento' => 'Planejamento', 'em_execucao' => 'Em execução', 'paralisada' => 'Paralisado', 'concluida' => 'Concluído', 'entregue' => 'Entregue', 'cancelada' => 'Cancelado'];
$acomp = $acomp ?? ['projetos' => [], 'contagem' => [], 'atividade_7d' => [], 'tecnicos_hoje' => [], 'ocorrencias_recentes' => []];
$niveisVariante = ['critico' => 'danger', 'atencao' => 'warning', 'parado' => 'neutral', 'ok' => 'success'];
$niveis = ['critico' => 'Crítico', 'atencao' => 'Atenção', 'parado' => 'Paralisado', 'ok' => 'Em dia'];
$diasSemana = [1 => 'Seg', 2 => 'Ter', 3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb', 7 => 'Dom'];
$condicoes = ['praticavel' => 'Normal', 'parcial' => 'Impedimento parcial', 'impraticavel' => 'Sem acesso'];
$texto = function ($v, $vazio = '—') {
    $v = trim((string) ($v ?? ''));

    return $v !== '' ? $v : $vazio;
};
$quando = function ($dias) {
    if ($dias === null) {
        return 'nunca';
    }
    $d = (int) $dias;

    return $d === 0 ? 'hoje' : 'há ' . $d . ($d === 1 ? ' dia' : ' dias');
};
$plural = fn ($n, $s, $p) => $n . ' ' . ($n === 1 ? $s : $p);
$cont = $acomp['contagem'] ?? [];
$ativ = $acomp['atividade_7d'] ?? [];
$maxA = 0;
$totA = 0;
foreach ($ativ as $a) {
    $maxA = max($maxA, (int) $a['registros']);
    $totA += (int) $a['registros'];
}
$fila = $acomp['fila'] ?? [];
$filaAtraso = function ($h) {
    if ($h === null) {
        return '—';
    }
    $h = (float) $h;
    if ($h > 48) {
        $d = (int) floor($h / 24);

        return 'há ' . $d . ($d === 1 ? ' dia' : ' dias');
    }

    return 'há ' . (int) floor($h) . ' h';
};
$pontosTipo = $acomp['pontos_por_tipo'] ?? [];
$tecnicos = $acomp['tecnicos_hoje'] ?? [];
$tecSem = 0;
foreach ($tecnicos as $t) {
    if (empty($t['registrou_hoje'])) {
        ++$tecSem;
    }
}
$ocorrencias = $acomp['ocorrencias_recentes'] ?? [];
$atencao = array_values(array_filter($acomp['projetos'] ?? [], fn ($p) => in_array($p['saude']['nivel'] ?? 'ok', ['critico', 'atencao'], true)));

$partesNiveis = [];
foreach ($niveis as $nk => $nl) {
    if (! empty($cont[$nk])) {
        $partesNiveis[] = (int) $cont[$nk] . ' ' . mb_strtolower($nl);
    }
}
$pT = 0;
$pS = 0;
foreach ($pontosTipo as $pt) {
    $pT += (int) ($pt['total'] ?? 0);
    $pS += (int) ($pt['testados'] ?? 0);
}

// Bloco recolhível: título, resumo e conteúdo (HtmlSeguro).
$bloco = function (string $titulo, string $resumo, $conteudo) {
    return new HtmlSeguro(
        '<details class="group rounded-xl border border-border bg-surface">'
        . '<summary class="flex cursor-pointer list-none flex-wrap items-center gap-x-3 gap-y-1 px-4 py-3 text-label-md text-text focus-visible:outline-3 focus-visible:outline-ring">'
        . componenteConteudo(icon('chevron-right', ['class' => 'size-4 text-muted transition-transform group-open:rotate-90']))
        . '<span>' . e($titulo) . '</span><span class="text-caption font-normal text-muted">' . e($resumo) . '</span></summary>'
        . '<div class="border-t border-border">' . componenteConteudo($conteudo) . '</div></details>'
    );
};
$tabela = fn (array $colunas, $linhas, string $vazioTitulo, string $legenda) => component('data-table', [
    'columns' => $colunas,
    'rows' => $linhas,
    'caption' => $legenda,
    'class' => 'rounded-none border-0',
    'empty' => component('empty-state', ['title' => $vazioTitulo, 'class' => 'border-0']),
]);
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Painel de projetos</h1>
            <p class="text-caption text-muted">O que precisa de atenção hoje e como estão os projetos.</p>
        </div>
        <?= component('button', ['label' => 'Relatório da semana', 'icon' => 'file-text', 'variant' => 'outline', 'href' => site_url('relatorioprojetos')]) ?>
    </header>

    <?php $this->load->view('obras/_nav'); ?>

    <section aria-labelledby="titulo-atencao" class="flex flex-col gap-2">
        <h2 id="titulo-atencao" class="flex items-center gap-2 text-heading-sm text-text">
            <?= icon('triangle-alert', ['class' => 'size-5 text-warning']) ?> Precisa de atenção
            <?= component('badge', ['label' => (string) count($atencao), 'size' => 'sm']) ?>
        </h2>
        <?php if (! $atencao) { ?>
            <?= component('alert', ['variant' => 'success', 'message' => 'Tudo em dia. Nenhum projeto crítico ou atrasado.']) ?>
        <?php } else { ?>
            <ul class="flex flex-col gap-2">
                <?php foreach ($atencao as $p) {
                    $s = $p['saude'] ?? [];
                    $mot = $s['motivos'] ?? [];
                    $nv = $s['nivel'] ?? 'atencao'; ?>
                    <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-surface px-4 py-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <strong class="text-label-md text-text"><?= e($texto($p['nome'] ?? '')) ?></strong>
                                <?= component('pill-status', ['label' => $niveis[$nv] ?? $nv, 'variant' => $niveisVariante[$nv] ?? 'neutral']) ?>
                            </div>
                            <p class="text-caption text-muted">
                                <?= e($mot ? (string) $mot[0] . (count($mot) > 1 ? ' (+' . (count($mot) - 1) . ')' : '') : 'Sem registro ' . $quando($p['dias_sem_registro'] ?? null)) ?>
                                <?= ! empty($p['cliente']) ? e(' · ' . $p['cliente']) : '' ?>
                            </p>
                        </div>
                        <?= component('button', ['label' => 'Abrir projeto', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('obras/visualizar/' . (int) $p['idObra'])]) ?>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </section>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <?= component('kpi-card', ['label' => 'Em execução', 'value' => (string) (int) $kpis['em_execucao'], 'icon' => 'wrench', 'accent' => 'success']) ?>
        <?= component('kpi-card', ['label' => 'Paralisados', 'value' => (string) (int) $kpis['paralisadas'], 'icon' => 'triangle-alert', 'accent' => 'warning']) ?>
        <?= component('kpi-card', ['label' => 'Progresso médio', 'value' => obraNumero($kpis['progresso_medio'], 1) . '%', 'icon' => 'chart-column', 'accent' => 'progress']) ?>
        <?= component('kpi-card', ['label' => 'Medições a aprovar', 'value' => (string) (int) $kpis['medicoes_abertas'], 'icon' => 'receipt', 'accent' => 'info']) ?>
        <?= component('kpi-card', ['label' => 'Em contratos', 'value' => 'R$ ' . obraNumero($kpis['valor_contratos']), 'icon' => 'banknote', 'accent' => 'success', 'sensitive' => true]) ?>
    </div>

    <?php
    // (c) Situação de cada projeto
    $colSituacao = [
        ['label' => 'Situação', 'nowrap' => true, 'render' => function ($p) use ($niveisVariante) {
            $s = $p['saude'] ?? [];

            return component('pill-status', ['label' => (string) ($s['rotulo'] ?? '—'), 'variant' => $niveisVariante[$s['nivel'] ?? 'ok'] ?? 'neutral']);
        }],
        ['label' => 'Projeto', 'class' => 'min-w-40', 'render' => fn ($p) => [component('link', ['label' => (string) ($p['nome'] ?? ''), 'href' => site_url('obras/visualizar/' . (int) $p['idObra']), 'class' => 'font-medium']), new HtmlSeguro('<br><small class="text-muted">' . e($statusLabels[$p['status']] ?? (string) ($p['status'] ?? '')) . '</small>')]],
        ['label' => 'Cliente', 'hide_until' => 'lg', 'render' => fn ($p) => $texto($p['cliente'] ?? null)],
        ['label' => 'Responsável', 'hide_until' => 'xl', 'render' => fn ($p) => $texto($p['responsavel'] ?? null)],
        ['label' => 'Avanço', 'class' => 'min-w-32', 'render' => function ($p) {
            $esp = ($p['saude'] ?? [])['esperado'] ?? null;

            return new HtmlSeguro(componenteConteudo(obraBarra($p['percentual_concluido'] ?? 0, 'Avanço de ' . ($p['nome'] ?? ''))) . '<small class="text-muted">' . e(obraNumero($p['percentual_concluido'] ?? 0, 1) . '%' . ($esp !== null ? ', previsto ' . obraNumero($esp, 0) . '%' : '')) . '</small>');
        }],
        ['label' => 'Pontos', 'nowrap' => true, 'hide_until' => 'lg', 'render' => function ($p) {
            $t = (int) ($p['pontos']['total'] ?? 0);
            $x = (int) ($p['pontos']['testados'] ?? 0);

            return $t > 0 ? $x . '/' . $t . ' (' . obraNumero($x / $t * 100, 0) . '% testados)' : '—';
        }],
        ['label' => 'Último registro', 'nowrap' => true, 'hide_until' => 'xl', 'render' => fn ($p) => $quando($p['dias_sem_registro'] ?? null) . ' · ' . obraDataBr($p['ultimo_registro'] ?? null)],
        ['label' => 'Registros 7d', 'nowrap' => true, 'hide_until' => '2xl', 'render' => fn ($p) => (string) (int) ($p['registros_7d'] ?? 0)],
        ['label' => 'Motivos', 'hide_until' => '2xl', 'class' => 'min-w-40', 'render' => function ($p) {
            $mot = ($p['saude'] ?? [])['motivos'] ?? [];
            if (! $mot) {
                return '—';
            }
            $linhas = array_map('strval', array_slice($mot, 0, 3));
            if (count($mot) > 3) {
                $linhas[] = '+' . (count($mot) - 3) . ' outro(s)';
            }

            return implode('; ', $linhas);
        }],
        ['label' => 'Relatório', 'align' => 'right', 'nowrap' => true, 'render' => fn ($p) => component('button', ['label' => 'Relatório de ' . ($p['nome'] ?? ''), 'icon' => 'file-text', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('relatorioprojetos') . '?tipo=semanal&obra_id=' . (int) $p['idObra']])],
    ];
    echo componenteConteudo($bloco('Situação de cada projeto', $partesNiveis ? implode(', ', $partesNiveis) : 'nenhum projeto ativo', $tabela($colSituacao, $acomp['projetos'] ?? [], 'Nenhum projeto em planejamento ou execução', 'Situação de cada projeto')));

    // Atividade dos últimos 7 dias
    $barras = '';
    if ($ativ && $totA) {
        $barras = '<ul class="flex items-end gap-2 p-4" aria-label="Registros por dia">';
        foreach ($ativ as $a) {
            $n = (int) $a['registros'];
            $dia = $diasSemana[(int) date('N', strtotime($a['data']))] ?? '';
            // A altura vai por classe de uma escala fixa (h-4 .. h-32), sem style=.
            $nivel = $maxA > 0 ? (int) ceil($n / $maxA * 8) : 0;
            $alturas = [0 => 'h-1', 1 => 'h-4', 2 => 'h-8', 3 => 'h-12', 4 => 'h-16', 5 => 'h-20', 6 => 'h-24', 7 => 'h-28', 8 => 'h-32'];
            $barras .= '<li class="flex flex-1 flex-col items-center gap-1" title="' . e(obraDataBr($a['data']) . ': ' . $n . ($n === 1 ? ' registro' : ' registros')) . '">'
                . '<span class="text-caption text-muted tabular-nums">' . e($n) . '</span>'
                . '<span class="flex h-32 w-full items-end"><span class="block w-full rounded-t-sm bg-primary ' . $alturas[$nivel] . '"></span></span>'
                . '<span class="text-caption text-muted">' . e($dia) . '</span></li>';
        }
        $barras .= '</ul>';
    }
    echo componenteConteudo($bloco('Atividade dos últimos 7 dias', $totA ? $plural($totA, 'registro', 'registros') : 'sem registros', $barras !== '' ? new HtmlSeguro($barras) : component('empty-state', ['title' => 'Nenhum registro nos últimos 7 dias', 'message' => 'Os técnicos registram o dia dentro de cada projeto.', 'class' => 'border-0'])));

    // Técnicos hoje
    $colTec = [
        ['label' => 'Técnico', 'render' => fn ($t) => $texto($t['nome'] ?? '')],
        ['label' => 'Hoje', 'nowrap' => true, 'render' => fn ($t) => component('pill-status', ! empty($t['registrou_hoje']) ? ['label' => 'Registrou hoje', 'variant' => 'success'] : ['label' => 'Sem registro hoje', 'variant' => 'warning'])],
        ['label' => 'Último', 'nowrap' => true, 'render' => fn ($t) => ! empty($t['ultimo']) ? obraDataBr($t['ultimo']) : 'nunca'],
        ['label' => 'Projetos', 'nowrap' => true, 'render' => fn ($t) => (string) (int) ($t['projetos'] ?? 0)],
    ];
    echo componenteConteudo($bloco('Técnicos hoje', $tecnicos ? $tecSem . ' sem registro hoje' : 'nenhum técnico vinculado', $tabela($colTec, $tecnicos, 'Nenhum técnico vinculado aos projetos', 'Técnicos hoje')));

    // Fila de repasse
    $colFila = [
        ['label' => 'Técnico', 'render' => function ($f) {
            $alerta = isset($f['horas_mais_antigo']) && (float) $f['horas_mais_antigo'] > 24;

            return [$alerta ? component('pill-status', ['label' => 'Parado há mais de 24 h', 'variant' => 'danger', 'dot' => false, 'class' => 'mr-2']) : '', new HtmlSeguro('<strong>' . e($f['nome'] ?? '') . '</strong>')];
        }],
        ['label' => 'Aguardando configuração', 'nowrap' => true, 'render' => fn ($f) => (string) (int) ($f['aguardando']['configurado'] ?? 0)],
        ['label' => 'Aguardando teste', 'nowrap' => true, 'render' => fn ($f) => (string) (int) ($f['aguardando']['testado'] ?? 0)],
        ['label' => 'Outros', 'nowrap' => true, 'render' => fn ($f) => (string) max(0, (int) ($f['total'] ?? 0) - (int) ($f['aguardando']['configurado'] ?? 0) - (int) ($f['aguardando']['testado'] ?? 0))],
        ['label' => 'Mais antigo', 'nowrap' => true, 'render' => fn ($f) => $filaAtraso($f['horas_mais_antigo'] ?? null) . (! empty($f['mais_antigo']) ? ' (' . date('d/m/Y H:i', strtotime($f['mais_antigo'])) . ')' : '')],
    ];
    echo componenteConteudo($bloco('Pontos passando para outro técnico', $fila ? $plural(count($fila), 'técnico na fila', 'técnicos na fila') : 'fila vazia', $tabela($colFila, $fila, 'Nenhum ponto aguardando outro técnico', 'Fila de repasse de pontos')));

    // Pontos por tipo
    $tiposHtml = '';
    if ($pontosTipo) {
        $tiposHtml = '<div class="grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-3">';
        foreach ($pontosTipo as $pt) {
            $ptT = (int) ($pt['total'] ?? 0);
            $ptS = (int) ($pt['testados'] ?? 0);
            $tiposHtml .= '<div class="flex flex-col gap-1"><div class="flex justify-between text-label-md text-text"><strong>' . e($pt['rotulo'] ?? '') . '</strong><span class="tabular-nums">' . e($ptS . '/' . $ptT) . '</span></div>'
                . componenteConteudo(obraBarra($ptT > 0 ? $ptS / $ptT * 100 : 0, 'Testados: ' . ($pt['rotulo'] ?? ''))) . '</div>';
        }
        $tiposHtml .= '</div>';
    }
    echo componenteConteudo($bloco('Pontos por tipo', $pontosTipo ? $pS . ' de ' . $pT . ' testados' : 'nenhum ponto', $tiposHtml !== '' ? new HtmlSeguro($tiposHtml) : component('empty-state', ['title' => 'Nenhum ponto nos projetos ativos', 'message' => 'Adicione os pontos dentro de cada projeto.', 'class' => 'border-0'])));

    // Ocorrências recentes
    $colOc = [
        ['label' => 'Data', 'nowrap' => true, 'render' => fn ($oc) => obraDataBr($oc['data'] ?? null)],
        ['label' => 'Projeto', 'render' => fn ($oc) => component('link', ['label' => (string) ($oc['obra_nome'] ?? ''), 'href' => site_url('obras/visualizar/' . (int) $oc['obra_id']) . '#rdo'])],
        ['label' => 'Responsável', 'hide_until' => 'md', 'render' => fn ($oc) => $texto($oc['responsavel'] ?? '')],
        ['label' => 'Ocorrência', 'class' => 'min-w-48', 'render' => fn ($oc) => mb_strimwidth(trim((string) ($oc['ocorrencias'] ?? '')), 0, 160, '...', 'UTF-8')],
    ];
    echo componenteConteudo($bloco('Ocorrências recentes', $ocorrencias ? $plural(count($ocorrencias), 'ocorrência', 'ocorrências') . ' em 7 dias' : 'nenhuma em 7 dias', $tabela($colOc, $ocorrencias, 'Nenhuma ocorrência nos últimos 7 dias', 'Ocorrências recentes')));

    // Projetos em execução
    $colExec = [
        ['label' => 'Projeto', 'render' => fn ($o) => component('link', ['label' => $o->nome, 'href' => site_url('obras/visualizar/' . $o->idObra), 'class' => 'font-medium'])],
        ['label' => 'Cliente', 'hide_until' => 'md', 'render' => fn ($o) => $o->nomeCliente ?: '—'],
        ['label' => 'Progresso', 'class' => 'min-w-32', 'render' => fn ($o) => new HtmlSeguro(componenteConteudo(obraBarra($o->percentual_concluido, 'Progresso de ' . $o->nome)) . '<small class="text-muted">' . e(obraNumero($o->percentual_concluido, 1)) . '%</small>')],
    ];
    echo componenteConteudo($bloco('Projetos em execução', $obras_execucao ? $plural(count($obras_execucao), 'projeto', 'projetos') : 'nenhum', $tabela($colExec, $obras_execucao, 'Nenhum projeto em execução', 'Projetos em execução')));

    // Medições aguardando aprovação
    $colMed = [
        ['label' => 'Projeto', 'render' => fn ($m) => $m->obra_nome],
        ['label' => 'Nº', 'nowrap' => true, 'render' => fn ($m) => (string) (int) $m->numero],
        ['label' => 'Valor', 'nowrap' => true, 'render' => fn ($m) => 'R$ ' . obraNumero($m->valor_medido)],
        ['label' => 'Ver', 'align' => 'right', 'nowrap' => true, 'render' => fn ($m) => component('button', ['label' => 'Ver medição de ' . $m->obra_nome, 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('obras/visualizar/' . $m->obra_id) . '#medicao'])],
    ];
    echo componenteConteudo($bloco('Medições aguardando aprovação', $medicoes_abertas ? $plural(count($medicoes_abertas), 'medição', 'medições') : 'nenhuma pendente', $tabela($colMed, $medicoes_abertas, 'Nenhuma medição pendente', 'Medições aguardando aprovação (medição é a cobrança parcial do que foi executado)')));

    // Registros do dia recentes
    $colRdo = [
        ['label' => 'Data', 'nowrap' => true, 'render' => fn ($r) => obraDataBr($r->data)],
        ['label' => 'Projeto', 'render' => fn ($r) => component('link', ['label' => $r->obra_nome, 'href' => site_url('obras/visualizar/' . $r->obra_id) . '#rdo'])],
        ['label' => 'Nº', 'nowrap' => true, 'hide_until' => 'md', 'render' => fn ($r) => (string) (int) $r->numero],
        ['label' => 'Condição', 'nowrap' => true, 'hide_until' => 'md', 'render' => fn ($r) => $condicoes[$r->condicao] ?? (string) $r->condicao],
        ['label' => 'Responsável', 'hide_until' => 'lg', 'render' => fn ($r) => $r->responsavel],
    ];
    echo componenteConteudo($bloco('Registros do dia recentes', $rdos_recentes ? $plural(count($rdos_recentes), 'registro', 'registros') : 'nenhum', $tabela($colRdo, $rdos_recentes, 'Nenhum registro do dia ainda', 'Registros do dia recentes')));

    // Outros números
    $outros = new HtmlSeguro('<div class="grid gap-4 p-4 sm:grid-cols-3">'
        . component('kpi-card', ['label' => 'Projetos cadastrados', 'value' => (string) (int) $kpis['total'], 'icon' => 'folder-open', 'accent' => 'progress'])
        . component('kpi-card', ['label' => 'Concluídos', 'value' => (string) (int) $kpis['concluidas'], 'icon' => 'circle-check', 'accent' => 'info'])
        . component('kpi-card', ['label' => 'Material do cliente (custódia)', 'value' => obraNumero($kpis['custodia_cliente'], 0), 'icon' => 'package', 'accent' => 'neutral'])
        . '</div>');
    echo componenteConteudo($bloco('Outros números', (int) $kpis['total'] . ' projetos, ' . (int) $kpis['concluidas'] . ' concluídos', $outros));
    ?>
</div>
