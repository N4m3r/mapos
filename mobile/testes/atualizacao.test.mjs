import { test } from 'node:test';
import assert from 'node:assert/strict';
import { avaliarManifesto, compararVersoes, verificarAtualizacao } from '../src/lib/atualizacao.ts';

const srv = 'https://empresa.example/mapos';
const ok = { versao: '1.6.0', apkMinimo: '1.5.0', arquivo: 'app-1.6.0.zip', checksum: 'a'.repeat(64) };

test('compara versões por número, não por texto', () => {
  assert.equal(compararVersoes('1.10.0', '1.9.0'), 1);
  assert.equal(compararVersoes('1.5.0', '1.5.0'), 0);
});

test('só baixa versão maior, do próprio servidor', () => {
  assert.equal(avaliarManifesto(ok, srv, '1.5.0', '1.5.0').url, `${srv}/mobile-app/atualizacao/app-1.6.0.zip`);
  assert.equal(avaliarManifesto(ok, srv, '1.6.0', '1.5.0').tipo, 'nada');
  assert.equal(avaliarManifesto(ok, srv, '1.7.0', '1.5.0').tipo, 'nada');
  assert.equal(avaliarManifesto({ ...ok, apkMinimo: '1.6.0' }, srv, '1.5.0', '1.5.0').tipo, 'apk');
});

test('recusa manifesto estranho e servidor sem https', () => {
  for (const ruim of [
    null, {}, { ...ok, arquivo: '../x.zip' }, { ...ok, arquivo: 'https://outro.example/x.zip' },
    { ...ok, checksum: 'abc' }, { ...ok, versao: '<b>' },
  ]) {
    assert.equal(avaliarManifesto(ruim, srv, '1.5.0', '1.5.0').tipo, 'nada', JSON.stringify(ruim));
  }
  assert.equal(avaliarManifesto(ok, 'http://empresa.example', '1.5.0', '1.5.0').tipo, 'nada');
});

test('baixa uma vez só e nunca aplica sozinho', async () => {
  const chamadas = [];
  let guardados = [];
  const plugin = {
    current: async () => ({ native: '1.5.0', bundle: {} }),
    list: async () => ({ bundles: guardados }),
    download: async (o) => {
      chamadas.push(o.url);
      guardados = [{ id: 'p1', version: o.version, status: 'pending' }];
      return guardados[0];
    },
    set: async () => assert.fail('não pode trocar sozinho'),
    notifyAppReady: async () => {},
  };
  for (let i = 0; i < 2; i++) {
    assert.equal((await verificarAtualizacao(plugin, srv, '1.5.0', async () => ok)).pacote.id, 'p1');
  }
  assert.equal(chamadas.length, 1);
});
