<?php
/**
 * Central de Atendimento (Os::atribuir): distribui chamados entre técnicos,
 * agenda visitas e lista as OS não realizadas.
 *
 * Filtros na query string (GET). Atribuir e remover técnico são POST com CSRF
 * (formulários dos modais); a troca de status e a resolução de "não realizada"
 * passam por post() em assets/js/modules/os/central.js.
 *
 * @var list<object>          $ordens
 * @var list<object>          $naoRealizadas
 * @var string                $aba
 * @var array<string, int>    $kpis
 * @var list<object>          $tecnicos
 * @var array<int, array>     $cargaTecnicos
 * @var int                   $tecnicoFiltro
 * @var list<string>          $statusDisponiveis
 * @var array                 $paginacao
 */
$aba = $aba ?? 'todos';
$ordens = is_array($ordens ?? null) ? $ordens : [];
$naoRealizadas = is_array($naoRealizadas ?? null) ? $naoRealizadas : [];
$kpis = array_merge(['total' => 0, 'sem_tecnico' => 0, 'em_atendimento' => 0, 'aguardando' => 0, 'nao_realizadas' => 0, 'finalizados' => 0, 'atrasados' => 0, 'hoje' => 0], $kpis ?? []);
$statusDisponiveis = is_array($statusDisponiveis ?? null) ? $statusDisponiveis : [];
$tecnicos = array_values(array_filter(is_array($tecnicos ?? null) ? $tecnicos : [], 'is_object'));
$cargaTecnicos = is_array($cargaTecnicos ?? null) ? $cargaTecnicos : [];
$tecnicoFiltro = (int) ($tecnicoFiltro ?? 0);
$busca = (string) ($busca ?? '');
$data_de = (string) ($data_de ?? '');
$data_ate = (string) ($data_ate ?? '');

$abas = [
    'todos' => 'Todos abertos',
    'sem_tecnico' => 'Sem técnico',
    'em_atendimento' => 'Em atendimento',
    'atrasados' => 'Atrasados',
    'hoje' => 'Agendados hoje',
    'nao_realizadas' => 'Não realizadas',
    'finalizados' => 'Finalizados',
];
$base = site_url('os/atribuir');
$temFiltro = $busca !== '' || $data_de !== '' || $data_ate !== '' || $tecnicoFiltro > 0;
$agoraTs = time();
$hojeIni = strtotime(date('Y-m-d') . ' 00:00:00');
$hojeFim = strtotime(date('Y-m-d') . ' 23:59:59');
$maxCarga = 1;
foreach ($cargaTecnicos as $c) {
    $maxCarga = max($maxCarga, (int) $c['abertas']);
}
$qTec = $tecnicoFiltro > 0 ? '&tecnico=' . $tecnicoFiltro : '';

$kpiLista = [
    ['todos', 'Chamados abertos', 'list', 'neutral', $kpis['total']],
    ['sem_tecnico', 'Sem técnico', 'user-x', 'warning', $kpis['sem_tecnico']],
    ['atrasados', 'Atrasados', 'circle-alert', 'warning', $kpis['atrasados']],
    ['hoje', 'Agendados hoje', 'calendar', 'info', $kpis['hoje']],
    ['em_atendimento', 'Em atendimento', 'user-check', 'progress', $kpis['em_atendimento']],
    ['nao_realizadas', 'Não realizadas', 'rotate-ccw', 'warning', $kpis['nao_realizadas']],
    ['finalizados', 'Finalizados', 'circle-check', 'success', $kpis['finalizados']],
];
$opcoesTecnicos = [];
foreach ($tecnicos as $t) {
    $opcoesTecnicos[(string) (int) $t->idUsuarios] = $t->nome . ($t->email ? ' (' . $t->email . ')' : '');
}
$csrfNome = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('os/central') ?> data-url-base="<?= e(site_url('os')) ?>">
    <?php
    $botoesCabecalho = [];
