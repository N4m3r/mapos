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
 * @var array{titulo: string, emitente?: object|null, largura?: string} $publico
 */
$nomeSistema = (string) ($this->config->item('app_name') ?: 'Map-OS');
$emitente = $publico['emitente'] ?? null;
$nomeEmpresa = trim((string) ($emitente->nome ?? '')) !== '' ? (string) $emitente->nome : $nomeSistema;
$logoEmpresa = trim((string) ($emitente->url_logo ?? ''));
$largura = (string) ($publico['largura'] ?? 'max-w-3xl');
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
<body class="flex min-h-screen flex-col bg-bg font-sans text-text antialiased">
    <header class="bg-canvas-dark text-on-dark">
        <div class="mx-auto flex min-h-16 w-full <?= e($largura) ?> items-center justify-between gap-3 px-4 py-2 lg:px-8">
            <div class="flex min-w-0 items-center gap-2.5">
                <?php if ($logoEmpresa !== '') { ?>
                    <img src="<?= e($logoEmpresa) ?>" alt="" class="h-10 w-auto max-w-32 shrink-0 rounded-md bg-surface p-1">
                <?php } else { ?>
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-md bg-primary text-on-primary"><?= icon('wrench', ['class' => 'size-5']) ?></span>
                <?php } ?>
                <span class="min-w-0 leading-tight">
                    <span class="block truncate font-display text-[1.125rem] leading-none font-bold tracking-[-0.2px]"><?= e($nomeEmpresa) ?></span>
                    <span class="block truncate text-caption text-on-dark-muted"><?= e($publico['titulo']) ?></span>
                </span>
            </div>
        </div>
    </header>

    <main id="conteudo-principal" class="mx-auto flex w-full <?= e($largura) ?> flex-1 flex-col gap-4 px-4 pt-6 pb-10 lg:px-8">
