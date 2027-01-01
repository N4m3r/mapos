<?php
/**
 * Layout do painel (#2835): rodapé, notificações e scripts do fim da página.
 *
 * As mensagens de flash (success/error da sessão) viram toasts do componente
 * da #2834, no lugar do sweetalert da v4. Algumas mensagens antigas trazem
 * <br> ou <b>; elas passam pelo HTMLPurifier (html_purificado()) em vez de
 * serem impressas cruas.
 *
 * @var array $configuration
 * @var array $layout
 */
?>
  <div class="v5-shell">
    <footer class="px-4 py-6 text-center text-xs text-muted lg:px-6">
      <a href="https://github.com/RamonSilva20/mapos" target="_blank" rel="noopener" class="rounded-sm hover:text-text focus-visible:outline-2 focus-visible:outline-ring">
        <?= e(date('Y')) ?> &copy; Ramon Silva - Map-OS - Versão: <?= e($this->config->item('app_version')) ?>
      </a>
    </footer>
  </div>
</div>

<?php $this->load->view('tema/busca'); ?>

<div class="v5-shell">
  <nav class="v5-barra fixed inset-x-0 bottom-0 z-30 flex border-t border-border bg-surface lg:hidden" aria-label="Atalhos">
    <?php foreach ($layout['barra'] ?? [] as $atalho) { ?>
      <a href="<?= e(site_url($atalho['url'])) ?>" class="flex min-h-16 min-w-0 flex-1 flex-col items-center justify-center gap-1 text-xs text-muted focus-visible:outline-3 focus-visible:outline-ring aria-[current=page]:bg-primary-tint aria-[current=page]:font-semibold aria-[current=page]:text-text"<?= $atalho['atual'] ? ' aria-current="page"' : '' ?>>
        <?= icon($atalho['icon'], ['class' => 'size-5']) ?><span><?= e($atalho['label']) ?></span>
      </a>
    <?php } ?>
    <button type="button" data-sidebar-alternar aria-controls="v5-sidebar" aria-expanded="false" class="flex min-h-16 min-w-0 flex-1 flex-col items-center justify-center gap-1 text-xs text-muted focus-visible:outline-3 focus-visible:outline-ring">
      <?= icon('menu', ['class' => 'size-5']) ?><span>Menu</span>
    </button>
  </nav>
</div>

<div class="v5-shell">
  <div data-toast-region class="pointer-events-none fixed right-4 bottom-4 z-50 flex flex-col items-end gap-2">
    <?php foreach ($layout['flash'] as $mensagem) { ?>
      <?= component('toast', ['variant' => $mensagem['variant'], 'title' => $mensagem['title'], 'duration' => $mensagem['duration'], 'message' => html_purificado($mensagem['message'])]) ?>
    <?php } ?>
  </div>
</div>

</body>

</html>
