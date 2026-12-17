<?php
/**
 * Reforma tributária do item (IBS/CBS, NBS, ICMS), usada nos formulários de
 * produto e de serviço. Seção recolhível e opcional: vazio usa o padrão da
 * configuração fiscal da empresa.
 *
 * O módulo tributacao/classificacao (no wrapper) liga o botão "Sugerir pelo
 * código do serviço" (só em serviço).
 *
 * @var string                $tipo     produto | servico
 * @var array<string, string> $valores  classificacao_valores()
 * @var array<string, string> $erros    Por campo (opcional)
 */
$this->load->helper('classificacao_fiscal');
$erros = $erros ?? [];
$config = $this->db->table_exists('configuracoes_nfe') ? $this->db->get_where('configuracoes_nfe', ['id' => 1])->row() : null;
$padrao = classificacao_efetiva([], $config ?: [], $tipo);
$ehServico = $tipo === 'servico';
$temIcms = ! $ehServico && $this->db->field_exists('icms_cst', 'produtos');
$aberto = ($valores['ibscbs_cst'] ?? '') !== ''
    || ($ehServico && (($valores['nbs'] ?? '') !== '' || ($valores['cindop'] ?? '') !== ''))
    || (! $ehServico && ($valores['origem'] ?? '') !== '');

$campo = static fn (string $nome, array $props) => $props + [
    'name' => $nome,
    'value' => ($valores[$nome] ?? '') !== '' ? $valores[$nome] : null,
    'error' => $erros[$nome] ?? null,
];
$padraoDe = static fn (string $chave) => 'Padrão da empresa: ' . ($padrao[$chave] ?: 'não definido');
?>
<section class="rounded-xl border border-border bg-surface p-4 sm:p-6" aria-labelledby="secao-reforma" <?= js_module('tributacao/classificacao') ?>>
    <details<?= $aberto ? ' open' : '' ?>>
        <summary class="cursor-pointer text-heading-sm text-text" id="secao-reforma">
            Reforma tributária <span class="text-caption font-normal text-muted">(opcional: vazio usa o padrão da empresa)</span>
        </summary>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <?php if (! $ehServico) { ?>
                <?= component('select', [
                    'name' => 'origem',
                    'label' => 'Origem da mercadoria',
                    'placeholder' => 'Padrão (0 - Nacional)',
                    'options' => [
                        '0' => '0 - Nacional', '1' => '1 - Estrangeira, importação direta', '2' => '2 - Estrangeira, adquirida no mercado interno',
                        '3' => '3 - Nacional, importado acima de 40%', '4' => '4 - Nacional, processos básicos', '5' => '5 - Nacional, importado até 40%',
                        '6' => '6 - Estrangeira, importação direta sem similar', '7' => '7 - Estrangeira, mercado interno sem similar', '8' => '8 - Nacional, importado acima de 70%',
                    ],
                    'selected' => ($valores['origem'] ?? '') !== '' ? $valores['origem'] : null,
                    'error' => $erros['origem'] ?? null,
                ]) ?>
            <?php } else { ?>
                <?= component('input', $campo('nbs', [
                    'label' => 'NBS (9 dígitos)',
                    'help' => 'Código da Nomenclatura Brasileira de Serviços.',
                    'attrs' => ['maxlength' => 9, 'inputmode' => 'numeric', 'data-reforma' => 'nbs'],
                ])) ?>
                <?= component('input', $campo('cindop', [
                    'label' => 'Indicador da operação (cIndOp, 6 dígitos)',
                    'placeholder' => $padraoDe('cindop'),
                    'attrs' => ['maxlength' => 6, 'inputmode' => 'numeric', 'data-reforma' => 'cindop'],
                ])) ?>
            <?php } ?>
            <?= component('input', $campo('ibscbs_cst', [
                'label' => 'CST do IBS/CBS (3 dígitos)',
                'placeholder' => $padraoDe('cst'),
                'attrs' => ['maxlength' => 3, 'inputmode' => 'numeric', 'data-reforma' => 'cst'],
            ])) ?>
            <?= component('input', $campo('ibscbs_cclasstrib', [
                'label' => 'Classificação tributária (cClassTrib, 6 dígitos)',
                'placeholder' => $padraoDe('cclasstrib'),
                'attrs' => ['maxlength' => 6, 'inputmode' => 'numeric', 'data-reforma' => 'cclasstrib'],
            ])) ?>
            <?php if ($temIcms) { ?>
                <?= component('select', [
                    'name' => 'icms_cst',
                    'label' => 'CST do ICMS (regime normal)',
                    'placeholder' => 'Padrão da empresa',
                    'options' => ['00' => '00 - Tributada integralmente', '40' => '40 - Isenta', '41' => '41 - Não tributada', '50' => '50 - Suspensão', '60' => '60 - ICMS cobrado antes por ST'],
                    'selected' => ($valores['icms_cst'] ?? '') !== '' ? $valores['icms_cst'] : null,
                    'error' => $erros['icms_cst'] ?? null,
                ]) ?>
                <?= component('input', $campo('icms_aliquota', [
                    'label' => 'Alíquota de ICMS (%)',
                    'placeholder' => 'Vazio = padrão da empresa',
                    'attrs' => ['maxlength' => 6, 'inputmode' => 'decimal'],
                ])) ?>
            <?php } ?>
            <?php if (! $ehServico) { ?>
                <?= component('input', $campo('p_red_ibscbs', [
                    'label' => 'Redução da alíquota (%)',
                    'placeholder' => 'Só se houver redução, de 0 a 100',
                    'attrs' => ['maxlength' => 8, 'inputmode' => 'decimal'],
                ])) ?>
            <?php } ?>
        </div>
        <p class="mt-3 text-caption text-muted">Preencha o CST e a classificação juntos (a classificação começa pelo CST). Se um deles faltar ou não bater, vale o padrão da empresa.</p>
        <?php if ($ehServico) { ?>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <?= component('button', ['label' => 'Sugerir pelo código do serviço', 'icon' => 'search', 'variant' => 'outline', 'attrs' => ['data-reforma-sugerir' => site_url('tributacao/sugerir'), 'data-reforma-codigo' => 'codigo_servico_municipio']]) ?>
                <span class="text-caption text-muted" data-reforma-msg role="status" aria-live="polite"></span>
            </div>
            <div class="mt-3 hidden" data-reforma-opcoes></div>
        <?php } ?>
    </details>
</section>
