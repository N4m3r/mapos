<?php
/**
 * Editar projeto. (O cadastro usa o assistente de 3 passos, obras/adicionar.)
 * Dados menos usados ficam em "Mais detalhes". POST comum com CSRF; o módulo
 * formulario/padrao valida no navegador e o servidor revalida.
 *
 * @var object|null  $result   Projeto em edição
 * @var list<object> $clientes
 * @var list<object> $usuarios
 */
$o = $result ?? null;
$valor = function (string $campo, $padrao = '') use ($o) {
    $post = $this->input->post($campo);
    if (is_string($post)) {
        return $post;
    }

    return $o && isset($o->$campo) && $o->$campo !== null ? (string) $o->$campo : (string) $padrao;
};
$data = fn (string $campo) => obraDataIso($valor($campo)) ?: null;
$statusAtual = $valor('status', 'planejamento');
$opcoesStatus = ['planejamento' => 'Planejamento', 'em_execucao' => 'Em execução', 'paralisada' => 'Paralisada', 'concluida' => 'Concluída', 'entregue' => 'Entregue', 'cancelada' => 'Cancelada'];
$opcoesUsuarios = [];
foreach ($usuarios as $u) {
    $opcoesUsuarios[(string) $u->idUsuarios] = $u->nome;
}
$tiposSugeridos = ['Rede estruturada', 'CFTV IP', 'Rede estruturada + CFTV IP', 'Cabeamento óptico / fibra', 'Controle de acesso', 'Alarme', 'Interfonia / vídeo porteiro', 'Controle de acesso + CFTV IP', 'Infraestrutura (eletrocalha/eletroduto)', 'Manutenção'];

