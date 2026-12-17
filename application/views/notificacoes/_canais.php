<?php
/**
 * Aba Canais da Central de Notificações.
 *
 * Credenciais de e-mail (SMTP) e de WhatsApp (Evolution API), intervalo do
 * disparo automático e os avisos automáticos de OS que antes ficavam na aba
 * Notificações de Configurações. Os botões de teste (data-teste-*) são ligados
 * pelo módulo notificacoes/central, que mostra o resultado em data-teste-saida.
 *
 * Variáveis: $smtp, $whatsapp, $intervalo, $osNotification, $emailAutomatico,
 * $notificaWhats, $podeSistema, $envDisponivel
 */
$tokenName = $this->security->get_csrf_token_name();
$tokenHash = $this->security->get_csrf_hash();

$emailPronto = trim((string) ($smtp['EMAIL_SMTP_HOST'] ?? '')) !== ''
    && trim((string) ($smtp['EMAIL_SMTP_USER'] ?? '')) !== '';
$wppPronto = trim((string) ($whatsapp['WHATSAPP_EVOLUTION_URL'] ?? '')) !== ''
    && trim((string) ($whatsapp['WHATSAPP_EVOLUTION_APIKEY'] ?? '')) !== '';
$wppLigado = notif_env_booleano($whatsapp['WHATSAPP_EVOLUTION_ENABLED'] ?? 'false');
$envExiste = (bool) ($envDisponivel ?? is_file(env_arquivo()));
$editavel = $podeSistema && $envExiste;
$cripto = (string) ($smtp['EMAIL_SMTP_CRYPTO'] ?? 'tls');
$ssl = notif_env_booleano($whatsapp['WHATSAPP_EVOLUTION_VERIFY_SSL'] ?? 'true');
$caixa = 'flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 sm:p-6';
$grade = 'grid gap-4 sm:grid-cols-2';
?>

<?php if (! $podeSistema) { ?>
    <?= component('alert', ['variant' => 'warning', 'message' => 'Seu perfil pode consultar os canais, mas só quem configura o sistema pode alterar credenciais e disparar testes.']) ?>
<?php } elseif (! $envExiste) { ?>
    <?= component('alert', [
        'variant' => 'warning',
        'message' => new HtmlSeguro('O arquivo <code>application/.env</code> não existe nesta instalação, então as credenciais não podem ser gravadas por aqui. Conclua a instalação (ou crie o .env) e volte. Os demais ajustes continuam funcionando.'),
    ]) ?>
<?php } ?>

