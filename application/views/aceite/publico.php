<?php
/**
 * Página pública de aceite do serviço realizado, aberta pelo cliente no link
 * temporário (sem login). Visual da área do cliente, mobile-first
 * (publico/inicio.php). Espelha aprovacao/publico.php.
 *
 * A assinatura é desenhada num canvas (assets/js/assinatura-canvas.js, sem
 * dependências) e vai no campo oculto "assinatura" em base64; o módulo
 * aceite/formulario.js confere os campos e pede a confirmação. Os botões de
 * decisão são de envio (name="decisao"), então Recusar funciona sem
 * JavaScript; o servidor valida tudo de novo (Aceite::confirmar).
 *
 * @var string      $situacao  invalido | expirado | pendente | aceito | recusado
 * @var object|null $os
 * @var string|null $erro
 * @var string      $token
 * @var object|null $emitente
 * @var array       $fotos_etapa  ['entrada'|'durante'|'saida' => list<object>]
 * @var list<object> $assinaturas
 * @var bool        $exigeChamado
 */
$publico = ['titulo' => 'Aceite do serviço', 'emitente' => $emitente ?? null];
include APPPATH . 'views/publico/inicio.php';

$dataHora = static fn ($d) => $d ? date('d/m/Y H:i', strtotime((string) $d)) : '';
$variantes = ['pendente' => 'warning', 'aceito' => 'success', 'recusado' => 'danger'];
$rotulos = ['pendente' => 'Aguardando seu aceite', 'aceito' => 'Aceito', 'recusado' => 'Recusado'];
$caixa = 'rounded-xl border border-border bg-surface p-5 sm:p-6';
$totalFotos = count($fotos_etapa['entrada']) + count($fotos_etapa['durante']) + count($fotos_etapa['saida']);
?>
<?php if ($situacao === 'invalido') { ?>
    <?= component('empty-state', [
        'title' => 'Link inválido',
        'message' => 'Este link de aceite não existe ou foi revogado. Entre em contato com a empresa.',
        'icon' => 'circle-alert',
        'class' => 'bg-surface',
    ]) ?>

<?php } elseif ($situacao === 'expirado') { ?>
    <?= component('empty-state', [
        'title' => 'Link expirado',
        'message' => 'O prazo para confirmar o aceite da OS nº ' . (int) $os->idOs . ' expirou em ' . (dataBr($os->aceite_expira) ?: '--') . '. Solicite um novo link à empresa.',
        'icon' => 'history',
        'class' => 'bg-surface',
    ]) ?>

<?php } else { ?>
    <?php if (! empty($erro)) { ?>
        <?= component('alert', ['message' => (string) $erro, 'variant' => 'danger']) ?>
    <?php } ?>

    <?php if ($situacao === 'aceito') { ?>
        <?= component('alert', ['variant' => 'success', 'title' => 'Serviço aceito', 'message' => 'Por ' . $os->aceite_nome . ' em ' . $dataHora($os->aceite_data) . '.']) ?>
    <?php } elseif ($situacao === 'recusado') { ?>
        <?= component('alert', ['variant' => 'danger', 'title' => 'Serviço recusado', 'message' => 'Por ' . $os->aceite_nome . ' em ' . $dataHora($os->aceite_data) . (! empty($os->aceite_obs) ? '. Motivo: ' . $os->aceite_obs : '.')]) ?>
    <?php } ?>

    <section class="<?= e($caixa) ?>" aria-labelledby="titulo-os">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h1 id="titulo-os" class="font-display text-heading-md text-text">OS nº <?= (int) $os->idOs ?></h1>
            <?= component('pill-status', ['label' => $rotulos[$situacao] ?? $situacao, 'variant' => $variantes[$situacao] ?? 'neutral']) ?>
        </div>

        <dl class="mt-4 grid gap-x-6 gap-y-3 sm:grid-cols-2">
            <?php foreach ([
                'Cliente' => (string) $os->nomeCliente,
                'Responsável' => (string) ($os->nome_responsavel ?? '--'),
                'Abertura' => dataBr($os->dataInicial) ?: '--',
                'Encerramento' => dataBr($os->dataFinal) ?: '--',
            ] as $rotulo => $valor) { ?>
                <div>
                    <dt class="text-caption text-muted"><?= e($rotulo) ?></dt>
                    <dd class="text-body-md text-text [overflow-wrap:anywhere]"><?= e($valor) ?></dd>
                </div>
            <?php } ?>
        </dl>

        <?php if (! empty($os->defeito) || ! empty($os->laudoTecnico)) { ?>
            <dl class="mt-4 flex flex-col gap-3 border-t border-border pt-4">
                <?php if (! empty($os->defeito)) { ?>
                    <div>
                        <dt class="text-caption text-muted">Defeito relatado</dt>
                        <dd class="text-body-md text-text [overflow-wrap:anywhere]"><?= nl2br(e(strip_tags((string) $os->defeito))) ?></dd>
                    </div>
                <?php } ?>
                <?php if (! empty($os->laudoTecnico)) { ?>
                    <div>
                        <dt class="text-caption text-muted">Laudo técnico</dt>
                        <dd class="text-body-md text-text [overflow-wrap:anywhere]"><?= nl2br(e(strip_tags((string) $os->laudoTecnico))) ?></dd>
                    </div>
                <?php } ?>
            </dl>
        <?php } ?>
    </section>

    <?php
    $mostrarPreco = false;
    include APPPATH . 'views/publico/_itens_os.php';
    ?>

    <?php if ($totalFotos > 0) { ?>
        <section class="<?= e($caixa) ?> flex flex-col gap-4" aria-labelledby="titulo-fotos">
            <h2 id="titulo-fotos" class="flex items-center gap-2 text-heading-sm text-text"><?= icon('camera', ['class' => 'size-5 text-muted']) ?> Registro fotográfico do atendimento</h2>
            <?php foreach (['entrada' => 'Entrada', 'durante' => 'Durante', 'saida' => 'Saída'] as $etapa => $rotulo) { ?>
                <?php if (! empty($fotos_etapa[$etapa])) { ?>
                    <div>
                        <h3 class="mb-2 text-label-md text-text"><?= e($rotulo) ?></h3>
                        <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            <?php foreach ($fotos_etapa[$etapa] as $foto) { ?>
                                <?php $urlFoto = site_url('aceite/foto/' . $token . '/' . (int) $foto->idFoto); ?>
                                <li>
                                    <a href="<?= e($urlFoto) ?>" target="_blank" rel="noopener" class="block rounded-md focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring">
                                        <img src="<?= e($urlFoto) ?>" alt="<?= e('Foto de ' . mb_strtolower($rotulo)) ?>" loading="lazy" class="aspect-4/3 w-full rounded-md border border-border object-cover">
                                    </a>
                                </li>
                            <?php } ?>
                        </ul>
                    </div>
                <?php } ?>
            <?php } ?>
        </section>
    <?php } ?>

    <?php if (! empty($assinaturas)) { ?>
        <section class="<?= e($caixa) ?> flex flex-col gap-3" aria-labelledby="titulo-assinaturas">
            <h2 id="titulo-assinaturas" class="flex items-center gap-2 text-heading-sm text-text"><?= icon('pencil', ['class' => 'size-5 text-muted']) ?> Assinaturas do atendimento</h2>
            <ul class="grid gap-3 sm:grid-cols-2">
                <?php foreach ($assinaturas as $a) { ?>
                    <li><img src="<?= e(site_url('aceite/assinatura/' . $token . '/' . (int) $a->idAssinatura)) ?>" alt="Assinatura do atendimento" loading="lazy" class="h-28 w-full rounded-md border border-border bg-surface object-contain p-1"></li>
                <?php } ?>
            </ul>
        </section>
    <?php } ?>

    <?php if ($situacao === 'pendente') { ?>
        <section class="<?= e($caixa) ?> flex flex-col gap-4" aria-labelledby="titulo-aceite">
            <div>
                <p class="text-caption text-muted">Falta só 1 passo: confira o serviço, assine no quadro e toque em confirmar.</p>
                <h2 id="titulo-aceite" class="text-heading-sm text-text">Confirme o aceite do serviço</h2>
                <p class="mt-1 text-body-md text-muted">Confirme que o serviço foi realizado a contento. Ao aceitar, assine no quadro abaixo.</p>
            </div>

            <form method="post" action="<?= e(site_url('aceite/confirmar')) ?>" novalidate class="flex flex-col gap-4" <?= js_module('aceite/formulario') ?>>
                <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <input type="hidden" name="assinatura" value="" data-assinatura-dados>

                <?= component('input', [
                    'name' => 'nome',
                    'id' => 'nome',
                    'label' => 'Seu nome',
                    'placeholder' => 'Nome de quem confirma o aceite',
                    'required' => true,
                    'autocomplete' => 'name',
                    'attrs' => ['maxlength' => 150, 'data-msg-vazio' => 'Informe seu nome.'],
                ]) ?>

                <?php if (! empty($exigeChamado)) { ?>
                    <?= component('input', [
                        'name' => 'chamado_id',
                        'id' => 'chamado_id',
                        'label' => 'Nº do chamado',
                        'value' => (string) ($os->chamado_id ?? '') !== '' ? (string) $os->chamado_id : null,
                        'placeholder' => 'Número do chamado aberto para este serviço',
                        'help' => 'Obrigatório para aprovar este atendimento.',
                        'required' => true,
                        'autocomplete' => 'off',
                        'attrs' => ['maxlength' => 60, 'data-msg-vazio' => 'Informe o Nº do chamado para aprovar o serviço.', 'data-exige-aceite' => true],
                    ]) ?>
                <?php } ?>

                <div class="flex flex-col gap-1.5">
                    <span id="rotulo-assinatura" class="text-label-md text-text">Assinatura <span class="text-danger-ink" aria-hidden="true">*</span></span>
                    <div class="overflow-hidden rounded-md border border-input bg-surface" data-assinatura-caixa>
                        <canvas id="canvasAssinatura" class="block w-full touch-none" aria-labelledby="rotulo-assinatura" role="img"></canvas>
                    </div>
                    <p id="canvasAssinatura-ajuda" class="text-caption text-muted">Desenhe com o dedo ou o mouse. Só é exigida para aceitar o serviço.</p>
                    <div>
                        <?= component('button', ['label' => 'Limpar assinatura', 'variant' => 'ghost', 'size' => 'sm', 'icon' => 'trash-2', 'attrs' => ['data-assinatura-limpar' => true]]) ?>
                    </div>
                </div>

                <?= component('textarea', [
                    'name' => 'obs',
                    'id' => 'obs',
                    'label' => 'Motivo da recusa (obrigatório para recusar)',
                    'rows' => 3,
                    'placeholder' => 'Descreva o motivo, se for recusar',
                    'attrs' => ['data-msg-vazio' => 'Descreva o motivo da recusa.'],
                ]) ?>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <?= component('button', ['label' => 'Aceitar serviço', 'type' => 'submit', 'size' => 'lg', 'icon' => 'check', 'name' => 'decisao', 'value' => 'aceito', 'class' => 'sm:flex-1', 'attrs' => ['data-confirmar' => 'Confirma o ACEITE do serviço realizado?', 'data-decisao' => 'aceito']]) ?>
                    <?= component('button', ['label' => 'Recusar', 'type' => 'submit', 'size' => 'lg', 'variant' => 'outline', 'icon' => 'x', 'name' => 'decisao', 'value' => 'recusado', 'class' => 'sm:flex-1', 'attrs' => ['data-confirmar' => 'Confirma a RECUSA do serviço?', 'data-decisao' => 'recusado']]) ?>
                </div>
            </form>

            <p class="text-center text-caption text-muted">Válido até <?= e(dataBr($os->aceite_expira) ?: '--') ?>. Este link é pessoal e deixa de funcionar após a sua decisão.</p>
        </section>

        <script src="<?= e(assetUrl('assets/js/assinatura-canvas.js')) ?>"></script>
    <?php } ?>
<?php } ?>
<?php include APPPATH . 'views/publico/fim.php'; ?>
