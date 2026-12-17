<?php
/**
 * Modal de transmissão da NF-e (modelo 55) de uma venda faturada, do fork.
 * Aberto por [data-modal-abrir="transmitir-nfe-venda"][data-valor-id]; a
 * lógica fica em assets/js/modules/vendas/nfe.js, que envia o POST para
 * nfe/emitirNfe/<id> e mostra o resultado com os links do XML e do DANFE.
 */
echo component('modal', [
    'id' => 'transmitir-nfe-venda',
    'title' => 'Transmitir NF-e',
    'size' => 'md',
    'attrs' => ['data-url-emitir' => site_url('nfe/emitirNfe')],
    'body' => [
        new HtmlSeguro('<input type="hidden" data-nfe="id" value="">'),
        new HtmlSeguro('<p data-nfe="confirmacao" class="text-body-md text-text">Transmitir a NF-e desta venda para a SEFAZ?</p>'),
        new HtmlSeguro('<div data-nfe="retorno" role="status" aria-live="polite" hidden></div>'),
        new HtmlSeguro('<div data-nfe="acoes" class="mt-3 flex flex-wrap gap-2" hidden>'),
        component('button', ['label' => 'Baixar XML', 'icon' => 'download', 'variant' => 'outline', 'href' => '#', 'attrs' => ['data-nfe' => 'xml']]),
        component('button', ['label' => 'Imprimir DANFE', 'icon' => 'printer', 'variant' => 'outline', 'href' => '#', 'attrs' => ['data-nfe' => 'danfe', 'target' => '_blank', 'rel' => 'noopener']]),
        new HtmlSeguro('</div>'),
    ],
    'footer' => [
        component('button', ['label' => 'Fechar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
        component('button', ['label' => 'Transmitir', 'icon' => 'upload', 'type' => 'button', 'attrs' => ['data-nfe' => 'transmitir']]),
    ],
]);
