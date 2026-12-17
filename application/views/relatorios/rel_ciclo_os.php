<?php
/**
 * Ciclo / faturamento das OS (fork N4m3r): orçamentos de um período separados
 * por situação, com as etapas faturamento, NF e boleto. O formulário é um GET
 * que renderiza o resultado nesta mesma página.
 *
 * O módulo relatorios/ciclo-os liga o autocomplete de cliente e o botão
 * Imprimir. A ação principal é "Gerar" (único button-primary).
 *
 * @var array{dataInicial: ?string, dataFinal: ?string, periodo: string, cliente: ?string, cliente_nome: string} $filtro
 * @var list<object>|null $resultados null enquanto nenhum período foi informado
 * @var array|null        $resumo     Totais de Relatorios::resumirCicloOs()
 */
$periodos = [
    'abertura' => 'Data de abertura',
    'aprovacao' => 'Data de aprovação',
    'aceite' => 'Data de aceite',
    'nf' => 'Data de emissão da NF',
];
$formatarData = static function ($d, bool $comHora = false): string {
    if (empty($d) || str_starts_with((string) $d, '0000-00-00')) {
        return '—';
    }

    return date($comHora ? 'd/m/Y H:i' : 'd/m/Y', strtotime((string) $d));
};
$dinheiro = static fn ($v): string => 'R$ ' . number_format((float) $v, 2, ',', '.');
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$clienteId = (string) ($filtro['cliente'] ?? '');
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('relatorios/ciclo-os') ?>>
    <header>
        <h1 class="font-display text-heading-xl text-text">Ciclo e faturamento das OS</h1>
        <p class="text-caption text-muted">Orçamentos por período: veja quanto tempo leva da abertura à aprovação, ao aceite e à nota fiscal.</p>
    </header>

    <section class="<?= e($caixa) ?>" aria-labelledby="secao-filtro">
        <h2 id="secao-filtro" class="sr-only">Filtros</h2>
        <form method="get" action="<?= e(site_url('relatorios/cicloFaturamento')) ?>" class="flex flex-col gap-4" aria-label="Ciclo e faturamento das OS">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <?= component('input', ['name' => 'dataInicial', 'label' => 'Data de', 'type' => 'date', 'value' => $filtro['dataInicial'] ?: null]) ?>
                <?= component('input', ['name' => 'dataFinal', 'label' => 'Até', 'type' => 'date', 'value' => $filtro['dataFinal'] ?: null]) ?>
                <?= component('select', ['name' => 'periodo', 'label' => 'Período por', 'options' => $periodos, 'selected' => $filtro['periodo']]) ?>
                <div class="relative" data-autocomplete="<?= e(site_url('os/autoCompleteCliente')) ?>" data-autocomplete-alvo="<?= e(componenteId('cliente')) ?>" data-autocomplete-min="2">
                    <?= component('input', ['name' => 'cliente_texto', 'label' => 'Cliente', 'value' => ($filtro['cliente_nome'] ?? '') !== '' ? $filtro['cliente_nome'] : null, 'placeholder' => 'Nome, documento ou telefone', 'autocomplete' => 'off', 'attrs' => ['data-msg-invalido' => 'Escolha um nome da lista ou deixe o campo em branco.']]) ?>
                    <input type="hidden" id="<?= e(componenteId('cliente')) ?>" name="cliente" value="<?= e($clienteId) ?>">
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <?php if ($resultados !== null) { ?>
                    <?= component('button', ['label' => 'Imprimir', 'icon' => 'printer', 'variant' => 'outline', 'attrs' => ['data-acao' => 'imprimir']]) ?>
                <?php } ?>
                <?= component('button', ['label' => 'Gerar', 'icon' => 'search', 'type' => 'submit']) ?>
            </div>
        </form>
        <p class="mt-4 text-caption text-muted">
            Em aberto: OS ainda não faturada no financeiro (status diferente de Faturado e sem marca de faturada).
            Faturado: status Faturado ou marcada como faturada.
            Ao escolher o período por aprovação, aceite ou emissão da NF, só entram OS que já têm essa data.
        </p>
    </section>

    <?php if ($resultados !== null) { ?>
        <section class="flex flex-col gap-4" aria-labelledby="secao-resumo">
            <h2 id="secao-resumo" class="text-heading-sm text-text">Resumo do período (<?= e($periodos[$filtro['periodo']] ?? $periodos['abertura']) ?>)</h2>
            <div class="grid grid-cols-[minmax(0,1fr)] gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <?= component('kpi-card', ['label' => 'Total de OS', 'value' => (int) $resumo['total'], 'icon' => 'file-text']) ?>
                <?= component('kpi-card', ['label' => 'Em aberto', 'value' => (int) $resumo['em_aberto'], 'icon' => 'receipt', 'accent' => 'warning', 'caption' => $dinheiro($resumo['valor_em_aberto'])]) ?>
                <?= component('kpi-card', ['label' => 'Faturadas', 'value' => (int) $resumo['faturado'], 'icon' => 'circle-check', 'accent' => 'success', 'caption' => $dinheiro($resumo['valor_faturado'])]) ?>
                <?= component('kpi-card', ['label' => 'Com NF', 'value' => (int) $resumo['com_nf'], 'icon' => 'file', 'accent' => 'info']) ?>
                <?= component('kpi-card', ['label' => 'Com boleto', 'value' => (int) $resumo['com_boleto'], 'icon' => 'banknote', 'accent' => 'info']) ?>
                <?= component('kpi-card', ['label' => 'Boleto pago', 'value' => (int) $resumo['boleto_pago'], 'icon' => 'circle-dollar-sign', 'accent' => 'success']) ?>
            </div>
            <p class="text-body-md text-text">Valor total: <strong class="tabular-nums"><?= e($dinheiro($resumo['valor_total'])) ?></strong></p>
        </section>

        <section class="flex flex-col gap-3" aria-labelledby="secao-detalhe">
            <h2 id="secao-detalhe" class="text-heading-sm text-text">Detalhamento: <?= e(count($resultados)) ?> OS</h2>
            <?= component('data-table', [
                'caption' => 'OS do período com as etapas de faturamento',
                'empty' => 'Nenhuma OS encontrada para o período.',
                'rows' => $resultados,
                'columns' => [
                    ['label' => 'OS', 'nowrap' => true, 'render' => static fn ($l) => component('link', ['label' => '#' . (int) $l->idOs, 'href' => site_url('os/visualizar/' . (int) $l->idOs), 'external' => true])],
                    ['key' => 'nomeCliente', 'label' => 'Cliente', 'class' => 'min-w-40'],
                    ['label' => 'Situação', 'nowrap' => true, 'render' => static function ($l) {
                        if ($l->status === 'Cancelado') {
                            return component('pill-status', ['label' => 'Cancelada', 'variant' => 'danger']);
                        }
                        if ($l->status === 'Faturado' || (int) $l->faturado === 1) {
                            return component('pill-status', ['label' => 'Faturada', 'variant' => 'success']);
                        }

                        return component('pill-status', ['label' => 'Em aberto', 'variant' => 'warning']);
                    }],
                    ['label' => 'Status da OS', 'key' => 'status', 'hide_until' => 'xl'],
                    ['label' => 'Abertura', 'nowrap' => true, 'render' => static fn ($l) => $formatarData($l->dataInicial)],
                    ['label' => 'Atribuição', 'nowrap' => true, 'hide_until' => 'lg', 'render' => static fn ($l) => $formatarData($l->data_atribuicao, true)],
                    ['label' => 'Aprovação', 'nowrap' => true, 'hide_until' => 'lg', 'render' => static fn ($l) => $formatarData($l->aprovacao_data, true)],
                    ['label' => 'Aceite', 'nowrap' => true, 'hide_until' => 'lg', 'render' => static fn ($l) => $formatarData($l->aceite_data, true)],
                    ['label' => 'NF emitida', 'nowrap' => true, 'render' => static fn ($l) => $formatarData($l->data_nf, true)],
                    ['label' => 'Boleto', 'nowrap' => true, 'render' => static function ($l) use ($formatarData) {
                        if (empty($l->data_boleto)) {
                            return '—';
                        }

                        return [
                            $formatarData($l->data_boleto),
                            component('pill-status', ['label' => ! empty($l->boleto_pago) ? 'Pago' : 'Pendente', 'variant' => ! empty($l->boleto_pago) ? 'success' : 'neutral']),
                        ];
                    }],
                    ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($l) => $dinheiro($l->valor_os)],
                ],
            ]) ?>
        </section>
    <?php } ?>
</div>
