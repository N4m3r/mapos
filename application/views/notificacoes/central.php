<?php
/**
 * Central de Notificações: tela única (Notificacoes::index).
 *
 * Abas: Eventos (o que avisa), Pendências (atividades não programadas sem
 * assinatura ou sem chamado), Canais (por onde avisa), Modelos (os textos) e
 * Histórico (o que foi enviado). Cada aba é um partial (_eventos, _pendencias,
 * _canais, _modelos, _historico). O módulo notificacoes/central liga os
 * testes de envio da aba Canais e o modal de exclusão.
 *
 * Variáveis: $abaAtiva, $porEvento, $eventosSemGatilho, $ordemGrupos,
 * $intervalo, $smtp, $whatsapp, $whatsappAtivo, $osNotification,
 * $emailAutomatico, $notificaWhats, $podeSistema, $podeEmail, $modelosEmail,
 * $modelosWhatsapp, $canalFiltro, $statusFiltro, $historico, $totais,
 * $filaPendente
 */
$abas = [
    'eventos' => ['Eventos', 'info'],
    'pendencias' => ['Pendências', 'circle-alert'],
    'canais' => ['Canais', 'settings'],
    'modelos' => ['Modelos', 'message-circle'],
    'historico' => ['Histórico', 'history'],
];

$emailPronto = trim((string) ($smtp['EMAIL_SMTP_HOST'] ?? '')) !== ''
    && trim((string) ($smtp['EMAIL_SMTP_USER'] ?? '')) !== '';
$wppPronto = trim((string) ($whatsapp['WHATSAPP_EVOLUTION_URL'] ?? '')) !== ''
    && trim((string) ($whatsapp['WHATSAPP_EVOLUTION_APIKEY'] ?? '')) !== '';

$itensAbas = [];
foreach ($abas as $slug => [$rotulo, $icone]) {
    $item = [
        'label' => $rotulo,
        'icon' => $icone,
        'url' => site_url('notificacoes') . ($slug === 'eventos' ? '' : '?aba=' . $slug),
        'active' => $abaAtiva === $slug,
    ];
    if ($slug === 'eventos') {
        $item['count'] = count($porEvento);
    } elseif ($slug === 'pendencias' && ! empty($pendencias)) {
        $item['count'] = count($pendencias);
    } elseif ($slug === 'modelos') {
        $item['count'] = count($modelosEmail) + count($modelosWhatsapp);
    } elseif ($slug === 'historico' && (int) $totais['falhas'] > 0) {
        $item['count'] = (int) $totais['falhas'];
    }
    $itensAbas[] = $item;
}
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('notificacoes/central') ?>>
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Central de notificações</h1>
            <p class="text-caption text-muted">Avisos automáticos do sistema: eventos, canais, textos e o histórico dos envios.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <?= component('pill-status', ['label' => 'E-mail ' . ($emailPronto ? 'pronto' : 'sem SMTP'), 'variant' => $emailPronto ? 'success' : 'neutral', 'dot' => true]) ?>
            <?= component('pill-status', ['label' => 'WhatsApp ' . (($wppPronto && $whatsappAtivo) ? 'pronto' : 'desligado'), 'variant' => ($wppPronto && $whatsappAtivo) ? 'success' : 'neutral', 'dot' => true]) ?>
        </div>
    </header>

    <?= component('tabs', ['label' => 'Seções da central de notificações', 'items' => $itensAbas, 'class' => 'nt-abas']) ?>

    <div class="flex flex-col gap-4">
        <?php $this->load->view('notificacoes/_' . $abaAtiva); ?>
    </div>
</div>

<form id="form-acao-notificacao" method="post" action="<?= e(site_url('notificacoes')) ?>" hidden>
    <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
</form>
<?= component('modal-confirm', [
    'id' => 'excluir-notificacao',
    'title' => 'Confirmar exclusão?',
    'message' => new HtmlSeguro('<span data-modal-valor="texto"></span>'),
    'confirm_label' => 'Excluir',
    'cancel_label' => 'Voltar',
    'confirm_attrs' => ['form' => 'form-acao-notificacao'],
]) ?>
