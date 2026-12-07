<?php
/**
 * Contrato: dados, SLA por prioridade, mensalidades geradas e OS vinculadas.
 *
 * @var object       $contrato
 * @var list<object> $slas
 * @var list<object> $ordens
 * @var list<object> $faturas
 * @var string       $mesAtual
 * @var bool         $jaFaturadoMes
 * @var array{editar: bool, faturar: bool} $pode
 */
$tipos = ['mensal' => 'Mensal', 'trimestral' => 'Trimestral', 'semestral' => 'Semestral', 'anual' => 'Anual'];
$statusRotulos = ['ativo' => 'Ativo', 'suspenso' => 'Suspenso', 'encerrado' => 'Encerrado'];
$statusVariante = ['ativo' => 'success', 'suspenso' => 'warning', 'encerrado' => 'danger'];

// Estado do SLA de solução de uma OS, para a pill da lista.
$slaPill = function ($os) {
    $abertos = ! in_array($os->status, ['Finalizado', 'Faturado', 'Cancelado'], true);
    if (! empty($os->sla_solucao_em)) {
        $ok = empty($os->sla_solucao_prazo) || strtotime($os->sla_solucao_em) <= strtotime($os->sla_solucao_prazo);

        return component('pill-status', $ok ? ['label' => 'No prazo', 'variant' => 'success'] : ['label' => 'Fora do prazo', 'variant' => 'danger']);
    }
    if (! empty($os->sla_solucao_prazo)) {
        if ($abertos && strtotime($os->sla_solucao_prazo) < time()) {
            return component('pill-status', ['label' => 'Estourado', 'variant' => 'danger']);
        }

        return component('pill-status', ['label' => 'Em andamento', 'variant' => 'progress']);
    }

    return '—';
};

