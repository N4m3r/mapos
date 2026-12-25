#!/usr/bin/env node
// Servidor MCP (stdio) do Map-OS. Ver README.md.
import { McpServer } from '@modelcontextprotocol/sdk/server/mcp.js';
import { StdioServerTransport } from '@modelcontextprotocol/sdk/server/stdio.js';
import { z } from 'zod';
import { criarCliente, lerConfig, FORMAS_PAGAMENTO, STATUS_OS } from './mapos.mjs';

export function criarServidor(config, mapos = criarCliente(config)) {
    const servidor = new McpServer({ name: 'mapos', version: '1.0.0' });

    const id = z.number().int().positive();
    const busca = z.string().max(100).optional();
    const pagina = z.number().int().min(0).optional().describe('Página, começando em 0 (20 por página)');
    const data = z.string().describe('dd/mm/aaaa');

    function ferramenta(nome, descricao, esquema, acao, altera = false, exclui = false) {
        if ((altera && !config.permitirAlteracoes) || (exclui && !config.permitirExclusao)) {
            return;
        }
        servidor.registerTool(
            nome,
            { description: descricao, inputSchema: esquema, annotations: { readOnlyHint: !altera, destructiveHint: exclui } },
            async (args) => {
                try {
                    return { content: [{ type: 'text', text: JSON.stringify(await acao(args)) }] };
                } catch (erro) {
                    return { isError: true, content: [{ type: 'text', text: erro.message }] };
                }
            },
        );
    }

    ferramenta('buscar_clientes', 'Busca clientes por nome, documento, telefone ou e-mail.', { busca, pagina }, (a) => mapos.buscarClientes(a));
    ferramenta('ver_cliente', 'Dados de um cliente e as OS dele.', { id }, (a) => mapos.verCliente(a.id));
    ferramenta('listar_os', 'Lista ordens de serviço, com filtros opcionais.', { busca, status: z.enum([...STATUS_OS, 'Faturado']).optional(), de: data.optional(), ate: data.optional(), pagina }, (a) => mapos.listarOs(a));
    ferramenta('ver_os', 'Detalhes de uma OS: cliente, itens, anotações, anexos e totais.', { id }, (a) => mapos.verOs(a.id));
    ferramenta('baixar_pdf_os', `Gera o PDF da OS e salva em ${config.pasta}. Devolve o caminho do arquivo.`, { id }, (a) => mapos.baixarPdfOs(a.id));
    ferramenta('buscar_produtos', 'Busca produtos do cadastro, com preço e estoque.', { busca, pagina }, (a) => mapos.buscarProdutos(a));
    ferramenta('buscar_servicos', 'Busca serviços do cadastro, com preço.', { busca, pagina }, (a) => mapos.buscarServicos(a));

    ferramenta('criar_os', 'Cria uma OS. Pode disparar e-mail ao cliente, conforme a configuração do sistema.', {
        clientes_id: id,
        usuarios_id: id.optional().describe('Responsável; sem ele, o usuário conectado'),
        dataInicial: data,
        dataFinal: data.optional(),
        status: z.enum(STATUS_OS).optional(),
        descricaoProduto: z.string().optional().describe('Equipamento'),
        defeito: z.string().optional(),
        observacoes: z.string().optional(),
        laudoTecnico: z.string().optional(),
        garantia: z.string().optional(),
    }, (a) => mapos.criarOs(a), true);
    ferramenta('mudar_status_os', 'Muda o status de uma OS (cancelar devolve o estoque). Pode disparar e-mail ao cliente. Não fatura.', { id, status: z.enum(STATUS_OS) }, (a) => mapos.mudarStatusOs(a.id, a.status), true);
    ferramenta('adicionar_anotacao_os', 'Acrescenta uma anotação à OS.', { id, anotacao: z.string().min(1).max(255) }, (a) => mapos.adicionarAnotacao(a.id, a.anotacao), true);
    ferramenta('adicionar_produto_os', 'Lança um produto na OS e baixa o estoque.', { id, produto_id: id, quantidade: z.number().int().positive(), preco: z.number().min(0) }, (a) => mapos.adicionarProdutoOs(a.id, a), true);
    ferramenta('adicionar_servico_os', 'Lança um serviço na OS.', { id, servico_id: id, quantidade: z.number().positive(), preco: z.number().min(0) }, (a) => mapos.adicionarServicoOs(a.id, a), true);

    const confirmar = z.literal(true).describe('Envie true só depois que o usuário confirmar esta ação específica');
    ferramenta('faturar_os', 'Fatura a OS: cria o lançamento no financeiro e muda o status para Faturado. O valor vem dos itens da OS. Peça confirmação antes.', {
        id,
        vencimento: data,
        forma_pagamento: z.enum(FORMAS_PAGAMENTO),
        recebido: z.boolean().optional().describe('Já foi pago'),
        data_recebimento: data.optional(),
        descricao: z.string().max(255).optional(),
        confirmar,
    }, (a) => mapos.faturarOs(a.id, a), true);
    ferramenta('excluir_os', 'Exclui a OS com itens, anexos, anotações e a fatura em aberto. NÃO tem como desfazer. Recusada se o pagamento já foi baixado. Mostre a OS ao usuário e peça confirmação antes.', { id, confirmar }, (a) => mapos.excluirOs(a.id), true, true);
    ferramenta('excluir_item_os', 'Remove um produto, serviço ou anotação da OS (use os ids mostrados por ver_os). Não tem como desfazer. Peça confirmação antes.', { id, tipo: z.enum(['produto', 'servico', 'anotacao']), item_id: id, confirmar }, (a) => mapos.excluirItemOs(a.id, a.tipo, a.item_id), true, true);

    return servidor;
}

if (import.meta.filename === process.argv[1]) {
    try {
        await criarServidor(lerConfig(process.env)).connect(new StdioServerTransport());
    } catch (erro) {
        console.error(`mapos-mcp: ${erro.message}`);
        process.exit(1);
    }
}
