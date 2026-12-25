<?php
/**
 * Página pública de acompanhamento da OS e avaliação NPS (ADR-007), aberta
 * pelo cliente no link recebido (sem login). Visual da área do cliente,
 * mobile-first (publico/inicio.php). Sem JavaScript: a nota é escolhida por
 * botões de rádio estilizados e o formulário é um POST comum com CSRF.
 *
 * @var object      $os
 * @var string      $token
 * @var array|null  $timeline  Os_model::getTimeline()
 * @var object|null $emitente
 * @var object|null $avaliacao
 * @var bool        $podeAvaliar
 */
$publico = ['titulo' => 'Acompanhamento da OS #' . (int) $os->idOs, 'emitente' => $emitente ?? null, 'cor' => 'azul', 'cabecalho' => 'Acompanhamento da OS'];
include APPPATH . 'views/publico/inicio.php';

$data = static fn ($d, bool $hora = false) => ($d && strpos((string) $d, '0000') !== 0) ? date($hora ? 'd/m/Y H:i' : 'd/m/Y', strtotime((string) $d)) : '';
$caixa = 'border-t border-border pt-5';
$sucesso = $this->session->flashdata('success');
$erro = $this->session->flashdata('error');
?>
<?php if ($sucesso) { ?>
    <?= component('alert', ['message' => (string) $sucesso, 'variant' => 'success']) ?>
<?php } ?>
<?php if ($erro) { ?>
    <?= component('alert', ['message' => (string) $erro, 'variant' => 'danger']) ?>
<?php } ?>

<section class="<?= e($caixa) ?>" aria-labelledby="titulo-os">
    <h1 id="titulo-os" class="font-display text-heading-md text-text">Ordem de serviço #<?= (int) $os->idOs ?></h1>
    <p class="mt-1 text-caption text-muted"><?= e($os->nomeCliente) ?> · aberta em <?= e($data($os->dataInicial)) ?></p>

    <p class="mt-4 flex flex-wrap items-center gap-2 text-body-md text-text">
        Situação atual:
        <?= component('pill-status', osStatusPillOs($os->status)) ?>
    </p>
    <?php if ($os->tecnico) { ?>
        <p class="mt-2 text-body-md text-muted">Responsável: <span class="text-text"><?= e($os->tecnico) ?></span></p>
    <?php } ?>

    <?php if ($timeline && ($timeline['cancelado'] || $timeline['nao_realizado'])) { ?>
        <div class="mt-4">
            <?= component('alert', ['variant' => 'warning', 'message' => 'Esta OS está como ' . $os->status . '. Em caso de dúvida, fale conosco.']) ?>
        </div>
    <?php } elseif ($timeline) { ?>
        <ol class="mt-5" aria-label="Etapas da OS">
            <?php $ultima = count($timeline['stages']) - 1; ?>
            <?php foreach ($timeline['stages'] as $indice => $etapa) { ?>
                <?php
                $concluida = $etapa['estado'] === 'concluida';
                $atual = $etapa['estado'] === 'atual';
                $quando = $concluida ? $data($etapa['data'], true) : '';
                ?>
                <li class="relative flex gap-3 pb-5 last:pb-0"<?= $atual ? ' aria-current="step"' : '' ?>>
                    <?php if ($indice !== $ultima) { ?>
                        <span class="absolute top-7 bottom-0 left-3.5 w-0.5 -translate-x-1/2 <?= e($concluida ? 'bg-success' : 'bg-border') ?>" aria-hidden="true"></span>
                    <?php } ?>
                    <span class="relative inline-flex size-7 shrink-0 items-center justify-center rounded-full <?= e($concluida ? 'bg-success text-on-dark' : ($atual ? 'bg-primary text-on-primary' : 'bg-surface-subtle text-muted ring-1 ring-border')) ?>" aria-hidden="true">
                        <?= $concluida ? icon('check', ['class' => 'size-4']) : '<span class="size-2 rounded-full bg-current"></span>' ?>
                    </span>
                    <span class="min-w-0 pt-0.5">
                        <span class="block text-body-md <?= e($atual ? 'font-semibold text-text' : ($concluida ? 'text-text' : 'text-muted')) ?>"><?= e($etapa['label']) ?></span>
                        <?php if ($quando !== '') { ?>
                            <span class="block text-caption text-muted"><?= e($quando) ?></span>
                        <?php } elseif ($atual) { ?>
                            <span class="block text-caption text-muted">próxima etapa</span>
                        <?php } ?>
                        <span class="sr-only"><?= e($concluida ? 'Concluída' : ($atual ? 'Etapa atual' : 'Pendente')) ?></span>
                    </span>
                </li>
            <?php } ?>
        </ol>
    <?php } ?>
</section>

<?php if ($avaliacao) { ?>
    <section class="<?= e($caixa) ?>" aria-labelledby="titulo-avaliacao">
        <h2 id="titulo-avaliacao" class="text-heading-sm text-text">Sua avaliação: <?= (int) $avaliacao->nota ?>/10</h2>
        <?php if ($avaliacao->comentario) { ?>
            <p class="mt-2 text-body-md text-muted [overflow-wrap:anywhere]"><?= nl2br(e((string) $avaliacao->comentario)) ?></p>
        <?php } ?>
        <p class="mt-2 text-body-md text-text">Obrigado por nos ajudar a melhorar.</p>
    </section>
<?php } elseif ($podeAvaliar) { ?>
    <section class="<?= e($caixa) ?>" aria-labelledby="titulo-nps">
        <form method="post" action="<?= e(site_url('acompanhar/avaliar')) ?>" class="flex flex-col gap-4">
            <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
            <input type="hidden" name="token" value="<?= e($token) ?>">

            <fieldset class="flex flex-col gap-2">
                <legend id="titulo-nps" class="text-heading-sm text-text">De 0 a 10, quanto você recomendaria nosso serviço a um amigo?</legend>
                <div class="flex flex-wrap gap-2">
                    <?php for ($n = 0; $n <= 10; $n++) { ?>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="nota" id="<?= e("nota" . $n) ?>" value="<?= e((string) $n) ?>" required class="peer sr-only">
                            <span class="inline-flex size-11 items-center justify-center rounded-md border border-input bg-surface text-label-md text-text transition-colors hover:bg-surface-subtle peer-checked:border-primary peer-checked:bg-primary peer-checked:font-bold peer-checked:text-on-primary peer-focus-visible:outline-3 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-ring"><?= e((string) $n) ?></span>
                        </label>
                    <?php } ?>
                </div>
                <div class="flex justify-between text-caption text-muted"><span>Nada provável</span><span>Muito provável</span></div>
            </fieldset>

            <?= component('textarea', [
                'name' => 'comentario',
                'id' => 'comentario',
                'label' => 'Quer deixar um comentário? (opcional)',
                'rows' => 3,
                'attrs' => ['maxlength' => 1000],
            ]) ?>

            <?= component('button', ['label' => 'Enviar avaliação', 'type' => 'submit', 'size' => 'lg', 'icon' => 'check', 'class' => 'w-full sm:w-auto sm:self-start']) ?>
        </form>
    </section>
<?php } ?>
<?php include APPPATH . 'views/publico/fim.php'; ?>
