<?php

require_once APPPATH . 'models/Mcp_cadastro_model.php';

/** Cadastro e edição pelo MCP: duplicidade, campos parciais e preço das OS. */
final class McpCadastroTest extends MaposTestCase
{
    private Mcp_cadastro_model $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db->query('CREATE TABLE clientes (idClientes INTEGER PRIMARY KEY AUTOINCREMENT, nomeCliente TEXT, documento TEXT, telefone TEXT, celular TEXT, email TEXT, senha TEXT, dataCadastro TEXT, rua TEXT, numero TEXT, bairro TEXT, cidade TEXT, estado TEXT, cep TEXT, complemento TEXT, pessoa_fisica INTEGER, fornecedor INTEGER)');
        $this->db->query('CREATE TABLE produtos (idProdutos INTEGER PRIMARY KEY AUTOINCREMENT, codDeBarra TEXT, descricao TEXT, unidade TEXT, precoCompra REAL, precoVenda REAL, estoque INTEGER, estoqueMinimo INTEGER, saida INTEGER, entrada INTEGER)');
        $this->db->query('CREATE TABLE servicos (idServicos INTEGER PRIMARY KEY AUTOINCREMENT, nome TEXT, descricao TEXT, preco REAL)');
        $this->db->query('CREATE TABLE servicos_os (idServicos_os INTEGER PRIMARY KEY AUTOINCREMENT, servicos_id INTEGER, preco REAL)');
        $this->model = $this->makeInstance(Mcp_cadastro_model::class);
        $this->model->db = $this->db;
    }

    public function testNaoDuplicaPorDocumentoEmailOuNome(): void
    {
        [, $primeiro] = $this->model->criar('cliente', ['nome' => 'Ana Souza', 'documento' => '52998224725', 'email' => 'ana@example.com']);
        $this->assertTrue($primeiro['criado']);
        $this->assertSame('529.982.247-25', $primeiro['registro']->documento);

        foreach ([['nome' => 'Outra', 'documento' => '529.982.247-25'], ['nome' => 'Outra', 'email' => 'ANA@example.com'], ['nome' => ' ana souza ']] as $campos) {
            [$certo, $r] = $this->model->criar('cliente', $campos);
            $this->assertTrue($certo);
            $this->assertFalse($r['criado'], json_encode($campos));
            $this->assertSame($primeiro['id'], $r['id']);
        }
        $this->assertSame(1, $this->db->count_all('clientes'));

        [, $fornecedor] = $this->model->criar('fornecedor', ['nome' => 'Ana Souza']);
        $this->assertArrayHasKey('observacao', $fornecedor);
        $this->assertSame('0', (string) $this->db->get('clientes')->row()->fornecedor);
    }

    public function testRecusaValorInvalidoEFornecedorErrado(): void
    {
        $this->assertFalse($this->model->criar('cliente', ['nome' => 'X', 'documento' => '11111111111'])[0]);
        $this->assertFalse($this->model->criar('cliente', ['nome' => 'X', 'email' => 'nao-e-email'])[0]);
        $this->assertFalse($this->model->criar('cliente', ['nome' => '  '])[0]);

        [, $cliente] = $this->model->criar('cliente', ['nome' => 'So cliente']);
        $this->assertFalse($this->model->editar('fornecedor', $cliente['id'], ['telefone' => '1'])[0]);
        $this->assertFalse($this->model->editar('cliente', 999, ['telefone' => '1'])[0]);
        $this->assertFalse($this->model->editar('cliente', $cliente['id'], [])[0]);
    }

    public function testEditaSoOsCamposEnviadosESemTomarCadastroDeOutro(): void
    {
        [, $a] = $this->model->criar('produto', ['descricao' => 'Camera', 'codDeBarra' => '789', 'precoVenda' => 100]);
        [, $b] = $this->model->criar('produto', ['descricao' => 'DVR']);

        [$certo, $r] = $this->model->editar('produto', $a['id'], ['precoCompra' => 40]);
        $this->assertTrue($certo);
        $this->assertSame('Camera', $r['registro']->descricao);
        $this->assertSame(100.0, (float) $r['registro']->precoVenda);
        $this->assertFalse($this->model->editar('produto', $b['id'], ['codDeBarra' => '789'])[0]);
    }

    public function testMudarPrecoDoCadastroNaoMudaAsOs(): void
    {
        [, $s] = $this->model->criar('servico', ['nome' => 'Visita', 'preco' => 80]);
        foreach ([null, 0, 50] as $preco) {
            $this->db->insert('servicos_os', ['servicos_id' => $s['id'], 'preco' => $preco]);
        }

        $this->model->editar('servico', $s['id'], ['preco' => 120]);

        $precos = array_map(static fn ($l) => (float) $l->preco, $this->db->order_by('idServicos_os')->get('servicos_os')->result());
        $this->assertSame([80.0, 80.0, 50.0], $precos);
    }
}
