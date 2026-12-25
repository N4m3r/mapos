<?php
$this->load->view('tecnico/_topo', [
    'titulo'       => 'OS #' . sprintf('%04d', $os->idOs),
        'voltar_url'   => site_url('tecnico/os'),
]);

// Telefone do cliente
$fone = !empty($cliente->celular) ? $cliente->celular : (!empty($cliente->telefone) ? $cliente->telefone : '');
$foneTel = preg_replace('/[^\d+]/', '', $fone);
$wa = preg_replace('/\D/', '', $fone);
if ($wa !== '' && strlen($wa) <= 11) {
    $wa = '55' . $wa;
}

// Endereco para navegacao
$endParts = array_filter([
    isset($cliente->rua) ? $cliente->rua : '',
    isset($cliente->numero) ? $cliente->numero : '',
    isset($cliente->bairro) ? $cliente->bairro : '',
    isset($cliente->cidade) ? $cliente->cidade : '',
    isset($cliente->estado) ? $cliente->estado : '',
]);
$enderecoStr = trim(implode(', ', $endParts));
$mapUrl  = $enderecoStr !== '' ? 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($enderecoStr) : '';
$wazeUrl = $enderecoStr !== '' ? 'https://waze.com/ul?q=' . rawurlencode($enderecoStr) . '&navigate=yes' : '';

$documentoCliente = isset($cliente->documento) ? $cliente->documento : (isset($cliente->cpf) ? $cliente->cpf : '');

// Estado da OS (usado no cabecalho, no assistente e na barra de acao)
require_once APPPATH . 'helpers/atendimento_regras_helper.php';

$nr_pendente = isset($nao_realizada_pendente) ? $nao_realizada_pendente : null;
$os_concluida = in_array($os->status, ['Finalizado', 'Faturado', 'Cancelado'], true);
$os_reaberta = AtendimentoRegras::statusReabreAtendimento($os->status ?? null);
$tem_assinatura = !empty($assinaturas);
// A assinatura de um atendimento anterior nao encerra a OS reaberta pelo
// administrativo: ela fica no historico e o novo atendimento coleta as suas.
$assinatura_bloqueia_inicio = AtendimentoRegras::assinaturaBloqueiaInicio($os->status ?? null, $tem_assinatura);
$atendimento_encerrado = $os_concluida || (!$checkin_ativo && $assinatura_bloqueia_inicio);

// Status em palavras simples
if ($nr_pendente) {
    $statusTxt = 'Não deu para fazer';
    $statusCls = 'danger';
} elseif ($atendimento_encerrado) {
    $statusTxt = $os->status === 'Cancelado' ? 'Cancelada' : 'Concluída';
    $statusCls = 'success';
} elseif ($checkin_ativo || $os->status === 'Em Andamento') {
    $statusTxt = 'Em atendimento';
    $statusCls = 'progress';
} elseif ($os->status === 'Aguardando Peças') {
    $statusTxt = 'Aguardando peças';
    $statusCls = 'warning';
} elseif ($os_reaberta) {
    // OS que voltou ao tecnico depois de finalizada: e atendimento novo, nao
    // um agendamento qualquer — o rotulo deixa isso explicito na tela.
    $statusTxt = 'Reaberta pelo escritório';
    $statusCls = 'info';
} else {
    $statusTxt = 'Agendada';
    $statusCls = 'info';
}

// Tipo de servico (campo opcional, criado em outra tarefa)
$tipoServico = isset($os->tipo_servico) && !is_numeric($os->tipo_servico) ? trim((string) $os->tipo_servico) : '';

