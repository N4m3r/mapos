<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Cabeçalho da empresa nos documentos impressos (interior de <header class="doc-cabecalho">,
 * com as classes de assets/dist/imprimir.css).
 *
 * O mesmo bloco (razão social, CNPJ, endereço e contato) estava copiado em
 * cinco impressos, cada um com uma variação: um pulava o CNPJ mascarado, outro
 * não mostrava o responsável. Ao acrescentar nome fantasia, IE e IM, todos
 * teriam de ser alterados em conjunto — e voltariam a divergir.
 *
 * Uso: $this->load->view('comum/_emitente_cabecalho', [
 *     'emitente' => $emitente,
 *     'quem' => $result->nome,          // opcional: "Responsável: Fulano"
 *     'rotulo_quem' => 'Responsável',   // opcional: "Vendedor", "Técnico"
 * ]);
 *
 * Sem `quem`, a última linha só traz telefone e e-mail.
 */
$emitente = $emitente ?? null;
$quem = trim((string) ($quem ?? ''));
$rotuloQuem = (string) ($rotulo_quem ?? 'Responsável');

if (empty($emitente)) {
    ?>
    <div class="w-full bg-danger-soft p-2 text-danger-ink" role="alert">
        Você precisa configurar os dados do emitente. >>>
        <a href="<?= e(site_url('mapos/emitente')) ?>">Configurar</a>
    </div>
    <?php
    return;
}

// A partial roda dentro dos impressos, cujos controllers nao carregam este
// helper: ele se resolve aqui em vez de depender do autoload.
$this->load->helper('emitente');

$linhas = emitente_cabecalho($emitente);
$nome = emitente_nome_exibicao($emitente);
?>
<div class="flex items-center">
    <?php if (! empty($emitente->url_logo)) { ?>
        <img src="<?= e($emitente->url_logo) ?>" class="h-auto max-h-24 w-auto max-w-[180px] object-contain" alt="">
    <?php } ?>
</div>
<div class="mt-0.5 px-2.5">
    <span class="text-base"><b><?= e($nome) ?></b></span><br>
    <?php if (! empty($emitente->nome_fantasia) && trim($emitente->nome_fantasia) !== trim((string) $emitente->nome)) { ?>
        <span class="opacity-75"><?= e($emitente->nome) ?></span><br>
    <?php } ?>
    <?php foreach ($linhas as $indice => $linha) { ?>
        <span><?= e($linha) ?></span><?= $indice < count($linhas) - 1 ? '<br>' : '' ?>
    <?php } ?>
</div>
<div class="mt-2.5 max-w-[230px] text-right">
    <?php if (! empty($emitente->telefone)) { ?>
        <span class="font-bold">Tel: <?= e($emitente->telefone) ?></span><br>
    <?php } ?>
    <?php if (! empty($emitente->email)) { ?>
        <span class="font-bold"><?= e($emitente->email) ?></span><br>
    <?php } ?>
    <?php if ($quem !== '') { ?>
        <span class="break-words"><?= e($rotuloQuem) ?>: <b><?= e($quem) ?></b></span>
    <?php } ?>
</div>
