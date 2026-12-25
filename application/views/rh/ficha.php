<?php
/**
 * Ficha do colaborador: cabeçalho com as ações, resumo de horas (semana,
 * banco, extras), dados cadastrais, últimas batidas, ausências, lançamentos e
 * ocorrências. Batida manual e registro de ausência abrem modais.
 */
$fmt = function ($min) {
    return $this->rh_calculo->minParaHoras($min);
};
$lblTipo = rhTiposBatidaCurtos();
$lblAus = rhTiposAusencia();
$lblLan = rhTiposLancamento();
$voltarFicha = '?voltar=' . rawurlencode('rh/ficha/' . (int) $colaborador->id);
$sem = $totais_semana ?? [];
$saldoMes = (int) ($horas['saldo_banco_min'] ?? 0);
$saldoSem = (int) ($sem['saldo_banco_min'] ?? 0);
$extras50 = (int) ($horas['minutos_extras_50'] ?? 0);
$extras100 = (int) ($horas['minutos_extras_100'] ?? 0);
$comp = date('m/Y', strtotime($competencia . '-01'));
$linhaDado = function ($rotulo, $valor, $classe = '') {
    return rhBloco('flex items-baseline justify-between gap-4 py-2', [
        rhBloco('text-caption text-muted', [$rotulo], 'span'),
        rhBloco('text-right text-body-md text-text ' . $classe, [(string) $valor], 'span'),
    ]);
};
$ctps = trim(trim(($colaborador->ctps_numero ?? '') . ' / ' . ($colaborador->ctps_serie ?? '') . ' ' . ($colaborador->ctps_uf ?? ''), ' /'));
$dados = [
    $linhaDado('Contrato', $colaborador->tipo_contrato),
    $linhaDado('Admissão', rhDataBr($colaborador->admissao)),
];
if (! empty($colaborador->demissao)) {
    $dados[] = $linhaDado('Demissão', rhDataBr($colaborador->demissao) . (! empty($colaborador->tipo_desligamento) ? ' · ' . $colaborador->tipo_desligamento : ''), 'text-danger-ink');
}
array_push(
    $dados,
    $linhaDado('CPF', $colaborador->cpf ?: '-'),
    $linhaDado('CTPS', $ctps !== '' ? $ctps : '-'),
    $linhaDado('PIS/PASEP', $colaborador->pis_pasep ?? '-'),
    $linhaDado('Celular', $colaborador->celular ?: '-'),
    $linhaDado('E-mail', $colaborador->email ?: '-')
);
if ($pode_financeiro) {
    $dados[] = $linhaDado('Salário base', $colaborador->salario_base ? rhBrl($colaborador->salario_base) : '-');
    $dados[] = $linhaDado('PIX', ($colaborador->pix_tipo ? $colaborador->pix_tipo . ': ' : '') . ($colaborador->pix_chave ?: '-'));
}
$dados[] = $linhaDado('Acesso/login', $colaborador->usuarios_id ? 'Vinculado (bate ponto)' : 'Sem acesso');

