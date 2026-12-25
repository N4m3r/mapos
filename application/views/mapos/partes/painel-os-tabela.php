<?php
/**
 * Lista "situação das OS" sob o gráfico (#3037): cada status com quantidade e
 * valor, abrindo a listagem filtrada. Serve de legenda do gráfico e é trocada
 * por AJAX (Mapos::painelGraficoOs) junto com o período.
 *
 * @var list<array{status: string, total: int, valor: float, variante: string}> $os_grafico
 */
?>
<?php if ($os_grafico !== []) { ?>
    <ul class="divide-y divide-border" aria-label="OS por status">
        <?php foreach ($os_grafico as $fatia) { ?>
            <li>
                <a class="flex items-center justify-between gap-3 rounded-md px-1 py-1.5 hover:bg-surface-subtle focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring" href="<?= e(site_url('os/gerenciar') . '?status=' . rawurlencode($fatia['status'])) ?>">
                    <?= component('pill-status', ['label' => $fatia['status'], 'variant' => $fatia['variante']]) ?>
                    <span class="flex items-baseline gap-3 tabular-nums">
                        <span class="text-caption text-muted"><?= component('valor-sensivel', ['value' => dinheiro($fatia['valor'] ?? 0)]) ?></span>
                        <span class="min-w-6 text-right text-body-md font-semibold text-text"><?= e((string) $fatia['total']) ?></span>
                    </span>
                </a>
            </li>
        <?php } ?>
    </ul>
<?php } else { ?>
    <p class="text-center text-caption text-muted">Nenhuma OS neste período.</p>
<?php } ?>
