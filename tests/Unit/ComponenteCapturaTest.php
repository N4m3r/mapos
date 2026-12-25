<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once APPPATH . 'helpers/componente_helper.php';
require_once APPPATH . 'helpers/escape_helper.php';

/**
 * Captura de markup de view como slot de componente: o texto dinâmico dentro
 * da captura continua escapado pela própria view, e erro no meio não deixa o
 * buffer de saída aberto.
 */
final class ComponenteCapturaTest extends TestCase
{
    public function testCapturaDevolveHtmlSeguroComOMarkupDaView(): void
    {
        $nome = '<script>x</script>';

        componenteCapturaInicio();
        echo '<b>' . e($nome) . '</b>';
        $slot = componenteCapturaFim();

        $this->assertInstanceOf(\HtmlSeguro::class, $slot);
        $this->assertSame('<b>&lt;script&gt;x&lt;/script&gt;</b>', (string) $slot);
    }

    public function testCapturaNaoVazaParaASaidaDeQuemChama(): void
    {
        $antes = ob_get_level();

        componenteCapturaInicio();
        echo 'dentro';
        componenteCapturaFim();

        $this->assertSame($antes, ob_get_level());
    }

    public function testViewDoProjetoVirasSlot(): void
    {
        $anterior = $GLOBALS['CI'] ?? null;
        $GLOBALS['CI'] = new class() {
            public object $load;

            public function __construct()
            {
                $this->load = new class() {
                    public function view(string $view, array $dados, bool $retornar)
                    {
                        return $retornar ? '<i>' . $view . '</i>' : null;
                    }
                };
            }
        };

        $this->assertSame('<i>os/partes/x</i>', (string) componenteView('os/partes/x'));
        $GLOBALS['CI'] = $anterior;
    }
}
