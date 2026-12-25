<?php
/**
 * Ocorrências (correções e justificativas de ponto): filtro por situação (padrão: pendentes) e análise em modal.
 * Recusar exige a justificativa (módulo rh/analise); aprovar e recusar são
 * dois botões de envio com name="status".
 *
 * @var list<object> $ocorrencias
 * @var string       $status
 */
$tipos = ['correcao_ponto' => 'Correção de ponto', 'justificativa_falta' => 'Justificativa de falta', 'abono' => 'Abono'];
$tiposBatida = rhTiposBatida();
$rotStatus = ['pendente' => 'Pendente', 'aprovado' => 'Aprovada', 'recusado' => 'Recusada'];
$podeAprovar = $this->permission->checkPermission($this->session->userdata('permissao'), 'aprovarRh');
$f = fn (array $a = []) => ['form' => 'form-analise'] + $a;
$anexo = fn ($x) => ! empty($x->anexo_base64) ? site_url('rh/anexo/ocorrencia/' . (int) $x->id) : '';
$colunas = [
    ['label' => 'Colaborador', 'render' => fn ($x) => $x->nome_colaborador ?: '#' . $x->colaborador_id],
    ['label' => 'Tipo', 'nowrap' => true, 'render' => fn ($x) => $tipos[$x->tipo] ?? $x->tipo],
    ['label' => 'Referência', 'nowrap' => true, 'hide_until' => 'md', 'render' => fn ($x) => rhDataBr($x->data_referencia)],
    ['label' => 'Descrição', 'hide_until' => 'lg', 'render' => fn ($x) => (string) $x->descricao],
    ['label' => 'Anexo', 'nowrap' => true, 'hide_until' => 'md', 'render' => fn ($x) => $anexo($x) !== '' ? component('link', ['label' => 'Ver anexo', 'href' => $anexo($x), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) : '-'],
    ['label' => 'Situação', 'nowrap' => true, 'render' => fn ($x) => component('pill-status', rhStatusPill($x->status))],
    ['label' => 'Ações', 'render' => fn ($x) => $x->status === 'pendente' && $podeAprovar
        ? component('button', ['label' => 'Analisar', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'modal-analise', 'data-rh-dados' => rhJson([
            'id' => (int) $x->id, 'colaborador' => $x->nome_colaborador ?: '#' . $x->colaborador_id, 'tipo' => $tipos[$x->tipo] ?? $x->tipo,
            'quando' => rhDataBr($x->data_referencia), 'descricao' => (string) $x->descricao,
            'correcao' => (! empty($x->correcao_tipo) && ! empty($x->correcao_data_hora)) ? ($tiposBatida[$x->correcao_tipo] ?? $x->correcao_tipo) . ' em ' . date('d/m/Y H:i', strtotime($x->correcao_data_hora)) : '',
            'anexo' => $anexo($x),
        ])]])
        : ($x->resposta ?: '-')],
];
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none" <?= js_module('rh/modal-dados') ?>>
    <?php $this->load->view('rh/_subnav', ['ativo' => 'ocorrencias']); ?>
    <?= component('page-header', ['title' => 'Ocorrências', 'subtitle' => 'Correções e justificativas de ponto. Por padrão aparecem só as pendentes de análise.', 'icon' => 'circle-alert']) ?>

    <form method="get" action="<?= e(site_url('rh/ocorrencias')) ?>" aria-label="Filtrar por situação" class="max-w-xs" <?= js_module('rh/navegacao') ?>>
        <?= component('select', ['name' => 'status', 'label' => 'Situação', 'options' => ['' => 'Todas', 'pendente' => 'Pendentes', 'aprovado' => 'Aprovadas', 'recusado' => 'Recusadas'], 'selected' => $status, 'attrs' => ['data-rh-enviar' => true]]) ?>
        <noscript><?= component('button', ['label' => 'Filtrar', 'type' => 'submit', 'variant' => 'orange']) ?></noscript>
    </form>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $ocorrencias,
        'caption' => 'Ocorrências',
        'empty' => component('empty-state', [
            'title' => $status === 'pendente' ? 'Nenhuma ocorrência pendente' : 'Nenhuma ocorrência encontrada',
            'icon' => 'circle-check',
            'action' => $status !== '' ? component('button', ['label' => 'Ver todas', 'variant' => 'outline', 'href' => site_url('rh/ocorrencias?status=')]) : null,
            'class' => 'border-0',
        ]),
    ]) ?>
</div>

<?php if ($podeAprovar) { ?>
    <form id="form-analise" method="post" action="<?= e(site_url('rh/analisarOcorrencia')) ?>" hidden <?= js_module('rh/analise') ?> data-rh-campo="analise-resposta" data-rh-erro="analise-erro">
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="id" value="">
    </form>
    <?= component('modal', [
        'id' => 'modal-analise',
        'title' => 'Analisar solicitação',
        'attrs' => ['data-rh-formulario' => 'form-analise'],
        'body' => [rhBloco('flex flex-col gap-4', [
            rhBloco('grid gap-3 rounded-md bg-surface-subtle p-3 sm:grid-cols-2', [
                rhBloco('flex flex-col', [rhBloco('text-caption text-muted', ['Colaborador'], 'span'), rhBloco('text-body-md text-text break-words', [''], 'span', ['data-rh-texto' => 'colaborador'])], 'div'),
                rhBloco('flex flex-col', [rhBloco('text-caption text-muted', ['Tipo'], 'span'), rhBloco('text-body-md text-text break-words', [''], 'span', ['data-rh-texto' => 'tipo'])], 'div'),
                rhBloco('flex flex-col', [rhBloco('text-caption text-muted', ['Data de referência'], 'span'), rhBloco('text-body-md text-text break-words', [''], 'span', ['data-rh-texto' => 'quando'])], 'div'),
                rhBloco('flex flex-col', [rhBloco('text-caption text-muted', ['Correção pedida'], 'span'), rhBloco('text-body-md text-text break-words', [''], 'span', ['data-rh-texto' => 'correcao'])], 'div'),
                rhBloco('flex flex-col', [rhBloco('text-caption text-muted', ['Descrição'], 'span'), rhBloco('text-body-md text-text break-words', [''], 'span', ['data-rh-texto' => 'descricao'])], 'div'),
                rhBloco('flex flex-col sm:col-span-2', [rhBloco('text-caption text-muted', ['Anexo'], 'span'), new HtmlSeguro('<a data-rh-mostrar="anexo" data-rh-href="anexo" href="#" target="_blank" rel="noopener" class="text-primary-strong underline">Abrir anexo</a>')], 'div'),
            ]),
            component('textarea', ['name' => 'resposta', 'id' => 'analise-resposta', 'label' => 'Resposta ao colaborador', 'help' => 'Obrigatória para recusar.', 'rows' => 3, 'attrs' => $f()]),
            new HtmlSeguro('<p id="analise-erro" class="text-caption text-danger-ink" role="alert" hidden data-rh-erro>Informe a justificativa para recusar.</p>'),
        ])],
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Recusar', 'type' => 'submit', 'variant' => 'danger', 'attrs' => ['form' => 'form-analise', 'name' => 'status', 'value' => 'recusado']]),
            component('button', ['label' => 'Aprovar', 'type' => 'submit', 'variant' => 'outline', 'attrs' => ['form' => 'form-analise', 'name' => 'status', 'value' => 'aprovado']]),
        ],
    ]) ?>
<?php } ?>
