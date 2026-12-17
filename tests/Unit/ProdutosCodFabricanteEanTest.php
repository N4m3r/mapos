<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once APPPATH . 'helpers/produtos_helper.php';

/**
 * Código do fabricante e EAN no produto e na OS: dados do formulário, validação
 * do EAN (dígito verificador GS1) e as colunas nas telas e impressões da OS.
 */
final class ProdutosCodFabricanteEanTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function eans(): array
    {
        return [
            'EAN-13 válido' => ['7891910000197', true],
            'EAN-13 válido (outro)' => ['4006381333931', true],
            'EAN-8 válido' => ['96385074', true],
            'EAN-12 (UPC-A) válido' => ['123456789012', true],
            'GTIN-14 válido' => ['07891910000197', true],
            'dígito verificador errado' => ['7891910000198', false],
            'tamanho inválido (10 dígitos)' => ['7891910001', false],
            'com letras' => ['78919100001A7', false],
            'vazio' => ['', false],
        ];
    }

    #[DataProvider('eans')]
    public function testValidaOEanPeloDigitoVerificador(string $ean, bool $esperado): void
    {
        $this->assertSame($esperado, produtoEanValido($ean));
    }

    public function testFormularioGravaCodigoDoFabricanteEEanSoComDigitos(): void
    {
        $dados = produtoDadosDoFormulario([
            'descricao' => 'Switch', 'unidade' => 'UN', 'cod_fabricante' => '  DS-3E0505P-E/M  ', 'ean' => '789.191.000-0197', 'ncm' => '8517.62.77',
        ], '10.00', '15.00');

        $this->assertSame('DS-3E0505P-E/M', $dados['cod_fabricante']);
        $this->assertSame('7891910000197', $dados['ean']);
        $this->assertSame('85176277', $dados['ncm']);
    }

    public function testCodigoDoFabricanteTemNoMaximo60Caracteres(): void
    {
        $dados = produtoDadosDoFormulario(['cod_fabricante' => str_repeat('A', 100)], '1', '1');

        $this->assertSame(60, mb_strlen($dados['cod_fabricante']));
    }

    public function testCamposVaziosGravamVazioENaoInventamDados(): void
    {
        $dados = produtoDadosDoFormulario([], '1', '1');

        $this->assertSame('', $dados['cod_fabricante']);
        $this->assertSame('', $dados['ean']);
    }

    public function testControllerRecusaEanInvalidoAntesDeGravar(): void
    {
        $fonte = (string) file_get_contents(APPPATH . 'controllers/Produtos.php');
        $guarda = strpos($fonte, 'produtoEanValido($ean)');
        $this->assertNotFalse($guarda);
        $this->assertLessThan(strpos($fonte, '$dados = produtoDadosDoFormulario('), $guarda);
        $this->assertStringContainsString("\$erros['ean']", $fonte);
        $this->assertStringContainsString("'cod_fabricante', 'ean', 'ncm'", $fonte, 'a tela deve devolver os valores digitados');
    }

    public function testMigrationsSaoIdempotentesEsoPreenchemCamposVazios(): void
    {
        $pasta = APPPATH . 'database/migrations/';
        $coluna = (string) file_get_contents($pasta . '20261216000000_add_produtos_cod_fabricante_ean.php');
        $this->assertStringContainsString("! \$this->db->field_exists('cod_fabricante', 'produtos')", $coluna);
        $this->assertStringContainsString("! \$this->db->field_exists('ean', 'produtos')", $coluna);

        foreach (glob($pasta . '2026121601*.php') + glob($pasta . '2026121602*.php') + glob($pasta . '2026121603*.php') as $arquivo) {
            $this->assertMatchesRegularExpression('/IS NULL|= \'\'|empty|trim\(/', (string) file_get_contents($arquivo), basename($arquivo) . ' deve só preencher campo vazio');
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function telasDaOs(): array
    {
        return [
            'impressão A4' => ['os/imprimirOs'],
            'impressão térmica' => ['os/imprimirOsTermica'],
        ];
    }

    #[DataProvider('telasDaOs')]
    public function testImpressoesDaOsTemAsTresColunasNasDuasVias(string $view): void
    {
        // A impressão A4 desenha as duas vias com o mesmo partial (os/partes/impressao-via).
        $partilhada = $view === 'os/imprimirOs';
        $fonte = (string) file_get_contents(APPPATH . 'views/' . ($partilhada ? 'os/partes/impressao-via' : $view) . '.php');
        $vezes = $partilhada ? 1 : 2;
        if ($partilhada) {
            $this->assertSame(2, substr_count((string) file_get_contents(APPPATH . "views/{$view}.php"), "view('os/partes/impressao-via'"), 'as duas vias usam o partial');
        }

        $this->assertSame($vezes, substr_count($fonte, '->cod_fabricante'), 'as duas vias mostram o código do fabricante');
        $this->assertSame($vezes, substr_count($fonte, '->ncm'));
        $this->assertSame($vezes, substr_count($fonte, '->ean'));
        $this->assertSame($vezes, substr_count($fonte, 'colspan="6"'), 'o total ocupa as colunas novas');
        $this->assertDoesNotMatchRegularExpression('/echo [^;]*\$p->(cod_fabricante|ncm|ean)(?! \?\? )/', $fonte, 'valor sem escape ou sem fallback');
    }

    public function testTelaDaOsEAFichaDoProdutoMostramOsCampos(): void
    {
        $os = (string) file_get_contents(APPPATH . 'views/os/partes/produtos.php');
        foreach (['Cód. fab.', 'NCM', 'EAN'] as $rotulo) {
            $this->assertStringContainsString("'label' => '{$rotulo}'", $os);
        }

        $ficha = (string) file_get_contents(APPPATH . 'views/produtos/visualizar.php');
        $this->assertStringContainsString("'Código do fabricante'", $ficha);
        $this->assertStringContainsString("'EAN / GTIN'", $ficha);

        $form = (string) file_get_contents(APPPATH . 'views/produtos/formulario.php');
        $this->assertStringContainsString("campo('cod_fabricante'", $form);
        $this->assertStringContainsString("campo('ean'", $form);
    }
}
