<?php
/**
 * Abertura das páginas públicas que o cliente abre pelo link (aprovação de
 * orçamento, aceite do serviço, acompanhamento da OS). Fecha com
 * publico/fim.php.
 *
 *     $publico = ['titulo' => 'Aprovação de orçamento', 'emitente' => $emitente, 'largura' => 'max-w-3xl'];
 *     include APPPATH . 'views/publico/inicio.php';
 *     ...
 *     include APPPATH . 'views/publico/fim.php';
 *
 * Visual da área do cliente (conecte/template.php): top nav escura com a
 * marca, conteúdo sobre o canvas claro. Mobile-first: uma coluna, alvos de
 * toque de 44px e nada de rolagem horizontal. As páginas nunca são indexadas
 * (o link é o segredo) e não carregam o tema do painel: ficam nas cores da
 * marca, como as telas de entrada.
 *
 * @var array{titulo: string, emitente?: object|null, largura?: string, cor?: string, cabecalho?: string} $publico  cor: success | azul | info (faixa do topo)
 */
$nomeSistema = (string) ($this->config->item('app_name') ?: 'Map-OS');
$emitente = $publico['emitente'] ?? null;
$nomeEmpresa = trim((string) ($emitente->nome ?? '')) !== '' ? (string) $emitente->nome : $nomeSistema;
$logoEmpresa = trim((string) ($emitente->url_logo ?? ''));
$largura = (string) ($publico['largura'] ?? 'max-w-2xl');
$faixas = ['success' => 'bg-success text-on-dark', 'azul' => 'bg-azulescuro text-on-dark', 'info' => 'bg-info text-on-dark'];
$faixa = $faixas[$publico['cor'] ?? ''] ?? 'bg-canvas-dark text-on-dark';
?><!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token-name" content="<?= e($this->security->get_csrf_token_name()) ?>">
    <meta name="csrf-cookie-name" content="<?= e(config_item('csrf_cookie_name')) ?>">
    <title><?= e($publico['titulo'] . ' — ' . $nomeEmpresa) ?></title>
    <link rel="icon" type="image/png" href="<?= e(base_url('assets/img/favicon.png')) ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('assets/dist/app.css')) ?>">
    <script type="module" src="<?= e(assetUrl('assets/js/app.js')) ?>"></script>
</head>
<body class="min-h-screen bg-bg font-sans text-text antialiased">
    <?php /* Um cartão estreito e centralizado, com faixa colorida no topo (título + empresa), como as páginas públicas da versão anterior. */ ?>
    <div class="mx-auto flex w-full <?= e($largura) ?> flex-col px-3 py-6 sm:py-10">
        <header class="flex items-center gap-3 rounded-t-lg <?= e($faixa) ?> px-5 py-4">
            <?php if ($logoEmpresa !== '') { ?>
                <img src="<?= e($logoEmpresa) ?>" alt="" class="h-10 w-auto max-w-24 shrink-0 rounded-md bg-surface p-1">
            <?php } ?>
            <div class="min-w-0 leading-tight">
                <p class="font-display text-heading-sm font-semibold"><?= e($publico['cabecalho'] ?? $publico['titulo']) ?></p>
                <p class="truncate text-caption opacity-90"><?= e($nomeEmpresa) ?></p>
            </div>
        </header>
        <main id="conteudo-principal" class="flex flex-1 flex-col gap-5 rounded-b-lg border border-t-0 border-border bg-surface p-5 shadow-card sm:p-6">