if ($this->permission->checkPermission($this->session->userdata('permissao'), 'aOs')) {
    $botoesCabecalho[] = component('button', ['label' => 'Nova OS', 'icon' => 'plus', 'variant' => 'success', 'href' => site_url('os/adicionar')]);
}
$botoesCabecalho[] = component('button', ['label' => 'Agenda', 'icon' => 'calendar', 'variant' => 'teal', 'href' => site_url('agenda')]);
echo component('page-header', [
    'icon' => 'users',
    'title' => 'Central de Atendimento',
    'subtitle' => 'Distribua chamados entre os técnicos, agende visitas e acompanhe o que está atrasado ou marcado para hoje.',
    'actions' => $botoesCabecalho,
]);
$tonsKpi = ['neutral' => 'text-text', 'warning' => 'text-warning-ink', 'info' => 'text-info-ink', 'progress' => 'text-progress-ink', 'success' => 'text-success-ink', 'danger' => 'text-danger-ink'];
$kpiTile = static function (string $rotulo, string $icone, string $tom, int $valor, ?string $href, bool $ativo, ?string $legenda = null) use ($tonsKpi): HtmlSeguro {
    componenteCapturaInicio(); ?>
        <<?= $href !== null ? 'a href="' . e($href) . '"' : 'div' ?> class="flex flex-col gap-1 rounded-lg border bg-surface p-3 shadow-card <?= $ativo ? 'border-primary ring-1 ring-primary' : 'border-border' ?> <?= $href !== null ? 'hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring' : '' ?>"<?= $ativo ? ' aria-current="true"' : '' ?>>
            <span class="flex items-center gap-1.5 text-caption font-medium uppercase text-muted"><?= icon($icone, ['class' => 'size-3.5']) ?><?= e($rotulo) ?></span>
            <span class="font-display text-heading-lg <?= e($tonsKpi[$tom] ?? 'text-text') ?>"><?= (int) $valor ?></span>
            <?php if ($legenda !== null) { ?><span class="text-caption text-muted"><?= e($legenda) ?></span><?php } ?>
        </<?= $href !== null ? 'a' : 'div' ?>>
        <?php
    return componenteCapturaFim(); // marcação própria, valores escapados
};
?>

    <div class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-8">
        <?php foreach ($kpiLista as [$chave, $rotulo, $icone, $acento, $valor]) { ?>
            <?= componenteConteudo($kpiTile($rotulo, $icone, $chave === 'atrasados' ? 'danger' : $acento, (int) $valor, $base . '?aba=' . $chave . $qTec, $aba === $chave)) ?>
        <?php } ?>
        <?= componenteConteudo($kpiTile('Aguardando', 'clock', 'neutral', (int) $kpis['aguardando'], null, false, 'Orçamento, negociação, aprovado, peças')) ?>
    </div>

    <?php if ($tecnicos !== []) { ?>
        <section aria-labelledby="carga-titulo" class="flex flex-col gap-2">
            <h2 id="carga-titulo" class="text-heading-md text-text">Carga por técnico</h2>
            <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <?php foreach ($tecnicos as $t) {
                    $tid = (int) $t->idUsuarios;
                    $abertas = (int) ($cargaTecnicos[$tid]['abertas'] ?? 0);
                    $hojeT = (int) ($cargaTecnicos[$tid]['hoje'] ?? 0);
                    $pct = (int) round($abertas / $maxCarga * 100);
                    $ativo = $tecnicoFiltro === $tid;
                    $href = $base . '?aba=' . $aba . ($ativo ? '' : '&tecnico=' . $tid);
                    ?>
                    <li>
                        <a href="<?= e($href) ?>" class="block rounded-xl border bg-surface p-3 hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring <?= $ativo ? 'border-primary bg-primary-tint' : 'border-border' ?>" title="<?= e($ativo ? 'Remover filtro deste técnico' : 'Ver chamados de ' . $t->nome) ?>"<?= $ativo ? ' aria-current="true"' : '' ?>>
                            <span class="flex items-center justify-between gap-2 text-label-md text-text <?= $ativo ? 'font-semibold' : '' ?>">
                                <span class="inline-flex items-center gap-1.5"><?= icon('user', ['class' => 'size-4']) ?><?= e($t->nome) ?></span>
                                <span><?= (int) $abertas ?></span>
                            </span>
                            <span class="mt-0.5 block text-caption text-muted"><?= (int) $abertas ?> aberta(s) · <?= (int) $hojeT ?> hoje</span>
                            <progress class="mt-2 h-1.5 w-full" max="100" value="<?= (int) $pct ?>" aria-label="Carga de <?= e($t->nome) ?>"></progress>
                        </a>
                    </li>
                <?php } ?>
            </ul>
        </section>
    <?php } ?>

    <form method="get" action="<?= e($base) ?>" role="search" aria-label="Filtrar chamados" class="grid items-end gap-3 rounded-xl border border-border bg-surface-subtle p-4 shadow-card sm:grid-cols-2 xl:grid-cols-[12rem_12rem_minmax(0,1fr)_auto_auto]">
        <?= component('select', ['name' => 'aba', 'label' => 'Situação', 'options' => $abas, 'selected' => $aba]) ?>
        <?php if ($aba !== 'nao_realizadas') { ?>
            <?= component('select', ['name' => 'tecnico', 'label' => 'Técnico', 'placeholder' => 'Todos', 'options' => $opcoesTecnicos, 'selected' => $tecnicoFiltro ?: null]) ?>
            <?= component('input', ['name' => 'busca', 'label' => 'Busca', 'type' => 'search', 'value' => $busca, 'placeholder' => 'Cliente, nº da OS ou descrição', 'attrs' => ['maxlength' => 100]]) ?>
            <div class="grid grid-cols-2 gap-2">
                <?= component('input', ['name' => 'data_de', 'label' => 'De', 'type' => 'date', 'value' => $data_de]) ?>
                <?= component('input', ['name' => 'data_ate', 'label' => 'Até', 'type' => 'date', 'value' => $data_ate]) ?>
            </div>
        <?php } ?>
        <div class="flex gap-2">
            <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'blue', 'type' => 'submit']) ?>
            <?php if ($temFiltro) { ?>
                <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => $base . '?aba=' . $aba]) ?>
            <?php } ?>
        </div>
    </form>

    <?php if ($aba === 'nao_realizadas') { ?>
        <?= component('data-table', [
            'caption' => 'Ordens de serviço não realizadas',
            'columns' => [
                ['key' => 'os_id', 'label' => 'OS', 'align' => 'right', 'nowrap' => true],
                ['label' => 'Cliente', 'render' => fn ($n) => ($n->nomeCliente ?? '') . (! empty($n->telefone) ? ' · ' . $n->telefone : '')],
                ['label' => 'Motivo', 'render' => fn ($n) => ($n->motivo_texto ?? '—') . (! empty($n->observacao) ? ' — ' . $n->observacao : '')],
                ['label' => 'Técnico', 'nowrap' => true, 'render' => fn ($n) => $n->nome_tecnico ?? '—'],
                ['label' => 'Registrado em', 'nowrap' => true, 'render' => fn ($n) => ! empty($n->data_registro) ? date('d/m/Y H:i', strtotime($n->data_registro)) : '—'],
                ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => fn ($n) => [
                    component('button', ['label' => 'Reagendar', 'icon' => 'calendar', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'reagendar-os', 'data-valor-ocorrencia' => (string) (int) $n->idOcorrencia, 'data-valor-os' => (string) (int) $n->os_id]]),
                    component('button', ['label' => 'Reabrir', 'icon' => 'rotate-ccw', 'variant' => 'ghost', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'reabrir-os', 'data-valor-ocorrencia' => (string) (int) $n->idOcorrencia, 'data-valor-os' => (string) (int) $n->os_id]]),
                    component('button', ['label' => 'Ver OS ' . (int) $n->os_id, 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os/visualizar/' . (int) $n->os_id)]),
                ]],
            ],
            'rows' => $naoRealizadas,
            'empty' => component('empty-state', ['title' => 'Nenhuma OS em espera', 'message' => 'Não há visitas marcadas como não realizadas.', 'icon' => 'circle-check', 'class' => 'border-0']),
        ]) ?>
    <?php } else { ?>
        <?php if ($ordens === []) { ?>
            <?= component('empty-state', [
                'title' => 'Nenhuma OS encontrada',
                'message' => ($temFiltro || $aba !== 'todos')
                    ? 'Nada corresponde à situação "' . ($abas[$aba] ?? $aba) . '"' . ($temFiltro ? ' com os filtros aplicados.' : '.')
                    : 'Não há chamados abertos no momento.',
                'icon' => ($temFiltro || $aba !== 'todos') ? 'search-x' : 'inbox',
                'action' => ($temFiltro || $aba !== 'todos') ? component('button', ['label' => 'Limpar filtros', 'variant' => 'outline', 'href' => $base . '?aba=todos']) : null,
            ]) ?>
        <?php } else { ?>
            <ul class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
                <?php foreach ($ordens as $os) {
                    $concluido = in_array($os->status, ['Finalizado', 'Faturado', 'Cancelado'], true);
                    $podeMudar = in_array($os->status, $statusDisponiveis, true);
                    $agTs = ! empty($os->data_agendamento) ? strtotime($os->data_agendamento) : false;
                    $atrasado = $agTs && $agTs < $agoraTs && ! $concluido;
                    $ehHoje = $agTs && $agTs >= $hojeIni && $agTs <= $hojeFim && ! $concluido && ! $atrasado;
                    $temTec = ! empty($os->tecnico_responsavel);
                    $idOs = (int) $os->idOs;
                    ?>
                    <li class="flex flex-col gap-2 rounded-xl border border-l-4 bg-surface p-4 shadow-card <?= $atrasado ? 'border-danger border-l-danger' : 'border-border border-l-success' ?>">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-label-md text-text">OS #<?= e(sprintf('%04d', $idOs)) ?></span>
                            <?php if ($podeMudar) { ?>
                                <?= component('select', [
                                    'name' => 'status_' . $idOs,
                                    'label' => 'Status da OS ' . $idOs,
                                    'hide_label' => true,
                                    'options' => array_combine($statusDisponiveis, $statusDisponiveis),
                                    'selected' => $os->status,
                                    'class' => 'max-w-44',
                                    'attrs' => ['data-central-status' => '', 'data-os' => (string) $idOs, 'data-atual' => $os->status],
                                ]) ?>
                            <?php } else { ?>
                                <?= component('pill-status', osStatusPillOs($os->status)) ?>
                            <?php } ?>
                        </div>
                        <p class="text-body-md text-text">
                            <span class="font-medium"><?= e($os->nomeCliente) ?></span>
                            <?php if (! empty($os->telefone)) { ?><span class="block text-caption text-muted"><?= e($os->telefone) ?></span><?php } ?>
                        </p>
                        <p class="min-h-4 text-caption text-muted"><?= e(character_limiter(strip_tags((string) $os->descricaoProduto), 70)) ?></p>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 text-caption text-muted">
                            <span class="inline-flex items-center gap-1"><?= icon('calendar', ['class' => 'size-4']) ?><?= e(dataBr($os->dataInicial) ?: '--') ?></span>
                            <?php if ($agTs) { ?>
                                <span class="inline-flex items-center gap-1"><?= icon('calendar-clock', ['class' => 'size-4']) ?><?= e(date('d/m/Y H:i', $agTs)) ?></span>
                                <?php if ($atrasado) { ?><?= component('pill-status', ['label' => 'Atrasado', 'variant' => 'danger']) ?><?php } ?>
                                <?php if ($ehHoje) { ?><?= component('pill-status', ['label' => 'Hoje', 'variant' => 'info']) ?><?php } ?>
                            <?php } ?>
                            <?= $temTec
                                ? component('pill-status', ['label' => $os->nome_tecnico ?? 'Técnico', 'variant' => 'success'])
                                : component('pill-status', ['label' => 'Sem técnico', 'variant' => 'warning']) ?>
                        </div>
                        <div class="mt-1 flex flex-col items-start gap-2">
                            <?php if (! $concluido) { ?>
                                <?= component('button', [
                                    'label' => $temTec ? 'Agendar ou trocar' : 'Atribuir',
                                    'icon' => $temTec ? 'calendar-clock' : 'user-plus',
                                    'variant' => 'success',
                                    'attrs' => [
                                        'data-modal-abrir' => 'atribuir-tecnico',
                                        'data-valor-os' => (string) $idOs,
                                        'data-valor-cliente' => (string) $os->nomeCliente,
                                        'data-valor-tecnico' => (string) ($os->tecnico_responsavel ?? ''),
                                        'data-valor-tecnico-nome' => (string) ($os->nome_tecnico ?? ''),
                                        'data-valor-agendamento' => $agTs ? date('Y-m-d\TH:i', $agTs) : '',
                                    ],
                                ]) ?>
                            <?php } ?>
                            <?= component('button', ['label' => 'Ver OS', 'icon' => 'eye', 'variant' => 'dark', 'href' => site_url('os/visualizar/' . $idOs), 'attrs' => ['title' => 'Ver OS ' . $idOs]]) ?>
                            <?php if (! $concluido && $temTec) { ?>
                                <?= component('button', ['label' => 'Remover técnico', 'icon' => 'user-x', 'variant' => 'red', 'attrs' => [
                                    'title' => 'Remover técnico da OS ' . $idOs,
                                    'data-modal-abrir' => 'remover-tecnico',
                                    'data-valor-os' => (string) $idOs,
                                    'data-valor-cliente' => (string) $os->nomeCliente,
                                ]]) ?>
                            <?php } ?>
                        </div>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
        <?php if (! empty($paginacao)) { ?>
            <?= component('pagination', $paginacao) ?>
        <?php } ?>
    <?php } ?>
</div>

<form id="form-atribuir-tecnico" method="post" action="<?= e(site_url('os/atribuirTecnicoAction')) ?>" hidden>
    <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfHash) ?>">
    <input type="hidden" name="os_id" value="" data-modal-de="atribuir-tecnico" data-modal-valor="os">
</form>
<?= component('modal', [
    'id' => 'atribuir-tecnico',
    'title' => 'Atribuir técnico',
    'body' => [
        new HtmlSeguro('<p class="mb-4 text-body-md text-text">OS #<strong data-modal-valor="os"></strong> · <span data-modal-valor="cliente"></span></p>'),
        component('select', ['name' => 'tecnico_id', 'label' => 'Técnico responsável', 'placeholder' => 'Selecione um técnico', 'options' => $opcoesTecnicos, 'required' => true, 'id' => 'atribuir-tecnico-id', 'attrs' => ['form' => 'form-atribuir-tecnico', 'data-modal-valor' => 'tecnico']]),
        component('input', ['name' => 'data_agendamento', 'label' => 'Agendar atendimento (data e hora)', 'type' => 'datetime-local', 'help' => 'Opcional. Notifica o técnico com o horário marcado da visita.', 'id' => 'atribuir-agendamento', 'attrs' => ['form' => 'form-atribuir-tecnico', 'data-modal-valor' => 'agendamento']]),
        component('textarea', ['name' => 'observacao', 'label' => 'Observação', 'rows' => 2, 'placeholder' => 'Motivo da atribuição (opcional)', 'id' => 'atribuir-observacao', 'attrs' => ['form' => 'form-atribuir-tecnico']]),
        new HtmlSeguro('<p class="mt-3 text-caption text-muted" data-central-tecnico-atual hidden><strong>Técnico atual:</strong> <span data-modal-valor="tecnico-nome"></span>. Ao atribuir um novo técnico, o atual será substituído.</p>'),
    ],
    'footer' => [
        component('button', ['label' => 'Cancelar', 'variant' => 'outline', 'type' => 'button', 'attrs' => ['data-modal-fechar' => '']]),
        component('button', ['label' => 'Confirmar atribuição', 'icon' => 'check', 'variant' => 'success', 'type' => 'submit', 'attrs' => ['form' => 'form-atribuir-tecnico']]),
    ],
]) ?>

<form id="form-remover-tecnico" method="post" action="<?= e(site_url('os/removerTecnicoAction')) ?>" hidden>
    <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfHash) ?>">
    <input type="hidden" name="os_id" value="" data-modal-de="remover-tecnico" data-modal-valor="os">
