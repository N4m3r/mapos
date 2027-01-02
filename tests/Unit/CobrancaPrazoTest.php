<?php

use PHPUnit\Framework\TestCase;

require_once APPPATH . 'helpers/cobranca_helper.php';
require_once APPPATH . 'helpers/danfe_helper.php';
require_once APPPATH . 'helpers/os_helper.php';
require_once APPPATH . 'models/Cobranca_nota_model.php';
require_once APPPATH . 'models/Os_model.php';
require_once APPPATH . 'libraries/Fiscal/NfeService.php';

#[AllowDynamicProperties]
final class CobrancaPrazoTest extends TestCase
{
    private function osModel(object $db): Os_model
    {
        $osModel = (new ReflectionClass(Os_model::class))->newInstanceWithoutConstructor();
        $osModel->db = $db;

        return $osModel;
    }

    public function testTrintaDiasEDuasNotasDeMetade(): void
    {
        $this->assertSame([['cents' => 10000, 'vencimento' => '2027-02-01']], cobranca_plano(10000, 1, '2027-01-02'));

        $this->assertSame(5001, cobranca_parte_cents(10001, 1));
        $this->assertSame(5000, cobranca_parte_cents(10001, 2, 5001));
        // 2ª nota: boleto 60 dias depois da 1ª; se emitida muito tarde, não vence no passado.
        $base = cobranca_base_segunda('2027-01-02 10:00:00', '2027-01-20');
        $this->assertSame('2027-03-03', cobranca_plano(5000, 1, $base)[0]['vencimento']);
        $tarde = cobranca_base_segunda('2027-01-02', '2027-06-01');
        $this->assertSame('2027-06-02', cobranca_plano(5000, 1, $tarde)[0]['vencimento']);

        $nota = (object) ['xml' => '<infCpl>' . cobranca_texto_parte(1) . '</infCpl>'];
        $this->assertSame(1, cobranca_nota_parte($nota));
        $this->assertSame(0, cobranca_nota_parte((object) ['xml' => '<infCpl>x</infCpl>']));
    }

    public function testItensDaMetadeFechamNoCentavo(): void
    {
        $itens = [(object) ['quantidade' => 3, 'preco' => 33.33], (object) ['quantidade' => 1, 'preco' => 0.02]];
        $cheio = 10001;
        $soma = static fn (array $l) => (int) array_sum(array_map(static fn ($i) => round($i->quantidade * $i->preco * 100), $l));

        $primeira = cobranca_escalar_itens($itens, cobranca_parte_cents($cheio, 1));
        $segunda = cobranca_escalar_itens($itens, cobranca_parte_cents($cheio, 2, $soma($primeira)));

        $this->assertSame([5001, 5000], [$soma($primeira), $soma($segunda)]);
        $this->assertSame(33.33, $itens[0]->preco); // original intacto
    }

    public function testProximaParcelaDaNotaSemBoleto(): void
    {
        $db = maposTestDatabase();
        $db->query('CREATE TABLE lancamentos (idLancamentos INTEGER PRIMARY KEY, descricao TEXT, valor REAL, baixado INT, tipo TEXT, observacoes TEXT)');
        foreach ([1, 2] as $i) {
            $db->insert('lancamentos', ['descricao' => 'Fatura de OS Nº: 5', 'valor' => 50, 'baixado' => 0, 'tipo' => 'receita', 'observacoes' => "NFS-e DPS nº 7, parcela {$i}/2, ISS retido 2.50"]);
        }
        $model = new Cobranca_nota_model();
        $model->db = $db;
        $nota = (object) ['os_id' => 5, 'tipo' => 'nfse', 'numero' => 7];

        $this->assertSame(['cents' => 4750, 'iss' => 2.5, 'parcela' => 2, 'de' => 2, 'idLancamentos' => 2], $model->proximaParcela($nota, 1));
        $this->assertNull($model->proximaParcela($nota, 2));
    }

