<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/api_chave_helper.php';
require_once __DIR__ . '/mcp_modulos_helper.php';
require_once __DIR__ . '/mcp_extras_helper.php';

/*
 * MCP remoto (api/v1/mcp): catálogo de ferramentas e protocolo JSON-RPC, sem
 * banco e sem HTTP. Cada ferramenta declara o método e o recurso da API que
 * ela equivale, para o nível da chave valer igual (apiChavePermite()).
 * As ferramentas que o MCP local (mcp/server.mjs) também tem usam os mesmos
 * nomes e argumentos; cadastro e edição só existem aqui.
 */
if (! defined('MCP_VERSOES')) {
    define('MCP_VERSOES', ['2025-11-25', '2025-06-18', '2025-03-26']);
    define('MCP_STATUS_OS', ['Aberto', 'Orçamento', 'Negociação', 'Aprovado', 'Aguardando Peças', 'Em Andamento', 'Finalizado', 'Cancelado', 'Não Realizado']);
    define('MCP_FORMAS_PAGAMENTO', ['Dinheiro', 'Pix', 'Cartão de Crédito', 'Cartão de Débito', 'Boleto', 'Depósito', 'Cheque']);
}

if (! function_exists('mcpFerramentas')) {
    /** @return array<string, array{descricao: string, metodo: string, recurso: string, campos: array, obrigatorios: list<string>}> */
    function mcpFerramentas(): array
    {
        $id = ['type' => 'integer', 'minimum' => 1];
        $busca = ['type' => 'string', 'maxLength' => 100];
        $pagina = ['type' => 'integer', 'minimum' => 0, 'description' => 'Página, começando em 0 (20 por página)'];
        $data = ['type' => 'string', 'description' => 'dd/mm/aaaa'];
        $texto = ['type' => 'string'];
        $preco = ['type' => 'number', 'minimum' => 0];
        $confirmar = ['type' => 'boolean', 'const' => true, 'description' => 'Envie true só depois que o usuário confirmar esta ação específica'];

        $f = static fn (string $descricao, string $metodo, string $recurso, array $campos, array $obrigatorios = []): array => compact('descricao', 'metodo', 'recurso', 'campos', 'obrigatorios');
        $listagem = ['busca' => $busca, 'pagina' => $pagina];

        $ate = static fn (int $max): array => ['type' => 'string', 'maxLength' => $max];
        $valor = ['type' => 'number', 'minimum' => 0, 'maximum' => 99999999.99];
        $quantia = ['type' => 'integer', 'minimum' => 0, 'maximum' => 999999999];
        $pessoa = [
            'nome' => $ate(255),
            'documento' => $ate(20) + ['description' => 'CPF ou CNPJ'],
            'telefone' => $ate(20),
            'celular' => $ate(20),
            'email' => $ate(100),
            'rua' => $ate(70),
            'numero' => $ate(15),
            'bairro' => $ate(45),
            'cidade' => $ate(45),
            'estado' => $ate(2) + ['description' => 'Sigla (UF)'],
            'cep' => $ate(20),
            'complemento' => $ate(45),
        ];
        $produto = [
            'descricao' => $ate(80),
            'unidade' => $ate(10) + ['description' => 'Sem ela, UN'],
            'precoCompra' => $valor,
            'precoVenda' => $valor,
            'estoque' => $quantia,
            'estoqueMinimo' => $quantia,
            'codDeBarra' => $ate(70),
        ];
        $servico = ['nome' => $ate(45), 'descricao' => $ate(45), 'preco' => $valor];

        return mcpFerramentasDosModulos() + mcpFerramentasExtras() + [
            'buscar_clientes' => $f('Busca clientes por nome, documento, telefone ou e-mail.', 'get', 'clientes', $listagem),
            'ver_cliente' => $f('Dados de um cliente e as OS dele.', 'get', 'clientes', ['id' => $id], ['id']),
            'listar_os' => $f('Lista ordens de serviço, com filtros opcionais.', 'get', 'os', ['busca' => $busca, 'status' => ['type' => 'string', 'enum' => [...MCP_STATUS_OS, 'Faturado']], 'de' => $data, 'ate' => $data, 'pagina' => $pagina]),
            'ver_os' => $f('Detalhes de uma OS: cliente, itens, anotações, anexos e totais.', 'get', 'os', ['id' => $id], ['id']),
            'buscar_produtos' => $f('Busca produtos do cadastro, com preço e estoque.', 'get', 'produtos', $listagem),
            'buscar_servicos' => $f('Busca serviços do cadastro, com preço.', 'get', 'servicos', $listagem),
            'criar_cliente' => $f('Cadastra um cliente. Se já houver um com o mesmo CPF/CNPJ, e-mail ou nome, não cria e devolve o existente.', 'post', 'clientes', $pessoa, ['nome']),
            'criar_fornecedor' => $f('Cadastra um fornecedor (no cadastro de clientes, marcado como fornecedor). Se já houver cadastro com o mesmo CPF/CNPJ, e-mail ou nome, não cria e devolve o existente.', 'post', 'clientes', $pessoa, ['nome']),
            'criar_produto' => $f('Cadastra um produto. Se já houver um com o mesmo código de barras ou descrição, não cria e devolve o existente.', 'post', 'produtos', $produto, ['descricao']),
            'criar_servico' => $f('Cadastra um serviço. Se já houver um com o mesmo nome, não cria e devolve o existente.', 'post', 'servicos', $servico, ['nome']),
            'editar_cliente' => $f('Altera os dados de um cliente. Só os campos enviados mudam.', 'put', 'clientes', ['id' => $id] + $pessoa, ['id']),
            'editar_fornecedor' => $f('Altera os dados de um fornecedor. Só os campos enviados mudam.', 'put', 'clientes', ['id' => $id] + $pessoa, ['id']),
            'editar_produto' => $f('Altera um produto do cadastro, inclusive preços e estoque. Só os campos enviados mudam. OS já lançadas mantêm o preço.', 'put', 'produtos', ['id' => $id] + $produto, ['id']),
            'editar_servico' => $f('Altera um serviço do cadastro, inclusive o preço. Só os campos enviados mudam. OS já lançadas mantêm o preço.', 'put', 'servicos', ['id' => $id] + $servico, ['id']),
            'editar_item_produto_os' => $f('Muda a quantidade ou o preço de um produto dentro de uma OS (item_id mostrado por ver_os) e ajusta o estoque. Remove o desconto aplicado ao total da OS. Não altera o cadastro.', 'put', 'os', ['os_id' => $id, 'item_id' => $id, 'quantidade' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 999999], 'preco' => $valor], ['os_id', 'item_id']),
            'baixar_pdf_os' => $f('Gera um link para baixar o PDF da OS, no mesmo layout da impressão. O link vale por 10 minutos; entregue-o ao usuário como está.', 'get', 'os', ['id' => $id], ['id']),
            'criar_os' => $f('Cria uma OS. Pode disparar e-mail ao cliente, conforme a configuração do sistema.', 'post', 'os', [
                'clientes_id' => $id,
                'usuarios_id' => $id + ['description' => 'Responsável; sem ele, o usuário da chave'],
                'dataInicial' => $data,
                'dataFinal' => $data,
                'status' => ['type' => 'string', 'enum' => MCP_STATUS_OS],
                'descricaoProduto' => $texto + ['description' => 'Equipamento'],
                'defeito' => $texto,
                'observacoes' => $texto,
                'laudoTecnico' => $texto,
                'garantia' => $texto,
            ], ['clientes_id', 'dataInicial']),
            'mudar_status_os' => $f('Muda o status de uma OS (cancelar devolve o estoque). Pode disparar e-mail ao cliente. Não fatura.', 'put', 'os', ['id' => $id, 'status' => ['type' => 'string', 'enum' => MCP_STATUS_OS]], ['id', 'status']),
            'adicionar_anotacao_os' => $f('Acrescenta uma anotação à OS.', 'post', 'os', ['id' => $id, 'anotacao' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 255]], ['id', 'anotacao']),
            'adicionar_produto_os' => $f('Lança um produto na OS e baixa o estoque.', 'post', 'os', ['id' => $id, 'produto_id' => $id, 'quantidade' => ['type' => 'integer', 'minimum' => 1], 'preco' => $preco], ['id', 'produto_id', 'quantidade', 'preco']),
            'adicionar_servico_os' => $f('Lança um serviço na OS.', 'post', 'os', ['id' => $id, 'servico_id' => $id, 'quantidade' => ['type' => 'number', 'exclusiveMinimum' => 0], 'preco' => $preco], ['id', 'servico_id', 'quantidade', 'preco']),
            'faturar_os' => $f('Fatura a OS: cria o lançamento no financeiro e muda o status para Faturado. O valor vem dos itens da OS. Peça confirmação antes.', 'post', 'os', [
                'id' => $id,
                'vencimento' => $data,
                'forma_pagamento' => ['type' => 'string', 'enum' => MCP_FORMAS_PAGAMENTO],
                'recebido' => ['type' => 'boolean', 'description' => 'Já foi pago'],
                'data_recebimento' => $data,
                'descricao' => ['type' => 'string', 'maxLength' => 255],
                'confirmar' => $confirmar,
            ], ['id', 'vencimento', 'forma_pagamento', 'confirmar']),
            'excluir_os' => $f('Exclui a OS com itens, anexos, anotações e a fatura em aberto. NÃO tem como desfazer. Recusada se o pagamento já foi baixado. Mostre a OS ao usuário e peça confirmação antes.', 'delete', 'os', ['id' => $id, 'confirmar' => $confirmar], ['id', 'confirmar']),
            'excluir_item_os' => $f('Remove um produto, serviço ou anotação da OS (use os ids mostrados por ver_os). Não tem como desfazer. Peça confirmação antes.', 'delete', 'os', ['id' => $id, 'tipo' => ['type' => 'string', 'enum' => ['produto', 'servico', 'anotacao']], 'item_id' => $id, 'confirmar' => $confirmar], ['id', 'tipo', 'item_id', 'confirmar']),
        ];
    }
}

