<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Peças de interface da Área do Técnico (fila e projeto) que se repetem.
 */
if (! function_exists('tecnicoIconeTipo')) {
    /** Ícone Lucide de um tipo de ponto (chave de Obra_pontos_model::tipos()). */
    function tecnicoIconeTipo(string $tipo): string
    {
        return [
            'camera' => 'camera',
            'leitor_acesso' => 'id-card',
            'fechadura' => 'key-round',
            'botoeira' => 'circle',
            'sensor' => 'bell',
            'interfone' => 'phone',
            'outro' => 'package',
        ][$tipo] ?? 'monitor';
    }
}

if (! function_exists('tecnicoCsrf')) {
    /** Campo oculto do token CSRF para formulários POST da área do técnico. */
    function tecnicoCsrf(): HtmlSeguro
    {
        $ci = &get_instance();

        return new HtmlSeguro('<input type="hidden" name="' . e($ci->security->get_csrf_token_name()) . '" value="' . e($ci->security->get_csrf_hash()) . '">');
    }
}

if (! function_exists('tecnicoCamposOcultos')) {
    /**
     * Campos ocultos de um formulário de ponto: CSRF mais os pares nome => valor.
     *
     * @param array<string, scalar> $campos
     */
    function tecnicoCamposOcultos(array $campos): HtmlSeguro
    {
        $html = (string) tecnicoCsrf();
        foreach ($campos as $nome => $valor) {
            $html .= '<input type="hidden" name="' . e($nome) . '" value="' . e((string) $valor) . '">';
        }

        return new HtmlSeguro($html);
    }
}

if (! function_exists('tecnicoBlocoFoto')) {
    /**
     * Botão de foto compactada (assets/js/foto-compacta.js): escolhe imagens,
     * mostra miniaturas em [data-foto-preview] e o erro em [data-foto-erro].
     * Com $etiqueta, abre a câmera traseira e a foto vai em fotos_etiqueta[].
     */
    function tecnicoBlocoFoto(string $rotulo, bool $etiqueta = false, ?string $id = null): HtmlSeguro
    {
        $input = '<input class="sr-only" type="file" accept="image/*"' . ($etiqueta ? ' capture="environment"' : '')
            . ' multiple data-foto-compacta' . ($etiqueta ? ' data-etiqueta data-foto-nome="fotos_etiqueta[]"' : '')
            . ($id !== null ? ' id="' . e($id) . '"' : '') . '>';

        return new HtmlSeguro(
            '<label class="mt-2 inline-flex min-h-12 w-full cursor-pointer items-center justify-center gap-2 rounded-md border border-input px-4 text-button-cap text-text hover:bg-surface-subtle focus-within:outline-3 focus-within:outline-ring">'
            . icon($etiqueta ? 'qr-code' : 'camera', ['class' => 'size-5']) . e($rotulo) . $input . '</label>'
            . '<div data-foto-preview class="mt-2 flex flex-wrap gap-2"></div>'
            . '<p data-foto-erro role="alert" hidden class="mt-1.5 text-label-md text-danger-ink"></p>'
        );
    }
}
