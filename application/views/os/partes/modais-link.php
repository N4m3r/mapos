<?php
/**
 * Modais dos links públicos da OS (do fork): aprovação do orçamento
 * ("link-aprovacao") e aceite do serviço realizado ("link-aceite"). Abertos
 * por [data-modal-abrir]; o módulo os/fork gera e revoga o link, copia e envia
 * pelo WhatsApp sem recarregar a página (os/gerarLinkAprovacao,
 * os/revogarLinkAprovacao, os/gerarLinkAceite, os/revogarLinkAceite e, com a
 * Evolution API ativa, whatsapp/enviarLinkAprovacao e whatsapp/enviarLinkAceite).
 *
 * @var object $os
 * @var array{suportada: bool, os: int, cliente: int, numeros: string, tem_numeros: bool} $aprovacaoVerificacao
 * @var bool   $aprovacaoSuportada
 * @var bool   $aceiteSuportado
 * @var bool   $whatsappApiAtivo
 */
$idOs = (int) $os->idOs;
$whatsappApiAtivo = ! empty($whatsappApiAtivo);
$verificacao = $aprovacaoVerificacao ?? ['suportada' => false, 'os' => 0, 'cliente' => 0, 'numeros' => '', 'tem_numeros' => false];
$telefone = preg_replace('/\D/', '', (string) ($os->celular_cliente ?? ''));

