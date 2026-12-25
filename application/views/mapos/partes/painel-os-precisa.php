<?php
/**
 * Aba "Precisa de você" da seção de OS do painel: as OS em aberto pela data
 * combinada, com o técnico responsável e o WhatsApp do cliente. Usada no
 * primeiro render e na volta à aba (Mapos::painelOs, status=pendentes).
 *
 * @var list<object> $pi_os osEmAberto() (com nome_tecnico)
 */
$pi_os ??= [];
?>
<?php if ($pi_os === []) { ?>
    <?= component('empty-state', ['title' => 'Nada pendente', 'message' => 'Nenhuma OS em aberto agora. Bom momento para adiantar o resto.', 'icon' => 'circle-check', 'class' => 'border-0']) ?>
<?php } else { ?>
    <ul class="divide-y divide-border" data-painel-precisa-de-voce>
        <?php foreach ($pi_os as $os) {
            // A primeira data realmente informada; "zero" de 1969/1970 não conta.
            $dataCombinada = null;
            foreach ([$os->data_agendamento ?? null, $os->dataFinal ?? null] as $candidata) {
                if (! dataSemValor($candidata)) {
                    $dataCombinada = $candidata;
                    break;
                }
            }
            [$prazo, $tom] = Painel_inicio::prazo($dataCombinada);
            $fone = preg_replace('/\D/', '', (string) (($os->celular ?? '') ?: ($os->telefone ?? '')));
            ?>
            <li class="flex items-center justify-between gap-2 py-2.5">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <?= component('link', ['label' => 'OS #' . (int) $os->idOs, 'href' => site_url('os/visualizar/' . (int) $os->idOs)]) ?>
                        <?= component('pill-status', osStatusPill($os->status)) ?>
                        <?= component('pill-status', ['label' => $dataCombinada === null ? 'Sem data de entrega' : $prazo, 'variant' => ['perigo' => 'danger', 'alerta' => 'warning'][$tom] ?? 'neutral', 'dot' => false]) ?>
                    </div>
                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-caption text-muted">
                        <span class="inline-flex items-center gap-1 [overflow-wrap:anywhere]"><?= icon('user', ['class' => 'size-4']) ?> <?= e($os->nomeCliente ?? 'Cliente removido') ?></span>
                        <?php if (! empty($os->nome_tecnico)) { ?>
                            <span class="inline-flex items-center gap-1"><?= icon('wrench', ['class' => 'size-4']) ?> <?= e($os->nome_tecnico) ?></span>
                        <?php } elseif (property_exists($os, 'tecnico_responsavel') && empty($os->tecnico_responsavel)) { ?>
                            <span class="inline-flex items-center gap-1"><?= icon('user-x', ['class' => 'size-4']) ?> Sem técnico</span>
                        <?php } ?>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                    <?= component('button', ['label' => 'Ver OS ' . $os->idOs, 'icon' => 'eye', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os/visualizar/' . (int) $os->idOs)]) ?>
                    <?php if ($fone !== '') { ?>
                        <?= component('button', ['label' => 'WhatsApp do cliente', 'icon' => 'message-circle', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => 'https://wa.me/' . (strlen($fone) <= 11 ? '55' . $fone : $fone), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
                    <?php } ?>
                </div>
            </li>
        <?php } ?>
    </ul>
<?php } ?>
