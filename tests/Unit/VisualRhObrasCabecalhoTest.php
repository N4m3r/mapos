<?php

/**
 * Telas de RH, projetos, material e formulários no padrão da versão anterior:
 * page-header + botões de cor + ações com tone, sobre os componentes da BASE.
 */
final class VisualRhObrasCabecalhoTest extends MaposTestCase
{
    public function testPageHeaderEscapaTituloEMostraBotoesColoridos(): void
    {
        $html = (string) component('page-header', [
            'icon' => 'users',
            'title' => 'Equipe: <b>X</b>',
            'subtitle' => 'Sub "a"',
            'actions' => [
                component('button', ['label' => 'Novo formulário', 'icon' => 'plus', 'variant' => 'success', 'href' => 'http://x/formularios/adicionar']),
                component('button', ['label' => 'Nova equipe', 'icon' => 'plus', 'variant' => 'success', 'attrs' => ['data-modal-abrir' => 'modal-equipe']]),
            ],
        ]);

        $this->assertStringContainsString('<h1', $html);
        $this->assertStringContainsString('Equipe: &lt;b&gt;X&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>X</b>', $html);
        $this->assertStringContainsString('Sub &quot;a&quot;', $html);
        $this->assertStringContainsString('href="http://x/formularios/adicionar"', $html);
        $this->assertStringContainsString('data-modal-abrir="modal-equipe"', $html);
    }

    public function testAcaoDeLinhaUsaTone(): void
    {
        $html = (string) component('button', ['label' => 'Excluir X', 'icon' => 'trash-2', 'icon_only' => true, 'tone' => 'delete', 'size' => 'sm']);

        $this->assertStringContainsString('Excluir X', $html);
        $this->assertStringContainsString('sprite.svg#trash-2', $html);
    }

    public function testTelasUsamPageHeaderECopiasForamRemovidas(): void
    {
        foreach (['rh/colaboradores', 'rh/folha', 'obras/gerenciar', 'obras/painel', 'obramaterial/receber', 'formularios/gerenciar', 'relatorioprojetos/index'] as $v) {
            $fonte = (string) file_get_contents(APPPATH . 'views/' . $v . '.php');
            $this->assertStringContainsString("component('page-header'", $fonte, $v);
            $this->assertStringNotContainsString('pt-2 pb-8', $fonte, $v);
        }
        $this->assertFileDoesNotExist(APPPATH . 'views/rh/partes/cabecalho.php');
        $this->assertFileDoesNotExist(APPPATH . 'views/rh/partes/botao-cor.php');
    }
}
