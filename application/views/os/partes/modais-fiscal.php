<?php
/**
 * Modais fiscais da OS (do fork): emissão de NFS-e (serviços) e NF-e
 * (produtos) em três passos (revisão, dados, resultado) e geração de
 * boleto/PIX (Cora) para uma nota autorizada. O markup é o que
 * assets/js/modules/os/fiscal.js espera: elementos [data-nota="..."] no modal
 * "emitir-nota" e [data-boleto="..."] no modal "gerar-boleto". Os gatilhos
 * ficam na tela e na aba de notas:
 *
 *   [data-modal-abrir="emitir-nota"][data-valor-os][data-valor-tipo=nfse|nfe]
 *   [data-modal-abrir="gerar-boleto"][data-valor-nota][data-valor-bruto][data-valor-iss][data-valor-liquido]
 *
 * @var object|null $configNfe  Configuração fiscal (csosn_padrao)
 * @var array<string, bool> $pode
 */
$configNfe = $configNfe ?? null;
$csosn = $configNfe->csosn_padrao ?? '102';
$colunasItens = '<thead class="bg-surface-subtle text-left text-caption text-muted"><tr><th class="px-2 py-1 font-medium">Item</th><th class="px-2 py-1 text-right font-medium">Qtd.</th><th class="px-2 py-1 text-right font-medium">Unit.</th><th class="px-2 py-1 text-right font-medium">Subtotal</th></tr></thead>';
?>
<?php if (! empty($pode['emitir_nfe'])) { ?>
    <?= component('modal', [
        'id' => 'emitir-nota',
        'title' => 'Emitir nota fiscal',
        'size' => 'lg',
        'attrs' => [
            'data-url-preview' => site_url('nfe/previewOs'),
            'data-url-modelo' => site_url('nfe/modeloPreview'),
            'data-url-nfse' => site_url('nfe/emitirNfse'),
            'data-url-nfe' => site_url('nfe/emitirNfeOs'),
        ],
        'body' => [
            new HtmlSeguro('<p class="mb-4 text-body-md text-text"><span data-nota="titulo-tipo" class="font-medium">NFS-e (serviços)</span> <span class="text-muted" aria-hidden="true">·</span> <span data-nota="titulo-passo" class="text-muted">Revisão</span></p>'),

            // Passo 1: tipo da nota e revisão dos itens.
            new HtmlSeguro('<div data-nota="passo-1" class="grid gap-3">'),
            new HtmlSeguro('<fieldset class="rounded-md border border-border p-3"><legend class="px-1 text-label-md text-text">Qual nota emitir?</legend><div class="flex flex-col gap-2">'),
            component('radio', ['name' => 'nota-tipo', 'value' => 'nfse', 'label' => 'NFS-e (nota de serviço)', 'checked' => true, 'attrs' => ['data-nota' => 'tipo-nfse']]),
            component('radio', ['name' => 'nota-tipo', 'value' => 'nfe', 'label' => 'NF-e (nota de produtos)', 'attrs' => ['data-nota' => 'tipo-nfe']]),
            new HtmlSeguro('</div></fieldset>'),
            new HtmlSeguro('<p data-nota="carregando" role="status" class="rounded-md border border-border p-3 text-caption text-text">Carregando dados da OS…</p>'),
            new HtmlSeguro('<p data-nota="cliente-linha" class="text-body-md text-text" hidden><span class="text-label-md">Cliente:</span> <span data-nota="cliente"></span></p>'),
            new HtmlSeguro('<div class="overflow-x-auto rounded-md border border-border"><table class="w-full text-body-md">' . $colunasItens . '<tbody data-nota="itens"></tbody><tfoot><tr><th scope="row" colspan="3" class="px-2 py-1 text-right font-medium">Total</th><td data-nota="total" class="px-2 py-1 text-right font-medium tabular-nums"></td></tr></tfoot></table></div>'),
            new HtmlSeguro('<fieldset data-nota="escopo" data-so="nfse" class="rounded-md border border-border p-3" hidden><legend class="px-1 text-label-md text-text">Esta OS também tem produtos (<span data-nota="produtos-total"></span>). O que entra nesta nota?</legend><div class="flex flex-col gap-2">'),
            component('radio', ['name' => 'nfse-escopo', 'value' => 'servicos', 'label' => 'Só os serviços (os produtos saem numa NF-e à parte)', 'checked' => true, 'attrs' => ['data-nota' => 'escopo-servicos']]),
            component('radio', ['name' => 'nfse-escopo', 'value' => 'tudo', 'label' => 'Serviços e produtos numa nota só', 'attrs' => ['data-nota' => 'escopo-tudo']]),
            new HtmlSeguro('</div></fieldset>'),
            new HtmlSeguro('<div data-nota="avisos" class="grid gap-2"></div>'),
            component('button', ['label' => 'Ver prévia do documento', 'icon' => 'eye', 'variant' => 'outline', 'size' => 'sm', 'class' => 'justify-self-start', 'attrs' => ['data-nota' => 'previa']]),
            new HtmlSeguro('</div>'),

            // Passo 2: dados da emissão.
            new HtmlSeguro('<div data-nota="passo-2" class="grid gap-4" hidden>'),
            new HtmlSeguro('<p data-nota="confirmacao" class="rounded-md border border-border p-3 text-label-md text-text"></p>'),
            new HtmlSeguro('<div data-so="nfse" class="grid gap-4 sm:grid-cols-2"><div class="sm:col-span-2">'),
            component('input', ['name' => 'ctribnac', 'id' => 'nota-ctribnac', 'label' => 'Código de Tributação Nacional', 'placeholder' => 'Digite para ver sugestões (ex.: 010701)', 'help' => 'Seis dígitos da lista nacional de serviços.', 'attrs' => ['data-nota' => 'ctribnac', 'maxlength' => '6', 'list' => 'listaCtribnac', 'inputmode' => 'numeric']]),
            new HtmlSeguro('</div><div class="sm:col-span-2">'),
            component('input', ['name' => 'ctribmun', 'id' => 'nota-ctribmun', 'label' => 'Código de Tributação Municipal (3 dígitos)', 'placeholder' => 'Opcional: alguns municípios exigem', 'help' => 'Se der o erro E0312, informe o código municipal do serviço (veja com a prefeitura ou o contador).', 'attrs' => ['data-nota' => 'ctribmun', 'maxlength' => '3']]),
            new HtmlSeguro('</div>'),
            component('input', ['name' => 'aliquota_iss', 'id' => 'nota-aliquota', 'label' => 'Alíquota do ISS (%)', 'placeholder' => 'Ex.: 3.00', 'help' => 'No Simples Nacional o ISS é apurado no DAS; este valor é informativo na nota.', 'attrs' => ['data-nota' => 'aliquota', 'inputmode' => 'decimal']]),
            component('select', ['name' => 'tp_ret_issqn', 'id' => 'nota-tpret', 'label' => 'Retenção do ISSQN', 'options' => ['1' => '1 - Não retido', '2' => '2 - Retido pelo tomador'], 'selected' => '1', 'attrs' => ['data-nota' => 'tpret']]),
            new HtmlSeguro('<div class="sm:col-span-2">'),
            component('textarea', ['name' => 'desc_servico', 'id' => 'nota-desc', 'label' => 'Descrição do serviço', 'rows' => 2, 'attrs' => ['data-nota' => 'desc', 'maxlength' => '2000']]),
            new HtmlSeguro('</div><div class="sm:col-span-2">'),
            component('textarea', ['name' => 'info_complementar', 'id' => 'nota-infocpl', 'label' => 'Informações complementares', 'rows' => 2, 'placeholder' => 'Texto livre anexado à descrição da nota', 'attrs' => ['data-nota' => 'infocpl', 'maxlength' => '500']]),
            new HtmlSeguro('</div></div>'),
            new HtmlSeguro('<div data-so="nfe" class="grid gap-4" hidden>'),
            component('textarea', ['name' => 'info_complementar_nfe', 'id' => 'nota-infocpl-nfe', 'label' => 'Informações complementares', 'rows' => 3, 'placeholder' => 'Texto livre impresso no campo de dados adicionais da NF-e', 'attrs' => ['data-nota' => 'infocpl-nfe', 'maxlength' => '500']]),
            component('alert', ['variant' => 'info', 'message' => 'Impostos: Simples Nacional (CSOSN ' . $csosn . '), sem destaque de ICMS, PIS e COFINS. Confira os dados fiscais dos produtos antes de transmitir.']),
            new HtmlSeguro('</div>'),
            new HtmlSeguro('<fieldset class="grid gap-3 rounded-md border border-border p-3"><legend class="px-1 text-label-md text-text">Cobrança</legend>'),
            component('checkbox', ['name' => 'metade', 'label' => 'Emitir esta nota com 50% do valor (a outra de 50% depois)', 'attrs' => ['data-nota' => 'metade']]),
            new HtmlSeguro('<p data-nota="parte" class="text-caption text-text" hidden></p>'),
            new HtmlSeguro('<p data-nota="aviso-metade" class="text-caption text-warning-ink" hidden>NF-e de mercadoria com metade do valor pode ser contestada pelo fisco (o usual é CFOP 5922/5117, entrega futura). Confirme com o contador.</p>'),
            component('checkbox', ['name' => 'cobrar_prazo', 'label' => 'Cobrar a prazo (vencimento em 30 dias, boleto Cora)', 'attrs' => ['data-nota' => 'prazo']]),
            new HtmlSeguro('<div data-nota="prazo-campos" class="grid gap-3" hidden>'),
            component('select', ['name' => 'parcelas_nota', 'id' => 'nota-parcelas', 'label' => 'Parcelas (a cada 30 dias)', 'options' => array_combine(range(1, 12), array_map(static fn (int $p) => $p . 'x', range(1, 12))), 'selected' => '1', 'attrs' => ['data-nota' => 'parcelas']]),
            new HtmlSeguro('<p data-nota="plano" class="text-caption text-muted" aria-live="polite"></p>'),
            new HtmlSeguro('</div></fieldset></div>'),

            // Passo 3: resultado.
            new HtmlSeguro('<div data-nota="passo-3" class="grid gap-3" hidden>'),
            new HtmlSeguro('<div data-nota="retorno" role="status" aria-live="polite" hidden></div>'),
            new HtmlSeguro('<div data-nota="acoes" class="flex flex-wrap gap-2" hidden>'),
            component('button', ['label' => 'Baixar XML', 'icon' => 'download', 'variant' => 'outline', 'href' => '#', 'attrs' => ['data-nota' => 'xml']]),
            component('button', ['label' => 'Imprimir', 'icon' => 'printer', 'variant' => 'outline', 'href' => '#', 'attrs' => ['data-nota' => 'danfe', 'target' => '_blank', 'rel' => 'noopener']]),
            new HtmlSeguro('</div></div>'),
        ],
        'footer' => [
            component('button', ['label' => 'Fechar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Voltar', 'variant' => 'outline', 'attrs' => ['data-nota' => 'voltar', 'hidden' => true]]),
            component('button', ['label' => 'Avançar', 'variant' => 'outline', 'attrs' => ['data-nota' => 'avancar']]),
            component('button', ['label' => 'Transmitir', 'icon' => 'upload', 'attrs' => ['data-nota' => 'transmitir', 'hidden' => true]]),
        ],
    ]) ?>
    <?php $this->load->view('nfe/_datalist_ctribnac'); ?>
<?php } ?>

