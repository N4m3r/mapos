<?php
/**
 * Item "Gerar Pagamento" do menu "Mais" da OS (data-os-parte="cobrarbotao"):
 * aparece assim que a OS passa a ter total, sem recarregar a página.
 *
 * @var array<string, bool> $pode
 */
if ($pode['cobrar']) {
    echo component('button', ['label' => 'Gerar Pagamento', 'icon' => 'banknote', 'variant' => 'ghost', 'class' => 'w-full justify-start', 'attrs' => ['data-modal-abrir' => 'gerar-cobranca']]);
}