    public function testXmlDaNfeLevaFaturaDuplicatasEBoleto(): void
    {
        $config = (object) ['ambiente' => 2, 'codigo_municipio' => '1302603', 'serie_nfe' => 1, 'cfop_padrao' => '5102',
            'csosn_padrao' => '102', 'op_simp_nac' => 3, 'reforma_ativa' => 0];
        $emit = (object) ['nome' => 'Emit', 'cnpj' => '11222333000181', 'ie' => '123456789', 'rua' => 'Rua A', 'numero' => '1',
            'bairro' => 'Centro', 'cidade' => 'Manaus', 'uf' => 'AM', 'cep' => '69000000', 'email' => 'a@a.com', 'telefone' => '92999999999'];
        $venda = (object) ['idVendas' => 1, 'documento' => '11222333000181', 'nomeCliente' => 'Cli', 'estado' => 'AM', 'cidade' => 'Manaus', 'desconto' => 0];
        $itens = [(object) ['produtos_id' => 1, 'descricao' => 'A', 'ncm' => '85171231', 'quantidade' => 1, 'preco' => 100, 'unidade' => 'UN']];

        $service = new Libraries\Fiscal\NfeService($config, $emit);
        $xml = $service->montarXmlRascunho($venda, $itens, 7, ['cobranca' => ['parcelas' => 2]]);

        $x = simplexml_load_string(preg_replace('/ xmlns="[^"]+"/', '', $xml));
        $this->assertSame('100.00', (string) $x->infNFe->cobr->fat->vLiq);
        $this->assertSame(['001', '002'], [(string) $x->infNFe->cobr->dup[0]->nDup, (string) $x->infNFe->cobr->dup[1]->nDup]);
        $this->assertSame('15', (string) $x->infNFe->pag->detPag->tPag);
        $this->assertSame('1', (string) $x->infNFe->pag->detPag->indPag);
        $this->assertSame([5000, 5000], array_column(nfe_duplicatas($xml), 'cents'));

        // Sem "Cobrar a prazo" continua à vista, sem duplicata.
        $semPrazo = $service->montarXmlRascunho($venda, $itens, 8);
        $this->assertSame([], nfe_duplicatas($semPrazo));
        $this->assertStringContainsString('<tPag>01</tPag>', $semPrazo);
    }

    public function testDuplicatasDoXml(): void
    {
        $xml = '<NFe xmlns="http://www.portalfiscal.inf.br/nfe"><infNFe><cobr><dup><nDup>001</nDup><dVenc>2027-02-01</dVenc><vDup>50.00</vDup></dup></cobr></infNFe></NFe>';
        $this->assertSame([['cents' => 5000, 'vencimento' => '2027-02-01']], nfe_duplicatas($xml));
        $this->assertSame([], nfe_duplicatas(''));
    }

    public function testLancaContasAReceberEsoFaturaComOValorTodo(): void
    {
        $db = maposTestDatabase();
        $db->query('CREATE TABLE os (idOs INTEGER PRIMARY KEY, faturado INT, status TEXT, lancamento INT)');
        $db->query('CREATE TABLE lancamentos (idLancamentos INTEGER PRIMARY KEY, descricao TEXT, valor REAL, desconto REAL, valor_desconto REAL, tipo_desconto TEXT, data_vencimento TEXT, baixado INT, cliente_fornecedor TEXT, clientes_id INT, tipo TEXT, forma_pgto TEXT, observacoes TEXT, usuarios_id INT)');
        $db->insert('os', ['idOs' => 5, 'faturado' => 0, 'status' => 'Finalizado']);
        $model = new Cobranca_nota_model();
        $model->db = $db;
        $model->os_model = $osModel = $this->osModel($db);
        $os = (object) ['idOs' => 5, 'faturado' => 0, 'status' => 'Finalizado', 'nomeCliente' => 'A', 'clientes_id' => 1];
        $pedido = ['parcelas' => 1];

        // Nota só de produtos (60 de 100): lança e a OS continua a faturar.
        $this->assertNull($model->impedimento($os, 100.0, 60.0, 0.0, $pedido));
        $this->assertTrue($model->lancar($os, 100.0, cobranca_plano(6000, 2, '2027-01-02'), 'NF-e nº 1', 1));
        $this->assertSame(0, (int) $db->query('SELECT faturado FROM os')->row()->faturado);
        $this->assertSame(60.0, $osModel->lancado($os));

        // Não cobra de novo o que já está lançado.
        $this->assertNotNull($model->impedimento($os, 100.0, 60.0, 0.0, $pedido));

        $this->assertTrue($model->lancar($os, 100.0, cobranca_plano(4000, 1, '2027-01-02'), 'NFS-e', 1));
        $linha = $db->query('SELECT faturado, status, lancamento FROM os')->row();
        $this->assertSame([1, 'Faturado'], [(int) $linha->faturado, $linha->status]);
        $this->assertNotEmpty($linha->lancamento);
    }

    public function testRecusaParcelaAbaixoDoMinimo(): void
    {
        $db = maposTestDatabase();
        $db->query('CREATE TABLE lancamentos (idLancamentos INTEGER PRIMARY KEY, descricao TEXT, valor REAL, tipo TEXT)');
        $model = new Cobranca_nota_model();
        $model->db = $db;
        $model->os_model = $this->osModel($db);

        $this->assertStringContainsString('R$ 5,00', (string) $model->impedimento((object) ['idOs' => 1], 40.0, 40.0, 0.0, ['parcelas' => 12]));
    }
}
