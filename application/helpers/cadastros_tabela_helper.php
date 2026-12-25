<?php

defined('BASEPATH') or exit('No direct script access allowed');

if (! function_exists('listagemPorPagina')) {
    /**
     * Registros por página escolhidos na barra da tabela (10, 25, 50 ou 100,
     * parâmetro por_pagina); sem escolha válida vale o padrão da configuração.
     *
     * @param mixed $entrada $this->input->get()
     */
    function listagemPorPagina($entrada, int $padrao): int
    {
        $escolhido = is_array($entrada) ? (int) ($entrada['por_pagina'] ?? 0) : 0;

        return in_array($escolhido, [10, 25, 50, 100], true) ? $escolhido : max(1, $padrao);
    }
}

if (! function_exists('listagemPorPaginaNaUrl')) {
    /**
     * Só quando o usuário escolheu o tamanho na URL: mantém por_pagina nos links.
     *
     * @param mixed $entrada $this->input->get()
     *
     * @return array<string, string>
     */
    function listagemPorPaginaNaUrl($entrada): array
    {
        $escolhido = is_array($entrada) ? (int) ($entrada['por_pagina'] ?? 0) : 0;

        return in_array($escolhido, [10, 25, 50, 100], true) ? ['por_pagina' => (string) $escolhido] : [];
    }
}
