<?php
/**
 * Modais da página do projeto. Cada um abre por data-modal-abrir (componentes/modal);
 * os botões de edição levam os valores em data-valor-* e os campos os recebem por
 * data-modal-valor. Exclusões usam modal-confirm + formulário POST com CSRF.
 * Incluída por obras/visualizar.php (compartilha as variáveis e os helpers dele).
 */
$abre = static fn (string $id, string $acao, string $extra = '') => new HtmlSeguro('<form id="' . e($id) . '" action="' . e($acao) . '" method="post" novalidate' . $extra . ' class="flex flex-col gap-3">');
$fecha = new HtmlSeguro('</form>');
$obraId = new HtmlSeguro('<input type="hidden" name="obra_id" value="' . (int) $obra->idObra . '">');
$rodape = static fn (string $form, string $rotulo, string $icone = 'check') => [
    component('button', ['label' => 'Cancelar', 'variant' => 'outline', 'type' => 'button', 'attrs' => ['data-modal-fechar' => '']]),
    component('button', ['label' => $rotulo, 'icon' => $icone, 'type' => 'submit', 'attrs' => ['form' => $form]]),
];
$confirmaExclusao = static function (string $modal, string $titulo, $mensagem, string $acao, string $campoId, string $rotuloConfirmar = 'Excluir') use ($csrf, $obraId) {
    $form = 'form-' . $modal;

    return [
        new HtmlSeguro('<form id="' . e($form) . '" method="post" action="' . e($acao) . '" hidden>'),
        $csrf, $obraId,
        new HtmlSeguro('<input type="hidden" name="' . e($campoId) . '" value="" data-modal-de="' . e($modal) . '" data-modal-valor="id"></form>'),
        component('modal-confirm', ['id' => $modal, 'title' => $titulo, 'message' => $mensagem, 'confirm_label' => $rotuloConfirmar, 'confirm_attrs' => ['form' => $form]]),
    ];
};
$nomeForte = new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>');
$opcaoLista = static function (array $linhas, string $idCampo, string $rotuloCampo): array {
    $o = [];
    foreach ($linhas as $l) {
        $o[(string) (int) $l->$idCampo] = (string) ($l->$rotuloCampo ?? '');
    }

    return $o;
};
$opcoesEtapas = $opcaoLista($etapas, 'idEtapa', 'nome');
?>

<?= component('modal', [
    'id' => 'confirmar-acao',
    'title' => 'Confirmar',
    'size' => 'sm',
    'body' => new HtmlSeguro('<p class="text-body-md text-text" data-confirmar-texto></p>'),
    'footer' => [
        component('button', ['label' => 'Cancelar', 'variant' => 'outline', 'type' => 'button', 'attrs' => ['data-modal-fechar' => '']]),
        component('button', ['label' => 'Confirmar', 'icon' => 'check', 'type' => 'button', 'attrs' => ['data-confirmar-ok' => '']]),
    ],
]) ?>

