<?php
/**
 * Aba Eventos da Central de Notificações.
 *
 * Lista o catálogo agrupado por área, com o resumo do que cada evento dispara
 * hoje. Ações: configurar o evento, ligar/desligar (POST com CSRF).
 *
 * Variáveis: $porEvento, $eventosSemGatilho, $ordemGrupos, $podeSistema,
 * $tabelaGatilhos
 */
$grupos = [];
foreach ($porEvento as $slug => $bloco) {
    $grupo = $bloco['evento']['grupo'] ?? 'Outros';
    $grupos[$grupo][$slug] = $bloco;
}
foreach ($eventosSemGatilho as $slug => $info) {
    $grupos[$info['grupo']][$slug] = ['evento' => $info, 'gatilhos' => []];
}

$ordem = [];
foreach ($ordemGrupos as $g) {
    $ordem[] = $g;
}
foreach (array_keys($grupos) as $g) {
    if (! in_array($g, $ordem, true)) {
        $ordem[] = $g;
    }
}

$rotuloCanal = Notification_triggers_model::canaisDisponiveis();
$rotuloDestino = Notification_triggers_model::destinatariosDisponiveis();
$tokenName = $this->security->get_csrf_token_name();
$tokenHash = $this->security->get_csrf_hash();
?>

<?php if (empty($tabelaGatilhos)) { ?>
    <?= component('alert', [
        'variant' => 'warning',
        'message' => 'A tabela de gatilhos ainda não existe neste banco, então nenhum evento pode ser configurado. Rode a atualização do banco (Configurações > Atualizações) e recarregue esta tela.',
    ]) ?>
<?php } ?>

<?php if (! empty($tabelaGatilhos) && $podeSistema) { ?>
    <form method="get" action="<?= e(site_url('notificacoes/novo')) ?>" class="grid items-end gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-[minmax(0,1fr)_auto]">
        <?php
        $opcoesNovo = [];
    foreach ($ordem as $grupoSel) {
        if (empty($grupos[$grupoSel])) {
            continue;
        }
        foreach ($grupos[$grupoSel] as $slugSel => $itemSel) {
            $opcoesNovo[] = [
                'value' => (string) $slugSel,
                'label' => $grupoSel . ': ' . $itemSel['evento']['nome'] . (empty($itemSel['gatilhos']) ? ' (não configurado)' : ''),
            ];
        }
    }
    ?>
        <?= component('select', [
                'name' => 'evento',
                'id' => 'nt-novo-evento',
                'label' => 'Criar evento de notificação',
                'placeholder' => 'Escolha quando o aviso deve sair…',
                'options' => $opcoesNovo,
                'required' => true,
            ]) ?>
        <?= component('button', ['label' => 'Criar evento', 'icon' => 'plus', 'variant' => 'outline', 'type' => 'submit']) ?>
    </form>
<?php } ?>

<?= component('alert', [
        'variant' => 'info',
        'message' => new HtmlSeguro('Cada evento abaixo é um aviso automático do sistema. Use <strong>Configurar</strong> para escolher por onde ele sai (e-mail, WhatsApp), para quem e com qual texto. Evento sem gatilho ainda não avisa ninguém.'),
    ]) ?>

<?php foreach ($ordem as $grupo) { ?>
    <?php if (empty($grupos[$grupo])) {
        continue;
    } ?>
    <?php
    $itens = $grupos[$grupo];
    $ativos = 0;
    foreach ($itens as $item) {
        foreach ($item['gatilhos'] as $g) {
            if ((int) $g->ativo === 1) {
                $ativos++;
                break;
            }
        }
    }
    ?>
    <section class="flex flex-col gap-3" aria-label="<?= e($grupo) ?>">
        <h2 class="flex flex-wrap items-center gap-2 text-heading-sm text-text">
            <?= e($grupo) ?>
            <?= component('pill-status', ['label' => count($itens) . ' evento(s)', 'variant' => 'neutral']) ?>
            <?php if ($ativos > 0) { ?>
                <?= component('pill-status', ['label' => $ativos . ' ativo(s)', 'variant' => 'success']) ?>
            <?php } ?>
        </h2>

        <div class="grid gap-3 lg:grid-cols-2">
            <?php foreach ($itens as $slug => $item) { ?>
                <?php
                $info = $item['evento'];
                $resumo = notif_resumo_evento($item['gatilhos']);
                $principal = $item['gatilhos'][0] ?? null;
                $linkEvento = site_url('notificacoes/evento/' . rawurlencode($slug));
                ?>
                <article class="<?= e($resumo['ativo'] ? 'flex gap-3 rounded-xl border border-border bg-surface p-4' : 'flex gap-3 rounded-xl border border-border bg-surface-subtle p-4') ?>">
                    <span class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-full bg-surface-subtle text-muted" aria-hidden="true"><?= icon(notif_evento_icone($slug), ['class' => 'size-5']) ?></span>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-label-md text-text"><?= e($info['nome']) ?></h3>
                            <?php if (empty($item['gatilhos'])) { ?>
                                <?= component('pill-status', ['label' => 'Não configurado', 'variant' => 'warning']) ?>
                            <?php } elseif (! $resumo['ativo']) { ?>
                                <?= component('pill-status', ['label' => 'Desligado', 'variant' => 'neutral']) ?>
                            <?php } ?>
                        </div>
                        <p class="text-caption text-muted">
                            <?= e($principal && ! empty($principal->descricao) ? $principal->descricao : 'Sem descrição cadastrada.') ?>
                        </p>

                        <?php if (! empty($resumo['canais']) || ! empty($resumo['destinos'])) { ?>
                            <div class="flex flex-wrap gap-1.5">
                                <?php foreach ($resumo['canais'] as $canal) { ?>
                                    <?= component('pill-status', ['label' => (string) ($rotuloCanal[$canal] ?? $canal), 'variant' => 'info']) ?>
                                <?php } ?>
                                <?php foreach ($resumo['destinos'] as $destino) { ?>
                                    <?= component('pill-status', ['label' => (string) ($rotuloDestino[$destino] ?? $destino), 'variant' => 'neutral']) ?>
                                <?php } ?>
                            </div>
                        <?php } ?>

                        <div class="flex flex-wrap gap-2">
                            <?= component('button', ['label' => 'Configurar', 'icon' => 'settings', 'variant' => 'outline', 'size' => 'sm', 'href' => $linkEvento, 'attrs' => ['aria-label' => 'Configurar ' . $info['nome']]]) ?>
                            <?php if ($podeSistema && $principal) { ?>
                                <form method="post" action="<?= e(site_url('notificacoes/alternar/' . rawurlencode($slug))) ?>">
                                    <input type="hidden" name="<?= e($tokenName) ?>" value="<?= e($tokenHash) ?>">
                                    <?= component('button', [
                                        'label' => $resumo['ativo'] ? 'Desligar' : 'Ligar',
                                        'attrs' => ['aria-label' => ($resumo['ativo'] ? 'Desligar ' : 'Ligar ') . $info['nome']],
                                        'icon' => $resumo['ativo'] ? 'eye-off' : 'eye',
                                        'variant' => 'ghost',
                                        'size' => 'sm',
                                        'type' => 'submit',
                                    ]) ?>
                                </form>
                            <?php } ?>
                        </div>
                    </div>
                </article>
            <?php } ?>
        </div>
    </section>
<?php } ?>
