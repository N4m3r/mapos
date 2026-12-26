<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * Catálogo do MCP para financeiro, vendas, garantias, projetos, contratos,
 * agenda e administração. Mesmo formato de mcpFerramentas(): o recurso é o
 * módulo da chave e o método define o nível (get lê, post/put altera, delete
 * exclui). Administração só tem leitura.
 */
if (! function_exists('mcpFerramentasDosModulos')) {
    function mcpFerramentasDosModulos(): array
    {
        $id = ['type' => 'integer', 'minimum' => 1];
        $busca = ['type' => 'string', 'maxLength' => 100];
        $pagina = ['type' => 'integer', 'minimum' => 0, 'description' => 'Página, começando em 0'];
        $data = ['type' => 'string', 'description' => 'dd/mm/aaaa'];
        $ate = static fn (int $max): array => ['type' => 'string', 'maxLength' => $max];
        $um = static fn (array $lista): array => ['type' => 'string', 'enum' => $lista];
        $valor = ['type' => 'number', 'minimum' => 0, 'maximum' => 99999999.99];
        $sim = ['type' => 'boolean'];
        $confirmar = ['type' => 'boolean', 'const' => true, 'description' => 'Envie true só depois que o usuário confirmar esta ação específica'];
        $lista = ['busca' => $busca, 'pagina' => $pagina];
        $f = static fn (string $descricao, string $metodo, string $recurso, array $campos, array $obrigatorios = []): array => compact('descricao', 'metodo', 'recurso', 'campos', 'obrigatorios');
        $excluir = static fn (string $descricao, string $modulo): array => $f($descricao . ' Não tem como desfazer. Peça confirmação antes.', 'delete', $modulo, ['id' => $id, 'confirmar' => $confirmar], ['id', 'confirmar']);

        $lancamento = [
            'tipo' => $um(['receita', 'despesa']),
            'descricao' => $ate(255),
            'cliente_fornecedor' => $ate(255),
            'clientes_id' => $id,
            'valor' => $valor,
            'desconto' => $valor + ['description' => 'Desconto em reais'],
            'data_vencimento' => $data,
            'pago' => $sim,
            'data_pagamento' => $data,
            'forma_pagamento' => $um(MCP_FORMAS_PAGAMENTO),
            'observacoes' => $ate(2000),
        ];
        $venda = [
            'clientes_id' => $id,
            'usuarios_id' => $id + ['description' => 'Vendedor; sem ele, o usuário da chave'],
            'status' => $um(MCP_STATUS_OS),
            'dataVenda' => $data,
            'garantia' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 9999, 'description' => 'Dias'],
            'observacoes' => $ate(5000),
            'observacoes_cliente' => $ate(5000),
        ];
        $garantia = ['refGarantia' => $ate(15), 'textoGarantia' => $ate(20000)];
        $statusObra = $um(['planejamento', 'em_execucao', 'paralisada', 'concluida', 'entregue', 'cancelada']);
        $obra = [
            'codigo' => $ate(30), 'nome' => $ate(150), 'clientes_id' => $id, 'tipo_obra' => $ate(50), 'status' => $statusObra,
            'valor_contrato' => $valor, 'cep' => $ate(10), 'logradouro' => $ate(150), 'numero' => $ate(15), 'complemento' => $ate(80),
            'bairro' => $ate(80), 'cidade' => $ate(80), 'uf' => $ate(2),
            'data_inicio_prevista' => $data, 'data_fim_prevista' => $data, 'data_inicio_real' => $data, 'data_fim_real' => $data,
            'observacoes' => $ate(5000),
        ];
        $statusContrato = $um(['ativo', 'suspenso', 'encerrado']);
        $contrato = [
            'codigo' => $ate(30), 'clientes_id' => $id, 'descricao' => $ate(255), 'tipo' => $ate(20), 'valor' => $valor,
            'dia_vencimento' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 31],
            'data_inicio' => $data, 'data_fim' => $data, 'status' => $statusContrato, 'observacoes' => $ate(5000),
        ];

        return [
            'listar_lancamentos' => $f('Lista lançamentos do financeiro e os totais do filtro.', 'get', 'financeiro', $lista + ['tipo' => $um(['receita', 'despesa']), 'status' => $um(['pendente', 'pago', 'vencido']), 'de' => $data, 'ate' => $data]),
            'ver_lancamento' => $f('Dados de um lançamento.', 'get', 'financeiro', ['id' => $id], ['id']),
            'criar_lancamento' => $f('Cria uma receita ou despesa, à vista ou parcelada.', 'post', 'financeiro', $lancamento + ['parcelas' => ['type' => 'integer', 'minimum' => 1], 'entrada' => $valor, 'data_entrada' => $data], ['tipo', 'descricao', 'cliente_fornecedor', 'valor', 'data_vencimento']),
            'editar_lancamento' => $f('Altera um lançamento. Só os campos enviados mudam.', 'put', 'financeiro', ['id' => $id] + $lancamento, ['id']),
            'baixar_lancamento' => $f('Dá baixa (marca como pago) em um lançamento. Peça confirmação antes.', 'put', 'financeiro', ['id' => $id, 'forma_pagamento' => $um(MCP_FORMAS_PAGAMENTO), 'data_pagamento' => $data, 'confirmar' => $confirmar], ['id', 'forma_pagamento', 'confirmar']),
            'excluir_lancamento' => $excluir('Exclui um lançamento; a venda ou OS faturada por ele volta a não faturada.', 'financeiro'),
            'listar_cobrancas' => $f('Lista cobranças (boletos e Pix).', 'get', 'cobrancas', $lista),
            'ver_cobranca' => $f('Dados de uma cobrança.', 'get', 'cobrancas', ['id' => $id], ['id']),

            'listar_vendas' => $f('Lista vendas, com filtros opcionais.', 'get', 'vendas', $lista + ['status' => $um([...MCP_STATUS_OS, 'Faturado']), 'de' => $data, 'ate' => $data]),
            'ver_venda' => $f('Venda com produtos e totais.', 'get', 'vendas', ['id' => $id], ['id']),
            'criar_venda' => $f('Cria uma venda (sem produtos).', 'post', 'vendas', $venda, ['clientes_id']),
            'editar_venda' => $f('Altera os dados de uma venda; cancelar devolve o estoque. Só os campos enviados mudam.', 'put', 'vendas', ['id' => $id] + $venda, ['id']),
            'adicionar_produto_venda' => $f('Lança um produto na venda e baixa o estoque. Remove o desconto da venda.', 'post', 'vendas', ['id' => $id, 'produto_id' => $id, 'quantidade' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 999999], 'preco' => $valor], ['id', 'produto_id', 'quantidade', 'preco']),
            'faturar_venda' => $f('Fatura a venda: cria a receita no financeiro. Peça confirmação antes.', 'post', 'vendas', ['id' => $id, 'vencimento' => $data, 'forma_pagamento' => $um(MCP_FORMAS_PAGAMENTO), 'recebido' => $sim, 'data_recebimento' => $data, 'descricao' => $ate(255), 'confirmar' => $confirmar], ['id', 'vencimento', 'forma_pagamento', 'confirmar']),
            'excluir_item_venda' => $f('Remove um produto da venda (item_id mostrado por ver_venda) e devolve o estoque. Peça confirmação antes.', 'delete', 'vendas', ['id' => $id, 'item_id' => $id, 'confirmar' => $confirmar], ['id', 'item_id', 'confirmar']),
            'excluir_venda' => $excluir('Exclui a venda, os itens e a fatura em aberto, devolvendo o estoque.', 'vendas'),

            'listar_garantias' => $f('Lista os termos de garantia.', 'get', 'garantias', $lista),
            'ver_garantia' => $f('Texto de um termo de garantia.', 'get', 'garantias', ['id' => $id], ['id']),
            'criar_garantia' => $f('Cria um termo de garantia.', 'post', 'garantias', $garantia, ['textoGarantia']),
            'editar_garantia' => $f('Altera um termo de garantia.', 'put', 'garantias', ['id' => $id] + $garantia, ['id']),
            'excluir_garantia' => $excluir('Exclui um termo de garantia que nenhuma OS usa.', 'garantias'),

            'listar_agenda' => $f('OS agendadas em um período.', 'get', 'os', ['de' => $data, 'ate' => $data], ['de', 'ate']),

            'listar_obras' => $f('Lista os projetos (obras).', 'get', 'obras', $lista + ['status' => $statusObra]),
            'ver_obra' => $f('Projeto com etapas e OS vinculadas.', 'get', 'obras', ['id' => $id], ['id']),
            'criar_obra' => $f('Cria um projeto.', 'post', 'obras', $obra, ['nome']),
            'editar_obra' => $f('Altera um projeto. Só os campos enviados mudam. Não envia e-mail de conclusão.', 'put', 'obras', ['id' => $id] + $obra, ['id']),

            'listar_contratos' => $f('Lista contratos.', 'get', 'contratos', $lista + ['status' => $statusContrato]),
            'ver_contrato' => $f('Contrato com SLA e OS.', 'get', 'contratos', ['id' => $id], ['id']),
            'criar_contrato' => $f('Cria um contrato.', 'post', 'contratos', $contrato, ['descricao']),
            'editar_contrato' => $f('Altera um contrato. Só os campos enviados mudam.', 'put', 'contratos', ['id' => $id] + $contrato, ['id']),
            'faturar_contrato' => $f('Gera a mensalidade do contrato como receita a receber (competência mm/aaaa). Peça confirmação antes.', 'post', 'contratos', ['id' => $id, 'competencia' => $ate(7), 'confirmar' => $confirmar], ['id', 'confirmar']),
            'excluir_contrato' => $excluir('Exclui o contrato; as OS são mantidas e desvinculadas.', 'contratos'),

            'listar_usuarios' => $f('Lista os usuários do sistema (somente leitura, sem senhas).', 'get', 'administracao', ['pagina' => $pagina]),
            'listar_grupos_permissao' => $f('Grupos de permissão e o que cada um pode (somente leitura).', 'get', 'administracao', []),
            'ver_configuracoes' => $f('Configurações gerais do sistema, sem chaves nem senhas (somente leitura).', 'get', 'administracao', []),
            'listar_auditoria' => $f('Registro de ações dos usuários (somente leitura).', 'get', 'administracao', ['pagina' => $pagina]),
        ];
    }
}
