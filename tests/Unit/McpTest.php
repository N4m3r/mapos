<?php

require_once APPPATH . 'helpers/mcp_helper.php';

/** MCP remoto: protocolo, nível da chave e validação dos argumentos. */
final class McpTest extends MaposTestCase
{
    /** @var list<array{0: string, 1: array}> */
    private array $executadas = [];

    private function pedir(string $metodo, array $params = [], string $escopo = 'leitura'): ?array
    {
        return mcpResponder(['jsonrpc' => '2.0', 'id' => 7, 'method' => $metodo, 'params' => $params], $escopo, function (string $nome, array $a): array {
            $this->executadas[] = [$nome, $a];

            return [true, ['ok' => true]];
        });
    }

    private function nomes(string $escopo): array
    {
        return array_column($this->pedir('tools/list', [], $escopo)['result']['tools'], 'name');
    }

    public function testInitializeNegociaAVersao(): void
    {
        $this->assertSame('2025-06-18', $this->pedir('initialize', ['protocolVersion' => '2025-06-18'])['result']['protocolVersion']);
        $this->assertSame(MCP_VERSOES[0], $this->pedir('initialize', ['protocolVersion' => '1999-01-01'])['result']['protocolVersion']);
    }

    public function testNotificacaoNaoTemRespostaEMensagemInvalidaTemErro(): void
    {
        $this->assertNull(mcpResponder(['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], 'leitura', fn () => [true, 1]));
        $this->assertSame(-32600, mcpResponder(null, 'leitura', fn () => [true, 1])['error']['code']);
        $this->assertSame(-32601, $this->pedir('server/discover')['error']['code']);
    }

    public function testCadaNivelSoVeAsFerramentasDele(): void
    {
        $this->assertContains('ver_os', $this->nomes('leitura'));
        $this->assertNotContains('criar_os', $this->nomes('leitura'));
        $this->assertContains('faturar_os', $this->nomes('alteracao'));
        $this->assertNotContains('excluir_os', $this->nomes('alteracao'));
        $this->assertNotContains('excluir_item_os', $this->nomes('alteracao'));
        $this->assertContains('excluir_os', $this->nomes('exclusao'));
        $this->assertSame([], $this->nomes('inventado'));
    }

    public function testFerramentaForaDoNivelNaoExecuta(): void
    {
        $r = $this->pedir('tools/call', ['name' => 'excluir_os', 'arguments' => ['id' => 1, 'confirmar' => true]], 'alteracao');

        $this->assertSame(-32602, $r['error']['code']);
        $this->assertSame([], $this->executadas);
    }

    public function testArgumentoInvalidoOuSemConfirmacaoNaoExecuta(): void
    {
        foreach ([['id' => 1], ['id' => 1, 'confirmar' => false], ['id' => '1', 'confirmar' => true], ['id' => 0, 'confirmar' => true]] as $argumentos) {
            $r = $this->pedir('tools/call', ['name' => 'excluir_os', 'arguments' => $argumentos], 'exclusao');
            $this->assertTrue($r['result']['isError'], json_encode($argumentos));
        }
        $r = $this->pedir('tools/call', ['name' => 'mudar_status_os', 'arguments' => ['id' => 1, 'status' => 'Faturado']], 'alteracao');
        $this->assertTrue($r['result']['isError']);
        $this->assertSame([], $this->executadas);
    }

    public function testSoOsCamposDeclaradosChegamAExecucao(): void
    {
        $r = $this->pedir('tools/call', ['name' => 'criar_os', 'arguments' => ['clientes_id' => 3, 'dataInicial' => '25/12/2026', 'faturado' => 1]], 'alteracao');

        $this->assertFalse($r['result']['isError']);
        $this->assertSame([['criar_os', ['clientes_id' => 3, 'dataInicial' => '25/12/2026']]], $this->executadas);
    }

    public function testDatasEOrigem(): void
    {
        $this->assertSame('25/12/2026', mcpDataBr('2026-12-25'));
        $this->assertSame('25/12/2026', mcpDataBr('25/12/2026'));
        $this->assertNull(mcpDataBr('31/02/2026'));
        $this->assertNull(mcpDataBr('0000-00-00'));
        $this->assertNull(mcpDataBr('amanhã'));

        $this->assertTrue(mcpOrigemPermitida(null, 'https://empresa.example/'));
        $this->assertTrue(mcpOrigemPermitida('https://claude.ai', 'https://empresa.example/'));
        $this->assertFalse(mcpOrigemPermitida('https://claude.ai.evil.example', 'https://empresa.example/'));
        $this->assertFalse(mcpOrigemPermitida('null', 'https://empresa.example/'));
    }
}
