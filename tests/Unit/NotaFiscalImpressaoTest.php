<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once APPPATH . 'helpers/escape_helper.php';
require_once APPPATH . 'helpers/danfe_helper.php';

/** Impressão (DANFE/DANFSe) das notas a partir do XML salvo. Dados fictícios. */
final class NotaFiscalImpressaoTest extends TestCase
{
    private function renderizar(string $view, array $dados): string
    {
        extract($dados);
        ob_start();
        include APPPATH . 'views/nfe/' . $view . '.php';

        return (string) ob_get_clean();
    }

    private function danfse(string $descricao): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><NFSe xmlns="http://www.sped.fazenda.gov.br/nfse">'
            . '<infNFSe Id="NFS1"><nNFSe>7</nNFSe><DPS><infDPS><toma><CNPJ>11222333000144</CNPJ><xNome>Cliente Teste</xNome></toma>'
            . '<serv><cServ><xDescServ>' . $descricao . '</xDescServ></cServ></serv></infDPS></DPS></infNFSe></NFSe>';
        $nota = (object) ['xml' => $xml, 'numero' => 7, 'ambiente' => 1];
        $emitente = (object) [
            'nome' => 'Empresa', 'cnpj' => '11.222.333/0001-44', 'rua' => 'Rua A', 'numero' => '1', 'bairro' => 'Centro',
            'cidade' => 'Manaus', 'uf' => 'AM', 'cep' => '69000-000', 'telefone' => '1', 'email' => 'a@b.com', 'url_logo' => '',
        ];

        return $this->renderizar('danfse_print', ['d' => danfe_nfse_data($nota), 'emitente' => $emitente]);
    }

    public function testDanfseQuebraOsItensDaDiscriminacaoEmLinhas(): void
    {
        $html = $this->danfse('OS 1 - PROJETO - LOJA 2 HORAS (10 h): - Levantamento: 2 h - Testes finais: 8 h Total: 10 h Obs.: teste');

        $this->assertStringContainsString("OS 1 - PROJETO - LOJA 2 HORAS (10 h):<br />\n- Levantamento: 2 h<br />\n- Testes finais: 8 h<br />\nTotal: 10 h<br />\nObs.: teste", $html);
    }

    public function testDanfseFormataDocumentoEEstilizaOCabecalho(): void
    {
        $html = $this->danfse('Serviço - Manaus');

        $this->assertStringContainsString('Serviço - Manaus', $html);
        $this->assertStringContainsString('11.222.333/0001-44</td>', $html);
        $this->assertMatchesRegularExpression('/header\s*\{[^}]*display:\s*flex/', $html);
    }

    public function testDanfeDesenhaOCodigoDeBarras(): void
    {
        $chave = str_repeat('1', 44);
        $xml = '<?xml version="1.0" encoding="UTF-8"?><NFe xmlns="http://www.portalfiscal.inf.br/nfe"><infNFe Id="NFe' . $chave . '">'
            . '<ide><nNF>1</nNF></ide><emit><xNome>Empresa</xNome></emit></infNFe></NFe>';
        $d = danfe_nfe_data((object) ['xml' => $xml, 'numero' => 1, 'ambiente' => 1]);

        $html = $this->renderizar('danfe_print', ['d' => $d, 'emitente' => (object) ['url_logo' => '']]);

        $this->assertStringContainsString('<svg ', $html);
        $this->assertStringNotContainsString('&lt;svg', $html);
    }

    public function testPortalImprimeNfcePeloDanfeENaoComoNfse(): void
    {
        $fonte = (string) file_get_contents(APPPATH . 'controllers/Mine.php');

        $this->assertStringContainsString("\$nota->tipo === 'nfce'", $fonte);
    }

    public function testModalDeEmissaoPedeOTipoDaNota(): void
    {
        $fonte = (string) file_get_contents(APPPATH . 'views/os/partes/modais-fiscal.php');

        $this->assertStringContainsString("'data-nota' => 'tipo-nfse'", $fonte);
        $this->assertStringContainsString("'data-nota' => 'tipo-nfe'", $fonte);
        $this->assertStringContainsString('data-nota="confirmacao"', $fonte);
    }
}
