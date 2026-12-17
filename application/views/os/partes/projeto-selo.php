<?php
/**
 * Selo "Projeto > Etapa" da OS (ADR-015, do fork), com as ações de vincular,
 * desvincular e converter a OS em projeto. O módulo os/fork liga os formulários
 * e o botão de desvincular (os/vincularProjetoAction, os/desvincularProjetoAction,
 * os/etapasProjetoAction e obras/previaConversaoOs) sem recarregar a página; o
 * modal de converter envia um POST comum para obras/converterOs.
 *
 * @var object|null  $vinculoProjeto       Vínculo da OS (obra_nome, etapa_nome, codigo_eap, tipo_vinculo, fatura_no_projeto, idObra)
 * @var bool         $podeVerProjeto       Mostra o nome como link para o projeto
 * @var bool         $podeVincularProjeto  Pode vincular e desvincular (eObras e eOs)
 * @var list<object> $projetosVincular     Projetos em aberto do cliente da OS
 * @var bool         $podeCriarProjeto     Pode converter a OS em projeto
 * @var bool         $osElegivelConversao  A OS ainda pode virar projeto
 * @var list<string> $tiposProjeto         Sugestões do tipo de projeto
 * @var object       $os
 */
$vinculoProjeto = $vinculoProjeto ?? null;
$podeVerProjeto = ! empty($podeVerProjeto);
$podeVincularProjeto = ! empty($podeVincularProjeto);
$projetosVincular = (array) ($projetosVincular ?? []);
$tiposProjeto = (array) ($tiposProjeto ?? []);
$idOsProjeto = (int) $os->idOs;
$mostrarVinculo = $podeVincularProjeto;
$mostrarConverter = empty($vinculoProjeto) && ! empty($podeCriarProjeto) && ! empty($osElegivelConversao);
if (empty($vinculoProjeto) && ! $mostrarVinculo && ! $mostrarConverter) {
    return;
}

