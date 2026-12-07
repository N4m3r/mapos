<?php
/**
 * Configuração de um evento de notificação (Notificacoes::evento).
 *
 * Edita o gatilho principal do evento. Gatilhos extras do mesmo evento
 * (variações) continuam valendo e aparecem no rodapé. O módulo
 * notificacoes/evento carrega os grupos do WhatsApp e monta os chips dos
 * filtros de clientes e projetos (autocomplete).
 *
 * Variáveis: $eventoSlug, $eventoInfo, $gatilho, $gatilhosEvento, $canais,
 * $destinatarios, $blocos, $anexos, $whatsappTemplates, $emailTemplates,
 * $clientesSelecionados, $projetosSelecionados, $ehOs, $ehProjeto, $podeSistema
 */
$tokenName = $this->security->get_csrf_token_name();
$tokenHash = $this->security->get_csrf_hash();

$selCanais = notif_lista($gatilho->canais ?? null);
$selDest = notif_lista($gatilho->destinatarios ?? null);
$selBlocos = notif_lista($gatilho->blocos ?? null);
$selAnexos = notif_lista($gatilho->anexos ?? null);
$selGrupos = notif_lista($gatilho->whatsapp_grupos ?? null);
$emailDestRaw = implode("\n", notif_lista($gatilho->email_destinatarios ?? null));
$podeSistema = ! empty($podeSistema);

