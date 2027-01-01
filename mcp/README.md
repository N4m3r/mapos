# MCP do Map-OS

Conecta o Claude ao Map-OS pela API v1: consultar clientes, OS, produtos e serviços, baixar o PDF da OS e, se você permitir, criar, atualizar, faturar e excluir OS.

No sistema, **Configurações → MCP (Claude)** mostra estas instruções com o endereço já preenchido.

## Sem instalar nada: MCP remoto

O próprio Map-OS responde MCP em `https://empresa.com.br/index.php/api/v1/mcp` (Streamable HTTP, em PHP, sem Node). Precisa de `API_ENABLED=true`, https e uma chave de Configurações → MCP.

- **claude.ai, app e Desktop:** adicione um conector personalizado com esse endereço e, em cabeçalhos da requisição, `Authorization` = `Bearer mapos_SUA_CHAVE`.
- **Claude Code:** `claude mcp add --transport http mapos https://empresa.com.br/index.php/api/v1/mcp --header "Authorization: Bearer mapos_SUA_CHAVE"`

O que cada chave pode é escolhido por módulo (sem acesso, ler, alterar ou excluir) em Configurações → MCP e pode ser mudado depois (não há variáveis `MAPOS_PERMITIR_*`). Além de OS e cadastros, há financeiro, cobranças, vendas, garantias, projetos, contratos, agenda e administração (só leitura). Só aqui há cadastro e edição de clientes, fornecedores, produtos e serviços (`criar_*`, `editar_*`) e a troca de quantidade ou preço de um produto da OS (`editar_item_produto_os`), a partir do nível de alteração; o usuário da chave precisa da permissão de cada cadastro. `baixar_pdf_os` devolve um link de download válido por 10 minutos, com o PDF no layout da impressão; quem tiver o link baixa sem chave nesse prazo. Todos que usam o mesmo conector agem como o usuário da chave.

Só no remoto há ainda:

- **Documentos:** `listar_documentos`, `abrir_anexo_os` (imagem e texto aparecem na conversa; PDF e outros vêm como link de 10 minutos) e `abrir_nota_fiscal` (dados do XML e links do PDF e do XML).
- **OS:** `editar_os`, `agendar_os`, `aplicar_desconto_os`, `editar_item_servico_os` e `anexar_arquivo_os` (sem conteúdo, devolve um link de envio de uso único).
- **Cliente:** `enviar_os_whatsapp`, `enviar_os_email`, `link_aprovacao_os`, `gerar_cobranca` e `enviar_cobranca_whatsapp`. Os envios e a cobrança pedem confirmação. Cobranças precisam do módulo em "alterar".
- **Rotina:** `resumo_do_dia`, `movimentar_estoque`, `listar_movimentacoes_estoque` e os atalhos (prompts) `abrir_os` e `fechar_o_dia`.

Uma criação ou envio idêntico repetido em menos de 1 minuto não é gravado de novo. Argumento desconhecido é recusado.

O resto deste arquivo é sobre o MCP local, que roda no seu computador.

## Antes

1. No `.env` do Map-OS: `API_ENABLED=true` e `API_JWT_KEY` com pelo menos 32 caracteres (veja `docs/api-autenticacao.md`).
2. Em **Configurações → MCP (Claude)**, crie uma chave: escolha o nível (somente leitura, com alterações ou com exclusão) e o usuário pelo qual ela age. A chave aparece uma única vez e pode ser revogada a qualquer momento. De preferência, use um usuário só para o MCP, com o mínimo de permissões.
3. Instale: `cd mcp && npm ci` (Node 22 ou mais novo).

## Configuração

| Variável | Para quê |
|---|---|
| `MAPOS_URL` | Endereço do sistema, ex.: `https://empresa.com.br/mapos/`. `http` só em localhost. |
| `MAPOS_CHAVE` | Chave criada em Configurações → MCP. |
| `MAPOS_EMAIL`, `MAPOS_SENHA` | Alternativa à chave (não funciona com 2FA). |
| `MAPOS_PASTA_DOWNLOADS` | Onde salvar os PDFs. Padrão: `Downloads/mapos`. |
| `MAPOS_PERMITIR_ALTERACOES` | `true` libera criar, alterar e faturar. Sem ela, só leitura. |
| `MAPOS_PERMITIR_EXCLUSAO` | `true` (junto com a anterior) libera excluir OS e itens. Não tem como desfazer. |

### Claude Code

```sh
claude mcp add mapos --env MAPOS_URL=https://empresa.com.br/mapos/ --env MAPOS_CHAVE=mapos_SUA_CHAVE -- node /caminho/do/mapos/mcp/server.mjs
```

### Claude Desktop

Em Configurações → Desenvolvedor → Editar configuração (`claude_desktop_config.json`):

```json
{
  "mcpServers": {
    "mapos": {
      "command": "node",
      "args": ["C:\\caminho\\do\\mapos\\mcp\\server.mjs"],
      "env": {
        "MAPOS_URL": "https://empresa.com.br/mapos/",
        "MAPOS_CHAVE": "mapos_SUA_CHAVE"
      }
    }
  }
}
```

A chave fica em texto nesse arquivo de configuração: dê a ela só o nível necessário e revogue se o computador for perdido. Desativar o usuário também derruba a chave; trocar a senha dele, não.

## Exemplos de pedido

- "Baixe o PDF da OS 152."
- "Quais OS estão aguardando peças?"
- "Crie uma OS para o cliente João, equipamento câmera IP, sem imagem." (com alterações liberadas)

Os dados consultados (nomes, documentos e telefones de clientes) são enviados ao Claude para responder.

## Testes

`npm test`
