<?php

require_once APPPATH . 'helpers/mcp_helper.php';

/** MCP remoto: protocolo, nível da chave e validação dos argumentos. */
final class McpTest extends MaposTestCase
{
    /** @var list<array{0: string, 1: array}> */
    private array $executadas = [];

    private function pedir(string $metodo, array $params = [], string $escopo = 'leitura'): ?array
    {
        return mcpResponder(['jsonrpc' => '2.0', 'id' => 7, 'method' => $metodo, 'params' => $params], apiChaveModulosDoEscopo($escopo), function (string $nome, array $a): array {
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
        $this->assertNull(mcpResponder(['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], apiChaveModulosDoEscopo('leitura'), fn () => [true, 1]));
        $this->assertSame(-32600, mcpResponder(null, apiChaveModulosDoEscopo('leitura'), fn () => [true, 1])['error']['code']);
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
        $this->assertTrue($r['result']['isError']);
        $this->assertStringContainsString('faturado', $r['result']['content'][0]['text']);
        $this->assertSame([], $this->executadas);

        $r = $this->pedir('tools/call', ['name' => 'criar_os', 'arguments' => ['clientes_id' => 3, 'dataInicial' => '25/12/2026']], 'alteracao');

        $this->assertFalse($r['result']['isError']);
        $this->assertSame([['criar_os', ['clientes_id' => 3, 'dataInicial' => '25/12/2026']]], $this->executadas);
    }

    public function testCadastroExigeNivelDeAlteracaoSoNoMcp(): void
    {
        $this->assertNotContains('criar_cliente', $this->nomes('leitura'));
        $this->assertNotContains('editar_produto', $this->nomes('leitura'));
        foreach (['criar_cliente', 'criar_fornecedor', 'criar_produto', 'criar_servico', 'editar_cliente', 'editar_fornecedor', 'editar_produto', 'editar_servico', 'editar_item_produto_os'] as $nome) {
            $this->assertContains($nome, $this->nomes('alteracao'));
        }
        $this->assertFalse(apiChavePermite('exclusao', 'post', 'clientes'), 'A API REST não muda.');
        $this->assertFalse(apiChaveAlcanca(apiChaveModulosDoEscopo('exclusao'), 'clientes', 'delete'));
    }

    public function testCadaModuloSoAbreAsFerramentasDele(): void
    {
        $nomes = fn (array $modulos) => array_keys(mcpFerramentasPermitidas($modulos));

        $this->assertSame(['listar_vendas', 'ver_venda'], $nomes(['vendas' => 'ler']));
        $this->assertContains('criar_venda', $nomes(['vendas' => 'alterar']));
        $this->assertNotContains('excluir_venda', $nomes(['vendas' => 'alterar']));
        $this->assertContains('excluir_venda', $nomes(['vendas' => 'excluir']));
        $this->assertNotContains('listar_lancamentos', $nomes(apiChaveModulosDoEscopo('exclusao')), 'Chave antiga não ganha módulo novo.');
    }

    public function testAdministracaoNuncaEscreveENivelNaoPassaDoMaximo(): void
    {
        $tudo = apiChaveModulosValidos(array_fill_keys(array_keys(API_CHAVE_MODULOS), 'excluir') + ['inventado' => 'excluir']);

        $this->assertSame('ler', $tudo['administracao']);
        $this->assertSame('alterar', $tudo['cobrancas']);
        $this->assertArrayNotHasKey('inventado', $tudo);
        foreach (mcpFerramentasPermitidas($tudo) as $nome => $f) {
            if ($f['recurso'] === 'administracao') {
                $this->assertSame('get', $f['metodo'], $nome);
            }
        }
        $this->assertFalse(apiChavePermiteModulos($tudo, 'post', 'clientes'), 'A API REST só altera OS.');
        $this->assertFalse(apiChavePermiteModulos(['financeiro' => 'excluir'], 'get', 'os'));
        $this->assertSame([], apiChaveModulosValidos(['os' => 'nenhum']));
    }

    public function testLinkDoPdfNaoPodeSerTrocadoNemUsadoVencido(): void
    {
        $passe = mcpLinkAssinar(12, 3, 1000, 'segredo');

        $this->assertSame(['os' => 12, 'chave' => 3], mcpLinkLer($passe, 999, 'segredo'));
        $this->assertNull(mcpLinkLer($passe, 1001, 'segredo'), 'vencido');
        $this->assertNull(mcpLinkLer(str_replace('12.3.', '13.3.', $passe), 999, 'segredo'), 'outra OS');
        $this->assertNull(mcpLinkLer(str_replace('.1000.', '.9000.', $passe), 999, 'segredo'), 'validade esticada');
        $this->assertNull(mcpLinkLer($passe, 999, 'outro'));
        $this->assertNull(mcpLinkLer($passe, 999, ''));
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
