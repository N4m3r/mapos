<?php
/**
 * Abas do módulo de projetos. A ação principal (Novo projeto) vai na topbar,
 * pelo controller (topbar_acao).
 *
 * @var string $obra_menu painel | obras | relatorio | equipes
 */
$ativo = $obra_menu ?? '';
$itens = [
    ['label' => 'Painel', 'url' => site_url('obras/painel'), 'active' => $ativo === 'painel'],
    ['label' => 'Projetos', 'url' => site_url('obras/gerenciar'), 'active' => $ativo === 'obras'],
    ['label' => 'Relatório', 'url' => site_url('relatorioprojetos'), 'active' => $ativo === 'relatorio'],
];
if ($this->permission->checkPermission($this->session->userdata('permissao'), 'vObras')) {
    $itens[] = ['label' => 'Equipes', 'url' => site_url('obraequipe'), 'active' => $ativo === 'equipes'];
}
?>
<?= component('tabs', ['label' => 'Projetos', 'items' => $itens, 'variant' => 'pills', 'class' => 'mb-4']) ?>
