// Lógica da sessão do app móvel (mobile/src/lib/session.ts): renovação por refresh
// token. O Node executa o TypeScript direto (tipos só de import são apagados).
import test from 'node:test';
import assert from 'node:assert/strict';

class Storage {
  constructor() { this.dados = new Map(); }
  getItem(k) { return this.dados.has(k) ? this.dados.get(k) : null; }
  setItem(k, v) { this.dados.set(k, String(v)); }
  removeItem(k) { this.dados.delete(k); }
}
globalThis.window = { localStorage: new Storage() };

const { renovacaoDe, venceEm, saveSession, getSession, clearSession, flattenPermissions } = await import('../../mobile/src/lib/session.ts');

const sessao = (extra = {}) => ({ token: 't', user: { idUsuarios: 1 }, permissions: {}, createdAt: 0, ...extra });

test('renovacaoDe guarda o refresh token e calcula quando o access token vence', () => {
  const r = renovacaoDe({ access_token: 'a', refresh_token: 'r1', expires_in: 3600 }, 1_000_000);
  assert.deepEqual(r, { refreshToken: 'r1', expiraEm: 1_000_000 + 3_600_000 });
});

test('renovacaoDe sem expires_in (servidor antigo) não inventa vencimento', () => {
  assert.equal(renovacaoDe({ access_token: 'a', refresh_token: 'r1' }).expiraEm, undefined);
  assert.equal(renovacaoDe({ access_token: 'a' }).refreshToken, undefined);
});

test('venceEm só pede renovação com refresh token e a menos de uma margem do vencimento', () => {
  const agora = 10_000_000;
  assert.equal(venceEm(sessao({ refreshToken: 'r', expiraEm: agora + 30_000 }), 60_000, agora), true);
  assert.equal(venceEm(sessao({ refreshToken: 'r', expiraEm: agora + 600_000 }), 60_000, agora), false);
  assert.equal(venceEm(sessao({ refreshToken: 'r', expiraEm: agora - 1 }), 60_000, agora), true, 'já vencido');
  assert.equal(venceEm(sessao({ expiraEm: agora + 30_000 }), 60_000, agora), false, 'sem refresh token não renova');
  assert.equal(venceEm(sessao({ refreshToken: 'r' }), 60_000, agora), false, 'sem vencimento conhecido');
  assert.equal(venceEm(null, 60_000, agora), false);
});

test('a sessão salva guarda os dados de renovação e limpa ao sair', () => {
  saveSession('a1', { idUsuarios: 1 }, { vOs: '1' }, { refreshToken: 'r9', expiraEm: 5 });
  assert.equal(getSession().refreshToken, 'r9');
  assert.equal(getSession().token, 'a1');
  clearSession();
  assert.equal(getSession(), null);
});

test('flattenPermissions junta os grupos em um mapa', () => {
  assert.deepEqual(flattenPermissions({ permissions: [{ vOs: 1 }, { aOs: '1' }] }), { vOs: '1', aOs: '1' });
});
