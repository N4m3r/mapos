<?php
/**
 * Meus projetos (técnico): lista de projetos em que ele atua, com progresso.
 *
 * @var list<object> $projetos
 */
$this->load->view('tecnico/_topo', [
    'titulo' => 'Meus Projetos',
    'header_sub' => 'Projetos em que você atua',
]);
$statusLabels = ['planejamento' => 'Planejamento', 'em_execucao' => 'Em execução', 'paralisada' => 'Paralisada', 'concluida' => 'Concluída', 'entregue' => 'Entregue', 'cancelada' => 'Cancelada'];
$statusVariantes = ['planejamento' => 'neutral', 'em_execucao' => 'progress', 'paralisada' => 'warning', 'concluida' => 'success', 'entregue' => 'success', 'cancelada' => 'danger'];
?>
<div class="flex flex-col gap-4">
    <?= component('button', ['label' => 'Meu relatório', 'icon' => 'chart-column', 'variant' => 'outline', 'href' => site_url('tecnico/meu_relatorio'), 'class' => 'min-h-12']) ?>

    <h2 class="inline-flex items-center gap-2 text-heading-sm text-text">
        Projetos
        <?php if (! empty($projetos)) { ?><?= component('badge', ['label' => (string) count($projetos)]) ?><?php } ?>
    </h2>

    <?php if (! empty($projetos)) { ?>
        <ul class="flex flex-col gap-3">
            <?php foreach ($projetos as $p) {
                $pct = max(0, min(100, (float) $p->percentual_concluido));
                ?>
                <li>
                    <a href="<?= e(site_url('tecnico/projeto/' . (int) $p->idObra)) ?>" class="flex flex-col gap-2 rounded-xl border border-border bg-surface shadow-elev-1 p-4 hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring">
                        <span class="flex items-center justify-between gap-2">
                            <span class="text-label-md text-text"><?= e($p->nome) ?></span>
                            <?= component('pill-status', ['label' => $statusLabels[$p->status] ?? (string) $p->status, 'variant' => $statusVariantes[$p->status] ?? 'neutral']) ?>
                        </span>
                        <?php if (! empty($p->codigo)) { ?><span class="text-caption text-muted">Código: <?= e($p->codigo) ?></span><?php } ?>
                        <span class="inline-flex items-center gap-2 text-body-md text-muted"><?= icon('user', ['class' => 'size-4']) ?><?= e($p->nomeCliente ?: '—') ?></span>
                        <span class="flex flex-col gap-1">
                            <progress class="h-2 w-full" max="100" value="<?= (int) round($pct) ?>" aria-label="Progresso do projeto <?= e($p->nome) ?>"></progress>
                            <span class="text-caption text-muted"><?= e(number_format($pct, 1, ',', '.')) ?>% concluído</span>
                        </span>
                        <span class="flex items-center justify-between gap-2 text-caption text-muted">
                            <span class="inline-flex items-center gap-1"><?= icon('map-pin', ['class' => 'size-4']) ?><?= e($p->cidade ?: '—') ?></span>
                            <span class="inline-flex items-center gap-1 font-medium text-text">Abrir <?= icon('chevron-right', ['class' => 'size-4']) ?></span>
                        </span>
                    </a>
                </li>
            <?php } ?>
        </ul>
    <?php } else { ?>
        <?= component('empty-state', [
            'title' => 'Nenhum projeto',
            'message' => 'Você ainda não tem projetos vinculados. Peça ao gestor para dar acesso a você em um projeto.',
            'icon' => 'folder-open',
        ]) ?>
    <?php } ?>
</div>

<?php $this->load->view('tecnico/_nav', ['nav_ativo' => 'projetos', 'pode_ver_sistema' => isset($pode_ver_sistema) ? $pode_ver_sistema : false]); ?>
