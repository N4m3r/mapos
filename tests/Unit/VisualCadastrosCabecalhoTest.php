<?php

/**
 * Cabeçalho de página (component page-header) e barra da tabela (por_pagina) das
 * telas de cadastros, sistema e painel.
 */
final class VisualCadastrosCabecalhoTest extends MaposTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        require_once APPPATH . 'helpers/cadastros_tabela_helper.php';
    }

    public function testPageHeaderEscapaTituloESubtituloEMostraBotoesDeCor(): void
    {
        $html = (string) component('page-header', [
            'icon' => 'user',
            'title' => 'Clientes <script>',
            'subtitle' => 'Cadastros <b>ativos</b>',
            'actions' => [
                component('button', ['label' => 'Cliente / Fornecedor', 'icon' => 'plus', 'variant' => 'success', 'href' => 'http://mapos.test/clientes/adicionar']),
                component('button', ['label' => 'Gerar Etiquetas', 'icon' => 'barcode', 'variant' => 'orange', 'attrs' => ['data-modal-abrir' => 'etiquetas']]),
            ],
        ]);

        $this->assertStringContainsString('<h1', $html);
        $this->assertStringContainsString('Clientes &lt;script&gt;', $html);
        $this->assertStringContainsString('Cadastros &lt;b&gt;ativos&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('data-modal-abrir="etiquetas"', $html);
        $this->assertSame(1, substr_count($html, '<a '));
        $this->assertSame(1, substr_count($html, '<button'));
    }

    public function testRegistrosPorPaginaAceitaSoOsValoresDaBarra(): void
    {
        $this->assertSame(25, listagemPorPagina(['por_pagina' => '25'], 10));
        $this->assertSame(100, listagemPorPagina(['por_pagina' => '100'], 10));
        $this->assertSame(10, listagemPorPagina(['por_pagina' => '9999'], 10), 'valor fora da lista cai no padrão');
        $this->assertSame(15, listagemPorPagina([], 15));
        $this->assertSame(1, listagemPorPagina(['por_pagina' => '-5'], 0), 'nunca menos que 1');
        $this->assertSame(['por_pagina' => '50'], listagemPorPaginaNaUrl(['por_pagina' => '50']));
        $this->assertSame([], listagemPorPaginaNaUrl(['por_pagina' => 'abc']));
        $this->assertSame([], listagemPorPaginaNaUrl(null));
    }

    public function testBarraDaTabelaMostraRegistrosEPesquisaRapida(): void
    {
        $html = (string) component('data-table', [
            'columns' => ['nome' => 'Nome'],
            'rows' => [['nome' => 'Ana']],
            'toolbar' => ['action' => 'http://mapos.test/clientes', 'per_page' => 25, 'search_name' => 'pesquisa', 'search' => 'an"a', 'hidden' => ['tipo' => 'cliente']],
        ]);

        $this->assertStringContainsString('name="por_pagina"', $html);
        $this->assertStringContainsString('<option value="25" selected>', $html);
        $this->assertStringContainsString('name="tipo" value="cliente"', $html);
        $this->assertStringContainsString('an&quot;a', $html);
    }
}
