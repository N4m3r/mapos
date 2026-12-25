<?php
/**
 * OS do cliente (#2848): substitui as telas visualizar_os e detalhes_os da
 * v4. Só leitura: status, valores em kpi-card, dados e textos da OS,
 * produtos e serviços (os/partes/*, sem as ações do painel), anexos e o PIX.
 *
 * @var object      $os
 * @var array       $totais
 * @var list<object> $produtos
 * @var list<object> $servicos
 * @var list<object> $anexos
 * @var string|null $garantia_ate
 * @var array|null  $pix
 * @var array|null  $timeline        Andamento (partes/andamento)
 * @var array|null  $notasFiscais    Notas e boletos da OS (partes/documentos)
 * @var array|null  $atendimento     Atendimento do técnico (partes/atendimento)
 * @var object|null $emitente        Dados da assistência (partes/emitente)
 */
$idOs = (int) $os->idOs;
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$campos = static fn (array $itens) => array_filter($itens, static fn ($valor) => $valor !== null && $valor !== '');

$dados = $campos([
    'Entrada' => dataBr($os->dataInicial),
    'Previsão de entrega' => dataBr($os->dataFinal),
    'Técnico responsável' => (string) $os->nome,
    'Garantia' => (int) $os->garantia > 0
        ? (int) $os->garantia . ' dias' . ($garantia_ate ? ($garantia_ate >= date('Y-m-d') ? ', até ' : ', venceu em ') . dataBr($garantia_ate) : ', a partir da entrega')
        : null,
]);

$textos = $campos([
    'Equipamento ou serviço' => trim(strip_tags((string) $os->descricaoProduto)) !== '' ? osTextoExibicao($os->descricaoProduto) : null,
    'Defeito informado' => trim(strip_tags((string) $os->defeito)) !== '' ? osTextoExibicao($os->defeito) : null,
    'Observações' => trim(strip_tags((string) $os->observacoes)) !== '' ? osTextoExibicao($os->observacoes) : null,
    'Laudo técnico' => trim(strip_tags((string) $os->laudoTecnico)) !== '' ? osTextoExibicao($os->laudoTecnico) : null,
    'Termo de garantia' => ! empty($os->garantias_id) && trim(strip_tags((string) ($os->textoGarantia ?? ''))) !== '' ? osTextoExibicao($os->textoGarantia) : null,
]);

$temAtendimento = ! empty($atendimento['tem']);
?>
<div class="flex flex-col gap-4">
    <?php /* Ordem da versão anterior: andamento, notas e boletos, depois o documento "Ordem de Serviço". */ ?>
    <?php $this->load->view('conecte/partes/andamento'); ?>

    <?php $this->load->view('conecte/partes/documentos'); ?>

    <section class="overflow-hidden rounded-xl border border-border bg-surface shadow-card" aria-labelledby="doc-os-titulo">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-border bg-surface-subtle px-4 py-3">
            <div class="flex flex-wrap items-center gap-3">
                <h1 id="doc-os-titulo" class="flex items-center gap-2 text-heading-sm text-text"><?= icon('wrench', ['class' => 'size-5 text-muted']) ?><?= e('Ordem de Serviço #' . $idOs) ?></h1>
                <?= component('pill-status', osStatusPill($os->status)) ?>
            </div>
            <div class="flex flex-wrap gap-2">
                <?php if ($temAtendimento) { ?>
                    <?= component('button', ['label' => 'Atendimento do técnico', 'icon' => 'user-check', 'variant' => 'dark', 'size' => 'sm', 'href' => '#atendimento-tecnico']) ?>
                    <?= component('button', ['label' => 'Visualizar atendimento', 'icon' => 'eye', 'variant' => 'teal', 'size' => 'sm', 'href' => site_url('mine/relatorioAtendimento/' . $idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
                <?php } ?>
                <?= component('button', ['label' => 'Imprimir', 'icon' => 'printer', 'variant' => 'dark', 'size' => 'sm', 'href' => site_url('mine/imprimirOs/' . $idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            </div>
        </header>

        <div class="flex flex-col gap-4 p-4 sm:p-6">
            <?php $this->load->view('conecte/partes/emitente'); ?>

            <dl class="grid gap-x-6 gap-y-3 border-y border-border py-3 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($dados as $rotulo => $valor) { ?>
                    <div>
                        <dt class="text-caption font-semibold text-muted uppercase"><?= e($rotulo) ?></dt>
                        <dd class="text-body-md [overflow-wrap:anywhere] text-text"><?= e($valor) ?></dd>
                    </div>
                <?php } ?>
            </dl>

            <?php if ($textos === []) { ?>
                <p class="text-caption text-muted">A assistência ainda não preencheu os detalhes desta OS.</p>
            <?php } else { ?>
                <dl class="flex flex-col gap-3">
                    <?php foreach ($textos as $rotulo => $valor) { ?>
                        <div class="grid gap-1 sm:grid-cols-[12rem_minmax(0,1fr)] sm:gap-4">
                            <dt class="text-caption font-semibold text-muted uppercase"><?= e($rotulo) ?></dt>
                            <dd class="text-body-md [overflow-wrap:anywhere] text-text"><?= componenteConteudo($valor) ?></dd>
                        </div>
                    <?php } ?>
                </dl>
            <?php } ?>

            <section class="flex flex-col gap-2" aria-labelledby="secao-produtos">
                <h2 id="secao-produtos" class="text-heading-sm text-text">Produtos</h2>
                <?php $this->load->view('os/partes/produtos'); ?>
            </section>

            <section class="flex flex-col gap-2" aria-labelledby="secao-servicos">
                <h2 id="secao-servicos" class="text-heading-sm text-text">Serviços</h2>
                <?php $this->load->view('os/partes/servicos'); ?>
            </section>

            <?php // Uma coluna no celular: em duas, o valor em reais não cabe na linha do kpi-card.?>
            <div class="grid gap-4 sm:grid-cols-3">
                <?= component('kpi-card', ['label' => 'Produtos', 'value' => dinheiro($totais['produtos']), 'icon' => 'package']) ?>
                <?= component('kpi-card', ['label' => 'Serviços', 'value' => dinheiro($totais['servicos']), 'icon' => 'wrench']) ?>
                <?= component('kpi-card', ['label' => 'Total', 'value' => dinheiro($totais['total']), 'icon' => 'circle-dollar-sign', 'caption' => $totais['desconto'] > 0 ? 'Com ' . dinheiro($totais['desconto']) . ' de desconto' : null]) ?>
            </div>
        </div>
    </section>

    <?php $this->load->view('conecte/partes/anexos'); ?>

    <?php $this->load->view('conecte/partes/atendimento'); ?>

    <?php $this->load->view('conecte/partes/pix'); ?>
</div>
