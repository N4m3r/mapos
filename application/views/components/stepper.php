<?php
/**
 * Andamento horizontal (passos ligados por uma linha contínua), para o
 * andamento da OS e do projeto: círculo, rótulo e data embaixo.
 *
 *     component('stepper', ['steps' => [
 *         ['label' => 'Aberta', 'date' => '10/12/2026', 'state' => 'done'],
 *         ['label' => 'Em andamento', 'state' => 'current'],
 *         ['label' => 'Finalizada', 'state' => 'pending'],
 *     ]])
 *
 * state: done (concluído, círculo preenchido com check), current (atual,
 * anel e peso 600, aria-current="step") ou pending (pendente, vazio). O estado
 * nunca é só cor: o concluído leva o check, o atual o número em negrito e o
 * leitor de tela ouve "concluído", "atual" ou "pendente". Cada passo aceita
 * 'icon' (ícone Lucide no lugar do número) e 'date' (texto).
 *
 * @var array       $steps Lista de ['label', 'state', 'date' => string|null, 'icon' => string|null]
 * @var string      $label Nome da lista para leitores de tela
 * @var string|null $id
 * @var string      $class
 * @var array       $attrs
 */
if (! is_array($steps) || $steps === []) {
    throw new InvalidArgumentException('A prop steps de stepper deve ser uma lista não vazia.');
}

$estados = [
    'done' => ['Concluído', 'border-success bg-success text-on-dark', 'bg-success'],
    'current' => ['Atual', 'border-primary bg-surface text-text ring-4 ring-primary-tint', 'bg-border'],
    'pending' => ['Pendente', 'border-input bg-surface text-muted', 'bg-border'],
];

foreach ($steps as $passo) {
    if (! is_array($passo) || ! isset($passo['label'], $passo['state']) || ! isset($estados[$passo['state']])) {
        throw new InvalidArgumentException('Cada passo do stepper precisa de label e state (done, current ou pending).');
    }
    if (isset($passo['icon']) && ! preg_match(COMPONENTE_ICONE, (string) $passo['icon'])) {
        throw new InvalidArgumentException('Formato inválido para stepper.icon');
    }
}

$atributos = [
    'id' => $id,
    'aria-label' => $label,
    'class' => componenteClasses('relative overflow-x-auto', $class),
];
$total = count($steps);
?>
<nav<?= componenteAtributos(componenteMesclarAtributos($atributos, $attrs)) ?>>
    <ol class="flex min-w-max">
        <?php foreach ($steps as $i => $passo) { ?>
            <?php [$rotuloEstado, $classeBolinha] = $estados[$passo['state']]; ?>
            <li class="relative flex min-w-28 flex-1 flex-col items-center px-2 text-center"<?= $passo['state'] === 'current' ? ' aria-current="step"' : '' ?>>
                <?php if ($i > 0) { ?><span class="<?= e('absolute top-4 right-1/2 left-[-50%] h-0.5 ' . $estados[$steps[$i - 1]['state'] === 'done' ? 'done' : 'pending'][2]) ?>" aria-hidden="true"></span><?php } ?>
                <span class="<?= e('relative z-10 inline-flex size-8 items-center justify-center rounded-full border-2 text-xs font-semibold ' . $classeBolinha) ?>">
                    <?php if ($passo['state'] === 'done') { ?><?= icon('check', ['class' => 'size-4']) ?><?php } elseif (! empty($passo['icon'])) { ?><?= icon((string) $passo['icon'], ['class' => 'size-4']) ?><?php } else { ?><?= e($i + 1) ?><?php } ?>
                </span>
                <span class="<?= e('mt-1.5 text-[0.8125rem] leading-tight ' . ($passo['state'] === 'current' ? 'font-semibold text-text' : 'font-medium text-muted')) ?>"><?= e($passo['label']) ?><span class="sr-only"> (<?= e(mb_strtolower($rotuloEstado)) ?>)</span></span>
                <?php if (! empty($passo['date'])) { ?><span class="mt-0.5 text-caption text-muted"><?= e($passo['date']) ?></span><?php } ?>
            </li>
        <?php } ?>
    </ol>
</nav>
