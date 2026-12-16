<?php
/**
 * Página do projeto: cabeçalho com fase e próximo passo, e as abas Resumo,
 * Planejamento, Pontos, Execução, Material e Financeiro (obras/partes/*).
 * O módulo obras/visualizar liga abas, buscas, seleção de pontos e detalhes.
 */
$this->load->helper('tecnico_ui');

$perm = fn ($p) => $this->permission->checkPermission($this->session->userdata('permissao'), $p);
$fmt = static fn ($v) => number_format((float) $v, 2, ',', '.');
$data_br = static fn ($d) => (! empty($d) && $d !== '0000-00-00') ? date('d/m/Y', strtotime($d)) : '—';
$csrf = new HtmlSeguro('<input type="hidden" name="' . e($this->security->get_csrf_token_name()) . '" value="' . e($this->security->get_csrf_hash()) . '">');
$condicoesRdo = ['praticavel' => 'Normal', 'parcial' => 'Impedimento parcial', 'impraticavel' => 'Sem acesso'];
$statusLabels = ['planejamento' => 'Planejamento', 'em_execucao' => 'Em execução', 'paralisada' => 'Paralisada', 'concluida' => 'Concluída', 'entregue' => 'Entregue', 'cancelada' => 'Cancelada'];
$statusVariantes = ['planejamento' => 'info', 'em_execucao' => 'success', 'paralisada' => 'warning', 'concluida' => 'info', 'entregue' => 'success', 'cancelada' => 'danger'];
$coresOs = ['Aberto' => 'info', 'Orçamento' => 'neutral', 'Em Andamento' => 'warning', 'Aguardando peças' => 'warning', 'Finalizado' => 'success', 'Faturado' => 'success', 'Cancelado' => 'danger'];

// Classes antigas dos selos (sucesso, alerta...) para as variantes do pill-status e as cores do painel de pontos.
$variante = static fn (string $classe) => ['sucesso' => 'success', 'alerta' => 'warning', 'perigo' => 'danger', 'info' => 'info', 'progresso' => 'progress', 'neutro' => 'neutral', 'success' => 'success', 'warning' => 'warning', 'danger' => 'danger', 'neutral' => 'neutral', 'progress' => 'progress'][$classe] ?? 'neutral';
$classePonto = static fn (string $classe) => [
    'success' => 'bg-success-soft text-success-ink', 'warning' => 'bg-warning-soft text-warning-ink', 'danger' => 'bg-danger-soft text-danger-ink',
    'info' => 'bg-info-soft text-info-ink', 'progress' => 'bg-progress-soft text-progress-ink', 'neutral' => 'bg-neutral-soft text-neutral-ink',
][$variante($classe)];

$ptEdita = $perm('eObras');
$ptMuda = $ptEdita || ! empty($pode_executar);
$planOk = ! empty($plan_ativo) && $ptEdita;
$verValor = $perm('vObraCusto');
$ptFiltrado = ($pontos_filtro['tipo'] !== '' || $pontos_filtro['status'] !== ''
    || ($pontos_filtro['aguardando'] ?? '') !== '' || ($pontos_filtro['resp'] ?? '') !== '');
$ptTestados = (int) ($pontos_resumo['por_status']['testado'] ?? 0);

$etapasSemOs = [];
foreach ($etapas as $_e) {
    if (empty($osPorEtapa[$_e->idEtapa])) {
        $etapasSemOs[] = $_e;
    }
}
$opcoesTecnicosDisp = [];
foreach ($usuarios_disponiveis as $ud) {
    $opcoesTecnicosDisp[(string) (int) $ud->idUsuarios] = $ud->nome;
}

$endereco = trim(trim((string) $obra->logradouro . ' ' . (string) $obra->numero) . ($obra->cidade ? ' - ' . $obra->cidade . ($obra->uf ? '/' . $obra->uf : '') : ''), ' ,-/');

