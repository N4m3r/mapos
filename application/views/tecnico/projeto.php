<?php
/**
 * Projeto do técnico: andamento, pontos (instalar, configurar, testar, repassar),
 * registro da execução, o que executar, material, OS vinculadas e diário.
 * Fotos: assets/js/foto-compacta.js; assinatura: tecnico/registro-projeto.
 */
$this->load->helper('tecnico_ui');
$this->load->view('tecnico/_topo', [
    'titulo' => (string) $obra->nome,
    'header_sub' => ! empty($obra->nomeCliente) ? (string) $obra->nomeCliente : null,
    'voltar_url' => site_url('tecnico/projetos'),
]);
$statusLabels = ['planejamento' => 'Planejamento', 'em_execucao' => 'Em execução', 'paralisada' => 'Paralisada', 'concluida' => 'Concluída', 'entregue' => 'Entregue', 'cancelada' => 'Cancelada'];
$statusVariantes = ['planejamento' => 'neutral', 'em_execucao' => 'progress', 'paralisada' => 'warning', 'concluida' => 'success', 'entregue' => 'success', 'cancelada' => 'danger'];
$dataBr = fn ($d) => (! empty($d) && $d !== '0000-00-00') ? date('d/m/Y', strtotime($d)) : '—';
$end = trim(($obra->logradouro ?? '') . ', ' . ($obra->numero ?? '') . ' - ' . ($obra->bairro ?? '') . ' - ' . ($obra->cidade ?? '') . '/' . ($obra->uf ?? ''), ' ,-/');
$uidAtual = (int) ($uid ?? 0);

// Produtos/serviços distintos das OS do projeto (para seleção no registro)
$matDistinct = [];
foreach ($os_produtos as $mp) {
    if (empty($mp->produtos_id)) {
        continue;
    }
    $matDistinct[(int) $mp->produtos_id] = $mp->nome ?: 'Produto';
}
$servDistinct = [];
foreach ($os_servicos as $ms) {
    if (empty($ms->servicos_id)) {
        continue;
    }
    $servDistinct[(int) $ms->servicos_id] = $ms->nome ?: 'Serviço';
}

