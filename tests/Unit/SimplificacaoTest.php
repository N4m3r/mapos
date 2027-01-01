<?php

/**
 * Perfis prontos, barra do celular e página única de relatórios.
 */
final class SimplificacaoTest extends MaposTestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once APPPATH . 'helpers/layout_helper.php';
        require_once APPPATH . 'helpers/usuarios_helper.php';
    }

    public function testModelosSoUsamPermissoesQueOFormularioGrava(): void
    {
        foreach (permissoesModelos() as $chave => $modelo) {
            $this->assertSame([], array_diff($modelo['chaves'], permissoesCodigos()), $chave);
        }
    }

    public function testTecnicoNaoVeOPainelEDonoNaoFicaRestrito(): void
    {
        $this->assertNotContains('vOs', permissoesModelos()['tecnico']['chaves']);
        $this->assertNotContains('vTecnicoOS', permissoesModelos()['dono']['chaves']);
        $this->assertNotContains('cPermissao', permissoesModelos()['atendente']['chaves']);
    }

    public function testBarraDoCelularSoLevaOQueOMenuLiberou(): void
    {
        $inicio = layoutMenuVisivel(layoutMenu(), static fn ($c) => $c === 'Mapos', 'Mapos', 'index');

        $this->assertSame(['Início'], array_column(layoutBarraCelular($inicio, false), 'label'));

        $tudo = layoutMenuVisivel(layoutMenu(), static fn () => true, 'Os', 'index');

        $this->assertSame(['Início', 'OS', 'Agenda', 'Nova OS'], array_column(layoutBarraCelular($tudo, true), 'label'));
    }

    public function testRelatoriosViramUmLinkSoComOsItensLiberados(): void
    {
        $menu = layoutMenuVisivel(layoutMenu(), static fn ($c, $m) => $c === 'Relatorios' && $m === 'sku', 'Relatorios', 'index');
        $relatorios = array_values(array_filter($menu, static fn ($i) => ($i['pagina'] ?? null) === 'relatorios'));

        $this->assertCount(1, $relatorios);
        $this->assertSame(['SKU'], array_column($relatorios[0]['itens'], 'label'));
    }
}
