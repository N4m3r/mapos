<?php
/**
 * Aba "Atendimento" da OS (do fork), somente leitura: registros de check-in e
 * check-out, formulários respondidos, fotos, assinaturas, observações do
 * técnico e batidas de ponto. O fluxo de iniciar e finalizar o atendimento
 * (fotos, assinatura e formulários) continua na área do técnico.
 *
 * @var list<object> $checkins
 * @var array<string, list<object>> $respostasFormularios  Por etapa
 * @var list<object> $fotosAtendimento
 * @var list<object> $assinaturas
 * @var list<object> $observacoes_tecnico
 * @var list<object> $batidasPonto
 */
$checkins = (array) ($checkins ?? []);
$respostas = (array) ($respostasFormularios ?? []);
$fotos = (array) ($fotosAtendimento ?? []);
$assinaturas = (array) ($assinaturas ?? []);
$observacoes = (array) ($observacoes_tecnico ?? []);
$batidas = (array) ($batidasPonto ?? []);
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$quando = static fn ($d): string => empty($d) ? '—' : date('d/m/Y H:i', strtotime((string) $d));
$etapas = ['entrada' => 'Entrada', 'durante' => 'Durante o atendimento', 'saida' => 'Saída', 'outros' => 'Outros'];

// "cliente_aceite" e "solicitante" são a mesma assinatura: mostra uma só.
$temSolicitante = (bool) array_filter($assinaturas, static fn ($a) => $a->tipo === 'solicitante');
$assinaturasExibidas = [];
$solicitanteVisto = false;
foreach ($assinaturas as $a) {
    if (in_array($a->tipo, ['solicitante', 'cliente_aceite'], true)) {
        if ($solicitanteVisto || ($a->tipo === 'cliente_aceite' && $temSolicitante)) {
            continue;
        }
        $solicitanteVisto = true;
    }
    $assinaturasExibidas[] = $a;
}
$rotuloAssinatura = ['tecnico_entrada' => 'Técnico (entrada)', 'tecnico_saida' => 'Técnico (saída)', 'cliente_saida' => 'Cliente', 'solicitante' => 'Solicitante', 'cliente_aceite' => 'Solicitante'];

