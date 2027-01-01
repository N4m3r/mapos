<?php
/**
 * Layout do painel: sidebar clara e compacta da versão anterior (DESIGN.md, Visual Direction).
 *
 * Desktop (lg+): fixa à esquerda, 252px, recolhível para um trilho de ícones
 * de 76px; o estado fica no navegador (ver assets/js/tema.js e
 * assets/js/modules/layout/shell.js). Celular e tablet: gaveta que abre pelo
 * botão de menu da topbar.
 *
 * Os itens vêm de layoutMenuVisivel(), separados em seções por
 * layoutMenuGrupos(): só aparece o que o mapa de permissões libera para o
 * usuário. Grupos (Relatórios, Configurações) são <details>, que abrem e
 * fecham sem JavaScript.
 *
 * Cada link leva data-menu-id (a URL) e data-menu-icone: é o que o módulo
 * layout/mais-usados.js lê para montar a barra "Mais usados" da topbar.
 *
 * Item ativo: barra laranja de 3px na borda, fundo primary-tint e texto ink
 * 600 — o laranja fino nunca marca o estado sozinho (DESIGN.md). Na sidebar
 * recolhida, o grupo do subitem ativo (data-atual) leva as mesmas pistas.
 * O selo da versão some na gaveta do celular, onde não cabe com o nome.
 *
 * @var array $layout
 * @var array $configuration
 */
