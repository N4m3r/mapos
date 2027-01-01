<?php
/**
 * Grupo de permissão, para criar e editar (#2846): nome, situação e as
 * permissões em três blocos.
 *
 * - Matriz dos módulos: uma linha por módulo e as colunas Ver, Adicionar,
 *   Editar e Excluir (permissoes[] com o código, ex. vCliente). Abaixo de
 *   640px a tabela rola na horizontal dentro do cartão.
 * - Relatórios, Sistema e as seções do fork (permissoesExtras()): caixas com o nome e uma linha de ajuda.
 * - O módulo permissoes/formulario marca "Ver" ao marcar outra ação do
 *   módulo e tem os botões de marcar e desmarcar tudo.
 *
 * @var object|null $grupo     null ao criar
 * @var array{nome: string, situacao: bool, marcadas: list<string>} $valores
 * @var array<string, string> $erros
 * @var bool        $do_logado Grupo do usuário logado
 * @var bool        $protegido Grupo do logado ou o Administrador: não pode ser desativado
 */
$editando = $grupo !== null;
$erroGeral = $erros['_geral'] ?? null;
$errosDeCampo = array_diff_key($erros, ['_geral' => true]);
$marcada = static fn (string $codigo) => in_array($codigo, $valores['marcadas'], true);
$caixa = 'min-w-0 border-t border-border pt-4';
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('permissoes/formulario') ?>>
  <section class="rounded-xl border border-border bg-surface p-4 shadow-card sm:p-6">
    <?= component('page-header', ['icon' => 'key-round', 'title' => $editando ? 'Editar grupo' : 'Novo grupo de permissão', 'subtitle' => $editando ? $grupo->nome : 'Marque o que os usuários deste grupo podem ver e fazer.']) ?>

    <?php if ($erroGeral !== null) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => $erroGeral]) ?>
    <?php } elseif ($errosDeCampo !== []) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => count($errosDeCampo) === 1 ? 'Confira o campo destacado.' : 'Confira os ' . count($errosDeCampo) . ' campos destacados.']) ?>
    <?php } ?>

    <?php if ($do_logado) { ?>
        <?= component('alert', ['variant' => 'info', 'message' => 'Este é o grupo do seu usuário: as mudanças valem também para você.']) ?>
    <?php } ?>

    <?php if (! $editando) { ?>
        <div class="mb-4 flex flex-wrap items-center gap-2" role="group" aria-label="Perfis prontos">
            <span class="text-label-md text-text">Começar de um perfil pronto:</span>
            <?php foreach (permissoesModelos() as $chave => $modelo) { ?>
                <?= component('button', ['label' => $modelo['nome'], 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('permissoes/adicionar') . '?modelo=' . $chave]) ?>
            <?php } ?>
        </div>
    <?php } ?>

    <form method="post" action="<?= e(current_url()) ?>" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-grupo">
            <h2 id="secao-grupo" class="border-b border-border pb-1 text-label-md font-semibold text-text">Grupo</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 sm:items-end">
                <?= component('input', ['name' => 'nome', 'label' => 'Nome do grupo', 'required' => true, 'value' => $valores['nome'] !== '' ? $valores['nome'] : null, 'error' => $errosDeCampo['nome'] ?? null, 'attrs' => ['maxlength' => 80, 'autofocus' => ! $editando, 'data-msg-vazio' => 'Informe o nome do grupo.']]) ?>
                <?php if ($editando) { ?>
                    <div class="sm:pb-2">
                        <?= component('switch', ['name' => 'situacao', 'value' => '1', 'label' => 'Grupo ativo', 'checked' => $valores['situacao'], 'disabled' => $protegido, 'help' => $protegido ? 'Este grupo não pode ser desativado.' : 'Inativo: os usuários do grupo não entram no painel.']) ?>
                        <?php if ($protegido) { ?><input type="hidden" name="situacao" value="1"><?php } ?>
                        <?php if (isset($errosDeCampo['situacao'])) { ?><p class="mt-1 text-caption text-danger-ink"><?= e($errosDeCampo['situacao']) ?></p><?php } ?>
                    </div>
                <?php } ?>
            </div>
            <div class="mt-4">
                <?= component('switch', ['name' => 'exigir_2fa', 'value' => '1', 'label' => 'Exigir autenticação em dois fatores', 'checked' => (bool) ($valores['exigir_2fa'] ?? false), 'help' => 'Quem é deste grupo só usa o sistema depois de ativar o 2FA no próprio perfil. O login pela API também passa a exigir o código.']) ?>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-modulos">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="secao-modulos" class="border-b border-border pb-1 text-label-md font-semibold text-text">Módulos</h2>
                    <p class="text-caption text-muted">Marcar adicionar, editar ou excluir marca também ver.</p>
                </div>
                <div class="flex gap-2">
                    <?= component('button', ['label' => 'Marcar tudo', 'variant' => 'ghost', 'size' => 'sm', 'attrs' => ['data-permissoes-todas' => '1']]) ?>
                    <?= component('button', ['label' => 'Desmarcar tudo', 'variant' => 'ghost', 'size' => 'sm', 'attrs' => ['data-permissoes-todas' => '0']]) ?>
                </div>
            </div>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-body-md sm:min-w-120">
                    <caption class="sr-only">Permissões por módulo</caption>
                    <thead>
                        <tr class="border-b border-border text-left text-caption text-muted">
                            <th scope="col" class="py-2 pr-1 font-medium sm:pr-4">Módulo</th>
                            <?php foreach (PERMISSOES_ACOES as $acao => $rotulo) { ?>
                                <th scope="col" class="px-0.5 py-2 text-center font-medium sm:px-2"><?= e($rotulo) ?></th>
                            <?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (PERMISSOES_MODULOS as $modulo => $nomeModulo) { ?>
                            <tr class="border-b border-border last:border-0" data-permissoes-modulo>
                                <th scope="row" class="relative py-2.5 pr-1 text-left font-medium text-text sm:pr-4"><?= e($nomeModulo) ?></th>
                                <?php foreach (PERMISSOES_ACOES as $acao => $rotulo) { ?>
                                    <?php $codigo = $acao . $modulo; ?>
                                    <td class="relative px-0.5 py-2.5 sm:px-2">
                                        <div class="flex justify-center">
                                            <?= component('checkbox', [
                                                'name' => 'permissoes[]',
                                                'id' => 'permissao-' . $codigo,
                                                'value' => $codigo,
                                                'label' => $rotulo . ' — ' . $nomeModulo,
                                                'checked' => $marcada($codigo),
                                                'class' => '[&>span:last-child]:sr-only',
                                                'attrs' => ['data-permissao-acao' => $acao],
                                            ]) ?>
                                        </div>
                                    </td>
                                <?php } ?>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-relatorios">
            <h2 id="secao-relatorios" class="border-b border-border pb-1 text-label-md font-semibold text-text">Relatórios</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <?php foreach (PERMISSOES_RELATORIOS as $codigo => $rotulo) { ?>
                    <?= component('checkbox', ['name' => 'permissoes[]', 'id' => 'permissao-' . $codigo, 'value' => $codigo, 'label' => $rotulo, 'checked' => $marcada($codigo)]) ?>
                <?php } ?>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-sistema">
            <h2 id="secao-sistema" class="border-b border-border pb-1 text-label-md font-semibold text-text">Sistema</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <?php foreach (PERMISSOES_SISTEMA as $codigo => [$rotulo, $ajuda]) { ?>
                    <?= component('checkbox', ['name' => 'permissoes[]', 'id' => 'permissao-' . $codigo, 'value' => $codigo, 'label' => $rotulo, 'help' => $ajuda, 'checked' => $marcada($codigo)]) ?>
                <?php } ?>
            </div>
        </section>

        <?php foreach (permissoesExtras() as $indice => $secao) { ?>
            <section class="<?= e($caixa) ?>" aria-labelledby="secao-extra-<?= (int) $indice ?>">
                <h2 id="secao-extra-<?= (int) $indice ?>" class="border-b border-border pb-1 text-label-md font-semibold text-text"><?= e($secao['titulo']) ?></h2>
                <?php if ($secao['descricao'] !== '') { ?>
                    <p class="mt-0.5 text-caption text-muted"><?= e($secao['descricao']) ?></p>
                <?php } ?>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <?php foreach ($secao['chaves'] as $item) { ?>
                        <?= component('checkbox', ['name' => 'permissoes[]', 'id' => 'permissao-' . $item['chave'], 'value' => $item['chave'], 'label' => $item['rotulo'], 'help' => $item['descricao'] !== '' ? $item['descricao'] : null, 'checked' => $marcada($item['chave'])]) ?>
                    <?php } ?>
                </div>
            </section>
        <?php } ?>

        <div class="flex flex-wrap justify-center gap-2 border-t border-border pt-4">
            <?= component('button', ['label' => $editando ? 'Salvar alterações' : 'Adicionar', 'icon' => 'save', 'variant' => 'success', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
            <?= component('button', ['label' => 'Voltar', 'icon' => 'rotate-ccw', 'variant' => 'orange', 'href' => site_url('permissoes')]) ?>
        </div>
    </form>
  </section>
</div>
