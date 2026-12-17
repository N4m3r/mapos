<?php
$emp = $emitente ?? null;
$c = $colaborador;
$maskCpf = function ($cpf) {
    $n = preg_replace('/\D/', '', (string) $cpf);
    if (strlen($n) !== 11) {
        return $cpf ? '***.***.***-**' : '—';
    }

    return '***.' . substr($n, 3, 3) . '.' . substr($n, 6, 3) . '-**';
};
$this->load->view('rh/partes/pdf-inicio');
?>
<div class="mx-auto my-2 w-80 border-2 border-ink">
    <div class="bg-canvas-dark px-2 py-3 text-center text-xs font-bold text-on-dark">
        <?= e(mb_strtoupper($emp->nome ?? 'EMPRESA', 'UTF-8')) ?><br>
        <span class="font-normal text-xs">CRACHÁ DE IDENTIFICAÇÃO</span>
    </div>
    <div class="p-3 text-center">
        <?php if (! empty($c->foto_base64)) { ?>
            <img class="mx-auto mb-2 h-30 w-25 border-2 border-hairline-cool" src="<?= e($c->foto_base64) ?>" alt="">
        <?php } else { ?>
            <div class="mx-auto mb-2 h-30 w-25 border-2 border-hairline-cool bg-surface-subtle pt-12 text-xs text-muted">SEM FOTO</div>
        <?php } ?>
        <div class="my-1 text-base font-bold"><?= e($c->nome) ?></div>
        <div class="mb-2 text-xs text-muted"><?= e($c->cargo ?: 'Colaborador') ?><?= $c->departamento ? '<br>' . e($c->departamento) : '' ?></div>
        <div class="px-2 text-left text-xs text-muted">
            CPF: <?= e($maskCpf($c->cpf)) ?><br>
            <?php if (! empty($c->pis_pasep)) { ?>PIS: <?= e($c->pis_pasep) ?><br><?php } ?>
            Admissão: <?= $c->admissao ? e(date('d/m/Y', strtotime($c->admissao))) : '—' ?><br>
            <?php if ($unidade) { ?>Unidade: <?= e($unidade->nome) ?><br><?php } ?>
        </div>
        <div class="mt-2"><span class="bg-canvas-dark px-3 py-1 text-xs text-on-dark">ID <?= e(str_pad((string) $c->id, 5, '0', STR_PAD_LEFT)) ?></span></div>
    </div>
    <div class="border-t border-hairline-cool bg-surface-subtle p-2 text-center text-xs text-muted">
        <?= $c->situacao ? 'ATIVO' : 'INATIVO' ?> · <?= e($c->tipo_contrato ?? 'CLT') ?>
        · Emitido <?= date('d/m/Y') ?>
    </div>
</div>
<?php $this->load->view('rh/partes/pdf-fim'); ?>
