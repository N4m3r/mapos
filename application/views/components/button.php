<?php
/**
 * Botão, ou link com aparência de botão quando href é informado.
 *
 * @var string      $label     Texto do botão (com icon_only, vira texto para leitor de tela)
 * @var string      $variant   primary | outline | ghost | danger | inverted | ghost-on-dark | link
 *                             | success | teal | orange | blue | dark | red | info | warning
 *                             (DESIGN.md: um primary por tela; inverted e ghost-on-dark só sobre fundo escuro;
 *                             success..red são os botões coloridos da versão anterior, info = teal, warning = orange)
 * @var string|null $tone      Ícone de ação colorido, sem fundo (só com icon_only): view | edit | delete | print | whatsapp | more
 * @var string      $size      sm | md | lg
 * @var string      $type      button | submit | reset (ignorado com href)
 * @var string|null $href      Renderiza <a> em vez de <button>
 * @var string|null $icon      Ícone Lucide do sprite, ex. plus (ver icone_helper.php)
 * @var bool        $block     Largura total (telas de campo do técnico)
 * @var bool        $icon_only Mostra só o ícone; o label continua acessível
 * @var bool        $disabled
 * @var string|null $name
 * @var string|null $value
 * @var string|null $id
 * @var string      $class     Classes extras
 * @var array       $attrs     Atributos extras (ex. data-modal-abrir)
 */
$variantes = [
    // DESIGN.md button-primary: rótulo sempre ink (6,00:1), nunca branco.
    'primary' => 'rounded-sm border border-transparent bg-primary text-on-primary text-button-cap hover:bg-primary-hover active:bg-primary-pressed',
    'outline' => 'rounded-sm border border-input bg-surface text-text text-button-cap-light hover:bg-surface-subtle dark:border-input',
    'ghost' => 'rounded-sm border border-transparent bg-transparent text-muted text-button-cap-light hover:bg-surface-subtle hover:text-text',
    // Só ações destrutivas, de preferência dentro de modal-confirm.
    'danger' => 'rounded-sm border border-transparent bg-danger text-on-dark text-button-cap hover:opacity-90 active:bg-danger-ink',
    // Sobre fundo escuro (telas de entrada): branco com ink.
    'inverted' => 'rounded-sm border border-transparent bg-on-dark text-ink text-button-cap shadow-elev-1 active:bg-press-light active:text-ink-press active:shadow-elev-4',
    // DESIGN.md button-ghost-on-dark: raio xl (12px) e padding sm (8px); a altura de 44px no celular vem do tamanho.
    'ghost-on-dark' => 'rounded-xl border border-transparent bg-on-dark-faint text-on-dark text-button-cap hover:bg-on-dark/25',
    // Botões coloridos da versão anterior (DESIGN.md, Action colors): vários por tela são permitidos.
    'success' => 'rounded-sm border border-transparent bg-act-success text-act-success-on text-button-cap hover:brightness-95 active:brightness-90',
    'teal' => 'rounded-sm border border-transparent bg-act-teal text-act-teal-on text-button-cap hover:brightness-110 active:brightness-95',
    'orange' => 'rounded-sm border border-transparent bg-act-orange text-act-orange-on text-button-cap hover:brightness-95 active:brightness-90',
    'blue' => 'rounded-sm border border-transparent bg-act-blue text-act-blue-on text-button-cap hover:brightness-110 active:brightness-95',
    'dark' => 'rounded-sm border border-transparent bg-act-dark text-act-dark-on text-button-cap hover:brightness-125 active:brightness-110',
    'red' => 'rounded-sm border border-transparent bg-act-red text-act-red-on text-button-cap hover:brightness-95 active:brightness-90',
    'link' => 'rounded-md border border-transparent bg-transparent text-primary-strong text-label-md underline underline-offset-4 hover:decoration-2',
];

$variantes['info'] = $variantes['teal'];
$variantes['warning'] = $variantes['orange'];

// Ícones de ação coloridos das tabelas da versão anterior: só o glifo colorido, sem fundo.
$tons = [
    'view' => 'text-act-teal hover:bg-info-soft dark:text-info-ink',
    'edit' => 'text-success hover:bg-success-soft dark:text-success-ink',
    'delete' => 'text-danger-ink hover:bg-danger-soft',
    'print' => 'text-act-dark hover:bg-neutral-soft dark:text-text',
    'whatsapp' => 'text-success hover:bg-success-soft dark:text-success-ink',
    'more' => 'text-muted hover:bg-surface-subtle hover:text-text',
];

$tamanhos = [
    // DESIGN.md: botões com 44px no celular, inclusive os pequenos.
    // Só ícone em sm: 36px, o tamanho das ações de linha do data-table.
    'sm' => $icon_only ? 'size-8 max-sm:size-11' : 'h-7 gap-1.5 px-3 max-sm:h-11',
    'md' => $icon_only ? 'size-9 max-sm:size-11' : 'h-8 gap-2 px-4 max-sm:h-11',
    'lg' => $icon_only ? 'size-11' : 'h-10 gap-2 px-5',
    // Telas de campo do técnico: alvo de toque de 52px.
    'xl' => $icon_only ? 'size-13' : 'h-13 gap-2.5 px-6 text-base',
];

$atributos = [
    'id' => $id,
    'class' => componenteClasses(
        'inline-flex shrink-0 items-center justify-center whitespace-nowrap transition-colors',
        'focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring',
        // DESIGN.md button-disabled: legível, sem opacidade.
        'disabled:cursor-not-allowed disabled:border-transparent disabled:bg-disabled-bg disabled:text-disabled disabled:shadow-none',
        'aria-disabled:pointer-events-none aria-disabled:border-transparent aria-disabled:bg-disabled-bg aria-disabled:text-disabled',
        $tone !== null && $icon_only ? 'rounded-sm border border-transparent bg-transparent ' . $tons[$tone] : $variantes[$variant],
        // ghost-on-dark tem o padding da spec (8px) no lugar do padding do tamanho.
        $variant === 'ghost-on-dark' ? preg_replace('/\\bpx-\\d+\\b/', 'px-2', $tamanhos[$size]) : $tamanhos[$size],
        $block ? 'w-full' : null,
        $class
    ),
];

if ($icon_only) {
    $atributos['title'] = $label;
}

if ($href !== null) {
    $tag = 'a';
    $atributos['href'] = $disabled ? null : $href;
    $atributos['aria-disabled'] = $disabled ? 'true' : null;
    $atributos['role'] = $disabled ? 'link' : null;
} else {
    $tag = 'button';
    $atributos['type'] = $type;
    $atributos['name'] = $name;
    $atributos['value'] = $value;
    $atributos['disabled'] = $disabled;
}
?>
<<?= e($tag) ?><?= componenteAtributos(componenteMesclarAtributos($atributos, $attrs)) ?>>
    <?php if ($icon !== null) { ?><?= icon($icon, ['class' => 'size-[1.25em]']) ?><?php } ?>
    <span class="<?= e($icon_only ? 'sr-only' : '') ?>"><?= e($label) ?></span>
</<?= e($tag) ?>>
