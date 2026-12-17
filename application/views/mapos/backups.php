<?php
/**
 * Backups do banco: lista dos arquivos gerados pelo comando backup/executar e
 * ação de fazer um backup agora.
 *
 * @var list<array{data: int, nome: string, tamanho: int}> $backups
 * @var string $pasta
 * @var int    $retencao
 */
$desatualizado = ! empty($backups) && $backups[0]['data'] < time() - 2 * 86400;
$colunas = [
    ['label' => 'Data/Hora', 'nowrap' => true, 'render' => fn ($b) => date('d/m/Y H:i', $b['data'])],
    ['label' => 'Arquivo', 'render' => fn ($b) => $b['nome']],
    ['label' => 'Tamanho', 'align' => 'right', 'nowrap' => true, 'render' => fn ($b) => number_format($b['tamanho'] / 1024, 1, ',', '.') . ' KB'],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => fn ($b) => component('button', ['label' => 'Baixar backup ' . $b['nome'], 'icon' => 'download', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('mapos/baixarBackup/' . rawurlencode($b['nome']))])],
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Backups do banco de dados</h1>
            <p class="text-caption text-muted">Cópias de segurança do banco. Baixe um arquivo ou gere um backup agora.</p>
        </div>
        <?= component('button', ['label' => 'Fazer backup agora', 'icon' => 'download', 'variant' => 'outline', 'href' => site_url('mapos/backup')]) ?>
    </header>

    <?= component('alert', ['variant' => 'info', 'message' => [
        'Os backups automáticos são gerados pelo comando ',
        new HtmlSeguro('<code>php index.php backup/executar</code>'),
        ', agendado uma vez por dia (cron no Linux/docker ou Agendador de Tarefas no Windows). Ficam em ',
        new HtmlSeguro('<code>' . e($pasta) . '</code>'),
        ' por ' . (int) $retencao . ' dia(s); o mais recente é sempre mantido.',
    ]]) ?>

    <?php if ($desatualizado) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => 'O último backup automático tem mais de 2 dias (' . date('d/m/Y H:i', $backups[0]['data']) . '). Verifique o agendamento.']) ?>
    <?php } ?>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $backups ?? [],
        'caption' => 'Backups do banco de dados',
        'empty' => component('empty-state', ['title' => 'Nenhum backup automático ainda', 'message' => 'Agende o comando indicado acima para gerar os primeiros arquivos.', 'icon' => 'archive', 'class' => 'border-0']),
    ]) ?>
</div>
