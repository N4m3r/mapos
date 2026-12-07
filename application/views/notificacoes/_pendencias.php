<?php
/**
 * Aba Pendências da Central de Notificações.
 *
 * Atividades não programadas (últimos 90 dias) sem assinatura do solicitante
 * ou sem o Nº do chamado nos clientes que o exigem. A lista é recalculada a
 * cada abertura: resolveu na OS, a pendência some daqui.
 *
 * Variáveis: $pendencias (Atividade_pendencias_model::listar)
 */
$semAssinatura = count(array_filter($pendencias, static fn ($p) => $p['falta_assinatura']));
$semChamado = count(array_filter($pendencias, static fn ($p) => $p['falta_chamado']));

$colunas = [
    ['label' => 'OS', 'nowrap' => true, 'render' => fn ($p) => component('link', ['label' => '#' . sprintf('%04d', (int) $p['idOs']), 'href' => site_url('os/visualizar/' . (int) $p['idOs'])])],
    ['label' => 'Cliente', 'class' => 'min-w-36 [overflow-wrap:anywhere]', 'render' => fn ($p) => (string) ($p['cliente'] ?: '—')],
    ['label' => 'Técnico', 'hide_until' => 'lg', 'render' => fn ($p) => (string) ($p['tecnico'] ?: '—')],
    ['label' => 'Data', 'nowrap' => true, 'render' => fn ($p) => $p['data'] ? date('d/m/Y', strtotime($p['data'])) : '—'],
    ['label' => 'Pendência', 'render' => function ($p) {
        $pills = [];
        if ($p['falta_assinatura']) {
            $pills[] = component('pill-status', ['label' => 'Sem assinatura', 'variant' => 'warning']);
        }
        if ($p['falta_chamado']) {
            $pills[] = component('pill-status', ['label' => 'Sem Nº do chamado', 'variant' => 'danger']);
        }
        $pills[] = new HtmlSeguro('<small class="block w-full text-caption text-muted">' . e((string) $p['status']) . '</small>');

        return $pills;
    }],
];
?>
<div class="grid gap-3 sm:grid-cols-3">
    <?= component('kpi-card', ['label' => 'Atividades com pendência', 'value' => count($pendencias), 'icon' => 'circle-alert', 'accent' => $pendencias ? 'warning' : 'success']) ?>
    <?= component('kpi-card', ['label' => 'Sem assinatura', 'value' => $semAssinatura, 'icon' => 'pencil', 'accent' => 'warning']) ?>
    <?= component('kpi-card', ['label' => 'Sem Nº do chamado', 'value' => $semChamado, 'icon' => 'file-text', 'accent' => 'warning']) ?>
</div>

<p class="text-caption text-muted">
    Atividades não programadas dos últimos 90 dias. Falta de assinatura conta depois que a OS foi finalizada ou passou do dia;
    o chamado é cobrado dos clientes marcados com "Exige Nº do chamado" no cadastro.
</p>

<?php if (empty($pendencias)) { ?>
    <?= component('empty-state', [
        'title' => 'Nenhuma pendência',
        'message' => 'Todas as atividades não programadas estão assinadas e com chamado quando o cliente exige.',
        'icon' => 'circle-check',
    ]) ?>
<?php } else { ?>
    <?= component('data-table', ['columns' => $colunas, 'rows' => $pendencias, 'caption' => 'Atividades com pendência']) ?>
<?php } ?>
