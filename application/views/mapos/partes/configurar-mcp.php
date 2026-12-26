<?php
/**
 * Aba "MCP (Claude)" das Configurações: o que falta ligar e o comando pronto
 * para conectar o Claude (mcp/README.md). Só leitura; nunca mostra senha nem a
 * chave dos tokens.
 *
 * @var array{api_ligada: bool, chave_ok: bool, url: string, url_segura: bool, url_remota: string, comando: string, comando_alteracoes: string, desktop: string, disponivel: bool, chaves: list<object>, usuarios: array<string, string>, eu: string, nova: ?string, erro: ?string, csrf_nome: string, csrf: string} $mcp
 */
$caixa = 'min-w-0 border-t border-border pt-4';
$titulo = 'mb-3 border-b border-border pb-1 text-label-md font-semibold text-text';
$blocos = [
    ['mcp-url', 'Endereço do sistema (MAPOS_URL)', $mcp['url'], 1, 'Copiar endereço'],
    ['mcp-comando', 'Claude Code: somente leitura', $mcp['comando'], 4, 'Copiar comando'],
    ['mcp-comando-alteracoes', 'Claude Code: com criar, alterar e faturar', $mcp['comando_alteracoes'], 4, 'Copiar comando'],
    ['mcp-desktop', 'Claude Desktop (claude_desktop_config.json): somente leitura', $mcp['desktop'], 17, 'Copiar configuração'],
];
?>
<div class="flex flex-col gap-5">
    <section class="<?= e($caixa) ?>" aria-labelledby="secao-mcp-estado">
        <h2 id="secao-mcp-estado" class="<?= e($titulo) ?>">Situação</h2>
        <p class="flex flex-wrap items-center gap-2 text-body-md text-text">
            API <?= component('pill-status', ['label' => $mcp['api_ligada'] ? 'Ligada' : 'Desligada', 'variant' => $mcp['api_ligada'] ? 'success' : 'warning']) ?>
            Chave dos tokens <?= component('pill-status', ['label' => $mcp['chave_ok'] ? 'Definida' : 'Falta gerar', 'variant' => $mcp['chave_ok'] ? 'success' : 'warning']) ?>
        </p>
        <?php if (! $mcp['api_ligada'] || ! $mcp['chave_ok']) { ?>
            <div class="mt-3"><?= component('button', ['label' => 'Ajustar na aba API', 'icon' => 'key-round', 'variant' => 'outline', 'href' => site_url('mapos/configurar') . '?aba=api']) ?></div>
        <?php } ?>
        <?php if (! $mcp['url_segura']) { ?>
            <?= component('alert', ['variant' => 'warning', 'message' => 'O endereço do sistema não usa https. O MCP só aceita http em localhost, porque a senha vai no login.', 'class' => 'mt-3']) ?>
        <?php } ?>
    </section>

    <section class="<?= e($caixa) ?>" aria-labelledby="secao-mcp-chaves">
        <h2 id="secao-mcp-chaves" class="<?= e($titulo) ?>">Chaves do MCP</h2>
        <?php if (! $mcp['disponivel']) { ?>
            <?= component('alert', ['variant' => 'warning', 'message' => 'Atualize o banco de dados (aba Atualizações) para usar chaves.']) ?>
        <?php } else { ?>
            <?php if ($mcp['erro'] !== null) { ?>
                <?= component('alert', ['variant' => 'danger', 'message' => $mcp['erro'], 'class' => 'mb-3']) ?>
            <?php } ?>
            <?php if ($mcp['nova'] !== null) { ?>
                <?= component('alert', ['variant' => 'success', 'message' => 'Chave criada. Copie agora: ela não será mostrada de novo. Os comandos abaixo já estão com ela.', 'class' => 'mb-3']) ?>
                <div class="mb-4 flex flex-col gap-2">
                    <?= component('input', ['name' => 'mcp_chave_nova', 'id' => 'mcp-chave-nova', 'label' => 'Chave nova', 'value' => $mcp['nova'], 'readonly' => true, 'class' => 'font-mono text-caption']) ?>
                    <div><?= component('button', ['label' => 'Copiar chave', 'icon' => 'copy', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-copiar' => 'mcp-chave-nova']]) ?></div>
                </div>
            <?php } ?>

            <form method="post" action="<?= e(site_url('mapos/configurar') . '?aba=mcp') ?>" class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <input type="hidden" name="<?= e($mcp['csrf_nome']) ?>" value="<?= e($mcp['csrf']) ?>">
                <input type="hidden" name="acao" value="criar">
                <?= component('input', ['name' => 'nome', 'id' => 'mcp-nome', 'label' => 'Nome da chave', 'required' => true, 'attrs' => ['maxlength' => 80, 'placeholder' => 'Computador do escritório']]) ?>
                <?= component('select', ['name' => 'escopo', 'id' => 'mcp-escopo', 'label' => 'Nível', 'options' => API_CHAVE_ESCOPOS, 'selected' => 'leitura']) ?>
                <?php if ($mcp['usuarios'] !== []) { ?>
                    <?= component('select', ['name' => 'usuarios_id', 'id' => 'mcp-usuario', 'label' => 'Age como o usuário', 'options' => $mcp['usuarios'], 'selected' => $mcp['eu']]) ?>
                <?php } ?>
                <div><?= component('button', ['label' => 'Criar chave', 'icon' => 'key-round', 'variant' => 'outline', 'type' => 'submit']) ?></div>
            </form>
            <p class="mt-2 text-caption text-muted">A chave pode no máximo o que o usuário dela pode, e só em OS, clientes, produtos e serviços.</p>

            <ul class="mt-4 divide-y divide-border">
                <?php foreach ($mcp['chaves'] as $c) { ?>
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2 text-label-md text-text">
                                <?= e($c->nome) ?>
                                <?= component('pill-status', ['label' => $c->revogada_em ? 'Revogada' : 'Ativa', 'variant' => $c->revogada_em ? 'neutral' : 'success']) ?>
                            </p>
                            <p class="text-caption text-muted [overflow-wrap:anywhere]">
                                <?= e($c->prefixo) ?>… · <?= e(API_CHAVE_ESCOPOS[$c->escopo] ?? $c->escopo) ?> · <?= e((string) $c->usuario) ?>
                                · criada em <?= e(date('d/m/Y H:i', strtotime($c->criada_em))) ?>
                                · <?= e($c->ultimo_uso_em ? 'último uso em ' . date('d/m/Y H:i', strtotime($c->ultimo_uso_em)) : 'nunca usada') ?>
                            </p>
                        </div>
                        <?php if (! $c->revogada_em) { ?>
                            <form method="post" action="<?= e(site_url('mapos/configurar') . '?aba=mcp') ?>">
                                <input type="hidden" name="<?= e($mcp['csrf_nome']) ?>" value="<?= e($mcp['csrf']) ?>">
                                <input type="hidden" name="acao" value="revogar">
                                <input type="hidden" name="id" value="<?= (int) $c->id ?>">
                                <?= component('button', ['label' => 'Revogar', 'icon' => 'x', 'variant' => 'danger', 'size' => 'sm', 'type' => 'submit']) ?>
                            </form>
                        <?php } ?>
                    </li>
                <?php } ?>
                <?php if ($mcp['chaves'] === []) { ?>
                    <li class="py-3 text-body-md text-muted">Nenhuma chave criada.</li>
                <?php } ?>
            </ul>
        <?php } ?>
    </section>

    <section class="<?= e($caixa) ?>" aria-labelledby="secao-mcp-remoto">
        <h2 id="secao-mcp-remoto" class="<?= e($titulo) ?>">Conector remoto (claude.ai, navegador e celular)</h2>
        <p class="mb-3 text-body-md text-text">Nada para instalar. No Claude, adicione um conector personalizado com o endereço abaixo e, nos cabeçalhos da requisição, <code>Authorization</code> com o valor <code>Bearer SUA_CHAVE</code>. O endereço precisa ser https e acessível pela internet.</p>
        <div class="flex flex-col gap-2">
            <?= component('input', ['name' => 'mcp_url_remota', 'id' => 'mcp-url-remota', 'label' => 'Endereço do conector', 'value' => $mcp['url_remota'], 'readonly' => true, 'class' => 'font-mono text-caption']) ?>
            <div><?= component('button', ['label' => 'Copiar endereço', 'icon' => 'copy', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-copiar' => 'mcp-url-remota']]) ?></div>
        </div>
    </section>

    <section class="<?= e($caixa) ?>" aria-labelledby="secao-mcp-passos">
        <h2 id="secao-mcp-passos" class="<?= e($titulo) ?>">MCP local (Claude Code e Claude Desktop)</h2>
        <ol class="list-decimal space-y-1 pl-5 text-body-md text-text">
            <li>Crie uma chave acima. De preferência para um usuário só do MCP, num grupo com o mínimo de permissões.</li>
            <li>No seu computador, instale o Node 22 ou mais novo e copie a pasta <code>mcp</code> que vem no pacote do Map-OS.</li>
            <li>Dentro dela, rode <code>npm ci</code>.</li>
            <li>Copie um dos comandos abaixo e troque o caminho da pasta (e a chave, se não a criou agora).</li>
        </ol>
    </section>

    <section class="<?= e($caixa) ?>" aria-labelledby="secao-mcp-comandos">
        <h2 id="secao-mcp-comandos" class="<?= e($titulo) ?>">Para copiar</h2>
        <div class="flex flex-col gap-4">
            <?php foreach ($blocos as [$id, $rotulo, $texto, $linhas, $botao]) { ?>
                <div class="flex flex-col gap-2">
                    <?= component('textarea', ['name' => str_replace('-', '_', $id), 'id' => $id, 'label' => $rotulo, 'value' => $texto, 'rows' => $linhas, 'attrs' => ['readonly' => true, 'spellcheck' => 'false']]) ?>
                    <div><?= component('button', ['label' => $botao, 'icon' => 'copy', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-copiar' => $id]]) ?></div>
                </div>
            <?php } ?>
        </div>
        <p class="mt-4 text-caption text-muted">Para excluir, a chave precisa do nível com exclusão e o comando de <code>MAPOS_PERMITIR_ALTERACOES=true</code> e <code>MAPOS_PERMITIR_EXCLUSAO=true</code>. A exclusão não tem como desfazer. A chave fica em texto na configuração do Claude, e os dados consultados (nomes, documentos e telefones) são enviados a ele.</p>
    </section>
</div>
