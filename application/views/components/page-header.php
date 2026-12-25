<?php
/**
 * Cabeçalho de página da versão anterior: ícone + título em negrito à esquerda,
 * subtítulo cinza embaixo e, à direita, os botões de ação coloridos.
 *
 *     component('page-header', [
 *         'icon' => 'file-text',
 *         'title' => 'Ordens de Serviço',
 *         'subtitle' => 'Acompanhe os serviços em andamento.',
 *         'actions' => [
 *             component('button', ['label' => 'Nova OS', 'icon' => 'plus', 'variant' => 'success', 'href' => site_url('os/adicionar')]),
 *             component('button', ['label' => 'Agenda', 'icon' => 'calendar', 'variant' => 'teal', 'href' => site_url('agenda')]),
 *         ],
 *     ])
 *
 * O actions aceita HtmlSeguro (ou lista) como os slots dos outros componentes.
 *
 * @var string                       $title
 * @var string|null                  $subtitle
 * @var string|null                  $icon
 * @var string|HtmlSeguro|array|null $actions
 * @var HtmlSeguro|array|null         $badge    Selo(s) ao lado do título (saída de component('pill-status'); lista aceita)
 * @var string|null                  $id
 * @var string                       $class
 * @var array                        $attrs
 */
$atributos = [
    'id' => $id,
    'class' => componenteClasses('mb-3 flex flex-wrap items-start justify-between gap-x-4 gap-y-3', $class),
];
?>
<header<?= componenteAtributos(componenteMesclarAtributos($atributos, $attrs)) ?>>
    <div class="min-w-0">
        <h1 class="flex items-center gap-2 text-heading-md text-text">
            <?php if ($icon !== null) { ?><?= icon($icon, ['class' => 'size-6 shrink-0 text-muted']) ?><?php } ?>
            <span class="min-w-0 [overflow-wrap:anywhere]"><?= e($title) ?></span>
            <?php if ($badge !== null) { ?><span class="flex flex-wrap items-center gap-1.5 text-base font-normal"><?= componenteConteudo($badge) ?></span><?php } ?>
        </h1>
        <?php if ($subtitle !== null) { ?><p class="mt-1 text-caption text-muted"><?= e($subtitle) ?></p><?php } ?>
    </div>
    <?php if ($actions !== null) { ?>
        <div class="flex flex-wrap items-center gap-2"><?= componenteConteudo($actions) ?></div>
    <?php } ?>
</header>