<?php if ($perm('eObras')) { ?>
    <?= component('modal', [
        'id' => 'modal-vincular-os',
        'title' => 'Vincular OS existente',
        'body' => [
            $abre('form-vincular-os', site_url('obras/vincularOs')), $csrf, $obraId,
            component('select', ['name' => 'os_id', 'id' => 'vos-os', 'label' => 'Ordem de serviço', 'placeholder' => 'Selecione a OS...', 'required' => true, 'options' => array_reduce($os_disponiveis, function ($c, $d) { $c[(string) (int) $d->idOs] = '#' . (int) $d->idOs . ' — ' . ($d->nomeCliente ?: 'sem cliente') . ($d->status ? ' (' . $d->status . ')' : ''); return $c; }, []), 'help' => ! $os_disponiveis ? 'Nenhuma OS livre para vincular (todas já estão em algum projeto).' : null]),
            component('select', ['name' => 'etapa_id', 'id' => 'vos-etapa', 'label' => 'Etapa (opcional)', 'placeholder' => 'Sem etapa', 'options' => $opcoesEtapas]),
            $fecha,
        ],
        'footer' => $rodape('form-vincular-os', 'Vincular', 'link'),
    ]) ?>

    <?php if (! empty($plan_ativo)) {
        $opcoesTec = ['' => '— nenhum —'] + $opcaoLista($tecnicos_os, 'idUsuarios', 'nome');
        $opcoesEqp = ['' => '— nenhuma —'] + $opcaoLista($equipes_os, 'idEquipe', 'nome');
        $camposOs = static fn (string $p, bool $comData) => [
            new HtmlSeguro('<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'),
            component('select', ['name' => 'tecnico_id', 'id' => $p . '-tec', 'label' => 'Técnico', 'options' => $opcoesTec]),
            component('select', ['name' => 'equipe_id', 'id' => $p . '-eqp', 'label' => 'Equipe', 'options' => $opcoesEqp]),
            $comData ? component('input', ['name' => 'data_agendamento', 'id' => $p . '-data', 'label' => 'Data de agendamento', 'type' => 'date']) : '',
            component('select', ['name' => 'tipo_vinculo', 'id' => $p . '-vinc', 'label' => 'Tipo de vínculo', 'options' => ['execucao' => 'Execução', 'complementar' => 'Complementar', 'garantia' => 'Garantia']]),
            new HtmlSeguro('</div>'),
            component('checkbox', ['name' => 'fatura_no_projeto', 'id' => $p . '-fat', 'label' => 'Faturar no projeto', 'value' => '1', 'checked' => true]),
        ];
        $checksEtapas = [];
        foreach ($etapasSemOs as $es) {
            $checksEtapas[] = component('checkbox', ['name' => 'etapas[]', 'id' => 'lote-etapa-' . (int) $es->idEtapa, 'label' => trim($es->codigo_eap . ' ' . $es->nome), 'value' => (string) (int) $es->idEtapa]);
        }
        ?>
        <?= component('modal', [
            'id' => 'modal-os-etapa',
            'title' => 'Gerar OS da etapa',
            'body' => array_merge([
                $abre('form-os-etapa', site_url('obras/gerarOsEtapa')), $csrf, $obraId,
                new HtmlSeguro('<input type="hidden" name="etapa_id" value="" data-modal-valor="etapa">'),
                new HtmlSeguro('<p class="text-body-md text-text">Etapa: <strong data-modal-valor="nome"></strong></p>'),
            ], $camposOs('oe', true), [new HtmlSeguro('<p class="text-caption text-muted">Os materiais e serviços da etapa são copiados para a OS.</p>'), $fecha]),
            'footer' => $rodape('form-os-etapa', 'Gerar OS', 'file-text'),
        ]) ?>

        <?= component('modal', [
            'id' => 'modal-os-lote',
            'title' => 'Gerar OS das etapas sem OS',
            'body' => array_merge([
                $abre('form-os-lote', site_url('obras/gerarOsLote')), $csrf, $obraId,
                new HtmlSeguro('<fieldset class="flex flex-col gap-1"><legend class="text-label-md text-text">Etapas (nenhuma marcada = todas sem OS)</legend>'),
            ], $checksEtapas, [
                new HtmlSeguro($etapasSemOs ? '' : '<p class="text-caption text-muted">Todas as etapas já têm OS.</p>'),
                new HtmlSeguro('</fieldset>'),
            ], $camposOs('ol', false), [
                component('checkbox', ['name' => 'forcar', 'id' => 'ol-forcar', 'label' => 'Gerar mesmo se a etapa já tiver OS ou não tiver itens', 'value' => '1']),
                $fecha,
            ]),
            'footer' => $rodape('form-os-lote', 'Gerar OS', 'file-text'),
        ]) ?>

        <?= component('modal', [
            'id' => 'modal-os-pontos',
            'title' => 'Gerar OS dos pontos marcados',
            'body' => array_merge([
                $abre('form-os-pontos', site_url('obras/gerarOsPontos')), $csrf, $obraId,
                new HtmlSeguro('<div id="os_pontos_ids"></div><p class="text-body-md text-text"><strong id="os_pontos_qtd">0</strong> ponto(s) sem OS selecionado(s).</p><p id="os_pontos_erro" role="alert" hidden class="text-caption text-danger-ink">Marque ao menos um ponto sem OS.</p>'),
                component('select', ['name' => 'etapa_id', 'id' => 'op-etapa', 'label' => 'Etapa', 'placeholder' => 'Selecione a etapa...', 'required' => true, 'options' => $opcoesEtapas]),
            ], $camposOs('op', false), [$fecha]),
            'footer' => $rodape('form-os-pontos', 'Gerar OS', 'file-text'),
        ]) ?>
    <?php } ?>

    <?php foreach ($confirmaExclusao('desvincular-os', 'Desvincular OS?', [new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'), ' sai do projeto. A OS não é excluída.'], site_url('obras/desvincularOs'), 'idVinculo', 'Desvincular') as $parte) { ?><?= componenteConteudo($parte) ?><?php } ?>
    <?php foreach ($confirmaExclusao('desvincular-usuario', 'Remover o acesso?', [$nomeForte, ' perde o acesso a este projeto.'], site_url('obras/desvincularUsuario'), 'idObraUsuario', 'Remover') as $parte) { ?><?= componenteConteudo($parte) ?><?php } ?>
<?php } ?>

<?php if (! empty($pode_executar)) { ?>
    <?= component('modal', [
        'id' => 'modal-registro',
        'title' => 'Registrar execução do dia — ' . date('d/m/Y'),
        'body' => [
            $abre('form-registro', site_url('obras/registrarExecucao')), $csrf, $obraId,
            component('textarea', ['name' => 'atividades', 'id' => 'reg_atividades', 'label' => 'O que foi feito hoje?', 'rows' => 4, 'placeholder' => 'Descreva a atividade executada...', 'required' => true]),
            new HtmlSeguro('<div class="flex flex-col gap-2"><label for="regFotos" class="text-label-md text-text">Fotos (opcional)</label><input class="block w-full rounded-md border border-input bg-field p-2 text-body-md text-text" type="file" accept="image/*" multiple id="regFotos" capture="environment" data-fotos-base64 data-ocultos="regFotosHidden" data-previa="regFotosPrev"><div id="regFotosHidden"></div><div id="regFotosPrev" class="flex flex-wrap gap-2"></div></div>'),
            $fecha,
        ],
        'footer' => $rodape('form-registro', 'Registrar', 'save'),
    ]) ?>
<?php } ?>

<?php if ($perm('cObraRdo')) { ?>
    <?php foreach ($confirmaExclusao('excluir-apontamento', 'Remover apontamento?', 'O lançamento de horas será removido.', site_url('obras/excluirApontamento'), 'idApontamento', 'Remover') as $parte) { ?><?= componenteConteudo($parte) ?><?php } ?>
    <?= component('modal', [
        'id' => 'modal-rdo',
        'title' => 'Registro do dia',
        'body' => [
            $abre('form-rdo', site_url('obras/salvarRdo')), $csrf, $obraId,
            new HtmlSeguro('<div class="grid grid-cols-1 gap-3 sm:grid-cols-3">'),
            component('input', ['name' => 'data', 'id' => 'rdo-data', 'label' => 'Data', 'type' => 'date', 'value' => date('Y-m-d')]),
            component('input', ['name' => 'efetivo_total', 'id' => 'rdo-efetivo', 'label' => 'Técnicos no local', 'type' => 'number', 'value' => '0']),
            component('select', ['name' => 'condicao', 'id' => 'rdo-condicao', 'label' => 'Condição', 'options' => ['praticavel' => 'Normal', 'parcial' => 'Impedimento parcial', 'impraticavel' => 'Sem acesso']]),
            new HtmlSeguro('</div>'),
            component('textarea', ['name' => 'atividades', 'id' => 'rdo-atividades', 'label' => 'Atividades executadas', 'rows' => 3]),
            new HtmlSeguro('<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'),
            component('textarea', ['name' => 'ocorrencias', 'id' => 'rdo-ocorrencias', 'label' => 'Ocorrências', 'rows' => 2]),
            component('textarea', ['name' => 'observacoes', 'id' => 'rdo-observacoes', 'label' => 'Observações', 'rows' => 2]),
            new HtmlSeguro('</div>'),
            new HtmlSeguro('<div class="flex flex-col gap-2"><label for="rdoFotos" class="text-label-md text-text">Fotos</label><input class="block w-full rounded-md border border-input bg-field p-2 text-body-md text-text" type="file" accept="image/*" multiple id="rdoFotos" capture="environment" data-fotos-base64 data-ocultos="rdoFotosHidden" data-previa="rdoFotosPrev"><div id="rdoFotosHidden"></div><div id="rdoFotosPrev" class="flex flex-wrap gap-2"></div></div>'),
            $fecha,
        ],
        'footer' => $rodape('form-rdo', 'Registrar', 'save'),
    ]) ?>
<?php } ?>

<?= component('modal', [
    'id' => 'modal-ponto-detalhes',
    'title' => 'Detalhes do ponto',
    'size' => 'lg',
    'attrs' => ['data-url' => site_url('obras/pontoDetalhes'), 'data-obra' => (string) (int) $obra->idObra],
    'body' => new HtmlSeguro('<h3 id="ptd-titulo" class="sr-only" tabindex="-1">Detalhes do ponto</h3><div id="ptd-corpo" aria-live="polite"></div>'),
    'footer' => [
        $ptEdita ? component('button', ['label' => 'Editar ponto', 'icon' => 'pencil', 'type' => 'button', 'attrs' => ['id' => 'ptd-editar', 'hidden' => true]]) : '',
        component('button', ['label' => 'Fechar', 'variant' => 'outline', 'type' => 'button', 'attrs' => ['data-modal-fechar' => '']]),
    ],
]) ?>

<?php if ($ptEdita) {
    $tiposOpc = [];
    $prefixos = [];
    foreach ($pontos_tipos as $k => $t) {
        $tiposOpc[(string) $k] = $t['rotulo'];
    }
    ?>
    <?= component('modal', [
        'id' => 'modal-ponto',
        'title' => 'Ponto do projeto',
        'body' => [
            $abre('form-ponto', site_url('obras/salvarPonto')), $csrf, $obraId,
            new HtmlSeguro('<input type="hidden" name="idPonto" id="pt_id" value="" data-modal-valor="id">'),
            new HtmlSeguro('<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'),
            component('select', ['name' => 'tipo', 'id' => 'pt_tipo', 'label' => 'Tipo', 'required' => true, 'options' => $tiposOpc, 'attrs' => ['data-modal-valor' => 'tipo']]),
            component('input', ['name' => 'identificacao', 'id' => 'pt_ident', 'label' => 'Identificação', 'required' => true, 'placeholder' => 'CAM-07', 'attrs' => ['maxlength' => 30, 'data-modal-valor' => 'identificacao']]),
            new HtmlSeguro('</div>'),
            component('input', ['name' => 'local', 'id' => 'pt_local', 'label' => 'Local', 'placeholder' => 'Ex.: Corredor 2, entrada de funcionários', 'attrs' => ['maxlength' => 150, 'data-modal-valor' => 'local']]),
            new HtmlSeguro('<div class="grid grid-cols-1 gap-3 sm:grid-cols-3">'),
            component('input', ['name' => 'ip', 'id' => 'pt_ip', 'label' => 'IP', 'placeholder' => '192.168.1.107', 'attrs' => ['maxlength' => 45, 'inputmode' => 'decimal', 'pattern' => '[0-9A-Fa-f:.]*', 'title' => 'IPv4 (192.168.1.107) ou IPv6', 'data-modal-valor' => 'ip']]),
            component('input', ['name' => 'canal', 'id' => 'pt_canal', 'label' => 'Canal', 'attrs' => ['maxlength' => 10, 'pattern' => '[A-Za-z]{0,3} ?[0-9]{1,4}', 'title' => 'Número do canal, ex.: 5 ou D5', 'data-modal-valor' => 'canal']]),
            component('input', ['name' => 'porta', 'id' => 'pt_porta', 'label' => 'Porta', 'attrs' => ['maxlength' => 30, 'data-modal-valor' => 'porta']]),
            new HtmlSeguro('</div>'),
            new HtmlSeguro('<div class="flex flex-col gap-1"><label for="pt_etiqueta" class="text-label-md text-text">Foto da etiqueta (preenche modelo e série)</label><input class="block w-full rounded-md border border-input bg-field p-2 text-body-md text-text" type="file" id="pt_etiqueta" accept="image/*" capture="environment" data-foto-compacta data-foto-nome="fotos_etiqueta[]" data-etiqueta data-etiqueta-modelo="#pt_modelo" data-etiqueta-serie="#pt_serie"></div>'),
            new HtmlSeguro('<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'),
            component('input', ['name' => 'modelo', 'id' => 'pt_modelo', 'label' => 'Modelo', 'attrs' => ['maxlength' => 80, 'data-modal-valor' => 'modelo']]),
            component('input', ['name' => 'serie', 'id' => 'pt_serie', 'label' => 'Série / MAC', 'attrs' => ['maxlength' => 60, 'data-modal-valor' => 'serie']]),
            new HtmlSeguro('</div>'),
            component('input', ['name' => 'observacao', 'id' => 'pt_obs', 'label' => 'Observação', 'attrs' => ['maxlength' => 255, 'data-modal-valor' => 'observacao']]),
            new HtmlSeguro('<div class="flex flex-col gap-1"><label for="pt_fotos" class="text-label-md text-text">Fotos do equipamento e da etiqueta (até 6)</label><input class="block w-full rounded-md border border-input bg-field p-2 text-body-md text-text" type="file" id="pt_fotos" accept="image/*" multiple data-foto-compacta><div class="mt-2 flex flex-wrap gap-2" data-foto-preview></div><small class="text-caption text-muted">As fotos são reduzidas no seu navegador antes de enviar. Não fotografe senhas.</small></div>'),
            $fecha,
        ],
        'footer' => $rodape('form-ponto', 'Salvar', 'save'),
    ]) ?>

    <?php
    $optsLote = [];
    foreach ($pontos_tipos as $k => $t) {
        $optsLote[] = '<option value="' . e($k) . '" data-prefixo="' . e($t['prefixo']) . '">' . e($t['rotulo']) . '</option>';
    }
    ?>
    <?= component('modal', [
        'id' => 'modal-lote',
        'title' => 'Adicionar pontos em lote',
        'body' => [
            $abre('form-lote', site_url('obras/gerarPontos')), $csrf, $obraId,
            new HtmlSeguro('<div class="flex flex-col gap-1"><label for="lt_tipo" class="text-label-md text-text">Tipo</label><select name="tipo" id="lt_tipo" required class="h-11 w-full rounded-md border border-input bg-field px-3 text-body-md text-text">' . implode('', $optsLote) . '</select></div>'),
            new HtmlSeguro('<div class="grid grid-cols-1 gap-3 sm:grid-cols-3">'),
            component('input', ['name' => 'prefixo', 'id' => 'lt_prefixo', 'label' => 'Prefixo', 'attrs' => ['maxlength' => 20]]),
            component('input', ['name' => 'inicio', 'id' => 'lt_inicio', 'label' => 'Número inicial', 'type' => 'number', 'value' => '1', 'attrs' => ['min' => 1]]),
            component('input', ['name' => 'quantidade', 'id' => 'lt_qtd', 'label' => 'Quantidade (1 a 500)', 'type' => 'number', 'value' => '16', 'required' => true, 'attrs' => ['min' => 1, 'max' => 500]]),
            new HtmlSeguro('</div>'),
            component('input', ['name' => 'local', 'id' => 'lt_local', 'label' => 'Local (opcional, igual para todos)', 'attrs' => ['maxlength' => 150]]),
            new HtmlSeguro('<strong id="lt_previa" class="text-label-md text-text" aria-live="polite"></strong><p class="text-caption text-muted">Ex.: tipo Câmera, prefixo CAM, início 1, quantidade 16 cria CAM-01 a CAM-16. Identificações que já existem são ignoradas.</p>'),
            $fecha,
        ],
        'footer' => $rodape('form-lote', 'Gerar', 'package-plus'),
    ]) ?>

    <?= component('modal', [
        'id' => 'modal-importar-pontos',
        'title' => 'Importar pontos de planilha',
        'body' => [
            $abre('form-importar', site_url('obraimportar/previa'), ' enctype="multipart/form-data"'), $csrf,
            new HtmlSeguro('<input type="hidden" name="obra_id" value="' . (int) $obra->idObra . '">'),
            component('input', ['name' => 'planilha', 'id' => 'imp-planilha', 'label' => 'Arquivo CSV (até 2 MB e 1000 linhas)', 'type' => 'file', 'required' => true, 'attrs' => ['accept' => '.csv,.xlsx']]),
            component('select', ['name' => 'existentes', 'id' => 'imp-existentes', 'label' => 'Identificação que já existe no projeto', 'options' => ['pular' => 'Pular (não altera)', 'atualizar' => 'Atualizar com os dados da planilha']]),
            new HtmlSeguro('<p class="text-caption text-muted">Colunas: identificacao, tipo, local, ip, canal, porta, modelo, serie, observacao. ' . component('link', ['label' => 'Baixar modelo', 'href' => site_url('obraimportar/modelo')]) . '. Você verá uma prévia antes de gravar.</p>'),
            $fecha,
        ],
        'footer' => $rodape('form-importar', 'Ver prévia', 'search'),
    ]) ?>

    <?php foreach ($confirmaExclusao('excluir-ponto', 'Excluir ponto?', [$nomeForte, ' e o histórico dele serão excluídos. Essa ação não pode ser desfeita.'], site_url('obras/excluirPonto'), 'idPonto') as $parte) { ?><?= componenteConteudo($parte) ?><?php } ?>
<?php } ?>

<?php if ($perm('eObraCronograma') || $perm('eObras')) { ?>
    <?= component('modal', [
        'id' => 'modal-etapa',
        'title' => 'Etapa do projeto',
        'body' => [
            $abre('form-etapa', site_url('obras/salvarEtapa')), $csrf, $obraId,
            new HtmlSeguro('<input type="hidden" name="idEtapa" id="et_id" value="" data-modal-valor="id">'),
            new HtmlSeguro('<div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_2fr]">'),
            component('input', ['name' => 'codigo_eap', 'id' => 'et_cod', 'label' => 'Nº', 'attrs' => ['data-modal-valor' => 'codigo']]),
            component('input', ['name' => 'nome', 'id' => 'et_nome', 'label' => 'Nome', 'required' => true, 'attrs' => ['data-modal-valor' => 'nome']]),
            new HtmlSeguro('</div><div class="grid grid-cols-1 gap-3 sm:grid-cols-3">'),
            component('input', ['name' => 'peso_percentual', 'id' => 'et_peso', 'label' => 'Peso', 'type' => 'number', 'value' => '0', 'attrs' => ['step' => '0.01', 'data-modal-valor' => 'peso']]),
            component('input', ['name' => 'valor_previsto', 'id' => 'et_valor', 'label' => 'Valor previsto', 'type' => 'number', 'value' => '0', 'attrs' => ['step' => '0.01', 'data-modal-valor' => 'valor']]),
            component('input', ['name' => 'percentual_concluido', 'id' => 'et_pct', 'label' => '% concluído', 'type' => 'number', 'value' => '0', 'attrs' => ['step' => '0.01', 'data-modal-valor' => 'pct']]),
            new HtmlSeguro('</div><div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'),
            component('input', ['name' => 'data_inicio_prevista', 'id' => 'et_ini', 'label' => 'Início previsto', 'type' => 'date', 'attrs' => ['data-modal-valor' => 'inicio']]),
            component('input', ['name' => 'data_fim_prevista', 'id' => 'et_fim', 'label' => 'Fim previsto', 'type' => 'date', 'attrs' => ['data-modal-valor' => 'fim']]),
            new HtmlSeguro('</div>'),
            $fecha,
        ],
        'footer' => $rodape('form-etapa', 'Salvar', 'save'),
    ]) ?>
    <?php foreach ($confirmaExclusao('excluir-etapa', 'Excluir etapa?', [$nomeForte, ' será excluída. Essa ação não pode ser desfeita.'], site_url('obras/excluirEtapa'), 'idEtapa') as $parte) { ?><?= componenteConteudo($parte) ?><?php } ?>
<?php } ?>

<?php if ($perm('eObras') && trim((string) $obra->tipo_obra) !== '') { ?>
    <form id="form-etapas-padrao" method="post" action="<?= e(site_url('obras/aplicarEtapasPadrao')) ?>" hidden><?= componenteConteudo($csrf) ?><input type="hidden" name="obra_id" value="<?= (int) $obra->idObra ?>"></form>
    <?= component('modal-confirm', ['id' => 'etapas-padrao', 'title' => 'Criar etapas padrão?', 'message' => 'Cria as etapas padrão para "' . $obra->tipo_obra . '". As que já existem não são repetidas.', 'confirm_label' => 'Criar etapas', 'confirm_attrs' => ['form' => 'form-etapas-padrao']]) ?>
<?php } ?>

<?php if ($perm('cObraMedicao') && $etapas) { ?>
    <?php
    $linhasMed = [];
    foreach ($etapas as $e) {
        $linhasMed[] = new HtmlSeguro('<tr class="border-t border-border"><td class="px-2 py-1.5 text-text">' . e($e->nome) . '</td><td class="px-2 py-1.5 text-muted">' . e($fmt($e->percentual_concluido)) . '%</td><td class="px-2 py-1.5"><input type="number" step="0.01" min="' . (float) $e->percentual_concluido . '" max="100" name="pct_' . (int) $e->idEtapa . '" value="' . (float) $e->percentual_concluido . '" aria-label="Novo percentual de ' . e($e->nome) . '" class="h-10 w-24 rounded-md border border-input bg-field px-2 text-body-md text-text"></td></tr>');
    }
    ?>
    <?= component('modal', [
        'id' => 'modal-medicao',
        'title' => 'Nova medição',
        'body' => array_merge([
            $abre('form-medicao', site_url('obras/salvarMedicao')), $csrf, $obraId,
            new HtmlSeguro('<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'),
            component('input', ['name' => 'periodo_inicio', 'id' => 'med-ini', 'label' => 'Período de', 'type' => 'date']),
            component('input', ['name' => 'periodo_fim', 'id' => 'med-fim', 'label' => 'até', 'type' => 'date']),
            new HtmlSeguro('</div><p class="text-label-md text-text">% concluído por etapa <span class="font-normal text-muted">(medição é a cobrança parcial do que foi executado)</span></p><table class="w-full text-left text-body-md"><thead class="text-caption text-muted"><tr><th class="px-2 py-1">Etapa</th><th class="px-2 py-1">Atual</th><th class="px-2 py-1">Novo %</th></tr></thead><tbody>'),
        ], $linhasMed, [new HtmlSeguro('</tbody></table>'), $fecha]),
        'footer' => $rodape('form-medicao', 'Registrar', 'save'),
    ]) ?>
<?php } ?>

<script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/foto-compacta.js')) ?>?v=<?= e(asset_versao('assets/js/foto-compacta.js', '2')) ?>"></script>
<script nonce="<?= e(csp_nonce()) ?>" src="<?= e(base_url('assets/js/etiqueta-camera.js')) ?>?v=<?= e(asset_versao('assets/js/etiqueta-camera.js', '1')) ?>"></script>