// Botão do guia: aba (#aba-x) vai para a aba; modal (#modal-x) abre o modal se o usuário pode usar; senão ''.
$botaoAlvo = static function (string $alvo, string $rotulo, string $variante = 'outline', ?string $icone = null) use ($ptEdita, $planOk, $pode_executar) {
    if ($alvo === '' || $rotulo === '') {
        return '';
    }
    if (strpos($alvo, '#aba-') === 0) {
        $aba = substr($alvo, 5);

        return component('button', ['label' => $rotulo, 'icon' => $icone, 'variant' => $variante, 'href' => '#' . $aba, 'class' => 'min-h-11', 'attrs' => ['data-ir-aba' => $aba]]);
    }
    $ok = ['#modal-lote' => $ptEdita, '#modal-os-lote' => $planOk, '#modal-registro' => ! empty($pode_executar)];
    if (empty($ok[$alvo])) {
        return '';
    }

    return component('button', ['label' => $rotulo, 'icon' => $icone, 'variant' => $variante, 'type' => 'button', 'class' => 'min-h-11', 'attrs' => ['data-modal-abrir' => substr($alvo, 1)]]);
};

$fasePasso = (int) $guia['fase'];
$trilho = [1 => 'Montar', 2 => 'Planejar', 3 => 'Executar', 4 => 'Entregar'];
$projetoEncerrado = in_array($obra->status, ['concluida', 'entregue'], true);

// Sugestao de concluir etapa (ADR-015 fase 4): OS da etapa todas terminadas, mas ainda
// há ponto sem teste. Enquanto existir, ela vira o proximo passo da faixa.
$etapaSugeridaDestaque = $etapasSugestoesConcluir ? reset($etapasSugestoesConcluir) : null;
if ($etapaSugeridaDestaque && ! $projetoEncerrado) {
    $guia['texto'] = 'Todas as OS da etapa "' . $etapaSugeridaDestaque['etapa_nome'] . '" terminaram, mas '
        . (int) $etapaSugeridaDestaque['pontos_pendentes'] . ' ponto(s) ainda não foram testados.';
    $guia['alvo'] = '#aba-planejamento';
    $guia['botao_rotulo'] = 'Ver etapa';
    // ja houve OS terminada: o projeto esta em execucao, nao mais planejando
    $fasePasso = max($fasePasso, 3);
}

// Acao principal do topo: registrar execucao quando em execucao e pode executar; senao o proximo passo.
if ($obra->status === 'em_execucao' && ! empty($pode_executar)) {
    $acaoTopo = $botaoAlvo('#modal-registro', 'Registrar execução', 'primary', 'circle-check');
} else {
    $acaoTopo = $botaoAlvo($guia['alvo'], $guia['botao_rotulo'], 'primary');
}
$botaoPasso = $botaoAlvo($guia['alvo'], $guia['botao_rotulo'], 'outline');

