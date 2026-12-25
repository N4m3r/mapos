<?php
/**
 * Aba "MCP (Claude)" das Configurações: o que falta ligar e o comando pronto
 * para conectar o Claude (mcp/README.md). Só leitura; nunca mostra senha nem a
 * chave dos tokens.
 *
 * @var array{api_ligada: bool, chave_ok: bool, url: string, url_segura: bool, comando: string, comando_alteracoes: string, desktop: string} $mcp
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

    <section class="<?= e($caixa) ?>" aria-labelledby="secao-mcp-passos">
        <h2 id="secao-mcp-passos" class="<?= e($titulo) ?>">Passo a passo</h2>
        <ol class="list-decimal space-y-1 pl-5 text-body-md text-text">
            <li>Crie um usuário só para o MCP, sem verificação em duas etapas, num grupo com as permissões de ver OS, clientes, produtos e serviços. Para gravar, inclua adicionar e editar OS.</li>
            <li>No seu computador, instale o Node 22 ou mais novo e copie a pasta <code>mcp</code> que vem no pacote do Map-OS.</li>
            <li>Dentro dela, rode <code>npm ci</code>.</li>
            <li>Copie um dos comandos abaixo e troque o e-mail, a senha e o caminho da pasta.</li>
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
        <p class="mt-4 text-caption text-muted">Excluir OS pede também <code>MAPOS_PERMITIR_EXCLUSAO=true</code> e a permissão de excluir OS. A exclusão não tem como desfazer. A senha fica em texto na configuração do Claude, e os dados consultados (nomes, documentos e telefones) são enviados a ele.</p>
    </section>
</div>
