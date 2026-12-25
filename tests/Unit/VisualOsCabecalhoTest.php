<?php

/**
 * Estrutura visual da frente de OS: botões coloridos, cabeçalho de página e
 * totais do documento, como na versão anterior (sem markup solto nas views).
 */
final class VisualOsCabecalhoTest extends MaposTestCase
{
    /** Renderiza uma view parcial; $this->load->view() dentro dela carrega outras partes. */
    private function renderizar(string $parcial, array $variaveis): string
    {
        $carregador = new class {
            public function view(string $arquivo, array $vars = [], bool $retornar = false)
            {
                $saida = (function () use ($arquivo, $vars) {
                    extract($vars);
                    ob_start();
                    include APPPATH . 'views/' . $arquivo . '.php';

                    return (string) ob_get_clean();
                })();
                if ($retornar) {
                    return $saida;
                }
                echo $saida;
            }
        };
        $contexto = new class($carregador) {
            public function __construct(public object $load)
            {
            }
        };

        return (function () use ($parcial, $variaveis) {
            extract($variaveis);
            ob_start();

            try {
                include APPPATH . 'views/' . $parcial . '.php';
            } catch (Throwable $erro) {
                ob_end_clean();

                throw $erro;
            }

            return (string) ob_get_clean();
        })->call($contexto);
    }

    public function testAsCopiasLocaisDeBotaoECabecalhoForamApagadas(): void
    {
        $this->assertFileDoesNotExist(APPPATH . 'views/os/partes/botao-cor.php');
        $this->assertFileDoesNotExist(APPPATH . 'views/os/partes/cabecalho.php');
    }

    public function testViewsDaOsUsamPageHeaderVariantesETom(): void
    {
        $lista = (string) file_get_contents(APPPATH . 'views/os/os.php');
        $this->assertStringContainsString("component('page-header'", $lista);
        $this->assertStringContainsString("'toolbar' =>", $lista);
        $this->assertStringContainsString("'tone' => 'view'", $lista);
        $this->assertStringContainsString("'variant' => 'success'", $lista);

        foreach (['atribuir_tecnico', 'formulario'] as $tela) {
            $this->assertStringContainsString("component('page-header'", (string) file_get_contents(APPPATH . 'views/os/' . $tela . '.php'), $tela);
        }
    }

    public function testBotoesColoridosEPageHeaderDoComponenteOficial(): void
    {
        $html = $this->renderizar('components/page-header', [
            'title' => 'Ordens de Serviço',
            'icon' => 'file-text',
            'subtitle' => '3 ordens <i>de serviço</i>',
            'badge' => null,
            'actions' => [component('button', ['label' => 'Nova OS', 'icon' => 'plus', 'variant' => 'success', 'href' => 'http://mapos.test/os/adicionar'])],
            'id' => null,
            'class' => '',
            'attrs' => [],
        ]);

        $this->assertStringContainsString('<h1', $html);
        $this->assertStringContainsString('&lt;i&gt;de serviço&lt;/i&gt;', $html);
        $this->assertStringContainsString('bg-act-success', $html);
    }

    public function testTotaisDoDocumentoMostramDescontoETotal(): void
    {
        $html = $this->renderizar('os/partes/totais', [
            'pode' => ['valores' => true],
            'totais' => ['produtos' => 690.0, 'servicos' => 320.0, 'bruto' => 1010.0, 'desconto' => 10.0, 'total' => 1000.0, 'tipo' => 'real', 'informado' => 10.0, 'descontoItens' => 0.0],
        ]);

        $this->assertStringContainsString('Desconto', $html);
        $this->assertStringContainsString('TOTAL:', $html);
        $this->assertStringContainsString('1.000,00', $html);
    }

    public function testTotaisNaoAparecemParaQuemNaoVeValores(): void
    {
        $html = $this->renderizar('os/partes/totais', ['pode' => ['valores' => false], 'totais' => []]);

        $this->assertSame('', trim($html));
    }

    public function testAndamentoDaOsUsaOStepperComEstadosEDatas(): void
    {
        $html = $this->renderizar('os/partes/timeline', ['timeline' => ['stages' => [
            ['chave' => 'aberta', 'label' => 'Aberta', 'estado' => 'concluida', 'data' => '2026-12-05 00:00:00'],
            ['chave' => 'aceite', 'label' => 'Aceite do cliente', 'estado' => 'atual', 'data' => null],
            ['chave' => 'paga', 'label' => 'Paga', 'estado' => 'pendente', 'data' => null],
        ]]]);

        $this->assertStringContainsString('Aberta', $html);
        $this->assertStringContainsString('05/12/2026', $html);
        $this->assertStringContainsString('em andamento', $html);
        $this->assertStringContainsString('aria-current="step"', $html);
    }

    public function testAbasDaFichaEDoFormularioNaoParecemBotoes(): void
    {
        // Sublinhadas (padrão do component tabs): no topo da OS só as ações são botões.
        foreach (['partes/abas', 'formulario'] as $arquivo) {
            $fonte = (string) file_get_contents(APPPATH . 'views/os/' . $arquivo . '.php');
            $this->assertStringNotContainsString("'variant' => 'pills'", $fonte, $arquivo);
        }
        $this->assertStringContainsString("component('form-section'", (string) file_get_contents(APPPATH . 'views/os/formulario.php'));
        $this->assertStringContainsString("'badge' =>", (string) file_get_contents(APPPATH . 'views/os/formulario.php'));
    }
}
