<?php
/**
 * Escolha do cliente por nome ou CNPJ/CPF: campo de texto com a lista de
 * sugestões do navegador (datalist) e o id num campo oculto. O módulo
 * obras/cliente-busca liga os dois e barra o envio de um texto que não é um
 * cliente da lista.
 *
 * @var list<object> $clientes   idClientes, nomeCliente, documento
 * @var int|null     $cliente_id Cliente atual
 * @var string       $campo_id   Prefixo dos ids dos campos (evita colisão)
 */
$campoId = $campo_id ?? 'cliente';
$atual = (int) ($cliente_id ?? 0);
$rotuloAtual = '';
$opcoesLista = [];
foreach ($clientes as $c) {
    $rotulo = $c->nomeCliente . ($c->documento ? ' — ' . $c->documento : '');
    $opcoesLista[(int) $c->idClientes] = $rotulo;
    if ((int) $c->idClientes === $atual) {
        $rotuloAtual = $rotulo;
    }
}
?>
<div data-module="obras/cliente-busca" class="flex flex-col gap-1.5">
    <?= component('input', [
        'name' => $campoId . '_busca',
        'id' => $campoId . '-busca',
        'label' => 'Cliente',
        'type' => 'search',
        'value' => $rotuloAtual !== '' ? $rotuloAtual : null,
        'placeholder' => 'Buscar por nome ou CNPJ/CPF',
        'help' => 'Digite o nome ou o documento e escolha na lista. Pode ficar em branco por enquanto.',
        'autocomplete' => 'off',
        'attrs' => ['list' => $campoId . '-lista', 'data-msg-invalido' => 'Escolha um cliente da lista ou apague o campo.'],
    ]) ?>
    <input type="hidden" name="clientes_id" id="<?= e($campoId) ?>-id" value="<?= e($atual ?: '') ?>">
    <datalist id="<?= e($campoId) ?>-lista">
        <?php foreach ($opcoesLista as $idCliente => $rotulo) { ?>
            <option value="<?= e($rotulo) ?>" data-id="<?= e($idCliente) ?>"></option>
        <?php } ?>
    </datalist>
</div>
