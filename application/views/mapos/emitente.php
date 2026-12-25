<?php
/**
 * Emitente (#2846): os dados da empresa que saem nas impressões, nos e-mails
 * e no PIX, num formulário só, no padrão dos formulários da v5 (#2851).
 *
 * - Sem emitente cadastrado, o mesmo formulário cadastra; com, edita (o id
 *   nunca vem do POST).
 * - O logo é opcional (PNG, JPG ou BMP até 2 MB); enviar outro troca só o
 *   arquivo dele.
 * - O CEP preenche o endereço (módulo usuarios/formulario, o mesmo dos
 *   clientes).
 *
 * - Conferência fiscal: o que falta para emitir nota (checklist do fork) e o
 *   link para as configurações fiscais.
 *
 * @var object|null           $emitente
 * @var array<string, array|string> $checklist ver emitente_checklist_fiscal()
 * @var array{prontos: int, total: int} $resumoChecklist
 * @var bool                  $configFiscalExiste
 * @var array<string, string> $valores
 * @var array<string, string> $erros
 */
$erroGeral = $erros['_geral'] ?? null;
$errosDeCampo = array_diff_key($erros, ['_geral' => true]);
$caixa = 'rounded-xl border border-border bg-surface p-4 shadow-card sm:p-5';
$grade = 'mt-4 grid gap-4 sm:grid-cols-2';
$campo = static fn (string $nome, array $props) => $props + [
    'name' => $nome,
    'value' => ($valores[$nome] ?? '') !== '' ? $valores[$nome] : null,
    'error' => $errosDeCampo[$nome] ?? null,
];
$logo = (string) ($emitente->url_logo ?? '');
$checklist = $checklist ?? [];
$resumo = $resumoChecklist ?? ['prontos' => 0, 'total' => 0];
$tudoPronto = $resumo['total'] > 0 && $resumo['prontos'] === $resumo['total'];
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('usuarios/emitente') ?>>
    <?= component('page-header', [
        'icon' => 'building',
        'title' => 'Dados do emitente',
        'subtitle' => 'Empresa que aparece no cabeçalho das OS, orçamentos, vendas, recibos e notas fiscais.',
        'actions' => ! empty($configFiscalExiste) ? [component('button', ['label' => 'Configurações fiscais', 'icon' => 'receipt', 'variant' => 'dark', 'href' => site_url('nfe/configuracoes')])] : null,
    ]) ?>

    <?php if ($emitente === null) { ?>
        <?= component('alert', ['variant' => 'info', 'message' => 'Nenhum emitente cadastrado ainda. Preencha os dados para as impressões e o PIX saírem completos.']) ?>
    <?php } ?>
    <?php if ($erroGeral !== null) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => $erroGeral]) ?>
    <?php } elseif ($errosDeCampo !== []) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => count($errosDeCampo) === 1 ? 'Confira o campo destacado.' : 'Confira os ' . count($errosDeCampo) . ' campos destacados.']) ?>
    <?php } ?>

    <section class="grid gap-4 sm:grid-cols-3" aria-label="Resumo do emitente" data-emitente-resumo>
        <?= component('kpi-card', ['label' => 'Pronto para emitir', 'value' => $resumo['prontos'] . '/' . $resumo['total'], 'icon' => 'receipt', 'accent' => $tudoPronto ? 'success' : 'warning', 'caption' => $tudoPronto ? 'Todos os itens conferidos.' : 'Veja o que falta mais abaixo.']) ?>
        <?= component('kpi-card', ['label' => 'Identificação', 'value' => (string) (($valores['nome_fantasia'] ?? '') !== '' ? $valores['nome_fantasia'] : (($valores['nome'] ?? '') !== '' ? $valores['nome'] : 'sem nome')), 'icon' => 'building', 'accent' => 'info', 'caption' => (string) (($valores['cnpj'] ?? '') !== '' ? $valores['cnpj'] : 'CNPJ não informado')]) ?>
        <?= component('kpi-card', ['label' => 'Logo', 'value' => $logo !== '' ? 'Cadastrada' : 'Não enviada', 'icon' => 'image', 'accent' => $logo !== '' ? 'success' : 'neutral', 'caption' => $logo !== '' ? 'Aparece nos documentos.' : 'Os documentos saem sem logo.']) ?>
    </section>

    <form method="post" action="<?= e(site_url('mapos/emitente')) ?>" enctype="multipart/form-data" novalidate class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

        <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <section class="<?= e($caixa) ?>" aria-labelledby="secao-empresa">
                <h2 id="secao-empresa" class="text-heading-sm font-semibold text-text">Dados da empresa</h2>

                <h3 class="mt-4 mb-3 border-b border-border pb-1 text-label-md font-semibold text-text">Identificação</h3>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="sm:col-span-2"><?= component('input', $campo('nome', ['label' => 'Razão social', 'required' => true, 'autocomplete' => 'organization', 'attrs' => ['maxlength' => 255, 'data-msg-vazio' => 'Informe a razão social.']])) ?></div>
                    <div class="sm:col-span-2"><?= component('input', $campo('nome_fantasia', ['label' => 'Nome fantasia', 'help' => 'É o nome que o cliente reconhece. Vai como xFant na NF-e.', 'attrs' => ['maxlength' => 255]])) ?></div>
                    <div class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-2 sm:col-span-2">
                    <?= component('input', $campo('cnpj', ['label' => 'CNPJ ou CPF', 'required' => true, 'help' => 'Digite 00.000.000/0000-00 para ocultar o CNPJ nos documentos.', 'attrs' => ['data-mascara' => 'documento', 'maxlength' => 45, 'data-msg-vazio' => 'Informe o CNPJ ou CPF.']])) ?>
                    <?= component('button', ['label' => 'Buscar CNPJ', 'icon' => 'search', 'variant' => 'outline', 'class' => 'mt-7', 'attrs' => ['data-buscar-cnpj-emitente' => true, 'title' => 'Preenche os dados da empresa pela Receita']]) ?>
                </div>

                    <?= component('input', $campo('ie', ['label' => 'Inscrição estadual', 'help' => 'Ou ISENTO, se não for contribuinte de ICMS.', 'attrs' => ['maxlength' => 50]])) ?>
                    <?= component('input', $campo('inscricao_municipal', ['label' => 'Inscrição municipal', 'help' => 'Exigida pela NFS-e na maioria dos municípios.', 'attrs' => ['maxlength' => 20]])) ?>
                </div>

                <h3 class="mt-6 mb-3 border-b border-border pb-1 text-label-md font-semibold text-text">Endereço <span class="text-caption font-normal text-muted">Digite o CEP para preencher o resto.</span></h3>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <?= component('input', $campo('cep', ['label' => 'CEP', 'required' => true, 'autocomplete' => 'postal-code', 'attrs' => ['data-mascara' => 'cep', 'inputmode' => 'numeric', 'maxlength' => 9, 'data-msg-vazio' => 'Informe o CEP.']])) ?>
                    <div class="sm:col-span-2"><?= component('input', $campo('rua', ['label' => 'Rua', 'required' => true, 'autocomplete' => 'address-line1', 'attrs' => ['maxlength' => 70, 'data-msg-vazio' => 'Informe a rua.']])) ?></div>
                    <?= component('input', $campo('numero', ['label' => 'Número', 'required' => true, 'attrs' => ['maxlength' => 15, 'data-msg-vazio' => 'Informe o número.']])) ?>
                    <?= component('input', $campo('complemento', ['label' => 'Complemento', 'attrs' => ['maxlength' => 45]])) ?>
                    <?= component('input', $campo('bairro', ['label' => 'Bairro', 'required' => true, 'attrs' => ['maxlength' => 45, 'data-msg-vazio' => 'Informe o bairro.']])) ?>
                    <div class="grid grid-cols-[minmax(0,1fr)_7rem] gap-4 sm:col-span-2">
                    <?= component('input', $campo('cidade', ['label' => 'Cidade', 'required' => true, 'autocomplete' => 'address-level2', 'attrs' => ['maxlength' => 45, 'data-msg-vazio' => 'Informe a cidade.']])) ?>
                    <?= component('select', [
                        'name' => 'estado',
                        'label' => 'UF',
                        'required' => true,
                        'placeholder' => '—',
                        'options' => array_combine(array_keys(ufsDoBrasil()), array_keys(ufsDoBrasil())),
                        'selected' => $valores['estado'] !== '' ? strtoupper($valores['estado']) : null,
                        'error' => $errosDeCampo['estado'] ?? null,
                        'attrs' => ['data-msg-vazio' => 'Escolha a UF.'],
                    ]) ?>
                </div>

                </div>

                <h3 class="mt-6 mb-3 border-b border-border pb-1 text-label-md font-semibold text-text">Contato</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    <?= component('input', $campo('telefone', ['label' => 'Telefone', 'type' => 'tel', 'required' => true, 'autocomplete' => 'tel', 'attrs' => ['data-mascara' => 'telefone', 'maxlength' => 20, 'data-msg-vazio' => 'Informe o telefone.']])) ?>
                    <?= component('input', $campo('email', ['label' => 'E-mail', 'type' => 'email', 'required' => true, 'autocomplete' => 'email', 'help' => 'Remetente dos e-mails do sistema.', 'attrs' => ['maxlength' => 255, 'data-msg-vazio' => 'Informe o e-mail.']])) ?>
                </div>

                <div class="mt-6 flex justify-end border-t border-border pt-4">
                    <?= component('button', ['label' => $emitente === null ? 'Cadastrar emitente' : 'Salvar alterações', 'icon' => 'save', 'type' => 'submit', 'variant' => 'blue', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
                </div>
            </section>

            <div class="flex min-w-0 flex-col gap-4">
                <section class="<?= e($caixa) ?>" aria-labelledby="secao-logo">
                    <h2 id="secao-logo" class="text-heading-sm font-semibold text-text">Logo</h2>
                    <div class="mt-4 flex flex-col gap-4">
                <?php if ($logo !== '') { ?>
                    <img src="<?= e($logo) ?>" alt="Logo atual do emitente" class="h-24 w-auto max-w-56 shrink-0 rounded-md border border-border bg-field object-contain p-2">
                <?php } ?>
                <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                    <label for="emitente-logo" class="text-label-md text-text"><?= e($logo !== '' ? 'Trocar o logo' : 'Logo') ?></label>
                    <input type="file" id="emitente-logo" name="userfile" accept=".png,.jpg,.jpeg,.bmp"
                           aria-describedby="emitente-logo-ajuda<?= isset($errosDeCampo['userfile']) ? ' emitente-logo-erro' : '' ?>"<?= isset($errosDeCampo['userfile']) ? ' aria-invalid="true"' : '' ?>
                           class="block w-full rounded-sm border border-input bg-field px-3 py-2 text-body-md text-text file:mr-3 file:rounded-sm file:border-0 file:bg-surface-subtle file:px-3 file:py-1 file:text-label-md file:text-text focus:outline-3 focus:outline-offset-0 focus:outline-ring">
                    <p id="emitente-logo-ajuda" class="text-caption text-muted">Opcional. PNG, JPG ou BMP, até 2 MB. Sai no topo das impressões.</p>
                    <?php if (isset($errosDeCampo['userfile'])) { ?>
                        <p id="emitente-logo-erro" class="text-caption text-danger-ink"><?= e($errosDeCampo['userfile']) ?></p>
                    <?php } ?>
                </div>
            </div>

                </section>
        <?php if ($checklist !== []) { ?>
            <section class="<?= e($caixa) ?>" aria-labelledby="secao-fiscal">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 id="secao-fiscal" class="text-heading-sm text-text">Pronto para emitir nota</h2>
                        <p class="text-caption text-muted"><?= e($resumo['prontos'] . ' de ' . $resumo['total'] . ' itens conferidos.') ?></p>
                    </div>
                    <?= component('pill-status', $tudoPronto ? ['label' => 'Tudo pronto', 'variant' => 'success'] : ['label' => 'Falta configurar', 'variant' => 'warning']) ?>
                </div>
                <ul class="mt-4 flex flex-col gap-2">
                    <?php foreach ($checklist as $item) { ?>
                        <li class="flex items-start gap-2 text-body-md">
                            <span class="mt-0.5 shrink-0 text-muted"><?= icon(! empty($item['ok']) ? 'check' : 'x', ['class' => 'size-4']) ?></span>
                            <span class="min-w-0">
                                <span class="text-label-md text-text"><?= e($item['titulo']) ?></span>
                                <span class="block text-caption text-muted"><?= e($item['detalhe']) ?></span>
                                <?php if (empty($item['ok']) && ! empty($item['acao'])) { ?>
                                    <?= component('link', ['label' => 'Resolver', 'href' => site_url($item['acao'])]) ?>
                                <?php } ?>
                            </span>
                        </li>
                    <?php } ?>
                </ul>
            </section>
        <?php } ?>

            </div>
        </div>
    </form>

    <?php if ($emitente !== null && $logo !== '') { ?>
        <form method="post" action="<?= e(site_url('mapos/removerLogo')) ?>" class="flex justify-start">
            <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
            <input type="hidden" name="id" value="<?= (int) $emitente->id ?>">
            <?= component('button', ['label' => 'Remover logo', 'variant' => 'ghost', 'size' => 'sm', 'icon' => 'trash-2', 'type' => 'submit']) ?>
        </form>
    <?php } ?>
</div>
