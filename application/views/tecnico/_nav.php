<?php
/**
 * Fecha a moldura da Área do Técnico (abre em tecnico/_topo.php): tabbar
 * inferior (DESIGN.md `tabbar-mobile`), toasts e scripts.
 *
 * Variáveis (passe ao incluir):
 *   $nav_ativo         (string) 'home' | 'os' | 'projetos' | 'fila' (item destacado)
 *   $pode_ver_sistema  (bool)   mantido para compatibilidade; "Painel do sistema" fica no menu
 *   $scripts_extra     (list<string>) módulos ou scripts de página, além dos do shell
 *   $itens_nav         (list<array>) itens da tabbar [id, rótulo, ícone, rota]; padrão: os da área do técnico
 */
$nav_ativo = isset($nav_ativo) ? (string) $nav_ativo : '';
$itensNav = isset($itens_nav) && is_array($itens_nav) ? $itens_nav : [
    ['home', 'Início', 'house', 'tecnico'],
    ['os', 'Minhas OS', 'file-text', 'tecnico/os'],
    ['projetos', 'Projetos', 'folder-open', 'tecnico/projetos'],
    ['fila', 'Fila', 'upload', 'tecnico/fila'],
];
// Classes completas (o Tailwind não enxerga nomes montados por concatenação).
$colunasNav = [3 => 'grid-cols-3', 4 => 'grid-cols-4', 5 => 'grid-cols-5'][count($itensNav) + 1] ?? 'grid-cols-5';
$flash = [];
foreach (['success' => ['success', 'Sucesso!', 5000], 'error' => ['danger', 'Falha!', 8000]] as $chave => [$variante, $tituloFlash, $duracao]) {
    $mensagem = $this->session->flashdata($chave);
    if (is_string($mensagem) && trim($mensagem) !== '') {
        $flash[] = ['variant' => $variante, 'title' => $tituloFlash, 'duration' => $duracao, 'message' => $mensagem];
    }
}
?>
    </main>

    <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="Área do técnico">
        <ul class="grid <?= e($colunasNav) ?>">
            <?php foreach ($itensNav as [$id, $rotulo, $icone, $rota]) { ?>
                <li>
                    <a href="<?= e(site_url($rota)) ?>"
                       class="relative flex min-h-16 flex-col items-center justify-center gap-1 px-1 text-[0.75rem] leading-none font-medium text-muted hover:text-text aria-[current=page]:font-semibold aria-[current=page]:text-text aria-[current=page]:before:absolute aria-[current=page]:before:top-0 aria-[current=page]:before:left-1/2 aria-[current=page]:before:h-[3px] aria-[current=page]:before:w-7 aria-[current=page]:before:-translate-x-1/2 aria-[current=page]:before:rounded-b-[3px] aria-[current=page]:before:bg-primary focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring"<?= $nav_ativo === $id ? ' aria-current="page"' : '' ?>>
                        <?= icon($icone, ['class' => 'size-6']) ?>
                        <span><?= e($rotulo) ?></span>
                    </a>
                </li>
            <?php } ?>
            <li>
                <button type="button" data-tec-menu-abrir class="relative flex min-h-16 w-full flex-col items-center justify-center gap-1 px-1 text-[0.75rem] leading-none font-medium text-muted hover:text-text focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring" aria-haspopup="dialog" aria-controls="tec-menu">
                    <?= icon('menu', ['class' => 'size-6']) ?>
                    <span>Menu</span>
                </button>
            </li>
        </ul>
    </nav>

    <div data-toast-region class="pointer-events-none fixed right-4 bottom-20 z-50 flex flex-col items-end gap-2 lg:bottom-4">
        <?php foreach ($flash as $mensagem) { ?>
            <?= component('toast', ['variant' => $mensagem['variant'], 'title' => $mensagem['title'], 'duration' => $mensagem['duration'], 'message' => html_purificado($mensagem['message'])]) ?>
        <?php } ?>
    </div>
</body>
</html>
