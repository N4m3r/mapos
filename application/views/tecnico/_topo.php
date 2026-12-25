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
    <?= js_lib('acoes') ?>
    <script type="module" src="<?= e(assetUrl('assets/js/app.js')) ?>"></script>
</head>
<body class="flex min-h-screen flex-col bg-bg font-sans text-text antialiased" data-tec-corpo>
    <a href="#conteudo-principal" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-control focus:bg-surface focus:px-4 focus:py-2 focus:text-label-md focus:text-text focus:shadow-overlay">Pular para o conteúdo</a>

    <header class="sticky top-0 z-30 bg-brand-grad pt-[env(safe-area-inset-top)] text-on-primary shadow-elev-2">
        <div class="mx-auto flex min-h-[4.5rem] w-full max-w-3xl items-center justify-between gap-3 px-4 py-3 lg:max-w-5xl">
            <div class="flex min-w-0 items-center gap-3">
                <button type="button" id="tec-menu-btn" class="inline-flex size-11 shrink-0 items-center justify-center rounded-md bg-ink/10 text-on-primary hover:bg-ink/20 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring" aria-label="Abrir menu" aria-haspopup="dialog" aria-controls="tec-menu" aria-expanded="false"><?= icon('menu', ['class' => 'size-6']) ?></button>
                <div class="min-w-0 leading-tight">
                    <h1 class="truncate text-lg font-bold text-on-primary"><?= e($tituloPagina) ?></h1>
                    <?php if ($header_sub) { ?><p class="mt-0.5 truncate text-caption text-on-primary"><?= e($header_sub) ?></p><?php } ?>
                </div>
            </div>
            <?php if ($voltar_url) { ?>
                <a href="<?= e($voltar_url) ?>" class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-md bg-ink/10 px-3 text-label-md whitespace-nowrap text-on-primary hover:bg-ink/20 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring"><?= icon('chevron-left', ['class' => 'size-4']) ?>Voltar</a>
            <?php } ?>
        </div>
    </header>
<?php $this->load->view('tecnico/_menu_lateral', ['menu_offline' => true]); ?>
    <main id="conteudo-principal" tabindex="-1" class="mx-auto w-full max-w-3xl flex-1 px-4 pt-4 pb-28 lg:max-w-5xl">
