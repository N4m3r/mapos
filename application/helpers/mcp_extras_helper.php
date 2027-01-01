<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Catálogo do MCP para documentos (anexos, fatura, nota fiscal), complementos
 * da OS, envios ao cliente, rotina do dia e estoque, e os atalhos (prompts).
 * Mesmo formato de mcpFerramentas().
 */
if (! class_exists('McpConteudo', false)) {
    /** Resultado que vai como blocos do MCP (texto e imagem), sem virar JSON. */
    final class McpConteudo
    {
        /** @param list<array<string, string>> $blocos */
        public function __construct(public array $blocos)
        {
        }
    }
}

if (! function_exists('mcpFerramentasExtras')) {
    function mcpFerramentasExtras(): array
    {
        $id = ['type' => 'integer', 'minimum' => 1];
        $pagina = ['type' => 'integer', 'minimum' => 0, 'description' => 'Página, começando em 0'];
        $data = ['type' => 'string', 'description' => 'dd/mm/aaaa'];
        $ate = static fn (int $max): array => ['type' => 'string', 'maxLength' => $max];
        $um = static fn (array $lista): array => ['type' => 'string', 'enum' => $lista];
        $confirmar = ['type' => 'boolean', 'const' => true, 'description' => 'Envie true só depois que o usuário confirmar esta ação específica'];
        $f = static fn (string $descricao, string $metodo, string $recurso, array $campos, array $obrigatorios = []): array => compact('descricao', 'metodo', 'recurso', 'campos', 'obrigatorios');

        return [
            'listar_documentos' => $f('Documentos de uma OS ou venda: anexos, fatura (lançamento e cobranças com link de boleto/Pix) e notas fiscais. Informe os_id ou venda_id.', 'get', 'os', ['os_id' => $id, 'venda_id' => $id]),
            'abrir_anexo_os' => $f('Traz um anexo da OS para a conversa: imagem e texto aparecem direto; outros formatos vêm como link que vale 10 minutos.', 'get', 'os', ['os_id' => $id, 'anexo_id' => $id], ['os_id', 'anexo_id']),
            'abrir_nota_fiscal' => $f('Dados de uma nota fiscal (lidos do XML) e links para o PDF e o XML, válidos por 10 minutos. O id vem de listar_documentos.', 'get', 'os', ['nota_id' => $id], ['nota_id']),

            'editar_os' => $f('Altera os textos, as datas, o responsável ou o técnico de uma OS aberta. Só os campos enviados mudam. Não muda status nem envia aviso.', 'put', 'os', [
                'id' => $id,
                'descricaoProduto' => $ate(5000) + ['description' => 'Equipamento'],
                'defeito' => $ate(5000),
                'laudoTecnico' => $ate(5000),
                'observacoes' => $ate(5000),
                'garantia' => $ate(45),
                'dataInicial' => $data,
                'dataFinal' => $data,
                'usuarios_id' => $id + ['description' => 'Responsável'],
                'tecnico_id' => $id + ['description' => 'Técnico de campo'],
            ], ['id']),
            'agendar_os' => $f('Marca a data e a hora do atendimento de uma OS. Sem data_hora, remove o agendamento.', 'put', 'os', ['id' => $id, 'data_hora' => ['type' => 'string', 'description' => 'dd/mm/aaaa HH:MM']], ['id']),
            'aplicar_desconto_os' => $f('Aplica desconto no total da OS (valor 0 remove).', 'put', 'os', ['id' => $id, 'tipo' => $um(['real', 'porcento']), 'valor' => ['type' => 'number', 'minimum' => 0, 'maximum' => 99999999.99]], ['id', 'tipo', 'valor']),
            'editar_item_servico_os' => $f('Muda a quantidade ou o preço de um serviço dentro de uma OS (item_id mostrado por ver_os). Remove o desconto do total.', 'put', 'os', ['os_id' => $id, 'item_id' => $id, 'quantidade' => ['type' => 'number', 'exclusiveMinimum' => 0, 'maximum' => 999999], 'preco' => ['type' => 'number', 'minimum' => 0, 'maximum' => 99999999.99]], ['os_id', 'item_id']),
            'anexar_arquivo_os' => $f('Anexa foto ou arquivo à OS. Sem conteudo_base64, devolve um link (10 minutos) para o usuário escolher o arquivo no celular ou computador.', 'post', 'os', ['id' => $id, 'nome' => $ate(150), 'conteudo_base64' => ['type' => 'string', 'maxLength' => 4000000]], ['id']),

            'enviar_os_whatsapp' => $f('Envia ao cliente, por WhatsApp, a mensagem da OS (modelo do sistema).', 'post', 'os', ['id' => $id, 'confirmar' => $confirmar], ['id', 'confirmar']),
            'enviar_os_email' => $f('Coloca na fila o e-mail da OS para o cliente.', 'post', 'os', ['id' => $id, 'confirmar' => $confirmar], ['id', 'confirmar']),
            'link_aprovacao_os' => $f('Gera (ou reaproveita) o link para o cliente aprovar o orçamento da OS. Com enviar_whatsapp, manda o link ao cliente (exige confirmar).', 'post', 'os', ['id' => $id, 'enviar_whatsapp' => ['type' => 'boolean'], 'confirmar' => $confirmar], ['id']),
            'enviar_cobranca_whatsapp' => $f('Envia ao cliente, por WhatsApp, o link de pagamento de uma cobrança.', 'post', 'cobrancas', ['cobranca_id' => $id, 'confirmar' => $confirmar], ['cobranca_id', 'confirmar']),
            'gerar_cobranca' => $f('Gera boleto ou link de pagamento (Pix/cartão, conforme o gateway) para o que ainda não foi cobrado de uma OS ou venda. Cria uma cobrança de verdade no gateway.', 'post', 'cobrancas', [
                'tipo' => $um(['os', 'venda']),
                'id' => $id,
                'forma' => $um(['boleto', 'link']),
                'gateway' => $ate(40) + ['description' => 'Ex.: Cora, Asaas, MercadoPago, GerencianetSdk'],
                'confirmar' => $confirmar,
            ], ['tipo', 'id', 'forma', 'gateway', 'confirmar']),

            'resumo_do_dia' => $f('Resumo de hoje: OS atrasadas, agenda, contas vencidas e a vencer e estoque baixo, conforme o que a chave alcança.', 'get', 'os', []),
            'listar_movimentacoes_estoque' => $f('Histórico de entradas e saídas do estoque.', 'get', 'produtos', ['produto_id' => $id, 'pagina' => $pagina]),
            'movimentar_estoque' => $f('Dá entrada ou saída no estoque, ou acerta o saldo pelo inventário, registrando no histórico.', 'post', 'produtos', ['produto_id' => $id, 'operacao' => $um(['entrada', 'saida', 'inventario']), 'quantidade' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 999999], 'observacao' => $ate(200)], ['produto_id', 'operacao', 'quantidade']),
        ];
    }
}

