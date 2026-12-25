<?php
/**
 * Novo projeto: assistente de 3 passos (cliente e tipo, escopo, prazo e
 * equipe). O módulo obras/assistente troca os painéis sem recarregar; o envio
 * é um POST comum com CSRF. Dados do assistente em #dados-assistente.
 *
 * @var list<object> $clientes
 * @var list<object> $usuarios
 */
$tiposPonto = Obra_pontos_model::tipos();
$tiposProjeto = [
    'cftv' => ['rotulo' => 'CFTV', 'valor' => 'CFTV IP', 'icone' => 'camera', 'dica' => 'Câmeras, NVR e rack'],
    'acesso' => ['rotulo' => 'Controle de acesso', 'valor' => 'Controle de acesso', 'icone' => 'id-card', 'dica' => 'Leitores, fechaduras, botoeiras'],
    'rede' => ['rotulo' => 'Rede e cabeamento', 'valor' => 'Rede estruturada', 'icone' => 'monitor', 'dica' => 'Pontos de rede, AP, switch'],
    'alarme' => ['rotulo' => 'Alarme', 'valor' => 'Alarme', 'icone' => 'shield-check', 'dica' => 'Sensores e central'],
    'outro' => ['rotulo' => 'Outro', 'valor' => '', 'icone' => 'package', 'dica' => 'Informe o tipo'],
];
$sugeridos = [
    'cftv' => ['camera', 'nvr', 'switch', 'rack'],
    'acesso' => ['leitor_acesso', 'fechadura', 'botoeira'],
    'rede' => ['ponto_rede', 'ap_wifi', 'switch', 'rack'],
    'alarme' => ['sensor'],
    'outro' => ['ponto_rede', 'camera'],
];
$pontosJs = [];
foreach ($tiposPonto as $k => $t) {
    $pontosJs[$k] = ['rotulo' => $t['rotulo']];
}
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$erroClasse = 'text-caption text-danger-ink';
$opcoesUsuarios = [];
foreach ($usuarios as $u) {
    $opcoesUsuarios[(string) $u->idUsuarios] = $u->nome;
}
?>
<div class="max-w-4xl mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none" <?= js_module('obras/assistente') ?>>
    <?= page_data('dados-assistente', ['pontos' => $pontosJs, 'sugeridos' => $sugeridos, 'urlEtapas' => site_url('obras/etapasPadraoTipo')]) ?>
    <?= component('page-header', ['title' => 'Novo projeto', 'subtitle' => 'Responda em 3 passos. O que você não souber agora, ajuste depois.', 'icon' => 'plus']) ?>

    <ol id="paPassos" class="flex flex-wrap gap-2 text-caption" aria-label="Passos">
        <?php foreach ([1 => 'Cliente e tipo', 2 => 'Escopo', 3 => 'Prazo e equipe'] as $n => $rot) { ?>
            <li data-passo="<?= e($n) ?>" data-estado="<?= $n === 1 ? 'ativo' : '' ?>" class="inline-flex items-center gap-2 rounded-full border border-border px-3 py-1 text-muted data-[estado=ativo]:border-primary data-[estado=ativo]:bg-primary-tint data-[estado=ativo]:font-semibold data-[estado=ativo]:text-text data-[estado=feito]:text-text"<?= $n === 1 ? ' aria-current="step"' : '' ?>>
                <span class="font-semibold"><?= e($n) ?></span><span><?= e($rot) ?></span>
            </li>
        <?php } ?>
    </ol>

    <form method="post" action="<?= e(current_url()) ?>" id="formObra" autocomplete="off" novalidate class="flex flex-col gap-4">
        <?= componenteConteudo(obraCampoCsrf()) ?>
        <input type="hidden" name="status" value="planejamento">
        <input type="hidden" name="tipo_obra" id="tipo_obra" value="">

        <section data-painel="1" class="<?= e($caixa) ?> flex flex-col gap-4" aria-labelledby="pa-t1">
            <h2 id="pa-t1" class="text-heading-sm text-text">Qual é o projeto?</h2>
            <div>
                <?= component('input', ['name' => 'nome', 'label' => 'Nome do projeto', 'required' => true, 'placeholder' => 'Ex.: CFTV da loja centro', 'attrs' => ['maxlength' => 150]]) ?>
                <p class="<?= e($erroClasse) ?>" data-erro="nome" hidden>Informe o nome do projeto.</p>
            </div>
            <?php $this->load->view('obras/_cliente_busca', ['clientes' => $clientes, 'cliente_id' => 0, 'campo_id' => 'cliente']); ?>
            <div>
                <p id="lblTipo" class="text-label-md text-text">Tipo de projeto <span class="text-danger-ink" aria-hidden="true">*</span></p>
                <div class="mt-2 grid gap-2 sm:grid-cols-3 lg:grid-cols-5" role="radiogroup" aria-labelledby="lblTipo">
                    <?php foreach ($tiposProjeto as $k => $t) { ?>
                        <button type="button" role="radio" aria-checked="false" data-tipo="<?= e($k) ?>" data-valor="<?= e($t['valor']) ?>" class="pa-tipo flex flex-col items-start gap-1 rounded-lg border border-border p-3 text-left hover:bg-surface-subtle aria-checked:border-primary aria-checked:bg-primary-tint focus-visible:outline-3 focus-visible:outline-ring">
                            <?= icon($t['icone'], ['class' => 'size-5 text-muted']) ?>
                            <strong class="text-label-md text-text"><?= e($t['rotulo']) ?></strong>
                            <small class="text-caption text-muted"><?= e($t['dica']) ?></small>
                        </button>
                    <?php } ?>
                </div>
                <div id="paOutro" class="mt-3" hidden>
                    <?= component('input', ['name' => 'tipo_outro', 'label' => 'Qual tipo?', 'placeholder' => 'Ex.: Interfonia, Manutenção', 'attrs' => ['maxlength' => 80]]) ?>
                </div>
                <p class="<?= e($erroClasse) ?>" data-erro="tipo" hidden>Escolha o tipo do projeto.</p>
            </div>
        </section>

        <section data-painel="2" hidden class="<?= e($caixa) ?> flex flex-col gap-6" aria-labelledby="pa-t2">
            <h2 id="pa-t2" class="text-heading-sm text-text">O que será feito?</h2>
            <div class="flex flex-col gap-2">
                <h3 class="text-label-md text-text">Etapas</h3>
                <p class="text-caption text-muted">Sugerimos as etapas mais comuns para este tipo. Desmarque as que não se aplicam.</p>
                <ul id="paEtapas" class="flex flex-col gap-2"></ul>
                <div class="flex flex-wrap items-end gap-2">
                    <?= component('input', ['name' => 'paEtapaExtra', 'label' => 'Adicionar outra etapa', 'attrs' => ['maxlength' => 150]]) ?>
                    <?= component('button', ['label' => 'Adicionar etapa', 'icon' => 'plus', 'variant' => 'outline', 'id' => 'paEtapaAdd']) ?>
                </div>
            </div>
            <div class="flex flex-col gap-2">
                <h3 class="text-label-md text-text">Pontos</h3>
                <p class="text-caption text-muted">Quantos pontos de cada tipo? Eles são criados já numerados (CAM-01, CAM-02...).</p>
                <div id="paPontos" class="grid gap-2 sm:grid-cols-2"></div>
                <button type="button" id="paMais" aria-expanded="false" class="inline-flex w-fit items-center gap-1 text-label-md text-primary-strong underline focus-visible:outline-3 focus-visible:outline-ring">Mais tipos</button>
                <div id="paPontosMais" class="grid gap-2 sm:grid-cols-2" hidden></div>
            </div>
        </section>

        <section data-painel="3" hidden class="<?= e($caixa) ?> flex flex-col gap-6" aria-labelledby="pa-t3">
            <h2 id="pa-t3" class="text-heading-sm text-text">Quando e quem?</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <?= component('input', ['name' => 'data_inicio_prevista', 'label' => 'Início previsto', 'type' => 'date']) ?>
                <?= component('input', ['name' => 'data_fim_prevista', 'label' => 'Fim previsto', 'type' => 'date']) ?>
            </div>
            <p class="<?= e($erroClasse) ?>" data-erro="datas" hidden>O fim previsto não pode ser antes do início.</p>

            <fieldset class="flex flex-col gap-2">
                <legend class="text-label-md text-text">Técnicos do projeto</legend>
                <p class="text-caption text-muted">Quem vai executar. Eles veem o projeto no celular.</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    <?php foreach ($usuarios as $u) { ?>
                        <?= component('checkbox', ['name' => 'tecnicos[]', 'id' => 'tecnico-' . (int) $u->idUsuarios, 'value' => (string) (int) $u->idUsuarios, 'label' => $u->nome]) ?>
                    <?php } ?>
                </div>
                <?php if (! $usuarios) { ?><p class="text-caption text-muted">Nenhum usuário ativo.</p><?php } ?>
            </fieldset>

            <div class="flex flex-col gap-3">
                <button type="button" id="paDetalhesBt" aria-expanded="false" aria-controls="paDetalhes" class="inline-flex w-fit items-center gap-1 text-label-md text-primary-strong underline focus-visible:outline-3 focus-visible:outline-ring">Mais detalhes</button>
                <div id="paDetalhes" hidden class="flex flex-col gap-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <?= component('input', ['name' => 'codigo', 'label' => 'Código', 'attrs' => ['maxlength' => 30]]) ?>
                        <?= component('select', ['name' => 'responsavel_id', 'label' => 'Responsável técnico', 'placeholder' => 'Selecione', 'options' => $opcoesUsuarios]) ?>
                        <?= component('input', ['name' => 'contrato_numero', 'label' => 'Nº do contrato']) ?>
                        <?= component('input', ['name' => 'valor_contrato', 'label' => 'Valor do contrato (R$)', 'type' => 'number', 'value' => '0', 'attrs' => ['step' => '0.01', 'min' => '0']]) ?>
                        <?= component('input', ['name' => 'bdi_percentual', 'label' => 'BDI (%)', 'type' => 'number', 'value' => '0', 'help' => 'Margem aplicada sobre o custo.', 'attrs' => ['step' => '0.01', 'min' => '0']]) ?>
                        <?= component('input', ['name' => 'cep', 'label' => 'CEP', 'attrs' => ['data-mascara' => 'cep']]) ?>
                        <?= component('input', ['name' => 'logradouro', 'label' => 'Logradouro']) ?>
                        <?= component('input', ['name' => 'numero', 'label' => 'Número']) ?>
                        <?= component('input', ['name' => 'complemento', 'label' => 'Complemento']) ?>
                        <?= component('input', ['name' => 'bairro', 'label' => 'Bairro']) ?>
                        <?= component('input', ['name' => 'cidade', 'label' => 'Cidade']) ?>
                        <?= component('input', ['name' => 'uf', 'label' => 'UF', 'attrs' => ['maxlength' => 2]]) ?>
                    </div>
                    <?= component('textarea', ['name' => 'observacoes', 'label' => 'Observações', 'rows' => 3]) ?>
                </div>
            </div>

            <div id="paResumo" class="flex flex-col gap-2 rounded-lg bg-surface-subtle p-4" aria-live="polite"></div>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <?= component('button', ['label' => 'Voltar', 'variant' => 'ghost', 'id' => 'paVoltar', 'attrs' => ['hidden' => true]]) ?>
            <span id="paInfo" class="text-caption text-muted">Passo 1 de 3</span>
            <div class="flex gap-2">
                <?= component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'href' => site_url('obras/gerenciar')]) ?>
                <?= component('button', ['label' => 'Avançar', 'variant' => 'outline', 'id' => 'paAvancar']) ?>
                <?= component('button', ['label' => 'Criar projeto', 'icon' => 'check', 'type' => 'submit', 'id' => 'paCriar', 'attrs' => ['hidden' => true]]) ?>
            </div>
        </div>
    </form>
</div>
