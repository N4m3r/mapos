<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * A versão aparece em vários lugares e o workflow de release exige que a tag
 * seja igual ao app_version: este teste impede que fiquem diferentes.
 */
final class VersaoDoProjetoTest extends TestCase
{
    private function versao(): string
    {
        // Lê o arquivo em vez de incluí-lo: o config.php do CI3 depende do framework carregado.
        preg_match("/\\\$config\\['app_version'\\]\\s*=\\s*'([^']*)';/", (string) file_get_contents(APPPATH . 'config/config.php'), $m);

        return (string) ($m[1] ?? '');
    }

    private function raiz(string $arquivo): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/' . $arquivo);
    }

    public function testVersaoEUmNumeroSemver(): void
    {
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', $this->versao());
    }

    public function testReadmeMostraAVersaoDoApp(): void
    {
        $this->assertStringContainsString('badge/version-' . $this->versao() . '-blue', $this->raiz('README.md'));
    }

    public function testChangelogTemAEntradaDaVersaoLogoDepoisDoUnreleased(): void
    {
        $changelog = $this->raiz('CHANGELOG.md');
        $versao = preg_quote($this->versao(), '/');

        $this->assertMatchesRegularExpression('/## \[Unreleased\]\s+## \[' . $versao . '\] - \d{4}-\d{2}-\d{2}/', $changelog);
    }

    public function testInstaladorDoWindowsCitaAVersao(): void
    {
        $this->assertStringContainsString('Publicado na versao ' . $this->versao() . ' do MapOS', $this->raiz('install.bat'));
    }

    public function testWorkflowDeReleaseCompararATagComOAppVersion(): void
    {
        $workflow = $this->raiz('.github/workflows/release-assets.yml');

        $this->assertStringContainsString('app_version', $workflow);
        $this->assertStringContainsString('${TAG#v}', $workflow);
    }
}
