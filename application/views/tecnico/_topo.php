<?php
/**
 * Moldura da Área do Técnico (v5, mobile-first): <head>, cabeçalho e abertura
 * do <main>. Fecha em tecnico/_nav.php (tabbar, menu, toasts, scripts).
 *
 * Telas de campo, usadas no celular: alvos de toque de 44px, tabbar embaixo
 * (DESIGN.md `tabbar-mobile`), um único button-primary por tela.
 *
 * Variáveis (passe ao incluir):
 *   $titulo      (string) título da aba e do cabeçalho
 *   $header_sub  (string) subtítulo opcional
 *   $voltar_url  (string) se definido, mostra o botão "Voltar"
 *   $header_icone  ignorado (era classe boxicons); mantido para compatibilidade
 */
$header_sub = isset($header_sub) ? (string) $header_sub : null;
$voltar_url = isset($voltar_url) ? (string) $voltar_url : null;
$tituloPagina = isset($titulo) ? (string) $titulo : 'Área do Técnico';
$configuracao = (array) ($this->data['configuration'] ?? []);
$nomeSistema = (string) (($configuracao['app_name'] ?? '') ?: 'Map-OS');
?><!DOCTYPE html>
<html lang="pt-br"<?= temaAtributosHtml($configuracao) ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1f1633">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Área do Técnico">
    <meta name="csrf-token-name" content="<?= e(config_item('csrf_token_name')) ?>">
    <meta name="csrf-cookie-name" content="<?= e(config_item('csrf_cookie_name')) ?>">
    <meta name="base-url" content="<?= e(base_url()) ?>">
    <meta name="usuario-id" content="<?= (int) $this->session->userdata('id_admin') ?>">
    <link rel="manifest" href="<?= e(base_url('assets/pwa/manifest.json')) ?>">
    <link rel="apple-touch-icon" href="<?= e(base_url('assets/pwa/icone-192.png')) ?>">
    <title><?= e($tituloPagina . ' — ' . $nomeSistema) ?></title>
    <link rel="shortcut icon" type="image/png" href="<?= e(base_url('assets/img/favicon.png')) ?>">
    <script src="<?= e(assetUrl('assets/js/tema.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(assetUrl('assets/dist/app.css')) ?>">
    <script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/fila-offline.js')) ?>?v=<?= e(asset_versao('assets/js/fila-offline.js')) ?>" defer></script>
    <script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/pwa-tecnico.js')) ?>?v=<?= e(asset_versao('assets/js/pwa-tecnico.js')) ?>"></script>
    <script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/acoes.js')) ?>?v=<?= e(asset_versao('assets/js/acoes.js')) ?>"></script>
    <script type="module" src="<?= e(assetUrl('assets/js/app.js')) ?>"></script>
</head>
<body class="flex min-h-screen flex-col bg-bg font-sans text-text antialiased" data-tec-corpo>
    <a href="#conteudo-principal" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-control focus:bg-surface focus:px-4 focus:py-2 focus:text-label-md focus:text-text focus:shadow-overlay">Pular para o conteúdo</a>

    <header class="sticky top-0 z-30 border-b border-border bg-surface pt-[env(safe-area-inset-top)]">
        <div class="mx-auto flex min-h-14 w-full max-w-3xl items-center gap-2 px-3 lg:max-w-5xl">
            <button type="button" id="tec-menu-btn" class="inline-flex size-11 shrink-0 items-center justify-center rounded-md text-text hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring" aria-label="Abrir menu" aria-haspopup="dialog" aria-controls="tec-menu" aria-expanded="false"><?= icon('menu', ['class' => 'size-6']) ?></button>
            <div class="min-w-0 flex-1 leading-tight">
                <h1 class="truncate font-display text-heading-sm text-text"><?= e($tituloPagina) ?></h1>
                <?php if ($header_sub) { ?><p class="truncate text-caption text-muted"><?= e($header_sub) ?></p><?php } ?>
            </div>
            <?php if ($voltar_url) { ?>
                <?= component('button', ['label' => 'Voltar', 'icon' => 'chevron-left', 'variant' => 'outline', 'href' => $voltar_url, 'class' => 'min-h-11']) ?>
            <?php } ?>
        </div>
    </header>
<?php $this->load->view('tecnico/_menu_lateral', ['menu_offline' => true]); ?>
    <main id="conteudo-principal" tabindex="-1" class="mx-auto w-full max-w-3xl flex-1 px-4 pt-4 pb-28 lg:max-w-5xl lg:pb-10">