$caixa = 'flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 sm:p-6';
$grade = 'grid gap-4 sm:grid-cols-2';
$opcoesTexto = static function ($modelos) {
    $opcoes = ['' => '— padrão do sistema —'];
    foreach ($modelos as $m) {
        $opcoes[(string) $m->slug] = (string) $m->nome;
    }

    return $opcoes;
};
$chipClasses = 'inline-flex items-center gap-1.5 rounded-full border border-border bg-surface-subtle py-1 pr-1 pl-3 text-caption text-text';
?>
<div class="flex max-w-4xl flex-col gap-4 pt-2 pb-8" <?= js_module('notificacoes/evento') ?>>
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="flex items-center gap-2 font-display text-heading-xl text-text"><?= icon(notif_evento_icone($eventoSlug), ['class' => 'size-6 text-muted']) ?> <?= e($eventoInfo['nome']) ?></h1>
            <p class="text-caption text-muted"><?= e($eventoInfo['grupo']) ?> · por onde este aviso sai, para quem e com qual texto.</p>
        </div>
        <?= component('button', ['label' => 'Voltar à central', 'icon' => 'chevron-left', 'variant' => 'outline', 'href' => site_url('notificacoes')]) ?>
    </header>

    <?php if (! $podeSistema) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => 'Seu perfil pode consultar este evento, mas só quem configura o sistema pode alterá-lo.']) ?>
    <?php } ?>

    <form action="<?= e(site_url('notificacoes/salvarEvento')) ?>" method="post" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($tokenName) ?>" value="<?= e($tokenHash) ?>">
        <input type="hidden" name="evento" value="<?= e($eventoSlug) ?>">

        <section class="<?= e($caixa) ?>" aria-labelledby="ev-estado">
            <h2 id="ev-estado" class="sr-only">Estado do evento</h2>
            <?= component('switch', ['name' => 'ativo', 'label' => 'Evento ligado', 'value' => '1', 'checked' => (int) ($gatilho->ativo ?? 0) === 1, 'help' => 'Desligado, o sistema não avisa nada para este evento.']) ?>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="ev-canais">
            <h2 id="ev-canais" class="text-heading-sm text-text">Por onde disparar</h2>
            <div class="flex flex-wrap gap-x-6 gap-y-2">
                <?php foreach ($canais as $valor => $rotulo) { ?>
                    <?= component('checkbox', ['name' => 'canais[]', 'id' => 'canal-' . $valor, 'value' => (string) $valor, 'label' => (string) $rotulo, 'checked' => in_array((string) $valor, $selCanais, true)]) ?>
                <?php } ?>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="ev-dest">
            <h2 id="ev-dest" class="text-heading-sm text-text">Para quem</h2>
            <div class="flex flex-wrap gap-x-6 gap-y-2">
                <?php foreach ($destinatarios as $valor => $rotulo) { ?>
                    <?= component('checkbox', ['name' => 'destinatarios[]', 'id' => 'dest-' . $valor, 'value' => (string) $valor, 'label' => (string) $rotulo, 'checked' => in_array((string) $valor, $selDest, true)]) ?>
                <?php } ?>
            </div>
        </section>

        <?php if (! empty($whatsappTemplates) || ! empty($emailTemplates)) { ?>
            <section class="<?= e($caixa) ?>" aria-labelledby="ev-textos">
                <h2 id="ev-textos" class="text-heading-sm text-text">Textos</h2>
                <div class="<?= e($grade) ?>">
                    <?php if (! empty($whatsappTemplates)) { ?>
                        <?= component('select', ['name' => 'whatsapp_template', 'label' => 'Modelo de WhatsApp', 'options' => $opcoesTexto($whatsappTemplates), 'selected' => (string) ($gatilho->whatsapp_template ?? '')]) ?>
                    <?php } ?>
                    <?php if (! empty($emailTemplates)) { ?>
                        <?= component('select', ['name' => 'template_slug', 'label' => 'Modelo de e-mail', 'options' => $opcoesTexto($emailTemplates), 'selected' => (string) ($gatilho->template_slug ?? '')]) ?>
                    <?php } ?>
                </div>
            </section>
        <?php } ?>

        <section class="<?= e($caixa) ?>" aria-labelledby="ev-grupos">
            <h2 id="ev-grupos" class="text-heading-sm text-text">Grupos de WhatsApp</h2>
            <p class="text-caption text-muted">Além dos destinatários acima, envia também para os grupos escolhidos. Requer o canal WhatsApp e a Evolution API ativa.</p>
            <div class="flex flex-wrap items-center gap-3">
                <?= component('button', ['label' => 'Carregar grupos', 'icon' => 'download', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-carregar-grupos' => true, 'data-url' => site_url('whatsapp/grupos')]]) ?>
                <span class="text-caption text-muted" role="status" aria-live="polite" data-grupos-saida></span>
            </div>
            <div class="flex flex-col gap-2" data-grupos>
                <?php foreach ($selGrupos as $jid) { ?>
                    <?= component('checkbox', ['name' => 'whatsapp_grupos[]', 'id' => 'grupo-' . md5($jid), 'value' => (string) $jid, 'label' => (string) $jid, 'checked' => true]) ?>
                <?php } ?>
                <p class="text-caption text-muted" data-grupos-vazio <?= empty($selGrupos) ? '' : 'hidden' ?>>Nenhum grupo selecionado.</p>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="ev-clientes">
            <h2 id="ev-clientes" class="text-heading-sm text-text">Filtro de clientes</h2>
            <p class="text-caption text-muted">Sem clientes, o evento vale para todos.</p>
            <div class="relative" data-autocomplete="<?= e(site_url('notificacoes/autoCompleteCliente')) ?>" data-autocomplete-alvo="nt-cliente-id" data-autocomplete-min="2" data-chips-alvo="cliente">
                <?= component('input', ['name' => 'nt_busca_cliente', 'id' => 'nt-busca-cliente', 'label' => 'Buscar cliente', 'placeholder' => 'Nome, documento ou telefone', 'autocomplete' => 'off']) ?>
                <input type="hidden" id="nt-cliente-id" value="">
            </div>
            <ul class="flex min-h-9 flex-wrap gap-2" data-chips="cliente" data-campo="whatsapp_clientes[]" aria-label="Clientes selecionados">
                <?php foreach ($clientesSelecionados as $c) { ?>
                    <?php $doc = trim((string) $c->documento); ?>
                    <li class="<?= e($chipClasses) ?>" data-chip>
                        <?= e($c->nomeCliente . ($doc !== '' ? ' — ' . $doc : '')) ?>
                        <input type="hidden" name="whatsapp_clientes[]" value="<?= (int) $c->idClientes ?>">
                        <?= component('button', ['label' => 'Remover ' . $c->nomeCliente, 'icon' => 'x', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'attrs' => ['data-chip-remover' => true]]) ?>
                    </li>
                <?php } ?>
            </ul>
        </section>

        <?php if ($ehProjeto) { ?>
            <section class="<?= e($caixa) ?>" aria-labelledby="ev-projetos">
                <h2 id="ev-projetos" class="text-heading-sm text-text">Projetos e acompanhamento</h2>
                <?= component('textarea', [
                    'name' => 'email_destinatarios_raw',
                    'label' => 'E-mails fixos de acompanhamento',
                    'rows' => 3,
                    'value' => $emailDestRaw !== '' ? $emailDestRaw : null,
                    'placeholder' => 'responsavel1@empresa.com',
                    'help' => 'Um por linha.',
                ]) ?>
                <?= component('checkbox', ['name' => 'email_conversa', 'value' => '1', 'label' => 'Manter os e-mails deste projeto como uma única conversa (thread)', 'checked' => (int) ($gatilho->email_conversa ?? 0) === 1]) ?>

                <div class="relative" data-autocomplete="<?= e(site_url('notificacoes/autoCompleteProjeto')) ?>" data-autocomplete-alvo="nt-projeto-id" data-autocomplete-min="2" data-chips-alvo="projeto">
                    <?= component('input', ['name' => 'nt_busca_projeto', 'id' => 'nt-busca-projeto', 'label' => 'Filtro de projetos', 'placeholder' => 'Nome ou código do projeto', 'autocomplete' => 'off', 'help' => 'Sem projetos, vale para todos.']) ?>
                    <input type="hidden" id="nt-projeto-id" value="">
                </div>
                <ul class="flex min-h-9 flex-wrap gap-2" data-chips="projeto" data-campo="projetos_id[]" aria-label="Projetos selecionados">
                    <?php foreach ($projetosSelecionados as $p) { ?>
                        <?php $cod = trim((string) $p->codigo); ?>
                        <li class="<?= e($chipClasses) ?>" data-chip>
                            <?= e($p->nome . ($cod !== '' ? ' — ' . $cod : '')) ?>
                            <input type="hidden" name="projetos_id[]" value="<?= (int) $p->idObra ?>">
                            <?= component('button', ['label' => 'Remover ' . $p->nome, 'icon' => 'x', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'attrs' => ['data-chip-remover' => true]]) ?>
                        </li>
                    <?php } ?>
                </ul>
            </section>
        <?php } ?>

        <?php if (! empty($temReenvio)) { ?>
            <section class="<?= e($caixa) ?>" aria-labelledby="ev-reenvio">
                <h2 id="ev-reenvio" class="text-heading-sm text-text">Reenvio do link até a assinatura</h2>
                <p class="text-caption text-muted">
                    Vazio ou 0 desliga. Enquanto o cliente não aceitar ou recusar, o link é reenviado só para ele (modelo "Aceite: lembrete de assinatura").
                    Para ao assinar, ao recusar, se a OS for cancelada ou quando acabam as tentativas (evento "Aceite sem resposta").
                    Precisa do agendamento <code>php index.php lembretes/aceite</code> a cada 15 minutos.
                </p>
                <div class="<?= e($grade) ?>">
                    <?= component('input', ['name' => 'reenvio_intervalo_horas', 'label' => 'Reenviar a cada (horas)', 'type' => 'number', 'placeholder' => '24', 'value' => ($gatilho->reenvio_intervalo_horas ?? '') !== '' ? $gatilho->reenvio_intervalo_horas : null, 'attrs' => ['min' => 0, 'max' => (int) Aceite_reenvio::INTERVALO_MAX_HORAS]]) ?>
                    <?= component('input', ['name' => 'reenvio_max_tentativas', 'label' => 'Máximo de reenvios', 'type' => 'number', 'placeholder' => '5', 'value' => ($gatilho->reenvio_max_tentativas ?? '') !== '' ? $gatilho->reenvio_max_tentativas : null, 'attrs' => ['min' => 0, 'max' => (int) Aceite_reenvio::TENTATIVAS_MAX]]) ?>
                </div>
            </section>
        <?php } ?>

        <?php if ($ehOs) { ?>
            <section class="<?= e($caixa) ?>" aria-labelledby="ev-blocos">
                <h2 id="ev-blocos" class="text-heading-sm text-text">O que a notificação de OS deve conter</h2>
                <div class="flex flex-wrap gap-x-6 gap-y-2">
                    <?php foreach ($blocos as $valor => $rotulo) { ?>
                        <?= component('checkbox', ['name' => 'blocos[]', 'id' => 'bloco-' . $valor, 'value' => (string) $valor, 'label' => (string) $rotulo, 'checked' => in_array((string) $valor, $selBlocos, true)]) ?>
                    <?php } ?>
                </div>
            </section>
        <?php } ?>

        <section class="<?= e($caixa) ?>" aria-labelledby="ev-anexos">
            <h2 id="ev-anexos" class="text-heading-sm text-text">Anexos no e-mail</h2>
            <div class="flex flex-wrap gap-x-6 gap-y-2">
                <?php foreach ($anexos as $valor => $rotulo) { ?>
                    <?= component('checkbox', ['name' => 'anexos[]', 'id' => 'anexo-' . $valor, 'value' => (string) $valor, 'label' => 'Anexar ' . mb_strtolower((string) $rotulo) . ' no e-mail', 'checked' => in_array((string) $valor, $selAnexos, true)]) ?>
                <?php } ?>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <?= component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'href' => site_url('notificacoes')]) ?>
            <?= component('button', ['label' => 'Salvar evento', 'icon' => 'save', 'type' => 'submit', 'disabled' => ! $podeSistema]) ?>
        </div>
    </form>

    <?php if ($podeSistema && $gatilho) { ?>
        <section class="<?= e($caixa) ?>" aria-labelledby="ev-outras">
            <h2 id="ev-outras" class="text-heading-sm text-text">Outras ações deste evento</h2>
            <p class="text-caption text-muted">Este evento tem <?= count($gatilhosEvento) ?> configuração(ões). Uma cópia nasce desligada, para você ajustar antes de ativar.</p>
            <div class="flex flex-wrap gap-2">
                <form method="post" action="<?= e(site_url('notificacoes/clonar/' . rawurlencode($eventoSlug))) ?>">
                    <input type="hidden" name="<?= e($tokenName) ?>" value="<?= e($tokenHash) ?>">
                    <?= component('button', ['label' => 'Duplicar', 'icon' => 'copy', 'variant' => 'outline', 'type' => 'submit']) ?>
                </form>
                <?= component('button', ['label' => 'Excluir configuração', 'icon' => 'trash-2', 'variant' => 'outline', 'class' => 'hover:text-danger-ink', 'attrs' => [
                    'data-modal-abrir' => 'excluir-notificacao',
                    'data-acao-url' => site_url('notificacoes/excluir/' . rawurlencode($eventoSlug)),
                    'data-valor-texto' => 'A configuração deste evento será excluída e ele volta ao padrão do sistema (sem aviso).',
                ]]) ?>
            </div>
        </section>
    <?php } ?>
</div>

<form id="form-acao-notificacao" method="post" action="<?= e(site_url('notificacoes')) ?>" hidden>
    <input type="hidden" name="<?= e($tokenName) ?>" value="<?= e($tokenHash) ?>">
</form>
<?= component('modal-confirm', [
    'id' => 'excluir-notificacao',
    'title' => 'Confirmar exclusão?',
    'message' => new HtmlSeguro('<span data-modal-valor="texto"></span>'),
    'confirm_label' => 'Excluir',
    'cancel_label' => 'Voltar',
    'confirm_attrs' => ['form' => 'form-acao-notificacao'],
]) ?>
