<?php

require_once APPPATH . 'models/Api_envios_model.php';
// O OsController usa require (sem once) na base REST: carrega primeiro.
require_once APPPATH . 'controllers/api/v1/OsController.php';
require_once APPPATH . 'controllers/api/v1/AreaApiController.php';

/** Envio repetido do app (rede lenta) não pode gravar duas vezes. */
final class ApiEnviosTest extends MaposTestCase
{
    private Api_envios_model $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db->query('CREATE TABLE api_envios (usuarios_id INTEGER, envio_id TEXT, codigo INTEGER, resposta TEXT, criado_em TEXT, PRIMARY KEY (usuarios_id, envio_id))');
        $this->model = $this->makeInstance(Api_envios_model::class);
        $this->model->db = $this->db;
    }

    public function testRepeticaoDevolveAMesmaRespostaSemLiberarNovaGravacao(): void
    {
        $this->assertSame('novo', $this->model->reservar(1, 'abc')['estado']);
        $this->assertSame('processando', $this->model->reservar(1, 'abc')['estado'], 'O primeiro ainda não terminou.');

        $this->model->concluir(1, 'abc', 201, ['status' => true, 'result' => ['id' => 9]]);
        $repetido = $this->model->reservar(1, 'abc');

        $this->assertSame('repetido', $repetido['estado']);
        $this->assertSame(201, $repetido['codigo']);
        $this->assertSame(9, $repetido['resposta']['result']['id']);
        $this->assertSame('novo', $this->model->reservar(2, 'abc')['estado'], 'Outro usuário não herda a resposta.');
    }

    public function testRecusaEErroPermitemTentarDeNovo(): void
    {
        foreach ([[500, ['status' => false]], [403, ['status' => false]], [200, ['status' => false]]] as [$codigo, $resposta]) {
            $this->assertSame('novo', $this->model->reservar(1, 'x')['estado']);
            $this->model->concluir(1, 'x', $codigo, $resposta);
        }
        $this->assertSame('novo', $this->model->reservar(1, 'x')['estado']);
    }

    public function testReservaAbandonadaVoltaASerProcessada(): void
    {
        $this->model->reservar(1, 'y', time() - 600);
        $this->assertSame('novo', $this->model->reservar(1, 'y')['estado']);
    }

    public function testControllerReservaEGuardaAResposta(): void
    {
        $controller = new class($this->model) extends AreaApiController {
            public $api_envios_model;

            public $load;

            public $config;

            public array $repetidas = [];

            public function __construct($model = null)
            {
                $this->api_envios_model = $model;
                $this->load = new class() {
                    public function __call($nome, $args)
                    {
                        return null;
                    }
                };
                $this->config = new class() {
                    public function item($nome)
                    {
                        // enable_profiling ligado: response() não formata a saída.
                        return true;
                    }
                };
            }

            public function __destruct()
            {
            }

            public function reservar(int $uid, string $envio): void
            {
                $this->reservarEnvio($uid, $envio);
            }

            protected function repetirResposta($resposta, int $codigo): void
            {
                $this->repetidas[] = [$codigo, $resposta];
            }
        };

        $controller->reservar(1, 'envio-0001');
        ob_start();
        $controller->response(['status' => true, 'result' => ['hora' => '08:00']], 201, true);
        ob_end_clean();
        $controller->reservar(1, 'envio-0001');

        $this->assertSame([[201, ['status' => true, 'result' => ['hora' => '08:00']]]], $controller->repetidas);
    }
}