$tiposVinculo = ['origem' => 'Origem do projeto', 'execucao' => 'Execução', 'adicional' => 'Adicional', 'corretiva' => 'Corretiva'];
?>
<section class="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-surface p-4" aria-labelledby="secao-projeto">
    <h2 id="secao-projeto" class="sr-only">Projeto da OS</h2>
    <?php if (! empty($vinculoProjeto)) {
        $v = $vinculoProjeto;
        $urlProjeto = site_url('obras/visualizar/' . (int) $v->idObra);
        $etapa = trim(($v->codigo_eap ?? '') . ' ' . ($v->etapa_nome ?? ''));
        ?>
        <div class="min-w-56 flex-1">
            <p class="text-body-md text-text">
                <span class="text-label-md">Projeto:</span>
                <?= $podeVerProjeto ? component('link', ['label' => (string) $v->obra_nome, 'href' => $urlProjeto]) : e((string) $v->obra_nome) ?>
                <?php if ($etapa !== '') { ?>
                    <span class="text-muted">›</span> Etapa <?= e($etapa) ?>
                <?php } ?>
            </p>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-caption text-muted">
                <span>Vínculo: <?= e($tiposVinculo[$v->tipo_vinculo] ?? (string) $v->tipo_vinculo) ?></span>
                <?php if (! empty($v->fatura_no_projeto)) { ?>
                    <?= component('pill-status', ['label' => 'Cobrada pela medição do projeto', 'variant' => 'info', 'dot' => false]) ?>
                <?php } ?>
            </p>
        </div>
        <?php if ($mostrarVinculo) { ?>
            <form method="post" action="<?= e(site_url('os/desvincularProjetoAction')) ?>" data-os-projeto="desvincular" novalidate>
                <input type="hidden" name="os_id" value="<?= e($idOsProjeto) ?>">
                <?= component('button', ['label' => 'Desvincular', 'icon' => 'x', 'variant' => 'outline', 'size' => 'sm', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Desvinculando…']]) ?>
            </form>
        <?php } ?>
    <?php } else { ?>
        <p class="min-w-56 flex-1 text-body-md text-muted"><span class="text-label-md text-text">Projeto:</span> esta OS não está vinculada a um projeto.</p>
        <?php if ($mostrarVinculo) { ?>
            <?= component('button', ['label' => 'Vincular a projeto', 'icon' => 'plus', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'vincular-projeto']]) ?>
        <?php } ?>
        <?php if ($mostrarConverter) { ?>
            <?= component('button', ['label' => 'Converter em projeto', 'icon' => 'folder-open', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-modal-abrir' => 'converter-projeto', 'data-os-previa' => site_url('obras/previaConversaoOs') . '?os_id=' . $idOsProjeto]]) ?>
        <?php } ?>
    <?php } ?>
</section>

<?php if ($mostrarVinculo && empty($vinculoProjeto)) {
    $opcoesProjeto = [];
    foreach ($projetosVincular as $projeto) {
        $opcoesProjeto[(string) (int) $projeto->idObra] = (string) $projeto->nome;
    }
    ?>
    <form id="form-vincular-projeto" method="post" action="<?= e(site_url('os/vincularProjetoAction')) ?>" novalidate hidden data-os-projeto="vincular">
        <input type="hidden" name="os_id" value="<?= e($idOsProjeto) ?>">
    </form>
    <?= component('modal', [
        'id' => 'vincular-projeto',
        'title' => 'Vincular OS a um projeto',
        'size' => 'md',
        'attrs' => ['data-url-etapas' => site_url('os/etapasProjetoAction')],
        'body' => [
            new HtmlSeguro('<div class="grid gap-4">'),
            component('select', [
                'name' => 'obra_id',
                'id' => 'vp-obra',
                'label' => 'Projeto do cliente',
                'options' => $opcoesProjeto,
                'placeholder' => $opcoesProjeto === [] ? 'Nenhum projeto em aberto para este cliente' : 'Selecione o projeto…',
                'required' => true,
                'attrs' => ['form' => 'form-vincular-projeto', 'data-msg-vazio' => 'Escolha o projeto.'],
            ]),
            component('select', [
                'name' => 'etapa_id',
                'id' => 'vp-etapa',
                'label' => 'Etapa do cronograma (opcional)',
                'options' => [],
                'placeholder' => '— sem etapa —',
                'attrs' => ['form' => 'form-vincular-projeto'],
            ]),
            component('select', [
                'name' => 'tipo_vinculo',
                'id' => 'vp-tipo',
                'label' => 'Tipo de vínculo',
                'options' => $tiposVinculo,
                'selected' => 'execucao',
                'attrs' => ['form' => 'form-vincular-projeto'],
            ]),
            component('checkbox', ['name' => 'fatura_no_projeto', 'id' => 'vp-fatura', 'label' => 'Faturar pelo projeto', 'checked' => true, 'attrs' => ['form' => 'form-vincular-projeto']]),
            new HtmlSeguro('</div>'),
        ],
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Vincular', 'icon' => 'check', 'type' => 'submit', 'attrs' => ['form' => 'form-vincular-projeto', 'data-rotulo-carregando' => 'Vinculando…']]),
        ],
    ]) ?>
<?php } ?>

<?php if ($mostrarConverter) { ?>
    <form id="form-converter-projeto" method="post" action="<?= e(site_url('obras/converterOs')) ?>" novalidate hidden>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="os_id" value="<?= e($idOsProjeto) ?>">
    </form>
    <?= component('modal', [
        'id' => 'converter-projeto',
        'title' => 'Converter OS #' . $idOsProjeto . ' em projeto',
        'size' => 'lg',
        'body' => [
            new HtmlSeguro('<div class="grid gap-4 sm:grid-cols-2"><div class="sm:col-span-2">'),
            component('input', ['name' => 'nome', 'id' => 'cp-nome', 'label' => 'Nome do projeto', 'value' => 'Projeto - OS #' . $idOsProjeto . ' - ' . ($os->nomeCliente ?? ''), 'required' => true, 'attrs' => ['form' => 'form-converter-projeto', 'maxlength' => '150', 'data-msg-vazio' => 'Informe o nome do projeto.']]),
            new HtmlSeguro('</div><div class="sm:col-span-2">'),
            component('input', ['name' => 'tipo_obra', 'id' => 'cp-tipo', 'label' => 'Tipo de projeto', 'placeholder' => 'Rede estruturada, CFTV IP…', 'attrs' => ['form' => 'form-converter-projeto', 'maxlength' => '60', 'list' => 'cp-tipos']]),
            new HtmlSeguro('</div>'),
            component('input', ['name' => 'data_inicio_prevista', 'id' => 'cp-inicio', 'label' => 'Início previsto', 'type' => 'date', 'attrs' => ['form' => 'form-converter-projeto']]),
            component('input', ['name' => 'data_fim_prevista', 'id' => 'cp-fim', 'label' => 'Fim previsto', 'type' => 'date', 'attrs' => ['form' => 'form-converter-projeto']]),
            new HtmlSeguro('<fieldset class="sm:col-span-2"><legend class="mb-2 text-label-md text-text">Etapas</legend><div class="flex flex-col gap-2">'),
            component('radio', ['name' => 'etapas', 'value' => 'servicos', 'label' => 'Uma etapa por serviço da OS (peso pelo valor)', 'checked' => true, 'attrs' => ['form' => 'form-converter-projeto', 'data-os-etapas' => 'servicos']]),
            component('radio', ['name' => 'etapas', 'value' => 'padrao', 'label' => 'Etapas padrão do tipo (itens na primeira etapa)', 'attrs' => ['form' => 'form-converter-projeto', 'data-os-etapas' => 'padrao']]),
            new HtmlSeguro('</div><div data-os-previa-etapas class="mt-2 text-caption text-muted" aria-live="polite">Carregando prévia…</div></fieldset>'),
            new HtmlSeguro('<div class="sm:col-span-2">'),
            component('checkbox', ['name' => 'gerar_pontos', 'id' => 'cp-gerar', 'label' => 'Gerar pontos dos produtos (câmeras, leitores, pontos de rede…)', 'attrs' => ['form' => 'form-converter-projeto', 'data-os-gerar-pontos' => true]]),
            new HtmlSeguro('<div data-os-previa-pontos class="mt-2" hidden></div></div>'),
            new HtmlSeguro('<p class="text-caption text-muted sm:col-span-2">O status da OS e o estoque não são alterados. O faturamento passa a ser pelo projeto.</p></div>'),
        ],
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Converter', 'icon' => 'folder-open', 'type' => 'submit', 'attrs' => ['form' => 'form-converter-projeto', 'data-rotulo-carregando' => 'Convertendo…']]),
        ],
    ]) ?>
    <datalist id="cp-tipos">
        <?php foreach ($tiposProjeto as $tipo) { ?>
            <option value="<?= e((string) $tipo) ?>"></option>
        <?php } ?>
    </datalist>
<?php } ?>