$texto = static fn (string $nome, string $rotulo, $valor, int $max) => component('input', ['name' => $nome, 'label' => $rotulo, 'value' => (string) $valor, 'attrs' => ['maxlength' => $max]]);
$opcoesDestino = static function (array $executores, int $uid, string $primeira): array {
    $o = ['' => $primeira, 'equipe' => 'Equipe (qualquer técnico)'];
    foreach ($executores as $ex) {
        if ((int) $ex['idUsuarios'] !== $uid) {
            $o[(string) (int) $ex['idUsuarios']] = (string) $ex['nome'];
        }
    }

    return $o;
};
$botaoAcao = static fn (string $rotulo, string $icone = 'check') => component('button', ['label' => $rotulo, 'icon' => $icone, 'variant' => 'outline', 'type' => 'submit', 'class' => 'mt-3 min-h-12 w-full']);
$titulo = static fn (string $t, ?string $contagem = null) => new HtmlSeguro('<h2 class="inline-flex items-center gap-2 text-heading-sm text-text">' . e($t) . ($contagem !== null ? ' ' . component('badge', ['label' => $contagem]) : '') . '</h2>');
$vazio = static fn (string $t, string $icone) => component('empty-state', ['title' => $t, 'icon' => $icone]);
$linhaLista = 'flex items-center justify-between gap-3 border-b border-border px-3 py-2.5 text-body-md last:border-b-0';
?>
<div class="flex flex-col gap-4" <?= js_module('tecnico/registro-projeto') ?>>
    <?= component('button', ['label' => 'Meu relatório da semana', 'icon' => 'chart-column', 'variant' => 'outline', 'href' => site_url('tecnico/meu_relatorio?tipo=semanal'), 'class' => 'min-h-12']) ?>

    <section class="flex flex-col gap-2 rounded-xl border border-border bg-surface p-4" aria-label="Andamento do projeto">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <?= component('pill-status', ['label' => $statusLabels[$obra->status] ?? (string) $obra->status, 'variant' => $statusVariantes[$obra->status] ?? 'neutral']) ?>
            <strong class="text-label-md text-text"><?= e(number_format((float) $obra->percentual_concluido, 1, ',', '.')) ?>% concluído</strong>
        </div>
        <progress class="h-2 w-full" max="100" value="<?= (int) round(max(0, min(100, (float) $obra->percentual_concluido))) ?>" aria-label="Progresso do projeto"></progress>
        <p class="inline-flex items-start gap-2 text-body-md text-muted"><?= icon('map-pin', ['class' => 'mt-0.5 size-4']) ?><span><?= e($end ?: '—') ?></span></p>
    </section>

    <?php if (! empty($pontos)) { ?>
        <?php
        $prog = $pontos_resumo['progresso'];
        $cabo = (float) $pontos_resumo['cabo_m'];
        $totalPontos = (int) $pontos_resumo['total'];
        $testadosPontos = (int) ($pontos_resumo['por_status']['testado'] ?? 0);
        // Abre o primeiro tipo que ainda tenha ponto nao testado.
        $abrirTipo = null;
        foreach ($pontos_resumo['por_tipo'] as $tk => $tinfo) {
            if ((int) $tinfo['testados'] < (int) $tinfo['total']) {
                $abrirTipo = $tk;
                break;
            }
        }
        $pontosPorTipo = [];
        foreach ($pontos as $pt) {
            $pontosPorTipo[$pt->tipo][] = $pt;
        }
        ?>
        <?= componenteConteudo($titulo('Pontos do projeto')) ?>
        <section class="flex flex-col gap-2 rounded-xl border border-border bg-surface p-4" id="pontos" aria-label="Resumo dos pontos">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <strong class="text-label-md text-text"><?= $prog === null ? '—' : e(number_format((float) $prog, 1, ',', '.')) ?>% concluído</strong>
                <small class="text-caption text-muted"><?= e($testadosPontos) ?> de <?= e($totalPontos) ?> pontos testados</small>
            </div>
            <progress class="h-2 w-full" max="100" value="<?= (int) round(max(0, min(100, (float) $prog))) ?>" aria-label="Pontos testados"></progress>
            <?php foreach ($pontos_resumo['por_tipo'] as $tk => $tinfo) {
                $pctTipo = (int) $tinfo['total'] > 0 ? (int) round(((int) $tinfo['testados']) * 100 / (int) $tinfo['total']) : 0;
                ?>
                <div class="mt-1">
                    <p class="inline-flex items-center gap-2 text-body-md text-text"><?= icon(tecnicoIconeTipo((string) $tk), ['class' => 'size-4']) ?><?= e($tinfo['rotulo']) ?> <strong><?= (int) $tinfo['testados'] ?>/<?= (int) $tinfo['total'] ?></strong> testadas</p>
                    <progress class="mt-1 h-1.5 w-full" max="100" value="<?= e($pctTipo) ?>" aria-label="<?= e($tinfo['rotulo']) ?> testadas"></progress>
                </div>
            <?php } ?>
            <?php if ($cabo > 0) { ?>
                <p class="inline-flex items-center gap-2 text-caption text-muted"><?= icon('ruler', ['class' => 'size-4']) ?>Cabo passado: <?= e(number_format($cabo, 2, ',', '.')) ?> m</p>
            <?php } ?>
        </section>

        <?php $this->load->view('tecnico/_provisionar_camera', ['obra' => $obra, 'pontos' => $pontos, 'cftv_pronto' => $cftv_pronto ?? false, 'cftv_nvrs' => $cftv_nvrs ?? [], 'cftv_rede' => $cftv_rede ?? null]); ?>

        <?php foreach ($pontos_resumo['por_tipo'] as $tk => $tinfo) { ?>
            <details class="rounded-xl border border-border bg-surface"<?= $tk === $abrirTipo ? ' open' : '' ?>>
                <summary class="flex min-h-12 cursor-pointer items-center justify-between gap-2 px-4 py-3 text-label-md text-text">
                    <span class="inline-flex items-center gap-2"><?= icon(tecnicoIconeTipo((string) $tk), ['class' => 'size-5']) ?><?= e($tinfo['rotulo']) ?></span>
                    <span class="text-caption font-normal text-muted"><?= (int) $tinfo['testados'] ?> de <?= (int) $tinfo['total'] ?> testados</span>
                </summary>
                <ul class="flex flex-col gap-3 px-3 pb-3">
                    <?php foreach ($pontosPorTipo[$tk] ?? [] as $pt) {
                        $pid = (int) $pt->idPonto;
                        $testado = $pt->status === 'testado';
                        $info = $status_lista[$pt->status] ?? ['rotulo' => $pt->status];
                        $proximo = Obra_pontos_model::proximoStatus((string) $pt->status);
                        $infoProx = $proximo !== null ? ($status_lista[$proximo] ?? null) : null;
                        $fotosDoPonto = $fotos_pontos[$pid] ?? [];
                        $temInstalado = false;
                        $temEtiqueta = false;
                        foreach ($fotosDoPonto as $fp) {
                            if (($fp->etapa ?? '') === 'instalado') {
                                $temInstalado = true;
                            }
                            if (($fp->legenda ?? '') === Obra_pontos_model::LEGENDA_ETIQUETA) {
                                $temEtiqueta = true;
                            }
                        }
                        $exigeEtiqueta = Obra_pontos_model::exigeEtiqueta('instalado', $pt->tipo) && ! $temEtiqueta;
                        // Com quem esta o ponto ("Com: Fulano" ou "Da equipe") e o que aguarda
                        $partesResp = [];
                        if (! $testado && ! empty($pt->aguardando)) {
                            $partesResp[] = ! empty($pt->responsavel_id) ? 'Com: ' . ($pt->responsavel_nome ?? '—') : 'Da equipe';
                            $rotAguardando = Obra_pontos_model::rotuloAguardando($pt->aguardando);
                            if ($rotAguardando !== '') {
                                $partesResp[] = $rotAguardando;
                            }
                        }
                        $ocultos = static fn (array $extra = []) => tecnicoCamposOcultos(['obra_id' => (int) $obra->idObra, 'ponto_id' => $pid] + $extra);
                        $meta = 'inline-flex items-start gap-2 text-body-md text-muted';
                        ?>
                        <li class="flex flex-col gap-2 rounded-lg border border-border p-3 <?= $testado ? 'opacity-70' : '' ?>" id="ponto-<?= e($pid) ?>">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-label-md text-text"><?= e((string) $pt->identificacao) ?></span>
                                <?php if ($testado) { ?>
                                    <?= component('pill-status', ['label' => 'Testado', 'variant' => 'success']) ?>
                                <?php } else { ?>
                                    <?= component('pill-status', ['label' => (string) $info['rotulo'], 'variant' => 'info']) ?>
                                <?php } ?>
                            </div>
                            <?php if (! empty($pt->local)) { ?>
                                <p class="<?= e($meta) ?>"><?= icon('map-pin', ['class' => 'mt-0.5 size-4']) ?><span><?= e((string) $pt->local) ?></span></p>
                            <?php } ?>
                            <?php if (! empty($pt->ip) || ! empty($pt->canal) || ! empty($pt->porta)) { ?>
                                <p class="text-caption text-muted">
                                    <?php if (! empty($pt->ip)) { ?>IP <?= e((string) $pt->ip) ?> <?php } ?>
                                    <?php if (! empty($pt->canal)) { ?>· Canal <?= e((string) $pt->canal) ?> <?php } ?>
                                    <?php if (! empty($pt->porta)) { ?>· Porta <?= e((string) $pt->porta) ?><?php } ?>
                                </p>
                            <?php } ?>
                            <?php if ($fotosDoPonto) {
                                $urlFoto = site_url('obras/fotoPonto/' . (int) $fotosDoPonto[0]->idFoto);
                                ?>
                                <div class="flex items-center gap-3">
                                    <a href="<?= e($urlFoto) ?>" target="_blank" rel="noopener" class="focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring"><img src="<?= e($urlFoto) ?>" loading="lazy" alt="Foto do equipamento" class="size-16 rounded-lg border border-border object-cover"></a>
                                    <small class="inline-flex items-center gap-1 text-caption text-muted"><?= icon('camera', ['class' => 'size-4']) ?><?= count($fotosDoPonto) ?> foto(s)</small>
                                </div>
                            <?php } ?>
                            <?php if (! empty($partesResp)) { ?>
                                <p class="<?= e($meta) ?>"><?= icon('user', ['class' => 'mt-0.5 size-4']) ?><span><?= e(implode(' · ', $partesResp)) ?></span></p>
                            <?php } ?>
                            <?php if (! $testado && ! empty($pt->instrucao)) { ?>
                                <p class="<?= e($meta) ?>"><?= icon('file-text', ['class' => 'mt-0.5 size-4']) ?><span><?= e((string) $pt->instrucao) ?></span></p>
                            <?php } ?>

                            <?php if ($testado) { ?>
                            <?php } elseif ($infoProx && $proximo === 'instalado') { ?>
                                <form action="<?= e(site_url('tecnico/ponto_status')) ?>" method="post" class="flex flex-col gap-3" data-exige-foto="Tire ao menos uma foto do equipamento instalado"<?= $temInstalado ? ' data-ja-tem-foto="1"' : '' ?><?= $exigeEtiqueta ? ' data-exige-etiqueta="Tire a foto da etiqueta da câmera (modelo e número de série)."' : '' ?>>
                                    <?= componenteConteudo($ocultos(['status' => 'instalado'])) ?>
                                    <div>
                                        <?= tecnicoBlocoFoto(Obra_pontos_model::exigeEtiqueta('instalado', $pt->tipo) ? 'Foto do equipamento instalado (opcional)' : ($temInstalado ? 'Foto do equipamento e etiqueta (opcional, já tem foto)' : 'Foto do equipamento e etiqueta (obrigatória)')) ?>
                                        <?= tecnicoBlocoFoto($exigeEtiqueta ? 'Foto da etiqueta (obrigatória, preenche modelo e série)' : 'Foto da etiqueta (preenche modelo e série)', true) ?>
                                    </div>
                                    <?= componenteConteudo($texto('modelo', 'Modelo', $pt->modelo, 80)) ?>
                                    <?= componenteConteudo($texto('serie', 'Série / MAC', $pt->serie, 60)) ?>
                                    <?= componenteConteudo($texto('local', 'Local', $pt->local, 150)) ?>
                                    <?= component('select', ['name' => 'repassar_para', 'label' => 'Quem vai configurar?', 'options' => $opcoesDestino($executores ?? [], $uidAtual, 'Eu mesmo'), 'id' => 'quem-' . $pid]) ?>
                                    <?= component('textarea', ['name' => 'instrucao', 'label' => 'Instrução para quem configura', 'rows' => 2, 'placeholder' => 'Ex.: canal 7, lente 2.8 mm. Não escreva senhas aqui.', 'id' => 'instrucao-' . $pid, 'attrs' => ['maxlength' => 255]]) ?>
                                    <p class="text-caption text-muted">Senhas de câmera ou NVR não são guardadas no sistema.</p>
                                    <?= componenteConteudo($botaoAcao((string) ($infoProx['acao'] ?? 'Instalei'))) ?>
                                </form>
                            <?php } elseif ($infoProx) { ?>
                                <?php $camTeste = Obra_pontos_model::exigeTeste($proximo, $pt->tipo); ?>
                                <form action="<?= e(site_url('tecnico/ponto_status')) ?>" method="post" class="flex flex-col gap-3"<?= $camTeste ? ' data-exige-foto="Tire ao menos uma foto da imagem da câmera testada"' : '' ?>>
                                    <?= componenteConteudo($ocultos(['status' => $proximo])) ?>
                                    <?php if ($camTeste) { ?>
                                        <div>
                                            <?= tecnicoBlocoFoto('Foto da imagem da câmera (obrigatória)') ?>
                                            <?php include APPPATH . 'views/tecnico/_teste_camera.php'; ?>
                                        </div>
                                    <?php } elseif (Obra_pontos_model::fotoOpcional($proximo)) { ?>
                                        <?= tecnicoBlocoFoto('Foto da infraestrutura (opcional)') ?>
                                    <?php } ?>
                                    <?php if ($proximo === 'cabeado') { ?>
                                        <?= component('input', ['name' => 'metragem_cabo', 'id' => 'cabo-' . $pid, 'label' => 'Metros de cabo (opcional)', 'type' => 'number', 'placeholder' => '0', 'attrs' => ['min' => 0, 'step' => '0.01', 'inputmode' => 'decimal']]) ?>
                                    <?php } ?>
                                    <?= componenteConteudo($botaoAcao((string) ($infoProx['acao'] ?? $infoProx['rotulo']), $camTeste ? 'circle-check' : 'check')) ?>
                                </form>
                            <?php } ?>

                            <?php if (! $testado) { ?>
                                <details class="rounded-lg border border-border px-3 py-1">
                                    <summary class="min-h-11 cursor-pointer py-2 text-label-md text-muted">Mais</summary>
                                    <form action="<?= e(site_url('tecnico/ponto_status')) ?>" method="post" class="flex flex-col gap-3 pb-3">
                                        <?= componenteConteudo($ocultos()) ?>
                                        <?php $opcoesStatus = [];
                        foreach ($status_lista as $sk => $sinfo) {
                            $opcoesStatus[(string) $sk] = (string) $sinfo['rotulo'];
                        } ?>
                                        <?= component('select', ['name' => 'status', 'label' => 'Status', 'options' => $opcoesStatus, 'selected' => (string) $pt->status, 'id' => 'status-' . $pid]) ?>
                                        <?= componenteConteudo($texto('ip', 'IP', $pt->ip, 45)) ?>
                                        <?= componenteConteudo($texto('canal', 'Canal (NVR) / porta do controlador', $pt->canal, 10)) ?>
                                        <?= componenteConteudo($texto('porta', 'Porta (patch panel / switch)', $pt->porta, 30)) ?>
                                        <?= component('input', ['name' => 'metragem_cabo', 'id' => 'cabo-mais-' . $pid, 'label' => 'Metros de cabo nesta etapa', 'type' => 'number', 'placeholder' => '0', 'attrs' => ['min' => 0, 'step' => '0.01', 'inputmode' => 'decimal']]) ?>
                                        <?= component('input', ['name' => 'observacao', 'id' => 'obs-' . $pid, 'label' => 'Observação', 'attrs' => ['maxlength' => 255]]) ?>
                                        <?= tecnicoBlocoFoto('Foto do equipamento (opcional)') ?>
                                        <?= component('button', ['label' => 'Salvar', 'icon' => 'save', 'type' => 'submit', 'class' => 'min-h-12 w-full']) ?>
                                    </form>

                                    <form action="<?= e(site_url('tecnico/repassar_ponto')) ?>" method="post" class="flex flex-col gap-3 border-t border-border py-3">
                                        <?= componenteConteudo($ocultos()) ?>
                                        <h3 class="text-label-md text-text">Repassar este ponto</h3>
                                        <?= component('select', ['name' => 'repassar_para', 'label' => 'Para quem', 'required' => true, 'options' => $opcoesDestino($executores ?? [], $uidAtual, 'Escolha...'), 'id' => 'para-' . $pid]) ?>
                                        <?= component('textarea', ['name' => 'instrucao', 'label' => 'Instrução', 'rows' => 2, 'placeholder' => 'Ex.: canal 7, lente 2.8 mm. Não escreva senhas aqui.', 'id' => 'instrucao-repassar-' . $pid, 'attrs' => ['maxlength' => 255]]) ?>
                                        <?= component('button', ['label' => 'Repassar', 'icon' => 'upload', 'variant' => 'outline', 'type' => 'submit', 'class' => 'min-h-12 w-full']) ?>
                                    </form>
                                </details>
                            <?php } ?>
                        </li>
                    <?php } ?>
                </ul>
            </details>
        <?php } ?>
    <?php } ?>

    <?= componenteConteudo($titulo('Registrar o que foi feito')) ?>
    <form action="<?= e(site_url('tecnico/salvar_registro_projeto')) ?>" method="post" id="formRegistro" class="flex flex-col gap-3 rounded-xl border border-border bg-surface p-4">
        <?= tecnicoCamposOcultos(['obra_id' => (int) $obra->idObra]) ?>
        <?= component('textarea', ['name' => 'atividades', 'label' => 'O que você fez hoje? (' . date('d/m/Y') . ')', 'rows' => 4, 'placeholder' => 'Descreva a atividade realizada... (opcional)']) ?>

        <?php foreach ([['material', 'Material utilizado (opcional)', 'Informe a quantidade usada — dá baixa no estoque.', $matDistinct, 'material_nome'], ['servico', 'Serviços realizados (opcional)', 'Informe a quantidade realizada de cada serviço.', $servDistinct, 'servico_nome']] as [$campoQtd, $tituloBloco, $dica, $itens, $campoNome]) { ?>
            <?php if (! empty($itens)) { ?>
                <details class="rounded-lg border border-border px-3 py-1">
                    <summary class="min-h-11 cursor-pointer py-2 text-label-md text-text"><?= e($tituloBloco) ?></summary>
                    <p class="mb-2 text-caption text-muted"><?= e($dica) ?></p>
                    <?php foreach ($itens as $iid => $inome) { ?>
                        <div class="flex items-center gap-3 border-b border-border py-2 last:border-b-0">
                            <span class="min-w-0 flex-1 text-body-md text-text"><?= e($inome) ?></span>
                            <input type="hidden" name="<?= e($campoNome) ?>[<?= (int) $iid ?>]" value="<?= e($inome) ?>">
                            <div class="w-24">
                                <?= component('input', ['name' => $campoQtd . '[' . (int) $iid . ']', 'id' => $campoQtd . '-' . (int) $iid, 'label' => 'Quantidade de ' . $inome, 'hide_label' => true, 'type' => 'number', 'placeholder' => '0', 'attrs' => ['min' => 0, 'step' => '0.01']]) ?>
                            </div>
                        </div>
                    <?php } ?>
                </details>
            <?php } ?>
        <?php } ?>

        <div>
            <?= tecnicoBlocoFoto('Adicionar fotos (opcional)', false, 'regFotos') ?>
        </div>

        <?= component('checkbox', ['name' => 'quer_assinatura', 'id' => 'reg-quer-assinatura', 'label' => 'Coletar assinatura do cliente', 'value' => '1', 'class' => 'min-h-11']) ?>
        <div id="reg-assinatura-box" hidden class="flex flex-col gap-2">
            <p class="text-caption text-muted">Entregue o aparelho ao cliente para assinar abaixo.</p>
            <div class="touch-none rounded-xl border-2 border-dashed border-input bg-field">
                <canvas id="reg-assinatura-canvas" class="block w-full touch-none rounded-lg"></canvas>
            </div>
            <div class="flex gap-2">
                <?= component('button', ['label' => 'Desfazer', 'icon' => 'rotate-ccw', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-12 flex-1', 'attrs' => ['id' => 'reg-assinatura-desfazer']]) ?>
                <?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'outline', 'type' => 'button', 'class' => 'min-h-12 flex-1', 'attrs' => ['id' => 'reg-assinatura-limpar']]) ?>
            </div>
            <p id="reg-assinatura-erro" role="alert" hidden class="text-label-md text-danger-ink"></p>
        </div>
        <input type="hidden" name="assinatura" id="reg-assinatura-hidden">

        <?= component('button', ['label' => 'Registrar execução', 'icon' => 'save', 'type' => 'submit', 'class' => 'min-h-12 w-full']) ?>
    </form>

    <?= componenteConteudo($titulo('O que executar')) ?>
    <?php if (! empty($os_servicos)) { ?>
        <ul class="rounded-xl border border-border bg-surface">
            <?php foreach ($os_servicos as $s) { ?>
                <li class="<?= e($linhaLista) ?>"><span class="inline-flex items-center gap-2 text-text"><?= icon('wrench', ['class' => 'size-4']) ?><?= e($s->nome ?: '—') ?></span><span class="text-caption text-muted">OS #<?= (int) $s->os_id ?> · <?= e(number_format((float) $s->quantidade, 0, ',', '.')) ?>x</span></li>
            <?php } ?>
        </ul>
    <?php } else { ?>
        <?= componenteConteudo($vazio('Nenhum serviço nas OS deste projeto.', 'wrench')) ?>
    <?php } ?>

    <?= componenteConteudo($titulo('Material a utilizar')) ?>
    <?php if (! empty($os_produtos)) { ?>
        <ul class="rounded-xl border border-border bg-surface">
            <?php foreach ($os_produtos as $p) { ?>
                <li class="<?= e($linhaLista) ?>"><span class="inline-flex items-center gap-2 text-text"><?= icon('package', ['class' => 'size-4']) ?><?= e($p->nome ?: '—') ?></span><span class="text-caption text-muted">OS #<?= (int) $p->os_id ?> · <?= e(number_format((float) $p->quantidade, 0, ',', '.')) ?>x</span></li>
            <?php } ?>
        </ul>
    <?php } else { ?>
        <?= componenteConteudo($vazio('Nenhum material nas OS deste projeto.', 'package')) ?>
    <?php } ?>

    <?= componenteConteudo($titulo('Ordens de Serviço', ! empty($os_vinculadas) ? (string) count($os_vinculadas) : null)) ?>
    <?php if (! empty($os_vinculadas)) { ?>
        <ul class="flex flex-col gap-3">
            <?php foreach ($os_vinculadas as $o) { ?>
                <li>
                    <a href="<?= e(site_url('tecnico/visualizar/' . (int) $o->idOs)) ?>" class="flex flex-col gap-2 rounded-xl border border-border bg-surface p-4 hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring">
                        <span class="flex items-center justify-between gap-2"><span class="text-label-md text-text">OS <?= e(sprintf('%04d', (int) $o->idOs)) ?></span><?= component('pill-status', osStatusPillOs((string) $o->status)) ?></span>
                        <span class="inline-flex items-center gap-2 text-body-md text-muted"><?= icon('user', ['class' => 'size-4']) ?><?= e($o->nomeCliente ?: '—') ?></span>
                        <span class="flex items-center justify-between gap-2 text-caption text-muted"><span class="inline-flex items-center gap-1"><?= icon('wrench', ['class' => 'size-4']) ?><?= e($o->tecnico ?: 'Sem técnico') ?></span><span class="inline-flex items-center gap-1 font-medium text-text">Abrir <?= icon('chevron-right', ['class' => 'size-4']) ?></span></span>
                    </a>
                </li>
            <?php } ?>
        </ul>
    <?php } else { ?>
        <?= componenteConteudo($vazio('Nenhuma OS vinculada a este projeto.', 'file-text')) ?>
    <?php } ?>

    <?php
    $consMat = array_filter($consumo, fn ($c) => $c->tipo === 'material');
    $consServ = array_filter($consumo, fn ($c) => $c->tipo === 'servico');
    ?>
    <?php if (! empty($consMat) || ! empty($consServ)) { ?>
        <?= componenteConteudo($titulo('Já registrado')) ?>
        <?php foreach ([['Material utilizado', 'package', $consMat], ['Serviços realizados', 'circle-check', $consServ]] as [$tituloCons, $iconeCons, $listaCons]) { ?>
            <?php if (! empty($listaCons)) { ?>
                <section class="overflow-hidden rounded-xl border border-border bg-surface" aria-label="<?= e($tituloCons) ?>">
                    <h3 class="inline-flex w-full items-center gap-2 bg-surface-subtle px-3 py-2 text-label-md text-text"><?= icon($iconeCons, ['class' => 'size-4']) ?><?= e($tituloCons) ?></h3>
                    <ul>
                        <?php foreach ($listaCons as $c) { ?>
                            <li class="<?= e($linhaLista) ?>"><span class="text-text"><?= e($c->descricao ?: ($c->tipo === 'material' ? 'Produto' : 'Serviço')) ?></span><span class="text-caption text-muted"><?= e(number_format((float) $c->quantidade, 2, ',', '.')) ?></span></li>
                        <?php } ?>
                    </ul>
                </section>
            <?php } ?>
        <?php } ?>
    <?php } ?>

    <?= componenteConteudo($titulo('Meus registros')) ?>
    <?php if (! empty($rdos)) { ?>
        <ul class="flex flex-col gap-3">
            <?php foreach ($rdos as $r) { ?>
                <li class="flex flex-col gap-1 rounded-xl border border-border bg-surface p-4">
                    <div class="flex items-center justify-between gap-2">
                        <strong class="text-label-md text-text">#<?= (int) $r->numero ?> · <?= e($dataBr($r->data)) ?></strong>
                        <?= component('button', ['label' => 'Imprimir registro ' . (int) $r->numero, 'icon' => 'printer', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('obras/imprimirRdo/' . $r->idRdo), 'class' => 'min-h-11 min-w-11', 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
                    </div>
                    <p class="text-body-md text-muted"><?= e($r->atividades ?: '—') ?></p>
                    <p class="flex flex-wrap items-center gap-x-3 text-caption text-muted">
                        <span class="inline-flex items-center gap-1"><?= icon('user', ['class' => 'size-4']) ?><?= e($r->responsavel ?: '—') ?></span>
                        <?php if (! empty($r->assinatura)) { ?><span class="inline-flex items-center gap-1 text-success-ink"><?= icon('circle-check', ['class' => 'size-4']) ?>Assinado pelo cliente</span><?php } ?>
                    </p>
                </li>
            <?php } ?>
        </ul>
    <?php } else { ?>
        <?= componenteConteudo($vazio('Nenhum registro ainda. Use o formulário acima para registrar.', 'file-text')) ?>
    <?php } ?>
</div>

<?php $this->load->view('tecnico/_nav', ['nav_ativo' => 'projetos', 'pode_ver_sistema' => isset($pode_ver_sistema) ? $pode_ver_sistema : false]); ?>
<script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/assinatura-canvas.js')) ?>?v=<?= e(asset_versao('assets/js/assinatura-canvas.js', '4')) ?>"></script>
<script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/foto-compacta.js')) ?>?v=<?= e(asset_versao('assets/js/foto-compacta.js', '1')) ?>"></script>
<script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/etiqueta-camera.js')) ?>?v=<?= e(asset_versao('assets/js/etiqueta-camera.js', '1')) ?>"></script>