if (! function_exists('mcpFerramentasPermitidas')) {
    /** As ferramentas que os níveis por módulo da chave alcançam. */
    function mcpFerramentasPermitidas(array $modulos): array
    {
        return array_filter(mcpFerramentas(), static fn (array $f): bool => apiChaveAlcanca($modulos, $f['recurso'], $f['metodo']));
    }
}

if (! function_exists('mcpValidarArgumentos')) {
    /**
     * Confere os argumentos contra o esquema da ferramenta. Só passam os campos
     * declarados; campo desconhecido é recusado, para um erro de digitação não
     * virar uma ação incompleta.
     *
     * @return array{0: array, 1: ?string} argumentos e erro
     */
    function mcpValidarArgumentos(array $ferramenta, array $argumentos): array
    {
        $limpos = [];
        $estranhos = array_diff_key($argumentos, $ferramenta['campos']);
        if ($estranhos !== []) {
            return [[], 'Campo desconhecido: ' . implode(', ', array_keys($estranhos)) . '.'];
        }
        foreach ($ferramenta['campos'] as $nome => $regra) {
            $valor = $argumentos[$nome] ?? null;
            if ($valor === null) {
                if (in_array($nome, $ferramenta['obrigatorios'], true)) {
                    return [[], "Informe o campo {$nome}."];
                }

                continue;
            }

            $valido = match ($regra['type']) {
                'integer' => is_int($valor),
                'number' => is_int($valor) || is_float($valor),
                'boolean' => is_bool($valor),
                default => is_string($valor),
            };
            $valido = $valido
                && (! isset($regra['const']) || $valor === $regra['const'])
                && (! isset($regra['enum']) || in_array($valor, $regra['enum'], true))
                && (! isset($regra['minimum']) || $valor >= $regra['minimum'])
                && (! isset($regra['maximum']) || $valor <= $regra['maximum'])
                && (! isset($regra['exclusiveMinimum']) || $valor > $regra['exclusiveMinimum'])
                && (! isset($regra['minLength']) || mb_strlen($valor) >= $regra['minLength'])
                && (! isset($regra['maxLength']) || mb_strlen($valor) <= $regra['maxLength']);
            if (! $valido) {
                return [[], "Valor inválido no campo {$nome}."];
            }
            $limpos[$nome] = $valor;
        }

        return [$limpos, null];
    }
}

