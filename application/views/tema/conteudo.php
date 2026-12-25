<?php
/**
 * Layout do painel: topbar (DESIGN.md `topbar`, #2917), breadcrumb e o
 * conteúdo da tela.
 *
 * Topbar (versão anterior): menu, alternância claro/escuro, engrenagem (menu de
 * preferências e conta), abas (chips) das páginas visitadas (layout/mais-usados.js),
 * a ação principal quando o controller define $this->data['topbar_acao'] e, à
 * direita, "Boa tarde, nome/perfil" com o avatar. A busca global (Ctrl/⌘ K) abre
 * pelo campo "Pesquise aqui..." da sidebar (layout/busca.js).
 *
 * O conteúdo da tela fica em .v5-conteudo, fora de .v5-shell: o CSS da moldura
 * (assets/dist/layout.css) só vale dentro do shell, e a tela usa o app.css.
 *
 * @var array $configuration
 * @var array $layout
 * @var string|null $view
 */
?>
<?php
// Perfil (nome do grupo de permissões) do usuário: uma consulta por sessão.
$perfilNome = (string) $this->session->userdata('perfil_nome_admin');
if ($perfilNome === '') {
    $perfilNome = 'Usuário';
    $idPerfil = (int) $this->session->userdata('permissao');
    if ($idPerfil > 0) {
        $linhaPerfil = $this->db->select('nome')->where('idPermissao', $idPerfil)->limit(1)->get('permissoes')->row();
        if ($linhaPerfil !== null && trim((string) $linhaPerfil->nome) !== '') {
            $perfilNome = (string) $linhaPerfil->nome;
        }
    }
    $this->session->set_userdata('perfil_nome_admin', $perfilNome);
}
$modos = ['claro' => ['Modo claro', 'sun'], 'escuro' => ['Modo escuro', 'moon'], 'preto' => ['Modo preto', 'contrast'], 'sistema' => ['Seguir o sistema', 'monitor']];
$itemMenu = 'flex items-center gap-2 rounded-md px-3 py-2 text-[0.8125rem] text-text hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring';
$botaoTopo = 'inline-flex size-8 shrink-0 items-center justify-center rounded-md text-muted hover:bg-surface-subtle hover:text-text focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring';
?>
<div class="v5-main">
  <div class="v5-shell">
    <header class="sticky top-0 z-30 flex h-topbar items-center gap-2 bg-bg px-3 lg:px-4">
      <button type="button" data-sidebar-alternar aria-controls="v5-sidebar" aria-expanded="true" class="<?= e($botaoTopo) ?>" title="Menu">
        <?= icon('menu', ['class' => 'size-5']) ?><span class="sr-only">Menu</span>
      </button>

      <button type="button" data-tema-escolher="escuro" aria-pressed="false" class="<?= e($botaoTopo) ?> dark:hidden" title="Modo escuro">
        <?= icon('moon', ['class' => 'size-[18px]']) ?><span class="sr-only">Modo escuro</span>
      </button>
      <button type="button" data-tema-escolher="claro" aria-pressed="false" class="<?= e($botaoTopo) ?> hidden dark:inline-flex" title="Modo claro">
        <?= icon('sun', ['class' => 'size-[18px]']) ?><span class="sr-only">Modo claro</span>
      </button>

      <details class="relative" data-menu-suspenso>
        <summary class="<?= e($botaoTopo) ?> cursor-pointer list-none [&::-webkit-details-marker]:hidden" title="Preferências e conta">
          <?= icon('settings', ['class' => 'size-[18px]']) ?><span class="sr-only">Preferências e conta</span>
        </summary>
        <div class="absolute left-0 z-40 mt-2 w-60 max-w-[calc(100vw-1rem)] rounded-lg border border-border bg-surface p-1.5 shadow-overlay">
          <div class="px-3 py-2" role="group" aria-label="Modo de cor">
            <p class="mb-2 text-xs font-medium text-muted">Modo de cor</p>
            <div class="flex items-center gap-1">
              <?php foreach ($modos as $modo => [$rotulo, $icone]) { ?>
                <button type="button" data-tema-escolher="<?= e($modo) ?>" aria-pressed="false" title="<?= e($rotulo) ?>" class="inline-flex size-8 items-center justify-center rounded-md text-muted hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring aria-pressed:bg-surface-subtle aria-pressed:font-semibold aria-pressed:text-text">
                  <?= icon($icone, ['class' => 'size-[18px]']) ?><span class="sr-only"><?= e($rotulo) ?></span>
                </button>
              <?php } ?>
            </div>
          </div>
          <div class="px-3 py-2" role="group" aria-label="Cor do tema">
            <p class="mb-2 text-xs font-medium text-muted">Cor do tema</p>
            <div class="flex items-center justify-between gap-1">
              <?php foreach (temaCoresRotulos() as $cor => $rotulo) { ?>
                <button type="button" data-tema-cor-escolher="<?= e($cor) ?>" aria-pressed="false" aria-label="<?= e($rotulo) ?>" title="<?= e($rotulo) ?>" class="group inline-flex size-9 items-center justify-center rounded-full border border-transparent hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring aria-pressed:border-text">
                  <span data-tema="<?= e($cor) ?>" class="inline-flex size-6 items-center justify-center rounded-full bg-primary text-on-primary"><?= icon('check', ['class' => 'size-3.5 opacity-0 group-aria-pressed:opacity-100']) ?></span>
                </button>
              <?php } ?>
            </div>
          </div>
          <div class="my-1 border-t border-border" role="separator"></div>
          <a href="<?= e(site_url('mine')) ?>" target="_blank" rel="noopener" class="<?= e($itemMenu) ?>"><?= icon('circle-user', ['class' => 'size-[18px] text-muted']) ?>Área do Cliente</a>
          <a href="<?= e(site_url('mapos/minhaConta')) ?>" class="<?= e($itemMenu) ?>"><?= icon('id-card', ['class' => 'size-[18px] text-muted']) ?>Meu Perfil</a>
          <div class="my-1 border-t border-border" role="separator"></div>
          <a href="<?= e(site_url('login/sair')) ?>" class="<?= e($itemMenu) ?>"><?= icon('log-out', ['class' => 'size-[18px] text-muted']) ?>Sair do Sistema</a>
        </div>
      </details>

      <nav id="v5-mais-usados" class="relative hidden min-w-0 flex-1 items-center gap-1.5 overflow-x-auto [scrollbar-width:none] data-[tem=true]:flex" aria-label="Páginas visitadas" data-module="layout/mais-usados" data-usuario="<?= e((string) $this->session->userdata('id_admin')) ?>"></nav>

      <div class="ml-auto flex shrink-0 items-center gap-3">
        <?php if ($layout['acao'] !== null) { ?>
          <?= component('button', $layout['acao'] + ['class' => 'max-sm:hidden']) ?>
          <?= component('button', $layout['acao'] + ['icon_only' => true, 'class' => 'sm:hidden']) ?>
        <?php } ?>

        <a href="<?= e(site_url('mapos/minhaConta')) ?>" class="flex items-center gap-2.5 rounded-md p-1 hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring" title="Meu perfil">
          <span class="hidden text-right leading-tight sm:block">
            <span class="block text-[0.9375rem] font-medium text-text"><?= e($layout['saudacao']) ?>,</span>
            <span class="block max-w-48 truncate text-[0.6875rem] text-muted"><?= e($layout['usuario']) ?><?= $perfilNome !== '' ? ' / ' . e($perfilNome) : '' ?></span>
          </span>
          <?php if ($layout['tem_foto']) { ?>
            <img src="<?= e($layout['avatar']) ?>" alt="" class="size-8 rounded-full border-2 border-primary object-cover">
          <?php } else { ?>
            <span class="inline-flex size-8 items-center justify-center rounded-full border-2 border-primary bg-surface text-xs font-semibold text-text" aria-hidden="true"><?= e($layout['iniciais']) ?></span>
          <?php } ?>
          <span class="sr-only">Meu perfil</span>
        </a>
      </div>
    </header>

    <div class="px-4 pt-2 lg:px-6">
      <?= component('breadcrumb', ['items' => $layout['breadcrumb']]) ?>
    </div>
  </div>

  <main id="conteudo-principal" tabindex="-1">
    <div class="v5-conteudo">
      <?php if (isset($view)) {
          $this->load->view($view);
      } ?>
    </div>
  </main>
