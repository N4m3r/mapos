<?php
/**
 * Ficha do termo de garantia (#2845): referência, responsável, data e o texto
 * como sai na impressão. "Editar termo" é a ação principal, na topbar;
 * imprimir é secundária.
 *
 * @var object $result  Termo, com nome, telefone e e-mail do responsável
 * @var object|null $emitente  Dados da empresa (cabeçalho do termo, como na impressão)
 * @var array{editar: bool, excluir: bool} $pode
 */
$nome = trim((string) $result->refGarantia) !== '' ? $result->refGarantia : 'Termo #' . (int) $result->idGarantias;
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$dados = array_filter([
    'Código' => '#' . (int) $result->idGarantias,
    'Data' => dataBr($result->dataGarantia),
    'Emissão' => dataBr(date('Y-m-d')),
    'Responsável' => (string) $result->nome,
    'Telefone' => (string) $result->telefone,
    'E-mail' => (string) $result->email,
], static fn ($valor) => trim($valor) !== '');
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <section class="rounded-xl border border-border bg-surface p-4 shadow-card sm:p-5">
        <?= component('page-header', ['icon' => 'shield-check', 'title' => $nome, 'subtitle' => 'Termo de garantia',
            'actions' => [component('button', ['label' => 'Imprimir', 'icon' => 'printer', 'href' => site_url('garantias/imprimir/' . (int) $result->idGarantias), 'variant' => 'dark', 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]),
                ...($pode['editar'] ? [component('button', ['label' => 'Editar', 'icon' => 'pencil', 'href' => site_url('garantias/editar/' . (int) $result->idGarantias), 'variant' => 'success'])] : []),
                component('button', ['label' => 'Voltar', 'icon' => 'rotate-ccw', 'href' => site_url('garantias'), 'variant' => 'orange']),
            ]]) ?>
    </section>

    <?php if (empty($emitente)) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => [
            'Você precisa configurar os dados do emitente. ',
            component('link', ['label' => 'Configurar', 'href' => site_url('mapos/emitente')]),
        ]]) ?>
    <?php } else { ?>
        <section class="<?= e($caixa) ?> flex flex-wrap items-center gap-4" aria-label="Emitente">
            <?php if (! empty($emitente->url_logo)) { ?>
                <img src="<?= e($emitente->url_logo) ?>" alt="" class="max-h-20 max-w-40 object-contain">
            <?php } ?>
            <div class="min-w-0 flex-1 text-body-md text-text">
                <p class="font-display text-heading-sm [overflow-wrap:anywhere]"><?= e($emitente->nome) ?></p>
                <p class="text-caption text-muted [overflow-wrap:anywhere]"><?= e($emitente->cnpj) ?></p>
                <p class="text-caption text-muted [overflow-wrap:anywhere]"><?= e(implode(' - ', array_filter([implode(', ', array_filter([$emitente->rua, $emitente->numero ? 'nº:' . $emitente->numero : '', $emitente->bairro])), $emitente->cidade, $emitente->uf]))) ?></p>
                <p class="text-caption text-muted [overflow-wrap:anywhere]"><?= e($emitente->email . ' - Fone: ' . $emitente->telefone) ?></p>
            </div>
        </section>
    <?php } ?>

    <div class="grid gap-4 lg:grid-cols-3">
        <section class="<?= e($caixa) ?>" aria-labelledby="secao-dados">
            <h2 id="secao-dados" class="text-heading-sm text-text">Dados</h2>
            <dl class="mt-3 flex flex-col gap-3">
                <?php foreach ($dados as $rotulo => $valor) { ?>
                    <div>
                        <dt class="text-caption text-muted"><?= e($rotulo) ?></dt>
                        <dd class="text-body-md [overflow-wrap:anywhere] text-text"><?= e($valor) ?></dd>
                    </div>
                <?php } ?>
            </dl>
        </section>
        <section class="<?= e($caixa) ?> lg:col-span-2" aria-labelledby="secao-texto">
            <h2 id="secao-texto" class="text-heading-sm text-text">Texto do termo</h2>
            <div class="mt-3 text-body-md [overflow-wrap:anywhere] text-text"><?= componenteConteudo(osTextoExibicao($result->textoGarantia)) ?></div>
        </section>
    </div>
</div>
