<?php
/**
 * Botão "Gerar Pagamento" da barra da OS (data-os-parte="cobrarbotao"):
 * aparece assim que a OS passa a ter total, sem recarregar a página.
 *
 * @var array<string, bool> $pode
 */
if ($pode['cobrar']) {
    echo component('button', ['label' => 'Gerar Pagamento', 'icon' => 'banknote', 'variant' => 'blue', 'attrs' => ['data-modal-abrir' => 'gerar-cobranca']]);
}
