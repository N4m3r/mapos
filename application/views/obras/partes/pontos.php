<?php
/**
 * Aba Pontos do projeto: ações, rede de CFTV, filtros, seleção para repasse/OS e a tabela.
 * Incluída por obras/visualizar.php (compartilha as variáveis e os helpers dele).
 */
$campoLinha = 'h-10 rounded-md border border-input bg-field px-2 text-body-md text-text';
$opcoesTiposF = [];
foreach ($pontos_tipos as $k => $t) {
    $opcoesTiposF[(string) $k] = $t['rotulo'];
}
$opcoesStatusF = [];
$opcoesAguardF = [];
foreach ($pontos_status as $k => $st) {
    $opcoesStatusF[(string) $k] = $st['rotulo'];
    $rotAgF = $k === 'previsto' ? '' : Obra_pontos_model::rotuloAguardando($k);
    if ($rotAgF !== '') {
        $opcoesAguardF[(string) $k] = $rotAgF;
    }
}
$opcoesRespF = ['equipe' => 'Equipe (livre)'];
foreach ($executores as $ex) {
    $opcoesRespF[(string) (int) $ex['idUsuarios']] = $ex['nome'];
}
$opcoesExecutores = ['' => 'Equipe (livre)'];
foreach ($executores as $ex) {
    $opcoesExecutores[(string) (int) $ex['idUsuarios']] = $ex['nome'];
}
$colunasPt = ($ptEdita ? 1 : 0) + 8 + ($ptMuda ? 1 : 0);
?>
<div class="flex flex-col gap-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <h2 class="text-heading-md text-text">Pontos <?php if ($pontos_resumo['total'] > 0) { ?><small class="text-caption font-normal text-muted"><?= (int) $pontos_resumo['total'] ?> no total, <?= (int) $ptTestados ?> testados</small><?php } ?></h2>
        <div class="flex flex-wrap gap-2">
            <?php if ($ptEdita) { ?>
                <?= component('button', ['label' => 'Novo ponto', 'icon' => 'plus', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'modal-ponto']]) ?>
                <?= component('button', ['label' => 'Gerar em lote', 'icon' => 'package-plus', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'modal-lote']]) ?>
                <?= component('button', ['label' => 'Importar planilha', 'icon' => 'upload', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'modal-importar-pontos']]) ?>
            <?php } ?>
            <?php if ($pontos_resumo['total'] > 0) { ?>
                <?= component('button', ['label' => 'Imprimir etiquetas (QR)', 'icon' => 'qr-code', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('obraetiquetas/etiquetas/' . (int) $obra->idObra), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
                <?= component('button', ['label' => 'As-built (planilha)', 'icon' => 'download', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('obraetiquetas/asbuiltPlanilha/' . (int) $obra->idObra)]) ?>
            <?php } ?>
        </div>
    </div>

    <?php $this->load->view('obras/_rede_cftv', ['obra' => $obra, 'cftv' => $cftv ?? [], 'ptEdita' => $ptEdita]); ?>

    <?php if (! empty($pontos_filtro_etapa)) { ?>
        <?= component('alert', ['variant' => 'info', 'message' => [
            'Mostrando só os pontos pendentes da etapa "' . $pontos_filtro_etapa['nome'] . '". ',
            component('link', ['label' => 'Ver todos os pontos', 'href' => site_url('obras/visualizar/' . (int) $obra->idObra) . '#pontos']),
        ]]) ?>
    <?php } ?>

    <?php if ($pontos_resumo['total'] > 0) { ?>
        <form action="<?= e(site_url('obras/visualizar/' . (int) $obra->idObra)) ?>#pontos" method="get" role="search" aria-label="Filtrar pontos" class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-2 xl:grid-cols-[repeat(4,minmax(0,1fr))_auto]">
            <?= component('select', ['name' => 'pt_tipo', 'label' => 'Tipo', 'placeholder' => 'Todos os tipos', 'options' => $opcoesTiposF, 'selected' => $pontos_filtro['tipo']]) ?>
            <?= component('select', ['name' => 'pt_status', 'label' => 'Status', 'placeholder' => 'Todos os status', 'options' => $opcoesStatusF, 'selected' => $pontos_filtro['status']]) ?>
            <?= component('select', ['name' => 'pt_aguardando', 'label' => 'Etapa aguardando', 'placeholder' => 'Qualquer etapa', 'options' => $opcoesAguardF, 'selected' => $pontos_filtro['aguardando'] ?? '']) ?>
            <?= component('select', ['name' => 'pt_resp', 'label' => 'Com quem', 'placeholder' => 'Todos', 'options' => $opcoesRespF, 'selected' => $pontos_filtro['resp'] ?? '']) ?>
            <div class="flex gap-2">
                <?= component('button', ['label' => 'Filtrar', 'icon' => 'search', 'variant' => 'outline', 'type' => 'submit']) ?>
                <?php if ($ptFiltrado) { ?><?= component('button', ['label' => 'Limpar', 'icon' => 'x', 'variant' => 'ghost', 'href' => site_url('obras/visualizar/' . (int) $obra->idObra) . '#pontos']) ?><?php } ?>
            </div>
        </form>
    <?php } ?>

    <?php if ($ptEdita) { ?>
        <div id="pj-selecao" hidden class="flex flex-wrap items-end gap-3 rounded-xl border border-primary bg-primary-tint p-3">
            <strong class="text-label-md text-text"><span id="pj-sel-qtd">0</span> selecionado(s)</strong>
            <form id="form-repasse-lote" action="<?= e(site_url('obras/repassarPontos')) ?>" method="post" class="flex flex-wrap items-end gap-2">
                <?= componenteConteudo($csrf) ?>
                <input type="hidden" name="obra_id" value="<?= (int) $obra->idObra ?>">
                <?= component('select', ['name' => 'destinatario', 'id' => 'lote-destinatario', 'label' => 'Quem recebe os pontos selecionados', 'options' => $opcoesExecutores]) ?>
                <?= component('input', ['name' => 'instrucao', 'id' => 'lote-instrucao', 'label' => 'Instrução', 'placeholder' => 'Instrução (não escreva senhas)', 'attrs' => ['maxlength' => 255]]) ?>
                <?= component('button', ['label' => 'Passar para outro técnico', 'icon' => 'upload', 'variant' => 'outline', 'type' => 'submit', 'class' => 'min-h-11']) ?>
            </form>
            <?php if (! empty($plan_ativo) && $etapas) { ?>
                <?= component('button', ['label' => 'Gerar OS', 'icon' => 'file-text', 'class' => 'min-h-11', 'attrs' => ['data-modal-abrir' => 'modal-os-pontos', 'title' => 'Gerar uma OS com os pontos marcados que ainda não têm OS']]) ?>
            <?php } ?>
        </div>
    <?php } ?>

    <div class="overflow-x-auto rounded-xl border border-border bg-surface">
        <table class="w-full text-left text-body-md">
            <caption class="sr-only">Pontos do projeto</caption>
            <thead class="bg-surface-subtle text-caption text-muted">
                <tr>
                    <?php if ($ptEdita) { ?><th scope="col" class="w-10 px-2 py-2"><input type="checkbox" id="pt-selecionar-todos" class="size-5" aria-label="Selecionar todos os pontos"></th><?php } ?>
                    <th scope="col" class="px-2 py-2">Foto</th><th scope="col" class="px-2 py-2">Ponto</th><th scope="col" class="px-2 py-2">Local</th><th scope="col" class="px-2 py-2">Rede</th><th scope="col" class="px-2 py-2">Cabo</th><th scope="col" class="px-2 py-2">Status</th><th scope="col" class="px-2 py-2">Com quem</th>
                    <?php if ($ptMuda) { ?><th scope="col" class="px-2 py-2">Atualizar status</th><?php } ?>
                </tr>
            </thead>
            <tbody>
                <?php if (! $pontos) { ?>
                    <tr><td colspan="<?= (int) $colunasPt ?>">
                        <?php if ($ptFiltrado) { ?>
                            <?= component('empty-state', ['title' => 'Nenhum ponto com esse filtro', 'message' => 'Tire um filtro para ver mais pontos.', 'icon' => 'search-x', 'class' => 'border-0']) ?>
                        <?php } else { ?>
                            <?= component('empty-state', [
                                'title' => 'Nenhum ponto ainda',
                                'message' => 'Gere os pontos em lote, por exemplo 16 câmeras de CAM-01 a CAM-16. Depois cada um avança até o teste e o progresso do projeto é calculado sozinho.',
                                'icon' => 'camera',
                                'action' => $ptEdita ? component('button', ['label' => 'Adicionar pontos', 'icon' => 'plus', 'attrs' => ['data-modal-abrir' => 'modal-lote']]) : null,
                                'class' => 'border-0',
                            ]) ?>
                        <?php } ?>
                    </td></tr>
                <?php } ?>
                <?php foreach ($pontos as $pt) {
                    $st = $pontos_status[$pt->status] ?? null;
                    $fotosPt = array_values($fotos_pontos[$pt->idPonto] ?? []);
                    $nFotosPt = count($fotosPt);
                    $rotAguardando = Obra_pontos_model::rotuloAguardando($pt->aguardando ?? null);
                    $instrucaoPt = (string) ($pt->instrucao ?? '');
                    $comNome = trim((string) ($pt->responsavel_nome ?? ''));
                    $dadosEditar = $ptEdita ? [
                        'data-valor-id' => (string) (int) $pt->idPonto, 'data-valor-tipo' => (string) $pt->tipo, 'data-valor-identificacao' => (string) $pt->identificacao,
                        'data-valor-local' => (string) ($pt->local ?? ''), 'data-valor-ip' => (string) ($pt->ip ?? ''), 'data-valor-canal' => (string) ($pt->canal ?? ''),
                        'data-valor-porta' => (string) ($pt->porta ?? ''), 'data-valor-modelo' => (string) ($pt->modelo ?? ''), 'data-valor-serie' => (string) ($pt->serie ?? ''),
                        'data-valor-observacao' => (string) ($pt->observacao ?? ''),
                    ] : [];
                    ?>
                    <tr class="border-t border-border align-top" id="pt-linha-<?= (int) $pt->idPonto ?>">
                        <?php if ($ptEdita) { ?>
                            <td class="px-2 py-2"><input type="checkbox" name="ponto_ids[]" value="<?= (int) $pt->idPonto ?>" form="form-repasse-lote" data-sem-os="<?= isset($pontosSemOs[(int) $pt->idPonto]) ? 1 : 0 ?>" class="size-5" aria-label="Selecionar <?= e($pt->identificacao) ?>"></td>
                        <?php } ?>
                        <td class="px-2 py-2">
                            <?php if ($nFotosPt) {
                                $urlF = site_url('obras/fotoPonto/' . (int) $fotosPt[0]->idFoto); ?>
                                <a href="<?= e($urlF) ?>" target="_blank" rel="noopener" title="Abrir foto de <?= e($pt->identificacao) ?> em nova aba" class="relative inline-block focus-visible:outline-3 focus-visible:outline-ring"><img src="<?= e($urlF) ?>" alt="Foto de <?= e($pt->identificacao) ?>" width="48" height="48" loading="lazy" class="size-12 rounded-md border border-border object-cover"><?php if ($nFotosPt > 1) { ?><span class="absolute -top-1 -right-1 rounded-full bg-primary px-1 text-micro-cap text-on-primary" title="<?= (int) $nFotosPt ?> fotos">+<?= (int) ($nFotosPt - 1) ?></span><?php } ?></a>
                            <?php } else { ?><span class="text-muted">—</span><?php } ?>
                        </td>
                        <td class="px-2 py-2"><a href="#" data-ponto-detalhes="<?= (int) $pt->idPonto ?>"<?= $ptEdita ? ' data-ponto-editar="' . e(json_encode(['idPonto' => (int) $pt->idPonto, 'tipo' => $pt->tipo, 'identificacao' => $pt->identificacao, 'local' => $pt->local, 'ip' => $pt->ip, 'canal' => $pt->canal, 'porta' => $pt->porta, 'modelo' => $pt->modelo ?? '', 'serie' => $pt->serie ?? '', 'observacao' => $pt->observacao ?? ''], JSON_UNESCAPED_UNICODE)) . '"' : '' ?> title="Ver detalhes" class="inline-flex items-center gap-1 text-label-md text-text underline focus-visible:outline-3 focus-visible:outline-ring" aria-label="Detalhes de <?= e($pt->identificacao) ?>"><?= e($pt->identificacao) ?><?= icon('eye', ['class' => 'size-4']) ?></a><small class="block text-caption text-muted"><?= e($pontos_tipos[$pt->tipo]['rotulo'] ?? $pt->tipo) ?></small></td>
                        <td class="px-2 py-2"><?= e($pt->local ?: '—') ?></td>
                        <td class="px-2 py-2 text-caption">
                            <?php if ($pt->ip || $pt->canal || $pt->porta) { ?>
                                <?php if ($pt->ip) { ?><span class="block">IP <?= e($pt->ip) ?></span><?php } ?>
                                <?php if ($pt->canal) { ?><span class="block">Canal <?= e($pt->canal) ?></span><?php } ?>
                                <?php if ($pt->porta) { ?><span class="block">Porta <?= e($pt->porta) ?></span><?php } ?>
                            <?php } else { ?>—<?php } ?>
                        </td>
                        <td class="px-2 py-2 whitespace-nowrap"><?= (float) $pt->metragem_cabo > 0 ? e($fmt($pt->metragem_cabo)) . ' m' : '—' ?></td>
                        <td class="px-2 py-2"><?= component('pill-status', ['label' => (string) ($st['rotulo'] ?? $pt->status), 'variant' => $variante((string) ($st['classe'] ?? ''))]) ?>
                            <small class="block text-caption text-muted"><?= ! empty($pt->atualizado_em) ? 'em ' . e(date('d/m/Y H:i', strtotime($pt->atualizado_em))) : '' ?></small></td>
                        <td class="px-2 py-2">
                            <?php if ($comNome !== '') { ?><span class="text-text"><?= e($comNome) ?></span>
                            <?php } elseif (! empty($pt->aguardando)) { ?><span class="text-text">Equipe</span>
                            <?php } else { ?><span class="text-muted">—</span><?php } ?>
                            <?php if ($rotAguardando !== '') { ?><div class="text-caption text-muted" title="<?= e($instrucaoPt !== '' ? 'Instrução: ' . $instrucaoPt : $rotAguardando) ?>"><?= e($rotAguardando) ?></div><?php } ?>
                        </td>
                        <?php if ($ptMuda) { ?>
                            <td class="px-2 py-2">
                                <form action="<?= e(site_url('obras/statusPonto')) ?>" method="post" class="flex flex-col gap-2">
                                    <?= componenteConteudo($csrf) ?>
                                    <input type="hidden" name="obra_id" value="<?= (int) $obra->idObra ?>">
                                    <input type="hidden" name="ponto_id" value="<?= (int) $pt->idPonto ?>">
                                    <div class="flex gap-2">
                                        <select name="status" aria-label="Novo status de <?= e($pt->identificacao) ?>" class="<?= e($campoLinha) ?>">
                                            <?php foreach ($pontos_status as $k => $s2) { ?><option value="<?= e($k) ?>"<?= $pt->status === $k ? ' selected' : '' ?>><?= e($s2['rotulo']) ?></option><?php } ?>
                                        </select>
                                        <input type="number" step="0.01" min="0" name="metragem_cabo" placeholder="m" title="Metros de cabo passados agora" aria-label="Metros de cabo" class="<?= e($campoLinha) ?> w-20">
                                    </div>
                                    <?php if (($pt->tipo ?? '') === 'camera' && $pt->status !== 'testado') { ?>
                                        <details class="rounded-md border border-border px-2 py-1">
                                            <summary class="min-h-9 cursor-pointer py-1.5 text-caption text-muted" title="Obrigatório ao marcar a câmera como Testado">Teste de imagem</summary>
                                            <?php foreach (Obra_pontos_model::TESTE_ITENS as $tk => $trot) { ?>
                                                <label class="flex min-h-9 items-center gap-2 text-caption text-text"><input type="checkbox" name="teste_itens[<?= e($tk) ?>]" value="1" class="size-4"> <?= e($trot) ?></label>
                                            <?php } ?>
                                            <input type="number" min="1" max="<?= (int) Obra_pontos_model::TESTE_RETENCAO_MAX ?>" step="1" name="retencao_dias" placeholder="Retenção (dias)" aria-label="Retenção da gravação em dias" class="<?= e($campoLinha) ?> mt-1 w-full">
                                        </details>
                                    <?php } ?>
                                    <div class="flex items-center gap-1">
                                        <?= component('button', ['label' => 'OK', 'variant' => 'outline', 'size' => 'sm', 'type' => 'submit', 'attrs' => ['title' => 'Atualizar status']]) ?>
                                        <?php if ($ptEdita) { ?>
                                            <?= component('button', ['label' => 'Editar ' . $pt->identificacao, 'icon' => 'pencil', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'type' => 'button', 'attrs' => ['data-modal-abrir' => 'modal-ponto'] + $dadosEditar]) ?>
                                            <?= component('button', ['label' => 'Excluir ' . $pt->identificacao, 'icon' => 'trash-2', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'type' => 'button', 'class' => 'hover:text-danger-ink', 'attrs' => ['data-modal-abrir' => 'excluir-ponto', 'data-valor-id' => (string) (int) $pt->idPonto, 'data-valor-nome' => (string) $pt->identificacao]]) ?>
                                        <?php } ?>
                                    </div>
                                </form>
                            </td>
                        <?php } ?>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
