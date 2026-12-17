<?php
/**
 * Contagem de um inventário. O filtro, a diferença ao vivo e o Enter para o
 * próximo campo ficam em assets/js/modules/inventarios/contar.js.
 *
 * @var object       $inventario
 * @var list<object> $itens
 * @var bool         $podeEditar
 */
$numero = static fn ($valor) => $valor === null ? '' : rtrim(rtrim(number_format((float) $valor, 3, ',', ''), '0'), ',');
$aberto = $inventario->status === 'aberto';
$variante = ['aberto' => 'warning', 'finalizado' => 'success'][$inventario->status] ?? 'neutral';
$token = e($this->security->get_csrf_token_name());
$hash = e($this->security->get_csrf_hash());
$th = 'px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-muted uppercase';
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('inventarios/contar') ?>>
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Inventário #<?= (int) $inventario->id ?> - <?= e($inventario->descricao) ?></h1>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-caption text-muted">
                <?= component('pill-status', ['label' => ucfirst((string) $inventario->status), 'variant' => $variante]) ?>
                Digite as quantidades contadas. Você pode salvar e continuar depois.
            </p>
        </div>
        <?= component('button', ['label' => 'Inventários', 'icon' => 'chevron-left', 'variant' => 'ghost', 'href' => site_url('inventarios')]) ?>
    </header>

    <div class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-[minmax(0,1fr)_auto]">
        <?= component('input', ['name' => 'filtroInventario', 'id' => 'filtroInventario', 'label' => 'Filtrar por nome ou código', 'type' => 'search', 'autocomplete' => 'off', 'attrs' => ['data-inv-filtro' => true]]) ?>
        <?= component('checkbox', ['name' => 'soDiferencas', 'label' => 'Só diferenças', 'attrs' => ['data-inv-so-diferencas' => true]]) ?>
        <?php if ($aberto) { ?>
            <p class="text-caption text-muted sm:col-span-2">"Sistema" é o estoque na abertura; a diferença é calculada sobre o estoque atual ao finalizar. Enter passa para o próximo produto.</p>
        <?php } ?>
    </div>

    <form action="<?= e(site_url('inventarios/salvar/' . (int) $inventario->id)) ?>" method="post" id="formInventario" novalidate class="flex flex-col gap-4">
        <input type="hidden" name="<?= e($token) ?>" value="<?= e($hash) ?>">
        <div class="overflow-x-auto rounded-xl border border-border bg-surface">
            <table class="w-full border-collapse text-body-md text-text" id="tabelaInventario">
                <caption class="sr-only">Produtos do inventário</caption>
                <thead class="bg-surface-subtle">
                    <tr>
                        <th scope="col" class="<?= e($th) ?>">Código</th>
                        <th scope="col" class="<?= e($th) ?>">Produto</th>
                        <th scope="col" class="<?= e($th) ?>">Un.</th>
                        <th scope="col" class="<?= e($th) ?> text-right">Sistema</th>
                        <th scope="col" class="<?= e($th) ?> text-right">Atual</th>
                        <th scope="col" class="<?= e($th) ?> text-right">Contado</th>
                        <th scope="col" class="<?= e($th) ?> text-right"><?= $aberto ? 'Diferença' : 'Ajuste' ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <?php foreach ($itens as $item) {
                        $diferenca = $aberto
                            ? ($item->contado === null ? null : (float) $item->contado - (float) $item->estoque_atual)
                            : ($item->ajuste === null ? null : (float) $item->ajuste); ?>
                        <tr class="hover:bg-surface-subtle" data-busca="<?= e(mb_strtolower($item->descricao . ' ' . $item->codDeBarra)) ?>" data-diferenca="<?= $diferenca ? 1 : 0 ?>">
                            <td class="px-3 py-2 whitespace-nowrap"><?= e($item->codDeBarra) ?></td>
                            <td class="px-3 py-2"><?= e($item->descricao) ?></td>
                            <td class="px-3 py-2"><?= e($item->unidade) ?></td>
                            <td class="px-3 py-2 text-right tabular-nums"><?= e($numero($item->estoque_sistema)) ?></td>
                            <td class="px-3 py-2 text-right tabular-nums"><?= e($numero($item->estoque_atual)) ?></td>
                            <td class="px-3 py-2 text-right">
                                <?php if ($podeEditar) { ?>
                                    <input type="text" inputmode="decimal" name="contado[<?= (int) $item->produtos_id ?>]" value="<?= e($numero($item->contado)) ?>"
                                           aria-label="Quantidade contada de <?= e($item->descricao) ?>"
                                           data-atual="<?= e((string) (float) $item->estoque_atual) ?>"
                                           class="campo-contado block w-24 rounded-sm border border-input bg-field px-2 py-1.5 text-right text-body-md text-text tabular-nums focus:outline-3 focus:outline-offset-0 focus:outline-ring focus:shadow-field-focus">
                                <?php } else { ?>
                                    <?= $item->contado === null ? '<span class="text-muted">-</span>' : e($numero($item->contado)) ?>
                                <?php } ?>
                            </td>
                            <td class="celula-diferenca px-3 py-2 text-right tabular-nums" data-inv-diferenca>
                                <?php if ($diferenca !== null && $diferenca != 0) { ?>
                                    <?= component('pill-status', ['label' => ($diferenca > 0 ? '+' : '') . $numero($diferenca), 'variant' => $diferenca < 0 ? 'danger' : 'success', 'dot' => false]) ?>
                                <?php } elseif ($diferenca !== null) { ?>
                                    <span class="text-muted">0</span>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <?php if ($podeEditar) { ?>
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <?= component('button', ['label' => 'Cancelar inventário', 'variant' => 'ghost', 'class' => 'hover:text-danger-ink', 'attrs' => ['data-modal-abrir' => 'cancelar-inventario']]) ?>
                <?= component('button', ['label' => 'Salvar contagem', 'variant' => 'outline', 'icon' => 'save', 'type' => 'submit']) ?>
                <?= component('button', ['label' => 'Finalizar e ajustar estoque', 'icon' => 'check', 'attrs' => ['data-modal-abrir' => 'finalizar-inventario']]) ?>
            </div>
        <?php } ?>
    </form>

    <?php if ($podeEditar) { ?>
        <form id="form-cancelar-inventario" action="<?= e(site_url('inventarios/cancelar/' . (int) $inventario->id)) ?>" method="post" hidden>
            <input type="hidden" name="<?= e($token) ?>" value="<?= e($hash) ?>">
        </form>
        <?= component('modal-confirm', [
            'id' => 'cancelar-inventario',
            'title' => 'Cancelar este inventário?',
            'message' => 'Nenhum estoque será alterado.',
            'confirm_label' => 'Cancelar inventário',
            'cancel_label' => 'Voltar',
            'confirm_attrs' => ['form' => 'form-cancelar-inventario'],
        ]) ?>
        <?= component('modal-confirm', [
            'id' => 'finalizar-inventario',
            'title' => 'Finalizar o inventário?',
            'message' => 'O estoque dos produtos contados será ajustado para o valor contado.',
            'confirm_label' => 'Finalizar e ajustar',
            'icon' => 'check',
            'confirm_attrs' => ['form' => 'formInventario', 'name' => 'finalizar', 'value' => '1'],
        ]) ?>
    <?php } ?>
</div>
