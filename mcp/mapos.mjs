// Cliente da API v1 do Map-OS usado pelo servidor MCP (server.mjs).
import { mkdir, writeFile } from 'node:fs/promises';
import { homedir } from 'node:os';
import { join, resolve } from 'node:path';

export const FORMAS_PAGAMENTO = ['Dinheiro', 'Pix', 'Cartão de Crédito', 'Cartão de Débito', 'Boleto', 'Depósito', 'Cheque'];
export const STATUS_OS = ['Aberto', 'Orçamento', 'Negociação', 'Aprovado', 'Aguardando Peças', 'Em Andamento', 'Finalizado', 'Cancelado', 'Não Realizado'];

export class ErroMapos extends Error {}

export function lerConfig(env) {
    // Com MAPOS_CHAVE (Configurações > MCP) não há senha; e-mail e senha seguem valendo.
    const exigidas = env.MAPOS_CHAVE ? ['MAPOS_URL'] : ['MAPOS_URL', 'MAPOS_EMAIL', 'MAPOS_SENHA'];
    const faltam = exigidas.filter((nome) => !env[nome]);
    if (faltam.length) {
        throw new ErroMapos(`Defina ${faltam.join(', ')}${env.MAPOS_CHAVE ? '' : ' (ou MAPOS_CHAVE no lugar de e-mail e senha)'}.`);
    }

    const url = new URL(env.MAPOS_URL);
    const local = ['localhost', '127.0.0.1', '[::1]'].includes(url.hostname);
    if (url.protocol !== 'https:' && !local) {
        throw new ErroMapos('MAPOS_URL precisa ser https:// (http só em localhost): a senha trafega no login.');
    }

    return {
        base: `${url.origin}${url.pathname.replace(/\/+$/, '').replace(/\/index\.php$/, '')}/index.php/api/v1`,
        chave: env.MAPOS_CHAVE || null,
        email: env.MAPOS_EMAIL,
        senha: env.MAPOS_SENHA,
        pasta: resolve(env.MAPOS_PASTA_DOWNLOADS || join(homedir(), 'Downloads', 'mapos')),
        permitirAlteracoes: env.MAPOS_PERMITIR_ALTERACOES === 'true',
        // Excluir pede as duas chaves.
        permitirExclusao: env.MAPOS_PERMITIR_ALTERACOES === 'true' && env.MAPOS_PERMITIR_EXCLUSAO === 'true',
    };
}

/** dd/mm/aaaa (a API grava) a partir de aaaa-mm-dd ou dd/mm/aaaa. */
export function dataBr(valor) {
    const texto = String(valor ?? '').trim();
    const iso = texto.match(/^(\d{4})-(\d{2})-(\d{2})/);
    const [, ano, mes, dia] = iso ?? [];
    const br = iso ? `${dia}/${mes}/${ano}` : texto;
    const partes = br.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
    // Data vazia ou 1969/1970 não vale: a API trocaria por hoje sem avisar.
    if (!partes || Number(partes[3]) <= 1970) {
        throw new ErroMapos(`Data inválida ou não informada: "${texto}". Use dd/mm/aaaa.`);
    }

    return br;
}

/** aaaa-mm-dd (o faturamento usa este formato). */
export function dataIso(valor) {
    const [dia, mes, ano] = dataBr(valor).split('/');

    return `${ano}-${mes}-${dia}`;
}

