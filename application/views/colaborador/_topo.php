<?php
/**
 * Moldura da Área do Colaborador: a mesma da Área do Técnico (tecnico/_topo),
 * mobile-first, com o menu lateral e a tabbar. Fecha em colaborador/_nav.php.
 *
 * Variáveis opcionais: $titulo, $header_sub, $voltar_url
 */
$this->load->view('tecnico/_topo', [
    'titulo' => isset($titulo) ? $titulo : 'Área do Colaborador',
    'header_sub' => isset($header_sub) ? $header_sub : null,
    'voltar_url' => isset($voltar_url) ? $voltar_url : null,
]);
