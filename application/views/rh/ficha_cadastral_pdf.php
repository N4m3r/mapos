<?php
$emp = $emitente ?? null;
$c = $colaborador;
$maskCpf = function ($cpf) {
    $n = preg_replace('/\D/', '', (string) $cpf);
    if (strlen($n) !== 11) {
        return $cpf ?: '—';
    }

    return substr($n, 0, 3) . '.' . substr($n, 3, 3) . '.' . substr($n, 6, 3) . '-' . substr($n, 9, 2);
};
$rotulo = 'w-32 px-2 py-1 align-top text-muted';
$valor = 'px-2 py-1 align-top';
$this->load->view('rh/partes/pdf-inicio');
?>
<table class="mb-4 w-full border-b-2 border-ink">
    <tr>
        <td class="w-96 pb-2 align-top">
            <b class="text-base"><?= e($emp->nome ?? 'Empresa') ?></b>
            <?php if (! empty($emp->cnpj)) { ?><br>CNPJ: <?= e($emp->cnpj) ?><?php } ?>
            <?php if (! empty($emp->rua)) { ?>
                <br><span class="text-xs text-muted"><?= e(trim(($emp->rua ?? '') . ', ' . ($emp->numero ?? '') . ' — ' . ($emp->cidade ?? '') . '/' . ($emp->uf ?? ''))) ?></span>
            <?php } ?>
        </td>
        <td class="pb-2 text-right align-top">
            <b class="text-base">FICHA CADASTRAL</b><br>
            <span class="text-xs">Para liberação de entrada em cliente</span><br>
            <span class="text-xs text-muted">Emitida em <?= date('d/m/Y H:i') ?></span>
        </td>
    </tr>
</table>

<table class="w-full">
    <tr>
        <td class="w-25 align-top">
            <?php if (! empty($c->foto_base64)) { ?>
                <img class="h-28 w-22 border border-hairline-cool" src="<?= e($c->foto_base64) ?>" alt="">
            <?php } else { ?>
                <div class="h-28 w-22 border border-hairline-cool bg-surface-subtle text-center text-xs text-muted">SEM FOTO</div>
            <?php } ?>
        </td>
        <td class="pl-3 align-top">
            <div class="text-base font-bold"><?= e($c->nome) ?></div>
            <div><?= e($c->cargo ?: 'Cargo não informado') ?><?= $c->departamento ? ' · ' . e($c->departamento) : '' ?></div>
            <div class="mt-1 text-muted">
                Situação: <?= $c->situacao ? '<b class="text-success-ink">Ativo</b>' : '<b class="text-danger-ink">Inativo</b>' ?>
                · Contrato: <?= e($c->tipo_contrato ?? '—') ?>
            </div>
        </td>
    </tr>
</table>

<div class="mt-4 mb-2 border-b border-hairline-cool pb-1 text-sm font-bold">Dados pessoais</div>
<table class="w-full">
    <tr><td class="<?= e($rotulo) ?>">CPF</td><td class="<?= e($valor) ?>"><?= e($maskCpf($c->cpf)) ?></td>
        <td class="<?= e($rotulo) ?>">RG</td><td class="<?= e($valor) ?>"><?= e($c->rg ?: '—') ?></td></tr>
    <tr><td class="<?= e($rotulo) ?>">Nascimento</td><td class="<?= e($valor) ?>"><?= $c->data_nascimento ? e(date('d/m/Y', strtotime($c->data_nascimento))) : '—' ?></td>
        <td class="<?= e($rotulo) ?>">Celular</td><td class="<?= e($valor) ?>"><?= e($c->celular ?: '—') ?></td></tr>
    <tr><td class="<?= e($rotulo) ?>">E-mail</td><td class="<?= e($valor) ?>" colspan="3"><?= e($c->email ?: '—') ?></td></tr>
</table>

<div class="mt-4 mb-2 border-b border-hairline-cool pb-1 text-sm font-bold">Carteira de trabalho / documentos</div>
<table class="w-full">
    <tr><td class="<?= e($rotulo) ?>">CTPS nº</td><td class="<?= e($valor) ?>"><?= e($c->ctps_numero ?? '—') ?></td>
        <td class="<?= e($rotulo) ?>">Série / UF</td><td class="<?= e($valor) ?>"><?= e(trim(($c->ctps_serie ?? '') . ' / ' . ($c->ctps_uf ?? ''), ' /') ?: '—') ?></td></tr>
    <tr><td class="<?= e($rotulo) ?>">Emissão CTPS</td><td class="<?= e($valor) ?>"><?= ! empty($c->ctps_data_emissao) ? e(date('d/m/Y', strtotime($c->ctps_data_emissao))) : '—' ?></td>
        <td class="<?= e($rotulo) ?>">PIS/PASEP</td><td class="<?= e($valor) ?>"><?= e($c->pis_pasep ?? '—') ?></td></tr>
</table>

<div class="mt-4 mb-2 border-b border-hairline-cool pb-1 text-sm font-bold">Vínculo empregatício</div>
<table class="w-full">
    <tr><td class="<?= e($rotulo) ?>">Admissão</td><td class="<?= e($valor) ?>"><?= $c->admissao ? e(date('d/m/Y', strtotime($c->admissao))) : '—' ?></td>
        <td class="<?= e($rotulo) ?>">Unidade</td><td class="<?= e($valor) ?>"><?= $unidade ? e($unidade->nome) : '—' ?></td></tr>
    <?php if (! empty($c->demissao)) { ?>
    <tr><td class="<?= e($rotulo) ?>">Demissão</td><td class="<?= e($valor) ?>" colspan="3"><?= e(date('d/m/Y', strtotime($c->demissao))) ?></td></tr>
    <?php } ?>
</table>

<div class="mt-4 border border-hairline-cool bg-surface-subtle p-2 text-xs">
    Documento destinado à identificação do colaborador junto a clientes/terceiros para liberação de acesso às dependências.
    Os dados pessoais devem ser tratados conforme a LGPD. Validade: sob demanda do solicitante.
</div>

<table class="mt-9 w-full">
    <tr>
        <td class="w-72 border-t border-ink pt-1 text-center">Responsável / RH</td>
        <td class="w-12"></td>
        <td class="w-72 border-t border-ink pt-1 text-center">Cliente / Portaria</td>
    </tr>
</table>
<div class="mt-7 text-center text-xs text-muted">ID colaborador #<?= (int) $c->id ?> · <?= e($emp->nome ?? '') ?></div>
<?php $this->load->view('rh/partes/pdf-fim'); ?>
