<?php
/**
 * Formulário de OS, para cadastrar e editar os dados (#2842), no padrão dos
 * formulários da v5 (#2851, views/clientes/formulario.php).
 *
 * - POST comum, com o token CSRF; o módulo formulario/padrao valida no
 *   navegador e o servidor valida de novo (Os::formulario()).
 * - Cliente, técnico e termo de garantia são autocompletes (módulo
 *   os/formulario, lib/autocomplete.js): o texto fica no campo visível e o id
 *   escolhido no campo oculto ao lado. Digitar sem escolher da lista deixa o
 *   campo inválido.
 * - Os textos livres são texto simples; a formatação do editor antigo
 *   (Trumbowyg) sai ao salvar, e as quebras de linha ficam.
 * - Produtos, serviços, anexos, anotações, desconto e faturamento ficam na
 *   tela da OS (os/visualizar), linkada no topo ao editar.
 *
 * @var object|null             $os         null ao cadastrar
 * @var array<string, string>   $valores    osValoresDoFormulario()
 * @var array<string, string>   $erros      Por campo; _geral para falha ao salvar
 * @var list<string>            $formatados Campos de texto com formatação do editor antigo
 * @var array<string, bool>     $pode
 * @var array<string, string>   $extras     Campos do fork: tipo_servico, chamado_id, contrato_id, prioridade, equipe_id, custo_equipe
 * @var array<string, array>    $tiposServico
 * @var bool                    $temChamado
 * @var bool                    $temContrato
 * @var bool                    $temEquipe
 * @var list<object>            $contratosSelect
 * @var list<object>            $equipesSelect
 * @var list<string>            $prioridadesSla
 * @var bool                    $podeVerCusto
 */
$editando = $os !== null;
$erroGeral = $erros['_geral'] ?? null;
$errosDeCampo = array_diff_key($erros, ['_geral' => true]);


/*
 * Autocomplete: input visível (o texto) + oculto (o id), num wrapper que diz
 * ao módulo de onde vêm as opções (data-autocomplete) e qual campo guarda o
 * id (data-autocomplete-alvo).
 */
$visivel = static fn (string $nome, array $props) => $props + [
    'label_pos' => 'left',
    'name' => $nome,
    'value' => $valores[$nome] !== '' ? $valores[$nome] : null,
    'error' => $errosDeCampo[$nome] ?? null,
    'autocomplete' => 'off',
];
$wrapper = static fn (string $url, string $oculto, array $extras = []) => ['class' => 'relative', 'data-autocomplete' => $url, 'data-autocomplete-alvo' => componenteId($oculto)] + $extras;
$oculto = static fn (string $nome) => ['type' => 'hidden', 'id' => componenteId($nome), 'name' => $nome, 'value' => $valores[$nome]];

$texto = static fn (string $nome, string $label, ?string $ajuda = null) => [
    'label_pos' => 'left',
    'name' => $nome,
    'label' => $label,
    'rows' => 4,
    'value' => $valores[$nome] !== '' ? $valores[$nome] : null,
    'error' => $errosDeCampo[$nome] ?? null,
    'help' => in_array($nome, $formatados, true)
        ? 'A formatação do editor antigo (negrito, listas) sai ao salvar. O texto e as quebras de linha ficam.'
        : $ajuda,
];

$statusNomes = [...array_keys(OS_STATUS_VARIANTES), ...array_keys(OS_STATUS_FORK)];
$statusOpcoes = array_combine($statusNomes, $statusNomes);
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('os/formulario') ?>>
    <div class="overflow-hidden rounded-xl border border-border bg-surface shadow-card">
        <?php
        $botoesCabecalho = [];
