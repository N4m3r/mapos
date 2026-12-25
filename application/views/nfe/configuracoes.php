<?php
/**
 * Configurações fiscais: perfil da empresa, certificado A1, reforma tributária
 * (IBS/CBS), numeração das notas e parâmetros avançados.
 * O comportamento (perfil, prévia, certificado) está em
 * assets/js/modules/nfe/configuracoes.js.
 *
 * @var object      $configNfe
 * @var object|null $emitente
 * @var string      $custom_error  Erro da validação ou do salvamento (texto)
 * @var array       $opcoesIbscbs
 * @var bool        $opcaoTabelaOk
 * @var array       $parametrosAno
 */
$perfilAtual = function_exists('tributacao_perfil_atual') ? tributacao_perfil_atual($configNfe) : 'simples';
$perfis = function_exists('tributacao_perfis') ? tributacao_perfis() : [];
$reformaOficial = function_exists('tributacao_preset_reforma') ? tributacao_preset_reforma(2026) : [];
$pa = $parametrosAno ?? [];
$paAno = (int) ($pa['ano'] ?? date('Y'));
$temAliqSimples = property_exists($configNfe, 'simples_aliquota_efetiva');
$regimeNormal = (int) $configNfe->op_simp_nac === 1;
$reformaLigada = ! empty($configNfe->reforma_ativa) || $regimeNormal;
$caixa = 'overflow-hidden rounded-lg border border-border bg-surface p-4 shadow-card';
$valorOu = static fn ($valor, string $padrao): string => isset($valor) && $valor !== '' ? (string) $valor : $padrao;
$arquivo = 'block w-full rounded-sm border border-input bg-field px-3 py-2 text-body-md text-text file:mr-3 file:rounded-sm file:border-0 file:bg-surface-subtle file:px-3 file:py-1 file:text-label-md file:text-text focus:outline-3 focus:outline-offset-0 focus:outline-ring';
?>
<div class="flex max-w-4xl flex-col gap-4 pt-2 pb-8" <?= js_module('nfe/configuracoes') ?> data-url-salvar-certificado="<?= e(site_url('nfe/salvarCertificado')) ?>" data-url-testar-certificado="<?= e(site_url('nfe/testarCertificado')) ?>">
    <?= component('page-header', ['icon' => 'settings', 'title' => 'Configurações fiscais', 'subtitle' => 'Siga os 4 passos abaixo para deixar o sistema pronto para emitir notas.', 'actions' => [component('button', ['label' => 'Notas fiscais', 'icon' => 'receipt', 'variant' => 'orange', 'href' => site_url('nfe/gerenciar')])]]) ?>

    <?= component('alert', ['variant' => 'info', 'message' => 'Comece sempre no ambiente de Homologação (notas de teste, sem valor fiscal). Só mude para Produção depois de validar uma emissão completa.']) ?>

    <?php if (! empty($custom_error)) { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => (string) $custom_error]) ?>
    <?php } ?>

    <?php if (! $emitente) { ?>
        <?= component('alert', ['variant' => 'danger', 'title' => 'Atenção', 'message' => 'Cadastre os dados do emitente (CNPJ, IE e endereço) antes de emitir notas.']) ?>
        <p class="text-body-md"><?= component('link', ['label' => 'Ir para o cadastro do emitente', 'href' => site_url('mapos/emitente')]) ?></p>
    <?php } else { ?>
        <p class="rounded-lg border border-border bg-surface p-3 shadow-card text-body-md text-text">
            Emitente: <strong class="font-medium"><?= e($emitente->nome) ?></strong>, CNPJ <?= e($emitente->cnpj) ?>, IE <?= e($emitente->ie) ?>.
            <?= component('link', ['label' => 'Alterar dados do emitente', 'href' => site_url('mapos/emitente')]) ?>
        </p>
    <?php } ?>

    <form action="<?= e(site_url('nfe/configuracoes')) ?>" method="post" enctype="multipart/form-data" novalidate id="formFiscal" class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">

        <section class="<?= e($caixa) ?>" aria-labelledby="passo-1">
            <h2 id="passo-1" class="-mx-4 -mt-4 mb-4 border-b border-border bg-surface-subtle px-4 py-2.5 text-heading-sm text-text">1. Sua empresa</h2>
            <p class="mt-1 text-caption text-muted">Escolha como sua empresa é enquadrada. Não sabe? Pergunte ao seu contador.</p>

            <fieldset class="mt-4">
                <legend class="sr-only">Perfil da empresa</legend>
                <div class="grid gap-3 sm:grid-cols-3">
                    <?php foreach ($perfis as $chave => $perfil) { ?>
                        <label class="group relative flex cursor-pointer flex-col gap-1 rounded-lg border-2 border-border p-3 text-text has-checked:border-primary has-checked:bg-primary-tint has-focus-visible:outline-3 has-focus-visible:outline-ring"
                               data-perfil="<?= e($chave) ?>"
                               data-op="<?= (int) $perfil['preset']['op_simp_nac'] ?>"
                               data-csosn="<?= e((string) $perfil['preset']['csosn_padrao']) ?>"
                               data-cfop="<?= e($perfil['preset']['cfop_padrao']) ?>">
                            <input class="peer sr-only" type="radio" name="perfil_empresa" value="<?= e($chave) ?>" <?= $chave === $perfilAtual ? 'checked' : '' ?>>
                            <span class="flex items-center justify-between gap-2 text-label-md peer-checked:font-semibold">
                                <?= e($perfil['rotulo']) ?>
                                <span class="hidden text-text group-has-checked:inline-flex" aria-hidden="true"><?= icon('circle-check', ['class' => 'size-5']) ?></span>
                            </span>
                            <span class="text-caption text-muted"><?= e($perfil['descricao']) ?></span>
                        </label>
                    <?php } ?>
                </div>
            </fieldset>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div id="grupoAliquotaDas" class="<?= e($perfilAtual === 'normal' ? 'hidden' : '') ?>">
                    <?php if ($temAliqSimples) { ?>
                        <?= component('input', [
                            'name' => 'simples_aliquota_efetiva',
                            'label' => '% que você paga no DAS',
                            'value' => number_format((float) $configNfe->simples_aliquota_efetiva, 2, ',', ''),
                            'help' => 'Veja no extrato do Simples (PGDAS-D) a alíquota efetiva. Ex.: 6,00. Usado para estimar o imposto das cobranças.',
                            'attrs' => ['inputmode' => 'decimal', 'maxlength' => 6],
                        ]) ?>
                    <?php } else { ?>
                        <p class="text-caption text-muted">% do DAS: disponível após atualizar o banco de dados (migration).</p>
                    <?php } ?>
                </div>
                <?= component('input', ['name' => 'codigo_municipio', 'label' => 'Código IBGE do município', 'value' => $configNfe->codigo_municipio, 'required' => true, 'help' => '7 dígitos. Consulte em ibge.gov.br/explica/codigos-dos-municipios.php (Manaus: 1302603).', 'attrs' => ['maxlength' => 7, 'inputmode' => 'numeric', 'data-msg-vazio' => 'Informe o código IBGE do município.']]) ?>
                <?= component('input', ['name' => 'inscricao_municipal', 'label' => 'Inscrição municipal', 'value' => $configNfe->inscricao_municipal, 'help' => 'Necessária para nota de serviço (NFS-e). Deixe em branco se não possuir.', 'attrs' => ['maxlength' => 20]]) ?>
            </div>

            <?php if (! empty($opcaoTabelaOk)) {
                $regAtual = tributacao_regime_ibscbs($opcoesIbscbs, date('Y-m-d'), (int) $configNfe->op_simp_nac);
                $janela = tributacao_janela_opcao(date('Y-m-d'));
                $mapaOpc = [];
                foreach ($opcoesIbscbs as $o) {
                    $mapaOpc[$o['ano'] . '-' . $o['semestre']] = $o['regime'];
                }
                ?>
                <div id="grupoOpcaoIbscbs" class="mt-4 <?= e($regimeNormal ? 'hidden' : '') ?>">
                    <h3 class="text-body-strong text-text">IBS/CBS a partir de 2027</h3>
                    <?php if ($janela && ($janela['aberta'] || $janela['dias_para_abrir'] <= 30)) { ?>
                        <div class="mt-2">
                            <?= component('alert', ['variant' => 'warning', 'message' => $janela['rotulo'] . ': ' . ($janela['aberta'] ? 'aberta até ' : 'abre em ') . date('d/m/Y', strtotime($janela[$janela['aberta'] ? 'fim' : 'inicio'])) . '. Fale com seu contador antes do prazo.']) ?>
                        </div>
                    <?php } ?>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <?php foreach ([[2027, 1], [2027, 2], [2028, 1], [2028, 2]] as $sm) {
                            $k = $sm[0] . '-' . $sm[1]; ?>
                            <?= component('select', [
                                'name' => 'opcao_ibscbs[' . $k . ']',
                                'id' => 'opc_' . $k,
                                'label' => $sm[0] . '/' . $sm[1],
                                'options' => ['das' => 'Dentro do DAS', 'regular' => 'Regime regular (por fora do DAS)'],
                                'selected' => $mapaOpc[$k] ?? 'das',
                            ]) ?>
                        <?php } ?>
                    </div>
                    <p class="mt-2 text-caption text-muted"><?= e(tributacao_texto_credito_cliente($regAtual)) ?></p>
                </div>
            <?php } ?>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="passo-2">
            <h2 id="passo-2" class="-mx-4 -mt-4 mb-4 border-b border-border bg-surface-subtle px-4 py-2.5 text-heading-sm text-text">2. Certificado digital</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="flex min-w-0 flex-col gap-1.5">
                    <label for="certificado" class="text-label-md text-text">Arquivo .pfx / .p12</label>
                    <input type="file" id="certificado" name="certificado" accept=".pfx,.p12" aria-describedby="certificado-ajuda" class="<?= e($arquivo) ?>">
                    <p id="certificado-ajuda" class="text-caption text-muted">
                        <?= ! empty($configNfe->certificado_path) ? 'Certificado atual: ' . e(basename($configNfe->certificado_path)) . ' (envie um novo arquivo apenas para substituir).' : 'Nenhum certificado enviado ainda.' ?>
                    </p>
                </div>
                <?= component('input', ['name' => 'senha_certificado', 'label' => 'Senha do certificado', 'type' => 'password', 'autocomplete' => 'new-password', 'help' => 'A senha é guardada criptografada. Deixe em branco para manter a atual.']) ?>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <?= component('button', ['label' => 'Salvar certificado', 'icon' => 'save', 'variant' => 'outline', 'id' => 'btnSalvarCert']) ?>
                <?= component('button', ['label' => 'Testar certificado', 'icon' => 'shield-check', 'variant' => 'outline', 'disabled' => empty($configNfe->certificado_path), 'id' => 'btnTestarCert']) ?>
            </div>
            <p class="mt-2 text-caption text-muted">1) Selecione o .pfx e a senha e clique em Salvar certificado. 2) Depois clique em Testar certificado (leitura, senha, validade, assinatura e comunicação com a SEFAZ). Isso não mexe nos demais campos.</p>
            <div id="salvarCertResultado" class="mt-3 flex flex-col gap-2" role="status" aria-live="polite"></div>
            <div id="testeCertResultado" class="mt-3 flex flex-col gap-2" role="status" aria-live="polite"></div>

            <div class="mt-4 max-w-sm">
                <?= component('select', [
                    'name' => 'ambiente',
                    'label' => 'Ambiente',
                    'options' => ['2' => 'Homologação (testes, sem valor fiscal)', '1' => 'Produção'],
                    'selected' => (string) $configNfe->ambiente,
                    'help' => 'Use Homologação até validar uma emissão completa.',
                ]) ?>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="passo-3">
            <h2 id="passo-3" class="-mx-4 -mt-4 mb-4 border-b border-border bg-surface-subtle px-4 py-2.5 text-heading-sm text-text">3. Reforma Tributária (IBS/CBS)</h2>
            <div class="mt-3 flex flex-col gap-3">
                <?= component('alert', ['variant' => 'info', 'message' => '2026 é ano de teste: os valores aparecem na nota mas não são cobrados. Para empresas do Simples o preenchimento em 2026 é opcional. Confirme com seu contador.']) ?>
                <div id="avisoRegimeNormal" class="<?= e($regimeNormal ? '' : 'hidden') ?>">
                    <?= component('alert', ['variant' => 'warning', 'message' => 'Empresa do regime normal: o IBS/CBS é obrigatório na NF-e e será sempre enviado.']) ?>
                </div>
                <div id="reforma_ativa_caixa">
                    <?= component('switch', [
                        'name' => 'reforma_ativa',
                        'label' => 'Mostrar IBS/CBS na nota',
                        'checked' => $reformaLigada,
                        'help' => 'Desligado, a nota sai como hoje. Comece em Homologação. A NFS-e passa a levar IBS/CBS automaticamente quando o layout for liberado.',
                    ]) ?>
                </div>
            </div>

            <div id="reforma_campos" class="mt-4 flex flex-col gap-4 <?= e($reformaLigada ? '' : 'hidden') ?>">
                <div class="flex flex-wrap items-center gap-3">
                    <?= component('button', ['label' => 'Usar valores oficiais de ' . $paAno, 'icon' => 'circle-check', 'variant' => 'outline', 'id' => 'btnReformaOficial', 'attrs' => [
                        'data-cbs' => (string) ($pa['cbs'] ?? 0.9),
                        'data-ibsuf' => (string) ($pa['ibs_uf'] ?? 0.1),
                        'data-ibsmun' => (string) ($pa['ibs_mun'] ?? 0),
                        'data-cst' => (string) ($reformaOficial['reforma_cst'] ?? '000'),
                        'data-cclass' => (string) ($reformaOficial['reforma_cclasstrib'] ?? '000001'),
                    ]]) ?>
                    <?php if (! empty($pa['estimado']) || empty($pa['confirmado'])) { ?>
                        <?= component('pill-status', ['label' => 'Estimado: confirme com o contador', 'variant' => 'warning', 'dot' => false]) ?>
                    <?php } ?>
                    <span class="rounded-md bg-info-soft px-3 py-1.5 text-caption text-info-ink" id="reformaPrevia" aria-live="polite"></span>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <?= component('input', ['name' => 'reforma_cbs', 'label' => 'CBS (%)', 'value' => $valorOu($configNfe->reforma_cbs ?? null, '0.9000'), 'help' => 'Imposto federal (substitui PIS/COFINS). Vale para notas de 2026; de 2027 em diante o sistema usa a tabela anual.', 'attrs' => ['inputmode' => 'decimal']]) ?>
                    <?= component('input', ['name' => 'reforma_ibs_uf', 'label' => 'IBS estadual (%)', 'value' => $valorOu($configNfe->reforma_ibs_uf ?? null, '0.1000'), 'help' => 'Parte do estado. Teste 2026: 0,1%.', 'attrs' => ['inputmode' => 'decimal']]) ?>
                    <?= component('input', ['name' => 'reforma_ibs_mun', 'label' => 'IBS municipal (%)', 'value' => $valorOu($configNfe->reforma_ibs_mun ?? null, '0.0000'), 'help' => 'Parte do município. Em 2026 é 0.', 'attrs' => ['inputmode' => 'decimal']]) ?>
                </div>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="passo-4">
            <h2 id="passo-4" class="-mx-4 -mt-4 mb-4 border-b border-border bg-surface-subtle px-4 py-2.5 text-heading-sm text-text">4. Numeração das notas</h2>
            <p class="mt-1 text-caption text-muted">Se já emitiu notas em outro sistema, informe o próximo número livre de cada série.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <?= component('input', ['name' => 'serie_nfe', 'label' => 'NF-e (venda): série', 'value' => $configNfe->serie_nfe, 'required' => true, 'help' => 'Nota de venda de produtos (modelo 55). Normalmente série 1.', 'attrs' => ['maxlength' => 3, 'data-msg-vazio' => 'Informe a série da NF-e.']]) ?>
                <?= component('input', ['name' => 'proximo_numero_nfe', 'label' => 'NF-e: próximo número', 'type' => 'number', 'value' => $configNfe->proximo_numero_nfe, 'required' => true, 'attrs' => ['min' => 1, 'data-msg-vazio' => 'Informe o próximo número da NF-e.']]) ?>
                <?php if (property_exists($configNfe, 'serie_nfce')) { ?>
                    <?= component('input', ['name' => 'serie_nfce', 'label' => 'NFC-e (PDV): série', 'type' => 'number', 'value' => $configNfe->serie_nfce, 'help' => 'Cupom fiscal eletrônico do PDV (modelo 65).', 'attrs' => ['min' => 1, 'max' => 999]]) ?>
                    <?= component('input', ['name' => 'proximo_numero_nfce', 'label' => 'NFC-e: próximo número', 'type' => 'number', 'value' => $configNfe->proximo_numero_nfce, 'attrs' => ['min' => 1]]) ?>
                <?php } ?>
                <?= component('input', ['name' => 'serie_dps', 'label' => 'NFS-e (serviço): série', 'value' => $configNfe->serie_dps, 'required' => true, 'help' => 'Nota de serviço das Ordens de Serviço (DPS, padrão nacional).', 'attrs' => ['maxlength' => 5, 'data-msg-vazio' => 'Informe a série da NFS-e.']]) ?>
                <?= component('input', ['name' => 'proximo_numero_dps', 'label' => 'NFS-e: próximo número', 'type' => 'number', 'value' => $configNfe->proximo_numero_dps, 'required' => true, 'attrs' => ['min' => 1, 'data-msg-vazio' => 'Informe o próximo número da NFS-e.']]) ?>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="avancado-titulo">
            <details>
                <summary class="cursor-pointer text-heading-sm text-text" id="avancado-titulo">Avançado <span class="text-caption font-normal text-muted">(para o contador)</span></summary>
                <p class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-body-md">
                    <?= component('link', ['label' => 'Tabelas da Reforma Tributária', 'href' => site_url('tributacao/tabelas')]) ?>
                    <?= component('link', ['label' => 'Central da Reforma Tributária', 'href' => site_url('tributacao/central')]) ?>
                    <?= component('link', ['label' => 'Simulador DAS x regime regular', 'href' => site_url('tributacao/simulador')]) ?>
                </p>
                <p class="mt-2 text-caption text-muted">Estes campos são preenchidos automaticamente ao escolher o perfil no passo 1. Só altere com orientação do contador.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <?= component('select', ['name' => 'op_simp_nac', 'label' => 'Situação no Simples Nacional', 'options' => ['3' => 'Optante - ME/EPP', '2' => 'Optante - MEI', '1' => 'Não optante'], 'selected' => (string) $configNfe->op_simp_nac]) ?>
                    <?= component('select', ['name' => 'csosn_padrao', 'label' => 'CSOSN padrão', 'options' => ['102' => '102 - Tributada sem permissão de crédito', '101' => '101 - Tributada com permissão de crédito', '103' => '103 - Isenção do ICMS para faixa de receita', '400' => '400 - Não tributada pelo Simples Nacional', '500' => '500 - ICMS cobrado anteriormente por ST'], 'selected' => (string) $configNfe->csosn_padrao]) ?>
                </div>

                <?php if (is_object($configNfe) && property_exists($configNfe, 'icms_cst_padrao')) { ?>
                    <div id="blocoRegimeNormal" class="mt-4 <?= e($regimeNormal ? '' : 'hidden') ?>">
                        <h3 class="text-body-strong text-text">Regime normal (Lucro Presumido/Real)</h3>
                        <div class="mt-3 grid gap-4 sm:grid-cols-2">
                            <?= component('select', ['name' => 'icms_cst_padrao', 'label' => 'CST do ICMS padrão', 'options' => ['00' => '00 - Tributada integralmente', '40' => '40 - Isenta', '41' => '41 - Não tributada', '50' => '50 - Suspensão', '60' => '60 - ICMS cobrado antes por ST'], 'selected' => (string) $configNfe->icms_cst_padrao, 'help' => 'Cada produto pode ter o seu no cadastro.']) ?>
                            <?= component('select', ['name' => 'pis_cofins_regime', 'label' => 'PIS e COFINS', 'options' => ['cumulativo' => 'Cumulativo (PIS 0,65% e COFINS 3%)', 'nao_cumulativo' => 'Não cumulativo (PIS 1,65% e COFINS 7,6%)'], 'selected' => (string) $configNfe->pis_cofins_regime]) ?>
                            <?= component('input', ['name' => 'icms_aliquota_interna', 'label' => 'ICMS dentro do estado (%)', 'value' => $configNfe->icms_aliquota_interna, 'attrs' => ['inputmode' => 'decimal']]) ?>
                            <?= component('input', ['name' => 'icms_aliquota_interestadual', 'label' => 'ICMS para outro estado (%)', 'value' => $configNfe->icms_aliquota_interestadual, 'help' => 'Em geral 12% (7% do Sul/Sudeste para Norte, Nordeste, Centro-Oeste e ES).', 'attrs' => ['inputmode' => 'decimal']]) ?>
                            <?= component('input', ['name' => 'pis_cofins_cst', 'label' => 'CST do PIS/COFINS', 'value' => $configNfe->pis_cofins_cst, 'help' => '01 = tributado pela alíquota normal.', 'attrs' => ['maxlength' => 2, 'inputmode' => 'numeric']]) ?>
                        </div>
                    </div>
                <?php } ?>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <?= component('input', ['name' => 'cfop_padrao', 'label' => 'CFOP padrão', 'value' => $configNfe->cfop_padrao, 'required' => true, 'help' => '5102 = venda de mercadoria adquirida de terceiros, dentro do estado. Produtos podem ter CFOP próprio no cadastro.', 'attrs' => ['maxlength' => 4, 'inputmode' => 'numeric', 'data-msg-vazio' => 'Informe o CFOP padrão.']]) ?>
                    <?= component('input', ['name' => 'reforma_cst', 'label' => 'CST do IBS/CBS', 'value' => $valorOu($configNfe->reforma_cst ?? null, '000'), 'help' => '3 dígitos. 000 = tributação integral (padrão).', 'attrs' => ['maxlength' => 3, 'inputmode' => 'numeric']]) ?>
                    <?= component('input', ['name' => 'reforma_cclasstrib', 'label' => 'cClassTrib', 'value' => $valorOu($configNfe->reforma_cclasstrib ?? null, '000001'), 'help' => '6 dígitos. Classificação tributária do IBS/CBS. 000001 = tributação integral.', 'attrs' => ['maxlength' => 6, 'inputmode' => 'numeric']]) ?>
                    <?php if (is_object($configNfe) && property_exists($configNfe, 'reforma_cindop')) { ?>
                        <?= component('input', ['name' => 'reforma_cindop', 'label' => 'Indicador da operação (NFS-e)', 'value' => $configNfe->reforma_cindop ?? null, 'placeholder' => '000000', 'help' => 'cIndOp, 6 dígitos (Anexo VIII da NFS-e: código do serviço x NBS). Vazio = a NFS-e sai sem o grupo IBS/CBS. Peça o código ao contador. Cada serviço pode ter o seu no cadastro de serviços.', 'attrs' => ['maxlength' => 6, 'inputmode' => 'numeric']]) ?>
                        <div class="sm:col-span-2">
                            <?= component('checkbox', ['name' => 'reforma_indfinal', 'label' => 'Consumidor final (NFS-e): a maioria dos meus clientes é pessoa física / uso próprio', 'checked' => ! empty($configNfe->reforma_indfinal)]) ?>
                        </div>
                    <?php } ?>
                    <?= component('select', ['name' => 'tp_ret_issqn', 'label' => 'Retenção do ISSQN', 'options' => ['1' => '1 - Não retido', '2' => '2 - Retido pelo tomador'], 'selected' => (string) $configNfe->tp_ret_issqn]) ?>
                    <?= component('input', ['name' => 'reg_esp_trib', 'label' => 'Regime especial de tributação', 'type' => 'number', 'value' => $configNfe->reg_esp_trib, 'help' => '0 = Nenhum (padrão para a maioria das empresas do Simples).', 'attrs' => ['min' => 0, 'max' => 6]]) ?>
                    <?= component('input', ['name' => 'aliquota_iss', 'label' => 'Alíquota ISS (%)', 'value' => $configNfe->aliquota_iss, 'help' => 'Informativa. No Simples Nacional o ISS é apurado pelo DAS.', 'attrs' => ['inputmode' => 'decimal']]) ?>
                    <?= component('input', ['name' => 'ctribnac_padrao', 'label' => 'Cód. Tributação Nacional padrão', 'value' => $valorOu($configNfe->ctribnac_padrao ?? null, '010701'), 'help' => '6 dígitos. Usado na emissão automática (com boleto) e como sugestão no assistente. Padrão: 010701 (suporte em informática).', 'attrs' => ['maxlength' => 6, 'inputmode' => 'numeric', 'list' => 'listaCtribnac']]) ?>
                    <?= component('input', ['name' => 'ctribmun_padrao', 'label' => 'Cód. Tributação Municipal padrão', 'value' => $valorOu($configNfe->ctribmun_padrao ?? null, '100'), 'help' => 'Padrão: 100 (validado em Manaus com cTribNac 010701).', 'attrs' => ['maxlength' => 10]]) ?>
                    <?php if (property_exists($configNfe, 'serie_nfce')) { ?>
                        <?= component('input', ['name' => 'csc_id', 'label' => 'ID do CSC', 'value' => $configNfe->csc_id, 'placeholder' => '000001', 'attrs' => ['maxlength' => 10]]) ?>
                        <?= component('input', ['name' => 'csc', 'label' => 'CSC (token)', 'value' => $configNfe->csc, 'autocomplete' => 'off', 'help' => 'Código de Segurança do Contribuinte, gerado no portal da SEFAZ do seu estado (um para homologação e outro para produção). Sem ele a NFC-e não é emitida.', 'attrs' => ['maxlength' => 64]]) ?>
                    <?php } ?>
                </div>
            </details>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <?= component('button', ['label' => 'Voltar', 'variant' => 'ghost', 'href' => site_url('nfe/gerenciar')]) ?>
            <?= component('button', ['label' => 'Salvar configurações', 'icon' => 'save', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
        </div>
    </form>
    <?php $this->load->view('nfe/_datalist_ctribnac'); ?>
</div>