</form>
<?= component('modal-confirm', [
    'id' => 'remover-tecnico',
    'title' => 'Remover técnico?',
    'message' => [
        'O técnico deixa de ser responsável pela OS #',
        new HtmlSeguro('<strong data-modal-valor="os"></strong>'),
        ' (',
        new HtmlSeguro('<span data-modal-valor="cliente"></span>'),
        '). ',
        component('textarea', ['name' => 'motivo', 'label' => 'Motivo da remoção', 'rows' => 2, 'placeholder' => 'Opcional', 'id' => 'remover-motivo', 'attrs' => ['form' => 'form-remover-tecnico']]),
    ],
    'confirm_label' => 'Remover',
    'confirm_attrs' => ['form' => 'form-remover-tecnico'],
]) ?>

<?= component('modal', [
    'id' => 'reagendar-os',
    'title' => 'Reagendar OS',
    'body' => [
        new HtmlSeguro('<input type="hidden" data-modal-valor="ocorrencia" id="reagendar-ocorrencia">'),
        new HtmlSeguro('<p class="mb-4 text-body-md text-text">OS #<strong data-modal-valor="os"></strong></p>'),
        component('input', ['name' => 'nova_data', 'label' => 'Nova data de atendimento', 'type' => 'date', 'id' => 'reagendar-data', 'help' => 'A OS volta para a agenda como "Aberto" na data informada.']),
        new HtmlSeguro('<p class="mt-2 text-caption text-danger-ink" data-central-erro hidden></p>'),
    ],
    'footer' => [
        component('button', ['label' => 'Cancelar', 'variant' => 'outline', 'type' => 'button', 'attrs' => ['data-modal-fechar' => '']]),
        component('button', ['label' => 'Confirmar', 'icon' => 'check', 'type' => 'button', 'attrs' => ['data-central-reagendar' => '']]),
    ],
]) ?>

<?= component('modal-confirm', [
    'id' => 'reabrir-os',
    'title' => 'Reabrir a OS?',
    'message' => [
        'A OS #',
        new HtmlSeguro('<strong data-modal-valor="os"></strong>'),
        ' volta para atendimento para ser refeita.',
        new HtmlSeguro('<input type="hidden" data-modal-valor="ocorrencia" id="reabrir-ocorrencia">'),
        new HtmlSeguro('<span class="mt-2 block text-danger-ink" data-central-erro hidden></span>'),
    ],
    'confirm_label' => 'Reabrir',
    'confirm_attrs' => ['type' => 'button', 'data-central-reabrir' => ''],
]) ?>