<?php if (! empty($pode['gerar_boleto'])) { ?>
    <?= component('modal', [
        'id' => 'gerar-boleto',
        'title' => 'Gerar boleto/PIX (Cora)',
        'size' => 'md',
        'attrs' => ['data-url-gerar' => site_url('cobrancas/gerarPorNota')],
        'body' => [
            new HtmlSeguro('<input type="hidden" data-boleto="nota" value="">'),
            new HtmlSeguro('<div class="grid gap-4">'),
            new HtmlSeguro('<dl class="grid gap-1 text-body-md"><div class="flex justify-between gap-3"><dt class="text-muted">Valor da nota fiscal</dt><dd data-boleto="valor" class="tabular-nums text-text">—</dd></div>'),
            new HtmlSeguro('<div data-boleto="iss-linha" class="flex justify-between gap-3" hidden><dt class="text-muted">ISS retido pelo tomador (descontado)</dt><dd data-boleto="iss" class="tabular-nums text-text">—</dd></div>'),
            new HtmlSeguro('<div class="flex justify-between gap-3"><dt class="text-label-md text-text">Valor cobrado no boleto</dt><dd data-boleto="liquido" class="font-medium tabular-nums text-text">—</dd></div></dl>'),
            new HtmlSeguro('<fieldset class="grid gap-2"><legend class="mb-1 text-label-md text-text">Como cobrar esta nota</legend>'),
            component('radio', ['name' => 'boleto-modo', 'value' => 'unico', 'label' => 'Um boleto com o valor da nota (à vista ou parcelado)', 'checked' => true, 'attrs' => ['data-boleto' => 'modo-unico']]),
            component('radio', ['name' => 'boleto-modo', 'value' => 'por_item', 'label' => 'Um boleto para cada item da nota', 'attrs' => ['data-boleto' => 'modo-item']]),
            new HtmlSeguro('<p class="text-caption text-muted">Por item: o valor da nota é dividido entre os itens, cada um no seu boleto, todos com o mesmo vencimento. Mínimo de R$ 5,00 por boleto.</p></fieldset>'),
            new HtmlSeguro('<div data-boleto="parcelas-linha">'),
            component('select', ['name' => 'parcelas', 'id' => 'boleto-parcelas', 'label' => 'Parcelas', 'options' => array_combine(range(1, 12), array_map(static fn (int $p) => $p . 'x' . ($p === 1 ? ' (à vista)' : ''), range(1, 12))), 'selected' => '1', 'help' => 'Cada parcela é um boleto próprio. Mínimo de R$ 5,00 por parcela.', 'attrs' => ['data-boleto' => 'parcelas']]),
            new HtmlSeguro('</div>'),
            component('input', ['name' => 'vencimento', 'id' => 'boleto-vencimento', 'label' => '1º vencimento', 'type' => 'date', 'help' => 'Deixe em branco para usar o prazo padrão configurado na Cora.', 'attrs' => ['data-boleto' => 'vencimento']]),
            new HtmlSeguro('<div data-boleto="intervalo-linha" class="grid gap-3" hidden>'),
            component('select', ['name' => 'intervalo_tipo', 'id' => 'boleto-intervalo-tipo', 'label' => 'Vencimento da 2ª parcela em diante', 'options' => ['mensal' => 'A cada mês (mesmo dia)', 'dias' => 'A cada N dias'], 'selected' => 'mensal', 'attrs' => ['data-boleto' => 'intervalo-tipo']]),
            new HtmlSeguro('<div data-boleto="dias-linha" hidden>'),
            component('input', ['name' => 'intervalo_dias', 'id' => 'boleto-intervalo-dias', 'label' => 'Dias entre as parcelas', 'type' => 'number', 'value' => '30', 'attrs' => ['data-boleto' => 'intervalo-dias', 'min' => '1', 'max' => '365']]),
            new HtmlSeguro('</div></div>'),
            new HtmlSeguro('<p data-boleto="resumo" class="text-caption text-muted" aria-live="polite"></p>'),
            new HtmlSeguro('<div data-boleto="retorno" role="status" aria-live="polite" hidden></div>'),
            new HtmlSeguro('</div>'),
        ],
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Gerar', 'icon' => 'barcode', 'attrs' => ['data-boleto' => 'gerar']]),
        ],
    ]) ?>
<?php } ?>