$dados = [
    'Código' => $contrato->codigo ?: '#' . $contrato->idContrato,
    'Cliente' => $contrato->nomeCliente ?: '—',
    'Periodicidade' => $tipos[$contrato->tipo] ?? $contrato->tipo,
    'Valor' => 'R$ ' . obraNumero($contrato->valor),
    'Vencimento' => 'Todo dia ' . (int) $contrato->dia_vencimento,
    'Vigência' => obraDataBr($contrato->data_inicio) . ' a ' . obraDataBr($contrato->data_fim),
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="font-display text-heading-xl text-text"><?= e($contrato->descricao) ?></h1>
            <p class="text-caption text-muted">Dados do contrato, SLA, mensalidades geradas e OS vinculadas.</p>
        </div>
        <?php if ($pode['editar']) { ?>
            <?= component('button', ['label' => 'Editar', 'icon' => 'pencil', 'variant' => 'outline', 'href' => site_url('contratos/editar/' . $contrato->idContrato)]) ?>
        <?php } ?>
    </header>

    <?php $this->load->view('contratos/_nav', ['contrato_menu' => 'contratos']); ?>

    <div class="grid gap-4 lg:grid-cols-5">
        <div class="flex flex-col gap-4 lg:col-span-2">
            <?= component('card', [
                'title' => 'Dados do contrato',
                'body' => new HtmlSeguro((static function () use ($dados, $contrato, $statusRotulos, $statusVariante) {
                    ob_start(); ?>
                    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-body-md">
                        <?php foreach ($dados as $rotulo => $valor) { ?>
                            <dt class="text-label-md text-muted"><?= e($rotulo) ?></dt>
                            <dd class="text-text"><?= e($valor) ?></dd>
                        <?php } ?>
                        <dt class="text-label-md text-muted">Status</dt>
                        <dd><?= component('pill-status', ['label' => $statusRotulos[$contrato->status] ?? (string) $contrato->status, 'variant' => $statusVariante[$contrato->status] ?? 'neutral']) ?></dd>
                        <?php if (! empty($contrato->observacoes)) { ?>
                            <dt class="text-label-md text-muted">Observações</dt>
                            <dd class="text-text whitespace-pre-line"><?= e($contrato->observacoes) ?></dd>
                        <?php } ?>
                    </dl>
                    <?php return (string) ob_get_clean();
                })()),
            ]) ?>

            <?= component('card', [
                'title' => 'SLA por prioridade',
                'padded' => false,
                'body' => component('data-table', [
                    'columns' => [
                        ['label' => 'Prioridade', 'render' => fn ($s) => $s->prioridade],
                        ['label' => 'Resposta', 'render' => fn ($s) => (int) $s->resposta_horas . 'h'],
                        ['label' => 'Solução', 'render' => fn ($s) => (int) $s->solucao_horas . 'h'],
                    ],
                    'rows' => $slas,
                    'dense' => true,
                    'class' => 'border-0 rounded-none',
                    'empty' => component('empty-state', ['title' => 'SLA não definido', 'class' => 'border-0']),
                ]),
            ]) ?>
        </div>

        <div class="flex flex-col gap-4 lg:col-span-3">
            <section class="flex flex-col gap-3 rounded-xl border border-border bg-surface p-4 sm:p-6" aria-labelledby="titulo-faturamento">
                <h2 id="titulo-faturamento" class="text-heading-sm text-text">Faturamento (mensalidades)</h2>
                <?php if ($pode['faturar']) { ?>
                    <form method="post" action="<?= e(site_url('contratos/faturar')) ?>" class="flex flex-wrap items-end gap-3">
                        <?= componenteConteudo(obraCampoCsrf()) ?>
                        <input type="hidden" name="idContrato" value="<?= e($contrato->idContrato) ?>">
                        <?= component('input', ['name' => 'competencia', 'label' => 'Competência', 'type' => 'month', 'value' => date('Y-m')]) ?>
                        <?= component('button', ['label' => 'Gerar mensalidade', 'icon' => 'plus', 'type' => 'submit', 'disabled' => (bool) $jaFaturadoMes, 'attrs' => $jaFaturadoMes ? ['title' => 'Já faturado neste mês'] : []]) ?>
                        <?php if ($jaFaturadoMes) { ?>
                            <p class="text-caption text-warning-ink">Competência <?= e($mesAtual) ?> já gerada.</p>
                        <?php } ?>
                    </form>
                    <p class="text-caption text-muted">A mensalidade entra como <strong class="font-semibold text-text">receita a receber</strong> em Lançamentos. De lá você pode emitir Boleto/PIX (Cora) normalmente.</p>
                <?php } ?>
                <?= component('data-table', [
                    'columns' => [
                        ['label' => 'Descrição', 'class' => 'min-w-40', 'render' => fn ($l) => $l->descricao],
                        ['label' => 'Vencimento', 'nowrap' => true, 'render' => fn ($l) => obraDataBr($l->data_vencimento)],
                        ['label' => 'Valor', 'nowrap' => true, 'render' => fn ($l) => 'R$ ' . obraNumero($l->valor)],
                        ['label' => 'Situação', 'nowrap' => true, 'render' => fn ($l) => component('pill-status', $l->baixado ? ['label' => 'Recebido', 'variant' => 'success'] : ['label' => 'Em aberto', 'variant' => 'warning'])],
                    ],
                    'rows' => $faturas,
                    'caption' => 'Mensalidades geradas',
                    'empty' => component('empty-state', ['title' => 'Nenhuma mensalidade gerada ainda', 'icon' => 'banknote', 'class' => 'border-0']),
                ]) ?>
            </section>

            <section class="flex flex-col gap-3" aria-labelledby="titulo-os">
                <h2 id="titulo-os" class="text-heading-sm text-text">Ordens de serviço do contrato</h2>
                <?= component('data-table', [
                    'columns' => [
                        ['label' => 'OS', 'nowrap' => true, 'render' => fn ($o) => '#' . (int) $o->idOs],
                        ['label' => 'Status', 'nowrap' => true, 'render' => fn ($o) => $o->status],
                        ['label' => 'Prioridade', 'nowrap' => true, 'hide_until' => 'md', 'render' => fn ($o) => $o->prioridade ?: '—'],
                        ['label' => 'Prazo solução', 'nowrap' => true, 'hide_until' => 'md', 'render' => fn ($o) => obraDataHoraBr($o->sla_solucao_prazo)],
                        ['label' => 'SLA', 'nowrap' => true, 'render' => fn ($o) => $slaPill($o)],
                        ['label' => 'Abrir', 'align' => 'right', 'nowrap' => true, 'render' => fn ($o) => component('button', ['label' => 'Abrir OS ' . (int) $o->idOs, 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os/visualizar/' . $o->idOs)])],
                    ],
                    'rows' => $ordens,
                    'caption' => 'Ordens de serviço do contrato',
                    'empty' => component('empty-state', ['title' => 'Nenhuma OS vinculada', 'message' => 'Amarre uma OS a este contrato na tela de edição da OS.', 'icon' => 'wrench', 'class' => 'border-0']),
                ]) ?>
            </section>
        </div>
    </div>
</div>