export function criarCliente(config, buscar = fetch) {
    let token = config.chave;

    async function entrar() {
        const resposta = await buscar(`${config.base}/login`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email: config.email, password: config.senha }),
        });
        const corpo = await resposta.json().catch(() => null);
        if (resposta.status === 404) {
            throw new ErroMapos('A API do Map-OS está desligada (API_ENABLED=false) ou MAPOS_URL está errada.');
        }
        if (!corpo?.result?.access_token) {
            throw new ErroMapos(`Login recusado: ${corpo?.message ?? `HTTP ${resposta.status}`}`);
        }
        token = corpo.result.access_token;
    }

    async function requisitar(metodo, rota, dados, repetiu = false) {
        if (!token) {
            await entrar();
        }
        const resposta = await buscar(`${config.base}/${rota}`, {
            method: metodo,
            headers: { Authorization: `Bearer ${token}`, ...(dados ? { 'Content-Type': 'application/json' } : {}) },
            body: dados ? JSON.stringify(dados) : undefined,
        });
        // 403 é o token vencido ou revogado: entra de novo e repete uma vez.
        if (resposta.status === 403 && !repetiu && !config.chave) {
            token = null;

            return requisitar(metodo, rota, dados, true);
        }

        return resposta;
    }

    async function json(metodo, rota, dados) {
        const resposta = await requisitar(metodo, rota, dados);
        const corpo = await resposta.json().catch(() => null);
        if (!resposta.ok || !corpo || corpo.status === false) {
            const motivo = String(corpo?.message ?? `HTTP ${resposta.status}`).replace(/<[^>]+>/g, ' ').trim();
            throw new ErroMapos(motivo);
        }

        return corpo.result ?? { mensagem: corpo.message };
    }

    const consulta = (parametros) => {
        const q = new URLSearchParams(Object.entries(parametros).filter(([, v]) => v !== undefined && v !== '').map(([k, v]) => [k, String(v)]));

        return q.size ? `?${q}` : '';
    };

    async function baixarPdfOs(id) {
        const resposta = await requisitar('GET', `os/${id}/pdf`);
        const bytes = Buffer.from(await resposta.arrayBuffer());
        if (!resposta.ok || bytes.subarray(0, 4).toString() !== '%PDF') {
            let motivo = `HTTP ${resposta.status}`;
            try {
                motivo = JSON.parse(bytes.toString()).message ?? motivo;
            } catch {
                // resposta que não é JSON: fica o status
            }
            throw new ErroMapos(`Não foi possível baixar o PDF da OS ${id}: ${motivo}`);
        }

        await mkdir(config.pasta, { recursive: true });
        const nome = `OS-${String(id).padStart(4, '0')}`;
        // Nunca sobrescreve: OS-0001.pdf, OS-0001 (2).pdf, ...
        for (let n = 1; ; n++) {
            const arquivo = join(config.pasta, n === 1 ? `${nome}.pdf` : `${nome} (${n}).pdf`);
            try {
                await writeFile(arquivo, bytes, { flag: 'wx' });

                return { arquivo, bytes: bytes.length };
            } catch (erro) {
                if (erro.code !== 'EEXIST') {
                    throw erro;
                }
            }
        }
    }

    async function mudarStatusOs(id, status) {
        const os = await json('GET', `os/${id}`);
        // A API só tem a edição completa: reenvia tudo o que já está gravado.
        const dados = {
            dataInicial: dataBr(os.dataInicial),
            // OS sem data final usa a inicial, como no MCP remoto.
            dataFinal: dataBr(os.dataFinal || os.dataInicial),
            clientes_id: os.clientes_id,
            usuarios_id: os.usuarios_id,
            garantia: os.garantia,
            descricaoProduto: os.descricaoProduto,
            defeito: os.defeito,
            observacoes: os.observacoes,
            laudoTecnico: os.laudoTecnico,
            status,
        };
        await json('PUT', `os/${id}`, dados);

        return { id, de: os.status, para: status };
    }

    return {
        buscarClientes: ({ busca, pagina }) => json('GET', `clientes${consulta({ search: busca, page: pagina })}`),
        verCliente: (id) => json('GET', `clientes/${id}`),
        listarOs: ({ busca, status, de, ate, pagina }) => json('GET', `os${consulta({ search: busca, status, from: de && dataBr(de), to: ate && dataBr(ate), page: pagina })}`),
        verOs: (id) => json('GET', `os/${id}`),
        buscarProdutos: ({ busca, pagina }) => json('GET', `produtos${consulta({ search: busca, page: pagina })}`),
        buscarServicos: ({ busca, pagina }) => json('GET', `servicos${consulta({ search: busca, page: pagina })}`),
        baixarPdfOs,
        mudarStatusOs,
        criarOs: async (os) => {
            const usuario = os.usuarios_id ?? (await json('GET', 'conta')).usuario.idUsuarios;
            const inicial = dataBr(os.dataInicial);

            return json('POST', 'os', { ...os, usuarios_id: usuario, dataInicial: inicial, dataFinal: os.dataFinal ? dataBr(os.dataFinal) : inicial, status: os.status ?? 'Aberto' });
        },
        faturarOs: (id, { vencimento, forma_pagamento, recebido, data_recebimento, descricao }) => json('POST', `os/${id}/faturar`, {
            vencimento: dataIso(vencimento),
            formaPgto: forma_pagamento,
            recebido: recebido ? '1' : '0',
            recebimento: recebido ? dataIso(data_recebimento ?? vencimento) : undefined,
            descricao,
        }),
        excluirOs: (id) => json('DELETE', `os/${id}`),
        excluirItemOs: (id, tipo, itemId) => json('DELETE', `os/${id}/${{ produto: 'produtos', servico: 'servicos', anotacao: 'anotacoes' }[tipo]}/${itemId}`),
        adicionarAnotacao: (id, anotacao) => json('POST', `os/${id}/anotacoes`, { anotacao }),
        adicionarProdutoOs: (id, { produto_id, quantidade, preco }) => json('POST', `os/${id}/produtos`, { idProduto: produto_id, quantidade, preco }),
        adicionarServicoOs: (id, { servico_id, quantidade, preco }) => json('POST', `os/${id}/servicos`, { idServico: servico_id, quantidade, preco }),
    };
}
