<?php
/**
 * Formulário de contrato (cadastrar e editar): identificação, valor e
 * vigência, matriz de SLA por prioridade. POST comum com CSRF; o módulo
 * formulario/padrao valida no navegador e o servidor revalida.
 *
 * @var object|null $result Contrato em edição (null ao cadastrar)
 * @var array       $slas   prioridade => [resposta_horas, solucao_horas]
 * @var list<object> $clientes
 */
$o = $result ?? null;
$post = $this->input->post();
// Valor do campo: o que foi postado (tela devolvida com erro), senão o do contrato, senão o padrão.
$valor = function (string $campo, $padrao = '') use ($o, $post) {
    if (is_array($post) && isset($post[$campo]) && is_scalar($post[$campo])) {
        return (string) $post[$campo];
    }

    return $o && isset($o->$campo) && $o->$campo !== null ? (string) $o->$campo : (string) $padrao;
};
$data = fn (string $campo) => obraDataIso($valor($campo));
$slas = $slas ?? [];

$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$grade = 'mt-4 grid gap-4 sm:grid-cols-2';
?>
<div class="flex max-w-4xl flex-col gap-4 pt-2 pb-8">
    <header>
        <h1 class="font-display text-heading-xl text-text"><?= e($o ? 'Editar contrato' : 'Novo contrato') ?></h1>
        <p class="text-caption text-muted">Preencha a identificação, o valor, a vigência e o SLA por prioridade.</p>
    </header>

    <form method="post" action="<?= e(current_url()) ?>" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
        <?= componenteConteudo(obraCampoCsrf()) ?>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-identificacao">
            <h2 id="secao-identificacao" class="text-heading-sm text-text">Identificação</h2>
            <div class="<?= e($grade) ?>">
                <?= component('input', ['name' => 'codigo', 'label' => 'Código', 'placeholder' => 'Ex.: CT-0001', 'value' => $valor('codigo') ?: null, 'attrs' => ['maxlength' => 30]]) ?>
                <?= component('select', ['name' => 'status', 'label' => 'Status', 'options' => ['ativo' => 'Ativo', 'suspenso' => 'Suspenso', 'encerrado' => 'Encerrado'], 'selected' => $valor('status', 'ativo')]) ?>
                <div class="sm:col-span-2">
                    <?= component('input', ['name' => 'descricao', 'label' => 'Descrição', 'required' => true, 'placeholder' => 'Manutenção CFTV + Rede, Loja Centro', 'value' => $valor('descricao') ?: null, 'attrs' => ['maxlength' => 255, 'data-msg-vazio' => 'Informe a descrição do contrato.']]) ?>
                </div>
                <?php
                $opcoesClientes = [];
foreach ($clientes as $c) {
    $opcoesClientes[(string) $c->idClientes] = $c->nomeCliente;
}
?>
                <?= component('select', ['name' => 'clientes_id', 'label' => 'Cliente', 'placeholder' => 'Selecione', 'options' => $opcoesClientes, 'selected' => $valor('clientes_id') ?: null]) ?>
                <?= component('select', ['name' => 'tipo', 'label' => 'Periodicidade', 'options' => ['mensal' => 'Mensal', 'trimestral' => 'Trimestral', 'semestral' => 'Semestral', 'anual' => 'Anual'], 'selected' => $valor('tipo', 'mensal')]) ?>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-vigencia">
            <h2 id="secao-vigencia" class="text-heading-sm text-text">Valor e vigência</h2>
            <div class="<?= e($grade) ?>">
                <?= component('input', ['name' => 'valor', 'label' => 'Valor (R$)', 'type' => 'number', 'value' => $valor('valor', '0'), 'attrs' => ['step' => '0.01', 'min' => '0', 'inputmode' => 'decimal']]) ?>
                <?= component('input', ['name' => 'dia_vencimento', 'label' => 'Dia de vencimento', 'type' => 'number', 'value' => $valor('dia_vencimento', '10'), 'help' => 'De 1 a 28.', 'attrs' => ['min' => '1', 'max' => '28']]) ?>
                <?= component('input', ['name' => 'data_inicio', 'label' => 'Início da vigência', 'type' => 'date', 'value' => $data('data_inicio') ?: null]) ?>
                <?= component('input', ['name' => 'data_fim', 'label' => 'Fim da vigência', 'type' => 'date', 'value' => $data('data_fim') ?: null]) ?>
                <div class="sm:col-span-2">
                    <?= component('input', ['name' => 'observacoes', 'label' => 'Observações', 'value' => $valor('observacoes') ?: null, 'attrs' => ['maxlength' => 255]]) ?>
                </div>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-sla">
            <h2 id="secao-sla" class="text-heading-sm text-text">SLA por prioridade</h2>
            <p class="mt-1 text-caption text-muted">Prazos em horas corridas a partir da abertura da OS.</p>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full max-w-xl border-collapse text-body-md">
                    <thead class="bg-surface-subtle text-xs font-semibold tracking-[0.35px] text-muted uppercase">
                        <tr>
                            <th scope="col" class="border-b border-border px-3 py-2 text-left">Prioridade</th>
                            <th scope="col" class="border-b border-border px-3 py-2 text-left">Resposta (h)</th>
                            <th scope="col" class="border-b border-border px-3 py-2 text-left">Solução (h)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($slas as $prioridade => $horas) { ?>
                            <tr class="border-b border-border last:border-b-0">
                                <th scope="row" class="px-3 py-2 text-left text-label-md text-text"><?= e($prioridade) ?></th>
                                <td class="px-3 py-2"><?= component('input', ['name' => 'sla_resposta[' . $prioridade . ']', 'label' => 'Resposta em horas: ' . $prioridade, 'hide_label' => true, 'type' => 'number', 'value' => (string) (int) $horas['resposta_horas'], 'class' => 'w-24', 'attrs' => ['min' => '0']]) ?></td>
                                <td class="px-3 py-2"><?= component('input', ['name' => 'sla_solucao[' . $prioridade . ']', 'label' => 'Solução em horas: ' . $prioridade, 'hide_label' => true, 'type' => 'number', 'value' => (string) (int) $horas['solucao_horas'], 'class' => 'w-24', 'attrs' => ['min' => '0']]) ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <?= component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'href' => site_url('contratos/gerenciar')]) ?>
            <?= component('button', ['label' => 'Salvar', 'icon' => 'save', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
        </div>
    </form>
</div>
