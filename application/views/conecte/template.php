<?php
/**
 * Moldura da área do cliente (#2848), para quem está logado.
 *
 * DESIGN.md:
 * - Top Nav escura (canvas-dark) com a marca, os links em on-dark-muted e a
 *   ação principal da tela em button-primary; os links aparecem a partir de
 *   1024px (lg), com os rótulos curtos, para caberem numa linha só ao lado da
 *   ação e do nome do cliente (este só a partir de 2xl). Notas, aprovações e
 *   atendimento (portal multi-CNPJ) entram na Top Nav só a partir de xl.
 * - Abaixo de lg, a navegação vai para a tabbar-mobile: quatro itens (Início,
 *   Minhas OS, Compras, Conta) com ícone de 24px sobre o rótulo de 12px; o
 *   item ativo fica em ink 600 com o traço laranja de 28×3px no topo. As
 *   cobranças ficam no início e na conta.
 * - O conteúdo usa os tokens do painel e segue o modo de cor das
 *   Configurações (temaAtributosHtml() e assets/js/tema.js). A cor do tema do
 *   painel não vale aqui: a Top Nav é escura e a marca laranja (temaAtributosHtml
 *   com $comCor = false).
 *
 * As mensagens de flash viram toasts, como no painel.
 *
 * @var string      $view         View da tela (dentro de conecte/)
 * @var list<array> $menu         conecteMenu()
 * @var array|null  $acao         Props do button-primary da tela
 * @var list<array> $flash
 * @var array       $configuration
 * @var string      $cliente_nome
 */
// Mesmo nome das telas de entrada (views/entrada/inicio.php).
$nomeSistema = (string) ($this->config->item('app_name') ?: 'Map-OS');
$foco = 'focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring';
// Logo do emitente (fork): null quando não há logo utilizável, e fica a marca do Map-OS.
$logoEmitente = function_exists('emitente_logo_url') ? emitente_logo_url() : null;
$atual = array_values(array_filter($menu, static fn ($item) => $item['atual']))[0]['label'] ?? 'Área do cliente';
$noPainel = (array_values(array_filter($menu, static fn ($item) => $item['atual']))[0]['chave'] ?? '') === 'painel';
?><!doctype html>
<html lang="pt-br"<?= temaAtributosHtml($configuration, false) ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token-name" content="<?= e($this->security->get_csrf_token_name()) ?>">
    <meta name="csrf-cookie-name" content="<?= e(config_item('csrf_cookie_name')) ?>">
    <title><?= e($atual . ' — Área do cliente — ' . $nomeSistema) ?></title>
    <link rel="icon" type="image/png" href="<?= e(base_url('assets/img/favicon.png')) ?>">
    <script src="<?= e(assetUrl('assets/js/tema.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(assetUrl('assets/dist/app.css')) ?>">
    <script type="module" src="<?= e(assetUrl('assets/js/app.js')) ?>"></script>
