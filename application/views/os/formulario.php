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
    'name' => $nome,
    'value' => $valores[$nome] !== '' ? $valores[$nome] : null,
    'error' => $errosDeCampo[$nome] ?? null,
    'autocomplete' => 'off',
];
$wrapper = static fn (string $url, string $oculto, array $extras = []) => ['class' => 'relative', 'data-autocomplete' => $url, 'data-autocomplete-alvo' => componenteId($oculto)] + $extras;
$oculto = static fn (string $nome) => ['type' => 'hidden', 'id' => componenteId($nome), 'name' => $nome, 'value' => $valores[$nome]];

$texto = static fn (string $nome, string $label, ?string $dica = null, ?string $ajuda = null) => [
    'name' => $nome,
    'label' => $label,
    'rows' => 3,
    'attrs' => $dica !== null ? ['placeholder' => $dica] : [],
    'value' => $valores[$nome] !== '' ? $valores[$nome] : null,
    'error' => $errosDeCampo[$nome] ?? null,
    'help' => in_array($nome, $formatados, true)
        ? 'A formatação do editor antigo (negrito, listas) sai ao salvar. O texto e as quebras de linha ficam.'
        : $ajuda,
];

$statusNomes = [...array_keys(OS_STATUS_VARIANTES), ...array_keys(OS_STATUS_FORK)];
$statusOpcoes = array_combine($statusNomes, $statusNomes);

// Blocos recolhidos abrem sozinhos quando têm algo preenchido ou com erro: nada
// fica escondido de quem precisa ver.
$abrir = static function (array $nomes) use ($valores, $extras, $errosDeCampo): bool {
    foreach ($nomes as $nome) {
        $valor = $valores[$nome] ?? $extras[$nome] ?? '';
        // "0", "0.00" e "0,00" são campo não usado.
        if (isset($errosDeCampo[$nome]) || trim((string) $valor, '0., ') !== '') {
            return true;
        }
    }

    return false;
};
$recolhivel = 'group rounded-lg border border-border bg-surface shadow-card';
$resumo = 'flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 rounded-lg px-4 text-label-md text-text focus-visible:outline-3 focus-visible:outline-ring [&::-webkit-details-marker]:hidden';
?>
<div class="flex flex-col gap-4 pt-2" <?= js_module('os/formulario') ?>>
    <?php
    $botoesCabecalho = [];