// Descricao / defeito em texto simples
$limpar = function ($txt) {
    return trim(strip_tags(html_entity_decode((string) $txt, ENT_QUOTES, 'UTF-8')));
};
$descricaoTxt = $limpar($os->descricaoProduto);
$defeitoTxt = $limpar($os->defeito);
$servicos_previstos = isset($servicos_previstos) ? $servicos_previstos : [];
$produtos_previstos = isset($produtos_previstos) ? $produtos_previstos : [];
$historico_cliente = isset($historico_cliente) ? $historico_cliente : [];
$fmtQtd = function ($q) {
    $f = (float) $q;
    return $f == (int) $f ? (string) (int) $f : rtrim(rtrim(number_format($f, 2, ',', ''), '0'), ',');
};
$statusSimples = function ($st) {
    $m = ['Aberto' => 'Agendada', 'Em Andamento' => 'Em atendimento', 'Finalizado' => 'Concluída', 'Faturado' => 'Concluída', 'Cancelado' => 'Cancelada', 'Orçamento' => 'Orçamento', 'Aguardando Peças' => 'Aguardando peças'];
    return isset($m[$st]) ? $m[$st] : $st;
};
?>
<?php
if ($tipoServico !== '') {
    $this->load->helper('tipo_servico');
    if (function_exists('tipo_servico_valido') && tipo_servico_valido($tipoServico)) {
        $tipoServico = tipo_servico_rotulo($tipoServico);
    }
}
$cartao = 'rounded-xl border border-border bg-surface p-4 shadow-elev-1';
$h3 = 'border-b-2 border-border pb-2 text-base font-bold text-text';
$h4 = 'mt-3 text-label-md text-text';
$linha = 'flex items-baseline justify-between gap-3 border-b border-border py-2 text-body-md last:border-b-0';
$podeAtender = empty($somente_leitura);

$assistente_ativo = $podeAtender
    && ! $nr_pendente
    && ! $atendimento_encerrado
    && ($checkin_ativo || AtendimentoRegras::statusPermiteIniciarAtendimento($os->status ?? null))
    && (! empty($permissao_checkin) || $checkin_ativo);
$mostrar_nao_realizado = ! empty($permissao_nao_realizado) && empty($nr_pendente) && ! $os_concluida;
$status_permite_iniciar = AtendimentoRegras::statusPermiteIniciarAtendimento($os->status ?? null);
$pode_iniciar = $permissao_checkin && $status_permite_iniciar && ! $assinatura_bloqueia_inicio;
$permissao_fotos = $permissao_fotos ?? false;
$tem_acao_barra = ($pode_iniciar && ! $checkin_ativo) || ($mostrar_nao_realizado && ! $checkin_ativo) || ($permissao_fotos && $checkin_ativo) || ($permissao_checkout && $checkin_ativo);

