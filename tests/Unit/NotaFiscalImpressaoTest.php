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

    private function danfse(string $descricao, string $tpAmb = '1'): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?><NFSe xmlns="http://www.sped.fazenda.gov.br/nfse">'
            . '<infNFSe Id="NFS123"><nNFSe>7</nNFSe><cStat>100</cStat><emit><CNPJ>11222333000144</CNPJ><xNome>Empresa</xNome></emit>'
            . '<valores><vISSQN>5.00</vISSQN><vLiq>95.00</vLiq></valores><DPS><infDPS><tpAmb>' . $tpAmb . '</tpAmb><dCompet>2026-12-14</dCompet>'
            . '<toma><CNPJ>99888777000166</CNPJ><xNome>Cliente Teste</xNome><end><endNac><cMun>1302603</cMun><CEP>69000000</CEP></endNac><xLgr>Rua B</xLgr></end></toma>'
            . '<serv><cServ><cTribNac>010701</cTribNac><xDescServ>' . $descricao . '</xDescServ></cServ></serv>'
            . '<valores><vServPrest><vServ>100.00</vServ></vServPrest><trib><totTrib><pTotTribSN>5.00</pTotTribSN></totTrib></trib></valores>'
            . '</infDPS></DPS></infNFSe></NFSe>';

        return $this->renderizar('danfse_print', ['d' => danfse_oficial($xml)]);
    }

    public function testDanfseSegueOsBlocosDoModeloOficial(): void
    {
        $html = $this->danfse('Serviço');

        $posicao = 0;
        foreach (['DANFSe v2.1', 'CHAVE DE ACESSO DA NFS-e', 'PRESTADOR / FORNECEDOR', 'TOMADOR / ADQUIRENTE', 'DESTINATÁRIO DA OPERAÇÃO', 'INTERMEDIÁRIO DA OPERAÇÃO', 'SERVIÇO PRESTADO', 'TRIBUTAÇÃO MUNICIPAL (ISSQN)', 'TRIBUTAÇÃO FEDERAL', 'TRIBUTAÇÃO IBS / CBS', 'VALOR TOTAL DA NFS-e', 'INFORMAÇÕES COMPLEMENTARES', 'DATA CIENTIFICAÇÃO'] as $bloco) {
            $nova = strpos($html, $bloco, $posicao);
            $this->assertNotFalse($nova, $bloco);
            $posicao = $nova;
        }
        $this->assertStringContainsString('data:image/svg+xml;base64,', $html);
        $this->assertStringContainsString('99.888.777/0001-66', $html);
        $this->assertStringContainsString('Manaus / AM', $html);
        $this->assertStringContainsString('01.07.01', $html);
        $this->assertStringContainsString('R$ 95,00', $html);
        $this->assertStringContainsString('Simples Nacional: 5,00%', $html);
        $this->assertStringNotContainsString('SEM VALIDADE JURÍDICA', $html);
    }

    public function testDanfseQuebraOsItensDaDiscriminacaoEAvisaHomologacao(): void
    {
        $html = $this->danfse('PROJETO - LOJA 2 (10 h): - Levantamento: 2 h - Testes: 8 h Total: 10 h', '2');

        $this->assertStringContainsString("PROJETO - LOJA 2 (10 h):\n- Levantamento: 2 h\n- Testes: 8 h\nTotal: 10 h", $html);
        $this->assertStringContainsString('SEM VALIDADE JURÍDICA', $html);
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
