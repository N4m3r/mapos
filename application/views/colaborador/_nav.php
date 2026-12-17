<?php
/**
 * Fecha a moldura da Área do Colaborador (abre em colaborador/_topo.php):
 * tabbar com Início, Ponto (se puder bater), Espelho e Solicitar, mais o Menu.
 * Variáveis: $nav_ativo ('home'|'ponto'|'espelho'|'solicitacoes'), $pode_bater_ponto
 */
$itens = [['home', 'Início', 'house', 'colaborador']];
if (! isset($pode_bater_ponto) || $pode_bater_ponto) {
    $itens[] = ['ponto', 'Ponto', 'fingerprint', 'ponto'];
}
$itens[] = ['espelho', 'Espelho', 'circle-check', 'colaborador/espelho'];
$itens[] = ['solicitacoes', 'Solicitar', 'mail', 'colaborador/ausencias'];

$this->load->view('tecnico/_nav', ['nav_ativo' => isset($nav_ativo) ? $nav_ativo : '', 'itens_nav' => $itens]);
