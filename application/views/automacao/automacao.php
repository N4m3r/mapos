<?php
/**
 * Automação de faturamento: configuração e fila (Automacao::index).
 *
 * Variáveis: $abaAtiva, $hoje, $agendados, $resumo, $proxima_data,
 * $automacao_ativa, $resultado_fila e as chaves automacao_*.
 *
 * Escrita só por POST: as ações da fila são formulários com o token CSRF,
 * confirmados num modal (o id do item vai pelo botão da linha, data-valor-id).
 */
require_once APPPATH . 'helpers/automacao_regras_helper.php';

$tokenName = $this->security->get_csrf_token_name();
$tokenHash = $this->security->get_csrf_hash();

$abaAtiva = $abaAtiva ?? 'configuracao';
$hoje = $hoje ?? date('Y-m-d');
$agendados = $agendados ?? [];
$resumo = $resumo ?? ['total' => 0, 'aguardando' => 0, 'vencidos' => 0, 'futuros' => 0, 'erro' => 0];
$proxima_data = $proxima_data ?? '';
$automacao_ativa = ! empty($automacao_ativa);
$resultado_fila = $resultado_fila ?? null;

$fmtData = static function ($valor, $comHora = false) {
    if (empty($valor)) {
        return '—';
    }
    $ts = strtotime((string) $valor);

    return $ts ? date($comHora ? 'd/m/Y H:i' : 'd/m/Y', $ts) : '—';
};

$rotuloSituacao = [
    'erro' => ['Erro', 'danger'],
    'vencido' => ['Vencido', 'warning'],
    'futuro' => ['Aguardando', 'info'],
    'resolvido' => ['Resolvido', 'neutral'],
];

$caixa = 'flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 sm:p-6';
$grade = 'grid gap-4 sm:grid-cols-2';
$vencidos = (int) ($resumo['vencidos'] ?? 0);
$haErro = (int) ($resumo['erro'] ?? 0);

