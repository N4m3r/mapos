import { test } from 'node:test';
import assert from 'node:assert/strict';
import { mkdtemp, readdir } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { Client } from '@modelcontextprotocol/sdk/client/index.js';
import { InMemoryTransport } from '@modelcontextprotocol/sdk/inMemory.js';
import { criarCliente, dataBr, lerConfig } from './mapos.mjs';
import { criarServidor } from './server.mjs';

const env = { MAPOS_URL: 'http://localhost:8099/', MAPOS_EMAIL: 'a@b.test', MAPOS_SENHA: 'x' };
const json = (corpo, status = 200) => new Response(JSON.stringify(corpo), { status });
const login = () => json({ status: true, result: { access_token: 't' } });

test('recusa http fora de localhost e variáveis faltando', () => {
    assert.throws(() => lerConfig({ ...env, MAPOS_URL: 'http://empresa.example/' }), /https/);
    assert.throws(() => lerConfig({}), /MAPOS_URL, MAPOS_EMAIL, MAPOS_SENHA.*MAPOS_CHAVE/);
    assert.equal(lerConfig(env).base, 'http://localhost:8099/index.php/api/v1');
});

test('data vazia ou de 1969 é recusada em vez de virar hoje', () => {
    assert.equal(dataBr('2026-03-05'), '05/03/2026');
    for (const ruim of ['', null, '1969-12-31', '0000-00-00']) {
        assert.throws(() => dataBr(ruim), /Data inválida/);
    }
});

test('token vencido: entra de novo uma vez só', async () => {
    let logins = 0;
    let pedidos = 0;
    const mapos = criarCliente(lerConfig(env), async (url) => {
        if (url.endsWith('/login')) {
            logins++;

            return login();
        }

        return ++pedidos === 1 ? json({ status: false }, 403) : json({ status: true, result: [1] });
    });
    assert.deepEqual(await mapos.buscarClientes({}), [1]);
    assert.equal(logins, 2);
});

test('PDF: salva sem sobrescrever e recusa resposta que não é PDF', async () => {
    const pasta = await mkdtemp(join(tmpdir(), 'mapos-'));
    let resposta = () => new Response('%PDF-1.4 teste');
    const mapos = criarCliente({ ...lerConfig(env), pasta }, async (url) => (url.endsWith('/login') ? login() : resposta()));
    await mapos.baixarPdfOs(7);
    await mapos.baixarPdfOs(7);
    assert.deepEqual((await readdir(pasta)).sort(), ['OS-0007 (2).pdf', 'OS-0007.pdf']);

    resposta = () => json({ status: false, message: 'OS não encontrada ou sem acesso.' }, 404);
    await assert.rejects(mapos.baixarPdfOs(8), /sem acesso/);
    assert.equal((await readdir(pasta)).length, 2);
});

test('sem MAPOS_PERMITIR_ALTERACOES não há ferramenta que grave', async () => {
    const nomes = async (extra) => {
        const [a, b] = InMemoryTransport.createLinkedPair();
        const cliente = new Client({ name: 't', version: '1' });
        await criarServidor(lerConfig({ ...env, ...extra }), {}).connect(a);
        await cliente.connect(b);

        return (await cliente.listTools()).tools;
    };
    const leitura = await nomes({});
    assert.ok(leitura.every((f) => f.annotations.readOnlyHint));
    assert.ok(leitura.some((f) => f.name === 'baixar_pdf_os'));
    assert.ok(!leitura.some((f) => f.name === 'criar_os'));
    assert.ok((await nomes({ MAPOS_PERMITIR_ALTERACOES: 'true' })).some((f) => f.name === 'criar_os'));
});

test('sem responsável, a OS nova fica com o usuário conectado', async () => {
    let enviado;
    const mapos = criarCliente(lerConfig(env), async (url, opcoes) => {
        if (url.endsWith('/login')) {
            return login();
        }
        if (url.endsWith('/conta')) {
            return json({ status: true, result: { usuario: { idUsuarios: '4' } } });
        }
        enviado = JSON.parse(opcoes.body);

        return json({ status: true, result: { idOs: '1' } }, 201);
    });
    await mapos.criarOs({ clientes_id: 1, dataInicial: '24/12/2026' });
    assert.equal(enviado.usuarios_id, '4');
    assert.equal(enviado.dataFinal, '24/12/2026');
});

test('excluir só aparece com as duas permissões e exige confirmar', async () => {
    const [a, b] = InMemoryTransport.createLinkedPair();
    const cliente = new Client({ name: 't', version: '1' });
    let excluiu = false;
    const config = lerConfig({ ...env, MAPOS_PERMITIR_ALTERACOES: 'true', MAPOS_PERMITIR_EXCLUSAO: 'true' });
    await criarServidor(config, { excluirOs: async () => { excluiu = true; } }).connect(a);
    await cliente.connect(b);
    const sem = await cliente.callTool({ name: 'excluir_os', arguments: { id: 1 } });
    assert.ok(sem.isError);
    assert.equal(excluiu, false);
    assert.equal(lerConfig({ ...env, MAPOS_PERMITIR_EXCLUSAO: 'true' }).permitirExclusao, false);
    assert.equal(lerConfig({ ...env, MAPOS_PERMITIR_ALTERACOES: 'true' }).permitirExclusao, false);
});

test('com chave: não faz login e não repete em 403', async () => {
    const urls = [];
    const mapos = criarCliente(lerConfig({ MAPOS_URL: env.MAPOS_URL, MAPOS_CHAVE: 'mapos_abc' }), async (url, opcoes) => {
        urls.push([url, opcoes.headers.Authorization]);

        return json({ status: false, message: 'Chave de API inválida ou revogada.' }, 403);
    });
    await assert.rejects(mapos.verOs(1), /revogada/);
    assert.equal(urls.length, 1);
    assert.equal(urls[0][1], 'Bearer mapos_abc');
});
