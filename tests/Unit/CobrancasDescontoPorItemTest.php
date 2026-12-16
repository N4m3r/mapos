<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once APPPATH . 'models/Cobrancas_model.php';
require_once APPPATH . 'helpers/cobranca_helper.php';

/**
 * Cobrancas_model::aCobrar e o valor restante usam o subTotal do serviço com
 * desconto individual (#2880), e não preço x quantidade. O banco é um duplo que
 * registra o SQL: as consultas são MySQL (CONCAT, GROUP_CONCAT).
 */
final class CobrancasDescontoPorItemTest extends TestCase
{
    private mixed $ciAnterior = null;

    protected function setUp(): void
    {
        $this->ciAnterior = $GLOBALS['CI'] ?? null;
        // aCobrar() chama get_instance()->load->helper(): o helper já foi carregado acima.
        $GLOBALS['CI'] = new class() {
            public object $load;

            public function __construct()
            {
                $this->load = new class() {
                    public function helper($nome)
                    {
                    }
                };
            }
        };
    }

    protected function tearDown(): void
    {
        $GLOBALS['CI'] = $this->ciAnterior;
    }

    private function model(bool $comDescontoPorItem, array &$sqls, array $linhas = []): \Cobrancas_model
    {
        $db = new class($comDescontoPorItem, $sqls, $linhas) {
            public function __construct(private bool $desc, private array &$sqls, private array $linhas)
            {
            }

            public function field_exists($campo, $tabela)
            {
                return $campo === 'desconto' ? $this->desc : false;
            }

            public function escape($v)
            {
                return "'" . $v . "'";
            }

            public function query($sql, $binds = [])
            {
                $this->sqls[] = $sql;
                // Só a consulta principal (a de cobrancas) devolve linhas; a dos itens volta vazia.
                $linhas = str_contains($sql, 'FROM cobrancas') ? $this->linhas : [];

                return new class($linhas) {
                    public function __construct(private array $linhas)
                    {
                    }

                    public function result()
                    {
                        return $this->linhas;
                    }
                };
            }
        };

        $model = (new \ReflectionClass(\Cobrancas_model::class))->newInstanceWithoutConstructor();
        $model->db = $db;

        return $model;
    }

    public function testServicoComDescontoIndividualUsaOSubTotalNoACobrar(): void
    {
        $sqls = [];
        $this->model(true, $sqls)->aCobrar();

        $this->assertStringContainsString('CASE WHEN so.desconto > 0 THEN so.subTotal ELSE so.preco * so.quantidade END', $sqls[0]);
        $this->assertStringNotContainsString('SUM(so.preco * so.quantidade)', $sqls[0]);
    }

    public function testSemAsColunasDoDescontoPorItemMantemPrecoVezesQuantidade(): void
    {
        $sqls = [];
        $this->model(false, $sqls)->aCobrar();

        $this->assertStringContainsString('SUM(so.preco * so.quantidade)', $sqls[0]);
        $this->assertStringNotContainsString('so.desconto', $sqls[0]);
    }

    public function testValorRestanteDeOsParcialUsaOSubTotalDoServico(): void
    {
        $sqls = [];
        // Documento já cobrado em parte (cobrados != ''): dispara valorRestante().
        $linhaOs = (object) ['tipo' => 'os', 'ref_id' => 7, 'nomeCliente' => 'A', 'data_ref' => '2026-12-01', 'valor' => 90.0, 'bruto' => 100.0, 'cobrados' => 'p:1'];
        $model = $this->model(true, $sqls, [$linhaOs]);
        $model->aCobrar();

        $restante = array_values(array_filter($sqls, static fn ($s) => str_contains($s, "CONCAT('s:'")));
        $this->assertNotEmpty($restante, 'valorRestante não consultou os serviços');
        $this->assertStringContainsString('CASE WHEN servicos_os.desconto > 0 THEN servicos_os.subTotal ELSE servicos_os.preco * servicos_os.quantidade END', $restante[0]);
    }
}
