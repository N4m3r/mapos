/**
 * Percorre as telas das três áreas em vários tamanhos e aponta rolagem lateral,
 * alvos de toque pequenos e largura mal aproveitada.
 * Uso: node testes/responsivo.mjs [pasta-de-capturas]  (após `npm run build`)
 */
import { once } from 'node:events';
import { existsSync, mkdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright-core';
import { createFakeApi } from './fake-api.mjs';

const here = dirname(fileURLToPath(import.meta.url));
process.env.MAPOS_DIST = join(here, '..', 'dist');
const saida = process.argv[2] ?? join(here, 'artefatos', 'responsivo');
mkdirSync(saida, { recursive: true });
const chrome = process.env.CHROME_PATH ?? join(process.env.PROGRAMFILES ?? '', 'Google/Chrome/Application/chrome.exe');

const TAMANHOS = { '320x568': [320, 568], '390x844': [390, 844], 'deitado-844x390': [844, 390], 'tablet-800x1280': [800, 1280], 'largo-1280x800': [1280, 800] };
const ROTAS = {
  admin: ['', 'os', 'os/nova', 'os/1001', 'clientes', 'clientes/novo', 'agenda', 'config'],
  tecnico: ['tecnico', 'tecnico/os', 'tecnico/atendimento/1001', 'tecnico/projetos', 'tecnico/fila', 'tecnico/perfil'],
  colaborador: ['colaborador', 'colaborador/ponto', 'colaborador/espelho', 'colaborador/holerite', 'colaborador/solicitacoes', 'colaborador/dados'],
};

const browser = await chromium.launch({ executablePath: chrome, headless: true, args: ['--use-fake-ui-for-media-stream', '--use-fake-device-for-media-stream'] });
const achados = new Map();
for (const [area, rotas] of Object.entries(ROTAS)) {
  const { server } = createFakeApi({ area });
  server.listen(0, '127.0.0.1');
  await once(server, 'listening');
  const base = `http://127.0.0.1:${server.address().port}`;
  for (const [nome, [width, height]] of Object.entries(TAMANHOS)) {
    const ctx = await browser.newContext({ viewport: { width, height }, isMobile: width < 900, hasTouch: true, locale: 'pt-BR' });
    const page = await ctx.newPage();
    page.setDefaultTimeout(8000);
    await page.goto(`${base}/`, { waitUntil: 'networkidle' });
    await page.getByLabel('Endereço do MAPOS').fill(base);
    await page.getByRole('button', { name: 'Continuar' }).click();
    await page.getByLabel('E-mail').fill('tecnico@empresa.com');
    await page.getByLabel('Senha').fill('senha123');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await page.waitForSelector('.tabbar', { timeout: 9000 });
    for (const rota of rotas) {
      await page.evaluate((r) => { location.hash = `#/${r}`; }, rota);
      await page.waitForTimeout(500);
      const r = await page.evaluate(() => {
        const visivel = (e) => e.getClientRects().length > 0 && getComputedStyle(e).visibility !== 'hidden';
        const pequenos = [...document.querySelectorAll('button, a[href], select, input:not([type=hidden]):not([type=file])')]
          .filter(visivel)
          .filter((e) => { const b = (e.type === 'checkbox' || e.type === 'radio' ? e.closest('label') ?? e : e).getBoundingClientRect(); return b.height < 40 || b.width < 40; })
          .map((e) => `${e.tagName.toLowerCase()}.${[...e.classList].join('.')} ${Math.round(e.getBoundingClientRect().height)}px`);
        const conteudo = document.querySelector('.screen__body, .screen main, .screen');
        return { sobra: document.documentElement.scrollWidth - innerWidth, pequenos: [...new Set(pequenos)], largura: Math.round(conteudo?.getBoundingClientRect().width ?? 0), classes: conteudo?.className };
      });
      if (r.sobra > 1) achados.set(`rolagem lateral ${r.sobra}px`, [...(achados.get(`rolagem lateral ${r.sobra}px`) ?? []), `${nome} ${rota || 'home'}`]);
      for (const p of r.pequenos) achados.set(`alvo pequeno: ${p}`, [...(achados.get(`alvo pequeno: ${p}`) ?? []), `${nome} ${rota || 'home'}`]);
      await page.screenshot({ path: join(saida, `${area}-${nome}-${(rota || 'home').replaceAll('/', '_')}.png`) });
    }
    await ctx.close();
  }
  server.close();
}
for (const [k, v] of achados) console.log(`${k}  (${v.length}x, ex.: ${v.slice(0, 2).join(' ; ')})`);

// Abertura num aparelho fraco (CPU 6x mais lenta, arquivos locais como no APK).
const { server } = createFakeApi({});
server.listen(0, '127.0.0.1');
await once(server, 'listening');
const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
const cdp = await page.context().newCDPSession(page);
await cdp.send('Emulation.setCPUThrottlingRate', { rate: 6 });
const tempos = [];
for (let i = 0; i < 5; i++) {
  await page.goto(`http://127.0.0.1:${server.address().port}/`, { waitUntil: 'load' });
  await page.getByLabel('Endereço do MAPOS').waitFor().catch(() => undefined);
  tempos.push(await page.evaluate(() => Math.round(performance.getEntriesByName('first-contentful-paint')[0]?.startTime ?? 0)));
}
console.log('primeira pintura (ms, CPU 6x):', tempos.join(' '));
server.close();
await browser.close();
