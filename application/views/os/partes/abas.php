<?php
/**
 * Abas da tela da OS (#2842), por link (?aba=), com o total de cada lista.
 * Volta renderizada pelos endpoints de itens para os contadores mudarem.
 *
 * @var object       $os
 * @var string       $aba
 * @var list<object> $produtos
 * @var list<object> $servicos
 * @var list<object> $anexos
 * @var list<object> $anotacoes
 */
$idOs = (int) $os->idOs;
$url = static fn (string $nome) => site_url('os/visualizar/' . $idOs) . ($nome === 'resumo' ? '' : listagemQuery(['aba' => $nome]));
?>
<?= component('tabs', [
    'label' => 'Seções da OS',
    'variant' => 'pills',
    'items' => [
        ['label' => 'Resumo', 'url' => $url('resumo'), 'active' => $aba === 'resumo', 'icon' => 'file-text', 'color' => 'success'],
        ['label' => 'Produtos', 'url' => $url('produtos'), 'active' => $aba === 'produtos', 'icon' => 'package', 'count' => count($produtos), 'color' => 'teal'],
        ['label' => 'Serviços', 'url' => $url('servicos'), 'active' => $aba === 'servicos', 'icon' => 'wrench', 'count' => count($servicos), 'color' => 'blue'],
        ['label' => 'Anexos', 'url' => $url('anexos'), 'active' => $aba === 'anexos', 'icon' => 'paperclip', 'count' => count($anexos), 'color' => 'dark'],
        ['label' => 'Anotações', 'short' => 'Anot.', 'url' => $url('anotacoes'), 'active' => $aba === 'anotacoes', 'icon' => 'pencil', 'count' => count($anotacoes), 'color' => 'teal'],
        ...(! empty($pode['atendimento']) ? [['label' => 'Atendimento', 'short' => 'Atend.', 'url' => $url('atendimento'), 'active' => $aba === 'atendimento', 'icon' => 'wrench', 'color' => 'success']] : []),
        ...(! empty($pode['ver_nfe']) ? [['label' => 'Notas fiscais', 'short' => 'Notas', 'url' => $url('notas'), 'active' => $aba === 'notas', 'icon' => 'receipt', 'color' => 'blue']] : []),
        ['label' => 'Histórico', 'url' => $url('historico'), 'active' => $aba === 'historico', 'icon' => 'history', 'color' => 'dark'],
    ],
]) ?>