if ($editando && $pode['ver_os']) {
    $idEdicao = (int) $os->idOs;
    $botoesCabecalho[] = component('button', ['label' => 'Visualizar OS', 'icon' => 'eye', 'variant' => 'outline', 'href' => site_url('os/visualizar/' . $idEdicao)]);
    $botoesCabecalho[] = component('button', ['label' => 'Imprimir', 'icon' => 'printer', 'variant' => 'ghost', 'href' => site_url('os/imprimir/' . $idEdicao), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]);
}
?>
    <?= component('page-header', [
        'title' => $editando ? 'OS nº ' . $os->idOs : 'Nova ordem de serviço',
        'badge' => $editando ? component('pill-status', osStatusPillOs($os->status)) : null,
        'subtitle' => $editando ? (string) $os->nomeCliente : 'Preencha o essencial. Produtos e serviços entram depois de criar.',
        'actions' => $botoesCabecalho !== [] ? $botoesCabecalho : null,
        'class' => 'mb-0',
    ]) ?>

    <?php if ($editando && $pode['ver_os']) {
        $aba = static fn (string $nome) => site_url('os/visualizar/' . $idEdicao) . listagemQuery(['aba' => $nome]); ?>
        <?= component('tabs', [
            'label' => 'Seções da OS',
                    'items' => [
                ['label' => 'Dados', 'url' => current_url(), 'active' => true, 'icon' => 'file-text'],
                ['label' => 'Produtos', 'url' => $aba('produtos'), 'icon' => 'package'],
                ['label' => 'Serviços', 'url' => $aba('servicos'), 'icon' => 'wrench'],
                ['label' => 'Desconto', 'url' => $aba('resumo'), 'icon' => 'percent'],
                ['label' => 'Anexos', 'url' => $aba('anexos'), 'icon' => 'paperclip'],
                ['label' => 'Anotações', 'short' => 'Anot.', 'url' => $aba('anotacoes'), 'icon' => 'pencil'],
                ['label' => 'Check-in', 'url' => $aba('atendimento'), 'icon' => 'clock'],
                ['label' => 'Notas fiscais', 'short' => 'Notas', 'url' => $aba('notas'), 'icon' => 'receipt'],
            ],
        ]) ?>
    <?php } ?>

    <?php if ($editando) {
        $this->load->view('os/partes/projeto-selo', ['os' => $os, 'vinculoProjeto' => $vinculoProjeto ?? null, 'podeVerProjeto' => ! empty($podeVerProjeto), 'podeVincularProjeto' => false, 'podeCriarProjeto' => false]);
    } ?>

    <?php if ($erroGeral !== null) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => $erroGeral]) ?>
    <?php } elseif ($errosDeCampo !== []) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => count($errosDeCampo) === 1 ? 'Confira o campo destacado.' : 'Confira os ' . count($errosDeCampo) . ' campos destacados.']) ?>
    <?php } ?>

    <form method="post" action="<?= e(current_url()) ?>" novalidate class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(18rem,1fr)] lg:grid-rows-[auto_auto_auto_1fr]" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

        <div class="lg:col-start-1">
            <?php componenteCapturaInicio(); ?>
                <div class="grid gap-4 sm:grid-cols-2">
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
                </div>
            <?php echo component('form-section', ['id' => 'secao-responsaveis', 'title' => 'Cliente e responsável', 'icon' => 'user', 'body' => componenteCapturaFim(), 'class' => 'overflow-visible']); ?>
        </div>

        <div class="flex flex-col gap-4 lg:col-start-2 lg:row-span-4 lg:row-start-1">
            <?php componenteCapturaInicio(); ?>
                <?= component('select', [
                    'name' => 'status',
                    'label' => 'Status',
                    'required' => true,
                    'options' => $statusOpcoes,
                    'selected' => $valores['status'] !== '' ? $valores['status'] : null,
                    'error' => $errosDeCampo['status'] ?? null,
                    'help' => $editando ? 'Cancelar a OS devolve os produtos ao estoque.' : null,
                ]) ?>
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-1 xl:grid-cols-2">
                    <?= component('input', [
                        'name' => 'dataInicial',
                        'label' => 'Data inicial',
                        'type' => 'date',
                        'required' => true,
                        'value' => $valores['dataInicial'] !== '' ? $valores['dataInicial'] : null,
                        'error' => $errosDeCampo['dataInicial'] ?? null,
                        'attrs' => ['data-msg-vazio' => 'Informe a data inicial.'],
                    ]) ?>
                    <?= component('input', [
                        'name' => 'dataFinal',
                        'label' => 'Entrega prevista',
                        'type' => 'date',
                        'required' => true,
                        'value' => $valores['dataFinal'] !== '' ? $valores['dataFinal'] : null,
                        'error' => $errosDeCampo['dataFinal'] ?? null,
                        'attrs' => ['data-msg-vazio' => 'Informe a data de entrega.'],
                    ]) ?>
                </div>
                <div class="-mt-2 flex flex-wrap gap-2" role="group" aria-label="Atalhos para a data de entrega">
                    <?php foreach (['0' => 'Hoje', '7' => '7 dias', '15' => '15 dias', '30' => '30 dias'] as $dias => $rotuloPrazo) { ?>
                        <button type="button" data-prazo="<?= e((string) $dias) ?>" aria-pressed="false" class="min-h-11 rounded-full border border-border px-3 text-caption text-text hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring aria-pressed:border-primary aria-pressed:bg-primary-tint aria-pressed:font-semibold"><?= e($rotuloPrazo) ?></button>
                    <?php } ?>
                </div>
                <?= component('input', [
                    'name' => 'garantia',
                    'label' => 'Garantia (dias)',
                    'type' => 'number',
                    'value' => $valores['garantia'] !== '' ? $valores['garantia'] : null,
                    'error' => $errosDeCampo['garantia'] ?? null,
                    'placeholder' => 'Sem garantia',
                    'attrs' => ['min' => 0, 'max' => 9999, 'step' => 1, 'inputmode' => 'numeric', 'data-msg-invalido' => 'Informe a garantia em dias, de 0 a 9999.'],
                ]) ?>
            <?php echo component('form-section', ['id' => 'secao-situacao', 'title' => 'Status e prazos', 'icon' => 'calendar', 'body' => componenteCapturaFim()]); ?>

            <details class="<?= e($recolhivel) ?>"<?= $abrir(['tipo_servico', 'chamado_id', 'garantias_id', 'termoGarantia', 'contrato_id', 'prioridade', 'equipe_id', 'custo_equipe']) ? ' open' : '' ?>>
                <summary class="<?= e($resumo) ?>">
                    <span>Mais opções <span class="font-normal text-muted">(chamado, termo, contrato)</span></span>
                    <?= icon('chevron-down', ['class' => 'size-4 shrink-0 text-muted group-open:rotate-180']) ?>
                </summary>
                <div class="flex flex-col gap-4 border-t border-border p-4">
                    <?php if ($tiposServico !== []) { ?>
                        <?= component('select', [
                            'name' => 'tipo_servico',
                            'label' => 'Tipo de serviço',
                            'placeholder' => 'Não informado',
                            'options' => array_map(static fn ($t) => $t['rotulo'], $tiposServico),
                            'selected' => $extras['tipo_servico'] !== '' ? $extras['tipo_servico'] : null,
                        ]) ?>
                    <?php } ?>
                    <?php if ($temChamado) { ?>
                        <?= component('input', [
                            'name' => 'chamado_id',
                            'label' => 'Nº do chamado',
                            'value' => $extras['chamado_id'] !== '' ? $extras['chamado_id'] : null,
                            'placeholder' => 'Protocolo informado pelo cliente',
                            'attrs' => ['maxlength' => 60],
                        ]) ?>
                    <?php } ?>
                    <div<?= componenteAtributos($wrapper(site_url('os/autoCompleteTermoGarantia'), 'garantias_id', ['data-autocomplete-min' => '1'])) ?>>
                        <?= component('input', $visivel('termoGarantia', [
                            'label' => 'Termo de garantia',
                            'placeholder' => 'Opcional',
                            'help' => 'Texto impresso no termo de garantia da OS.',
                            'attrs' => ['data-msg-invalido' => 'Escolha um termo da lista ou deixe o campo em branco.'],
                        ])) ?>
                        <input<?= componenteAtributos($oculto('garantias_id')) ?>>
                    </div>
                    <?php if ($temContrato) { ?>
                        <?= component('select', [
                            'name' => 'contrato_id',
                            'label' => 'Contrato de manutenção',
                            'placeholder' => 'Sem contrato',
                            'options' => array_column(array_map(static fn ($c) => ['id' => (string) $c->idContrato, 'rotulo' => ($c->codigo ? $c->codigo . ' — ' : '') . $c->descricao], $contratosSelect), 'rotulo', 'id'),
                            'selected' => $extras['contrato_id'] !== '' ? $extras['contrato_id'] : null,
                        ]) ?>
                        <?= component('select', [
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
                            <div class="flex flex-col gap-1.5">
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
                            'name' => 'equipe_id',
                            'label' => 'Equipe designada',
                            'placeholder' => 'Nenhuma',
                            'options' => array_column(array_map(static fn ($q) => ['id' => (string) $q->idEquipe, 'rotulo' => $q->nome . (($q->tipo ?? '') === 'terceirizada' ? ' (terceirizada)' : '')], $equipesSelect), 'rotulo', 'id'),
                            'selected' => $extras['equipe_id'] !== '' ? $extras['equipe_id'] : null,
                        ]) ?>
                        <?php if ($podeVerCusto) { ?>
                            <?= component('input', [
                                'name' => 'custo_equipe',
                                'label' => 'Custo da equipe (R$)',
                                'value' => $extras['custo_equipe'] !== '' ? $extras['custo_equipe'] : null,
                                'placeholder' => '0,00',
                                'help' => 'Valor pago à equipe ou terceiro por esta OS.',
                                'attrs' => ['inputmode' => 'decimal', 'data-mascara' => 'dinheiro'],
                            ]) ?>
                        <?php } ?>
                    <?php } ?>
                </div>
            </details>
        </div>

        <div class="lg:col-start-1">
            <?php componenteCapturaInicio(); ?>
                <div class="grid gap-4 xl:grid-cols-2">
                    <?= component('textarea', $texto('descricaoProduto', 'Equipamento ou serviço', 'Modelo, número de série, acessórios')) ?>
                    <?= component('textarea', $texto('defeito', 'Problema relatado', 'O que o cliente contou')) ?>
                </div>
            <?php echo component('form-section', ['id' => 'secao-equipamento', 'title' => 'O que será feito', 'icon' => 'wrench', 'body' => componenteCapturaFim()]); ?>
        </div>

        <details class="<?= e($recolhivel) ?> lg:col-start-1"<?= $editando || $abrir(['laudoTecnico', 'observacoes']) ? ' open' : '' ?>>
            <summary class="<?= e($resumo) ?>">
                <span>Laudo e observações <span class="font-normal text-muted">(pode preencher depois)</span></span>
                <?= icon('chevron-down', ['class' => 'size-4 shrink-0 text-muted group-open:rotate-180']) ?>
            </summary>
            <div class="grid gap-4 border-t border-border p-4 xl:grid-cols-2">
                <?= component('textarea', $texto('laudoTecnico', 'Laudo técnico', 'Diagnóstico e o que foi feito')) ?>
                <?= component('textarea', $texto('observacoes', 'Observações')) ?>
            </div>
        </details>

        <div class="sticky bottom-0 z-20 -mx-1 flex items-center justify-end gap-2 border-t border-border bg-surface px-3 py-3 lg:col-span-2">
            <span class="mr-auto text-caption text-muted max-sm:hidden"><span class="text-danger-ink">*</span> obrigatório</span>
            <?= component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'href' => site_url('os')]) ?>
            <?= component('button', ['label' => $editando ? 'Salvar alterações' : 'Criar OS', 'icon' => 'save', 'variant' => 'primary', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
        </div>
    </form>

    <?php if ($pode['cadastrar_cliente']) { ?>
        <?php $this->load->view('clientes/partes/cadastro-rapido') ?>
    <?php } ?>
</div>
