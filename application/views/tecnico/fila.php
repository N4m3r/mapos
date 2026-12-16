<?php
/**
 * Fila do técnico: pontos de projeto repassados para ele ("Comigo") ou para a
 * equipe ("Da equipe", para assumir). As mensagens aparecem como toast, pela
 * moldura (tecnico/_nav). As fotos passam por assets/js/foto-compacta.js.
 *
 * @var list<object> $fila
 * @var array        $executores
 * @var array        $status_lista
 * @var array        $tipos
 */
$this->load->helper('tecnico_ui');
$this->load->view('tecnico/_topo', [
    'titulo' => 'Minha fila',
    'header_sub' => 'Pontos que chegaram para você',
    'voltar_url' => site_url('tecnico'),
]);

$uidAtual = (int) ($uid ?? 0);
$fila = $fila ?? [];
$minhas = [];
$equipe = [];
foreach ($fila as $it) {
    if (! empty($it->minha)) {
        $minhas[] = $it;
    } else {
        $equipe[] = $it;
    }
}

// "há N h" desde o repasse (ou a ultima atualizacao, se nunca foi repassado)
$haQuanto = function ($it) {
    $ref = ! empty($it->repassado_em) ? $it->repassado_em : ($it->atualizado_em ?? null);
    if (empty($ref) || ! ($ts = strtotime($ref))) {
        return '';
    }
    $h = (int) floor((time() - $ts) / 3600);

    return $h < 1 ? 'há menos de 1 h' : 'há ' . $h . ' h';
};

$texto = static fn (string $nome, string $rotulo, $valor, int $max) => component('input', ['name' => $nome, 'label' => $rotulo, 'value' => (string) $valor, 'attrs' => ['maxlength' => $max]]);
$opcoesDestino = static function (array $destinos, string $primeira): array {
    $o = ['' => $primeira, 'equipe' => 'Equipe (qualquer técnico)'];
    foreach ($destinos as $ex) {
        $o[(string) (int) $ex['idUsuarios']] = (string) $ex['nome'];
    }

    return $o;
};
$botaoAcao = static fn (string $rotulo, string $variante = 'primary', ?string $icone = null) => component('button', ['label' => $rotulo, 'variant' => 'outline', 'type' => 'submit', 'icon' => $icone, 'class' => 'mt-3 min-h-12 w-full']);

