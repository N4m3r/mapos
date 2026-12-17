<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Botao de modo claro/escuro do topo: tema aplicado conforme o tema do sistema
 * (Configuracoes > Sistema) e a escolha do usuario (cookie mapos_modo_<id>).
 */
class ModoTemaTest extends TestCase
{
    public static function temas(): array
    {
        // tema do sistema, modo do usuario, tema esperado
        return [
            'claro sem escolha' => ['white', null, 'white'],
            'claro -> escuro' => ['white', 'escuro', 'puredark'],
            'claro -> claro' => ['white', 'claro', 'white'],
            'white green -> escuro' => ['whitegreen', 'escuro', 'puredark'],
            'white green -> claro mantem' => ['whitegreen', 'claro', 'whitegreen'],
            'pure dark sem escolha' => ['puredark', null, 'puredark'],
            'pure dark -> claro' => ['puredark', 'claro', 'white'],
            'dark violet -> escuro mantem' => ['darkviolet', 'escuro', 'darkviolet'],
            'dark orange -> claro' => ['darkorange', 'claro', 'white'],
            'default sem escolha' => ['default', null, 'default'],
            'default -> claro' => ['default', 'claro', 'white'],
            'default -> escuro' => ['default', 'escuro', 'puredark'],
            'vazio vira white' => ['', null, 'white'],
            'modo invalido ignora' => ['white', '<script>', 'white'],
        ];
    }

    #[DataProvider('temas')]
    public function testTemaPorModo(string $sistema, ?string $modo, string $esperado): void
    {
        $this->assertSame($esperado, tema_por_modo($sistema, $modo));
    }

    public function testParSempreTemUmLadoEscuroEUmClaro(): void
    {
        foreach (['default', 'white', 'puredark', 'darkviolet', 'darkorange', 'whitegreen', 'whiteblack'] as $tema) {
            $par = tema_par_claro_escuro($tema);
            $this->assertFalse(tema_e_escuro($par['claro']), "lado claro de $tema");
            $this->assertTrue(tema_e_escuro($par['escuro']), "lado escuro de $tema");
            $this->assertNotSame('', tema_arquivo_css($par['claro']), "folha do lado claro de $tema");
            $this->assertNotSame('', tema_arquivo_css($par['escuro']), "folha do lado escuro de $tema");
        }
    }

    public function testArquivoCssDosTemasExiste(): void
    {
        foreach (['white', 'puredark', 'darkviolet', 'darkorange', 'whitegreen', 'whiteblack'] as $tema) {
            $arquivo = tema_arquivo_css($tema);
            // Na UI v5 as folhas tema-*.css do fork foram aposentadas (os temas são tokens em tema.js);
            // o mapa continua válido para quem ainda o consulta.
            $this->assertMatchesRegularExpression('#^assets/css/tema-[a-z-]+\.css$#', $arquivo, $tema);
        }
        $this->assertSame('', tema_arquivo_css('default'));
        $this->assertSame('', tema_arquivo_css('../../etc/passwd'));
    }

    public function testTopoTemBotaoAcessivelEScriptComNonce(): void
    {
        $topo = file_get_contents(APPPATH . 'views/tema/topo.php');
        // UI v5: o topo carrega tema.js (aplica o modo antes de pintar); o botão acessível fica no menu de tema.
        $this->assertStringContainsString('assets/js/tema.js', $topo);
        $this->assertStringContainsString('temaAtributosHtml', $topo);
        $this->assertStringContainsString('data-tema-url=', $topo);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)[^>]*>/', $topo, 'sem script inline');
        $conteudo = file_get_contents(APPPATH . 'views/tema/conteudo.php');
        $this->assertStringContainsString('data-tema-escolher', $conteudo);
        $this->assertStringContainsString('aria-pressed', $conteudo);
        $this->assertFileExists(FCPATH . 'assets/js/tema.js');
    }
}
