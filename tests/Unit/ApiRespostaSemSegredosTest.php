<?php

require_once APPPATH . 'helpers/api_helper.php';
require_once APPPATH . 'helpers/escape_helper.php';
require_once APPPATH . 'helpers/componente_helper.php';
require_once APPPATH . 'controllers/api/v1/OsController.php';

/**
 * Saída da API: o response() real retira hash e tokens de links públicos de
 * qualquer resposta, valores do técnico de campo e o custo do cliente.
 */
final class ApiRespostaSemSegredosTest extends MaposTestCase
{
    /** Linha como as que os models devolvem (os.*, clientes.*, itens). */
    private function linha(): object
    {
        return (object) [
            'idOs' => 1, 'senha' => 'hash', 'aceite_token' => 'a', 'aprovacao_token' => 'b', 'acompanhar_token' => 'c',
            'valorTotal' => '10.00', 'valor_desconto' => '9.00', 'desconto' => '1.00', 'calcTotal' => '9.00',
            'textoWhatsApp' => 'Total R$ 9,00', 'precoCompra' => '2.00',
            'produtos' => [(object) ['descricao' => 'Tela', 'quantidade' => 1, 'preco' => '10', 'precoVenda' => '10', 'subTotal' => '10']],
        ];
    }

    /**
     * Passa pelo REST_Controller::response() de verdade. Com o profiling ligado
     * e $continue, ele só imprime o JSON, sem encerrar o processo.
     *
     * @param  list<string>  $permissoes
     */
    private function responder(array $permissoes, bool $cliente = false, int $grupo = 4): array
    {
        $controller = new class() extends OsController {
            public $config;

            public $permission;

            public $user;

            public $client;

            public function __construct()
            {
            }
        };
        $controller->config = new class() {
            public function item($chave)
            {
                return true;
            }
        };
        $controller->permission = new class($permissoes) {
            public function __construct(private array $permissoes)
            {
            }

            public function checkPermission($nivel, $acao): bool
            {
                return in_array($acao, $this->permissoes, true);
            }
        };
        if ($cliente) {
            $controller->client = (object) ['usuario' => (object) []];
        } else {
            $controller->user = (object) ['level' => $grupo, 'usuario' => (object) ['idUsuarios' => 9]];
        }

        ob_start();
        $controller->response(['status' => true, 'result' => [$this->linha()]], 200, true);

        return json_decode((string) ob_get_clean(), true)['result'][0];
    }

    public function testNenhumPerfilRecebeHashNemTokens(): void
    {
        foreach ([$this->responder(['vOs', 'eOs']), $this->responder([], true)] as $os) {
            foreach (['senha', 'aceite_token', 'aprovacao_token', 'acompanhar_token'] as $campo) {
                $this->assertArrayNotHasKey($campo, $os);
            }
            $this->assertSame('10.00', $os['valorTotal']);
        }
    }

    public function testTecnicoDeCampoNaoRecebeValores(): void
    {
        $os = $this->responder(['vTecnicoDashboard', 'vProduto', 'vCliente', 'eOs']);

        $this->assertSame(['idOs', 'produtos'], array_keys($os));
        $this->assertSame(['descricao' => 'Tela', 'quantidade' => 1], $os['produtos'][0]);
    }

    public function testTecnicoQueTambemVeOsNaoRecebeValores(): void
    {
        $this->assertArrayNotHasKey('valorTotal', $this->responder(['vTecnicoDashboard', 'vOs', 'eOs']));
    }

    public function testAdministradorContinuaRecebendoValores(): void
    {
        $os = $this->responder(['vTecnicoDashboard', 'vOs'], false, 1);

        $this->assertSame('9.00', $os['calcTotal']);
        $this->assertSame('2.00', $os['precoCompra']);
    }

    public function testClienteNaoRecebeCusto(): void
    {
        $os = $this->responder([], true);

        $this->assertArrayNotHasKey('precoCompra', $os);
        $this->assertSame('10', $os['produtos'][0]['preco']);
    }

    public function testPdfDoTecnicoNaoTemPrecosNemTotais(): void
    {
        $render = static function (bool $semValores): string {
            $result = (object) ['idOs' => 1, 'nomeCliente' => 'Ana', 'valor_desconto' => 0];
            $produtos = [(object) ['descricao' => 'Tela', 'quantidade' => 2, 'preco' => 10, 'subTotal' => 20]];
            $servicos = [(object) ['nome' => 'Troca', 'quantidade' => 1, 'preco' => 50, 'subTotal' => 50]];
            $emitente = (object) ['nome' => 'Empresa', 'url_logo' => ''];
            ob_start();
            include APPPATH . 'views/api/relatorio_os_pdf.php';

            return (string) ob_get_clean();
        };

        $html = $render(true);
        $this->assertStringContainsString('Tela', $html);
        $this->assertStringNotContainsString('R$', $html);
        $this->assertStringContainsString('R$ 70,00', $render(false));
    }
}