$abas = [
    ['resumo', 'Resumo', null],
    ['planejamento', 'Planejamento', (string) count($etapas)],
    ['pontos', 'Pontos', $pontos_resumo['total'] > 0 ? $ptTestados . '/' . (int) $pontos_resumo['total'] : null],
    ['execucao', 'Execução', null],
    ['material', 'Material', null],
    ['financeiro', 'Financeiro', null],
];
$linkMenu = 'flex min-h-11 w-full items-center gap-2 rounded-md px-3 text-left text-body-md text-text hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring';
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('obras/visualizar') ?>>

    <header class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="font-display text-heading-xl text-text"><?= e($obra->nome) ?><?= $obra->codigo ? ' ' : '' ?><?php if ($obra->codigo) { ?><small class="text-body-md font-normal text-muted">#<?= e($obra->codigo) ?></small><?php } ?></h1>
            <?= component('pill-status', ['label' => $statusLabels[$obra->status] ?? (string) $obra->status, 'variant' => $statusVariantes[$obra->status] ?? 'neutral']) ?>
        </div>
        <div class="flex items-start gap-2">
            <?= componenteConteudo($acaoTopo) ?>
            <details data-menu-mais class="relative">
                <summary class="inline-flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-md border border-input px-4 text-button-cap text-text hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring" aria-label="Mais ações do projeto"><?= icon('menu', ['class' => 'size-5']) ?>Mais</summary>
                <ul class="absolute right-0 z-30 mt-1 flex w-72 flex-col rounded-xl border border-border bg-surface p-1 shadow-overlay">
                    <?php if ($perm('eObras')) { ?><li><a class="<?= e($linkMenu) ?>" href="<?= e(site_url('obras/editar/' . $obra->idObra)) ?>"><?= icon('pencil', ['class' => 'size-4']) ?>Editar projeto</a></li><?php } ?>
                    <li><a class="<?= e($linkMenu) ?>" href="<?= e(site_url('obras/asbuilt/' . (int) $obra->idObra)) ?>" target="_blank" rel="noopener"><?= icon('printer', ['class' => 'size-4']) ?>Documentação final (as-built)</a></li>
                    <?php if ($perm('vObras')) { ?>
                        <li><a class="<?= e($linkMenu) ?>" href="<?= e(site_url('relatorioprojetos') . '?tipo=semanal&obra_id=' . (int) $obra->idObra . '&imprimir=1') ?>" target="_blank" rel="noopener"><?= icon('printer', ['class' => 'size-4']) ?>Imprimir relatório da semana</a></li>
                        <li><a class="<?= e($linkMenu) ?>" href="<?= e(site_url('relatorioprojetos') . '?tipo=mensal&obra_id=' . (int) $obra->idObra . '&imprimir=1') ?>" target="_blank" rel="noopener"><?= icon('printer', ['class' => 'size-4']) ?>Imprimir relatório do mês</a></li>
                    <?php } ?>
                    <?php if ($perm('rObraMaterial')) { ?><li><a class="<?= e($linkMenu) ?>" href="<?= e(site_url('obramaterial/receber/' . $obra->idObra)) ?>"><?= icon('download', ['class' => 'size-4']) ?>Receber material</a></li><?php } ?>
                    <?php if ($perm('sObraMaterial')) { ?><li><a class="<?= e($linkMenu) ?>" href="<?= e(site_url('obramaterial/entregar/' . $obra->idObra)) ?>"><?= icon('upload', ['class' => 'size-4']) ?>Entregar material</a></li><?php } ?>
                    <?php if ($ptEdita) { ?><li><button type="button" class="<?= e($linkMenu) ?>" data-modal-abrir="modal-vincular-os"><?= icon('link', ['class' => 'size-4']) ?>Vincular OS existente</button></li><?php } ?>
                    <li><a class="<?= e($linkMenu) ?>" href="<?= e(site_url('obras/gerenciar')) ?>"><?= icon('chevron-left', ['class' => 'size-4']) ?>Voltar para Projetos</a></li>
                    <?php if ($perm('dObras')) { ?><li class="mt-1 border-t border-border pt-1"><button type="button" class="<?= e($linkMenu) ?> text-danger-ink" data-modal-abrir="excluir-projeto"><?= icon('trash-2', ['class' => 'size-4']) ?>Excluir projeto</button></li><?php } ?>
                </ul>
            </details>
        </div>
    </header>

    <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-body-md text-muted">
        <span class="inline-flex items-center gap-1.5"><?= icon('user', ['class' => 'size-4']) ?><?= e($obra->nomeCliente ?: 'Sem cliente') ?></span>
        <span class="inline-flex items-center gap-1.5"><?= icon('wrench', ['class' => 'size-4']) ?><?= e($obra->responsavel ?: 'Sem técnico responsável') ?></span>
        <?php if ($endereco !== '') { ?><span class="inline-flex items-center gap-1.5"><?= icon('map-pin', ['class' => 'size-4']) ?><?= e($endereco) ?></span><?php } ?>
        <?= component('pill-status', ['label' => (string) $prazo['texto'], 'variant' => $variante((string) $prazo['classe']), 'dot' => false]) ?>
    </p>

    <ol class="grid grid-cols-4 gap-2" aria-label="Fases do projeto">
        <?php foreach ($trilho as $n => $rot) {
            $estado = $projetoEncerrado ? 'feito' : ($fasePasso === 0 ? 'futuro' : ($n < $fasePasso ? 'feito' : ($n === $fasePasso ? 'atual' : 'futuro'))); ?>
            <li class="flex items-center gap-2 rounded-lg border px-3 py-2 text-caption <?= e($estado === 'atual' ? 'border-primary bg-primary-tint font-semibold text-text' : ($estado === 'feito' ? 'border-border bg-surface-subtle text-text' : 'border-border text-muted')) ?>"<?= $estado === 'atual' ? ' aria-current="step"' : '' ?>>
                <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-surface text-label-md"><?= $estado === 'feito' ? icon('check', ['class' => 'size-4']) : (int) $n ?></span>
                <span><?= e($rot) ?></span>
            </li>
        <?php } ?>
    </ol>

    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-surface p-4">
        <p class="text-body-md text-text"><strong class="font-semibold"><?= $projetoEncerrado || $fasePasso === 0 ? 'Situação' : 'Próximo passo' ?>:</strong> <span class="text-muted"><?= e($guia['texto']) ?></span></p>
        <?= componenteConteudo($botaoPasso) ?>
    </div>

    <nav class="-mx-1 flex gap-1 overflow-x-auto px-1" role="tablist" aria-label="Seções do projeto">
        <?php foreach ($abas as [$id, $rotulo, $contagem]) { ?>
            <a href="#<?= e($id) ?>" role="tab" data-aba="<?= e($id) ?>" aria-selected="false" class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-full border border-border px-4 text-label-md whitespace-nowrap text-muted hover:text-text focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring"><?= e($rotulo) ?><?php if ($contagem !== null) { ?> <span class="rounded-full bg-surface-subtle px-1.5 text-caption text-muted"><?= e($contagem) ?></span><?php } ?></a>
        <?php } ?>
    </nav>

    <section data-painel="resumo" role="tabpanel" aria-label="Resumo"><?php include APPPATH . 'views/obras/partes/resumo.php'; ?></section>
    <section data-painel="planejamento" role="tabpanel" aria-label="Planejamento" hidden><?php include APPPATH . 'views/obras/partes/planejamento.php'; ?></section>
    <section data-painel="pontos" role="tabpanel" aria-label="Pontos" hidden><?php include APPPATH . 'views/obras/partes/pontos.php'; ?></section>
    <section data-painel="execucao" role="tabpanel" aria-label="Execução" hidden><?php include APPPATH . 'views/obras/partes/execucao.php'; ?></section>
    <section data-painel="material" role="tabpanel" aria-label="Material" hidden><?php include APPPATH . 'views/obras/partes/material.php'; ?></section>
    <section data-painel="financeiro" role="tabpanel" aria-label="Financeiro" hidden><?php include APPPATH . 'views/obras/partes/financeiro.php'; ?></section>
</div>

<?php include APPPATH . 'views/obras/partes/modais.php'; ?>

<?php if ($perm('dObras')) { ?>
    <form id="form-excluir-projeto" action="<?= e(site_url('obras/excluir')) ?>" method="post" hidden>
        <?= componenteConteudo($csrf) ?>
        <input type="hidden" name="idObra" value="<?= (int) $obra->idObra ?>">
    </form>
    <?= component('modal-confirm', ['id' => 'excluir-projeto', 'title' => 'Excluir projeto?', 'message' => 'Etapas, pontos e registros dele também serão removidos. Essa ação não pode ser desfeita.', 'confirm_label' => 'Excluir projeto', 'confirm_attrs' => ['form' => 'form-excluir-projeto']]) ?>
<?php } ?>
