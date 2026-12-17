<?php

require_once APPPATH . 'models/Os_model.php';
require_once APPPATH . 'helpers/produtos_helper.php';

/**
 * Código do fabricante, NCM e EAN por item da OS: o item pode ter o seu, o
 * cadastro do produto vale quando o item não tem, e a NF-e (getProdutos sem o
 * parâmetro) continua com o NCM do cadastro.
 */
final class OsItemFiscalPorItemTest extends MaposTestCase
{
    private function model(bool $colunasNoItem = true): Os_model
    {
        $this->db->query('CREATE TABLE produtos (idProdutos INTEGER PRIMARY KEY, descricao TEXT, cod_fabricante TEXT, ncm TEXT, ean TEXT, precoVenda REAL)');
        $extra = $colunasNoItem ? ', cod_fabricante TEXT, ncm TEXT, ean TEXT' : '';
        $this->db->query('CREATE TABLE produtos_os (idProdutos_os INTEGER PRIMARY KEY, os_id INTEGER, produtos_id INTEGER, quantidade INTEGER, preco REAL, subTotal REAL' . $extra . ')');
        $this->db->query("INSERT INTO produtos VALUES (1, 'Switch', 'CAD-1', '85176277', '7891910000197', 100), (2, 'Cabo', NULL, '85444200', NULL, 10)");

        $model = $this->makeInstance(Os_model::class);
        $model->db = $this->db;

        return $model;
    }

    private function item(int $id, int $produto, ?string $cod, ?string $ncm, ?string $ean): void
    {
        $this->db->query('INSERT INTO produtos_os (idProdutos_os, os_id, produtos_id, quantidade, preco, subTotal, cod_fabricante, ncm, ean) VALUES (?, 7, ?, 1, 1, 1, ?, ?, ?)', [$id, $produto, $cod, $ncm, $ean]);
    }

    public function testItemComValorProprioTemPrioridadeSobreOCadastro(): void
    {
        $model = $this->model();
        $this->item(1, 1, 'COMPRA-9', '85176255', '4006381333931');

        $p = $model->getProdutos(7, true)[0];

        $this->assertSame('COMPRA-9', $p->cod_fabricante);
        $this->assertSame('85176255', $p->ncm);
        $this->assertSame('4006381333931', $p->ean);
        $this->assertSame('Switch', $p->descricao);
    }

    public function testItemSemValorUsaOCadastroDoProduto(): void
    {
        $model = $this->model();
        $this->item(1, 1, null, '', null);

        $p = $model->getProdutos(7, true)[0];

        $this->assertSame('CAD-1', $p->cod_fabricante);
        $this->assertSame('85176277', $p->ncm, 'texto vazio no item também cai no cadastro');
        $this->assertSame('7891910000197', $p->ean);
    }

    public function testCadastroSemDadoMostraVazioEMisturaPorCampo(): void
    {
        $model = $this->model();
        $this->item(1, 2, null, null, '96385074');

        $p = $model->getProdutos(7, true)[0];

        $this->assertNull($p->cod_fabricante);
        $this->assertSame('85444200', $p->ncm);
        $this->assertSame('96385074', $p->ean, 'só o campo preenchido no item é do item');
    }

    public function testSemOParametroOsDadosSaoOsDoCadastro(): void
    {
        $model = $this->model();
        $this->item(1, 1, 'COMPRA-9', '85176255', '4006381333931');

        $p = $model->getProdutos(7)[0];

        $this->assertSame('85176277', $p->ncm, 'NF-e, cobrança e e-mail não mudam');
        $this->assertSame('CAD-1', $p->cod_fabricante);
        $this->assertSame('7891910000197', $p->ean);
    }

    public function testSemAsColunasNoItemNaoQuebra(): void
    {
        $model = $this->model(false);
        $this->db->query('INSERT INTO produtos_os (idProdutos_os, os_id, produtos_id, quantidade, preco, subTotal) VALUES (1, 7, 1, 1, 1, 1)');

        $this->assertFalse($model->dadosFiscaisPorItemDisponiveis());
        $this->assertSame('85176277', $model->getProdutos(7, true)[0]->ncm);
    }

    public function testDadosFiscaisDoItemDoFormulario(): void
    {
        [$dados, $erros] = produtoItemDadosFiscais(['cod_fabricante' => '  X-1 ', 'ncm' => '8517.62.77', 'ean' => '789.191.000-0197']);
        $this->assertSame([], $erros);
        $this->assertSame(['cod_fabricante' => 'X-1', 'ncm' => '85176277', 'ean' => '7891910000197'], $dados);

        [$vazios, $semErro] = produtoItemDadosFiscais(['cod_fabricante' => '', 'ncm' => '', 'ean' => '']);
        $this->assertSame([], $semErro);
        $this->assertSame(['cod_fabricante' => null, 'ncm' => null, 'ean' => null], $vazios, 'vazio vira NULL: vale o do cadastro');
    }

    public function testDadosFiscaisInvalidosSaoRecusados(): void
    {
        [, $erros] = produtoItemDadosFiscais(['cod_fabricante' => str_repeat('A', 61), 'ncm' => '1234', 'ean' => '7891910000198']);

        $this->assertSame(['cod_fabricante', 'ncm', 'ean'], array_keys($erros));
    }

    public function testControllerSoGravaOsTresCamposQuandoOFormularioOsEnvia(): void
    {
        $fonte = (string) file_get_contents(APPPATH . 'controllers/Os.php');

        $this->assertStringContainsString("array_flip(['cod_fabricante', 'ncm', 'ean'])", $fonte);
        $this->assertStringContainsString('$postFiscal !== []', $fonte);
        $this->assertStringContainsString('produtoItemDadosFiscais(', $fonte);
        // A tela e as duas impressões leem os dados do item; os demais consumidores seguem com o cadastro.
        $this->assertSame(3, substr_count($fonte, 'getProdutos($idOs, true)') + substr_count($fonte, 'getProdutos($this->uri->segment(3), true)'));
    }

    public function testModalEBotaoDaLinhaLevamOsTresCampos(): void
    {
        $modal = (string) file_get_contents(APPPATH . 'views/os/partes/editar-item-modal.php');
        foreach (['cod_fabricante', 'ncm', 'ean'] as $campo) {
            $this->assertStringContainsString("'name' => '{$campo}'", $modal);
        }
        $linha = (string) file_get_contents(APPPATH . 'views/os/partes/produtos.php');
        foreach (['data-valor-codigo', 'data-valor-ncm', 'data-valor-ean'] as $attr) {
            $this->assertStringContainsString("'{$attr}'", $linha);
        }
    }

    public function testMigrationEIdempotente(): void
    {
        $fonte = (string) file_get_contents(APPPATH . 'database/migrations/20261216050000_add_produtos_os_cod_fabricante_ncm_ean.php');

        $this->assertStringContainsString("! \$this->db->field_exists(\$coluna, 'produtos_os')", $fonte);
        foreach (['cod_fabricante', 'ncm', 'ean'] as $coluna) {
            $this->assertStringContainsString("'{$coluna}' =>", $fonte);
        }
    }
}
