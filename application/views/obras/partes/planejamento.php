<?php
/**
 * Aba Planejamento: etapas, itens previstos de cada etapa e OS geradas.
 * Incluída por obras/visualizar.php (compartilha as variáveis e os helpers dele).
 */
$podeCrono = $perm('eObraCronograma');
$padraoOk = $perm('eObras') && trim((string) $obra->tipo_obra) !== '';
$campoItem = 'h-10 rounded-md border border-input bg-field px-2 text-body-md text-text';
$colsPlan = 4 + (! empty($plan_ativo) ? 2 : 0) + 2 + ($podeCrono ? 1 : 0);
?>
<div class="flex flex-col gap-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <h2 class="text-heading-md text-text">Etapas <?php if ($etapas) { ?><small class="text-caption font-normal text-muted"><?= count($etapas) ?> no total<?= $etapasSemOs && ! empty($plan_ativo) ? ', ' . count($etapasSemOs) . ' sem OS' : '' ?></small><?php } ?></h2>
        <div class="flex flex-wrap gap-2">
            <?php if ($podeCrono) { ?><?= component('button', ['label' => 'Nova etapa', 'icon' => 'plus', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'modal-etapa']]) ?><?php } ?>
            <?php if ($padraoOk) { ?>
                <form action="<?= e(site_url('obras/aplicarEtapasPadrao')) ?>" method="post" class="inline">
                    <?= componenteConteudo($csrf) ?>
                    <input type="hidden" name="obra_id" value="<?= (int) $obra->idObra ?>">
                    <?= component('button', ['label' => 'Criar etapas padrão', 'icon' => 'plus', 'variant' => 'outline', 'size' => 'sm', 'type' => 'button', 'attrs' => ['data-confirmar-envio' => 'Criar as etapas padrão para "' . $obra->tipo_obra . '"? As que já existem não são repetidas.']]) ?>
                </form>
            <?php } ?>
            <?php if ($planOk && $etapas) { ?><?= component('button', ['label' => 'Gerar OS das etapas sem OS', 'icon' => 'file-text', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'modal-os-lote']]) ?><?php } ?>
        </div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-border bg-surface">
        <table class="w-full text-left text-body-md">
            <caption class="sr-only">Etapas do projeto</caption>
            <thead class="bg-surface-subtle text-caption text-muted">
                <tr>
                    <th scope="col" class="px-2 py-2">Nº</th><th scope="col" class="px-2 py-2">Etapa</th><th scope="col" class="px-2 py-2">Peso</th><th scope="col" class="px-2 py-2">Valor previsto</th>
                    <?php if (! empty($plan_ativo)) { ?><th scope="col" class="px-2 py-2">Materiais e serviços</th><th scope="col" class="px-2 py-2">OS</th><?php } ?>
                    <th scope="col" class="px-2 py-2">Datas</th><th scope="col" class="px-2 py-2">Progresso</th>
                    <?php if ($podeCrono) { ?><th scope="col" class="px-2 py-2"><span class="sr-only">Ações</span></th><?php } ?>
                </tr>
            </thead>
            <tbody>
                <?php if (! $etapas) { ?>
                    <tr><td colspan="<?= (int) $colsPlan ?>">
                        <?php if ($padraoOk) {
                            $acaoVazia = component('button', ['label' => 'Criar etapas padrão', 'icon' => 'plus', 'type' => 'button', 'attrs' => ['data-modal-abrir' => 'etapas-padrao']]);
                        } elseif ($podeCrono) {
                            $acaoVazia = component('button', ['label' => 'Nova etapa', 'icon' => 'plus', 'attrs' => ['data-modal-abrir' => 'modal-etapa']]);
                        } else {
                            $acaoVazia = null;
                        } ?>
                        <?= component('empty-state', ['title' => 'Nenhuma etapa ainda', 'message' => 'As etapas dividem o trabalho e dão o peso de cada parte no progresso.', 'icon' => 'list', 'action' => $acaoVazia, 'class' => 'border-0']) ?>
                    </td></tr>
                <?php } ?>
                <?php foreach ($etapas as $e) {
                    $osEt = $osPorEtapa[$e->idEtapa] ?? [];
                    $itEt = $itensPorEtapa[$e->idEtapa] ?? [];
                    $iniOs = $data_br($e->data_inicio_prevista) === '—' ? '' : (string) $e->data_inicio_prevista;
                    $sugEtapa = $etapasSugestoesConcluir[$e->idEtapa] ?? null;
                    ?>
                    <tr class="border-t border-border align-top">
                        <td class="px-2 py-2 text-muted"><?= e($e->codigo_eap) ?></td>
                        <td class="px-2 py-2"><strong class="font-medium text-text"><?= e($e->nome) ?></strong></td>
                        <td class="px-2 py-2 whitespace-nowrap"><?= e($fmt($e->peso_percentual)) ?>%</td>
                        <td class="px-2 py-2 whitespace-nowrap">R$ <?= e($fmt($e->valor_previsto)) ?></td>
                        <?php if (! empty($plan_ativo)) { ?>
                            <td class="px-2 py-2">
                                <?php if ($planOk || $itEt) { ?>
                                    <a href="#" data-itens-toggle="itens-etapa-<?= (int) $e->idEtapa ?>" aria-expanded="false" class="inline-flex items-center gap-1 text-text underline focus-visible:outline-3 focus-visible:outline-ring"><?= icon('chevron-down', ['class' => 'size-4']) ?><?= count($itEt) ?> <?= count($itEt) === 1 ? 'item' : 'itens' ?><?= e($itEt ? ', R$ ' . $fmt($totaisPrevistos[$e->idEtapa] ?? 0) : '') ?></a>
                                    <?php if ($itEt) { ?><small class="block text-caption text-muted"><?= e(implode(', ', array_map(fn ($i) => ((object) $i)->descricao, array_slice($itEt, 0, 2))) . (count($itEt) > 2 ? ' e mais ' . (count($itEt) - 2) : '')) ?></small><?php } ?>
                                <?php } else { ?>—<?php } ?>
                            </td>
                            <td class="px-2 py-2">
                                <div class="flex flex-wrap items-center gap-1">
                                    <?php foreach ($osEt as $oe) {
                                        $oe = (object) $oe; ?>
                                        <a href="<?= e(site_url('os/visualizar/' . (int) $oe->idOs)) ?>" title="<?= e(($oe->status ?? '') . (! empty($oe->tecnico_nome) ? ' - ' . $oe->tecnico_nome : '')) ?>" class="focus-visible:outline-3 focus-visible:outline-ring"><?= component('pill-status', ['label' => '#' . (int) $oe->idOs . ' ' . ($oe->status ?? ''), 'variant' => $coresOs[$oe->status ?? ''] ?? 'neutral', 'dot' => false]) ?></a>
                                    <?php } ?>
                                    <?php if ($planOk) { ?>
                                        <?= component('button', ['label' => $osEt ? 'Gerar outra' : 'Gerar OS', 'icon' => $osEt ? null : 'plus', 'variant' => $osEt ? 'ghost' : 'outline', 'size' => 'sm', 'type' => 'button', 'attrs' => ['data-modal-abrir' => 'modal-os-etapa', 'data-valor-etapa' => (string) (int) $e->idEtapa, 'data-valor-nome' => (string) $e->nome, 'data-valor-inicio' => $iniOs]]) ?>
                                    <?php } elseif (! $osEt) { ?>—<?php } ?>
                                </div>
                            </td>
                        <?php } ?>
                        <td class="px-2 py-2 whitespace-nowrap"><?= e($data_br($e->data_inicio_prevista)) ?><br><small class="text-caption text-muted">até <?= e($data_br($e->data_fim_prevista)) ?></small></td>
                        <td class="px-2 py-2">
                            <progress class="h-2 w-24" max="100" value="<?= (int) round(max(0, min(100, (float) $e->percentual_concluido))) ?>" aria-label="Progresso da etapa <?= e($e->nome) ?>"></progress>
                            <small class="block text-caption text-muted"><?= e($fmt($e->percentual_concluido)) ?>%</small>
                        </td>
                        <?php if ($podeCrono) { ?>
                            <td class="px-2 py-2 whitespace-nowrap">
                                <?= component('button', ['label' => 'Editar etapa ' . $e->nome, 'icon' => 'pencil', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'type' => 'button', 'attrs' => [
                                        'data-modal-abrir' => 'modal-etapa', 'data-valor-id' => (string) (int) $e->idEtapa, 'data-valor-codigo' => (string) $e->codigo_eap, 'data-valor-nome' => (string) $e->nome,
                                        'data-valor-peso' => (string) $e->peso_percentual, 'data-valor-valor' => (string) $e->valor_previsto, 'data-valor-pct' => (string) $e->percentual_concluido,
                                        'data-valor-inicio' => (string) $e->data_inicio_prevista, 'data-valor-fim' => (string) $e->data_fim_prevista,
                                ]]) ?>
                                <?= component('button', ['label' => 'Excluir etapa ' . $e->nome, 'icon' => 'trash-2', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'type' => 'button', 'class' => 'hover:text-danger-ink', 'attrs' => ['data-modal-abrir' => 'excluir-etapa', 'data-valor-id' => (string) (int) $e->idEtapa, 'data-valor-nome' => (string) $e->nome]]) ?>
                            </td>
                        <?php } ?>
                    </tr>
                    <?php if ($sugEtapa && $e->status !== 'concluida') { ?>
                        <tr class="border-t border-border bg-warning-soft">
                            <td colspan="<?= (int) $colsPlan ?>" class="px-3 py-3">
                                <p class="inline-flex items-center gap-2 text-body-md text-warning-ink"><?= icon('triangle-alert', ['class' => 'size-5']) ?>Todas as OS desta etapa terminaram, mas <?= (int) $sugEtapa['pontos_pendentes'] ?> ponto(s) ainda não foram testados.</p>
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    <?= component('button', ['label' => 'Ver pontos pendentes', 'icon' => 'camera', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('obras/visualizar/' . (int) $obra->idObra) . '?pt_etapa=' . (int) $e->idEtapa . '#pontos']) ?>
                                    <?php if ($podeCrono) { ?>
                                        <form action="<?= e(site_url('obras/salvarEtapa')) ?>" method="post" class="inline">
                                            <?= componenteConteudo($csrf) ?>
                                            <?php foreach (['obra_id' => (int) $obra->idObra, 'idEtapa' => (int) $e->idEtapa, 'codigo_eap' => (string) $e->codigo_eap, 'nome' => (string) $e->nome, 'peso_percentual' => (float) $e->peso_percentual, 'valor_previsto' => (float) $e->valor_previsto, 'percentual_concluido' => 100, 'data_inicio_prevista' => (string) $e->data_inicio_prevista, 'data_fim_prevista' => (string) $e->data_fim_prevista, 'status' => 'concluida'] as $nome => $valor) { ?>
                                                <input type="hidden" name="<?= e($nome) ?>" value="<?= e((string) $valor) ?>">
                                            <?php } ?>
                                            <?= component('button', ['label' => 'Concluir etapa assim mesmo', 'icon' => 'circle-check', 'size' => 'sm', 'type' => 'button', 'attrs' => ['data-confirmar-envio' => 'Concluir esta etapa mesmo com pontos pendentes?']]) ?>
                                        </form>
                                    <?php } ?>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if (! empty($plan_ativo) && ($planOk || $itEt)) { ?>
                        <tr id="itens-etapa-<?= (int) $e->idEtapa ?>" hidden class="border-t border-border bg-surface-subtle">
                            <td colspan="<?= (int) $colsPlan ?>" class="px-3 py-3">
                                <strong class="text-label-md text-text">Materiais e serviços de "<?= e($e->nome) ?>"</strong>
                                <table class="mt-2 w-full text-left text-body-md">
                                    <thead class="text-caption text-muted"><tr><th class="py-1 pr-2">Tipo</th><th class="py-1 pr-2">Descrição</th><th class="py-1 pr-2">Qtd</th><th class="py-1 pr-2">Preço</th><th class="py-1 pr-2">Subtotal</th><?php if ($planOk) { ?><th class="py-1"><span class="sr-only">Ações</span></th><?php } ?></tr></thead>
                                    <tbody>
                                        <?php if (! $itEt) { ?><tr><td colspan="6" class="py-2 text-caption text-muted">Nenhum item previsto. Adicione abaixo o que será usado nesta etapa.</td></tr><?php } ?>
                                        <?php foreach ($itEt as $it) {
                                            $it = (object) $it; ?>
                                            <tr class="border-t border-border">
                                                <td class="py-1.5 pr-2"><?= $it->tipo === 'servico' ? 'Serviço' : 'Produto' ?></td>
                                                <td class="py-1.5 pr-2"><?= e($it->descricao) ?></td>
                                                <td class="py-1.5 pr-2"><?= e($fmt($it->quantidade)) ?></td>
                                                <td class="py-1.5 pr-2">R$ <?= e($fmt($it->preco)) ?></td>
                                                <td class="py-1.5 pr-2">R$ <?= e($fmt($it->subtotal)) ?></td>
                                                <?php if ($planOk) { ?>
                                                    <td class="py-1.5">
                                                        <form action="<?= e(site_url('obras/excluirItemEtapa')) ?>" method="post">
                                                            <?= componenteConteudo($csrf) ?>
                                                            <input type="hidden" name="obra_id" value="<?= (int) $obra->idObra ?>">
                                                            <input type="hidden" name="idItem" value="<?= (int) $it->idItem ?>">
                                                            <?= component('button', ['label' => 'Remover item', 'icon' => 'trash-2', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'type' => 'button', 'class' => 'hover:text-danger-ink', 'attrs' => ['data-confirmar-envio' => 'Remover este item previsto?']]) ?>
                                                        </form>
                                                    </td>
                                                <?php } ?>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                                <?php if ($planOk) { ?>
                                    <form action="<?= e(site_url('obras/salvarItemEtapa')) ?>" method="post" data-form-item data-url-busca="<?= e(site_url('obras/autoCompleteItem')) ?>" class="mt-3 flex flex-wrap items-end gap-2">
                                        <?= componenteConteudo($csrf) ?>
                                        <input type="hidden" name="obra_id" value="<?= (int) $obra->idObra ?>">
                                        <input type="hidden" name="etapa_id" value="<?= (int) $e->idEtapa ?>">
                                        <input type="hidden" name="referencia_id" data-item-ref>
                                        <label class="flex flex-col gap-1 text-caption text-muted">Tipo
                                            <select name="tipo" data-item-tipo aria-label="Tipo do item" class="<?= e($campoItem) ?>"><option value="produto">Produto</option><option value="servico">Serviço</option></select>
                                        </label>
                                        <label class="relative flex min-w-56 flex-1 flex-col gap-1 text-caption text-muted">Produto ou serviço
                                            <input type="text" data-item-busca placeholder="Buscar produto ou serviço" autocomplete="off" aria-label="Buscar item" class="<?= e($campoItem) ?>">
                                            <div data-item-lista hidden class="absolute inset-x-0 top-full z-30 mt-1 max-h-60 divide-y divide-border overflow-y-auto rounded-lg border border-border bg-surface shadow-overlay"></div>
                                        </label>
                                        <label class="flex flex-col gap-1 text-caption text-muted">Qtd
                                            <input type="text" name="quantidade" value="1" aria-label="Quantidade" class="<?= e($campoItem) ?> w-20">
                                        </label>
                                        <label class="flex flex-col gap-1 text-caption text-muted">Preço
                                            <input type="text" name="preco" data-item-preco placeholder="Preço" aria-label="Preço (opcional)" class="<?= e($campoItem) ?> w-28">
                                        </label>
                                        <?= component('button', ['label' => 'Adicionar item', 'icon' => 'plus', 'variant' => 'outline', 'size' => 'sm', 'type' => 'submit', 'class' => 'min-h-10']) ?>
                                        <p data-item-erro role="alert" hidden class="w-full text-caption text-danger-ink"></p>
                                    </form>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>
