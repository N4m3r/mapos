/**
 * Modo offline executado de verdade (módulos do app empacotados com esbuild),
 * com um servidor falso no lugar do fetch. Sem IndexedDB: usa a memória.
 */
import { test, beforeEach } from 'node:test';
import assert from 'node:assert/strict';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { build } from 'esbuild';

const src = join(dirname(fileURLToPath(import.meta.url)), '..', 'src', 'lib').replaceAll('\\', '/');
const { outputFiles } = await build({
  stdin: {
    contents: `export * from '${src}/http'; export * from '${src}/offline'; export { sincronizarFila } from '${src}/offline-sync';
      export { listarFila, removerFila, atualizarFila } from '${src}/offline-db';`,
    resolveDir: src,
  },
  bundle: true,
  format: 'esm',
  write: false,
  define: { 'import.meta.env': '{}', __APP_VERSION__: '"0.0.0"' },
});

const guardado = new Map();
globalThis.window = Object.assign(globalThis, {});
globalThis.localStorage = { getItem: (k) => guardado.get(k) ?? null, setItem: (k, v) => guardado.set(k, String(v)), removeItem: (k) => guardado.delete(k) };
Object.defineProperty(globalThis, 'navigator', { value: { onLine: true }, configurable: true });

const app = await import(`data:text/javascript;base64,${Buffer.from(outputFiles[0].text).toString('base64')}`);
const SRV = 'https://empresa.example';
const PONTO = '/api/v1/ponto/registrar';
let pedidos = [];
let responder;
globalThis.fetch = async (url, o) => {
  pedidos.push({ url, envio: o.headers['X-Envio-Id'], auth: o.headers.Authorization });
  return responder(pedidos.length, o);
};
const json = (corpo, status = 200) => new Response(JSON.stringify(corpo), { status });
const semRede = () => Promise.reject(new TypeError('rede caiu'));
const enviar = () => app.request(SRV, PONTO, { method: 'POST', token: 't1', body: { tipo: 'entrada' } });

beforeEach(async () => {
  pedidos = [];
  app.definirRenovador(null);
  for (const i of await app.listarFila()) await app.removerFila(i.id);
  await app.definirUsuarioOffline(SRV, 7);
});

test('1: a tentativa que se perdeu e a da fila levam o mesmo identificador', async () => {
  responder = semRede;
  await enviar();
  responder = () => json({ status: true });
  await app.sincronizarFila(SRV, 't1');

  assert.equal(pedidos.length, 2);
  assert.ok(pedidos[0].envio);
  assert.equal(pedidos[1].envio, pedidos[0].envio);
  assert.equal((await app.listarFila()).length, 0);
});

test('2: erro passageiro fica na fila, na ordem, e sai na tentativa seguinte', async () => {
  responder = semRede;
  await enviar();
  await enviar();
  pedidos = [];
  for (const status of [500, 503, 429, 409]) {
    responder = () => json({ status: false, message: 'manutenção' }, status);
    await app.sincronizarFila(SRV, 't1');
  }
  assert.equal(pedidos.length, 4, 'para no primeiro: a ordem importa');
  assert.ok((await app.listarFila()).every((i) => !i.erro));

  responder = () => json({ status: true });
  assert.equal((await app.sincronizarFila(SRV, 't1')).enviados, 2);
});

test('2: recusa de verdade pode ser tentada de novo', async () => {
  responder = semRede;
  await enviar();
  responder = () => json({ status: false, message: 'Fora da área permitida' }, 400);
  await app.sincronizarFila(SRV, 't1');
  const [item] = await app.listarFila();
  assert.match(item.erro, /Fora da área/);

  await app.reativarNaFila(item.id);
  responder = () => json({ status: true });
  assert.equal((await app.sincronizarFila(SRV, 't1')).enviados, 1);
});

test('3: depois de 72 h não envia sozinho com o horário trocado', async () => {
  responder = semRede;
  await enviar();
  const [item] = await app.listarFila();
  await app.atualizarFila({ ...item, criadoEm: Date.now() - app.PRAZO_DO_HORARIO_MS - 1000 });
  pedidos = [];
  responder = () => json({ status: true });

  await app.sincronizarFila(SRV, 't1');
  assert.equal(pedidos.length, 0);
  assert.match((await app.listarFila())[0].erro, /72 horas/);

  await app.reativarNaFila(item.id);
  assert.equal((await app.sincronizarFila(SRV, 't1')).enviados, 1, 'a pessoa decidiu enviar');
});

test('4: acesso vencido é renovado e o envio sai, sem pedir login', async () => {
  responder = semRede;
  await enviar();
  app.definirRenovador(async () => 't2');
  pedidos = [];
  responder = (_n, o) => (o.headers.Authorization === 'Bearer t2' ? json({ status: true }) : json({ status: false, message: 'Faça o login novamente!' }, 403));

  const r = await app.sincronizarFila(SRV, 't1');
  assert.equal(r.sessaoVencida, false);
  assert.equal(r.enviados, 1);
  assert.equal(pedidos[1].envio, pedidos[0].envio);
});

test('5: sair apaga as cópias e mantém a fila', async () => {
  responder = () => json({ status: true, result: ['cliente'] });
  await app.request(SRV, '/api/v1/clientes', { token: 't1' });
  assert.ok(await app.leituraGuardada(SRV, '/api/v1/clientes'));
  responder = semRede;
  await enviar();

  await app.limparDadosLocais();
  await app.definirUsuarioOffline(SRV, 7);

  assert.equal(await app.leituraGuardada(SRV, '/api/v1/clientes'), null);
  assert.equal((await app.listarFila()).length, 1);
});
