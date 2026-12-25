<?php

use PHPUnit\Framework\TestCase;

require_once APPPATH . 'helpers/tributacao_helper.php';
require_once APPPATH . 'helpers/classificacao_fiscal_helper.php';

class Reforma2027Test extends TestCase
{
    private function config(array $extra = []): object
    {
        return (object) ($extra + [
            'reforma_cbs' => 0.9, 'reforma_ibs_uf' => 0.1, 'reforma_ibs_mun' => 0,
            'parametros_anos' => [['ano' => 2027, 'cbs' => '10.4000', 'ibs_uf' => '0.0500', 'ibs_mun' => '0.0500', 'confirmado' => 1]],
        ]);
    }

    public function testAte2026UsaAConfiguracao(): void
    {
        $this->assertSame(['cbs' => 0.9, 'ibs_uf' => 0.1, 'ibs_mun' => 0.0], tributacao_aliquotas_emissao($this->config(), 2026));
    }

    public function testDe2027UsaATabelaDoAno(): void
    {
        $this->assertSame(['cbs' => 10.4, 'ibs_uf' => 0.05, 'ibs_mun' => 0.05], tributacao_aliquotas_emissao($this->config(), 2027));
    }

    public function testAnoSemLinhaNaoEmite(): void
    {
        $this->expectExceptionMessage('2028');
        tributacao_aliquotas_emissao($this->config(), 2028);
    }

    public function testAnoNaoConfirmadoNaoEmite(): void
    {
        $this->expectExceptionMessage('2027');
        tributacao_aliquotas_emissao($this->config(['parametros_anos' => [['ano' => 2027, 'cbs' => 0.9, 'confirmado' => 0]]]), 2027);
    }

    public function testRegimeNormalEnviaIbsCbsNaNfseSemReformaAtiva(): void
    {
        $this->assertTrue(fiscal_nfse_envia_ibscbs((object) ['op_simp_nac' => 1, 'reforma_ativa' => 0]));
        $this->assertFalse(fiscal_nfse_envia_ibscbs((object) ['op_simp_nac' => 3, 'reforma_ativa' => 0]));
    }

    public function testAvisaServicoSemCindop(): void
    {
        $config = (object) ['op_simp_nac' => 1];
        $this->assertStringContainsString('cIndOp', (string) fiscal_aviso_nfse_sem_cindop([(object) ['nome' => 'X']], $config));
        $config->reforma_cindop = '100301';
        $this->assertNull(fiscal_aviso_nfse_sem_cindop([(object) ['nome' => 'X']], $config));
    }
}
