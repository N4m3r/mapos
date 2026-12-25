<?php
/**
 * Seção de formulário da versão anterior (widget-box com título e campos): um
 * cartão com cabeçalho (ícone + título) e o corpo com os campos. Combine com
 * `label_pos => 'left'` nos campos para o formulário horizontal do fork.
 *
 *     component('form-section', ['title' => 'Dados do cliente', 'icon' => 'user', 'body' => [
 *         component('input', ['name' => 'nome', 'label' => 'Nome', 'label_pos' => 'left']),
 *     ]])
 *
 * O corpo empilha os campos com 16px de intervalo.
 *
 * @var string                       $title
 * @var string|null                  $icon
 * @var string|null                  $subtitle
 * @var string|HtmlSeguro|array|null $body
 * @var string|HtmlSeguro|array|null $actions Ao lado do título
 * @var string|null                  $id
 * @var string                       $class
 * @var array                        $attrs
 */
$idTitulo = $id !== null ? $id . '-titulo' : null;
$atributos = [
    'id' => $id,
    'aria-labelledby' => $idTitulo,
    'class' => componenteClasses('overflow-hidden rounded-lg border border-border bg-surface text-text shadow-card', $class),
];
?>
<section<?= componenteAtributos(componenteMesclarAtributos($atributos, $attrs)) ?>>
    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-border bg-surface-subtle px-4 py-2.5">
        <div class="flex min-w-0 items-center gap-2">
            <?php if ($icon !== null) { ?><?= icon($icon, ['class' => 'size-4.5 shrink-0 text-muted']) ?><?php } ?>
            <div class="min-w-0">
                <h2<?= componenteAtributos(['id' => $idTitulo]) ?> class="text-heading-sm text-text"><?= e($title) ?></h2>
                <?php if ($subtitle !== null) { ?><p class="text-caption text-muted"><?= e($subtitle) ?></p><?php } ?>
            </div>
        </div>
        <?php if ($actions !== null) { ?><div class="flex flex-wrap items-center gap-2"><?= componenteConteudo($actions) ?></div><?php } ?>
    </header>
    <?php if ($body !== null) { ?>
        <div class="flex flex-col gap-4 p-4"><?= componenteConteudo($body) ?></div>
    <?php } ?>
</section>
