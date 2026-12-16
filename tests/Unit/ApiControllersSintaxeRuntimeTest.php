<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Erros que o `php -l` não pega mas que derrubam a requisição em tempo de
 * execução, vistos nos controllers da API: constante inexistente de
 * REST_Controller (HTTP_INTERNAL_ERROR) e model chamado sem `$this->`
 * (`Obra_pontos_model->precisaTeste`).
 */
final class ApiControllersSintaxeRuntimeTest extends TestCase
{
    private const RAIZ = __DIR__ . '/../../application/';

    /**
     * @return list<string>
     */
    private function controllersDaApi(): array
    {
        $arquivos = glob(self::RAIZ . 'controllers/api/v1/*.php') ?: [];
        $this->assertNotEmpty($arquivos);

        return $arquivos;
    }

    public function testConstantesDeRestControllerExistem(): void
    {
        $fonte = (string) file_get_contents(self::RAIZ . 'libraries/REST_Controller.php');
        preg_match_all('/^\s*(?:public\s+)?const\s+(\w+)\s*=/m', $fonte, $m);
        $definidas = array_flip($m[1]);
        $this->assertArrayHasKey('HTTP_INTERNAL_SERVER_ERROR', $definidas);

        foreach ($this->controllersDaApi() as $arquivo) {
            preg_match_all('/REST_Controller::(HTTP_\w+)/', (string) file_get_contents($arquivo), $usos);
            foreach (array_unique($usos[1]) as $constante) {
                $this->assertArrayHasKey($constante, $definidas, basename($arquivo) . ' usa REST_Controller::' . $constante . ', que não existe');
            }
        }
    }

    public function testModelNuncaEhChamadoSemThis(): void
    {
        foreach ($this->controllersDaApi() as $arquivo) {
            // Tira comentários e strings para não acusar texto de documentação.
            $codigo = '';
            foreach (token_get_all((string) file_get_contents($arquivo)) as $t) {
                if (is_array($t) && in_array($t[0], [T_COMMENT, T_DOC_COMMENT, T_CONSTANT_ENCAPSED_STRING], true)) {
                    continue;
                }
                $codigo .= is_array($t) ? $t[1] : $t;
            }
            $this->assertDoesNotMatchRegularExpression(
                '/(?<![\$>\w])[A-Z][A-Za-z0-9_]*_model\s*->/',
                $codigo,
                basename($arquivo) . ' chama um model sem $this-> (erro fatal em tempo de execução)'
            );
        }
    }

    public function testDetalheDoPontoUsaOModelCarregado(): void
    {
        $fonte = (string) file_get_contents(self::RAIZ . 'controllers/api/v1/TecnicoProjetoController.php');

        $this->assertStringContainsString("load->model('obra_pontos_model')", $fonte);
        $this->assertStringContainsString("'exigeTeste' => \$this->obra_pontos_model->precisaTeste(\$ponto, 'testado')", $fonte);
    }

    public function testFalhaAoGerarPdfResponde500ComConstanteValida(): void
    {
        $fonte = (string) file_get_contents(self::RAIZ . 'controllers/api/v1/RelatorioPdfController.php');

        $this->assertMatchesRegularExpression(
            "/Não foi possível gerar o PDF\.'\], REST_Controller::HTTP_INTERNAL_SERVER_ERROR\)/",
            $fonte
        );
        $this->assertStringNotContainsString('HTTP_INTERNAL_ERROR)', $fonte);
    }
}
