<?php

require_once APPPATH . 'helpers/mcp_helper.php';
require_once APPPATH . 'models/Api_envios_model.php';

/** Documentos, envios, atalhos e proteção contra repetição do MCP. */
final class McpExtrasTest extends MaposTestCase
{
    private function pedir(string $metodo, array $params, array $modulos, mixed $saida = 1): array
    {
        return mcpResponder(['jsonrpc' => '2.0', 'id' => 1, 'method' => $metodo, 'params' => $params], $modulos, fn (): array => [true, $saida]);
    }

    public function testEnvioECobrancaExigemNivelDeAlteracaoEConfirmacao(): void
    {
        $leitura = array_keys(mcpFerramentasPermitidas(['os' => 'ler', 'cobrancas' => 'ler', 'produtos' => 'ler']));
        foreach (['listar_documentos', 'abrir_anexo_os', 'abrir_nota_fiscal', 'resumo_do_dia', 'listar_movimentacoes_estoque'] as $nome) {
            $this->assertContains($nome, $leitura);
        }
        foreach (['enviar_os_whatsapp', 'enviar_os_email', 'gerar_cobranca', 'enviar_cobranca_whatsapp', 'anexar_arquivo_os', 'movimentar_estoque', 'editar_os'] as $nome) {
            $this->assertNotContains($nome, $leitura);
        }
        foreach (['enviar_os_whatsapp', 'enviar_os_email', 'gerar_cobranca', 'enviar_cobranca_whatsapp'] as $nome) {
            $this->assertContains('confirmar', mcpFerramentas()[$nome]['obrigatorios'], $nome);
        }
    }

    public function testImagemVaiComoBlocoENaoComoTexto(): void
    {
        $blocos = [['type' => 'text', 'text' => 'Anexo'], ['type' => 'image', 'data' => 'AAAA', 'mimeType' => 'image/png']];
        $r = $this->pedir('tools/call', ['name' => 'abrir_anexo_os', 'arguments' => ['os_id' => 1, 'anexo_id' => 2]], ['os' => 'ler'], new McpConteudo($blocos));

        $this->assertSame($blocos, $r['result']['content']);
    }

    public function testAtalhos(): void
    {
        $nomes = array_column($this->pedir('prompts/list', [], ['os' => 'ler'])['result']['prompts'], 'name');
        $this->assertSame(['abrir_os', 'fechar_o_dia'], $nomes);
        $this->assertNotEmpty($this->pedir('prompts/get', ['name' => 'abrir_os'], ['os' => 'ler'])['result']['messages']);
        $this->assertSame(-32602, $this->pedir('prompts/get', ['name' => 'x'], ['os' => 'ler'])['error']['code']);
    }

    public function testPasseDeArquivoNaoTrocaDeTipoNemDeId(): void
    {
        $passe = mcpPasseAssinar('anexo', 7, 3, 1000, 's');
        $this->assertSame(['tipo' => 'anexo', 'id' => 7, 'chave' => 3], mcpPasseLer($passe, 999, 's'));
        $this->assertNull(mcpPasseLer($passe, 1001, 's'));
        $this->assertNull(mcpPasseLer(str_replace('anexo.', 'envio.', $passe), 999, 's'));
        $this->assertNull(mcpPasseLer(str_replace('.7.', '.8.', $passe), 999, 's'));
        $this->assertNull(mcpPasseLer($passe, 999, ''));
    }

    public function testDataHoraDoAgendamento(): void
    {
        $this->assertSame('2026-12-25 14:30:00', mcpDataHora('25/12/2026 14:30'));
        $this->assertNull(mcpDataHora('31/02/2026 10:00'));
        $this->assertNull(mcpDataHora('25/12/2026 25:00'));
    }

    public function testPedidoRepetidoSoValeDentroDoPrazo(): void
    {
        $this->db->query('CREATE TABLE api_envios (usuarios_id INTEGER, envio_id TEXT, codigo INTEGER, resposta TEXT, criado_em TEXT, PRIMARY KEY (usuarios_id, envio_id))');
        $envios = $this->makeInstance(Api_envios_model::class);
        $envios->db = $this->db;
        $agora = 1_800_000_000;

        $this->assertSame('novo', $envios->reservar(1, 'a', $agora, 120)['estado']);
        $envios->concluir(1, 'a', 200, ['status' => true, 'result' => 5]);
        $this->assertSame('repetido', $envios->reservar(1, 'a', $agora + 60, 120)['estado']);
        $this->assertSame('novo', $envios->reservar(1, 'a', $agora + 121, 120)['estado']);
        $this->assertSame('processando', $envios->reservar(1, 'a', $agora + 122, 120)['estado']);
    }
}
