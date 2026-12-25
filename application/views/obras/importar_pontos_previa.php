<?php
/**
 * Prévia da importação de pontos (planilha): o que será criado, atualizado ou
 * pulado, e confirmação por POST com CSRF e o token da sessão.
 *
 * @var object                    $obra
 * @var array<string, int>        $contagem
 * @var list<array>               $linhas
 * @var string                    $modo
 * @var array                     $tipos
 */
$rotulos = ['novo' => 'Novo', 'atualizar' => 'Atualizar', 'pular' => 'Pular', 'erro' => 'Erro'];
$variantes = ['novo' => 'success', 'atualizar' => 'info', 'pular' => 'neutral', 'erro' => 'danger'];
$gravaveis = $contagem['novo'] + $contagem['atualizar'];
$colunas = [
    ['label' => 'Linha', 'align' => 'right', 'render' => fn ($l) => (string) (int) $l['_n']],
    ['label' => 'Situação', 'nowrap' => true, 'render' => fn ($l) => component('pill-status', ['label' => $rotulos[$l['status']], 'variant' => $variantes[$l['status']]])],
    ['label' => 'Identificação', 'render' => fn ($l) => (string) $l['dados']['identificacao']],
    ['label' => 'Tipo', 'render' => fn ($l) => (string) ($tipos[$l['dados']['tipo']]['rotulo'] ?? $l['dados']['tipo'])],
    ['label' => 'Local', 'render' => fn ($l) => (string) $l['dados']['local']],
    ['label' => 'IP', 'render' => fn ($l) => (string) $l['dados']['ip']],
    ['label' => 'Canal', 'render' => fn ($l) => (string) $l['dados']['canal']],
    ['label' => 'Porta', 'render' => fn ($l) => (string) $l['dados']['porta']],
    ['label' => 'Modelo', 'render' => fn ($l) => (string) $l['dados']['modelo']],
    ['label' => 'Série', 'render' => fn ($l) => (string) $l['dados']['serie']],
    ['label' => 'Motivo', 'render' => fn ($l) => (string) $l['motivo']],
];
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none">
    <?= component('page-header', ['title' => 'Importar pontos: prévia', 'subtitle' => 'Projeto: ' . ($obra->nome), 'icon' => 'upload']) ?>

    <p class="text-body-md text-text">
        <strong><?= (int) $contagem['novo'] ?></strong> novo(s),
        <strong><?= (int) $contagem['atualizar'] ?></strong> a atualizar,
        <strong><?= (int) $contagem['pular'] ?></strong> a pular,
        <strong><?= (int) $contagem['erro'] ?></strong> com erro (linhas com erro não serão importadas).
    </p>

    <form action="<?= e(site_url('obraimportar/confirmar')) ?>" method="post" class="flex flex-wrap gap-2">
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="obra_id" value="<?= (int) $obra->idObra ?>">
        <input type="hidden" name="token" value="<?= e($this->session->userdata('imp_pontos')['token'] ?? '') ?>">
        <input type="hidden" name="existentes" value="<?= e($modo) ?>">
        <?= component('button', ['label' => 'Cancelar', 'variant' => 'outline', 'href' => site_url('obras/visualizar/' . (int) $obra->idObra . '#pontos')]) ?>
        <?php if ($gravaveis > 0) { ?>
            <?= component('button', ['label' => 'Confirmar importação de ' . $gravaveis . ' ponto(s)', 'icon' => 'check', 'type' => 'submit']) ?>
        <?php } ?>
    </form>

    <?= component('data-table', ['columns' => $colunas, 'rows' => $linhas, 'caption' => 'Linhas da planilha', 'empty' => component('empty-state', ['title' => 'Planilha sem linhas', 'icon' => 'file', 'class' => 'border-0'])]) ?>
</div>
