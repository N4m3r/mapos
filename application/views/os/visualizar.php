<?php
/**
 * Tela da OS (#2842), migrada para os componentes da v5.
 *
 * - Cabeçalho com o número, o status (pill-status) e o cliente. "Editar OS"
 *   é a ação principal, na topbar; faturar, impressões, termo de garantia,
 *   WhatsApp, e-mail, cobrança e excluir são secundárias.
 * - Abas por link (?aba=): resumo, produtos, serviços, anexos, anotações e
 *   histórico. Os trechos que mudam ficam em [data-os-parte] e vêm de
 *   views/os/partes/, que os endpoints renderizam de novo.
 * - O módulo os/tela envia os formulários [data-os-acao] sem recarregar a
 *   página (lib/http.js) e troca os trechos devolvidos pelo servidor.
 *
 * @var object      $os
 * @var string      $aba
 * @var array       $totais
 * @var array<string, bool> $pode
 * @var object|null $cobranca
 * @var array|null  $whatsapp
 * @var string|null $garantia_ate
 * @var bool        $controle_estoque
 *
 * Do fork (Os::dadosDoFork, todos opcionais): $timeline, $vinculoProjeto e afins,
 * $notaFiscal, $notaFiscalNfe, $notasFiscais, $boletosPorNota, $configNfe,
 * $aprovacaoSuportada, $aceiteSuportado, $acompanhamentoSuportado, $automacao,
 * $whatsappApiAtivo, $checkins e os dados da aba Atendimento.
 */
$idOs = (int) $os->idOs;
$fork = static fn (string $chave) => ! empty($pode[$chave]);
$statusNota = in_array($os->status, ['Finalizado', 'Faturado', 'Aprovado'], true);
$notaFiscal = $notaFiscal ?? null;
$notaFiscalNfe = $notaFiscalNfe ?? null;
$automacao = $automacao ?? null;
$whatsappApiAtivo = ! empty($whatsappApiAtivo);
$checkins = (array) ($checkins ?? []);
$fechada = (int) $os->faturado === 1 || $os->status === 'Faturado' || $os->status === 'Cancelado';
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$campos = static fn (array $itens) => array_filter($itens, static fn ($valor) => $valor !== null && $valor !== '');

$endereco = trim(implode(', ', array_filter([$os->rua ?? null, $os->numero ?? null, $os->complemento ?? null, $os->bairro ?? null])));
$cidadeUf = trim(implode('/', array_filter([$os->cidade ?? null, $os->estado ?? null])));
$endereco = trim(implode(' · ', array_filter([$endereco, $cidadeUf, ! empty($os->cep) ? 'CEP ' . $os->cep : null])));

$dados = $campos([
    'Cliente' => $pode['ver_cliente']
        ? component('link', ['label' => $os->nomeCliente, 'href' => site_url('clientes/visualizar/' . (int) $os->clientes_id)])
        : $os->nomeCliente,
    'Chamado' => $os->chamado_id ?? null,
    'Contato' => trim(implode(' · ', array_filter([$os->contato_cliente ?? null, $os->celular_cliente, $os->telefone_cliente]))),
    'E-mail do cliente' => $os->email ?? null,
    'Endereço' => $endereco,
    'Técnico responsável' => $os->nome,
    'Contato do técnico' => trim(implode(' · ', array_filter([$os->telefone_usuario ?? null, $os->email_usuario ?? null]))),
    'Entrada' => dataBr($os->dataInicial),
    'Previsão de entrega' => dataBr($os->dataFinal),
    'Garantia' => (int) $os->garantia > 0 ? (int) $os->garantia . ' dias' . ($garantia_ate ? ', até ' . dataBr($garantia_ate) : '') : null,
    'Termo de garantia' => $os->refGarantia ?? null,
]);

$texto = static fn ($valor) => trim(strip_tags((string) $valor)) !== '' ? osTextoExibicao($valor) : null;
$textos = [
    'Descrição do produto ou serviço' => $texto($os->descricaoProduto),
    'Defeito' => $texto($os->defeito),
    'Observações' => $texto($os->observacoes),
    'Laudo técnico' => $texto($os->laudoTecnico),
    'Termo de garantia' => ! empty($os->garantias_id) ? $texto($os->textoGarantia ?? null) : null,
];

