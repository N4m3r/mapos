<?php
/**
 * Conciliação bancária: importa um extrato OFX e concilia cada transação com
 * um lançamento.
 *
 * @var list<array{item: object, candidatos: list<object>}> $linhas
 */
$token = e($this->security->get_csrf_token_name());
$hash = e($this->security->get_csrf_hash());

$colunas = [
    ['label' => 'Data', 'nowrap' => true, 'render' => static fn ($l) => date('d/m/Y', strtotime($l['item']->data))],
    ['label' => 'Descrição', 'class' => 'min-w-40', 'render' => static fn ($l) => (string) $l['item']->descricao],
    ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($l) => component('pill-status', ['label' => 'R$ ' . number_format((float) $l['item']->valor, 2, ',', '.'), 'variant' => $l['item']->valor >= 0 ? 'success' : 'danger', 'dot' => false])],
    ['label' => 'Lançamento sugerido', 'class' => 'min-w-64', 'render' => static function ($l) use ($token, $hash) {
        if (! $l['candidatos']) {
            return component('pill-status', ['label' => 'Sem correspondência', 'variant' => 'neutral', 'dot' => false]);
        }
        $opcoes = [];
        foreach ($l['candidatos'] as $c) {
            $opcoes[(int) $c->idLancamentos] = '#' . (int) $c->idLancamentos . ' - ' . $c->descricao . ' (' . $c->cliente_fornecedor . ') venc. ' . date('d/m/Y', strtotime($c->data_vencimento));
        }
        $idForm = 'conciliar-' . (int) $l['item']->id;

        return [
            new HtmlSeguro('<form id="' . $idForm . '" action="' . e(site_url('conciliacao/conciliar')) . '" method="post" class="flex flex-col gap-2 sm:flex-row sm:items-end"><input type="hidden" name="' . $token . '" value="' . $hash . '"><input type="hidden" name="item" value="' . (int) $l['item']->id . '"><div class="min-w-0 flex-1">'),
            component('select', ['name' => 'lancamento', 'id' => 'lancamento-' . (int) $l['item']->id, 'label' => 'Lançamento correspondente', 'hide_label' => true, 'options' => $opcoes]),
            new HtmlSeguro('</div>'),
            component('button', ['label' => 'Conciliar', 'icon' => 'check', 'variant' => 'outline', 'size' => 'sm', 'type' => 'submit']),
            new HtmlSeguro('</form>'),
        ];
    }],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => static fn ($l) => [
        new HtmlSeguro('<form action="' . e(site_url('conciliacao/ignorar')) . '" method="post"><input type="hidden" name="' . $token . '" value="' . $hash . '"><input type="hidden" name="item" value="' . (int) $l['item']->id . '">'),
        component('button', ['label' => 'Ignorar', 'icon' => 'eye-off', 'variant' => 'ghost', 'size' => 'sm', 'type' => 'submit', 'attrs' => ['title' => 'Ignorar esta transação']]),
        new HtmlSeguro('</form>'),
    ]],
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header>
        <h1 class="font-display text-heading-xl text-text">Conciliação bancária</h1>
        <p class="text-caption text-muted">Compare o extrato do banco com seus lançamentos e confirme o que já foi pago ou recebido.</p>
    </header>

    <?= component('alert', ['variant' => 'info', 'message' => 'Como obter o arquivo: no internet banking, abra Extrato, escolha o período e use Exportar / Baixar em OFX (tamanho máximo 2 MB). Depois envie o arquivo abaixo e confirme cada transação com o lançamento sugerido.']) ?>

    <form action="<?= e(site_url('conciliacao/importar')) ?>" method="post" enctype="multipart/form-data" novalidate <?= js_module('formulario/padrao') ?> class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-[minmax(0,1fr)_auto]">
        <input type="hidden" name="<?= e($token) ?>" value="<?= e($hash) ?>">
        <div class="flex min-w-0 flex-col gap-1.5">
            <label for="ofx" class="text-label-md text-text">Extrato OFX (até 2 MB) <span class="text-danger-ink" aria-hidden="true">*</span></label>
            <input type="file" id="ofx" name="ofx" accept=".ofx" required data-msg-vazio="Escolha o arquivo OFX."
                   class="block w-full rounded-sm border border-input bg-field px-3 py-2 text-body-md text-text file:mr-3 file:rounded-sm file:border-0 file:bg-surface-subtle file:px-3 file:py-1 file:text-label-md file:text-text focus:outline-3 focus:outline-offset-0 focus:outline-ring">
        </div>
        <?= component('button', ['label' => 'Importar', 'icon' => 'upload', 'type' => 'submit']) ?>
    </form>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $linhas,
        'caption' => 'Transações do extrato pendentes de conciliação',
        'empty' => component('empty-state', ['title' => 'Nenhuma transação pendente', 'message' => 'Importe um extrato OFX para começar a conciliar.', 'icon' => 'circle-check', 'class' => 'border-0']),
    ]) ?>
</div>
