<?php
/**
 * Configuração da cobrança Cora (boleto + PIX): ambiente, client_id, certificado
 * e chave mTLS, vencimento e webhook de baixa automática. POST comum com CSRF
 * (formulário multipart); os botões Testar conexão, Diagnóstico e Registrar
 * webhook chamam o servidor pelo módulo cobrancas/cora (assets/js/modules).
 *
 * @var object|null $configCora   Linha de configuracoes_cora; null se a tabela não existe
 * @var string|null $custom_error Mensagem de erro do envio
 */
$cfg = $configCora ?? null;
$ativo = $cfg && $cfg->ativo;
$producao = $cfg && $cfg->producao;
$clientId = $cfg->client_id ?? '';
$expiracao = $cfg->boleto_expiration ?? 'P3D';
$certPath = $cfg->certificado_path ?? '';
$chavePath = $cfg->chave_path ?? '';
$webhookId = $cfg->webhook_endpoint_id ?? '';
$webhookUrl = site_url('webhook/cora');
$pronto = $ativo && $clientId && $certPath && $chavePath;

// Texto de ajuda sobre um arquivo enviado: em disco, só no banco ou nenhum.
$estadoDoArquivo = static function (string $caminho, string $nome, string $vazio): string {
    if ($caminho !== '' && is_file($caminho)) {
        return 'Arquivo em disco: ' . basename($caminho) . ' (' . number_format((int) filesize($caminho), 0, ',', '.') . ' bytes). Envie de novo só para substituir.';
    }
    if ($caminho !== '') {
        return 'Registrado no banco, mas o arquivo não está em disco. Reenvie ' . $nome . '.';
    }

    return $vazio;
};
?>
<div class="flex max-w-4xl flex-col gap-4 pt-2 pb-8" <?= js_module('cobrancas/cora') ?>
    data-url-testar="<?= e(site_url('cobrancas/testarCora')) ?>"
    data-url-diagnostico="<?= e(site_url('cobrancas/diagnosticarCora')) ?>"
    data-url-webhook="<?= e(site_url('cobrancas/registrarWebhookCora')) ?>">
    <?= component('page-header', ['icon' => 'settings', 'title' => 'Cobrança Cora (boleto + PIX)', 'subtitle' => 'Credenciais e certificado para gerar boletos e PIX direto das OS e vendas.', 'actions' => [component('button', ['label' => 'Cobranças', 'icon' => 'chevron-left', 'variant' => 'orange', 'href' => site_url('cobrancas/cobrancas')])]]) ?>

    <?php if (! empty($custom_error)) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => (string) $custom_error]) ?>
    <?php } ?>

    <?php if (! $cfg) { ?>
        <?= component('alert', [
            'variant' => 'danger',
            'title' => 'Atenção',
            'message' => 'A tabela configuracoes_cora ainda não existe. Atualize o banco em Configurações > Atualizar banco antes de configurar.',
        ]) ?>
    <?php } else { ?>
        <?= component('alert', [
            'variant' => $pronto ? 'success' : 'info',
            'message' => $pronto
                ? 'Cora ativa em ambiente ' . ($producao ? 'Produção' : 'Stage (homologação)') . '. Pronta para gerar boletos a partir das notas fiscais.'
                : 'Preencha o client_id, envie o certificado (.pem) e a chave privada (.key) e marque Ativar para começar a usar.',
        ]) ?>
    <?php } ?>

    <?= component('alert', [
        'variant' => 'info',
        'message' => 'As credenciais são geradas no app/Cora Web em Integração > API (Integração Direta): você recebe um client_id e baixa o certificate.pem e a private-key.key. Credenciais de Stage e Produção são diferentes.',
    ]) ?>

    <form method="post" action="<?= e(site_url('cobrancas/configCora')) ?>" enctype="multipart/form-data" novalidate <?= js_module('formulario/padrao') ?> class="flex flex-col gap-4">
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

        <section class="overflow-hidden rounded-lg border border-border bg-surface p-4 shadow-card" aria-labelledby="cora-conta">
            <h2 id="cora-conta" class="-mx-4 -mt-4 mb-4 border-b border-border bg-surface-subtle px-4 py-2.5 text-heading-sm text-text">Conta</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <?= component('switch', ['name' => 'ativo', 'label' => 'Ativar cobrança Cora', 'value' => '1', 'checked' => (bool) $ativo, 'help' => 'Quando ativa, o botão "Gerar Boleto/PIX" aparece nas notas fiscais da OS.']) ?>
                </div>
                <?= component('select', [
                    'name' => 'producao',
                    'label' => 'Ambiente',
                    'options' => ['0' => 'Stage (homologação, sem cobrança real)', '1' => 'Produção'],
                    'selected' => $producao ? '1' : '0',
                ]) ?>
                <?= component('input', ['name' => 'client_id', 'label' => 'Client ID', 'value' => $clientId !== '' ? $clientId : null, 'help' => 'Identificador da integração direta (ex.: int-xxxxx).', 'autocomplete' => 'off', 'attrs' => ['maxlength' => 100]]) ?>
            </div>
        </section>

        <section class="overflow-hidden rounded-lg border border-border bg-surface p-4 shadow-card" aria-labelledby="cora-mtls">
            <h2 id="cora-mtls" class="-mx-4 -mt-4 mb-4 border-b border-border bg-surface-subtle px-4 py-2.5 text-heading-sm text-text">Certificado mTLS</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <?php foreach ([
                    ['certificado', 'Certificado (.pem)', '.pem,.crt,.cer', $estadoDoArquivo((string) $certPath, 'o certificado', 'Nenhum certificado enviado ainda.')],
                    ['chave', 'Chave privada (.key)', '.key,.pem', $estadoDoArquivo((string) $chavePath, 'a chave', 'Nenhuma chave enviada ainda.')],
                ] as [$nome, $rotulo, $aceita, $ajuda]) { ?>
                    <div class="flex min-w-0 flex-col gap-1.5">
                        <label for="<?= e($nome) ?>" class="text-label-md text-text"><?= e($rotulo) ?></label>
                        <input type="file" id="<?= e($nome) ?>" name="<?= e($nome) ?>" accept="<?= e($aceita) ?>" aria-describedby="<?= e($nome) ?>-ajuda"
                               class="block w-full rounded-sm border border-input bg-field px-3 py-2 text-body-md text-text file:mr-3 file:rounded-sm file:border-0 file:bg-surface-subtle file:px-3 file:py-1 file:text-label-md file:text-text focus:outline-3 focus:outline-offset-0 focus:outline-ring">
                        <p id="<?= e($nome) ?>-ajuda" class="text-caption text-muted"><?= e($ajuda) ?></p>
                    </div>
                <?php } ?>
            </div>
        </section>

        <section class="overflow-hidden rounded-lg border border-border bg-surface p-4 shadow-card" aria-labelledby="cora-boleto">
            <h2 id="cora-boleto" class="-mx-4 -mt-4 mb-4 border-b border-border bg-surface-subtle px-4 py-2.5 text-heading-sm text-text">Boleto</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <?= component('input', ['name' => 'boleto_expiration', 'label' => 'Vencimento', 'value' => $expiracao, 'required' => true, 'help' => 'ISO 8601 a partir de hoje. Ex.: P3D = 3 dias, P7D = 7 dias.', 'attrs' => ['maxlength' => 10]]) ?>
            </div>
        </section>

        <div class="flex flex-wrap items-center gap-2">
            <?= component('button', ['label' => 'Salvar configurações', 'icon' => 'save', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
            <?= component('button', ['label' => 'Testar conexão', 'icon' => 'circle-check', 'variant' => 'outline', 'attrs' => ['data-cora-acao' => 'testar']]) ?>
            <?= component('button', ['label' => 'Diagnóstico', 'icon' => 'search', 'variant' => 'ghost', 'attrs' => ['data-cora-acao' => 'diagnostico']]) ?>
            <span class="text-caption text-muted" data-cora-resultado="testar" role="status" aria-live="polite"></span>
        </div>
        <pre class="max-h-80 overflow-auto rounded-xl border border-border bg-surface-subtle p-3 text-caption text-text" data-cora-diagnostico hidden></pre>
    </form>

    <section class="overflow-hidden rounded-lg border border-border bg-surface p-4 shadow-card" aria-labelledby="cora-webhook">
        <h2 id="cora-webhook" class="-mx-4 -mt-4 mb-4 border-b border-border bg-surface-subtle px-4 py-2.5 text-heading-sm text-text">Baixa automática (webhook)</h2>
        <p class="mt-2 text-caption text-muted">Registre o webhook para a Cora avisar este sistema quando o boleto ou PIX for pago: a cobrança vira Paga e o lançamento financeiro recebe baixa automaticamente. O servidor precisa estar acessível pela internet (HTTPS) nesta URL.</p>
        <div class="mt-4 grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
            <?= component('input', ['name' => 'webhook_url', 'id' => 'webhook_url', 'label' => 'URL do webhook', 'value' => $webhookUrl, 'readonly' => true, 'help' => $webhookId !== '' ? 'Webhook registrado (id: ' . $webhookId . ').' : 'Ainda não registrado na Cora.']) ?>
            <?= component('button', ['label' => 'Copiar', 'icon' => 'copy', 'variant' => 'outline', 'attrs' => ['data-cora-acao' => 'copiar']]) ?>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-2">
            <?= component('button', ['label' => 'Registrar webhook na Cora', 'icon' => 'external-link', 'variant' => 'outline', 'attrs' => ['data-cora-acao' => 'webhook']]) ?>
            <span class="text-caption text-muted" data-cora-resultado="webhook" role="status" aria-live="polite"></span>
        </div>
        <p class="mt-2 text-caption text-muted">Salve as credenciais antes de registrar. Registrar de novo apenas atualiza o cadastro.</p>
    </section>
</div>
