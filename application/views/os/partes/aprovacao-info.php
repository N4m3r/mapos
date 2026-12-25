<?php
/**
 * Registro da decisão do cliente na OS (do fork), para a tela e para as
 * impressões: quem aprovou ou reprovou o orçamento (link de aprovação) e quem
 * aceitou ou recusou o serviço realizado (link de aceite). Os campos só
 * existem depois das migrations de aprovação e aceite, por isso o uso de
 * empty(), que não dá aviso para propriedade inexistente.
 *
 * Com $impressao verdadeiro a marcação é a dos documentos A4 (classes doc-*);
 * com $termica, a do cupom térmico; senão é a caixa da tela.
 *
 * @var object $os
 * @var bool   $impressao
 * @var bool   $termica
 */
$impressao = ! empty($impressao);
$termica = ! empty($termica);
$temAprovacao = ! empty($os->aprovacao_status) && in_array($os->aprovacao_status, ['aprovado', 'reprovado'], true);
$temAceite = ! empty($os->aceite_status) && in_array($os->aceite_status, ['aceito', 'recusado'], true);
if (! $temAprovacao && ! $temAceite) {
    return;
}

$quando = static fn ($data): string => ! empty($data) ? ' em ' . date('d/m/Y H:i', strtotime((string) $data)) : '';
$ip = static fn ($valor): string => ! empty($valor) ? ' (IP ' . $valor . ')' : '';
?>
<?php if ($termica) { ?>
    <div class="my-1 border border-hairline-cool p-1 text-xs">
        <b class="block">REGISTRO DE APROVAÇÃO DO CLIENTE</b>
        <?php if ($temAprovacao) { ?>
            <p>Orçamento <b><?= e($os->aprovacao_status === 'aprovado' ? 'APROVADO' : 'REPROVADO') ?></b> por <b><?= e($os->aprovacao_nome ?: '—') ?></b><?= e($quando($os->aprovacao_data ?? null) . $ip($os->aprovacao_ip ?? null)) ?>
                <?php if (! empty($os->aprovacao_obs)) { ?><br><i>Motivo: <?= e($os->aprovacao_obs) ?></i><?php } ?></p>
        <?php } ?>
        <?php if ($temAceite) { ?>
            <p>Serviço <b><?= e($os->aceite_status === 'aceito' ? 'ACEITO' : 'RECUSADO') ?></b> por <b><?= e($os->aceite_nome ?: '—') ?></b><?= e($quando($os->aceite_data ?? null) . $ip($os->aceite_ip ?? null)) ?>
                <?php if (! empty($os->aceite_obs)) { ?><br><i>Observação: <?= e($os->aceite_obs) ?></i><?php } ?></p>
        <?php } ?>
    </div>
<?php } elseif ($impressao) { ?>
    <div class="doc-subtitulo">REGISTRO DE APROVAÇÃO DO CLIENTE</div>
    <div class="doc-dados font-normal">
        <div>
            <?php if ($temAprovacao) { ?>
                <p>Orçamento <b><?= e($os->aprovacao_status === 'aprovado' ? 'APROVADO' : 'REPROVADO') ?></b> por <b><?= e($os->aprovacao_nome ?: '—') ?></b><?= e($quando($os->aprovacao_data ?? null) . $ip($os->aprovacao_ip ?? null)) ?>
                    <?php if (! empty($os->aprovacao_obs)) { ?><br><i>Motivo: <?= e($os->aprovacao_obs) ?></i><?php } ?></p>
            <?php } ?>
            <?php if ($temAceite) { ?>
                <p>Serviço <b><?= e($os->aceite_status === 'aceito' ? 'ACEITO' : 'RECUSADO') ?></b> por <b><?= e($os->aceite_nome ?: '—') ?></b><?= e($quando($os->aceite_data ?? null) . $ip($os->aceite_ip ?? null)) ?>
                    <?php if (! empty($os->aceite_obs)) { ?><br><i>Observação: <?= e($os->aceite_obs) ?></i><?php } ?></p>
            <?php } ?>
        </div>
    </div>
<?php } else { ?>
    <section class="rounded-xl border border-border bg-surface p-4 sm:p-6" aria-labelledby="secao-decisao-cliente">
        <h2 id="secao-decisao-cliente" class="text-heading-sm text-text">Registro de aprovação do cliente</h2>
        <ul class="mt-3 flex flex-col gap-3">
            <?php if ($temAprovacao) {
                $aprovado = $os->aprovacao_status === 'aprovado'; ?>
                <li class="flex flex-wrap items-center gap-2 text-body-md text-text">
                    <?= component('pill-status', ['label' => $aprovado ? 'Orçamento aprovado' : 'Orçamento reprovado', 'variant' => $aprovado ? 'success' : 'danger']) ?>
                    <span>por <b class="font-medium"><?= e($os->aprovacao_nome ?: '—') ?></b><?= e($quando($os->aprovacao_data ?? null) . $ip($os->aprovacao_ip ?? null)) ?></span>
                    <?php if (! empty($os->aprovacao_obs)) { ?>
                        <span class="w-full text-caption text-muted">Motivo: <?= e($os->aprovacao_obs) ?></span>
                    <?php } ?>
                </li>
            <?php } ?>
            <?php if ($temAceite) {
                $aceito = $os->aceite_status === 'aceito'; ?>
                <li class="flex flex-wrap items-center gap-2 text-body-md text-text">
                    <?= component('pill-status', ['label' => $aceito ? 'Serviço aceito' : 'Serviço recusado', 'variant' => $aceito ? 'success' : 'danger']) ?>
                    <span>por <b class="font-medium"><?= e($os->aceite_nome ?: '—') ?></b><?= e($quando($os->aceite_data ?? null) . $ip($os->aceite_ip ?? null)) ?></span>
                    <?php if (! empty($os->aceite_obs)) { ?>
                        <span class="w-full text-caption text-muted">Observação: <?= e($os->aceite_obs) ?></span>
                    <?php } ?>
                </li>
            <?php } ?>
        </ul>
    </section>
<?php } ?>
