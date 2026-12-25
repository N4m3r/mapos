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
$caixa = 'rounded-lg border border-border bg-surface p-4 shadow-card sm:p-5';
$quando = static fn ($d): string => empty($d) ? '—' : date('d/m/Y H:i', strtotime((string) $d));
$etapas = ['entrada' => 'Entrada', 'durante' => 'Durante o atendimento', 'saida' => 'Saída', 'outros' => 'Outros'];
$etapasFormulario = ['iniciar' => 'Ao iniciar o atendimento', 'durante' => 'Durante o atendimento', 'finalizar' => 'Ao finalizar o atendimento', 'outros' => 'Outros'];
$rotulosPonto = ['entrada' => 'Entrada', 'saida' => 'Saída', 'inicio_intervalo' => 'Início do intervalo', 'fim_intervalo' => 'Fim do intervalo'];
$podeEditar = (bool) $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs');

/** Link "Ver no mapa" (Google Maps) e selo dentro/fora da área, com a distância em metros. */
$localizacao = static function ($latitude, $longitude, $dentro, $distancia, string $dica): array {
    $partes = [];
    if (is_numeric($latitude) && is_numeric($longitude) && ((float) $latitude !== 0.0 || (float) $longitude !== 0.0)) {
        $partes[] = component('link', ['label' => 'Ver no mapa', 'href' => 'https://www.google.com/maps?q=' . (float) $latitude . ',' . (float) $longitude, 'external' => true, 'class' => 'text-caption']);
    }
    if ($dentro !== null && $dentro !== '') {
        $metros = $distancia !== null && $distancia !== '' ? ' (' . (int) $distancia . ' m)' : '';
        $partes[] = component('pill-status', [
            'label' => ((int) $dentro === 1 ? 'Na área' : 'Fora da área') . $metros,
            'variant' => (int) $dentro === 1 ? 'success' : 'danger',
            'attrs' => ['title' => $dica],
        ]);
    }

    return $partes;
};
$tempoTotal = static function ($entrada, $saida): string {
    $inicio = strtotime((string) $entrada);
    $fim = strtotime((string) $saida);
    if (! $inicio || ! $fim || $fim < $inicio) {
        return '';
    }
    $minutos = intdiv($fim - $inicio, 60);

    return intdiv($minutos, 60) . ' h ' . ($minutos % 60) . ' min';
};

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

$vazio = $checkins === [] && $respostas === [] && $fotos === [] && $assinaturasExibidas === [] && $observacoes === [] && $batidas === [];
$aberto = array_filter($checkins, static fn ($c) => empty($c->data_saida)) !== [];
$estadoAtendimento = $checkins === []
    ? ['label' => 'Aguardando início', 'variant' => 'neutral']
    : ($aberto ? ['label' => 'Em andamento', 'variant' => 'progress'] : ['label' => 'Finalizado', 'variant' => 'success']);