// Um cartao da fila. $minha = true: o ponto esta comigo (acoes); false: da equipe (assumir).
$com_etiqueta = $com_etiqueta ?? [];
$cartao = function ($it, $minha) use ($executores, $uidAtual, $status_lista, $haQuanto, $com_etiqueta, $texto, $opcoesDestino, $botaoAcao) {
    $pid = (int) $it->idPonto;
    $oid = (int) $it->obra_id;
    $aguardando = (string) ($it->aguardando ?? '');
    $rotulo = Obra_pontos_model::rotuloAguardando($aguardando);
    if ($rotulo === '') {
        $rotulo = $status_lista[$it->status]['rotulo'] ?? (string) $it->status;
    }
    $destinos = array_filter($executores[$oid] ?? [], fn ($ex) => (int) $ex['idUsuarios'] !== $uidAtual);
    $ha = $haQuanto($it);
    $urlFoto = ! empty($it->foto_id) ? site_url('obras/fotoPonto/' . (int) $it->foto_id) : null;
    $qtdFotos = (int) ($it->qtd_fotos ?? 0);
    $urlProjeto = site_url('tecnico/projeto/' . $oid . '#ponto-' . $pid);
    $modeloSerie = trim((string) ($it->modelo ?? '') . ' ' . (string) ($it->serie ?? ''));
    $ocultos = static fn (array $extra = []) => tecnicoCamposOcultos(['obra_id' => $oid, 'ponto_id' => $pid, 'voltar' => 'fila'] + $extra);
    $meta = 'inline-flex items-start gap-2 text-body-md text-muted';
    ?>
    <li class="flex flex-col gap-2 rounded-xl border border-border bg-surface p-4" id="item-<?= e($pid) ?>">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="inline-flex items-center gap-2 text-label-md text-text"><?= icon(tecnicoIconeTipo((string) $it->tipo), ['class' => 'size-5']) ?><?= e((string) $it->identificacao) ?></span>
            <?= component('pill-status', ['label' => $rotulo, 'variant' => 'info']) ?>
        </div>
        <p class="<?= e($meta) ?>"><?= icon('folder-open', ['class' => 'mt-0.5 size-4']) ?><span><?= e((string) ($it->obra_nome ?? '')) ?><?= ! empty($it->cliente) ? ' · ' . e((string) $it->cliente) : '' ?></span></p>
        <?php if (! empty($it->local)) { ?>
            <p class="<?= e($meta) ?>"><?= icon('map-pin', ['class' => 'mt-0.5 size-4']) ?><span><?= e((string) $it->local) ?></span></p>
        <?php } ?>
        <?php if ($modeloSerie !== '') { ?>
            <p class="<?= e($meta) ?>"><?= icon('monitor', ['class' => 'mt-0.5 size-4']) ?><span><?= e($modeloSerie) ?></span></p>
        <?php } ?>
        <?php if (! empty($it->instrucao)) { ?>
            <p class="<?= e($meta) ?>"><?= icon('file-text', ['class' => 'mt-0.5 size-4']) ?><span><?= e((string) $it->instrucao) ?></span></p>
        <?php } ?>
        <p class="text-caption text-muted">
            <?php if ($minha && ! empty($it->repassado_por_nome)) { ?>
                Repassado por <?= e((string) $it->repassado_por_nome) ?><?= $ha !== '' ? ' · ' . e($ha) : '' ?>
            <?php } elseif (! $minha) { ?>
                Da equipe<?= $ha !== '' ? ' · ' . e($ha) : '' ?>
            <?php } elseif ($ha !== '') { ?>
                <?= e($ha) ?>
            <?php } ?>
        </p>

        <?php if ($urlFoto) { ?>
            <div class="flex items-center gap-3">
                <a href="<?= e($urlFoto) ?>" target="_blank" rel="noopener" class="focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring">
                    <img src="<?= e($urlFoto) ?>" loading="lazy" alt="Foto do equipamento" class="h-40 w-full max-w-70 rounded-lg border border-border object-cover">
                </a>
                <?php if ($qtdFotos > 1) { ?><small class="text-caption text-muted">+<?= e($qtdFotos - 1) ?> foto(s)</small><?php } ?>
            </div>
        <?php } ?>

        <?php if (! $minha) { ?>
            <form action="<?= e(site_url('tecnico/assumir_ponto')) ?>" method="post">
                <?= componenteConteudo($ocultos()) ?>
                <?= componenteConteudo($botaoAcao('Assumir', 'primary', 'check')) ?>
            </form>
        <?php } else { ?>
            <?php if ($aguardando === 'configurado') { ?>
                <form action="<?= e(site_url('tecnico/ponto_status')) ?>" method="post" class="flex flex-col gap-3">
                    <?= componenteConteudo($ocultos(['status' => 'configurado'])) ?>
                    <?= componenteConteudo($texto('ip', 'IP', $it->ip ?? '', 45)) ?>
                    <?= componenteConteudo($texto('canal', 'Canal (NVR)', $it->canal ?? '', 10)) ?>
                    <?= componenteConteudo($texto('porta', 'Porta', $it->porta ?? '', 30)) ?>
                    <?= componenteConteudo($botaoAcao('Configurei', 'primary', 'check')) ?>
                </form>
            <?php } elseif ($aguardando === 'testado') { ?>
                <?php $camTeste = Obra_pontos_model::exigeTeste('testado', $it->tipo); ?>
                <form action="<?= e(site_url('tecnico/ponto_status')) ?>" method="post"<?= $camTeste ? ' data-exige-foto="Tire ao menos uma foto da imagem da câmera testada"' : '' ?>>
                    <?= componenteConteudo($ocultos(['status' => 'testado'])) ?>
                    <?php if ($camTeste) { ?>
                        <?= tecnicoBlocoFoto('Foto da imagem da câmera (obrigatória)') ?>
                        <?php include APPPATH . 'views/tecnico/_teste_camera.php'; ?>
                    <?php } ?>
                    <?= componenteConteudo($botaoAcao('Testei', 'primary', 'circle-check')) ?>
                </form>
            <?php } elseif ($aguardando === 'instalado') { ?>
                <?php $exigeEtiqueta = Obra_pontos_model::exigeEtiqueta('instalado', $it->tipo) && ! isset($com_etiqueta[$pid]); ?>
                <form action="<?= e(site_url('tecnico/ponto_status')) ?>" method="post" class="flex flex-col gap-3" data-exige-foto="Tire ao menos uma foto do equipamento instalado"<?= $exigeEtiqueta ? ' data-exige-etiqueta="Tire a foto da etiqueta da câmera (modelo e número de série)."' : '' ?>>
                    <?= componenteConteudo($ocultos(['status' => 'instalado'])) ?>
                    <div>
                        <?= tecnicoBlocoFoto(Obra_pontos_model::exigeEtiqueta('instalado', $it->tipo) ? 'Foto do equipamento instalado (opcional)' : 'Foto do equipamento e etiqueta (obrigatória)') ?>
                        <?= tecnicoBlocoFoto($exigeEtiqueta ? 'Foto da etiqueta (obrigatória, preenche modelo e série)' : 'Foto da etiqueta (preenche modelo e série)', true) ?>
                    </div>
                    <?= componenteConteudo($texto('modelo', 'Modelo', $it->modelo ?? '', 80)) ?>
                    <?= componenteConteudo($texto('serie', 'Série / MAC', $it->serie ?? '', 60)) ?>
                    <?= componenteConteudo($texto('local', 'Local', $it->local ?? '', 150)) ?>
                    <?= component('select', ['name' => 'repassar_para', 'label' => 'Quem vai configurar?', 'options' => $opcoesDestino($destinos, 'Eu mesmo'), 'id' => 'repassar-instalado-' . $pid]) ?>
                    <?= component('textarea', ['name' => 'instrucao', 'label' => 'Instrução para quem configura', 'rows' => 2, 'placeholder' => 'Ex.: canal 7, lente 2.8 mm. Não escreva senhas aqui.', 'id' => 'instrucao-instalado-' . $pid, 'attrs' => ['maxlength' => 255]]) ?>
                    <?= componenteConteudo($botaoAcao('Instalei', 'primary', 'check')) ?>
                </form>
            <?php } elseif ($aguardando !== '') { ?>
                <form action="<?= e(site_url('tecnico/ponto_status')) ?>" method="post">
                    <?= componenteConteudo($ocultos(['status' => $aguardando])) ?>
                    <?php if (Obra_pontos_model::fotoOpcional($aguardando)) { ?>
                        <?= tecnicoBlocoFoto('Foto da infraestrutura (opcional)') ?>
                    <?php } ?>
                    <?= componenteConteudo($botaoAcao((string) ($status_lista[$aguardando]['acao'] ?? $rotulo), 'primary', 'check')) ?>
                </form>
            <?php } ?>

            <?php if ($aguardando !== 'instalado') { ?>
                <details class="rounded-lg border border-border px-3 py-1">
                    <summary class="min-h-11 cursor-pointer py-2 text-label-md text-muted">Repassar</summary>
                    <form action="<?= e(site_url('tecnico/repassar_ponto')) ?>" method="post" class="flex flex-col gap-3 pb-3">
                        <?= componenteConteudo($ocultos()) ?>
                        <?= component('select', ['name' => 'repassar_para', 'label' => 'Para quem', 'required' => true, 'options' => $opcoesDestino($destinos, 'Escolha...'), 'id' => 'repassar-para-' . $pid]) ?>
                        <?= component('textarea', ['name' => 'instrucao', 'label' => 'Instrução', 'rows' => 2, 'placeholder' => 'Ex.: canal 7, lente 2.8 mm. Não escreva senhas aqui.', 'id' => 'instrucao-repassar-' . $pid, 'attrs' => ['maxlength' => 255]]) ?>
                        <?= component('button', ['label' => 'Repassar', 'icon' => 'upload', 'variant' => 'outline', 'type' => 'submit', 'class' => 'min-h-12 w-full']) ?>
                    </form>
                </details>
            <?php } ?>
        <?php } ?>

        <?= component('button', ['label' => 'Abrir no projeto', 'icon' => 'chevron-right', 'variant' => 'ghost', 'href' => $urlProjeto, 'class' => 'min-h-11 w-full']) ?>
    </li>
    <?php
};
?>
<div class="flex flex-col gap-4">
    <?php if (empty($fila)) { ?>
        <?= component('empty-state', [
            'title' => 'Nada na sua fila agora',
            'message' => 'Quando um técnico repassar um ponto para você, ou para a equipe, ele aparece aqui.',
            'icon' => 'upload',
            'action' => component('button', ['label' => 'Ir para meus projetos', 'icon' => 'folder-open', 'variant' => 'outline', 'href' => site_url('tecnico/projetos'), 'class' => 'min-h-12']),
        ]) ?>
    <?php } ?>

    <?php if (! empty($minhas)) { ?>
        <h2 class="inline-flex items-center gap-2 text-heading-sm text-text">Comigo <?= component('badge', ['label' => (string) count($minhas)]) ?></h2>
        <ul class="flex flex-col gap-3">
            <?php foreach ($minhas as $it) { $cartao($it, true); } ?>
        </ul>
    <?php } ?>

    <?php if (! empty($equipe)) { ?>
        <h2 class="inline-flex items-center gap-2 text-heading-sm text-text">Da equipe (livre) <?= component('badge', ['label' => (string) count($equipe)]) ?></h2>
        <ul class="flex flex-col gap-3">
            <?php foreach ($equipe as $it) { $cartao($it, false); } ?>
        </ul>
    <?php } ?>
</div>

<?php $this->load->view('tecnico/_nav', ['nav_ativo' => 'fila', 'pode_ver_sistema' => isset($pode_ver_sistema) ? $pode_ver_sistema : false]); ?>
<script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/foto-compacta.js')) ?>?v=<?= e(asset_versao('assets/js/foto-compacta.js', '1')) ?>"></script>
<script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/etiqueta-camera.js')) ?>?v=<?= e(asset_versao('assets/js/etiqueta-camera.js', '1')) ?>"></script>
