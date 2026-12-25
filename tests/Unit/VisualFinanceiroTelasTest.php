<?php

/**
 * Telas de vendas e financeiro refeitas no visual da versão anterior:
 * page-header com botões de cor e cartão no padrão do card.
 */
final class VisualFinanceiroTelasTest extends MaposTestCase
{
    private function renderizar(string $view, array $variaveis): string
    {
        $carregador = new class($variaveis) {
            public object $security;

            public function __construct(private array $variaveis)
            {
                $this->security = new class() {
                    public function get_csrf_token_name()
                    {
                        return 'MAPOS_TOKEN';
                    }

                    public function get_csrf_hash()
                    {
                        return 'hash-csrf';
                    }
                };
            }

            public function renderizar(string $arquivo): string
            {
                return (function () use ($arquivo) {
                    extract($this->variaveis);
                    ob_start();

                    try {
                        include $arquivo;
                    } catch (Throwable $erro) {
                        ob_end_clean();

                        throw $erro;
                    }

                    return (string) ob_get_clean();
                })();
            }
        };

        return $carregador->renderizar(APPPATH . 'views/' . $view . '.php');
    }

    public function testAbrirCaixaUsaPageHeaderEBotoesDeCor(): void
    {
        $html = $this->renderizar('pdv/abrir_caixa', []);

        $this->assertStringContainsString('<h1', $html);
        $this->assertStringContainsString('PDV: abrir caixa', $html);
        $this->assertStringContainsString('name="MAPOS_TOKEN" value="hash-csrf"', $html);
        $this->assertStringContainsString('Abrir caixa', $html);
        $this->assertStringNotContainsString('! ', $html, 'sem classes importantes soltas nas views');
    }
}
