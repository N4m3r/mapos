<?php
/**
 * Unidades e área permitida para o ponto (geofence). Cadastro em modal, com
 * latitude/longitude/raio, "usar minha localização" e, quando a biblioteca de
 * mapa carrega, mapa para marcar o ponto (módulo rh/unidades). "Nova unidade"
 * é a ação principal da topbar.
 *
 * @var list<object> $unidades
 */
$f = fn (array $a = []) => ['form' => 'form-unidade'] + $a;
$colunas = [
    ['label' => 'Nome', 'render' => fn ($u) => (string) $u->nome],
    ['label' => 'Endereço', 'hide_until' => 'md', 'render' => fn ($u) => $u->endereco ?: '-'],
    ['label' => 'Localização (GPS)', 'render' => fn ($u) => $u->latitude
        ? component('link', ['label' => $u->latitude . ', ' . $u->longitude, 'href' => rhMapaUrl($u->latitude, $u->longitude), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']])
        : component('pill-status', ['label' => 'Sem área definida', 'variant' => 'danger'])],
    ['label' => 'Raio', 'nowrap' => true, 'render' => fn ($u) => (int) $u->raio_metros . ' m'],
    ['label' => 'Situação', 'nowrap' => true, 'render' => fn ($u) => component('pill-status', $u->situacao ? ['label' => 'Ativa', 'variant' => 'success'] : ['label' => 'Inativa', 'variant' => 'neutral'])],
    ['label' => 'Ações', 'nowrap' => true, 'render' => fn ($u) => [
        component('button', ['label' => 'Editar ' . $u->nome, 'icon' => 'pencil', 'icon_only' => true, 'tone' => 'edit', 'size' => 'sm', 'attrs' => [
            'data-modal-abrir' => 'modal-unidade',
            'data-rh-dados' => rhJson(['id' => $u->id, 'nome' => $u->nome, 'endereco' => $u->endereco, 'latitude' => $u->latitude, 'longitude' => $u->longitude, 'raio_metros' => $u->raio_metros, 'situacao' => (string) $u->situacao, '_titulo' => 'Editar unidade']),
        ]]),
        component('button', ['label' => 'Excluir ' . $u->nome, 'icon' => 'trash-2', 'icon_only' => true, 'tone' => 'delete', 'size' => 'sm', 'attrs' => [
            'data-modal-abrir' => 'excluir-unidade', 'data-valor-id' => (string) $u->id, 'data-valor-nome' => (string) $u->nome,
        ]]),
    ]],
];
?>
<div class="mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none" <?= js_module('rh/modal-dados') ?>>
    <?php $this->load->view('rh/_subnav', ['ativo' => 'unidades']); ?>
    <?= component('page-header', ['title' => 'Unidades e área permitida para o ponto', 'subtitle' => 'Locais onde o colaborador pode bater o ponto. O GPS do celular precisa estar dentro do raio definido.', 'icon' => 'house']) ?>
    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $unidades,
        'caption' => 'Unidades',
        'empty' => component('empty-state', [
            'title' => 'Nenhuma unidade cadastrada',
            'message' => 'Cadastre os locais de trabalho e marque a área permitida para o ponto.',
            'icon' => 'house',
            'action' => component('button', ['label' => 'Nova unidade', 'icon' => 'plus', 'variant' => 'outline', 'attrs' => ['data-modal-abrir' => 'modal-unidade', 'data-rh-novo' => true]]),
            'class' => 'border-0',
        ]),
    ]) ?>
</div>

<form id="form-unidade" method="post" action="<?= e(site_url('rh/salvarUnidade')) ?>" hidden>
    <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
    <input type="hidden" name="id" value="">
</form>
<div <?= js_module('rh/unidades') ?>>
<?= component('modal', [
    'id' => 'modal-unidade',
    'title' => 'Nova unidade',
    'size' => 'xl',
    'attrs' => ['data-rh-formulario' => 'form-unidade'],
    'body' => [rhBloco('grid gap-4 lg:grid-cols-2', [
        rhBloco('flex flex-col gap-4', [
            component('input', ['name' => 'nome', 'id' => 'u-nome', 'label' => 'Nome', 'required' => true, 'attrs' => $f(['maxlength' => 100])]),
            rhBloco('grid grid-cols-[minmax(0,1fr)_auto] items-start gap-2', [
                component('input', ['name' => 'endereco', 'id' => 'u-endereco', 'label' => 'Endereço', 'placeholder' => 'Rua, número, cidade...', 'attrs' => $f(['maxlength' => 255])]),
                component('button', ['label' => 'Buscar endereço no mapa', 'icon' => 'search', 'icon_only' => true, 'variant' => 'outline', 'class' => 'mt-7', 'attrs' => ['data-unidade-buscar' => true]]),
            ]),
            rhBloco('grid grid-cols-2 gap-4', [
                component('input', ['name' => 'latitude', 'id' => 'u-lat', 'label' => 'Latitude', 'attrs' => $f(['inputmode' => 'decimal'])]),
                component('input', ['name' => 'longitude', 'id' => 'u-lng', 'label' => 'Longitude', 'attrs' => $f(['inputmode' => 'decimal'])]),
            ]),
            component('input', ['name' => 'raio_metros', 'id' => 'u-raio', 'label' => 'Raio da área permitida (metros)', 'type' => 'number', 'value' => 150, 'attrs' => $f(['min' => 20, 'step' => 10])]),
            rhBloco('', [component('button', ['label' => 'Usar minha localização', 'icon' => 'info', 'variant' => 'outline', 'size' => 'sm', 'attrs' => ['data-unidade-minha-loc' => true]])]),
            component('select', ['name' => 'situacao', 'id' => 'u-situacao', 'label' => 'Situação', 'options' => ['1' => 'Ativa', '0' => 'Inativa'], 'attrs' => $f()]),
        ]),
        rhBloco('flex flex-col gap-2', [
            rhBloco('h-80 rounded-md border border-border bg-surface-subtle', [], 'div', ['data-unidade-mapa' => '1']),
            rhBloco('text-caption text-muted', ['Toque no mapa para marcar o local e arraste o pino para ajustar; o círculo é o raio. Sem mapa, informe latitude e longitude ou use a sua localização.'], 'p', ['data-unidade-mapa-aviso' => '1']),
        ]),
    ])],
    'footer' => [
        component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
        component('button', ['label' => 'Salvar', 'icon' => 'save', 'type' => 'submit', 'attrs' => ['form' => 'form-unidade']]),
    ],
]) ?>
</div>

<form id="form-excluir-unidade" method="post" action="<?= e(site_url('rh/excluirUnidade')) ?>" hidden>
    <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
    <input type="hidden" name="id" value="" data-modal-de="excluir-unidade" data-modal-valor="id">
</form>
<?= component('modal-confirm', [
    'id' => 'excluir-unidade',
    'title' => 'Excluir unidade?',
    'message' => [new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'), ' será removida.'],
    'confirm_label' => 'Excluir',
    'confirm_attrs' => ['form' => 'form-excluir-unidade'],
]) ?>
