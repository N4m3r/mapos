<?php
/**
 * Abas do módulo de RH (component tabs). Rolam na horizontal no celular.
 * Variável: $ativo = 'painel'|'colaboradores'|'lancamentos'|'folha'|'descontos'|'ocorrencias'|'ausencias'|'unidades'|'jornadas'
 * Nas telas de detalhe o controller informa $rh_ativo (aba de origem).
 */
$ativo = isset($ativo) ? $ativo : (isset($rh_ativo) ? $rh_ativo : '');
$perm = $this->session->userdata('permissao');
$pode = function ($p) use ($perm) {
    return $this->permission->checkPermission($perm, $p);
};
$contagem = ['ocorrencias' => 0, 'ausencias' => 0];
if (isset($this->rh_extras_model) && method_exists($this->rh_extras_model, 'contarPendenciasPorTipo')) {
    $porTipo = $this->rh_extras_model->contarPendenciasPorTipo();
    $contagem['ocorrencias'] = $porTipo['ocorrencias'];
    $contagem['ausencias'] = $porTipo['ausencias'];
}

$itens = [
    ['key' => 'painel',        'url' => 'rh',              'icon' => 'chart-column', 'label' => 'Painel',        'perm' => 'vRh'],
    ['key' => 'colaboradores', 'url' => 'rh/colaboradores', 'icon' => 'users',        'label' => 'Colaboradores', 'perm' => 'vRh'],
    ['key' => 'lancamentos',   'url' => 'rh/lancamentos',  'icon' => 'banknote',     'label' => 'Lançamentos',   'perm' => 'vRhFinanceiro'],
    ['key' => 'folha',         'url' => 'rh/folha',        'icon' => 'file-text',    'label' => 'Folha',         'perm' => 'vRhFinanceiro'],
    ['key' => 'descontos',     'url' => 'rh/descontosClt', 'icon' => 'percent',      'label' => 'Descontos CLT', 'perm' => 'eRh'],
    ['key' => 'ocorrencias',   'url' => 'rh/ocorrencias',  'icon' => 'circle-alert', 'label' => 'Ocorrências',   'perm' => 'vRh'],
    ['key' => 'ausencias',     'url' => 'rh/ausencias',    'icon' => 'archive',      'label' => 'Ausências',     'perm' => 'vRh'],
    ['key' => 'unidades',      'url' => 'rh/unidades',     'icon' => 'house',        'label' => 'Unidades',      'perm' => 'eRh'],
    ['key' => 'jornadas',      'url' => 'rh/jornadas',     'icon' => 'history',      'label' => 'Jornadas',      'perm' => 'eRh'],
];

$abas = [];
foreach ($itens as $it) {
    if (! $pode($it['perm'])) {
        continue;
    }
    $rotulo = isset($contagem[$it['key']]) ? Rh_admin::rotuloContagem($contagem[$it['key']]) : '';
    $abas[] = [
        'label' => $it['label'],
        'url' => site_url($it['url']),
        'icon' => $it['icon'],
        'active' => $ativo === $it['key'],
        'color' => 'blue',
        'count' => $rotulo !== '' ? $rotulo : null,
    ];
}
?>
<div class="mb-4">
    <?= component('tabs', ['label' => 'Seções do RH', 'items' => $abas, 'variant' => 'pills']) ?>
</div>
