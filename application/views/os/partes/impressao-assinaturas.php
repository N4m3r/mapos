<?php
/**
 * Assinaturas do rodapé da impressão A4: a imagem da assinatura de saída do
 * cliente e do técnico (tipos cliente_saida e tecnico_saida) com o nome de
 * quem assinou; sem assinatura, a linha em branco para assinar à mão.
 *
 * @var array $assinaturas linhas de Assinaturas_model::getByOs()
 */
$porTipo = ['cliente_saida' => null, 'tecnico_saida' => null];
foreach ($assinaturas ?? [] as $assinatura) {
    if (array_key_exists($assinatura->tipo, $porTipo)) {
        $porTipo[$assinatura->tipo] = $assinatura;
    }
}
$campos = [
    ['assinatura' => $porTipo['cliente_saida'], 'rotulo' => 'Assinatura do cliente', 'padrao' => 'Cliente'],
    ['assinatura' => $porTipo['tecnico_saida'], 'rotulo' => 'Assinatura do técnico', 'padrao' => 'Técnico'],
];
?>
<div class="flex justify-around">
    <?php foreach ($campos as $campo) {
        $assinatura = $campo['assinatura']; ?>
        <?php if ($assinatura) { ?>
            <div class="mt-3 w-2/5 text-center">
                <img class="mx-auto max-h-[60px] max-w-[150px]" src="<?= e($assinatura->url_visualizacao ?? '') ?>" alt="<?= e($campo['rotulo']) ?>">
                <span class="mt-1 block border-t border-ink pt-1"><?= e($assinatura->nome_assinante ?: $campo['padrao']) ?></span>
            </div>
        <?php } else { ?>
            <span class="doc-assinatura"><?= e($campo['rotulo']) ?></span>
        <?php } ?>
    <?php } ?>
</div>
