<?php
/**
 * Tabelas da reforma tributária: versões, contagens e importação de CSV.
 *
 * @var array<string, array> $resumo   Por tabela: nome, qtd, versao (objeto|null)
 * @var array|null           $oficiais Tabelas oficiais que vêm com o sistema
 */
$token = e($this->security->get_csrf_token_name());
$hash = e($this->security->get_csrf_hash());
$data = static fn ($valor, string $formato = 'd/m/Y') => $valor ? date($formato, strtotime((string) $valor)) : '-';
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Tabelas da Reforma Tributária</h1>
            <p class="text-caption text-muted">Códigos oficiais usados nas notas (CST, cClassTrib, crédito presumido e NFS-e). Atualize quando o governo publicar uma nova versão.</p>
        </div>
        <?= component('button', ['label' => 'Configurações fiscais', 'icon' => 'settings', 'variant' => 'ghost', 'href' => site_url('nfe/configuracoes')]) ?>
    </header>

    <?php if (! empty($oficiais)) { ?>
        <section class="rounded-xl border border-border bg-surface p-4 sm:p-6" aria-labelledby="titulo-oficiais">
            <h2 id="titulo-oficiais" class="text-heading-sm text-text">Tabelas oficiais incluídas no sistema</h2>
            <p class="mt-2 text-body-md text-text">O sistema já traz as tabelas oficiais (obtidas em <?= e($data($oficiais['obtido_em'])) ?>). Um clique importa todas:</p>
            <ul class="mt-2 list-disc pl-5 text-body-md text-text">
                <?php foreach ($oficiais['tabelas'] as $k => $o) { ?>
                    <li><strong class="font-medium"><?= e($resumo[$k]['nome'] ?? $k) ?></strong>: <?= e($o['versao']) ?></li>
                <?php } ?>
            </ul>
            <form method="post" action="<?= e(site_url('tributacao/importarOficiais')) ?>" class="mt-4">
                <input type="hidden" name="<?= e($token) ?>" value="<?= e($hash) ?>">
                <?= component('button', ['label' => 'Importar as tabelas oficiais incluídas', 'icon' => 'download', 'type' => 'submit']) ?>
            </form>
        </section>
    <?php } ?>

    <?= component('alert', [
        'variant' => 'info',
        'message' => 'Para uma versão mais nova que a incluída: baixe a tabela no site oficial, salve como CSV (separador ; ou ,) e envie abaixo. A importação substitui a tabela inteira; se houver erro, nada é alterado.',
    ]) ?>
    <p class="text-caption text-muted">
        Fontes:
        <?= component('link', ['label' => 'SVRS (cClassTrib, CST, cCredPres)', 'href' => 'https://dfe-portal.svrs.rs.gov.br/Cff/Documentos', 'external' => true]) ?>
        e
        <?= component('link', ['label' => 'gov.br/nfse (Anexo VIII)', 'href' => 'https://www.gov.br/nfse/pt-br/biblioteca/documentacao-tecnica/rtc', 'external' => true]) ?>.
    </p>

    <?php foreach ($resumo as $k => $t) { ?>
        <?php
        $v = $t['versao'];
        $idForm = 'importar-' . preg_replace('/[^a-z0-9_-]/i', '', (string) $k);
        ?>
        <section class="rounded-xl border border-border bg-surface p-4 sm:p-6" aria-labelledby="<?= e($idForm) ?>-titulo">
            <h2 id="<?= e($idForm) ?>-titulo" class="text-heading-sm text-text"><?= e($t['nome']) ?></h2>
            <p class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-body-md text-text">
                <strong class="font-medium"><?= (int) $t['qtd'] ?></strong> registros
                <?php if ($v) { ?>
                    <span aria-hidden="true">&middot;</span> versão <strong class="font-medium"><?= e((string) $v->versao ?: '-') ?></strong>
                    <span aria-hidden="true">&middot;</span> importada em <?= e($data($v->importado_em, 'd/m/Y H:i')) ?>
                    <?php if ($v->vigencia_inicio) { ?><span aria-hidden="true">&middot;</span> vigência desde <?= e($data($v->vigencia_inicio)) ?><?php } ?>
                <?php } else { ?>
                    <span aria-hidden="true">&middot;</span> <?= component('pill-status', ['label' => 'Ainda não importada', 'variant' => 'warning']) ?>
                <?php } ?>
            </p>
            <form method="post" action="<?= e(site_url('tributacao/tabelas')) ?>" enctype="multipart/form-data" novalidate <?= js_module('formulario/padrao') ?> class="mt-4 grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_11rem_auto]">
                <input type="hidden" name="<?= e($token) ?>" value="<?= e($hash) ?>">
                <input type="hidden" name="tabela" value="<?= e($k) ?>">
                <div class="flex min-w-0 flex-col gap-1.5">
                    <label for="<?= e($idForm) ?>-arquivo" class="text-label-md text-text">Arquivo CSV <span class="text-danger-ink" aria-hidden="true">*</span></label>
                    <input type="file" id="<?= e($idForm) ?>-arquivo" name="arquivo" accept=".csv,.txt" required data-msg-vazio="Escolha o arquivo CSV."
                           class="block w-full rounded-sm border border-input bg-field px-3 py-2 text-body-md text-text file:mr-3 file:rounded-sm file:border-0 file:bg-surface-subtle file:px-3 file:py-1 file:text-label-md file:text-text focus:outline-3 focus:outline-offset-0 focus:outline-ring">
                </div>
                <?= component('input', ['name' => 'versao', 'label' => 'Versão', 'id' => $idForm . '-versao', 'placeholder' => 'Ex.: IT 2025.002 v1.31', 'attrs' => ['maxlength' => 40]]) ?>
                <?= component('input', ['name' => 'vigencia_inicio', 'label' => 'Vigência desde', 'id' => $idForm . '-vigencia', 'type' => 'date']) ?>
                <?= component('button', ['label' => 'Importar CSV', 'icon' => 'upload', 'type' => 'submit', 'variant' => 'outline']) ?>
            </form>
        </section>
    <?php } ?>
</div>