if (! function_exists('mcpDataBr')) {
    /** dd/mm/aaaa a partir de aaaa-mm-dd ou dd/mm/aaaa; null se não for uma data depois de 1970. */
    function mcpDataBr(?string $valor): ?string
    {
        $texto = trim((string) $valor);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $texto, $p)) {
            [, $ano, $mes, $dia] = $p;
        } elseif (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $texto, $p)) {
            [, $dia, $mes, $ano] = $p;
        } else {
            return null;
        }

        return (int) $ano > 1970 && checkdate((int) $mes, (int) $dia, (int) $ano) ? "{$dia}/{$mes}/{$ano}" : null;
    }
}

if (! function_exists('mcpOrigemPermitida')) {
    /** Sem Origin (chamada de servidor) passa; de navegador, só o próprio sistema e o Claude. */
    function mcpOrigemPermitida(?string $origem, string $urlDoSistema): bool
    {
        if ($origem === null || $origem === '') {
            return true;
        }
        $hosts = [parse_url($urlDoSistema, PHP_URL_HOST), 'claude.ai', 'claude.com'];

        return in_array(parse_url($origem, PHP_URL_HOST), $hosts, true);
    }
}

if (! function_exists('mcpLinkAssinar')) {
    /**
     * Passe de um download: diz qual OS e qual chave, até quando. Assinado, para
     * o link não poder ser trocado por outra OS nem esticado.
     */
    function mcpLinkAssinar(int $osId, int $chaveId, int $expira, string $segredo): string
    {
        $dados = "{$osId}.{$chaveId}.{$expira}";

        return $dados . '.' . hash_hmac('sha256', "mcp-pdf|{$dados}", $segredo);
    }
}