?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('os/tela') ?> data-os-aba="<?= e($aba) ?>">
    <header class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-heading-xl text-text"><?= e('OS #' . $idOs) ?></h1>
                <?= component('pill-status', osStatusPillOs($os->status)) ?>
            </div>
            <p class="text-caption [overflow-wrap:anywhere] text-muted"><?= e($os->nomeCliente . ' · Técnico: ' . $os->nome) ?></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?php if ($pode['faturar']) { ?>
                <?= component('button', ['label' => 'Faturar', 'icon' => 'circle-dollar-sign', 'variant' => 'outline', 'attrs' => ['data-modal-abrir' => 'faturar-os']]) ?>
            <?php } ?>
            <?= component('button', ['label' => 'Imprimir', 'icon' => 'printer', 'variant' => 'ghost', 'href' => site_url('os/imprimir/' . $idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            <?= component('button', ['label' => 'Cupom 80mm', 'icon' => 'receipt', 'variant' => 'ghost', 'href' => site_url('os/imprimirTermica/' . $idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            <?php if ($os->garantias_id) { ?>
                <?= component('button', ['label' => 'Termo de garantia', 'icon' => 'file-text', 'variant' => 'ghost', 'href' => site_url('garantias/imprimirGarantiaOs/' . $idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            <?php } ?>
            <?php if ($whatsapp !== null && $whatsappApiAtivo) { ?>
                <?= component('button', ['label' => 'WhatsApp', 'icon' => 'message-circle', 'variant' => 'ghost', 'attrs' => ['data-os-whatsapp-api' => site_url('whatsapp/enviarOs/' . $idOs), 'data-rotulo-carregando' => 'Enviando…']]) ?>
            <?php } elseif ($whatsapp !== null) { ?>
                <?= component('button', [
                    'label' => 'WhatsApp',
                    'icon' => 'message-circle',
                    'variant' => 'ghost',
                    'href' => 'https://wa.me/' . $whatsapp['telefone'] . '?text=' . rawurlencode($whatsapp['texto']),
                    'attrs' => ['target' => '_blank', 'rel' => 'noopener'],
                ]) ?>
            <?php } ?>
            <form method="post" action="<?= e(site_url('os/enviar_email/' . $idOs)) ?>" class="inline">
                <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
                <?= component('button', ['label' => 'E-mail', 'icon' => 'mail', 'variant' => 'ghost', 'type' => 'submit']) ?>
            </form>
            <?php if ($pode['cobrar']) { ?>
                <?= component('button', ['label' => 'Gerar cobrança', 'icon' => 'banknote', 'variant' => 'ghost', 'attrs' => ['data-modal-abrir' => 'gerar-cobranca']]) ?>
            <?php } elseif ($cobranca !== null && $pode['ver_cobranca']) { ?>
                <?= component('button', ['label' => 'Ver cobrança', 'icon' => 'banknote', 'variant' => 'ghost', 'href' => site_url('cobrancas/visualizar/' . (int) $cobranca->idCobranca)]) ?>
            <?php } ?>
            <?php foreach ([['nfse', 'NFS-e', 'receipt', $notaFiscal], ['nfe', 'NF-e', 'package', $notaFiscalNfe]] as [$tipoNota, $rotuloNota, $iconeNota, $nota]) { ?>
                <?php if ($nota && $nota->status === 'autorizada') { ?>
                    <?= component('button', ['label' => $rotuloNota . ' nº ' . $nota->numero, 'icon' => $iconeNota, 'variant' => 'ghost', 'href' => site_url('nfe/danfe/' . (int) $nota->idNota), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
                <?php } elseif ($statusNota && $fork('emitir_nfe')) { ?>
                    <?= component('button', ['label' => 'Emitir ' . $rotuloNota, 'icon' => $iconeNota, 'variant' => 'outline', 'attrs' => ['data-modal-abrir' => 'emitir-nota', 'data-valor-os' => (string) $idOs, 'data-valor-tipo' => $tipoNota]]) ?>
                <?php } ?>
            <?php } ?>
            <?php if ($fork('ver_nfe') && $fork('gerar_boleto') && in_array($aba, ['resumo', 'notas'], true)) {
                foreach (array_filter([$notaFiscal, $notaFiscalNfe], static fn ($n) => $n && $n->status === 'autorizada') as $nota) {
                    $ativos = array_filter(($boletosPorNota ?? [])[$nota->idNota] ?? [], static fn ($b) => ! in_array($b->status, ['CANCELLED', 'cancelada'], true));
                    if ($ativos === []) {
                        $valores = boletoValoresNota($nota, $configNfe ?? null); ?>
                        <?= component('button', ['label' => 'Boleto ' . ($nota->tipo === 'nfe' ? 'NF-e' : 'NFS-e'), 'icon' => 'barcode', 'variant' => 'ghost', 'attrs' => [
                            'data-modal-abrir' => 'gerar-boleto',
                            'data-valor-nota' => (string) $nota->idNota,
                            'data-valor-bruto' => number_format($valores['bruto'], 2, '.', ''),
                            'data-valor-iss' => number_format($valores['iss'], 2, '.', ''),
                            'data-valor-liquido' => number_format($valores['liquido'], 2, '.', ''),
                        ]]) ?>
                    <?php }
                    }
            } ?>
            <?php if (! empty($aprovacaoSuportada) && $pode['ver_os']) { ?>
                <?= component('button', ['label' => 'Link de aprovação', 'icon' => 'shield-check', 'variant' => 'ghost', 'attrs' => ['data-modal-abrir' => 'link-aprovacao']]) ?>
            <?php } ?>
            <?php if (! empty($aceiteSuportado) && in_array($os->status, ['Finalizado', 'Faturado'], true) && $pode['ver_os']) { ?>
                <?= component('button', ['label' => 'Link de aceite', 'icon' => 'circle-check', 'variant' => 'ghost', 'attrs' => ['data-modal-abrir' => 'link-aceite']]) ?>
            <?php } ?>
            <?php if (! empty($acompanhamentoSuportado) && $pode['ver_os']) { ?>
                <?= component('button', ['label' => 'Acompanhamento', 'icon' => 'external-link', 'variant' => 'ghost', 'href' => site_url('os/acompanhamento/' . $idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            <?php } ?>
            <?php if ($automacao !== null) { ?>
                <?= component('button', [
                    'label' => 'Automação: ' . ($automacao['ativa'] ? 'ligada' : 'desligada'),
                    'icon' => 'settings',
                    'variant' => $automacao['ativa'] ? 'outline' : 'ghost',
                    'attrs' => [
                        'data-os-automacao' => site_url('os/toggleAutomacao'),
                        'data-id' => (string) $idOs,
                        'data-valor' => $automacao['ativa'] ? '0' : '1',
                        'title' => ($automacao['global'] ? 'Liga ou desliga a automação de aprovação só nesta OS' : 'Automação global desligada (Configurações > Automação)') . (empty($automacao['propria']) ? '. Valor atual herdado do cadastro do cliente.' : ''),
                        'aria-pressed' => $automacao['ativa'] ? 'true' : 'false',
                    ],
                ]) ?>
            <?php } ?>
            <?php if ($fork('duplicar')) { ?>
                <?= component('button', ['label' => 'Copiar OS', 'icon' => 'copy', 'variant' => 'ghost', 'attrs' => ['data-modal-abrir' => 'duplicar-os', 'data-valor-id' => (string) $idOs, 'data-valor-numero' => '#' . $idOs]]) ?>
            <?php } ?>
            <?php if ($checkins !== []) { ?>
                <?= component('button', ['label' => 'Relatório de atendimento', 'icon' => 'file-text', 'variant' => 'ghost', 'href' => site_url('checkin/imprimir/' . $idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            <?php } ?>
            <?php if ($pode['excluir']) { ?>
                <?= component('button', ['label' => 'Excluir', 'icon' => 'trash-2', 'variant' => 'ghost', 'class' => 'hover:text-danger-ink', 'attrs' => ['data-modal-abrir' => 'excluir-os']]) ?>
            <?php } ?>
        </div>
    </header>

    <?php if ($fechada && ! $pode['editar']) { ?>
        <?= component('alert', ['variant' => 'info', 'message' => 'Esta OS está ' . ($os->status === 'Cancelado' ? 'cancelada' : 'faturada') . ': produtos, serviços, anexos, anotações e desconto não podem mais ser alterados.']) ?>
    <?php } ?>

    <div data-os-parte="abas"><?php $this->load->view('os/partes/abas'); ?></div>

    <?php if ($aba === 'resumo') { ?>
        <?php $this->load->view('os/partes/timeline'); ?>
        <?php $this->load->view('os/partes/projeto-selo'); ?>
        <div data-os-parte="totais"><?php $this->load->view('os/partes/totais'); ?></div>

        <div class="grid gap-4 lg:grid-cols-3">
            <section class="<?= e($caixa) ?>" aria-labelledby="secao-dados">
                <h2 id="secao-dados" class="text-heading-sm text-text">Dados da OS</h2>
                <dl class="mt-3 flex flex-col gap-3">
                    <?php foreach ($dados as $rotulo => $valor) { ?>
                        <div>
                            <dt class="text-caption text-muted"><?= e($rotulo) ?></dt>
                            <dd class="text-body-md [overflow-wrap:anywhere] text-text"><?= componenteConteudo($valor) ?></dd>
                        </div>
                    <?php } ?>
                </dl>
            </section>
            <section class="<?= e($caixa) ?> lg:col-span-2" aria-labelledby="secao-equipamento">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="secao-equipamento" class="text-heading-sm text-text">Equipamento e serviço</h2>
                    <?php if ($pode['editar']) { ?>
                        <?= component('button', ['label' => 'Editar', 'icon' => 'pencil', 'variant' => 'outline', 'href' => site_url('os/editar/' . $idOs)]) ?>
                    <?php } ?>
                </div>
                <dl class="mt-3 grid gap-4 sm:grid-cols-2">
                    <?php foreach ($textos as $rotulo => $valor) { ?>
                        <div>
                            <dt class="text-caption text-muted"><?= e($rotulo) ?></dt>
                            <dd class="text-body-md [overflow-wrap:anywhere] <?= $valor === null ? 'text-muted' : 'text-text' ?>"><?= $valor === null ? 'Não informado' : componenteConteudo($valor) ?></dd>
                        </div>
                    <?php } ?>
                </dl>
            </section>
        </div>

        <?php $this->load->view('os/partes/aprovacao-info'); ?>
        <div data-os-parte="desconto"><?php $this->load->view('os/partes/desconto'); ?></div>
        <div data-os-parte="pix"><?php $this->load->view('os/partes/pix'); ?></div>
    <?php } elseif ($aba === 'produtos' || $aba === 'servicos') { ?>
        <?php $produto = $aba === 'produtos'; ?>
        <?php if ($pode['editar']) { ?>
            <section class="<?= e($caixa) ?>" aria-labelledby="secao-adicionar-item">
                <h2 id="secao-adicionar-item" class="text-heading-sm text-text"><?= e($produto ? 'Adicionar produto' : 'Adicionar serviço') ?></h2>
                <form method="post" action="<?= e(site_url($produto ? 'os/adicionarProduto' : 'os/adicionarServico')) ?>" novalidate
                      class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_7rem_9rem_auto] lg:items-start"
                      data-os-acao="<?= e($produto ? 'produto' : 'servico') ?>" data-os-limpar>
                    <input type="hidden" name="idOs" value="<?= e($idOs) ?>">
                    <div class="relative sm:col-span-2 lg:col-span-1"<?= componenteAtributos([
                        'data-autocomplete' => site_url($produto ? 'os/autoCompleteProduto' : 'os/autoCompleteServico'),
                        'data-autocomplete-alvo' => 'item-id',
                        'data-os-preco' => 'item-preco',
                        'data-os-estoque' => $produto && $controle_estoque ? 'item-estoque' : null,
                    ]) ?>>
                        <?= component('input', [
                            'name' => $produto ? 'produto' : 'servico',
                            'id' => 'item-nome',
                            'label' => $produto ? 'Produto' : 'Serviço',
                            'required' => true,
                            'autocomplete' => 'off',
                            'placeholder' => $produto ? 'Descrição ou código de barras' : 'Nome do serviço',
                            'help' => $produto && $controle_estoque ? 'O produto sai do estoque ao ser adicionado.' : null,
                            'attrs' => [
                                'data-msg-vazio' => $produto ? 'Escolha o produto.' : 'Escolha o serviço.',
                                'data-msg-invalido' => $produto ? 'Escolha um produto da lista.' : 'Escolha um serviço da lista.',
                            ],
                        ]) ?>
                        <input type="hidden" id="item-id" name="<?= e($produto ? 'idProduto' : 'idServico') ?>" value="">
                        <p id="item-estoque" class="mt-1 text-caption text-muted" aria-live="polite"></p>
                    </div>
                    <?= component('input', [
                        'name' => 'quantidade',
                        'id' => 'item-quantidade',
                        'label' => 'Quantidade',
                        'type' => 'number',
                        'value' => '1',
                        'required' => true,
                        'attrs' => array_filter([
                            'min' => $produto ? '1' : '0.01',
                            'step' => $produto ? '1' : '0.01',
                            'inputmode' => $produto ? 'numeric' : 'decimal',
                            'data-msg-vazio' => 'Informe a quantidade.',
                            'data-msg-invalido' => $produto ? 'Informe um número inteiro maior que zero.' : 'Informe uma quantidade maior que zero.',
                        ]),
                    ]) ?>
                    <?= component('input', [
                        'name' => 'preco',
                        'id' => 'item-preco',
                        'label' => 'Preço (R$)',
                        'required' => true,
                        'placeholder' => '0,00',
                        'help' => 'Sugerido pelo cadastro; pode ser alterado.',
                        'attrs' => [
                            'inputmode' => 'numeric',
                            'data-mascara' => 'dinheiro',
                            'data-msg-vazio' => 'Informe o preço.',
                        ],
                    ]) ?>
                    <div class="lg:pt-7">
                        <?= component('button', ['label' => 'Adicionar', 'icon' => 'plus', 'variant' => 'outline', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Adicionando…']]) ?>
                    </div>
                    <?php $this->load->view('os/partes/desconto-item-campos'); ?>
                </form>
            </section>
        <?php } ?>
        <?php if ($produto && $pode['editar'] && ($pode['valores'] ?? true) && $produtos !== []) { ?>
            <div>
                <?= component('button', ['label' => 'Zerar valor dos produtos', 'icon' => 'x', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'zerar-produtos']]) ?>
            </div>
        <?php } ?>
        <div data-os-parte="<?= e($aba) ?>"><?php $this->load->view('os/partes/' . $aba); ?></div>
    <?php } elseif ($aba === 'anexos') { ?>
        <?php if ($pode['editar']) { ?>
            <section class="<?= e($caixa) ?>" aria-labelledby="secao-anexar">
                <h2 id="secao-anexar" class="text-heading-sm text-text">Anexar arquivos</h2>
                <form method="post" action="<?= e(site_url('os/anexar')) ?>" enctype="multipart/form-data" novalidate
                      class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-start" data-os-acao="anexo" data-os-limpar>
                    <input type="hidden" name="idOs" value="<?= e($idOs) ?>">
                    <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                        <label for="anexo-arquivos" class="text-label-md text-text">Arquivos <span class="text-danger-ink" aria-hidden="true">*</span></label>
                        <input type="file" id="anexo-arquivos" name="userfile[]" multiple required
                               accept=".jpg,.jpeg,.png,.gif,.pdf,.cdr,.docx,.txt"
                               aria-describedby="anexo-arquivos-ajuda"
                               data-msg-vazio="Escolha ao menos um arquivo."
                               class="block w-full rounded-sm border border-input bg-field px-3 py-2 text-body-md text-text file:mr-3 file:rounded-sm file:border-0 file:bg-surface-subtle file:px-3 file:py-1 file:text-label-md file:text-text focus:outline-3 focus:outline-offset-0 focus:outline-ring">
                        <p id="anexo-arquivos-ajuda" class="text-caption text-muted">Imagens (JPG, PNG, GIF), PDF, DOCX, CDR ou TXT. Pode escolher vários de uma vez.</p>
                    </div>
                    <div class="sm:pt-7">
                        <?= component('button', ['label' => 'Enviar', 'icon' => 'upload', 'variant' => 'outline', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Enviando…']]) ?>
                    </div>
                </form>
            </section>
        <?php } ?>
        <div data-os-parte="anexos"><?php $this->load->view('os/partes/anexos'); ?></div>
    <?php } elseif ($aba === 'anotacoes') { ?>
        <?php if ($pode['editar']) { ?>
            <section class="<?= e($caixa) ?>" aria-labelledby="secao-anotar">
                <h2 id="secao-anotar" class="text-heading-sm text-text">Nova anotação</h2>
                <form method="post" action="<?= e(site_url('os/adicionarAnotacao')) ?>" novalidate class="mt-4 flex flex-col gap-3" data-os-acao="anotacao" data-os-limpar>
                    <input type="hidden" name="idOs" value="<?= e($idOs) ?>">
                    <?= component('textarea', [
                        'name' => 'anotacao',
                        'id' => 'anotacao-texto',
                        'label' => 'Anotação',
                        'rows' => 3,
                        'required' => true,
                        'help' => 'Interna: o cliente não vê. Fica registrada com o seu nome e a data.',
                        'attrs' => ['maxlength' => '200', 'data-msg-vazio' => 'Escreva a anotação.'],
                    ]) ?>
                    <div>
                        <?= component('button', ['label' => 'Adicionar anotação', 'icon' => 'plus', 'variant' => 'outline', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
                    </div>
                </form>
            </section>
        <?php } ?>
        <div data-os-parte="anotacoes"><?php $this->load->view('os/partes/anotacoes'); ?></div>
    <?php } elseif ($aba === 'atendimento' && $fork('atendimento')) { ?>
        <?php $this->load->view('os/partes/atendimento'); ?>
    <?php } elseif ($aba === 'notas' && $fork('ver_nfe')) { ?>
        <?php $this->load->view('os/partes/notas-fiscais'); ?>
    <?php } else { ?>
        <section class="<?= e($caixa) ?>" aria-labelledby="secao-historico">
            <h2 id="secao-historico" class="text-heading-sm text-text">Histórico de status</h2>
            <div class="mt-4" data-os-parte="historico"><?php $this->load->view('os/partes/historico'); ?></div>
        </section>
    <?php } ?>
</div>

<?php
// Exclusões: um modal-confirm por tipo, preenchido pelo botão da linha
// (data-valor-id, data-valor-nome), e um formulário oculto que o módulo
// os/tela envia sem recarregar.
$exclusoes = [];
if ($pode['editar']) {
    $exclusoes = [
        'produto' => ['os/excluirProduto', 'Excluir produto?', ' sai da OS.' . ($controle_estoque ? ' A quantidade volta ao estoque.' : '') . ' O desconto da OS, se houver, é removido.'],
        'servico' => ['os/excluirServico', 'Excluir serviço?', ' sai da OS. O desconto da OS, se houver, é removido.'],
        'anexo' => ['os/excluirAnexo', 'Excluir anexo?', ' será apagado do servidor. Essa ação não pode ser desfeita.'],
        'anotacao' => ['os/excluirAnotacao', 'Excluir anotação?', ' será removida da OS. Essa ação não pode ser desfeita.'],
    ];
}
foreach ($exclusoes as $tipo => [$rota, $titulo, $consequencia]) { ?>
    <form id="<?= e('form-excluir-' . $tipo) ?>" method="post" action="<?= e(site_url($rota)) ?>" hidden data-os-acao="<?= e($tipo) ?>">
        <input type="hidden" name="idOs" value="<?= e($idOs) ?>">
        <input type="hidden" name="idItem" value="" data-modal-de="<?= e('excluir-' . $tipo) ?>" data-modal-valor="id">
    </form>
    <?= component('modal-confirm', [
        'id' => 'excluir-' . $tipo,
        'title' => $titulo,
        // Marcação estática; o nome entra por textContent (modules/componentes/modal.js).
        'message' => [new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'), $consequencia],
        'confirm_label' => 'Excluir',
        'confirm_attrs' => ['form' => 'form-excluir-' . $tipo],
    ]) ?>
<?php } ?>

<?php if ($pode['editar'] && ($aba === 'produtos' || $aba === 'servicos')) {
    $this->load->view('os/partes/desconto-item-modal', [
        'tipo' => $aba === 'produtos' ? 'produto' : 'servico',
        'rota' => $aba === 'produtos' ? 'os/descontoProduto' : 'os/descontoServico',
        'campoRegistro' => 'idOs',
        'idRegistro' => $idOs,
        'rotuloRegistro' => 'OS',
    ]);
} ?>

<?php if ($pode['excluir']) { ?>
    <form id="form-excluir-os" method="post" action="<?= e(site_url('os/excluir')) ?>" hidden>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="id" value="<?= e($idOs) ?>">
    </form>
    <?= component('modal-confirm', [
        'id' => 'excluir-os',
        'title' => 'Excluir OS #' . $idOs . '?',
        'message' => 'Produtos, serviços, anexos (inclusive os arquivos), anotações e o histórico da OS serão removidos.' . ((int) $os->faturado === 1 ? ' O lançamento da fatura também sai do financeiro.' : '') . ' Essa ação não pode ser desfeita.',
        'confirm_label' => 'Excluir OS',
        'confirm_attrs' => ['form' => 'form-excluir-os'],
    ]) ?>
<?php } ?>

<?php if ($pode['faturar']) { ?>
    <form id="form-faturar" method="post" action="<?= e(site_url('os/faturar')) ?>" novalidate hidden data-os-acao="faturar">
        <input type="hidden" name="idOs" value="<?= e($idOs) ?>">
    </form>
    <?= component('modal', [
        'id' => 'faturar-os',
        'title' => 'Faturar OS #' . $idOs,
        'body' => [
            component('alert', [
                'variant' => $totais['total'] > 0 ? 'info' : 'warning',
                'message' => $totais['total'] > 0
                    ? 'Será lançada uma receita de ' . dinheiro($totais['total']) . ($totais['desconto'] > 0 ? ' (' . dinheiro($totais['bruto']) . ' menos ' . dinheiro($totais['desconto']) . ' de desconto)' : '') . ' para ' . $os->nomeCliente . '. A OS passa a Faturado e não pode mais ser alterada.'
                    : 'Adicione produtos ou serviços antes de faturar.',
            ]),
            new HtmlSeguro('<div class="mt-4 grid gap-4 sm:grid-cols-2">'),
            new HtmlSeguro('<div class="sm:col-span-2">'),
            component('input', ['name' => 'descricao', 'id' => 'fatura-descricao', 'label' => 'Descrição', 'value' => 'Fatura de OS Nº: ' . $idOs, 'required' => true, 'attrs' => ['form' => 'form-faturar', 'maxlength' => '255', 'data-msg-vazio' => 'Informe a descrição do lançamento.']]),
            new HtmlSeguro('</div>'),
            component('input', ['name' => 'vencimento', 'id' => 'fatura-vencimento', 'label' => 'Vencimento', 'type' => 'date', 'value' => date('Y-m-d'), 'required' => true, 'attrs' => ['form' => 'form-faturar', 'data-msg-vazio' => 'Informe o vencimento.']]),
            component('select', ['name' => 'formaPgto', 'id' => 'fatura-forma', 'label' => 'Forma de pagamento', 'options' => array_combine(OS_FORMAS_PAGAMENTO, OS_FORMAS_PAGAMENTO), 'placeholder' => 'Escolha', 'required' => true, 'attrs' => ['form' => 'form-faturar', 'data-msg-vazio' => 'Escolha a forma de pagamento.']]),
            component('checkbox', ['name' => 'recebido', 'id' => 'fatura-recebido', 'label' => 'Já foi recebido', 'help' => 'Marca o lançamento como pago.', 'attrs' => ['form' => 'form-faturar', 'data-os-recebido' => 'fatura-recebimento']]),
            component('input', ['name' => 'recebimento', 'id' => 'fatura-recebimento', 'label' => 'Data do recebimento', 'type' => 'date', 'value' => date('Y-m-d'), 'disabled' => true, 'help' => 'Habilitada ao marcar "Já foi recebido".', 'attrs' => ['form' => 'form-faturar', 'data-msg-vazio' => 'Informe a data do recebimento.']]),
            new HtmlSeguro('<div class="sm:col-span-2">'),
            component('textarea', ['name' => 'observacoes', 'id' => 'fatura-observacoes', 'label' => 'Observações', 'rows' => 2, 'attrs' => ['form' => 'form-faturar']]),
            new HtmlSeguro('</div></div>'),
        ],
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Faturar', 'icon' => 'circle-dollar-sign', 'type' => 'submit', 'disabled' => $totais['total'] <= 0, 'attrs' => ['form' => 'form-faturar', 'data-rotulo-carregando' => 'Faturando…']]),
        ],
    ]) ?>
<?php } ?>

<?php if ($pode['cobrar']) { ?>
    <?php $this->load->view('cobrancas/partes/modal-gerar', ['id' => $idOs, 'tipo' => 'os']); ?>
<?php } ?>

<?php if ($pode['editar'] && ($aba === 'produtos' || $aba === 'servicos')) {
    $this->load->view('os/partes/editar-item-modal', ['tipo' => $aba === 'produtos' ? 'produto' : 'servico', 'idRegistro' => $idOs]);
} ?>

<?php if ($pode['editar'] && $aba === 'produtos' && ($pode['valores'] ?? true)) { ?>
    <form id="form-zerar-produtos" method="post" action="<?= e(site_url('os/zerarProdutos')) ?>" hidden data-os-acao="zerar-produtos">
        <input type="hidden" name="idOs" value="<?= e($idOs) ?>">
    </form>
    <?= component('modal-confirm', [
        'id' => 'zerar-produtos',
        'title' => 'Zerar o valor dos produtos?',
        'message' => 'O preço e o subtotal de todos os produtos da OS ficam em R$ 0,00 (a quantidade e o estoque não mudam). O desconto da OS, se houver, é removido.',
        'confirm_label' => 'Zerar valores',
        'icon' => 'x',
        'confirm_attrs' => ['form' => 'form-zerar-produtos'],
    ]) ?>
<?php } ?>

<div <?= js_module('os/fork') ?>>
    <?php $this->load->view('os/partes/modais-link'); ?>
    <?php if ($fork('duplicar')) { ?>
        <form id="form-duplicar-os" method="post" action="<?= e(site_url('os/duplicar')) ?>" novalidate hidden>
            <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
            <input type="hidden" name="idOs" value="" data-modal-de="duplicar-os" data-modal-valor="id">
        </form>
        <?= component('modal', [
            'id' => 'duplicar-os',
            'title' => 'Copiar OS para outro cliente ou CNPJ',
            'body' => [
                new HtmlSeguro('<p class="text-body-md text-text">A OS <strong class="font-semibold" data-modal-valor="numero"></strong> é copiada com os itens como rascunho, sem estoque. Escolha o cliente de destino.</p>'),
                new HtmlSeguro('<div class="relative mt-4" data-autocomplete="' . e(site_url('os/autoCompleteCliente')) . '" data-autocomplete-alvo="duplicar-cliente-id">'),
                component('input', ['name' => 'cliente', 'id' => 'duplicar-cliente', 'label' => 'Cliente de destino', 'required' => true, 'autocomplete' => 'off', 'placeholder' => 'Nome, documento ou telefone', 'attrs' => ['data-msg-vazio' => 'Escolha o cliente.']]),
                new HtmlSeguro('<input type="hidden" id="duplicar-cliente-id" name="clientes_id" value="" form="form-duplicar-os"></div>'),
            ],
            'footer' => [
                component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
                component('button', ['label' => 'Copiar OS', 'icon' => 'copy', 'type' => 'submit', 'attrs' => ['form' => 'form-duplicar-os']]),
            ],
        ]) ?>
    <?php } ?>
</div>

<div <?= js_module('os/fiscal') ?>>
    <?php $this->load->view('os/partes/modais-fiscal'); ?>
</div>