if (! function_exists('mcpPrompts')) {
    /** @return array<string, array{descricao: string, texto: string}> atalhos oferecidos ao usuário. */
    function mcpPrompts(): array
    {
        return [
            'abrir_os' => [
                'descricao' => 'Abrir uma OS passo a passo',
                'texto' => 'Quero abrir uma OS no Map-OS. Pergunte o cliente, o equipamento e o defeito. Busque o cliente antes e só cadastre se não existir. Mostre o resumo e crie depois que eu confirmar.',
            ],
            'fechar_o_dia' => [
                'descricao' => 'Revisar o que ficou pendente hoje',
                'texto' => 'Use resumo_do_dia no Map-OS e me diga, em poucas linhas, o que precisa de ação: OS atrasadas, agenda, contas vencidas e estoque baixo. Não altere nada sem eu pedir.',
            ],
        ];
    }
}

if (! function_exists('mcpDataHora')) {
    /** aaaa-mm-dd HH:MM:00 a partir de dd/mm/aaaa HH:MM; null se inválida. */
    function mcpDataHora(string $valor): ?string
    {
        if (! preg_match('/^(\d{2})\/(\d{2})\/(\d{4}) ([01]\d|2[0-3]):([0-5]\d)$/', trim($valor), $p) || ! checkdate((int) $p[2], (int) $p[1], (int) $p[3])) {
            return null;
        }

        return "{$p[3]}-{$p[2]}-{$p[1]} {$p[4]}:{$p[5]}:00";
    }
}

if (! function_exists('mcpPasseAssinar')) {
    /** Passe de 10 minutos para um arquivo: tipo, id, chave e validade assinados. */
    function mcpPasseAssinar(string $tipo, int $id, int $chaveId, int $expira, string $segredo): string
    {
        $dados = "{$tipo}.{$id}.{$chaveId}.{$expira}";

        return $dados . '.' . hash_hmac('sha256', "mcp-arquivo|{$dados}", $segredo);
    }
}

if (! function_exists('mcpPasseLer')) {
    /** @return ?array{tipo: string, id: int, chave: int} */
    function mcpPasseLer(string $passe, int $agora, string $segredo): ?array
    {
        if ($segredo === '' || ! preg_match('/^(anexo|notapdf|notaxml|envio)\.(\d+)\.(\d+)\.(\d+)\.[0-9a-f]{64}$/', $passe, $p)) {
            return null;
        }
        if ((int) $p[4] < $agora || ! hash_equals(mcpPasseAssinar($p[1], (int) $p[2], (int) $p[3], (int) $p[4], $segredo), $passe)) {
            return null;
        }

        return ['tipo' => $p[1], 'id' => (int) $p[2], 'chave' => (int) $p[3]];
    }
}