</head>
<body class="min-h-screen bg-bg font-sans text-text antialiased">
    <a href="#conteudo-principal" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-control focus:bg-surface focus:px-4 focus:py-2 focus:text-label-md focus:text-text focus:shadow-overlay">Pular para o conteúdo</a>

    <?php /* Menu lateral escuro (desktop), como o da versão anterior: marca no topo, itens em lista e Sair no fim. */ ?>
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-60 flex-col overflow-y-auto bg-canvas-dark text-on-dark lg:flex">
        <a href="<?= e(site_url('mine/painel')) ?>" class="flex h-16 shrink-0 items-center gap-2.5 px-4 <?= e($foco) ?>">
            <?php if ($logoEmitente !== null) { ?>
                <img src="<?= e($logoEmitente) ?>" alt="" class="h-9 w-auto max-w-32 shrink-0 rounded-md bg-surface p-1">
            <?php } else { ?>
                <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-md bg-primary text-on-primary"><?= icon('wrench', ['class' => 'size-5']) ?></span>
            <?php } ?>
            <span class="min-w-0 leading-tight">
                <span class="block truncate font-display text-[1.25rem] leading-none font-bold tracking-[-0.2px]"><?= e($nomeSistema) ?></span>
                <span class="block text-caption text-on-dark-muted">Área do cliente</span>
            </span>
        </a>
        <nav class="flex-1 px-3 py-2" aria-label="Área do cliente">
            <ul class="flex flex-col gap-1">
                <?php foreach ($menu as $item) { ?>
                    <li>
                        <a href="<?= e(site_url($item['url'])) ?>"
                           class="flex h-10 items-center gap-3 rounded-md px-3 text-[0.9375rem] font-medium text-on-dark-muted transition-colors hover:bg-on-dark-faint hover:text-on-dark aria-[current=page]:bg-on-dark-faint aria-[current=page]:font-semibold aria-[current=page]:text-on-dark <?= e($foco) ?>"<?= $item['atual'] ? ' aria-current="page"' : '' ?>>
                            <?= icon($item['icon'], ['class' => 'size-5 shrink-0']) ?>
                            <span class="truncate"><?= e($item['label']) ?></span>
                        </a>
                    </li>
                <?php } ?>
            </ul>
        </nav>
        <div class="px-3 pt-2 pb-4">
            <a href="<?= e(site_url('mine/sair')) ?>" class="flex h-10 items-center gap-3 rounded-md px-3 text-[0.9375rem] font-medium text-on-dark-muted transition-colors hover:bg-on-dark-faint hover:text-on-dark <?= e($foco) ?>">
                <?= icon('log-out', ['class' => 'size-5 shrink-0']) ?>
                <span>Sair</span>
            </a>
        </div>
    </aside>

    <div class="flex min-h-screen flex-col lg:pl-60">
        <header class="sticky top-0 z-20 bg-canvas-dark text-on-dark">
            <div class="flex h-12 items-center gap-3 px-4 lg:px-6">
                <a href="<?= e(site_url('mine/painel')) ?>" class="flex min-w-0 items-center gap-2 rounded-md font-display text-[1.125rem] font-bold lg:hidden <?= e($foco) ?>">
                    <?php if ($logoEmitente !== null) { ?>
                        <img src="<?= e($logoEmitente) ?>" alt="" class="h-7 w-auto max-w-20 shrink-0 rounded-md bg-surface p-0.5">
                    <?php } else { ?>
                        <span class="inline-flex size-7 shrink-0 items-center justify-center rounded-md bg-primary text-on-primary"><?= icon('wrench', ['class' => 'size-4']) ?></span>
                    <?php } ?>
                    <span class="truncate"><?= e($nomeSistema) ?></span>
                </a>
                <span class="ml-auto flex min-w-0 items-center gap-2 text-body-md text-on-dark-muted lg:ml-0" title="<?= e($cliente_nome) ?>">
                    <?= icon('circle-user', ['class' => 'size-5 shrink-0']) ?>
                    <span class="max-w-64 truncate"><?= e($cliente_nome) ?></span>
                </span>
                <?= component('button', ['label' => 'Sair', 'icon' => 'log-out', 'variant' => 'ghost-on-dark', 'href' => site_url('mine/sair'), 'icon_only' => true, 'class' => 'lg:hidden']) ?>
            </div>
        </header>

        <main id="conteudo-principal" tabindex="-1" class="w-full flex-1 px-4 pt-5 pb-28 lg:px-6 lg:pb-10">
            <?php /* Trilha "Painel" e a ação principal da tela, no alto do conteúdo (padrão da versão anterior). */ ?>
            <?php if ($acao !== null || ! $noPainel) { ?>
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <?php if (! $noPainel) { ?>
                        <a href="<?= e(site_url('mine/painel')) ?>" class="inline-flex h-8 items-center gap-1.5 rounded-md border border-hairline-cool bg-surface px-3 text-caption text-muted hover:bg-surface-subtle hover:text-text <?= e($foco) ?>"><?= icon('house', ['class' => 'size-4']) ?>Painel</a>
                    <?php } else { ?>
                        <span></span>
                    <?php } ?>
                    <?php if ($acao !== null) { ?>
                        <?= component('button', $acao) ?>
                    <?php } ?>
                </div>
            <?php } ?>
            <?php $this->load->view($view); ?>
        </main>

        <footer class="hidden px-4 pb-6 text-center text-caption text-muted lg:block">
            <?= e(date('Y') . ' © ' . $nomeSistema) ?>
        </footer>
    </div>

    <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Área do cliente">
        <ul class="grid grid-cols-4">
            <?php foreach ($menu as $item) { ?>
                <?php if ($item['tabbar']) { ?>
                    <li>
                        <a href="<?= e(site_url($item['url'])) ?>"
                           class="relative flex min-h-16 flex-col items-center justify-center gap-1 px-1 text-[0.75rem] leading-none font-medium text-muted hover:text-text aria-[current=page]:font-semibold aria-[current=page]:text-text aria-[current=page]:before:absolute aria-[current=page]:before:top-0 aria-[current=page]:before:left-1/2 aria-[current=page]:before:h-[3px] aria-[current=page]:before:w-7 aria-[current=page]:before:-translate-x-1/2 aria-[current=page]:before:rounded-b-[3px] aria-[current=page]:before:bg-primary focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring"<?= $item['atual'] ? ' aria-current="page"' : '' ?>>
                            <?= icon($item['icon'], ['class' => 'size-6']) ?>
                            <span><?= e($item['curto']) ?></span>
                        </a>
                    </li>
                <?php } ?>
            <?php } ?>
        </ul>
    </nav>

    <div data-toast-region class="pointer-events-none fixed right-4 bottom-20 z-50 flex flex-col items-end gap-2 lg:bottom-4">
        <?php foreach ($flash as $mensagem) { ?>
            <?= component('toast', ['variant' => $mensagem['variant'], 'title' => $mensagem['title'], 'duration' => $mensagem['duration'], 'message' => html_purificado($mensagem['message'])]) ?>
        <?php } ?>
    </div>
</body>
</html>
