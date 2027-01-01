<?php

require_once APPPATH . 'helpers/mcp_helper.php';
require_once APPPATH . 'libraries/mcp/Mcp_documentos.php';

/** A nota fiscal segue o acesso da origem (venda ou OS), não só o módulo da chave. */
final class McpAcessoNotaTest extends MaposTestCase
{
    private function abre(array $modulos, object $nota): bool
    {
        $alvo = new class($nota) {
            use Mcp_documentos;

            public array $modulos = [];
            public object $user;
            public object $permission;
            public object $load;
            public object $nfe_model;

            public function __construct(object $nota)
            {
                $this->user = (object) ['level' => 1];
                $this->permission = new class() {
                    public function checkPermission($nivel, $permissao): bool
                    {
                        return true;
                    }
                };
                $this->load = new class() {
                    public function model($nome): void
                    {
                    }
                };
                $this->nfe_model = new class($nota) {
                    public function __construct(private object $nota)
                    {
                    }

                    public function getNotaById($id): object
                    {
                        return $this->nota;
                    }
                };
            }

            public function tenta(): bool
            {
                try {
                    $this->notaPermitida(1);

                    return true;
                } catch (RuntimeException) {
                    return false;
                }
            }

            private function exigir(string $permissao): void
            {
            }

            private function respostaSemValores(): bool
            {
                return false;
            }

            private function falhar(string $mensagem, int $status = 400): never
            {
                throw new RuntimeException($mensagem);
            }
        };
        $alvo->modulos = $modulos;

        return $alvo->tenta();
    }

    public function testNotaDeVendaPedeOModuloDeVendas(): void
    {
        $venda = (object) ['vendas_id' => 3, 'os_id' => null];
        $this->assertFalse($this->abre(['os' => 'ler'], $venda));
        $this->assertTrue($this->abre(['os' => 'ler', 'vendas' => 'ler'], $venda));
        $this->assertTrue($this->abre(['os' => 'ler'], (object) ['vendas_id' => null, 'os_id' => 2]));
        $this->assertFalse($this->abre(['os' => 'ler'], (object) ['vendas_id' => null, 'os_id' => null]));
    }
}