<div class="grid gap-4 xl:grid-cols-2">
    <section class="<?= e($caixa) ?>" aria-labelledby="canal-email">
        <div class="flex flex-wrap items-center gap-2">
            <?= icon('mail', ['class' => 'size-5 text-muted']) ?>
            <h2 id="canal-email" class="text-heading-sm text-text">E-mail (SMTP)</h2>
            <?= component('pill-status', ['label' => $emailPronto ? 'Configurado' : 'Sem servidor', 'variant' => $emailPronto ? 'success' : 'neutral']) ?>
        </div>

        <?php if ($editavel) { ?>
            <form action="<?= e(site_url('notificacoes/salvarEmail')) ?>" method="post" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
                <input type="hidden" name="<?= e($tokenName) ?>" value="<?= e($tokenHash) ?>">
                <div class="<?= e($grade) ?>">
                    <?= component('select', ['name' => 'EMAIL_PROTOCOL', 'label' => 'Protocolo', 'options' => ['smtp' => 'smtp', 'mail' => 'mail (função do servidor)'], 'selected' => $smtp['EMAIL_PROTOCOL'] ?? '']) ?>
                    <?= component('input', ['name' => 'EMAIL_SMTP_HOST', 'label' => 'Servidor (host)', 'placeholder' => 'smtp.suaempresa.com', 'value' => ($smtp['EMAIL_SMTP_HOST'] ?? '') !== '' ? $smtp['EMAIL_SMTP_HOST'] : null]) ?>
                    <?= component('select', ['name' => 'EMAIL_SMTP_CRYPTO', 'label' => 'Criptografia', 'options' => ['tls' => 'tls (porta 587)', 'ssl' => 'ssl (porta 465)', '' => 'nenhuma (porta 25)'], 'selected' => $cripto === 'none' ? '' : $cripto]) ?>
                    <?= component('input', ['name' => 'EMAIL_SMTP_PORT', 'label' => 'Porta', 'placeholder' => '587', 'value' => ($smtp['EMAIL_SMTP_PORT'] ?? '') !== '' ? $smtp['EMAIL_SMTP_PORT'] : null, 'attrs' => ['inputmode' => 'numeric']]) ?>
                    <?= component('input', ['name' => 'EMAIL_SMTP_USER', 'label' => 'Usuário', 'placeholder' => 'conta@suaempresa.com', 'autocomplete' => 'off', 'value' => ($smtp['EMAIL_SMTP_USER'] ?? '') !== '' ? $smtp['EMAIL_SMTP_USER'] : null]) ?>
                    <?= component('input', ['name' => 'EMAIL_SMTP_PASS', 'label' => 'Senha', 'type' => 'password', 'placeholder' => 'Deixe em branco para manter a atual', 'autocomplete' => 'new-password']) ?>
                </div>
                <div class="flex flex-wrap justify-end gap-2">
                    <?= component('button', ['label' => 'Salvar e-mail', 'icon' => 'save', 'variant' => 'outline', 'type' => 'submit']) ?>
                </div>
            </form>

            <div class="flex flex-col gap-3 border-t border-border pt-4">
                <div class="grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                    <?= component('input', ['name' => 'nt_teste_email', 'id' => 'nt_teste_email', 'label' => 'Enviar e-mail de teste para', 'type' => 'email', 'placeholder' => 'e-mail para receber o teste']) ?>
                    <?= component('button', ['label' => 'Enviar teste', 'icon' => 'mail', 'variant' => 'outline', 'attrs' => ['data-teste-email' => true, 'data-url' => site_url('mapos/testarEmailAnexo')]]) ?>
                </div>
                <p class="text-caption text-muted" role="status" aria-live="polite" data-teste-saida="email">O teste usa as credenciais já salvas. A senha só é trocada quando você digita uma nova.</p>
            </div>
        <?php } else { ?>
            <p class="text-body-md text-text">Servidor: <?= e($smtp['EMAIL_SMTP_HOST'] ?? '—') ?><br>Usuário: <?= e($smtp['EMAIL_SMTP_USER'] ?? '—') ?></p>
        <?php } ?>
    </section>

    <section class="<?= e($caixa) ?>" aria-labelledby="canal-whatsapp">
        <div class="flex flex-wrap items-center gap-2">
            <?= icon('message-circle', ['class' => 'size-5 text-muted']) ?>
            <h2 id="canal-whatsapp" class="text-heading-sm text-text">WhatsApp (Evolution API)</h2>
            <?= component('pill-status', ['label' => $wppPronto ? ($wppLigado ? 'Ligado' : 'Desligado') : 'Sem credenciais', 'variant' => $wppPronto && $wppLigado ? 'success' : 'neutral']) ?>
        </div>

        <?php if ($editavel) { ?>
            <form action="<?= e(site_url('notificacoes/salvarWhatsapp')) ?>" method="post" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
                <input type="hidden" name="<?= e($tokenName) ?>" value="<?= e($tokenHash) ?>">
                <div class="<?= e($grade) ?>">
                    <?= component('select', ['name' => 'WHATSAPP_EVOLUTION_ENABLED', 'label' => 'Envio automático', 'options' => ['true' => 'Ativado', 'false' => 'Desativado'], 'selected' => $wppLigado ? 'true' : 'false']) ?>
                    <?= component('input', ['name' => 'WHATSAPP_EVOLUTION_URL', 'label' => 'URL da instância', 'placeholder' => 'https://evo.suaempresa.com', 'value' => ($whatsapp['WHATSAPP_EVOLUTION_URL'] ?? '') !== '' ? $whatsapp['WHATSAPP_EVOLUTION_URL'] : null]) ?>
                    <?= component('input', ['name' => 'WHATSAPP_EVOLUTION_APIKEY', 'label' => 'API Key', 'type' => 'password', 'autocomplete' => 'new-password', 'value' => ($whatsapp['WHATSAPP_EVOLUTION_APIKEY'] ?? '') !== '' ? $whatsapp['WHATSAPP_EVOLUTION_APIKEY'] : null]) ?>
                    <?= component('input', ['name' => 'WHATSAPP_EVOLUTION_INSTANCE', 'label' => 'Instância', 'value' => ($whatsapp['WHATSAPP_EVOLUTION_INSTANCE'] ?? '') !== '' ? $whatsapp['WHATSAPP_EVOLUTION_INSTANCE'] : null]) ?>
                    <?= component('select', ['name' => 'WHATSAPP_EVOLUTION_VERIFY_SSL', 'label' => 'Verificar certificado', 'options' => ['true' => 'Sim (recomendado)', 'false' => 'Não (aceitar certificado inválido)'], 'selected' => $ssl ? 'true' : 'false']) ?>
                    <?= component('input', ['name' => 'WHATSAPP_EVOLUTION_AUTO_STATUS', 'label' => 'Status da OS que avisam sozinhos', 'placeholder' => 'Ex.: Finalizado,Faturado', 'value' => ($whatsapp['WHATSAPP_EVOLUTION_AUTO_STATUS'] ?? '') !== '' ? $whatsapp['WHATSAPP_EVOLUTION_AUTO_STATUS'] : null]) ?>
                </div>
                <div class="flex flex-wrap justify-end gap-2">
                    <?= component('button', ['label' => 'Salvar WhatsApp', 'icon' => 'save', 'variant' => 'outline', 'type' => 'submit']) ?>
                </div>
            </form>

            <div class="flex flex-col gap-3 border-t border-border pt-4">
                <?= component('input', ['name' => 'nt_teste_numero', 'id' => 'nt_teste_numero', 'label' => 'Número para o teste', 'type' => 'tel', 'placeholder' => 'Número com DDI e DDD']) ?>
                <div class="flex flex-wrap gap-2">
                    <?= component('button', ['label' => 'Testar conexão', 'icon' => 'settings', 'variant' => 'outline', 'attrs' => ['data-teste-wpp' => 'conexao', 'data-url' => site_url('whatsapp/testar')]]) ?>
                    <?= component('button', ['label' => 'Enviar teste', 'icon' => 'message-circle', 'variant' => 'outline', 'attrs' => ['data-teste-wpp' => 'envio', 'data-url' => site_url('whatsapp/testar')]]) ?>
                </div>
                <p class="text-caption text-muted" role="status" aria-live="polite" data-teste-saida="wpp">Salve antes de testar. Sem número, "Testar conexão" só verifica a instância.</p>
            </div>
        <?php } else { ?>
            <p class="text-body-md text-text">Instância: <?= e($whatsapp['WHATSAPP_EVOLUTION_INSTANCE'] ?? '—') ?><br>URL: <?= e($whatsapp['WHATSAPP_EVOLUTION_URL'] ?? '—') ?></p>
        <?php } ?>
    </section>
