<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Ações de Entradas que alteram dados só aceitam POST (com CSRF); GET é negado.
 */
final class EntradasAcoesPostTest extends TestCase
{
    private function fonte(string $arquivo): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/' . $arquivo);
    }

    private function corpo(string $fonte, string $metodo): string
    {
        $this->assertSame(1, preg_match('/function ' . $metodo . '\(.*?\n    \}\n/s', $fonte, $m), $metodo);

        return $m[0];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function acoes(): array
    {
        return ['toggleCredita' => ['toggleCredita'], 'excluir' => ['excluir']];
    }

    #[DataProvider('acoes')]
    public function testGetEhNegadoAntesDeQualquerAlteracao(string $metodo): void
    {
        $corpo = $this->corpo($this->fonte('application/controllers/Entradas.php'), $metodo);

        $guarda = strpos($corpo, "method() !== 'post'");
        $this->assertNotFalse($guarda, "$metodo deve negar o que não for POST");
        foreach (['entradas_model->update', 'entradas_model->delete', 'entradas_model->excluir'] as $escrita) {
            $pos = strpos($corpo, $escrita);
            $this->assertTrue($pos === false || $guarda < $pos, "$metodo escreve antes de checar o método");
        }
        $this->assertStringContainsString('redirect(', substr($corpo, $guarda, 300));
    }

    public function testTelaUsaFormularioPostComCsrfParaAlternarCredito(): void
    {
        $view = $this->fonte('application/views/entradas/gerenciar.php');

        $this->assertMatchesRegularExpression('/toggleCredita[^\n]*method="post"[^\n]*\$token/', $view);
        $this->assertDoesNotMatchRegularExpression("/'href' => site_url\('entradas\/toggleCredita/", $view);
    }
}