$colunas = [
    ['label' => 'OS', 'nowrap' => true, 'render' => fn ($a) => component('link', ['label' => '#' . (int) $a->os_id, 'href' => site_url('os/visualizar/' . (int) $a->os_id)])],
    ['label' => 'Cliente', 'class' => 'min-w-36 [overflow-wrap:anywhere]', 'render' => fn ($a) => (string) ($a->nomeCliente ?? '—')],
    ['label' => 'Aprovada em', 'nowrap' => true, 'hide_until' => 'lg', 'render' => fn ($a) => $fmtData($a->data_aprovacao, true)],
    ['label' => 'Emite em', 'nowrap' => true, 'render' => fn ($a) => $fmtData($a->data_agendada)],
    ['label' => 'Situação', 'class' => 'min-w-36', 'render' => function ($a) use ($hoje, $rotuloSituacao) {
        $situacao = AutomacaoRegras::situacaoItem($a->status ?? '', $a->data_agendada ?? '', $hoje);
        [$rot, $variante] = $rotuloSituacao[$situacao] ?? $rotuloSituacao['futuro'];
        $pill = component('pill-status', [
            'label' => $rot . ($situacao === 'erro' ? ' (' . (int) $a->tentativas . 'x)' : ''),
            'variant' => $variante,
            'attrs' => ['title' => (string) ($a->motivo ?? '')],
        ]);
        $motivo = ! empty($a->motivo) ? '<small class="mt-1 block text-caption text-danger-ink">' . e(mb_substr((string) $a->motivo, 0, 160)) . '</small>' : '';

        return new HtmlSeguro($pill . $motivo);
    }],
    ['label' => 'Ações', 'align' => 'right', 'class' => 'sm:min-w-44', 'render' => function ($a) {
        $acoes = [];
        if (AutomacaoRegras::podeRetentar($a->status ?? '')) {
            $acoes[] = component('button', ['label' => 'Tentar de novo', 'icon' => 'history', 'variant' => 'outline', 'size' => 'sm', 'attrs' => [
                'data-modal-abrir' => 'retentar-agendado',
                'data-valor-id' => (string) (int) $a->id,
                'data-valor-nome' => '#' . (int) $a->os_id,
            ]]);
        }
        if (AutomacaoRegras::podeCancelar($a->status ?? '')) {
            $acoes[] = component('button', ['label' => 'Cancelar', 'icon' => 'x', 'variant' => 'ghost', 'size' => 'sm', 'class' => 'hover:text-danger-ink', 'attrs' => [
                'data-modal-abrir' => 'cancelar-agendado',
                'data-valor-id' => (string) (int) $a->id,
                'data-valor-nome' => '#' . (int) $a->os_id,
            ]]);
        }

        return $acoes;
    }],
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Automação de faturamento</h1>
            <p class="flex flex-wrap items-center gap-2 text-caption text-muted">
                Emissão de NFS-e e geração de boleto quando o cliente aceita a OS.
                <?= component('pill-status', ['label' => $automacao_ativa ? 'Ativa' : 'Desligada', 'variant' => $automacao_ativa ? 'success' : 'neutral', 'dot' => true]) ?>
            </p>
        </div>
        <?= component('button', ['label' => 'Notas fiscais', 'icon' => 'receipt', 'variant' => 'outline', 'href' => site_url('nfe/gerenciar')]) ?>
    </header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <?= component('kpi-card', ['label' => 'Aguardando', 'value' => (int) ($resumo['futuros'] ?? 0), 'icon' => 'history', 'accent' => 'info', 'caption' => (int) ($resumo['aguardando'] ?? 0) . ' em fila no total']) ?>
        <?= component('kpi-card', ['label' => 'Vencidos', 'value' => $vencidos, 'icon' => 'triangle-alert', 'accent' => $vencidos > 0 ? 'warning' : 'neutral', 'caption' => 'Serão emitidos no próximo processamento']) ?>
        <?= component('kpi-card', ['label' => 'Com erro', 'value' => $haErro, 'icon' => 'circle-alert', 'accent' => $haErro > 0 ? 'warning' : 'neutral', 'caption' => 'Precisam de decisão manual']) ?>
        <?= component('kpi-card', ['label' => 'Próximo lote', 'value' => $fmtData($proxima_data), 'icon' => 'file-text', 'accent' => 'info', 'caption' => 'Dia ' . (int) $automacao_faturamento_dia . ' de cada mês']) ?>
    </div>

    <?= component('tabs', [
        'label' => 'Seções da automação',
        'items' => [
            ['label' => 'Configuração', 'icon' => 'settings', 'url' => site_url('automacao'), 'active' => $abaAtiva === 'configuracao'],
            ['label' => 'Fila de faturamento', 'icon' => 'receipt', 'url' => site_url('automacao?aba=fila'), 'active' => $abaAtiva === 'fila', 'count' => (int) ($resumo['aguardando'] ?? 0) + $haErro],
        ],
    ]) ?>

<?php if ($abaAtiva === 'configuracao') { ?>
    <?= component('alert', [
        'variant' => 'warning',
        'title' => 'Emissão fiscal é ação real',
        'message' => 'Quando ligada, ao cliente aceitar a resolução do serviço pelo link público, o sistema emite a NFS-e e gera o boleto. Teste primeiro em homologação e habilite só para os clientes desejados (checkbox na ficha do cliente).',
    ]) ?>

    <form action="<?= e(site_url('automacao/salvar')) ?>" method="post" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($tokenName) ?>" value="<?= e($tokenHash) ?>">

        <section class="<?= e($caixa) ?>" aria-labelledby="aut-liga">
            <h2 id="aut-liga" class="sr-only">Ativação</h2>
            <?= component('switch', [
                'name' => 'automacao_aprovacao_ativa',
                'value' => '1',
                'label' => 'Ativar automação (NFS-e + boleto) no aceite da OS',
                'checked' => $automacao_ativa,
                'help' => 'Master global. Mesmo ligada, só roda para clientes com a automação habilitada na ficha.',
            ]) ?>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="aut-nfse">
            <h2 id="aut-nfse" class="text-heading-sm text-text">Padrões da NFS-e</h2>
            <p class="text-caption text-muted">Campos vazios usam o padrão do módulo fiscal ou do serviço. Tags disponíveis nos textos:</p>
            <ul class="flex flex-wrap gap-2" aria-label="Tags disponíveis">
                <?php foreach (['{os_numero}', '{os_descricao}', '{os_observacoes}', '{os_defeito}', '{os_laudo}', '{os_aprovador}'] as $tag) { ?>
                    <li><code class="rounded-sm bg-surface-subtle px-2 py-1 font-mono text-caption text-text"><?= e($tag) ?></code></li>
                <?php } ?>
            </ul>
            <div class="<?= e($grade) ?>">
                <?= component('textarea', ['name' => 'automacao_desc_servico', 'label' => 'Descrição do serviço', 'rows' => 3, 'value' => (string) $automacao_desc_servico !== '' ? $automacao_desc_servico : null]) ?>
                <?= component('textarea', ['name' => 'automacao_info_complementar', 'label' => 'Informações complementares', 'rows' => 3, 'value' => (string) $automacao_info_complementar !== '' ? $automacao_info_complementar : null]) ?>
                <?= component('input', ['name' => 'automacao_ctribnac', 'label' => 'Cód. tributação nacional', 'placeholder' => 'Padrão: 010701', 'value' => (string) $automacao_ctribnac !== '' ? $automacao_ctribnac : null, 'attrs' => ['maxlength' => 6]]) ?>
                <?= component('input', ['name' => 'automacao_ctribmun', 'label' => 'Cód. tributação municipal', 'placeholder' => 'Padrão: 100', 'value' => (string) $automacao_ctribmun !== '' ? $automacao_ctribmun : null, 'attrs' => ['maxlength' => 10]]) ?>
                <?= component('input', ['name' => 'automacao_aliquota_iss', 'label' => 'Alíquota ISS (%)', 'placeholder' => 'ex.: 5', 'value' => (string) $automacao_aliquota_iss !== '' ? $automacao_aliquota_iss : null]) ?>
                <?= component('select', ['name' => 'automacao_tp_ret_issqn', 'label' => 'Retenção de ISS', 'selected' => (string) $automacao_tp_ret_issqn, 'options' => ['' => '— padrão do config fiscal —', '1' => 'Não retido', '2' => 'Retido']]) ?>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="aut-agendado">
            <h2 id="aut-agendado" class="text-heading-sm text-text">Faturamento agendado</h2>
            <p class="text-caption text-muted">
                Para clientes marcados com “Faturamento agendado” na ficha, o aceite no meio do mês
                não emite na hora: a NFS-e e o boleto ficam em espera e entram no lote do dia abaixo.
            </p>
            <div class="<?= e($grade) ?>">
                <?= component('input', [
                    'name' => 'automacao_faturamento_dia',
                    'label' => 'Dia do lote',
                    'type' => 'number',
                    'value' => (string) $automacao_faturamento_dia !== '' ? $automacao_faturamento_dia : null,
                    'help' => 'De 1 a 28, para existir em todos os meses. Próximo lote: ' . $fmtData($proxima_data) . '.',
                    'attrs' => ['min' => 1, 'max' => 28],
                ]) ?>
            </div>
        </section>

        <div class="flex justify-end">
            <?= component('button', ['label' => 'Salvar automação', 'icon' => 'save', 'type' => 'submit']) ?>
        </div>
    </form>
<?php } else { ?>
    <?php if (is_array($resultado_fila) && (int) ($resultado_fila['processados'] ?? 0) > 0) { ?>
        <?= component('alert', [
            'variant' => (int) ($resultado_fila['falhas'] ?? 0) > 0 ? 'warning' : 'success',
            'message' => new HtmlSeguro('<span class="aut-resultado"><strong>' . (int) $resultado_fila['processados'] . '</strong> processado(s) · <strong>' . (int) ($resultado_fila['sucesso'] ?? 0) . '</strong> emitido(s) · <strong>' . (int) ($resultado_fila['falhas'] ?? 0) . '</strong> falha(s) · <strong>' . (int) ($resultado_fila['cancelados'] ?? 0) . '</strong> cancelado(s)</span>'),
        ]) ?>
    <?php } ?>

    <?= component('alert', [
        'variant' => 'info',
        'message' => new HtmlSeguro('A fila é processada sozinha a cada ~2 minutos quando chega o dia. Use o botão para emitir <strong>agora</strong> os itens que já venceram.' . ($haErro > 0 ? ' Há <strong>' . $haErro . '</strong> item(ns) em erro: veja o motivo e devolva à fila.' : '')),
    ]) ?>

    <div class="flex justify-end">
        <?= component('button', [
            'label' => 'Processar vencidos' . ($vencidos > 0 ? ' (' . $vencidos . ')' : ''),
            'icon' => 'history',
            'disabled' => $vencidos === 0,
            'attrs' => ['data-modal-abrir' => 'processar-agendados'],
        ]) ?>
    </div>

    <?php if (empty($agendados)) { ?>
        <?= component('empty-state', [
            'title' => 'Nenhum faturamento em espera',
            'message' => 'Quando houver OS aceitas aguardando a data de emissão, elas aparecem aqui.',
            'icon' => 'circle-check',
        ]) ?>
    <?php } else { ?>
        <?= component('data-table', ['columns' => $colunas, 'rows' => $agendados, 'caption' => 'Faturamentos agendados']) ?>
    <?php } ?>

    <form id="form-processar-agendados" method="post" action="<?= e(site_url('automacao/processarAgendados')) ?>" hidden>
        <input type="hidden" name="<?= e($tokenName) ?>" value="<?= e($tokenHash) ?>">
    </form>
    <?= component('modal-confirm', [
        'id' => 'processar-agendados',
        'title' => 'Emitir os itens vencidos agora?',
        'message' => 'A emissão fiscal é definitiva: cada item vencido da fila gera a NFS-e e o boleto.',
        'confirm_label' => 'Emitir agora',
        'cancel_label' => 'Voltar',
        'confirm_attrs' => ['form' => 'form-processar-agendados'],
    ]) ?>

    <form id="form-retentar-agendado" method="post" action="<?= e(site_url('automacao/retentarAgendado')) ?>" hidden>
        <input type="hidden" name="<?= e($tokenName) ?>" value="<?= e($tokenHash) ?>">
        <input type="hidden" name="id" value="" data-modal-de="retentar-agendado" data-modal-valor="id">
    </form>
    <?= component('modal', [
        'id' => 'retentar-agendado',
        'title' => 'Devolver para a fila?',
        'size' => 'sm',
        'body' => ['A OS ', new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'), ' será tentada de novo automaticamente.'],
        'footer' => [
            component('button', ['label' => 'Voltar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Tentar de novo', 'icon' => 'history', 'type' => 'submit', 'attrs' => ['form' => 'form-retentar-agendado']]),
        ],
    ]) ?>

    <form id="form-cancelar-agendado" method="post" action="<?= e(site_url('automacao/cancelarAgendado')) ?>" hidden>
        <input type="hidden" name="<?= e($tokenName) ?>" value="<?= e($tokenHash) ?>">
        <input type="hidden" name="id" value="" data-modal-de="cancelar-agendado" data-modal-valor="id">
    </form>
    <?= component('modal-confirm', [
        'id' => 'cancelar-agendado',
        'title' => 'Cancelar o faturamento agendado?',
        'message' => ['A nota da OS ', new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'), ' não será emitida.'],
        'confirm_label' => 'Cancelar faturamento',
        'cancel_label' => 'Voltar',
        'confirm_attrs' => ['form' => 'form-cancelar-agendado'],
    ]) ?>
<?php } ?>
</div>