if ($checkins === [] && $respostas === [] && $fotos === [] && $assinaturasExibidas === [] && $observacoes === [] && $batidas === []) {
    echo component('empty-state', ['title' => 'Nenhum registro de atendimento', 'message' => 'Check-in, fotos, assinaturas e formulários do atendimento aparecem aqui.', 'icon' => 'wrench']);

    return;
}
?>
<div class="flex flex-col gap-4">
    <?php if ($checkins !== []) { ?>
        <section class="<?= e($caixa) ?>" aria-labelledby="atend-checkins">
            <h2 id="atend-checkins" class="text-heading-sm text-text">Check-in e check-out</h2>
            <?= component('data-table', ['class' => 'mt-3', 'caption' => 'Atendimentos da OS', 'rows' => $checkins, 'columns' => [
                ['label' => 'Técnico', 'render' => static fn ($c) => (string) ($c->nome_tecnico ?? $c->nome ?? '—')],
                ['label' => 'Entrada', 'nowrap' => true, 'render' => static fn ($c) => $quando($c->data_entrada ?? null)],
                ['label' => 'Saída', 'nowrap' => true, 'render' => static fn ($c) => $quando($c->data_saida ?? null)],
                ['label' => 'Situação', 'nowrap' => true, 'render' => static fn ($c) => empty($c->data_saida) ? component('pill-status', ['label' => 'Em atendimento', 'variant' => 'progress']) : component('pill-status', ['label' => 'Concluído', 'variant' => 'success'])],
            ]]) ?>
            <div class="mt-3">
                <?= component('button', ['label' => 'Relatório de atendimento', 'icon' => 'printer', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('checkin/imprimir/' . (int) $os->idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            </div>
        </section>
    <?php } ?>

    <?php foreach ($etapas as $chave => $titulo) {
        if (empty($respostas[$chave])) {
            continue;
        } ?>
        <section class="<?= e($caixa) ?>" aria-label="<?= e('Formulários: ' . $titulo) ?>">
            <h2 class="text-heading-sm text-text"><?= e('Formulários: ' . $titulo) ?></h2>
            <?php foreach ($respostas[$chave] as $resposta) { ?>
                <div class="mt-3 rounded-md border border-border p-3">
                    <p class="text-label-md text-text"><?= e((string) $resposta->formulario_nome) ?></p>
                    <dl class="mt-2 grid gap-2 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
                        <?php foreach ($resposta->itens as $item) { ?>
                            <dt class="text-caption text-muted"><?= e((string) $item->label) ?></dt>
                            <dd class="text-body-md [overflow-wrap:anywhere] text-text"><?= $item->valor !== null && $item->valor !== '' ? e((string) $item->valor) : '—' ?></dd>
                        <?php } ?>
                    </dl>
                </div>
            <?php } ?>
        </section>
    <?php } ?>

    <?php if ($fotos !== []) { ?>
        <section class="<?= e($caixa) ?>" aria-labelledby="atend-fotos">
            <h2 id="atend-fotos" class="text-heading-sm text-text">Fotos do atendimento</h2>
            <ul class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
                <?php foreach ($fotos as $foto) { ?>
                    <li class="flex min-w-0 flex-col overflow-hidden rounded-xl border border-border">
                        <a href="<?= e(componenteUrl((string) $foto->url)) ?>" target="_blank" rel="noopener" class="block aspect-[8/5] bg-surface-subtle focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring">
                            <img src="<?= e(componenteUrl((string) $foto->url)) ?>" alt="<?= e('Foto de ' . ($etapas[$foto->etapa] ?? 'atendimento')) ?>" loading="lazy" class="size-full object-cover">
                        </a>
                        <div class="flex items-center justify-between gap-1 p-2 pl-3">
                            <span class="min-w-0 truncate text-caption text-muted"><?= e(($etapas[$foto->etapa] ?? '') . (! empty($foto->descricao) ? ': ' . $foto->descricao : '')) ?></span>
                            <?= component('button', ['label' => 'Baixar foto', 'icon' => 'download', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('checkin/downloadFoto/' . (int) $foto->idFoto)]) ?>
                        </div>
                    </li>
                <?php } ?>
            </ul>
        </section>
    <?php } ?>

    <?php if ($assinaturasExibidas !== []) { ?>
        <section class="<?= e($caixa) ?>" aria-labelledby="atend-assinaturas">
            <h2 id="atend-assinaturas" class="text-heading-sm text-text">Assinaturas</h2>
            <ul class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($assinaturasExibidas as $a) {
                    $origem = ! empty($a->is_base64) ? $a->url_visualizacao : base_url($a->assinatura); ?>
                    <li class="rounded-xl border border-border p-3 text-center">
                        <img src="<?= e(componenteUrl((string) $origem)) ?>" alt="<?= e('Assinatura: ' . ($rotuloAssinatura[$a->tipo] ?? $a->tipo)) ?>" class="mx-auto max-h-24 max-w-full bg-field">
                        <p class="mt-2 text-label-md text-text"><?= e($rotuloAssinatura[$a->tipo] ?? (string) $a->tipo) ?></p>
                        <?php if (! empty($a->nome_assinante)) { ?>
                            <p class="text-caption text-muted"><?= e($a->nome_assinante . (! empty($a->documento_assinante) ? ' · ' . $a->documento_assinante : '')) ?></p>
                        <?php } ?>
                        <p class="text-caption text-muted"><?= e($quando($a->data_assinatura ?? null)) ?></p>
                    </li>
                <?php } ?>
            </ul>
        </section>
    <?php } ?>

    <?php if ($observacoes !== []) { ?>
        <section class="<?= e($caixa) ?>" aria-labelledby="atend-obs">
            <h2 id="atend-obs" class="text-heading-sm text-text">Observações do técnico</h2>
            <ul class="mt-3 flex flex-col divide-y divide-border">
                <?php foreach ($observacoes as $ob) { ?>
                    <li class="py-2">
                        <p class="text-caption text-muted"><?= e($quando($ob->data_hora) . ' · ' . ($ob->nome_usuario ?: 'Técnico')) ?></p>
                        <p class="text-body-md [overflow-wrap:anywhere] whitespace-pre-line text-text"><?= e((string) $ob->texto) ?></p>
                    </li>
                <?php } ?>
            </ul>
        </section>
    <?php } ?>

    <?php if ($batidas !== []) { ?>
        <section class="<?= e($caixa) ?>" aria-labelledby="atend-ponto">
            <h2 id="atend-ponto" class="text-heading-sm text-text">Batidas de ponto</h2>
            <ul class="mt-3 flex flex-col divide-y divide-border">
                <?php foreach ($batidas as $b) { ?>
                    <li class="py-2 text-body-md text-text"><?= e($quando($b->data_hora ?? $b->data ?? null) . ' · ' . ($b->nome ?? $b->tipo ?? 'Batida')) ?></li>
                <?php } ?>
            </ul>
        </section>
    <?php } ?>
</div>
