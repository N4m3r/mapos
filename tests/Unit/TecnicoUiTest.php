<?php

use PHPUnit\Framework\TestCase;

if (! defined('BASEPATH')) {
    define('BASEPATH', __DIR__);
}
require_once APPPATH . 'helpers/tecnico_inicio_helper.php';
require_once APPPATH . 'helpers/tecnico_ui_helper.php';

/**
 * Peças da Área do Técnico na UI v5: helper de interface e mapeamentos que as
 * views usam (ícone por tipo de ponto, pill por classe de visita), executados
 * com valores maliciosos e com os componentes que as telas montam.
 */
final class TecnicoUiTest extends TestCase
{
    private function icones(): array
    {
        return json_decode((string) file_get_contents(MAPOS_ROOT . '/assets/src/icones.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testIconeDeCadaTipoDePontoExisteNoSprite(): void
    {
        $tipos = ['camera', 'ponto_rede', 'leitor_acesso', 'fechadura', 'botoeira', 'sensor', 'interfone', 'ap_wifi', 'rack', 'switch', 'nvr', 'outro', 'desconhecido'];
        foreach ($tipos as $tipo) {
            $this->assertContains(tecnicoIconeTipo($tipo), $this->icones(), $tipo);
        }
    }

    public function testPillDaClasseCobreOsRotulosDaVisita(): void
    {
        foreach (['agendada', 'andamento', 'concluida', 'nao-feita', 'atrasada', 'qualquer'] as $classe) {
            [$variante, $icone] = TecnicoInicio::pillDaClasse($classe);
            $this->assertContains($variante, ['success', 'warning', 'danger', 'info', 'progress', 'neutral'], $classe);
            $this->assertContains($icone, $this->icones(), $classe);
        }
        $this->assertSame(['danger', 'circle-alert'], TecnicoInicio::pillDaClasse('nao-feita'));
        $this->assertSame(['info', 'calendar'], TecnicoInicio::pillDaClasse('outra'));
    }

    public function testCamposOcultosEscapamNomeEValorEIncluemOCsrf(): void
    {
        $GLOBALS['CI'] = (object) ['security' => new class() {
            public function get_csrf_token_name()
            {
                return 'csrf_t';
            }

            public function get_csrf_hash()
            {
                return 'hash"><b>';
            }
        }];

        $html = (string) tecnicoCamposOcultos(['obra_id' => 7, 'x"><script>' => '<img onerror=1>']);

        $this->assertStringContainsString('name="csrf_t"', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('name="obra_id" value="7"', $html);
    }

    public function testBlocoDeFotoEscapaORotuloELigaAoFotoCompacta(): void
    {
        $html = (string) tecnicoBlocoFoto('<script>x</script>', true, 'foto"1');

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('data-foto-compacta', $html);
        $this->assertStringContainsString('data-foto-nome="fotos_etiqueta[]"', $html);
        $this->assertStringContainsString('capture="environment"', $html);
        $this->assertStringContainsString('id="foto&quot;1"', $html);
        $this->assertStringContainsString('data-foto-preview', $html);
    }

    public function testComponentesUsadosNasTelasAceitamOsPropsEEscapam(): void
    {
        $mal = '<script>alert(1)</script>';

        $vazio = (string) component('empty-state', ['title' => $mal, 'icon' => 'inbox']);
        $this->assertStringNotContainsString('<script>', $vazio);

        $botao = (string) component('button', ['label' => $mal, 'icon' => 'plus', 'variant' => 'outline', 'href' => '/x', 'class' => 'min-h-12', 'attrs' => ['data-modal-abrir' => 'm', 'data-valor-os' => $mal]]);
        $this->assertStringNotContainsString('<script>', $botao);

        $selo = (string) component('pill-status', ['label' => $mal, 'variant' => 'danger']);
        $this->assertStringNotContainsString('<script>', $selo);

        $check = (string) component('checkbox', ['name' => 'teste_itens[a]', 'label' => $mal, 'value' => '1', 'required' => true, 'class' => 'min-h-10']);
        $this->assertStringNotContainsString('<script>', $check);

        $modal = (string) component('modal-confirm', ['id' => 'x', 'title' => $mal, 'message' => ['a ', new HtmlSeguro('<b data-modal-valor="os"></b>')], 'confirm_attrs' => ['type' => 'button', 'data-central-reabrir' => '']]);
        $this->assertStringNotContainsString('<script>', $modal);
        $this->assertStringContainsString('data-modal-valor="os"', $modal);
    }
}