?>
<div class="flex flex-col gap-4" <?= js_module('os/atendimento') ?>>
    <section class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-surface-subtle p-4" aria-labelledby="atend-status">
        <h2 id="atend-status" class="flex items-center gap-2 text-heading-sm text-text"><?= icon('clock', ['class' => 'size-5 text-muted']) ?>Status do Atendimento</h2>
        <?= component('pill-status', $estadoAtendimento) ?>
    </section>
    <?php if ($vazio) { ?>
        <?= component('empty-state', ['title' => 'Nenhum registro de atendimento', 'message' => 'Check-in, fotos, assinaturas e formulários do atendimento aparecem aqui. O técnico inicia e finaliza o atendimento pela área do técnico.', 'icon' => 'wrench']) ?>
    <?php } ?>
    <?php if ($checkins !== []) { ?>
        <section class="<?= e($caixa) ?>" aria-labelledby="atend-checkins">
            <h2 id="atend-checkins" class="text-heading-sm text-text">Histórico do atendimento</h2>
            <ol class="mt-3 flex flex-col gap-3">
                <?php foreach ($checkins as $c) {
                    $emAtendimento = empty($c->data_saida);
                    $tempo = $emAtendimento ? '' : $tempoTotal($c->data_entrada ?? null, $c->data_saida); ?>
                    <li class="rounded-md border border-border p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-label-md text-text"><?= e('Técnico: ' . ($c->nome_tecnico ?? $c->nome ?? '—')) ?></p>
                            <?= component('pill-status', $emAtendimento ? ['label' => 'Em andamento', 'variant' => 'progress'] : ['label' => 'Finalizado', 'variant' => 'success']) ?>
                        </div>
                        <dl class="mt-2 grid gap-2 sm:grid-cols-2">
                            <div>
                                <dt class="text-caption text-muted">Entrada</dt>
                                <dd class="flex flex-wrap items-center gap-2 text-body-md text-text">
                                    <span><?= e($quando($c->data_entrada ?? null)) ?></span>
                                    <?= componenteConteudo($localizacao($c->latitude_entrada ?? null, $c->longitude_entrada ?? null, $c->dentro_geofence_entrada ?? null, $c->distancia_entrada_metros ?? null, 'Check-in dentro ou fora da área do atendimento')) ?>
                                </dd>
                            </div>
                            <?php if (! $emAtendimento) { ?>
                                <div>
                                    <dt class="text-caption text-muted">Saída</dt>
                                    <dd class="flex flex-wrap items-center gap-2 text-body-md text-text">
                                        <span><?= e($quando($c->data_saida)) ?></span>
                                        <?= componenteConteudo($localizacao($c->latitude_saida ?? null, $c->longitude_saida ?? null, $c->dentro_geofence_saida ?? null, $c->distancia_saida_metros ?? null, 'Check-out dentro ou fora da área do atendimento')) ?>
                                    </dd>
                                </div>
                                <?php if ($tempo !== '') { ?>
                                    <div>
                                        <dt class="text-caption text-muted">Tempo total</dt>
                                        <dd class="text-body-md text-text"><?= e($tempo) ?></dd>
                                    </div>
                                <?php } ?>
                            <?php } ?>
                            <?php if (! empty($c->observacao_entrada)) { ?>
                                <div class="sm:col-span-2">
                                    <dt class="text-caption text-muted">Observação da entrada</dt>
                                    <dd class="text-body-md [overflow-wrap:anywhere] whitespace-pre-line text-text"><?= e((string) $c->observacao_entrada) ?></dd>
                                </div>
                            <?php } ?>
                            <?php if (! empty($c->observacao_saida)) { ?>
                                <div class="sm:col-span-2">
                                    <dt class="text-caption text-muted">Observação da saída</dt>
                                    <dd class="text-body-md [overflow-wrap:anywhere] whitespace-pre-line text-text"><?= e((string) $c->observacao_saida) ?></dd>
                                </div>
                            <?php } ?>
                        </dl>
                    </li>
                <?php } ?>
            </ol>
            <div class="mt-3">
                <?= component('button', ['label' => 'Relatório de atendimento', 'icon' => 'printer', 'variant' => 'dark', 'size' => 'sm', 'href' => site_url('checkin/imprimir/' . (int) $os->idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            </div>
        </section>
    <?php } ?>

    <?php if ($batidas !== []) { ?>
        <section class="<?= e($caixa) ?>" aria-labelledby="atend-ponto">
            <h2 id="atend-ponto" class="text-heading-sm text-text">Batidas de ponto neste atendimento</h2>
            <?= component('data-table', ['class' => 'mt-3', 'caption' => 'Batidas de ponto vinculadas à OS', 'rows' => $batidas, 'columns' => [
                ['label' => 'Colaborador', 'render' => static fn ($b) => (string) (($b->nome_colaborador ?? '') !== '' ? $b->nome_colaborador : '—')],
                ['label' => 'Tipo', 'nowrap' => true, 'render' => static fn ($b) => (string) ($rotulosPonto[$b->tipo ?? ''] ?? ($b->tipo ?? '—'))],
                ['label' => 'Data/hora', 'nowrap' => true, 'render' => static fn ($b) => $quando($b->data_hora ?? null)],
                ['label' => 'Local', 'render' => static fn ($b) => $localizacao($b->latitude ?? null, $b->longitude ?? null, $b->dentro_geofence ?? null, $b->distancia_metros ?? null, 'Batida dentro ou fora da área') ?: '—'],
            ]]) ?>
            <p class="mt-2 text-caption text-muted">Batidas de ponto que o colaborador vinculou a esta OS ao registrar presença em campo.</p>
        </section>
    <?php } ?>

    <?php foreach ($etapasFormulario as $chave => $titulo) {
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
                            <dd class="text-body-md [overflow-wrap:anywhere] whitespace-pre-line text-text"><?= $item->valor !== null && $item->valor !== '' ? e((string) $item->valor) : '—' ?></dd>
                        <?php } ?>
                    </dl>
                </div>
            <?php } ?>
        </section>
    <?php } ?>

    <?php if ($fotos !== []) { ?>
        <section class="<?= e($caixa) ?>" aria-labelledby="atend-fotos">
            <h2 id="atend-fotos" class="text-heading-sm text-text">Fotos do atendimento</h2>
            <?php foreach ($etapas as $chaveEtapa => $tituloEtapa) {
                $daEtapa = array_filter($fotos, static fn ($f) => ($f->etapa ?? 'outros') === $chaveEtapa);
                if ($daEtapa === []) {
                    continue;
                } ?>
                <h3 class="mt-4 text-label-md text-text"><?= e($tituloEtapa) ?></h3>
                <ul class="mt-2 grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-4">
                    <?php foreach ($daEtapa as $foto) { ?>
                        <li class="flex min-w-0 flex-col overflow-hidden rounded-xl border border-border" data-atendimento-item="<?= e('foto-' . (int) $foto->idFoto) ?>">
                            <a href="<?= e(componenteUrl((string) $foto->url)) ?>" target="_blank" rel="noopener" class="block aspect-[8/5] bg-surface-subtle focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring">
                                <img src="<?= e(componenteUrl((string) $foto->url)) ?>" alt="<?= e('Foto: ' . $tituloEtapa) ?>" loading="lazy" class="size-full object-cover">
                            </a>
                            <div class="flex items-center justify-between gap-1 p-2 pl-3">
                                <span class="min-w-0 truncate text-caption text-muted"><?= e(! empty($foto->descricao) ? (string) $foto->descricao : $tituloEtapa) ?></span>
                                <span class="flex shrink-0">
                                    <?= component('button', ['label' => 'Baixar foto', 'icon' => 'download', 'icon_only' => true, 'tone' => 'view', 'size' => 'sm', 'href' => site_url('checkin/downloadFoto/' . (int) $foto->idFoto)]) ?>
                                    <?php if ($podeEditar) { ?>
                                        <?= component('button', ['label' => 'Remover foto', 'icon' => 'trash-2', 'icon_only' => true, 'tone' => 'delete', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'remover-foto-atendimento', 'data-valor-id' => (string) (int) $foto->idFoto]]) ?>
                                    <?php } ?>
                                </span>
                            </div>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </section>
    <?php } ?>

    <?php if ($assinaturasExibidas !== []) { ?>
        <section class="<?= e($caixa) ?>" aria-labelledby="atend-assinaturas">
            <h2 id="atend-assinaturas" class="text-heading-sm text-text">Assinaturas</h2>
            <ul class="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($assinaturasExibidas as $a) {
                    $origem = ! empty($a->is_base64) ? $a->url_visualizacao : base_url($a->assinatura); ?>
                    <li class="rounded-xl border border-border p-3 text-center" data-atendimento-item="<?= e('assinatura-' . (int) $a->idAssinatura) ?>">
                        <img src="<?= e(componenteUrl((string) $origem)) ?>" alt="<?= e('Assinatura: ' . ($rotuloAssinatura[$a->tipo] ?? $a->tipo)) ?>" class="mx-auto max-h-24 max-w-full bg-field">
                        <p class="mt-2 text-label-md text-text"><?= e($rotuloAssinatura[$a->tipo] ?? (string) $a->tipo) ?></p>
                        <?php if (! empty($a->nome_assinante)) { ?>
                            <p class="text-caption text-muted"><?= e($a->nome_assinante . (! empty($a->documento_assinante) ? ' · ' . $a->documento_assinante : '')) ?></p>
                        <?php } ?>
                        <p class="text-caption text-muted"><?= e($quando($a->data_assinatura ?? null)) ?></p>
                        <?php if ($podeEditar) { ?>
                            <div class="mt-2">
                                <?= component('button', ['label' => 'Excluir', 'icon' => 'trash-2', 'variant' => 'red', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'remover-assinatura-atendimento', 'data-valor-id' => (string) (int) $a->idAssinatura]]) ?>
                            </div>
                        <?php } ?>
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
</div>

<?php if ($podeEditar) { ?>
    <?php foreach (['foto' => ['checkin/removerFoto', 'foto_id', 'Remover foto?', 'A foto sai do atendimento e do servidor. Essa ação não pode ser desfeita.', 'Remover foto'], 'assinatura' => ['checkin/removerAssinatura', 'assinatura_id', 'Excluir assinatura?', 'A assinatura sai do atendimento. Essa ação não pode ser desfeita.', 'Excluir assinatura']] as $tipo => [$rota, $campo, $titulo, $mensagem, $rotulo]) { ?>
        <form id="<?= e('form-remover-' . $tipo . '-atendimento') ?>" method="post" action="<?= e(site_url($rota)) ?>" hidden data-atendimento-remover="<?= e($tipo) ?>">
            <input type="hidden" name="<?= e($campo) ?>" value="" data-modal-de="<?= e('remover-' . $tipo . '-atendimento') ?>" data-modal-valor="id">
        </form>
        <?= component('modal-confirm', [
            'id' => 'remover-' . $tipo . '-atendimento',
            'title' => $titulo,
            'message' => $mensagem,
            'confirm_label' => $rotulo,
            'confirm_attrs' => ['form' => 'form-remover-' . $tipo . '-atendimento'],
        ]) ?>
    <?php } ?>
<?php } ?>
