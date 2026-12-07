<?php
/**
 * Modal "Gerar cobrança" da OS e da venda: escolhe o que cobrar (tudo junto,
 * só serviços, só produtos, item a item ou uma cobrança por item), o gateway e
 * a forma de pagamento, e mostra o total, o desconto e os impostos estimados
 * antes de enviar ao gateway. Substitui o select simples da v5 e o
 * modalGerarPagamento do fork.
 *
 * Uso nas telas (o botão abre pelo id gerar-cobranca):
 *
 *     <?php $this->load->view('cobrancas/partes/modal-gerar', ['id' => $idOs, 'tipo' => 'os']); ?>
 *     <?= component('button', [..., 'attrs' => ['data-modal-abrir' => 'gerar-cobranca']]) ?>
 *
 * O módulo cobrancas/gerar busca o resumo em cobrancas/resumo/<tipo>/<id>
 * (JSON) e envia por POST a cobrancas/adicionar. Abre sozinho com ?cobrar=1
 * (link "Cobrar" da aba "A cobrar"). Só nome e formas de pagamento dos
 * gateways chegam ao navegador, nunca as credenciais.
 *
 * @var int    $id   Id da OS ou da venda
 * @var string $tipo os | venda
 */
$this->load->config('payment_gateways');

$gatewaysPublicos = [];
foreach ((array) $this->config->item('payment_gateways') as $gateway) {
    if (! is_array($gateway) || ! isset($gateway['library_name'], $gateway['name']) || ! preg_match('/^[A-Za-z0-9_]+$/', (string) $gateway['library_name'])) {
        continue;
    }
    if (! empty($gateway['fiscal_only']) && empty($gateway['avulso'])) {
        continue;
    }
    $gatewaysPublicos[$gateway['library_name']] = [
        'name' => (string) $gateway['name'],
        'aviso' => (string) ($gateway['aviso_avulso'] ?? ''),
        'formas' => array_values(array_map(
            static fn ($forma) => ['value' => (string) $forma['value'], 'name' => (string) $forma['name']],
            array_filter((array) ($gateway['payment_methods'] ?? []), static fn ($forma) => isset($forma['value'], $forma['name']))
        )),
    ];
}
$tipo = $tipo === 'venda' ? 'venda' : 'os';
$id = (int) $id;
?>
<div <?= js_module('cobrancas/gerar') ?>
    data-url-resumo="<?= e(site_url('cobrancas/resumo/' . $tipo . '/' . $id)) ?>"
    data-url-adicionar="<?= e(site_url('cobrancas/adicionar')) ?>"
    data-url-lista="<?= e(site_url('cobrancas/cobrancas')) ?>"
    data-url-detalhe="<?= e(site_url('cobrancas/visualizar')) ?>"
    data-id="<?= e($id) ?>"
    data-tipo="<?= e($tipo) ?>">
    <?= page_data('gerar-cobranca-gateways', $gatewaysPublicos) ?>
    <?= component('modal', [
        'id' => 'gerar-cobranca',
        'title' => 'Gerar cobrança',
        'size' => 'lg',
        'body' => new HtmlSeguro(
            '<div class="flex flex-col gap-5" data-gerar-corpo>'
            . '<section aria-labelledby="gerar-passo-1"><h3 id="gerar-passo-1" class="text-label-md text-text">1. O que você vai cobrar</h3>'
            . '<div class="mt-2" data-gerar-resumo aria-live="polite"><p class="text-caption text-muted">Carregando…</p></div></section>'
            . '<section aria-labelledby="gerar-passo-2"><h3 id="gerar-passo-2" class="text-label-md text-text">2. Como o cliente vai pagar</h3>'
            . '<div class="mt-2 flex flex-wrap gap-2" role="radiogroup" aria-label="Gateway de pagamento" data-gerar-gateways></div>'
            . '<div class="mt-2 flex flex-wrap gap-2" role="radiogroup" aria-label="Forma de pagamento" data-gerar-formas></div>'
            . '<p class="mt-2 text-caption text-muted" data-gerar-aviso hidden></p></section>'
            . '<p class="text-caption text-muted">A cobrança é enviada ao gateway escolhido e você acompanha o status na tela de Cobranças.</p>'
            . '<p class="text-caption text-danger-ink" role="alert" data-gerar-erro hidden></p>'
            . '</div>'
        ),
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Gerar cobrança', 'icon' => 'banknote', 'disabled' => true, 'attrs' => ['data-gerar-enviar' => true, 'data-rotulo-carregando' => 'Gerando…']]),
        ],
    ]) ?>
</div>
