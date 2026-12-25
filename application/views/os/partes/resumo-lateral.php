<?php
/**
 * Coluna lateral da ficha da OS: cliente, responsável, datas e garantia.
 *
 * @var object              $os
 * @var array<string, bool> $pode
 * @var string|null         $garantia_ate
 * @var string              $endereco     Montado em os/visualizar
 */
$rotulo = 'text-label-md text-muted';
$contatoCliente = array_filter([$os->contato_cliente ?? null, $os->celular_cliente ?? null, $os->telefone_cliente ?? null]);
$contatoTecnico = array_filter([$os->telefone_usuario ?? null]);
?>
<section class="rounded-lg border border-border bg-surface p-4 shadow-card" aria-label="Cliente e prazos">
    <div class="flex flex-col gap-4">
        <div>
            <h3 class="<?= e($rotulo) ?>">Cliente</h3>
            <ul class="mt-2 flex flex-col gap-1 text-body-md text-text">
                <li class="flex items-center gap-2 font-medium">
                    <?= icon('building', ['class' => 'size-4 shrink-0 text-muted']) ?>
                    <?= $pode['ver_cliente']
                        ? componenteConteudo(component('link', ['label' => (string) $os->nomeCliente, 'href' => site_url('clientes/visualizar/' . (int) $os->clientes_id)]))
                        : e((string) $os->nomeCliente) ?>
                </li>
                <?php if ($contatoCliente !== []) { ?><li class="flex items-center gap-2"><?= icon('phone', ['class' => 'size-4 shrink-0 text-muted']) ?><?= e(implode(' / ', $contatoCliente)) ?></li><?php } ?>
                <?php if ($endereco !== '') { ?><li class="flex items-center gap-2"><?= icon('map-pin', ['class' => 'size-4 shrink-0 text-muted']) ?><span class="[overflow-wrap:anywhere]"><?= e($endereco) ?></span></li><?php } ?>
                <?php if (! empty($os->email)) { ?><li class="flex items-center gap-2"><?= icon('mail', ['class' => 'size-4 shrink-0 text-muted']) ?><span class="[overflow-wrap:anywhere]"><?= e($os->email) ?></span></li><?php } ?>
                <?php if (! empty($os->chamado_id)) { ?><li class="text-muted">Chamado: <?= e((string) $os->chamado_id) ?></li><?php } ?>
            </ul>
        </div>
        <div>
            <h3 class="<?= e($rotulo) ?>">Responsável</h3>
            <ul class="mt-2 flex flex-col gap-1 text-body-md text-text">
                <li class="flex items-center gap-2 font-medium"><?= icon('user', ['class' => 'size-4 shrink-0 text-muted']) ?><?= e((string) $os->nome) ?></li>
                <?php if ($contatoTecnico !== []) { ?><li class="flex items-center gap-2"><?= icon('phone', ['class' => 'size-4 shrink-0 text-muted']) ?><?= e(implode(' / ', $contatoTecnico)) ?></li><?php } ?>
                <?php if (! empty($os->email_usuario)) { ?><li class="flex items-center gap-2"><?= icon('mail', ['class' => 'size-4 shrink-0 text-muted']) ?><span class="[overflow-wrap:anywhere]"><?= e($os->email_usuario) ?></span></li><?php } ?>
            </ul>
        </div>
    </div>

    <dl class="mt-4 grid grid-cols-2 gap-4 border-t border-border pt-4">
        <div><dt class="<?= e($rotulo) ?>">Entrada</dt><dd class="text-body-md text-text"><?= e(dataBr($os->dataInicial)) ?></dd></div>
        <div><dt class="<?= e($rotulo) ?>">Entrega prevista</dt><dd class="text-body-md text-text"><?= e(dataBr($os->dataFinal)) ?></dd></div>
        <div><dt class="<?= e($rotulo) ?>">Garantia</dt><dd class="text-body-md text-text"><?= e((int) $os->garantia > 0 ? (int) $os->garantia . ' dia(s)' : 'Sem garantia') ?></dd></div>
        <div><dt class="<?= e($rotulo) ?>">Vence em</dt><dd class="text-body-md text-text"><?= e($garantia_ate ? dataBr($garantia_ate) : '-') ?></dd></div>
    </dl>
</section>
