<?php
/**
 * Modal para mudar a quantidade e o preço de um item já adicionado (do fork:
 * os/editarProduto e os/editarServico). O botão da linha abre o modal
 * "editar-<tipo>" e leva o item em data-valor-id, -nome, -quantidade e -preco;
 * o formulário oculto é enviado sem recarregar pelo módulo os/tela. O servidor
 * revalida, recalcula o subtotal (mantendo o desconto do item quando couber) e
 * remove o desconto geral, porque o total muda.
 *
 * @var string $tipo      produto ou servico
 * @var int    $idRegistro
 */
$idForm = 'form-editar-' . $tipo;
$produto = $tipo === 'produto';
?>
<form id="<?= e($idForm) ?>" method="post" action="<?= e(site_url($produto ? 'os/editarProduto' : 'os/editarServico')) ?>" novalidate hidden data-os-acao="editar-item">
    <input type="hidden" name="idOs" value="<?= e($idRegistro) ?>">
    <input type="hidden" name="idItem" value="" data-modal-de="<?= e('editar-' . $tipo) ?>" data-modal-valor="id">
</form>
<?= component('modal', [
    'id' => 'editar-' . $tipo,
    'title' => $produto ? 'Editar produto' : 'Editar serviço',
    'size' => 'sm',
    'body' => [
        new HtmlSeguro('<p class="mb-4 text-body-md text-text"><strong class="font-semibold" data-modal-valor="nome"></strong></p><div class="grid gap-4">'),
        component('input', [
            'name' => 'quantidade',
            'id' => 'editar-quantidade-' . $tipo,
            'label' => 'Quantidade',
            'required' => true,
            'attrs' => [
                'form' => $idForm,
                'data-modal-valor' => 'quantidade',
                'inputmode' => $produto ? 'numeric' : 'decimal',
                'pattern' => $produto ? '^[1-9]\d*$' : '^\d+([.,]\d{1,2})?$',
                'data-msg-vazio' => 'Informe a quantidade.',
                'data-msg-invalido' => $produto ? 'Informe um número inteiro maior que zero.' : 'Informe uma quantidade maior que zero.',
            ],
        ]),
        component('input', [
            'name' => 'preco',
            'id' => 'editar-preco-' . $tipo,
            'label' => 'Preço (R$)',
            'required' => true,
            'help' => 'O desconto geral da OS é removido, porque o total muda.',
            'attrs' => ['form' => $idForm, 'data-modal-valor' => 'preco', 'inputmode' => 'numeric', 'data-mascara' => 'dinheiro', 'data-msg-vazio' => 'Informe o preço.'],
        ]),
        new HtmlSeguro('</div>'),
    ],
    'footer' => [
        component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
        component('button', ['label' => 'Salvar', 'icon' => 'save', 'type' => 'submit', 'attrs' => ['form' => $idForm, 'data-rotulo-carregando' => 'Salvando…']]),
    ],
]) ?>
