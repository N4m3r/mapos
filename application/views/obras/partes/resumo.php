<?php
/**
 * Aba Resumo do projeto: painel de pontos, progresso, contrato, equipe e OS recentes.
 * Incluída por obras/visualizar.php (compartilha as variáveis e os helpers dele).
 */
$cartao = 'flex flex-col gap-3 rounded-xl border border-border bg-surface p-4';
$cartaoTit = 'text-heading-sm text-text';
$dl = 'grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-body-md';
?>
<div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
    <div class="flex flex-col gap-4">
        <section class="<?= e($cartao) ?>" aria-labelledby="pj-t-pontos">
            <div class="flex items-center justify-between gap-2">
                <h2 id="pj-t-pontos" class="<?= e($cartaoTit) ?>">Painel de pontos</h2>
                <?php if ($pontos_resumo['total'] > 0) { ?><span class="text-caption text-muted"><?= (int) $ptTestados ?> de <?= (int) $pontos_resumo['total'] ?> testados</span><?php } ?>
            </div>
            <?php if ($pontos_resumo['total'] > 0) {
                $porTipoPt = [];
                foreach ($pontos_todos as $_pt) {
                    $_k = isset($pontos_tipos[$_pt->tipo]) ? $_pt->tipo : 'outro';
                    $porTipoPt[$_k][] = $_pt;
                } ?>
                <div class="flex flex-col gap-3">
                    <?php foreach ($pontos_resumo['por_tipo'] as $tk => $tr) { ?>
                        <div>
                            <p class="mb-1 inline-flex items-center gap-2 text-label-md text-text"><?= icon(tecnicoIconeTipo((string) $tk), ['class' => 'size-4']) ?><?= e($tr['rotulo']) ?> <span class="font-normal text-muted"><?= (int) $tr['testados'] ?>/<?= (int) $tr['total'] ?> testados</span></p>
                            <div class="flex flex-wrap gap-1.5">
                                <?php foreach (($porTipoPt[$tk] ?? []) as $pt) {
                                    $stR = $pontos_status[$pt->status]['rotulo'] ?? $pt->status;
                                    $dica = $pt->identificacao . ' - ' . $stR . ($pt->local ? ' - ' . $pt->local : '');
                                    $editar = '';
                                    if ($ptEdita) {
                                        $editar = json_encode(['idPonto' => (int) $pt->idPonto, 'tipo' => $pt->tipo, 'identificacao' => $pt->identificacao, 'local' => $pt->local, 'ip' => $pt->ip, 'canal' => $pt->canal, 'porta' => $pt->porta, 'modelo' => $pt->modelo ?? '', 'serie' => $pt->serie ?? '', 'observacao' => $pt->observacao ?? ''], JSON_UNESCAPED_UNICODE);
                                    } ?>
                                    <a href="#" class="inline-flex min-h-8 items-center rounded-md px-2 text-caption font-medium focus-visible:outline-3 focus-visible:outline-ring <?= e($classePonto($pontos_status[$pt->status]['classe'] ?? '')) ?>" data-ponto-detalhes="<?= (int) $pt->idPonto ?>"<?= $editar !== '' ? ' data-ponto-editar="' . e($editar) . '"' : '' ?> title="<?= e($dica) ?>" aria-label="Detalhes de <?= e($dica) ?>"><?= e($pt->identificacao) ?></a>
                                <?php } ?>
                            </div>
                        </div>
                    <?php } ?>
                </div>
                <ul class="flex flex-wrap gap-x-4 gap-y-1 text-caption text-muted" aria-label="Legenda das cores">
                    <?php foreach ($pontos_status as $k => $st) { ?>
                        <li class="inline-flex items-center gap-1.5"><span class="size-3 rounded-sm <?= e($classePonto($st['classe'] ?? '')) ?>"></span><?= e($st['rotulo']) ?> <b class="text-text"><?= e((int) ($pontos_resumo['por_status'][$k] ?? 0)) ?></b></li>
                    <?php } ?>
                </ul>
                <p class="text-caption text-muted">
                    <?php if ((float) $pontos_resumo['cabo_m'] > 0) { ?>Cabo passado: <b class="text-text"><?= e($fmt($pontos_resumo['cabo_m'])) ?> m</b>. <?php } ?>
                    Clique em um ponto para ver os detalhes. O status é atualizado na aba <a href="#pontos" class="underline" data-ir-aba="pontos">Pontos</a>.
                </p>
            <?php } else { ?>
                <?= component('empty-state', [
                    'title' => 'Nenhum ponto ainda',
                    'message' => 'Cadastre câmeras, leitores e tomadas para acompanhar cada um até o teste.',
                    'icon' => 'camera',
                    'action' => $ptEdita ? component('button', ['label' => 'Adicionar pontos', 'icon' => 'plus', 'attrs' => ['data-modal-abrir' => 'modal-lote']]) : null,
                    'class' => 'border-0',
                ]) ?>
            <?php } ?>
        </section>

        <section class="<?= e($cartao) ?>" aria-labelledby="pj-t-prog">
            <h2 id="pj-t-prog" class="<?= e($cartaoTit) ?>">Progresso</h2>
            <div class="flex items-center gap-3">
                <span class="font-display text-heading-lg text-text"><?= e($fmt($obra->percentual_concluido)) ?>%</span>
                <progress class="h-2.5 flex-1" max="100" value="<?= (int) round(max(0, min(100, (float) $obra->percentual_concluido))) ?>" aria-label="Progresso do projeto"></progress>
            </div>
            <p class="text-caption text-muted">Média das etapas pelo peso<?php if ($pontos_resumo['total'] > 0) { ?>; pontos: <?= (int) $ptTestados ?> de <?= (int) $pontos_resumo['total'] ?> testados<?php } ?>.</p>
            <dl class="<?= e($dl) ?>">
                <dt class="text-muted">Início previsto</dt><dd class="text-text"><?= e($data_br($obra->data_inicio_prevista)) ?></dd>
                <dt class="text-muted">Fim previsto</dt><dd class="text-text"><?= e($data_br($obra->data_fim_prevista)) ?> <?= component('pill-status', ['label' => (string) $prazo['texto'], 'variant' => $variante((string) $prazo['classe']), 'dot' => false]) ?></dd>
                <dt class="text-muted">Início real</dt><dd class="text-text"><?= e($data_br($obra->data_inicio_real)) ?></dd>
                <dt class="text-muted">Fim real</dt><dd class="text-text"><?= e($data_br($obra->data_fim_real)) ?></dd>
            </dl>
        </section>

        <section class="<?= e($cartao) ?>" aria-labelledby="pj-t-contr">
            <h2 id="pj-t-contr" class="<?= e($cartaoTit) ?>">Dados do contrato</h2>
            <dl class="<?= e($dl) ?>">
                <dt class="text-muted">Contrato nº</dt><dd class="text-text"><?= e($obra->contrato_numero ?: '—') ?></dd>
                <dt class="text-muted">Tipo de projeto</dt><dd class="text-text"><?= e($obra->tipo_obra ?: '—') ?></dd>
                <dt class="text-muted">Cliente</dt><dd class="text-text"><?= e($obra->nomeCliente ?: '—') ?></dd>
                <dt class="text-muted">Endereço</dt><dd class="text-text"><?= e($endereco ?: '—') ?></dd>
                <dt class="text-muted">Observações</dt><dd class="text-text"><?= $obra->observacoes ? nl2br(e($obra->observacoes)) : '—' ?></dd>
            </dl>
        </section>
    </div>

    <div class="flex flex-col gap-4">
        <section class="<?= e($cartao) ?>" id="equipe" aria-labelledby="pj-t-equipe">
            <div class="flex items-center justify-between gap-2">
                <h2 id="pj-t-equipe" class="<?= e($cartaoTit) ?>">Equipe</h2>
                <?php if ($perm('cObraEquipe')) { ?><?= component('link', ['label' => 'Gerenciar equipes', 'href' => site_url('obraequipe'), 'class' => 'text-caption']) ?><?php } ?>
            </div>
            <p class="text-caption text-muted">Só quem está aqui (e o técnico responsável) pode registrar a execução.</p>
            <ul class="flex flex-col divide-y divide-border">
                <?php if (! $usuarios_projeto) { ?><li class="py-2 text-body-md text-muted">Nenhum técnico vinculado.</li><?php } ?>
                <?php foreach ($usuarios_projeto as $u) { ?>
                    <li class="flex items-center justify-between gap-2 py-2">
                        <span class="text-body-md text-text"><?= e($u->nome ?: '—') ?><small class="block text-caption text-muted"><?= e($u->email ?: '') ?></small></span>
                        <?php if ($ptEdita) { ?><?= component('button', ['label' => 'Desvincular ' . $u->nome, 'icon' => 'user-x', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'class' => 'hover:text-danger-ink', 'attrs' => ['data-modal-abrir' => 'desvincular-usuario', 'data-valor-id' => (string) (int) $u->idObraUsuario, 'data-valor-nome' => (string) $u->nome]]) ?><?php } ?>
                    </li>
                <?php } ?>
            </ul>
            <?php if ($ptEdita) { ?>
                <form action="<?= e(site_url('obras/vincularUsuario')) ?>" method="post" class="flex items-end gap-2">
                    <?= componenteConteudo($csrf) ?>
                    <input type="hidden" name="obra_id" value="<?= (int) $obra->idObra ?>">
                    <div class="flex-1"><?= component('select', ['name' => 'usuario_id', 'id' => 'pj-usuario-id', 'label' => 'Vincular técnico', 'placeholder' => 'Escolha um técnico', 'options' => $opcoesTecnicosDisp, 'required' => true]) ?></div>
                    <?= component('button', ['label' => 'Vincular', 'icon' => 'plus', 'variant' => 'outline', 'type' => 'submit', 'class' => 'min-h-11']) ?>
                </form>
            <?php } ?>
            <?php if ($equipes) { ?>
                <h3 class="text-label-md text-text">Equipes alocadas</h3>
                <ul class="flex flex-col divide-y divide-border">
                    <?php foreach ($equipes as $q) { ?>
                        <li class="flex items-center justify-between gap-2 py-2"><span class="text-body-md text-text"><?= e($q->nome) ?><small class="block text-caption text-muted">Encarregado: <?= e($q->encarregado ?: '—') ?><?= e($q->data_inicio ? ', desde ' . $data_br($q->data_inicio) : '') ?></small></span><?= component('pill-status', ['label' => $q->ativo ? 'Ativa' : 'Inativa', 'variant' => $q->ativo ? 'success' : 'neutral']) ?></li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </section>

        <section class="<?= e($cartao) ?>" aria-labelledby="pj-t-os">
            <div class="flex items-center justify-between gap-2">
                <h2 id="pj-t-os" class="<?= e($cartaoTit) ?>">OS recentes</h2>
                <?php if ($os_vinculadas) { ?><a href="#execucao" class="text-caption underline" data-ir-aba="execucao">Ver todas (<?= count($os_vinculadas) ?>)</a><?php } ?>
            </div>
            <?php if (! $os_vinculadas) { ?>
                <?= component('empty-state', [
                    'title' => 'Nenhuma OS ainda',
                    'message' => ($planOk && $etapas) ? 'Gere uma OS para cada etapa.' : null,
                    'icon' => 'file-text',
                    'action' => ($planOk && $etapas) ? component('button', ['label' => 'Gerar OS das etapas', 'icon' => 'plus', 'variant' => 'outline', 'attrs' => ['data-modal-abrir' => 'modal-os-lote']]) : null,
                    'class' => 'border-0',
                ]) ?>
            <?php } else { ?>
                <ul class="flex flex-col divide-y divide-border">
                    <?php foreach (array_slice(array_reverse($os_vinculadas), 0, 5) as $o) { ?>
                        <li class="flex items-center justify-between gap-2 py-2">
                            <span class="text-body-md text-text"><?= component('link', ['label' => 'OS #' . (int) $o->idOs, 'href' => site_url('os/visualizar/' . (int) $o->idOs)]) ?><small class="block text-caption text-muted"><?= e(($o->tecnico ?: 'Sem técnico') . ($o->etapa_nome ? ', ' . $o->etapa_nome : '')) ?></small></span>
                            <?= component('pill-status', ['label' => (string) ($o->status ?: '—'), 'variant' => $coresOs[$o->status] ?? 'neutral']) ?>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </section>
    </div>
</div>