</div>

<?php if ($podeSistema) { ?>
    <section class="<?= e($caixa) ?>" aria-labelledby="canal-disparo">
        <h2 id="canal-disparo" class="text-heading-sm text-text">Disparo automático e avisos de OS</h2>
        <div class="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
            <form action="<?= e(site_url('notificacoes/salvarDespacho')) ?>" method="post" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
                <input type="hidden" name="<?= e($tokenName) ?>" value="<?= e($tokenHash) ?>">
                <?= component('input', [
                    'name' => 'notif_intervalo_disparo',
                    'label' => 'Intervalo do disparo da fila (segundos)',
                    'type' => 'number',
                    'value' => (int) $intervalo,
                    'help' => 'O sistema envia a fila de e-mails sozinho, sem cron externo. Mínimo de 30 segundos.',
                    'attrs' => ['min' => 30, 'step' => 10],
                ]) ?>
                <div class="flex justify-end">
                    <?= component('button', ['label' => 'Salvar intervalo', 'icon' => 'save', 'variant' => 'outline', 'type' => 'submit']) ?>
                </div>
            </form>

            <form action="<?= e(site_url('notificacoes/salvarLegado')) ?>" method="post" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
                <input type="hidden" name="<?= e($tokenName) ?>" value="<?= e($tokenHash) ?>">
                <div class="<?= e($grade) ?>">
                    <?= component('select', ['name' => 'os_notification', 'label' => 'E-mail automático ao abrir/editar a OS', 'selected' => $osNotification, 'options' => [
                        'todos' => 'Todos (cliente, técnico e empresa)',
                        'cliente' => 'Somente o cliente',
                        'tecnico' => 'Somente o técnico',
                        'emitente' => 'Somente a empresa',
                        'nenhum' => 'Não enviar',
                    ]]) ?>
                    <?= component('select', ['name' => 'email_automatico', 'label' => 'Envio automático no cadastro de OS', 'selected' => (string) $emailAutomatico === '1' ? '1' : '0', 'options' => ['1' => 'Ativado', '0' => 'Desativado']]) ?>
                </div>
                <?= component('textarea', [
                    'name' => 'notifica_whats',
                    'label' => 'Texto do botão "Enviar por WhatsApp" (link wa.me)',
                    'rows' => 4,
                    'value' => (string) $notificaWhats !== '' ? $notificaWhats : null,
                    'placeholder' => 'Prezado(a), {CLIENTE_NOME}...',
                    'help' => 'Tags: {CLIENTE_NOME}, {NUMERO_OS}, {STATUS_OS}, {VALOR_OS}, {DESCRI_PRODUTOS}, {EMITENTE}, {TELEFONE_EMITENTE}, {OBS_OS}, {DEFEITO_OS}, {LAUDO_OS}, {DATA_FINAL}, {DATA_INICIAL}, {DATA_GARANTIA}, {LINK_ACOMPANHAR}. Formatação: *negrito*, _itálico_, ~riscado~.',
                ]) ?>
                <div class="flex justify-end">
                    <?= component('button', ['label' => 'Salvar avisos de OS', 'icon' => 'save', 'type' => 'submit']) ?>
                </div>
            </form>
        </div>
    </section>
<?php } ?>