if ($editando && $pode['ver_os']) {
    $idEdicao = (int) $os->idOs;
    $botoesCabecalho[] = component('button', ['label' => 'Visualizar OS', 'icon' => 'eye', 'variant' => 'blue', 'href' => site_url('os/visualizar/' . $idEdicao)]);
    $botoesCabecalho[] = component('button', ['label' => 'Imprimir', 'icon' => 'printer', 'variant' => 'dark', 'href' => site_url('os/imprimir/' . $idEdicao), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]);
    $botoesCabecalho[] = component('button', ['label' => 'Notas fiscais', 'icon' => 'receipt', 'variant' => 'success', 'href' => site_url('os/visualizar/' . $idEdicao) . listagemQuery(['aba' => 'notas'])]);
}
?>
        <div class="border-b border-border p-4">
            <?= component('page-header', [
        'icon' => 'file-text',
        'title' => $editando ? 'Editar Ordem de Serviço' : 'Adicionar Ordem de Serviço',
        'badge' => $editando ? component('pill-status', osStatusPillOs($os->status)) : null,
        'subtitle' => $editando ? 'OS nº ' . $os->idOs . ' · ' . $os->nomeCliente : 'Os produtos e serviços são adicionados depois de criar a OS.',
        'actions' => $botoesCabecalho !== [] ? $botoesCabecalho : null,
        'class' => 'mb-0',
    ]) ?>
        </div>
        <?php if ($editando && $pode['ver_os']) {
            $aba = static fn (string $nome) => site_url('os/visualizar/' . $idEdicao) . listagemQuery(['aba' => $nome]); ?>
            <div class="px-4 py-3"><?= component('tabs', [
                'label' => 'Seções da OS',
                'variant' => 'pills',
                'items' => [
                    ['label' => 'Detalhes da OS', 'url' => current_url(), 'active' => true, 'icon' => 'file-text', 'color' => 'success'],
                    ['label' => 'Desconto', 'url' => $aba('resumo'), 'icon' => 'percent', 'color' => 'orange'],
                    ['label' => 'Produtos', 'url' => $aba('produtos'), 'icon' => 'package', 'color' => 'teal'],
                    ['label' => 'Serviços', 'url' => $aba('servicos'), 'icon' => 'wrench', 'color' => 'blue'],
                    ['label' => 'Anexos', 'url' => $aba('anexos'), 'icon' => 'paperclip', 'color' => 'dark'],
                    ['label' => 'Anotações', 'short' => 'Anot.', 'url' => $aba('anotacoes'), 'icon' => 'pencil', 'color' => 'teal'],
                    ['label' => 'Check-in', 'url' => $aba('atendimento'), 'icon' => 'wrench', 'color' => 'success'],
                    ['label' => 'Notas fiscais', 'short' => 'Notas', 'url' => $aba('notas'), 'icon' => 'receipt', 'color' => 'blue'],
                ],
            ]) ?></div>
        <?php } ?>
        <div class="flex flex-col gap-4 p-4">
    <?php if ($editando) {
        $this->load->view('os/partes/projeto-selo', ['os' => $os, 'vinculoProjeto' => $vinculoProjeto ?? null, 'podeVerProjeto' => ! empty($podeVerProjeto), 'podeVincularProjeto' => false, 'podeCriarProjeto' => false]);
    } ?>

    <?php if ($erroGeral !== null) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => $erroGeral]) ?>
    <?php } elseif ($errosDeCampo !== []) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => count($errosDeCampo) === 1 ? 'Confira o campo destacado.' : 'Confira os ' . count($errosDeCampo) . ' campos destacados.']) ?>
    <?php } ?>

    <form method="post" action="<?= e(current_url()) ?>" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

        <?php componenteCapturaInicio(); ?>
                <div<?= componenteAtributos($wrapper(site_url('os/autoCompleteCliente'), 'clientes_id', $pode['cadastrar_cliente'] ? [
                    'data-autocomplete-novo' => site_url('clientes/adicionar'),
                    'data-autocomplete-novo-modal' => 'cliente-rapido',
                    'data-autocomplete-novo-rotulo' => 'Cadastrar novo cliente',
                ] : [])) ?>>
                    <?= component('input', $visivel('cliente', [
                        'label' => 'Cliente',
                        'required' => true,
                        'placeholder' => 'Nome, documento ou telefone',
                        'attrs' => [
                            'autofocus' => ! $editando,
                            'data-msg-vazio' => 'Escolha o cliente da OS.',
                            'data-msg-invalido' => 'Escolha um cliente da lista.',
                        ],
                    ])) ?>
                    <input<?= componenteAtributos($oculto('clientes_id')) ?>>
                </div>
                <div<?= componenteAtributos($wrapper(site_url('os/autoCompleteUsuario'), 'usuarios_id')) ?>>
                    <?= component('input', $visivel('tecnico', [
                        'label' => 'Técnico responsável',
                        'required' => true,
                        'placeholder' => 'Nome do técnico',
                        'attrs' => [
                            'data-msg-vazio' => 'Escolha o técnico responsável.',
                            'data-msg-invalido' => 'Escolha um técnico da lista.',
                        ],
                    ])) ?>
                    <input<?= componenteAtributos($oculto('usuarios_id')) ?>>
                </div>
        <?php echo component('form-section', ['id' => 'secao-responsaveis', 'title' => 'Cliente e responsável', 'icon' => 'user', 'body' => componenteCapturaFim()]); ?>

        <?php componenteCapturaInicio(); ?>
                <?= component('select', [
                    'label_pos' => 'left',
                    'name' => 'status',
                    'label' => 'Status',
                    'required' => true,
                    'options' => $statusOpcoes,
                    'selected' => $valores['status'] !== '' ? $valores['status'] : null,
                    'error' => $errosDeCampo['status'] ?? null,
                    'help' => $editando ? 'Cancelar a OS devolve os produtos ao estoque.' : null,
                ]) ?>
                <?php if ($tiposServico !== []) { ?>
                    <?= component('select', [
                        'label_pos' => 'left',
                        'name' => 'tipo_servico',
                        'label' => 'Tipo de serviço',
                        'placeholder' => 'Não informado',
                        'options' => array_map(static fn ($t) => $t['rotulo'], $tiposServico),
                        'selected' => $extras['tipo_servico'] !== '' ? $extras['tipo_servico'] : null,
                    ]) ?>
                <?php } ?>
                <?php if ($temChamado) { ?>
                    <?= component('input', [
                        'label_pos' => 'left',
                        'name' => 'chamado_id',
                        'label' => 'Nº do chamado',
                        'value' => $extras['chamado_id'] !== '' ? $extras['chamado_id'] : null,
                        'placeholder' => 'Protocolo informado pelo cliente',
                        'attrs' => ['maxlength' => 60],
                    ]) ?>
                <?php } ?>
                <?= component('input', [
                    'label_pos' => 'left',
                    'name' => 'dataInicial',
                    'label' => 'Data inicial',
                    'type' => 'date',
                    'required' => true,
                    'value' => $valores['dataInicial'] !== '' ? $valores['dataInicial'] : null,
                    'error' => $errosDeCampo['dataInicial'] ?? null,
                    'attrs' => ['data-msg-vazio' => 'Informe a data inicial.'],
                ]) ?>
                <?= component('input', [
                    'label_pos' => 'left',
                    'name' => 'dataFinal',
                    'label' => 'Data final',
                    'type' => 'date',
                    'required' => true,
                    'value' => $valores['dataFinal'] !== '' ? $valores['dataFinal'] : null,
                    'error' => $errosDeCampo['dataFinal'] ?? null,
                    'help' => 'Previsão de entrega ao cliente.',
                    'attrs' => ['data-msg-vazio' => 'Informe a data final.'],
                ]) ?>
                <?= component('input', [
                    'label_pos' => 'left',
                    'name' => 'garantia',
                    'label' => 'Garantia (dias)',
                    'type' => 'number',
                    'value' => $valores['garantia'] !== '' ? $valores['garantia'] : null,
                    'error' => $errosDeCampo['garantia'] ?? null,
                    'help' => 'Em branco ou 0 quando não há garantia.',
                    'attrs' => ['min' => 0, 'max' => 9999, 'step' => 1, 'inputmode' => 'numeric', 'data-msg-invalido' => 'Informe a garantia em dias, de 0 a 9999.'],
                ]) ?>
                <div<?= componenteAtributos($wrapper(site_url('os/autoCompleteTermoGarantia'), 'garantias_id', ['data-autocomplete-min' => '1'])) ?>>
                    <?= component('input', $visivel('termoGarantia', [
                        'label' => 'Termo de garantia',
                        'placeholder' => 'Opcional',
                        'help' => 'Texto impresso no termo de garantia da OS.',
                        'attrs' => ['data-msg-invalido' => 'Escolha um termo da lista ou deixe o campo em branco.'],
                    ])) ?>
                    <input<?= componenteAtributos($oculto('garantias_id')) ?>>
                </div>
        <?php echo component('form-section', ['id' => 'secao-situacao', 'title' => 'Situação e prazos', 'icon' => 'calendar', 'body' => componenteCapturaFim()]); ?>

        <?php if ($temContrato || $temEquipe) { ?>
            <?php componenteCapturaInicio(); ?>
                    <?php if ($temContrato) { ?>
                        <?= component('select', [
                            'label_pos' => 'left',
                            'name' => 'contrato_id',
                            'label' => 'Contrato de manutenção',
                            'placeholder' => 'Sem contrato',
                            'options' => array_column(array_map(static fn ($c) => ['id' => (string) $c->idContrato, 'rotulo' => ($c->codigo ? $c->codigo . ' — ' : '') . $c->descricao], $contratosSelect), 'rotulo', 'id'),
                            'selected' => $extras['contrato_id'] !== '' ? $extras['contrato_id'] : null,
                        ]) ?>
                        <?= component('select', [
                            'label_pos' => 'left',
                            'name' => 'prioridade',
                            'label' => 'Prioridade (SLA)',
                            'placeholder' => 'Não definida',
                            'options' => array_combine($prioridadesSla, $prioridadesSla),
                            'selected' => $extras['prioridade'] !== '' ? $extras['prioridade'] : null,
                            'help' => 'Os prazos de resposta e solução vêm do contrato e da prioridade.',
                        ]) ?>
                        <?php if ($editando && ! empty($os->sla_solucao_prazo)) {
                            $aberta = ! in_array($os->status, ['Finalizado', 'Faturado', 'Cancelado'], true);
                            if (! empty($os->sla_solucao_em)) {
                                $pill = strtotime($os->sla_solucao_em) <= strtotime($os->sla_solucao_prazo)
                                    ? ['label' => 'Solucionado no prazo', 'variant' => 'success']
                                    : ['label' => 'Solucionado fora do prazo', 'variant' => 'danger'];
                            } elseif ($aberta && strtotime($os->sla_solucao_prazo) < time()) {
                                $pill = ['label' => 'SLA estourado', 'variant' => 'danger'];
                            } else {
                                $pill = ['label' => 'Dentro do prazo', 'variant' => 'warning'];
                            } ?>
                            <div class="flex flex-col gap-1.5 sm:col-span-2">
                                <span class="text-label-md text-text">Status do SLA</span>
                                <div class="flex flex-wrap items-center gap-3">
                                    <?= component('pill-status', $pill) ?>
                                    <span class="text-caption text-muted">Prazo de solução: <?= e(date('d/m/Y H:i', strtotime($os->sla_solucao_prazo))) ?></span>
                                </div>
                            </div>
                        <?php } ?>
                    <?php } ?>
                    <?php if ($temEquipe) { ?>
                        <?= component('select', [
                            'label_pos' => 'left',
                            'name' => 'equipe_id',
                            'label' => 'Equipe designada',
                            'placeholder' => 'Nenhuma',
                            'options' => array_column(array_map(static fn ($q) => ['id' => (string) $q->idEquipe, 'rotulo' => $q->nome . (($q->tipo ?? '') === 'terceirizada' ? ' (terceirizada)' : '')], $equipesSelect), 'rotulo', 'id'),
                            'selected' => $extras['equipe_id'] !== '' ? $extras['equipe_id'] : null,
                        ]) ?>
                        <?php if ($podeVerCusto) { ?>
                            <?= component('input', [
                                'label_pos' => 'left',
                                'name' => 'custo_equipe',
                                'label' => 'Custo da equipe (R$)',
                                'value' => $extras['custo_equipe'] !== '' ? $extras['custo_equipe'] : null,
                                'placeholder' => '0,00',
                                'help' => 'Valor pago à equipe ou terceiro por esta OS.',
                                'attrs' => ['inputmode' => 'decimal', 'data-mascara' => 'dinheiro'],
                            ]) ?>
                        <?php } ?>
                    <?php } ?>
            <?php echo component('form-section', ['id' => 'secao-contrato', 'title' => 'Contrato e equipe', 'icon' => 'file-text', 'body' => componenteCapturaFim()]); ?>
        <?php } ?>

        <?php componenteCapturaInicio(); ?>
                <?= component('textarea', $texto('descricaoProduto', 'Descrição do produto ou serviço', 'Equipamento, modelo, número de série, acessórios.')) ?>
                <?= component('textarea', $texto('defeito', 'Defeito', 'O que o cliente relatou.')) ?>
                <?= component('textarea', $texto('observacoes', 'Observações')) ?>
                <?= component('textarea', $texto('laudoTecnico', 'Laudo técnico', 'Diagnóstico e o que foi feito.')) ?>
        <?php echo component('form-section', ['id' => 'secao-equipamento', 'title' => 'Equipamento e serviço', 'icon' => 'wrench', 'body' => componenteCapturaFim()]); ?>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <?= component('button', ['label' => 'Voltar', 'icon' => 'rotate-ccw', 'variant' => 'orange', 'href' => site_url('os')]) ?>
            <?= component('button', ['label' => $editando ? 'Atualizar' : 'Adicionar', 'icon' => 'save', 'variant' => 'blue', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
        </div>
    </form>

        </div>
    </div>

    <?php if ($pode['cadastrar_cliente']) { ?>
        <?php $this->load->view('clientes/partes/cadastro-rapido') ?>
    <?php } ?>
</div>
