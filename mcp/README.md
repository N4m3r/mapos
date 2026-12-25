# MCP do Map-OS

Conecta o Claude ao Map-OS pela API v1: consultar clientes, OS, produtos e serviços, baixar o PDF da OS e, se você permitir, criar, atualizar, faturar e excluir OS.

No sistema, **Configurações → MCP (Claude)** mostra estas instruções com o endereço já preenchido.

## Antes

1. No `.env` do Map-OS: `API_ENABLED=true` e `API_JWT_KEY` com pelo menos 32 caracteres (veja `docs/api-autenticacao.md`).
2. Crie um usuário só para o MCP, num grupo com as permissões que ele precisa (`vOs`, `vCliente`, `vProduto`, `vServico`; para gravar, `aOs` e `eOs`; para excluir, `dOs`). O MCP não pede código de 2FA, então essa conta não pode ter 2FA ativo.
3. Instale: `cd mcp && npm ci` (Node 22 ou mais novo).

## Configuração

| Variável | Para quê |
|---|---|
| `MAPOS_URL` | Endereço do sistema, ex.: `https://empresa.com.br/mapos/`. `http` só em localhost. |
| `MAPOS_EMAIL`, `MAPOS_SENHA` | Usuário do MCP. |
| `MAPOS_PASTA_DOWNLOADS` | Onde salvar os PDFs. Padrão: `Downloads/mapos`. |
| `MAPOS_PERMITIR_ALTERACOES` | `true` libera criar, alterar e faturar. Sem ela, só leitura. |
| `MAPOS_PERMITIR_EXCLUSAO` | `true` (junto com a anterior) libera excluir OS e itens. Não tem como desfazer. |

### Claude Code

```sh
claude mcp add mapos --env MAPOS_URL=https://empresa.com.br/mapos/ --env MAPOS_EMAIL=mcp@empresa.com.br --env MAPOS_SENHA=SUA_SENHA -- node /caminho/do/mapos/mcp/server.mjs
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
        "MAPOS_EMAIL": "mcp@empresa.com.br",
        "MAPOS_SENHA": "SUA_SENHA"
      }
    }
  }
}
```

A senha fica em texto nesse arquivo de configuração: por isso o usuário próprio, com o mínimo de permissões.

## Exemplos de pedido

- "Baixe o PDF da OS 152."
- "Quais OS estão aguardando peças?"
- "Crie uma OS para o cliente João, equipamento câmera IP, sem imagem." (com alterações liberadas)

Os dados consultados (nomes, documentos e telefones de clientes) são enviados ao Claude para responder.

## Testes

`npm test`
