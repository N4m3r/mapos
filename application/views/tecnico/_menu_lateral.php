<?php
/**
 * Menu lateral (gaveta) da Área do Técnico / Colaborador / Ponto (v5).
 *
 * Incluir logo após o cabeçalho. Variável opcional: $menu_offline (bool) mostra
 * "Modo offline" e "Instalar app" (só onde pwa-tecnico.js está carregado).
 * O botão que abre (#tec-menu-btn, ou [data-tec-menu-abrir] na tabbar) fica na
 * moldura; o módulo tecnico/menu cuida de abrir, fechar, foco preso e Esc.
 */
$this->load->helper('menu_tecnico');
$m = menu_tecnico_dados(! empty($menu_offline));
// Ícones boxicons do helper (menu_tecnico_montar) -> ícones Lucide do sprite.
$icones = [
    'bxs-dashboard' => 'house', 'bx-list-ul' => 'file-text', 'bx-network-chart' => 'folder-open',
    'bx-transfer-alt' => 'upload', 'bx-bar-chart-alt-2' => 'chart-column', 'bx-fingerprint' => 'fingerprint',
    'bx-calendar-check' => 'circle-check', 'bx-edit' => 'pencil', 'bx-sun' => 'sun', 'bx-receipt' => 'receipt',
    'bx-id-card' => 'id-card', 'bx-info-circle' => 'info', 'bx-user' => 'user', 'bx-cloud-off' => 'monitor',
    'bx-download' => 'download', 'bx-home' => 'house', 'bx-log-out-circle' => 'log-out',
];
$icone = static fn (string $bx): string => $icones[$bx] ?? 'info';
$itemClasse = 'flex min-h-11 w-full items-center gap-3 rounded-md px-3 py-2 text-left text-[0.9375rem] font-medium text-muted hover:bg-surface-subtle hover:text-text focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring';
?>
<div class="fixed inset-0 z-[55] bg-backdrop opacity-0 transition-opacity duration-200 data-[aberto]:opacity-100" id="tec-menu-overlay" hidden></div>
<aside class="fixed inset-y-0 left-0 z-[60] flex w-80 max-w-[88vw] -translate-x-full flex-col border-r border-border bg-surface pt-[env(safe-area-inset-top)] pb-[env(safe-area-inset-bottom)] shadow-overlay transition-transform duration-200 data-[aberto]:translate-x-0" id="tec-menu" role="dialog" aria-modal="true" aria-labelledby="tec-menu-titulo" hidden <?= js_module('tecnico/menu') ?>>
    <div class="flex items-start gap-3 border-b border-border p-4">
        <h2 id="tec-menu-titulo" class="sr-only">Menu</h2>
        <?php if ($m['foto_url']) { ?>
            <img class="size-12 shrink-0 rounded-full border border-border object-cover" src="<?= e($m['foto_url']) ?>" alt="">
        <?php } else { ?>
            <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-full bg-accent-violet-mid text-base font-semibold text-on-dark" aria-hidden="true"><?= e($m['iniciais']) ?></span>
        <?php } ?>
        <div class="min-w-0 flex-1 leading-tight">
            <strong class="block truncate text-label-md text-text"><?= e($m['nome']) ?></strong>
            <?php if ($m['cargo'] !== '') { ?><span class="block truncate text-caption text-muted"><?= e($m['cargo']) ?></span><?php } ?>
            <?php if ($m['perfil_url']) { ?><a href="<?= e($m['perfil_url']) ?>" class="text-caption text-primary-strong underline">Meu perfil</a><?php } ?>
        </div>
        <button type="button" id="tec-menu-fechar" class="inline-flex size-11 shrink-0 items-center justify-center rounded-md text-muted hover:bg-surface-subtle hover:text-text focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring" aria-label="Fechar menu"><?= icon('x', ['class' => 'size-5']) ?></button>
    </div>
    <nav class="flex-1 overflow-y-auto overscroll-contain p-3" aria-label="Menu principal">
        <?php foreach ($m['secoes'] as $sec) { ?>
            <p class="px-3 pt-4 pb-1.5 text-[0.6875rem] leading-[1.8] font-semibold tracking-[0.4px] text-muted uppercase first:pt-0" id="tec-menu-sec-<?= e($sec['id']) ?>"><?= e($sec['titulo']) ?></p>
            <ul class="flex flex-col gap-0.5" aria-labelledby="tec-menu-sec-<?= e($sec['id']) ?>">
            <?php foreach ($sec['itens'] as $it) { ?>
                <li>
                <?php if ($it['acao'] === 'offline') { ?>
                    <button type="button" id="toggle-offline" data-tec-menu-item class="<?= e($itemClasse) ?>"><?= icon($icone($it['icone']), ['class' => 'size-5']) ?> <span id="toggle-offline-texto"></span></button>
                <?php } elseif ($it['acao'] === 'instalar') { ?>
                    <button type="button" id="install-btn" data-tec-menu-item class="<?= e($itemClasse) ?>" hidden><?= icon($icone($it['icone']), ['class' => 'size-5']) ?> <span>Instalar app</span></button>
                <?php } elseif ($it['desabilitado']) { ?>
                    <span class="<?= e($itemClasse) ?> cursor-not-allowed text-text-disabled" aria-disabled="true"><?= icon($icone($it['icone']), ['class' => 'size-5']) ?> <span><?= e($it['rotulo']) ?></span></span>
                <?php } else { ?>
                    <a class="<?= e($itemClasse) ?> aria-[current=page]:bg-primary-tint aria-[current=page]:font-semibold aria-[current=page]:text-text" href="<?= e($it['acao'] === 'raiz' ? base_url() : site_url($it['rota'])) ?>"<?= $it['ativo'] ? ' aria-current="page"' : '' ?>>
                        <?= icon($icone($it['icone']), ['class' => 'size-5']) ?>
                        <span class="flex-1"><?= e($it['rotulo']) ?></span>
                        <?php if ($it['badge'] > 0) { ?><span class="rounded-full bg-neutral-soft px-2 text-micro-cap text-neutral-ink" aria-label="<?= (int) $it['badge'] ?> na fila"><?= (int) $it['badge'] ?></span><?php } ?>
                    </a>
                <?php } ?>
                </li>
            <?php } ?>
            </ul>
        <?php } ?>
    </nav>
</aside>
<?php if (! empty($menu_offline)) { ?>
<script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/tecnico-posicao.js')) ?>?v=<?= e(asset_versao('assets/js/tecnico-posicao.js')) ?>" defer></script>
<?php } ?>
