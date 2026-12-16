<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Varredura de ações por GET: reenviar e-mail, alternar evento de notificação
 * e gerar/liberar holerite alteram dados e só valem por POST (com CSRF).
 */
final class AcoesSoPostVarreduraTest extends TestCase
{
    private function fonte(string $arquivo): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/' . $arquivo);
    }

    private function corpo(string $arquivo, string $metodo): string
    {
        $this->assertSame(1, preg_match('/function ' . $metodo . '\(.*?\n    \}\n/s', $this->fonte($arquivo), $m), $metodo);

        return $m[0];
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function acoes(): array
    {
        return [
            'reenviarEmail' => ['application/controllers/Mapos.php', 'reenviarEmail', 'email_envios_model'],
            'alternar' => ['application/controllers/Notificacoes.php', 'alternar', 'notification_triggers_model->update'],
        ];
    }

    #[DataProvider('acoes')]
    public function testGetEhNegadoAntesDeQualquerAlteracao(string $arquivo, string $metodo, string $escrita): void
    {
        $corpo = $this->corpo($arquivo, $metodo);

        $guarda = strpos($corpo, "method() !== 'post'");
        $this->assertNotFalse($guarda, "$metodo deve negar o que não for POST");
        $this->assertStringContainsString('redirect(', substr($corpo, $guarda, 300));
        $this->assertLessThan(strpos($corpo, $escrita), $guarda, "$metodo mexe nos dados antes de checar o método");
    }

    public function testHoleriteSoLiberaPorPostComCsrf(): void
    {
        $corpo = $this->corpo('application/controllers/Rh.php', 'holeritePdf');
        $this->assertStringContainsString("\$this->input->method() === 'post'", $corpo);
        $this->assertStringNotContainsString("input->get('liberar')", $corpo);

        $view = $this->fonte('application/views/rh/holerite.php');
        $this->assertStringNotContainsString('?liberar=1', $view);
        $this->assertMatchesRegularExpression('/<form id="form-gerar-liberar" method="post".*?\$csrf.*?name="liberar" value="1"/s', $view);
    }

    public function testTelasUsamFormularioPost(): void
    {
        $this->assertMatchesRegularExpression('/<form method="post"[^>]*notificacoes\/alternar/', $this->fonte('application/views/notificacoes/_eventos.php'));
        $this->assertMatchesRegularExpression('/<form method="post"[^>]*mapos\/reenviarEmail/', $this->fonte('application/views/notificacoes/_historico.php'));
    }
}
