<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Link antigo da 4.x (vendas/visualizarVenda/ID) chega na tela da venda.
 * Resolve a rota como o Router do CI3 (placeholders -> regex, preg_replace).
 */
final class VendasAliasRotaTest extends TestCase
{
    /**
     * @return array<string, string>
     */
    private function rotas(): array
    {
        $route = [];
        include APPPATH . 'config/routes.php';

        return $route;
    }

    private function resolver(string $uri): string
    {
        foreach ($this->rotas() as $chave => $destino) {
            $regex = str_replace([':any', ':num'], ['[^/]+', '[0-9]+'], (string) $chave);
            if (preg_match('#^' . $regex . '$#', $uri, $m)) {
                return strpos((string) $destino, '$') !== false && strpos($regex, '(') !== false
                    ? (string) preg_replace('#^' . $regex . '$#', (string) $destino, $uri)
                    : (string) $destino;
            }
        }

        return $uri;
    }

    public function testLinkAntigoVaiParaATelaDaVenda(): void
    {
        $this->assertSame('vendas/visualizar/123', $this->resolver('vendas/visualizarVenda/123'));
    }

    public function testIdQueNaoEhNumeroNaoCasaComOAlias(): void
    {
        $this->assertSame('vendas/visualizarVenda/abc', $this->resolver('vendas/visualizarVenda/abc'));
        $this->assertSame('vendas/visualizarVenda', $this->resolver('vendas/visualizarVenda'));
    }

    public function testAliasNaoAbreBrechaDePermissao(): void
    {
        // A rota reescrita executa Vendas::visualizar, que o mapa protege com vVenda.
        $mapa = (string) file_get_contents(APPPATH . 'config/permissions_map.php');
        preg_match("/'Vendas' => \\[.*?\\n    \\],/s", $mapa, $vendas);
        $this->assertNotEmpty($vendas);
        $this->assertMatchesRegularExpression("/'visualizar' => 'vVenda'/", $vendas[0]);

        // O método antigo continua inexistente: o alias é só rota.
        $this->assertStringNotContainsString('function visualizarVenda', (string) file_get_contents(APPPATH . 'controllers/Vendas.php'));
    }
}