$acoesBatidas = $pode_editar ? component('button', ['label' => 'Batida manual', 'icon' => 'plus', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'modal-batida-manual', 'data-rh-novo' => true]]) : null;
$acoesAusencia = $pode_editar ? component('button', ['label' => 'Registrar', 'icon' => 'plus', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'modal-ausencia', 'data-rh-novo' => true]]) : null;
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none" <?= js_module('rh/modal-dados') ?>>
    <?php $this->load->view('rh/_subnav', ['ativo' => $rh_ativo ?? 'colaboradores']); ?>
    <?php $this->load->view('rh/_migalha', ['atual' => $colaborador->nome]); ?>

    <section class="flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 sm:p-6" aria-label="Colaborador">
        <div class="flex flex-wrap items-center gap-4">
            <?= componenteConteudo(rhAvatar((string) $colaborador->nome, ! empty($colaborador->foto_base64) ? site_url('rh/fotoColaborador/' . $colaborador->id) : null, 'size-20', 'text-2xl')) ?>
            <div class="min-w-0 flex-1">
                <h1 class="flex flex-wrap items-center gap-2 font-display text-heading-lg text-text">
                    <?= e($colaborador->nome) ?>
                    <?= component('pill-status', $colaborador->situacao ? ['label' => 'Ativo', 'variant' => 'success'] : ['label' => 'Inativo', 'variant' => 'neutral']) ?>
                </h1>
                <p class="text-body-md text-muted"><?= e(($colaborador->cargo ?: 'Sem cargo') . ($colaborador->departamento ? ' · ' . $colaborador->departamento : '')) ?></p>
                <p class="text-caption text-muted">
                    <?= e(trim(($unidade ? 'Unidade: ' . $unidade->nome : '') . ($unidade && $jornada ? ' · ' : '') . ($jornada ? 'Jornada: ' . $jornada->nome : ''))) ?>
                </p>
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <?= component('button', ['label' => 'Espelho', 'icon' => 'file-text', 'variant' => 'dark', 'href' => site_url('rh/espelho/' . $colaborador->id . '/' . $competencia) . $voltarFicha]) ?>
            <?php if ($pode_editar) { ?>
                <?= component('button', ['label' => 'Ajustar ponto', 'icon' => 'pencil', 'variant' => 'dark', 'href' => site_url('rh/ajustarPonto/' . $colaborador->id . '/' . $competencia)]) ?>
            <?php } ?>
            <?php if ($pode_financeiro) { ?>
                <?= component('button', ['label' => 'Holerite', 'icon' => 'receipt', 'variant' => 'dark', 'href' => site_url('rh/holerite/' . $colaborador->id . '/' . $competencia) . $voltarFicha]) ?>
            <?php } ?>
            <?= component('button', ['label' => 'Ficha para o cliente', 'icon' => 'file', 'variant' => 'dark', 'href' => site_url('rh/fichaCadastralPdf/' . $colaborador->id), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            <?= component('button', ['label' => 'Crachá', 'icon' => 'id-card', 'variant' => 'dark', 'href' => site_url('rh/crachaPdf/' . $colaborador->id), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            <?php if ($pode_editar) { ?>
                <?= component('button', ['label' => 'Facial' . ($tem_biometria ? ' (cadastrada)' : ''), 'icon' => 'camera', 'variant' => 'orange', 'href' => site_url('rh/biometria/' . $colaborador->id)]) ?>
                <?= component('button', ['label' => 'Editar', 'icon' => 'pencil', 'variant' => 'blue', 'href' => site_url('rh/editarColaborador/' . $colaborador->id) . $voltarFicha]) ?>
            <?php } ?>
        </div>
    </section>

    <?php if (empty($ponto_inicio)) { ?>
        <?= component('alert', [
            'variant' => 'info',
            'message' => [
                'Controle de ponto não habilitado (sem data de início): não gera faltas nem saldo negativo. ',
                $pode_editar ? component('link', ['label' => 'Definir início do controle', 'href' => site_url('rh/editarColaborador/' . $colaborador->id)]) : '',
            ],
        ]) ?>
    <?php } ?>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <?= component('kpi-card', [
            'flat' => true,
            'label' => 'Semana atual',
            'value' => $fmt($sem['minutos_trabalhados'] ?? 0),
            'icon' => 'history',
            'accent' => 'progress',
            'caption' => 'Deve ' . $fmt($sem['minutos_faltas'] ?? 0) . ' · saldo ' . $fmt($saldoSem),
        ]) ?>
        <?= component('kpi-card', [
            'flat' => true,
            'label' => 'Banco de horas (mês)',
            'value' => $fmt($saldoMes),
            'icon' => 'banknote',
            'accent' => $saldoMes < 0 ? 'warning' : 'success',
            'caption' => 'Faltas no mês: ' . $fmt($horas['minutos_faltas'] ?? 0) . (empty($desconto_auto) ? ' · sem desconto em R$' : ''),
        ]) ?>
        <?= component('kpi-card', [
            'flat' => true,
            'label' => 'Extras (mês)',
            'value' => $fmt($extras50 + $extras100),
            'icon' => 'circle-dollar-sign',
            'accent' => 'info',
            'caption' => '50%: ' . $fmt($extras50) . ' · 100%: ' . $fmt($extras100),
        ]) ?>
        <?= component('kpi-card', [
            'flat' => true,
            'label' => 'Trabalhadas (mês)',
            'value' => $fmt($horas['minutos_trabalhados'] ?? 0),
            'icon' => 'chart-column',
            'accent' => 'neutral',
            'caption' => 'Competência ' . $comp,
        ]) ?>
    </div>

    <form method="get" action="<?= e(site_url('rh/ficha/' . $colaborador->id)) ?>" class="max-w-xs" <?= js_module('rh/navegacao') ?>>
        <?php if ($rh_voltar_qs !== '') { ?><input type="hidden" name="voltar" value="<?= e($rh_voltar_rota) ?>"><?php } ?>
        <?= component('input', ['name' => 'competencia', 'label' => 'Competência', 'type' => 'month', 'value' => $competencia, 'attrs' => ['data-rh-enviar' => true]]) ?>
    </form>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="flex flex-col gap-4">
            <?= component('card', ['title' => 'Dados cadastrais', 'body' => rhBloco('flex flex-col divide-y divide-border', $dados)]) ?>

            <?= component('card', [
                'title' => 'Últimas batidas',
                'actions' => $acoesBatidas,
                'padded' => false,
                'body' => component('data-table', [
                    'caption' => 'Últimas batidas do colaborador',
                    'columns' => [
                        ['label' => 'Batida', 'render' => fn ($b) => rhBloco('flex flex-wrap items-center gap-x-2 gap-y-0.5', array_filter([
                            rhBloco('text-body-md text-text', [$lblTipo[$b->tipo] ?? $b->tipo], 'span'),
                            $b->origem === 'manual' ? component('pill-status', ['label' => 'Manual', 'variant' => 'warning']) : null,
                            $b->origem === 'app_offline' ? component('pill-status', ['label' => 'Sem internet', 'variant' => 'info']) : null,
                            ! empty($b->os_id) ? rhBloco('text-caption text-muted', ['OS #' . sprintf('%04d', $b->os_id)], 'span') : null,
                            ! empty($b->latitude) && ! empty($b->longitude) ? component('link', ['label' => 'Ver no mapa', 'href' => rhMapaUrl($b->latitude, $b->longitude), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) : null,
                        ]))],
                        ['label' => 'Quando', 'align' => 'right', 'nowrap' => true, 'render' => fn ($b) => rhBloco('flex items-center justify-end gap-2', array_filter([
                            date('d/m H:i', strtotime($b->data_hora)),
                            $b->dentro_geofence === '0' ? component('pill-status', ['label' => 'Fora da área', 'variant' => 'danger']) : null,
                        ]))],
                    ],
                    'rows' => $ultimas_batidas,
                    'empty' => 'Nenhuma batida.',
                ]),
            ]) ?>
        </div>

        <div class="flex flex-col gap-4">
            <?= component('card', [
                'title' => 'Ausências',
                'actions' => $acoesAusencia,
                'padded' => false,
                'body' => component('data-table', [
                    'caption' => 'Ausências do colaborador',
                    'columns' => [
                        ['label' => 'Tipo', 'render' => fn ($a) => rhBloco('flex flex-col', [
                            rhBloco('text-body-md text-text', [$lblAus[$a->tipo] ?? $a->tipo], 'span'),
                            rhBloco('text-caption text-muted', [rhDataBr($a->data_inicio) . ' a ' . rhDataBr($a->data_fim)], 'span'),
                        ], 'span')],
                        ['label' => 'Situação', 'align' => 'right', 'nowrap' => true, 'render' => fn ($a) => component('pill-status', rhStatusPill($a->status))],
                    ],
                    'rows' => $ausencias,
                    'empty' => 'Nenhuma ausência registrada.',
                ]),
            ]) ?>

            <?php if ($pode_financeiro) { ?>
                <?= component('card', [
                    'title' => 'Lançamentos (' . $comp . ')',
                    'actions' => component('button', ['label' => 'Gerenciar', 'variant' => 'outline', 'size' => 'sm', 'href' => site_url('rh/lancamentos?competencia=' . $competencia . '&colaborador_id=' . $colaborador->id)]),
                    'padded' => false,
                    'body' => [
                        component('data-table', [
                            'caption' => 'Lançamentos da competência',
                            'columns' => [
                                ['label' => 'Tipo', 'render' => fn ($l) => rhBloco('flex flex-wrap items-center gap-2', array_filter([
                                    rhBloco('text-body-md text-text', [$lblLan[$l->tipo] ?? $l->tipo], 'span'),
                                    $l->aprovado ? null : component('pill-status', ['label' => 'Pendente', 'variant' => 'warning']),
                                ]))],
                                ['label' => 'Valor', 'align' => 'right', 'nowrap' => true, 'render' => fn ($l) => ($l->natureza === 'desconto' ? '- ' : '+ ') . rhBrl($l->valor)],
                            ],
                            'rows' => $lancamentos,
                            'empty' => 'Nenhum lançamento.',
                        ]),
                        rhBloco('flex items-center justify-between gap-4 border-t border-border px-6 py-3 text-label-md text-text', [
                            rhBloco('', ['Líquido'], 'span'),
                            rhBloco('', [rhBrl($resumo_financeiro['liquido'] ?? 0)], 'span'),
                        ]),
                    ],
                ]) ?>
            <?php } ?>

            <?= component('card', [
                'title' => 'Ocorrências',
                'padded' => false,
                'body' => component('data-table', [
                    'caption' => 'Ocorrências do colaborador',
                    'columns' => [
                        ['label' => 'Descrição', 'render' => fn ($o) => rhBloco('flex flex-col', [
                            rhBloco('text-body-md text-text', [(string) $o->descricao], 'span'),
                            rhBloco('text-caption text-muted', [rhDataBr($o->data_referencia)], 'span'),
                        ], 'span')],
                        ['label' => 'Situação', 'align' => 'right', 'nowrap' => true, 'render' => fn ($o) => component('pill-status', rhStatusPill($o->status))],
                    ],
                    'rows' => $ocorrencias,
                    'empty' => 'Nenhuma ocorrência.',
                ]),
            ]) ?>
        </div>
    </div>

    <div>
        <?= component('button', ['label' => (string) ($rh_voltar_rotulo ?? 'Voltar'), 'icon' => 'chevron-left', 'variant' => 'ghost', 'href' => (string) ($rh_voltar_url ?? site_url('rh/colaboradores'))]) ?>
    </div>
</div>

<?php if ($pode_editar) { ?>
    <?php
    $fm = fn (array $a = []) => ['form' => 'form-batida-manual'] + $a;
    $fa = fn (array $a = []) => ['form' => 'form-ausencia'] + $a;
    ?>
    <form id="form-batida-manual" method="post" action="<?= e(site_url('rh/registrarPontoManual')) ?>" hidden>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="colaborador_id" value="<?= (int) $colaborador->id ?>">
    </form>
    <?= component('modal', [
        'id' => 'modal-batida-manual',
        'title' => 'Batida manual',
        'size' => 'sm',
        'attrs' => ['data-rh-formulario' => 'form-batida-manual'],
        'body' => [rhBloco('flex flex-col gap-4', [
            component('input', ['name' => 'data_hora', 'id' => 'manual-data-hora', 'label' => 'Data e hora', 'type' => 'datetime-local', 'required' => true, 'attrs' => $fm()]),
            component('select', ['name' => 'tipo', 'id' => 'manual-tipo', 'label' => 'Tipo', 'options' => rhTiposBatida(), 'attrs' => $fm()]),
        ])],
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Registrar', 'type' => 'submit', 'variant' => 'outline', 'attrs' => ['form' => 'form-batida-manual']]),
        ],
    ]) ?>

    <form id="form-ausencia" method="post" action="<?= e(site_url('rh/salvarAusencia')) ?>" hidden>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="colaborador_id" value="<?= (int) $colaborador->id ?>">
    </form>
    <?= component('modal', [
        'id' => 'modal-ausencia',
        'title' => 'Registrar ausência',
        'attrs' => ['data-rh-formulario' => 'form-ausencia'],
        'body' => [rhBloco('grid gap-4 sm:grid-cols-2', [
            rhBloco('sm:col-span-2', [component('select', ['name' => 'tipo', 'id' => 'ausencia-tipo', 'label' => 'Tipo', 'options' => rhTiposAusencia(), 'attrs' => $fa()])]),
            component('input', ['name' => 'data_inicio', 'id' => 'ausencia-inicio', 'label' => 'Início', 'type' => 'date', 'required' => true, 'attrs' => $fa()]),
            component('input', ['name' => 'data_fim', 'id' => 'ausencia-fim', 'label' => 'Fim', 'type' => 'date', 'attrs' => $fa()]),
            rhBloco('sm:col-span-2', [component('input', ['name' => 'motivo', 'id' => 'ausencia-motivo', 'label' => 'Motivo', 'attrs' => $fa(['maxlength' => 255])])]),
        ])],
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Registrar (aprovada)', 'type' => 'submit', 'variant' => 'outline', 'attrs' => ['form' => 'form-ausencia']]),
        ],
    ]) ?>
<?php } ?>
