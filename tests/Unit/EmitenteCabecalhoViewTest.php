<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once APPPATH . 'helpers/escape_helper.php';
require_once APPPATH . 'helpers/emitente_helper.php';

/**
 * Cabeçalho da empresa nas impressões (comum/_emitente_cabecalho): renderiza o
 * partial de verdade e confere que as impressões de OS e venda o usam.
 */
final class EmitenteCabecalhoViewTest extends TestCase
{
    private function renderizar(array $dados): string
    {
        $contexto = new class() {
            public object $load;

            public function __construct()
            {
                $this->load = new class() {
                    public function helper($nome)
                    {
                    }
                };
            }
        };

        $renderizar = function (array $dados): string {
            extract($dados);
            ob_start();
            include APPPATH . 'views/comum/_emitente_cabecalho.php';

            return (string) ob_get_clean();
        };

        return $renderizar->call($contexto, $dados);
    }

    private function emitente(array $extra = []): object
    {
        return (object) ($extra + [
            'nome' => 'Empresa <b>X</b> Ltda', 'nome_fantasia' => 'Loja X', 'cnpj' => '11.222.333/0001-44', 'ie' => '123456',
            'inscricao_municipal' => '789', 'rua' => 'Rua A', 'numero' => '10', 'bairro' => 'Centro', 'cidade' => 'Manaus', 'uf' => 'AM',
            'cep' => '69000-000', 'telefone' => '(92) 3333-4444', 'email' => 'x@x.com', 'url_logo' => '',
        ]);
    }

    public function testMostraNomeFantasiaDocumentosEQuemAtendeEscapando(): void
    {
        $html = $this->renderizar(['emitente' => $this->emitente(), 'quem' => 'Ana <script>', 'rotulo_quem' => 'Vendedor']);

        $this->assertStringContainsString('Loja X', $html);
        $this->assertStringContainsString('CNPJ: 11.222.333/0001-44', $html);
        $this->assertStringContainsString('IE: 123456', $html);
        $this->assertStringContainsString('IM: 789', $html);
        $this->assertStringContainsString('Vendedor: <b>Ana &lt;script&gt;</b>', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('Empresa <b>X</b>', $html);
    }

    public function testCnpjMascaradoContinuaOmitidoESemQuemNaoMostraResponsavel(): void
    {
        $html = $this->renderizar(['emitente' => $this->emitente(['cnpj' => '00.000.000/0000-00'])]);

        $this->assertStringNotContainsString('CNPJ:', $html);
        $this->assertStringNotContainsString('Responsável:', $html);
    }

    public function testSemEmitenteAvisaParaConfigurar(): void
    {
        $this->assertStringContainsString('Você precisa configurar os dados do emitente', $this->renderizar(['emitente' => null]));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function impressoes(): array
    {
        return array_combine(
            ['os', 'conecte os', 'venda', 'orcamento', 'conecte venda'],
            array_map(static fn (string $v): array => [$v], ['os/imprimirOs', 'conecte/imprimirOs', 'vendas/imprimirVenda', 'vendas/imprimirVendaOrcamento', 'conecte/imprimirVenda'])
        );
    }

    #[DataProvider('impressoes')]
    public function testImpressoesUsamOCabecalhoComum(string $view): void
    {
        $fonte = (string) file_get_contents(APPPATH . "views/{$view}.php");

        $this->assertStringContainsString("load->view('comum/_emitente_cabecalho'", $fonte);
        $this->assertStringNotContainsString('Você precisa configurar os dados do emitente', $fonte);
    }

    public function testPortalDoClienteMostraALogoDoEmitenteComMarcaDeReserva(): void
    {
        $fonte = (string) file_get_contents(APPPATH . 'views/conecte/template.php');

        $this->assertStringContainsString('emitente_logo_url()', $fonte);
        $this->assertMatchesRegularExpression('/\$logoEmitente !== null.*?<img src="<\?= e\(\$logoEmitente\) \?>".*?\} else \{.*?icon\(\'wrench\'/s', $fonte);
    }
}
