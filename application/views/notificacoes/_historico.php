<?php
/**
 * Aba Histórico da Central de Notificações.
 *
 * Junta os envios de e-mail e de WhatsApp numa lista única, com filtros por
 * canal e por resultado, e os totais em cartões no topo.
 *
 * Variáveis: $historico, $totais, $filaPendente, $canalFiltro, $statusFiltro, $podeEmail
 */
$consulta = static function ($canal, $status, $pagina = null) {
    $q = ['aba' => 'historico'];
    if ($canal) {
        $q['canal'] = $canal;
    }
    if ($status) {
        $q['status'] = $status;
    }
    $url = site_url('notificacoes') . '?' . http_build_query($q);

    return $pagina === null ? $url : $url . '&pagina=' . $pagina;
};

$itens = $historico['itens'];
$pagina = (int) $historico['pagina'];
$paginas = (int) $historico['paginas'];
$rotuloCanal = ['email' => 'E-mail', 'whatsapp' => 'WhatsApp'];
$temFiltro = $canalFiltro !== null || $statusFiltro !== null;
$tokenName = $this->security->get_csrf_token_name();
$tokenHash = $this->security->get_csrf_hash();

$colunas = [
    ['label' => 'Quando', 'nowrap' => true, 'render' => function ($i) {
        $quando = notif_quando($i['data_envio']);
        $data = $i['data_envio'] ? date('d/m H:i', strtotime($i['data_envio'])) : '';

        return new HtmlSeguro(e($quando) . '<small class="block text-caption text-muted">' . e($data) . '</small>');
    }],
    ['label' => 'Canal', 'nowrap' => true, 'render' => fn ($i) => component('pill-status', [
        'label' => (string) ($rotuloCanal[$i['canal']] ?? $i['canal']),
        'variant' => $i['canal'] === 'whatsapp' ? 'success' : 'info',
    ])],
    ['label' => 'Destino', 'class' => 'min-w-36 [overflow-wrap:anywhere]', 'render' => function ($i) {
        $html = e($i['destino'] ?: '—');
        if (! empty($i['os_id'])) {
            $html .= '<span class="block text-caption">' . component('link', ['label' => 'OS #' . (int) $i['os_id'], 'href' => site_url('os/visualizar/' . (int) $i['os_id'])]) . '</span>';
        }

        return new HtmlSeguro($html);
    }],
    ['label' => 'Detalhe', 'class' => 'min-w-48 [overflow-wrap:anywhere]', 'render' => function ($i) use ($tokenName, $tokenHash) {
        $ok = $i['status'] === 'enviado';
        $texto = $i['canal'] === 'email' ? ($i['assunto'] ?: $i['tipo'] ?: '—') : ($i['evento'] ?: $i['tipo'] ?: '—');
        $html = e($texto);
        if (! $ok && $i['erro'] !== '') {
            $html .= '<small class="block text-caption text-danger-ink">' . e(mb_substr($i['erro'], 0, 220)) . '</small>';
        }
        if ($i['canal'] === 'email' && ! $ok && ! empty($i['fila_id'])) {
            $html .= '<form method="post" class="mt-2" action="' . e(site_url('mapos/reenviarEmail/' . (int) $i['id'])) . '">'
                . '<input type="hidden" name="' . e($tokenName) . '" value="' . e($tokenHash) . '">'
                . component('button', ['label' => 'Reenviar', 'icon' => 'mail', 'variant' => 'outline', 'size' => 'sm', 'type' => 'submit', 'attrs' => ['title' => 'Reenviar para ' . $i['destino'] . ' com os mesmos anexos']])
                . '</form>';
        }

        return new HtmlSeguro($html);
    }],
    ['label' => 'Status', 'nowrap' => true, 'render' => fn ($i) => component('pill-status', [
        'label' => $i['status'] === 'enviado' ? 'Enviado' : 'Falha',
        'variant' => $i['status'] === 'enviado' ? 'success' : 'danger',
    ])],
];
?>

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <?= component('kpi-card', ['label' => 'Enviados', 'value' => (int) $totais['enviados'], 'icon' => 'circle-check', 'accent' => 'success']) ?>
    <?= component('kpi-card', ['label' => 'Falhas', 'value' => (int) $totais['falhas'], 'icon' => 'triangle-alert', 'accent' => 'warning']) ?>
    <?= component('kpi-card', ['label' => 'Na fila de e-mail', 'value' => (int) $filaPendente, 'icon' => 'mail', 'accent' => 'info']) ?>
    <?= component('kpi-card', ['label' => 'Total registrado', 'value' => (int) $totais['total'], 'icon' => 'history']) ?>
</div>

<form method="get" action="<?= e(site_url('notificacoes')) ?>" role="search" aria-label="Filtrar o histórico" class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-2 xl:grid-cols-[12rem_12rem_auto]">
    <input type="hidden" name="aba" value="historico">
    <?= component('select', ['name' => 'status', 'label' => 'Resultado', 'placeholder' => 'Todos', 'options' => ['enviado' => 'Enviados', 'falha' => 'Falhas'], 'selected' => $statusFiltro]) ?>
    <?= component('select', ['name' => 'canal', 'label' => 'Canal', 'placeholder' => 'Todos os canais', 'options' => ['email' => 'E-mail', 'whatsapp' => 'WhatsApp'], 'selected' => $canalFiltro]) ?>
    <div class="flex gap-2">
        <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'outline', 'type' => 'submit']) ?>
        <?php if ($temFiltro) { ?>
            <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => $consulta(null, null)]) ?>
        <?php } ?>
    </div>
</form>

<?php if (empty($itens)) { ?>
    <?= component('empty-state', [
        'title' => 'Nenhum envio registrado',
        'message' => 'Os avisos aparecem aqui assim que algo for disparado, com o resultado de cada tentativa.',
        'icon' => 'history',
    ]) ?>
<?php } else { ?>
    <?= component('data-table', ['columns' => $colunas, 'rows' => $itens, 'caption' => 'Histórico de envios']) ?>
<?php } ?>

<?= component('pagination', [
    'total_pages' => $paginas,
    'current' => $pagina,
    'url' => $consulta($canalFiltro, $statusFiltro, '{page}'),
]) ?>

<p class="text-caption text-muted">
    "Enviado" significa que o e-mail foi aceito pelo servidor SMTP ou a mensagem pela Evolution API.
    A entrega final depende do destinatário. E-mails ainda na fila aparecem no card acima<?php if ($podeEmail) { ?> e podem
    ser vistos em <?= component('link', ['label' => 'fila de e-mails', 'href' => site_url('mapos/emails')]) ?><?php } ?>.
</p>
