<?php
/**
 * Atendimento do técnico dentro da OS do cliente: histórico de check-ins,
 * formulários preenchidos, assinaturas e fotos. Assinaturas e fotos vêm das
 * rotas do portal (mine/assinaturaAtendimento e mine/fotoAtendimento), que
 * conferem se a OS é do cliente; as rotas do painel exigem sessão de usuário.
 *
 * @var object                  $os
 * @var array|null              $atendimento checkins, assinaturas, fotosPorEtapa, respostasPorEtapa, tem
 */
$atendimento = $atendimento ?? [];
if (empty($atendimento['tem'])) {
    return;
}

$checkins = $atendimento['checkins'] ?? [];
$assinaturas = array_filter($atendimento['assinaturas'] ?? [], static fn ($a) => is_object($a) && ! empty($a->assinatura));
$fotosPorEtapa = $atendimento['fotosPorEtapa'] ?? ['entrada' => [], 'durante' => [], 'saida' => []];
$respostasPorEtapa = $atendimento['respostasPorEtapa'] ?? [];

$rotulosEtapa = ['iniciar' => 'Ao iniciar o atendimento', 'durante' => 'Durante o atendimento', 'finalizar' => 'Ao finalizar o atendimento', 'outros' => 'Outros'];
$rotulosFoto = ['entrada' => 'Fotos de entrada', 'durante' => 'Fotos durante o atendimento', 'saida' => 'Fotos de saída'];
$rotulosAssinatura = ['tecnico_entrada' => 'Técnico, entrada', 'tecnico_saida' => 'Técnico, saída', 'cliente_saida' => 'Cliente, saída'];
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
?>
<section class="flex flex-col gap-4" aria-labelledby="secao-atendimento" id="atendimento-tecnico">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="secao-atendimento" class="text-heading-sm text-text">Atendimento do técnico</h2>
        <?= component('button', ['label' => 'Relatório de atendimento', 'icon' => 'printer', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('mine/relatorioAtendimento/' . (int) $os->idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
    </div>

    <?php if ($checkins === []) { ?>
        <p class="text-caption text-muted">Nenhum check-in registrado nesta OS.</p>
    <?php } ?>

    <?php if ($checkins !== []) { ?>
        <?= component('data-table', [
            'caption' => 'Histórico de atendimento',
            'rows' => $checkins,
            'columns' => [
                ['label' => '#', 'nowrap' => true, 'render' => fn ($c) => (string) (array_search($c, $checkins, true) + 1)],
                ['label' => 'Técnico', 'class' => 'min-w-32', 'render' => fn ($c) => (string) $c->nome_tecnico],
                ['label' => 'Entrada', 'align' => 'right', 'nowrap' => true, 'render' => fn ($c) => date('d/m/Y H:i', strtotime($c->data_entrada))],
                ['label' => 'Saída', 'align' => 'right', 'nowrap' => true, 'render' => fn ($c) => ! empty($c->data_saida) ? date('d/m/Y H:i', strtotime($c->data_saida)) : '—'],
                ['label' => 'Tempo', 'align' => 'right', 'nowrap' => true, 'render' => fn ($c) => ! empty($c->data_saida) ? (new DateTime($c->data_entrada))->diff(new DateTime($c->data_saida))->format('%hh %imin') : '—'],
                ['label' => 'Status', 'nowrap' => true, 'render' => fn ($c) => component('pill-status', ! empty($c->data_saida) ? ['label' => 'Finalizado', 'variant' => 'success'] : ['label' => 'Em andamento', 'variant' => 'progress'])],
                ['label' => 'Observações', 'class' => 'min-w-40 [overflow-wrap:anywhere]', 'render' => fn ($c) => trim(($c->observacao_entrada ? 'Entrada: ' . $c->observacao_entrada . ' ' : '') . ($c->observacao_saida ? 'Saída: ' . $c->observacao_saida : '')) ?: '—'],
            ],
        ]) ?>
    <?php } ?>

    <?php if ($respostasPorEtapa !== []) { ?>
        <div class="<?= e($caixa) ?>">
            <h3 class="text-label-md text-text">Formulários de atendimento</h3>
            <?php foreach (['iniciar', 'durante', 'finalizar', 'outros'] as $etapa) { ?>
                <?php if (! empty($respostasPorEtapa[$etapa])) { ?>
                    <h4 class="mt-4 text-caption font-semibold text-muted"><?= e($rotulosEtapa[$etapa]) ?></h4>
                    <?php foreach ($respostasPorEtapa[$etapa] as $resposta) { ?>
                        <div class="mt-2 rounded-lg border border-border p-3">
                            <p class="text-label-md text-text"><?= e($resposta->formulario_nome) ?></p>
                            <dl class="mt-2 grid gap-2 sm:grid-cols-2">
                                <?php foreach ($resposta->itens as $item) { ?>
                                    <div>
                                        <dt class="text-caption text-muted"><?= e($item->label) ?></dt>
                                        <dd class="text-body-md [overflow-wrap:anywhere] text-text"><?= e($item->valor !== null && $item->valor !== '' ? $item->valor : '—') ?></dd>
                                    </div>
                                <?php } ?>
                            </dl>
                        </div>
                    <?php } ?>
                <?php } ?>
            <?php } ?>
        </div>
    <?php } ?>

    <?php if ($assinaturas !== []) { ?>
        <div class="<?= e($caixa) ?>">
            <h3 class="text-label-md text-text">Assinaturas</h3>
            <ul class="mt-3 grid gap-4 sm:grid-cols-3">
                <?php foreach ($assinaturas as $tipo => $assinatura) { ?>
                    <li class="flex flex-col items-center gap-1 text-center">
                        <span class="flex min-h-24 w-full items-center justify-center rounded-lg border border-border bg-field p-2">
                            <img src="<?= e(site_url('mine/assinaturaAtendimento/' . (int) $assinatura->idAssinatura)) ?>" alt="<?= e('Assinatura: ' . ($rotulosAssinatura[$tipo] ?? ucfirst(str_replace('_', ' ', (string) $tipo)))) ?>" loading="lazy" class="max-h-24 max-w-full">
                        </span>
                        <span class="text-label-md text-text"><?= e($rotulosAssinatura[$tipo] ?? ucfirst(str_replace('_', ' ', (string) $tipo))) ?></span>
                        <?php if (! empty($assinatura->nome_assinante)) { ?>
                            <span class="text-caption text-muted"><?= e($assinatura->nome_assinante) ?></span>
                        <?php } ?>
                        <?php if (! empty($assinatura->data_assinatura)) { ?>
                            <span class="text-caption text-muted"><?= e(date('d/m/Y H:i', strtotime($assinatura->data_assinatura))) ?></span>
                        <?php } ?>
                    </li>
                <?php } ?>
            </ul>
        </div>
    <?php } ?>

    <?php foreach (['entrada', 'durante', 'saida'] as $etapa) { ?>
        <?php if (! empty($fotosPorEtapa[$etapa])) { ?>
            <div class="<?= e($caixa) ?>">
                <h3 class="text-label-md text-text"><?= e($rotulosFoto[$etapa]) ?></h3>
                <ul class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    <?php foreach ($fotosPorEtapa[$etapa] as $foto) { ?>
                        <?php $url = ! empty($foto->imagem_base64) ? site_url('mine/fotoAtendimento/' . (int) $foto->idFoto) : $foto->url; ?>
                        <li class="overflow-hidden rounded-lg border border-border">
                            <a href="<?= e(componenteUrl($url)) ?>" target="_blank" rel="noopener" class="block focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring">
                                <img src="<?= e(componenteUrl($url)) ?>" alt="<?= e($foto->descricao ?: 'Foto do atendimento') ?>" loading="lazy" class="h-32 w-full object-cover">
                            </a>
                            <?php if (! empty($foto->descricao)) { ?>
                                <p class="px-2 py-1 text-caption text-muted"><?= e($foto->descricao) ?></p>
                            <?php } ?>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        <?php } ?>
    <?php } ?>
</section>