if (! function_exists('mcpLinkLer')) {
    /** @return ?array{os: int, chave: int} null se o passe é inválido ou venceu */
    function mcpLinkLer(string $passe, int $agora, string $segredo): ?array
    {
        if ($segredo === '' || ! preg_match('/^(\d+)\.(\d+)\.(\d+)\.[0-9a-f]{64}$/', $passe, $p)) {
            return null;
        }
        if ((int) $p[3] < $agora || ! hash_equals(mcpLinkAssinar((int) $p[1], (int) $p[2], (int) $p[3], $segredo), $passe)) {
            return null;
        }

        return ['os' => (int) $p[1], 'chave' => (int) $p[2]];
    }
}

if (! function_exists('mcpResponder')) {
    /**
     * Trata uma mensagem JSON-RPC. Devolve null para notificações e respostas do
     * cliente, que não têm resposta (HTTP 202).
     *
     * @param  mixed  $mensagem  corpo já decodificado
     * @param  callable(string, array): array{0: bool, 1: mixed}  $executar  ferramenta e argumentos já validados; devolve [deu certo, resultado ou motivo]
     */
    function mcpResponder($mensagem, array $modulos, callable $executar): ?array
    {
        $erro = static fn ($id, int $codigo, string $texto): array => ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $codigo, 'message' => $texto]];
        if (! is_array($mensagem) || ($mensagem['jsonrpc'] ?? null) !== '2.0') {
            return $erro(null, -32600, 'Requisição JSON-RPC inválida.');
        }

        $metodo = $mensagem['method'] ?? null;
        if (! is_string($metodo) || ! array_key_exists('id', $mensagem)) {
            return null;
        }
        $id = $mensagem['id'];
        $parametros = is_array($mensagem['params'] ?? null) ? $mensagem['params'] : [];
        $ok = static fn (array|object $resultado): array => ['jsonrpc' => '2.0', 'id' => $id, 'result' => $resultado];

        switch ($metodo) {
            case 'initialize':
                $pedida = $parametros['protocolVersion'] ?? null;

                return $ok([
                    'protocolVersion' => in_array($pedida, MCP_VERSOES, true) ? $pedida : MCP_VERSOES[0],
                    'capabilities' => ['tools' => new stdClass(), 'prompts' => new stdClass()],
                    'serverInfo' => ['name' => 'mapos', 'version' => '1.0.0'],
                ]);
            case 'ping':
                return $ok(new stdClass());
            case 'prompts/list':
                $prompts = [];
                foreach (mcpPrompts() as $nome => $p) {
                    $prompts[] = ['name' => $nome, 'description' => $p['descricao']];
                }

                return $ok(['prompts' => $prompts]);
            case 'prompts/get':
                $nome = $parametros['name'] ?? null;
                $p = is_string($nome) ? (mcpPrompts()[$nome] ?? null) : null;

                return $p === null ? $erro($id, -32602, 'Atalho desconhecido.') : $ok([
                    'description' => $p['descricao'],
                    'messages' => [['role' => 'user', 'content' => ['type' => 'text', 'text' => $p['texto']]]],
                ]);
            case 'tools/list':
                $lista = [];
                foreach (mcpFerramentasPermitidas($modulos) as $nome => $f) {
                    $esquema = ['type' => 'object', 'properties' => $f['campos'] ?: new stdClass()];
                    if ($f['obrigatorios'] !== []) {
                        $esquema['required'] = $f['obrigatorios'];
                    }
                    $lista[] = [
                        'name' => $nome,
                        'description' => $f['descricao'],
                        'inputSchema' => $esquema,
                        'annotations' => ['readOnlyHint' => $f['metodo'] === 'get', 'destructiveHint' => $f['metodo'] === 'delete'],
                    ];
                }

                return $ok(['tools' => $lista]);
            case 'tools/call':
                $nome = $parametros['name'] ?? null;
                $ferramenta = is_string($nome) ? (mcpFerramentasPermitidas($modulos)[$nome] ?? null) : null;
                if ($ferramenta === null) {
                    return $erro($id, -32602, 'Ferramenta desconhecida ou fora do nível desta chave.');
                }
                [$argumentos, $invalido] = mcpValidarArgumentos($ferramenta, is_array($parametros['arguments'] ?? null) ? $parametros['arguments'] : []);
                [$certo, $saida] = $invalido === null ? $executar($nome, $argumentos) : [false, $invalido];

                return $ok([
                    'content' => $saida instanceof McpConteudo ? $saida->blocos : [['type' => 'text', 'text' => is_string($saida) ? $saida : (string) json_encode($saida, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)]],
                    'isError' => ! $certo,
                ]);
            default:
                return $erro($id, -32601, 'Método não suportado.');
        }
    }
}