$dados = [
    'osId' => (int) $os->idOs,
    'atendimento' => $podeAtender,
    'somenteLeitura' => ! $podeAtender,
    'assistente' => $assistente_ativo,
    'nomeCliente' => (string) $cliente->nomeCliente,
    'documentoCliente' => (string) $documentoCliente,
    'assistenteCfg' => [
        'osId' => (int) $os->idOs,
        'chegou' => (bool) $checkin_ativo,
        'antes' => count($fotos_etapa['entrada'] ?? []),
        'depois' => count($fotos_etapa['saida'] ?? []),
        'permFotos' => ! empty($permissao_fotos),
        'permCheckin' => ! empty($permissao_checkin),
        'permCheckout' => ! empty($permissao_checkout),
        'naoRealizado' => $mostrar_nao_realizado,
    ],
];
?>
<div class="flex flex-col gap-4" <?= js_module('tecnico/os') ?>>
    <?= page_data('tec-os-dados', $dados) ?>

    <?php if (! $podeAtender) { ?>
        <?= component('alert', ['variant' => 'info', 'title' => 'Visualização pelo projeto', 'message' => 'Esta OS está vinculada a um projeto seu. Você pode consultar os detalhes, mas o atendimento é feito pelo técnico responsável pela OS.']) ?>
    <?php } ?>

    <section class="<?= e($cartao) ?> flex flex-col gap-2" aria-label="Cliente e endereço">
        <div class="flex flex-wrap items-center gap-2">
            <?= component('pill-status', ['label' => $statusTxt, 'variant' => $statusCls]) ?>
            <?php if ($tipoServico !== '') { ?><?= component('badge', ['label' => $tipoServico]) ?><?php } ?>
            <?php if (! empty($os->nao_programada)) { ?><?= component('badge', ['label' => 'Não programada']) ?><?php } ?>
        </div>
        <h2 class="inline-flex items-center gap-2 font-display text-heading-md text-text"><?= icon('user', ['class' => 'size-5']) ?><?= e($cliente->nomeCliente) ?></h2>
        <p class="flex items-start gap-2 text-body-md text-muted"><?= icon('map-pin', ['class' => 'mt-0.5 size-5']) ?><span><?= e($enderecoStr !== '' ? $enderecoStr : 'Endereço não informado') ?></span></p>
        <?php if ($fone) { ?><p class="flex items-center gap-2 text-body-md text-muted"><?= icon('phone', ['class' => 'size-5']) ?><?= e($fone) ?></p><?php } ?>
        <div class="grid grid-cols-2 gap-2 pt-1">
            <?php if ($mapUrl) { ?>
                <?= component('button', ['label' => 'Ir até lá (Google Maps)', 'icon' => 'navigation', 'variant' => 'blue', 'size' => 'xl', 'block' => true, 'href' => $mapUrl, 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
                <?= component('button', ['label' => 'Ir até lá (Waze)', 'icon' => 'navigation', 'variant' => 'blue', 'size' => 'xl', 'block' => true, 'href' => $wazeUrl, 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            <?php } ?>
            <?php if ($foneTel) { ?>
                <?= component('button', ['label' => 'Ligar', 'icon' => 'phone', 'variant' => 'success', 'size' => 'xl', 'block' => true, 'href' => 'tel:' . $foneTel]) ?>
                <?php if ($wa) { ?><?= component('button', ['label' => 'WhatsApp', 'icon' => 'message-circle', 'variant' => 'success', 'size' => 'xl', 'block' => true, 'href' => 'https://wa.me/' . $wa, 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?><?php } ?>
            <?php } ?>
        </div>
    </section>

    <?php if ($nr_pendente) { ?>
        <section class="<?= e($cartao) ?> border-l-4 border-l-danger">
            <h3 class="<?= e($h3) ?> text-danger-ink">Não deu para fazer o serviço</h3>
            <dl class="mt-2">
                <?php if (! empty($nr_pendente->motivo_texto)) { ?><div class="<?= e($linha) ?>"><dt class="text-muted">Motivo</dt><dd><?= e($nr_pendente->motivo_texto) ?></dd></div><?php } ?>
                <?php if (! empty($nr_pendente->observacao)) { ?><div class="<?= e($linha) ?>"><dt class="text-muted">Observação</dt><dd class="whitespace-pre-line"><?= e($nr_pendente->observacao) ?></dd></div><?php } ?>
                <div class="<?= e($linha) ?>"><dt class="text-muted">Registrado</dt><dd><?= e(! empty($nr_pendente->data_registro) ? date('d/m/Y H:i', strtotime($nr_pendente->data_registro)) : '--') ?></dd></div>
            </dl>
            <div class="mt-3 flex flex-wrap gap-2">
                <?= component('button', ['label' => 'Reagendar', 'icon' => 'history', 'attrs' => ['data-reagendar' => (int) $nr_pendente->idOcorrencia]]) ?>
                <?= component('button', ['label' => 'Reabrir para refazer', 'icon' => 'pencil', 'variant' => 'outline', 'attrs' => ['data-reabrir' => (int) $nr_pendente->idOcorrencia]]) ?>
            </div>
        </section>
    <?php } ?>

    <section class="<?= e($cartao) ?>" aria-labelledby="tec-visita-t">
        <h3 id="tec-visita-t" class="<?= e($h3) ?>">O que fazer nesta visita</h3>
        <?php if ($defeitoTxt !== '') { ?><h4 class="<?= e($h4) ?>">Problema informado</h4><p class="text-body-md whitespace-pre-line"><?= e($defeitoTxt) ?></p><?php } ?>
        <?php if ($descricaoTxt !== '') { ?><h4 class="<?= e($h4) ?>">Detalhes do serviço</h4><p class="text-body-md whitespace-pre-line"><?= e($descricaoTxt) ?></p><?php } ?>
        <?php if ($defeitoTxt === '' && $descricaoTxt === '') { ?><p class="mt-2 text-body-md text-muted">Nenhuma descrição informada. Fale com o escritório se precisar.</p><?php } ?>
        <?php foreach ([['Serviços previstos', $servicos_previstos, 'wrench'], ['Materiais previstos', $produtos_previstos, 'package']] as [$rotulo, $lista, $icone]) { ?>
            <?php if (! empty($lista)) { ?>
                <h4 class="<?= e($h4) ?>"><?= e($rotulo) ?></h4>
                <ul class="mt-1 flex flex-col gap-1">
                    <?php foreach ($lista as $it) { ?>
                        <li class="flex items-center gap-2 text-body-md"><?= icon($icone, ['class' => 'size-4 text-muted']) ?><span class="flex-1"><?= e($it['nome']) ?></span><b class="font-semibold">x<?= e($fmtQtd($it['quantidade'])) ?></b></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        <?php } ?>
    </section>

    <?php if ($atendimento_encerrado && $podeAtender) { ?>
        <?= component('alert', ['variant' => 'success', 'message' => 'Atendimento concluído. Bom trabalho!']) ?>
    <?php } ?>
    <?php if ($assistente_ativo) { ?>
        <section id="tec-assistente" class="<?= e($cartao) ?> flex flex-col gap-3" aria-label="Passo a passo do atendimento">
            <noscript><p>Ative o JavaScript para usar o passo a passo.</p></noscript>
        </section>
    <?php } ?>

    <?php if (! empty($historico_cliente)) { ?>
        <section class="<?= e($cartao) ?>" aria-labelledby="tec-hist-t">
            <h3 id="tec-hist-t" class="<?= e($h3) ?>">Histórico deste cliente</h3>
            <ul class="mt-2 flex flex-col">
                <?php foreach ($historico_cliente as $h) {
                    $dh = trim(strip_tags((string) $h->defeito)); ?>
                    <li class="border-b border-border py-2 text-body-md last:border-b-0">
                        <b>OS #<?= e(sprintf('%04d', $h->idOs)) ?></b> &middot; <?= e(dataBr($h->dataInicial) ?: '--') ?> &middot; <?= e($statusSimples($h->status)) ?>
                        <?php if ($dh !== '') { ?><span class="block text-caption text-muted"><?= e(mb_strlen($dh) > 90 ? mb_substr($dh, 0, 90) . '…' : $dh) ?></span><?php } ?>
                    </li>
                <?php } ?>
            </ul>
        </section>
    <?php } ?>

    <section class="<?= e($cartao) ?>">
        <h3 class="<?= e($h3) ?>">Dados da OS</h3>
        <dl class="mt-2">
            <div class="<?= e($linha) ?>"><dt class="text-muted">Número</dt><dd>#<?= e(sprintf('%04d', $os->idOs)) ?></dd></div>
            <?php if (! empty($os->chamado_id)) { ?><div class="<?= e($linha) ?>"><dt class="text-muted">Chamado</dt><dd><?= e($os->chamado_id) ?></dd></div><?php } ?>
            <div class="<?= e($linha) ?>"><dt class="text-muted">Data</dt><dd><?= e(dataBr($os->dataInicial) ?: '--') ?></dd></div>
            <div class="<?= e($linha) ?>"><dt class="text-muted">Garantia</dt><dd><?= e(formatar_garantia($os->garantia, 'N/A')) ?></dd></div>
            <?php if ($checkin_ativo) { ?><div class="<?= e($linha) ?>"><dt class="text-muted">Chegada</dt><dd><?= e(date('d/m/Y \à\s H:i', strtotime($checkin_ativo->data_entrada))) ?></dd></div><?php } ?>
        </dl>
    </section>

    <?php $this->load->view('tecnico/_projeto_selo', ['vinculo_projeto' => $vinculo_projeto ?? null, 'pode_ver_projeto' => $pode_ver_projeto ?? false]); ?>

    <?php if (! empty($fotos)) { ?>
        <section class="<?= e($cartao) ?>">
            <h3 class="<?= e($h3) ?>">Fotos já enviadas</h3>
            <?php foreach (['entrada' => 'antes', 'durante' => 'durante o serviço', 'saida' => 'depois'] as $et => $rotuloEtapa) { ?>
                <?php if (empty($fotos_etapa[$et])) {
                    continue;
                } ?>
                <h4 class="<?= e($h4) ?>">Fotos de <?= e($rotuloEtapa) ?></h4>
                <div class="mt-2 grid grid-cols-[repeat(auto-fill,minmax(96px,1fr))] gap-2">
                    <?php foreach ($fotos_etapa[$et] as $foto) {
                        $imgUrl = ! empty($foto->imagem_base64) ? base_url('index.php/checkin/verFotoDB/' . $foto->idFoto) : $foto->url; ?>
                        <figure class="overflow-hidden rounded-md border border-border">
                            <button type="button" class="block w-full focus-visible:outline-3 focus-visible:outline-ring" data-foto-visor="<?= e($imgUrl) ?>" aria-label="Ampliar foto <?= e($rotuloEtapa) ?>"><img src="<?= e($imgUrl) ?>" alt="Foto <?= e($rotuloEtapa) ?>" class="block h-24 w-full object-cover" loading="lazy"></button>
                            <?php if (! empty($foto->descricao)) { ?><figcaption class="p-1 text-caption text-muted"><?= e($foto->descricao) ?></figcaption><?php } ?>
                        </figure>
                    <?php } ?>
                </div>
            <?php } ?>
        </section>
    <?php } ?>

    <?php
    // "cliente_aceite" e "solicitante" são a MESMA assinatura (quem solicita o serviço): mostra uma só, "Solicitante".
    $assinaturas_exibicao = [];
$solicitante_exibido = false;
foreach ($assinaturas as $a) {
    if (in_array($a->tipo, ['solicitante', 'cliente_aceite'], true)) {
        if ($solicitante_exibido || ($a->tipo === 'cliente_aceite' && ! empty($assinaturas_tipo['solicitante']))) {
            continue;
        }
        $solicitante_exibido = true;
    }
    $assinaturas_exibicao[] = $a;
}
?>
    <?php if (! empty($assinaturas_exibicao)) { ?>
        <section class="<?= e($cartao) ?>">
            <h3 class="<?= e($h3) ?>">Assinaturas</h3>
            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                <?php foreach ($assinaturas_exibicao as $assinatura) { ?>
                    <div class="text-center">
                        <h4 class="text-caption text-muted"><?= e(in_array($assinatura->tipo, ['solicitante', 'cliente_aceite'], true) ? 'Solicitante' : ucfirst(str_replace('_', ' ', $assinatura->tipo))) ?></h4>
                        <div class="mt-1 rounded-md border border-border bg-white p-1">
                            <?php if (! empty($assinatura->is_base64)) { ?>
                                <img src="<?= e($assinatura->url_visualizacao) ?>" alt="Assinatura" class="mx-auto max-h-24">
                            <?php } elseif (! empty($assinatura->assinatura) && (file_exists($assinatura->assinatura) || file_exists(FCPATH . $assinatura->assinatura))) { ?>
                                <img src="<?= e(base_url($assinatura->assinatura)) ?>" alt="Assinatura" class="mx-auto max-h-24">
                            <?php } else { ?>
                                <span class="text-caption text-muted">Indisponível</span>
                            <?php } ?>
                        </div>
                        <small class="text-caption text-muted"><?= e(date('d/m/Y H:i', strtotime($assinatura->data_assinatura))) ?></small>
                    </div>
                <?php } ?>
            </div>
        </section>
    <?php } ?>

    <?php $atendimento_iniciado = ! empty($checkin_ativo) || ! empty($assinaturas) || ! empty($fotos); ?>
    <?php if ($atendimento_iniciado) { ?>
        <?php $tem_assinatura_solicitante = ! empty($assinaturas_tipo['solicitante']) || ! empty($assinaturas_tipo['cliente_aceite']); ?>
        <div class="flex flex-col gap-2">
            <?php if (! empty($os->nao_programada) && ! $tem_assinatura_solicitante) { ?>
                <?= component('button', ['label' => 'Assinatura do solicitante', 'icon' => 'pencil', 'href' => site_url('tecnico/assinatura_solicitante/' . $os->idOs), 'class' => 'w-full']) ?>
            <?php } elseif (! empty($os->nao_programada)) { ?>
                <p class="flex min-h-11 items-center gap-2 text-body-md text-success-ink"><?= icon('circle-check', ['class' => 'size-5']) ?> Assinatura do solicitante coletada</p>
            <?php } ?>
            <?= component('button', ['label' => 'Imprimir OS', 'icon' => 'printer', 'variant' => 'outline', 'href' => site_url('tecnico/imprimir/' . $os->idOs), 'class' => 'w-full', 'attrs' => ['target' => '_blank']]) ?>
            <?= component('button', ['label' => 'Relatório do atendimento', 'icon' => 'file-text', 'variant' => 'outline', 'href' => site_url('checkin/imprimir/' . $os->idOs), 'class' => 'w-full', 'attrs' => ['target' => '_blank']]) ?>
        </div>
    <?php } ?>

    <?php if ($podeAtender) { ?>
        <section class="<?= e($cartao) ?> flex flex-col gap-2" id="obs-tec-card"<?= empty($checkin_ativo) ? ' hidden' : '' ?>>
            <h3 class="<?= e($h3) ?>">Observações do técnico</h3>
            <?= component('textarea', ['name' => 'obs-tec-texto', 'id' => 'obs-tec-texto', 'label' => 'Observação', 'hide_label' => true, 'placeholder' => 'O que você fez / constatou neste atendimento...', 'attrs' => ['maxlength' => 2000]]) ?>
            <?= component('button', ['label' => 'Adicionar', 'icon' => 'plus', 'id' => 'obs-tec-add', 'class' => 'w-full']) ?>
            <p class="text-caption text-danger-ink" id="obs-tec-msg" role="alert"></p>
            <div id="obs-tec-lista"></div>
        </section>
    <?php } ?>

    <?php if ($tem_acao_barra) { ?>
        <div class="h-16" aria-hidden="true"></div>
        <div class="fixed inset-x-0 bottom-16 z-30 bg-surface px-4 py-3 shadow-elev-2"<?= $assistente_ativo ? ' hidden' : '' ?>>
            <div class="mx-auto flex max-w-3xl flex-col gap-2 sm:flex-row lg:max-w-5xl">
                <?php if ($pode_iniciar) { ?>
                    <?= component('button', ['label' => 'Cheguei no local', 'icon' => 'check', 'variant' => 'success', 'size' => 'xl', 'block' => true, 'attrs' => ['id' => 'btn-iniciar-atendimento']]) ?>
                <?php } ?>
                <?php if ($mostrar_nao_realizado) { ?>
                    <?= component('button', ['label' => 'Não deu para fazer', 'icon' => 'x', 'variant' => 'orange', 'size' => 'xl', 'block' => true, 'attrs' => ['id' => 'btn-nao-realizado-bar']]) ?>
                <?php } ?>
                <?php if ($permissao_fotos) { ?>
                    <?= component('button', ['label' => 'Foto do serviço', 'icon' => 'camera', 'variant' => 'outline', 'size' => 'xl', 'block' => true, 'attrs' => ['id' => 'btn-foto-servico']]) ?>
                <?php } ?>
                <?php if ($permissao_checkout) { ?>
                    <?= component('button', ['label' => 'Concluir atendimento', 'icon' => 'circle-check', 'variant' => 'teal', 'size' => 'xl', 'block' => true, 'attrs' => ['id' => 'btn-finalizar-atendimento']]) ?>
                <?php } ?>
            </div>
        </div>
    <?php } ?>

    <dialog id="foto-visor" class="m-0 h-dvh max-h-none w-screen max-w-none bg-black/95 p-0 backdrop:bg-black" aria-label="Foto ampliada">
        <img id="foto-visor-img" src="" alt="Foto" class="mx-auto h-full w-full object-contain">
        <button type="button" id="foto-visor-ant" class="absolute top-1/2 left-0 inline-flex size-14 -translate-y-1/2 items-center justify-center bg-black/50 text-on-dark" aria-label="Anterior"><?= icon('chevron-left', ['class' => 'size-8']) ?></button>
        <button type="button" id="foto-visor-prox" class="absolute top-1/2 right-0 inline-flex size-14 -translate-y-1/2 items-center justify-center bg-black/50 text-on-dark" aria-label="Próxima"><?= icon('chevron-right', ['class' => 'size-8']) ?></button>
        <button type="button" id="foto-visor-fechar" class="absolute top-2 right-2 inline-flex size-12 items-center justify-center rounded-full bg-black/60 text-on-dark" aria-label="Fechar"><?= icon('x', ['class' => 'size-6']) ?></button>
    </dialog>

    <?php if ($mostrar_nao_realizado) { ?>
        <dialog id="naoRealizadoModal" <?= js_module('componentes/modal') ?> aria-labelledby="nr-titulo" class="m-auto w-[calc(100%-1rem)] max-w-lg rounded-xl border border-border bg-surface shadow-elev-1 p-0 text-text shadow-overlay backdrop:bg-backdrop">
            <div class="flex flex-col gap-3 p-4">
                <h2 id="nr-titulo" class="text-heading-sm">Não deu para fazer o serviço</h2>
                <p class="text-caption text-muted">Conte o motivo. A OS fica em espera para ser reagendada depois.</p>
                <?= component('select', ['name' => 'nr-motivo', 'id' => 'nr-motivo', 'label' => 'Motivo', 'placeholder' => '— Selecione um motivo —', 'options' => array_column(array_map(static fn ($m) => ['id' => (string) (int) $m->idMotivo, 'nome' => (string) $m->nome], (array) $motivos_nao_realizado), 'nome', 'id')]) ?>
                <?= component('textarea', ['name' => 'nr-obs', 'id' => 'nr-obs', 'label' => 'Observação', 'rows' => 3, 'placeholder' => 'Descreva o que aconteceu (opcional se escolheu um motivo)']) ?>
                <div class="flex flex-wrap justify-end gap-2">
                    <?= component('button', ['label' => 'Cancelar', 'variant' => 'outline', 'attrs' => ['data-modal-fechar' => true]]) ?>
                    <?= component('button', ['label' => 'Confirmar', 'variant' => 'danger', 'icon' => 'check', 'id' => 'nr-confirmar']) ?>
                </div>
            </div>
        </dialog>
    <?php } ?>

    <?php if (! empty($nr_pendente)) { ?>
        <dialog id="reagendarModal" <?= js_module('componentes/modal') ?> aria-labelledby="reag-titulo" class="m-auto w-[calc(100%-1rem)] max-w-lg rounded-xl border border-border bg-surface shadow-elev-1 p-0 text-text shadow-overlay backdrop:bg-backdrop">
            <div class="flex flex-col gap-3 p-4">
                <h2 id="reag-titulo" class="text-heading-sm">Reagendar OS</h2>
                <p class="text-caption text-muted">Escolha a nova data. A OS volta para a sua agenda como "Aberto".</p>
                <input type="hidden" id="reag-ocorrencia" value="">
                <?= component('input', ['name' => 'reag-data', 'id' => 'reag-data', 'label' => 'Nova data', 'type' => 'date', 'value' => date('Y-m-d'), 'attrs' => ['min' => date('Y-m-d')]]) ?>
                <div class="flex flex-wrap justify-end gap-2">
                    <?= component('button', ['label' => 'Cancelar', 'variant' => 'outline', 'attrs' => ['data-modal-fechar' => true]]) ?>
                    <?= component('button', ['label' => 'Reagendar', 'icon' => 'check', 'id' => 'reag-confirmar']) ?>
                </div>
            </div>
        </dialog>
    <?php } ?>

    <?php if ($podeAtender) { ?>
        <?php $this->load->view('checkin/atendimento_ui', ['os_id' => $os->idOs, 'nao_programada' => ! empty($os->nao_programada)]); ?>
    <?php } ?>
</div>
<?= js_lib('foto-compacta') ?>
<?php $this->load->view('tecnico/_nav', ['nav_ativo' => 'os', 'pode_ver_sistema' => $pode_ver_sistema ?? false]); ?>