$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$grade = 'mt-4 grid gap-4 sm:grid-cols-2';
$campoTexto = fn (string $nome, string $rotulo, array $extra = []) => component('input', ['name' => $nome, 'label' => $rotulo, 'value' => $valor($nome) !== '' ? $valor($nome) : null] + $extra);
?>
<div class="max-w-4xl mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none">
    <?= component('page-header', ['title' => 'Editar projeto', 'subtitle' => ($o ? $o->nome : '') . '. Ajuste o que mudou; os dados menos usados ficam em "Mais detalhes".', 'icon' => 'pencil']) ?>

    <form method="post" action="<?= e(current_url()) ?>" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
        <?= componenteConteudo(obraCampoCsrf()) ?>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-projeto">
            <h2 id="secao-projeto" class="text-heading-sm text-text">Projeto e cliente</h2>
            <div class="<?= e($grade) ?>">
                <div class="sm:col-span-2">
                    <?= componenteConteudo($campoTexto('nome', 'Nome do projeto', ['required' => true, 'attrs' => ['maxlength' => 150, 'data-msg-vazio' => 'Informe o nome do projeto.']])) ?>
                </div>
                <div>
                    <?= componenteConteudo($campoTexto('tipo_obra', 'Tipo', ['placeholder' => 'Rede estruturada, CFTV IP...', 'attrs' => ['list' => 'tipos-projeto', 'maxlength' => 80]])) ?>
                    <datalist id="tipos-projeto">
                        <?php foreach ($tiposSugeridos as $t) { ?><option value="<?= e($t) ?>"></option><?php } ?>
                    </datalist>
                </div>
                <?= component('select', ['name' => 'status', 'label' => 'Status', 'options' => $opcoesStatus, 'selected' => $statusAtual]) ?>
                <div class="sm:col-span-2">
                    <?php $this->load->view('obras/_cliente_busca', ['clientes' => $clientes, 'cliente_id' => $o ? (int) $o->clientes_id : 0, 'campo_id' => 'cliente']); ?>
                </div>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-prazos">
            <h2 id="secao-prazos" class="text-heading-sm text-text">Prazos</h2>
            <div class="<?= e($grade) ?>">
                <?= component('input', ['name' => 'data_inicio_prevista', 'label' => 'Início previsto', 'type' => 'date', 'value' => $data('data_inicio_prevista')]) ?>
                <?= component('input', ['name' => 'data_fim_prevista', 'label' => 'Fim previsto', 'type' => 'date', 'value' => $data('data_fim_prevista')]) ?>
                <?= component('input', ['name' => 'data_inicio_real', 'label' => 'Início real', 'type' => 'date', 'value' => $data('data_inicio_real')]) ?>
                <?= component('input', ['name' => 'data_fim_real', 'label' => 'Fim real', 'type' => 'date', 'value' => $data('data_fim_real')]) ?>
            </div>
        </section>

        <details class="<?= e($caixa) ?> group">
            <summary class="flex cursor-pointer list-none items-center gap-2 text-heading-sm text-text focus-visible:outline-3 focus-visible:outline-ring">
                <?= icon('chevron-right', ['class' => 'size-4 text-muted transition-transform group-open:rotate-90']) ?>
                Mais detalhes
            </summary>
            <div class="<?= e($grade) ?>">
                <?= componenteConteudo($campoTexto('codigo', 'Código', ['attrs' => ['maxlength' => 30]])) ?>
                <?= component('select', ['name' => 'responsavel_id', 'label' => 'Responsável técnico', 'placeholder' => 'Selecione', 'options' => $opcoesUsuarios, 'selected' => $valor('responsavel_id') ?: null]) ?>
                <?= componenteConteudo($campoTexto('contrato_numero', 'Nº do contrato', ['attrs' => ['maxlength' => 60]])) ?>
                <?= component('input', ['name' => 'valor_contrato', 'label' => 'Valor do contrato (R$)', 'type' => 'number', 'value' => $valor('valor_contrato', '0'), 'attrs' => ['step' => '0.01', 'min' => '0']]) ?>
                <?= component('input', ['name' => 'bdi_percentual', 'label' => 'BDI (%)', 'type' => 'number', 'value' => $valor('bdi_percentual', '0'), 'help' => 'Margem aplicada sobre o custo.', 'attrs' => ['step' => '0.01', 'min' => '0']]) ?>
            </div>
            <h3 class="mt-6 text-label-md text-text">Endereço do projeto</h3>
            <div class="mt-3 grid gap-4 sm:grid-cols-6">
                <div class="sm:col-span-2"><?= componenteConteudo($campoTexto('cep', 'CEP', ['attrs' => ['maxlength' => 10, 'data-mascara' => 'cep', 'autocomplete' => 'postal-code']])) ?></div>
                <div class="sm:col-span-4"><?= componenteConteudo($campoTexto('logradouro', 'Logradouro')) ?></div>
                <div class="sm:col-span-2"><?= componenteConteudo($campoTexto('numero', 'Número', ['attrs' => ['maxlength' => 20]])) ?></div>
                <div class="sm:col-span-4"><?= componenteConteudo($campoTexto('complemento', 'Complemento')) ?></div>
                <div class="sm:col-span-2"><?= componenteConteudo($campoTexto('bairro', 'Bairro')) ?></div>
                <div class="sm:col-span-3"><?= componenteConteudo($campoTexto('cidade', 'Cidade')) ?></div>
                <div class="sm:col-span-1"><?= componenteConteudo($campoTexto('uf', 'UF', ['attrs' => ['maxlength' => 2]])) ?></div>
            </div>
            <div class="mt-4">
                <?= component('textarea', ['name' => 'observacoes', 'label' => 'Observações', 'rows' => 3, 'value' => $valor('observacoes') !== '' ? $valor('observacoes') : null]) ?>
            </div>
        </details>

        <div class="flex flex-wrap items-center justify-end gap-2">
            <?= component('button', ['label' => 'Voltar', 'variant' => 'ghost', 'href' => $o ? site_url('obras/visualizar/' . $o->idObra) : site_url('obras/gerenciar')]) ?>
            <?= component('button', ['label' => 'Salvar alterações', 'icon' => 'save', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
        </div>
    </form>
</div>