/** Caixa com a decisão do cliente ou o aviso de link ativo. */
$estado = static function (string $status, ?string $expira, array $decididos, array $rotulos, string $aguardando, ?string $nome, ?string $data, ?string $obs): ?HtmlSeguro {
    if (in_array($status, $decididos, true)) {
        $positivo = $status === $decididos[0];

        return component('alert', [
            'variant' => $positivo ? 'success' : 'danger',
            'message' => $rotulos[$status] . ($nome ? ' por ' . $nome : '') . ($data ? ' em ' . date('d/m/Y H:i', strtotime($data)) : '') . '.' . ($obs ? ' Motivo: ' . $obs : ''),
        ]);
    }
    if ($status === 'pendente') {
        return component('alert', ['variant' => 'info', 'message' => $aguardando . ($expira ? '. Válido até ' . date('d/m/Y', strtotime($expira)) : '') . '.']);
    }

    return null;
};
?>
<?php if (! empty($aprovacaoSuportada)) {
    $apToken = $os->aprovacao_token ?? null;
    $apUrl = $apToken ? site_url('aprovacao/' . $apToken) : '';
    $apEstado = $estado(
        (string) ($os->aprovacao_status ?? ''),
        $os->aprovacao_expira ?? null,
        ['aprovado', 'reprovado'],
        ['aprovado' => 'OS APROVADA', 'reprovado' => 'OS REPROVADA'],
        'Link ativo, aguardando decisão do cliente',
        $os->aprovacao_nome ?? null,
        $os->aprovacao_data ?? null,
        $os->aprovacao_obs ?? null
    );
    ?>
    <?= component('modal', [
        'id' => 'link-aprovacao',
        'title' => 'Link de aprovação: OS #' . $idOs,
        'size' => 'md',
        'attrs' => array_filter([
            'data-os-link' => 'aprovacao',
            'data-id' => (string) $idOs,
            'data-url-gerar' => site_url('os/gerarLinkAprovacao'),
            'data-url-revogar' => site_url('os/revogarLinkAprovacao'),
            'data-url-whatsapp' => $whatsappApiAtivo ? site_url('whatsapp/enviarLinkAprovacao/' . $idOs) : null,
            'data-telefone' => $telefone !== '' ? '55' . $telefone : null,
            'data-mensagem' => 'Olá ' . ($os->nomeCliente ?? '') . ', segue o link para aprovação da sua Ordem de Serviço #' . $idOs . ': ',
        ], static fn ($valor) => $valor !== null),
        'body' => [
            new HtmlSeguro('<div class="grid gap-4"><p class="text-body-md text-muted">Gere um link temporário para o cliente aprovar ou reprovar esta OS. O link deixa de funcionar após a decisão do cliente ou ao expirar.</p>'),
            $apEstado ?? '',
            component('input', ['name' => 'dias', 'id' => 'ap-dias', 'label' => 'Validade do link (dias)', 'type' => 'number', 'value' => '7', 'attrs' => ['min' => '1', 'max' => '90', 'inputmode' => 'numeric']]),
            ...($verificacao['suportada'] ? [
                component('checkbox', [
                    'name' => 'exige_token',
                    'id' => 'ap-exige-token',
                    'label' => 'Exigir código de verificação do cliente antes de aprovar',
                    'checked' => (bool) $verificacao['os'],
                    'help' => $verificacao['cliente']
                        ? 'Já exigido pelo cadastro deste cliente (vale mesmo desmarcado aqui).'
                        : 'Envia um código por WhatsApp ou e-mail que o cliente digita na página. Aplicado ao gerar o link.',
                ]),
            ] : []),
            ...($verificacao['suportada'] && $verificacao['tem_numeros'] ? [
                component('textarea', [
                    'name' => 'token_numeros',
                    'id' => 'ap-token-numeros',
                    'label' => 'Números extras (WhatsApp)',
                    'rows' => 2,
                    'value' => $verificacao['numeros'],
                    'placeholder' => 'Um número por linha, com DDD',
                    'help' => 'Além do celular do cliente e dos números do cadastro, envia o código para estes (avulsos desta OS). Salvo ao gerar o link.',
                ]),
            ] : []),
            new HtmlSeguro('<div data-os-link-caixa' . ($apUrl === '' ? ' hidden' : '') . ' class="grid gap-2">'),
            component('input', ['name' => 'ap_link', 'id' => 'ap-link', 'label' => 'Link para o cliente', 'value' => $apUrl, 'readonly' => true, 'attrs' => ['data-os-link-campo' => true]]),
            new HtmlSeguro('<div class="flex flex-wrap gap-2">'),
            component('button', ['label' => 'Copiar', 'icon' => 'copy', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-os-link-copiar' => true]]),
            ...($telefone !== '' || $whatsappApiAtivo ? [
                component('button', ['label' => 'Enviar por WhatsApp', 'icon' => 'message-circle', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-os-link-whatsapp' => true, 'data-rotulo-carregando' => 'Enviando…']]),
            ] : []),
            new HtmlSeguro('</div></div>'),
            new HtmlSeguro('<p class="text-caption text-danger-ink" role="alert" data-os-link-erro hidden></p></div>'),
        ],
        'footer' => [
            component('button', ['label' => 'Fechar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Revogar link', 'variant' => 'outline', 'attrs' => ['data-os-link-revogar' => true, 'hidden' => $apToken ? null : true]]),
            component('button', ['label' => $apToken ? 'Gerar novo link' : 'Gerar link', 'icon' => 'key-round', 'attrs' => ['data-os-link-gerar' => true, 'data-rotulo-carregando' => 'Gerando…']]),
        ],
    ]) ?>
<?php } ?>

<?php if (! empty($aceiteSuportado) && in_array($os->status, ['Finalizado', 'Faturado'], true)) {
    $acToken = $os->aceite_token ?? null;
    $acUrl = $acToken ? site_url('aceite/' . $acToken) : '';
    $acEstado = $estado(
        (string) ($os->aceite_status ?? ''),
        $os->aceite_expira ?? null,
        ['aceito', 'recusado'],
        ['aceito' => 'Serviço ACEITO', 'recusado' => 'Serviço RECUSADO'],
        'Link ativo, aguardando o aceite do cliente',
        $os->aceite_nome ?? null,
        $os->aceite_data ?? null,
        $os->aceite_obs ?? null
    );
    ?>
    <?= component('modal', [
        'id' => 'link-aceite',
        'title' => 'Aceite do serviço: OS #' . $idOs,
        'size' => 'md',
        'attrs' => array_filter([
            'data-os-link' => 'aceite',
            'data-id' => (string) $idOs,
            'data-url-gerar' => site_url('os/gerarLinkAceite'),
            'data-url-revogar' => site_url('os/revogarLinkAceite'),
            'data-url-whatsapp' => site_url('whatsapp/enviarLinkAceite/' . $idOs),
            'data-telefone' => $telefone !== '' ? '55' . $telefone : null,
            'data-mensagem' => 'Olá ' . ($os->nomeCliente ?? '') . ', confirme o aceite do serviço da Ordem de Serviço #' . $idOs . ': ',
        ], static fn ($valor) => $valor !== null),
        'body' => [
            new HtmlSeguro('<div class="grid gap-4"><p class="text-body-md text-muted">Gere um link para o cliente confirmar o aceite do serviço realizado e assinar digitalmente. O link deixa de funcionar após a decisão do cliente ou ao expirar.</p>'),
            $acEstado ?? '',
            component('input', ['name' => 'dias', 'id' => 'ac-dias', 'label' => 'Validade do link (dias)', 'type' => 'number', 'value' => '7', 'attrs' => ['min' => '1', 'max' => '90', 'inputmode' => 'numeric']]),
            new HtmlSeguro('<div data-os-link-caixa' . ($acUrl === '' ? ' hidden' : '') . ' class="grid gap-2">'),
            component('input', ['name' => 'ac_link', 'id' => 'ac-link', 'label' => 'Link para o cliente', 'value' => $acUrl, 'readonly' => true, 'attrs' => ['data-os-link-campo' => true]]),
            new HtmlSeguro('<div class="flex flex-wrap gap-2">'),
            component('button', ['label' => 'Copiar', 'icon' => 'copy', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-os-link-copiar' => true]]),
            component('button', ['label' => 'Enviar por WhatsApp', 'icon' => 'message-circle', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-os-link-whatsapp' => true, 'data-rotulo-carregando' => 'Enviando…']]),
            new HtmlSeguro('</div></div>'),
            new HtmlSeguro('<p class="text-caption text-danger-ink" role="alert" data-os-link-erro hidden></p></div>'),
        ],
        'footer' => [
            component('button', ['label' => 'Fechar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Revogar link', 'variant' => 'outline', 'attrs' => ['data-os-link-revogar' => true, 'hidden' => $acToken ? null : true]]),
            component('button', ['label' => $acToken ? 'Gerar novo link' : 'Gerar link', 'icon' => 'key-round', 'attrs' => ['data-os-link-gerar' => true, 'data-rotulo-carregando' => 'Gerando…']]),
        ],
    ]) ?>
<?php } ?>