$ativo = 'aria-[current=page]:bg-sidebar-ativo aria-[current=page]:font-semibold aria-[current=page]:text-sidebar-ativo-texto';
$foco = 'focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring';
$classeLink = 'relative flex h-9 items-center gap-3 rounded-md px-2.5 text-[0.8125rem] font-medium text-text transition-colors hover:bg-surface-subtle ' . $foco . ' ' . $ativo;
$classeSublink = 'relative flex min-h-8 items-center rounded-md py-1 pr-2.5 pl-10 text-[0.8125rem] text-text transition-colors hover:bg-surface-subtle ' . $foco . ' ' . $ativo;
?>
<div class="v5-shell">
  <div class="v5-gaveta-fundo fixed inset-0 z-40 bg-backdrop lg:hidden" data-gaveta-fechar aria-hidden="true"></div>

  <aside id="v5-sidebar" class="v5-sidebar fixed inset-y-0 left-0 z-50 flex flex-col border-r border-border bg-surface" data-sidebar aria-label="Menu principal">
    <div class="v5-sidebar-topo flex h-16 shrink-0 items-center gap-3 px-4">
      <a href="<?= e(base_url()) ?>" class="flex min-w-0 items-center rounded-md <?= e($foco) ?>" title="Início">
        <img src="<?= e(base_url('assets/img/logo-two.png')) ?>" alt="" class="v5-logo-icone mr-2 size-8 shrink-0 object-contain">
        <img src="<?= e(base_url('assets/img/logo-mapos.png')) ?>" alt="<?= e($layout['nome_sistema']) ?>" class="v5-rotulo h-8 w-auto max-w-32 object-contain object-left lg:max-w-40 dark:hidden">
        <img src="<?= e(base_url('assets/img/logo-mapos-branco.png')) ?>" alt="<?= e($layout['nome_sistema']) ?>" class="v5-rotulo hidden h-8 w-auto max-w-32 object-contain object-left lg:max-w-40 dark:block">
              </a>
      <?= component('button', ['label' => 'Fechar menu', 'icon' => 'x', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'class' => 'ml-auto lg:hidden', 'attrs' => ['data-gaveta-fechar' => true]]) ?>
    </div>

    <form action="<?= e(site_url('mapos/pesquisar')) ?>" method="get" role="search" class="v5-rotulo relative px-3 pb-3">
      <label for="v5-pesquisa" class="sr-only">Pesquisar</label>
      <?= icon('search', ['class' => 'pointer-events-none absolute top-[calc(50%-0.375rem)] left-6 size-4 -translate-y-1/2 text-muted']) ?>
      <input type="search" name="termo" id="v5-pesquisa" placeholder="Pesquise aqui..." autocomplete="off" aria-keyshortcuts="Control+K Meta+K" class="h-10 w-full rounded-lg border border-border bg-field pr-3 pl-9 text-[0.8125rem] text-text placeholder:text-muted focus-visible:outline-3 focus-visible:outline-ring">
    </form>

    <nav class="flex-1 overflow-y-auto overscroll-contain px-3 py-2 [scrollbar-color:var(--color-input)_transparent] [scrollbar-width:thin]" aria-label="Navegação" <?= js_module('layout/favoritos') ?> data-usuario="<?= e((string) $this->session->userdata('id_admin')) ?>">
      <?php foreach ($layout['grupos'] as $indiceGrupo => $grupo) { ?>
        <?php
          $grupoAtual = false;
          foreach ($grupo['itens'] as $itemGrupo) {
              if (! empty($itemGrupo['atual'])) {
                  $grupoAtual = true;
              }
          }
          $grupoAberto = $grupoAtual;
          $iconesGrupo = ['Operação' => 'clipboard-list', 'Cadastros' => 'folder-open', 'Comercial e Projetos' => 'shopping-cart', 'Financeiro' => 'banknote', 'Fiscal' => 'receipt', 'Relatórios e análise' => 'chart-column', 'Sistema' => 'settings'];
          ?>
        <details name="v5-menu" class="v5-grupo group/cat mt-1 first:mt-0" <?= $grupoAberto ? 'open' : '' ?>>
          <?php if ($grupo['label'] !== '') { ?>
            <summary class="v5-grupo-titulo flex h-8 cursor-pointer list-none items-center gap-2 rounded-md px-2.5 text-[0.6875rem] leading-none font-semibold tracking-[0.3px] text-muted uppercase hover:text-text <?= e($foco) ?> [&::-webkit-details-marker]:hidden">
              <?= icon($iconesGrupo[$grupo['label']] ?? 'list', ['class' => 'size-4 shrink-0']) ?>
              <span class="v5-rotulo flex-1 truncate"><?= e($grupo['label']) ?></span>
              <?= icon('chevron-down', ['class' => 'v5-rotulo size-3.5 transition-transform group-open/cat:rotate-180']) ?>
            </summary>
          <?php } ?>
          <ul class="mt-0.5 flex flex-col gap-0.5">
            <?php foreach ($grupo['itens'] as $item) { ?>
              <?php if (isset($item['itens']) && ! isset($item['pagina'])) { ?>
                <li>
                  <details class="group/grupo" <?= $item['atual'] ? 'open' : '' ?>>
                    <summary class="<?= e($classeLink) ?> cursor-pointer list-none [&::-webkit-details-marker]:hidden" title="<?= e($item['label']) ?>"<?= $item['atual'] ? ' data-atual' : '' ?>>
                      <?= icon($item['icon'], ['class' => 'size-[18px] shrink-0 text-muted']) ?>
                      <span class="v5-rotulo flex-1 truncate"><?= e($item['label']) ?></span>
                      <?= icon('chevron-down', ['class' => 'v5-rotulo size-3.5 transition-transform group-open/grupo:rotate-180']) ?>
                    </summary>
                    <div class="v5-subitens">
                      <ul class="mt-0.5 flex flex-col gap-0.5">
                        <?php foreach ($item['itens'] as $filho) { ?>
                          <li>
                            <a href="<?= e(site_url($filho['url'])) ?>" class="<?= e($classeSublink) ?>" data-menu-id="<?= e($filho['url']) ?>" data-menu-icone="<?= e($item['icon']) ?>"<?= $filho['atual'] ? ' aria-current="page"' : '' ?>><?= e($filho['label']) ?></a>
                          </li>
                        <?php } ?>
                      </ul>
                    </div>
                  </details>
                </li>
              <?php } else { ?>
                <li>
                  <?php $url = $item['pagina'] ?? $item['url']; ?>
                  <a href="<?= e(site_url($url)) ?>" class="<?= e($classeLink) ?>" title="<?= e($item['label']) ?>" data-menu-id="<?= $url === '' ? 'inicio' : e($url) ?>" data-menu-icone="<?= e($item['icon']) ?>"<?= $item['atual'] ? ' aria-current="page"' : '' ?>>
                    <?= icon($item['icon'], ['class' => 'size-[18px] shrink-0 text-muted']) ?>
                    <span class="v5-rotulo truncate"><?= e($item['label']) ?></span>
                  </a>
                </li>
              <?php } ?>
            <?php } ?>
          </ul>
        </details>
      <?php } ?>
    </nav>

    <div class="shrink-0 border-t border-border p-3">
      <a href="<?= e(site_url('login/sair')) ?>" class="<?= e($classeLink) ?>" title="Sair">
        <?= icon('log-out', ['class' => 'size-[18px] shrink-0 text-muted']) ?>
        <span class="v5-rotulo">Sair</span>
      </a>
    </div>
  </aside>
</div>
