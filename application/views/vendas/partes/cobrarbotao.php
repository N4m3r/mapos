<?php
/**
 * Botão "Gerar cobrança" do cabeçalho da venda (data-os-parte="cobrarbotao"):
 * aparece assim que a venda passa a ter total, sem recarregar a página.
 *
 * @var array<string, bool> $pode
 */
if ($pode['cobrar']) {
    echo component('button', ['label' => 'Gerar cobrança', 'icon' => 'banknote', 'variant' => 'teal', 'attrs' => ['data-modal-abrir' => 'gerar-cobranca']]);
}
