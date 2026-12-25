/**
 * Testes de tela do Map-OS no Chrome headless (ADR-006).
 *
 * Variaveis: BASE_URL (ex.: http://localhost:8099/), EMAIL, SENHA, CHROME (executavel)
 *   cd tests/navegador && npm install && BASE_URL=... node telas.mjs
 *
 * Falha em: erro de JavaScript, violacao da CSP (exceto imagem de outro dominio, que e
 * dado cadastrado), tela que nao abre e acoes data-* ou PDV que nao funcionam.
 * Espera a instalacao limpa do smoke (tests/smoke/instalar.sh) com o produto 1 cadastrado.
 */
import puppeteer from 'puppeteer-core';

const BASE = (process.env.BASE_URL || 'http://localhost:8099/').replace(/\/?$/, '/');
const EMAIL = process.env.EMAIL || 'admin@mapos.test';
const SENHA = process.env.SENHA || 'admin123';
const CHROME = process.env.CHROME || '/usr/bin/google-chrome';

const TELAS = [
    'mapos', 'clientes', 'clientes/adicionar', 'os', 'os/adicionar', 'vendas', 'vendas/adicionar',
    'produtos', 'produtos/adicionar', 'produtos/movimentacoes', 'inventarios', 'servicos', 'garantias',
    'arquivos', 'financeiro/lancamentos', 'cobrancas/cobrancas', 'cobrancas/configCora', 'chamadoscobranca', 'contratos', 'obras', 'usuarios',
    'permissoes', 'mapos/emitente', 'mapos/configurar', 'mapos/minhaConta', 'mapos/backups',
    'notificacoes?aba=historico', 'relatorios/clientes', 'relatorios/os', 'agenda', 'sla', 'caixa', 'pdv',
    'relatorios/nps', 'painelgerencial', 'relatoriocobranca', 'margem', 'comprasugerida', 'conciliacao', 'notificacoes', 'notificacoes?aba=canais', 'notificacoes?aba=modelos', 'automacao', 'emailtemplates', 'whatsapptemplates', 'nfe/gerenciar', 'nfe/configuracoes',
    'os/atribuir', 'tecnico',
];

let falhas = 0;
const ok = (cond, msg) => {
    console.log((cond ? 'OK    ' : 'FALHA ') + msg);
    if (!cond) falhas++;
};
const espera = (ms) => new Promise((r) => setTimeout(r, ms));

const navegador = await puppeteer.launch({ executablePath: CHROME, headless: 'new', args: ['--no-sandbox'] });
const pagina = await navegador.newPage();
await pagina.setViewport({ width: 1366, height: 900 });

let problemas = [];
pagina.on('pageerror', (e) => problemas.push('JS: ' + e.message.slice(0, 160)));
pagina.on('console', (m) => {
    const t = m.text();
    if (!/Content Security Policy/i.test(t)) return;
    // Imagem de outro dominio (ex.: logo cadastrado com URL externa) e dado, nao codigo
    if (/Loading the image/i.test(t)) return;
    problemas.push('CSP: ' + t.replace(/\s+/g, ' ').slice(0, 200));
});
const ir = (rota) => pagina.goto(BASE + 'index.php/' + rota, { waitUntil: 'networkidle2', timeout: 30000 });

// --- Login pela tela -----------------------------------------------------
await pagina.goto(BASE + 'index.php/login', { waitUntil: 'networkidle2' });
const cabecalhoCsp = await pagina.evaluate(async () => (await fetch(location.href)).headers.get('content-security-policy'));
ok(!!cabecalhoCsp, 'CSP em modo bloqueio no login');
await pagina.type('#email', EMAIL);
await pagina.type('#senha', SENHA);
await Promise.all([pagina.waitForNavigation({ waitUntil: 'networkidle2' }).catch(() => null), pagina.click('#btn-acessar')]);
ok(pagina.url().includes('index.php/mapos'), 'login pela tela (' + pagina.url().split('index.php/')[1] + ')');
ok(problemas.length === 0, 'login sem erro de JS/CSP ' + JSON.stringify(problemas));

// --- Telas com a CSP bloqueando ------------------------------------------
for (const tela of TELAS) {
    problemas = [];
    let status = 0;
    try {
        const resp = await ir(tela);
        status = resp ? resp.status() : 0;
        await espera(300);
    } catch (e) {
        problemas.push('NAV: ' + e.message.slice(0, 100));
    }
    const unicos = [...new Set(problemas)];
    ok(status === 200 && unicos.length === 0, `${tela} [${status}]` + (unicos.length ? ' ' + JSON.stringify(unicos.slice(0, 3)) : ''));
}

// --- Acoes data-* ----------------------------------------------------------
problemas = [];
await ir('relatoriocobranca');
ok(await pagina.evaluate(() => {
    let chamou = false;
    window.print = () => { chamou = true; };
    document.querySelector('[data-acao="imprimir"]')?.click();
    return chamou;
}), 'data-acao="imprimir" chama a impressao');

// --- PDV: abrir caixa (se preciso), vender com troco, finalizar pelo F4 -----
await ir('pdv');
if (await pagina.$('input[name="valor_abertura"]')) {
    await pagina.$eval('input[name="valor_abertura"]', (e) => { e.value = '50,00'; });
    await Promise.all([pagina.waitForNavigation({ waitUntil: 'networkidle2' }), pagina.click('form[action$="pdv/abrirCaixa"] button[type="submit"]')]);
}
ok(!!(await pagina.$('#pdvBusca')), 'PDV aberto');
problemas = [];
await pagina.type('#pdvBusca', 'Produto smoke');
await espera(900);
await pagina.keyboard.press('Enter');
await espera(500);
const total = await pagina.$eval('#pdvTotal', (e) => e.textContent.trim());
ok(/25,00/.test(total), 'produto no carrinho pela busca (' + total + ')');
await pagina.click('button[data-forma="dinheiro"]');
await espera(600);
// O valor recebido e pedido num campo da propria tela, que ja abre focado
await pagina.keyboard.down('Control');
await pagina.keyboard.press('KeyA');
await pagina.keyboard.up('Control');
await pagina.keyboard.type('30,00');
await pagina.keyboard.press('Enter');
await espera(600);
ok((await pagina.$eval('#pdvTroco', (e) => e.textContent)).includes('5,00'), 'troco calculado (R$ 5,00)');
await pagina.keyboard.press('F4');
await espera(2000);
ok(pagina.url().includes('index.php/pdv'), 'F4 finaliza sem sair do PDV');
ok(await pagina.evaluate(() => document.getElementById('pdvFinal')?.open === true && /registrada/.test(document.getElementById('pdvFinal').textContent)), 'venda finalizada pelo F4');
ok(problemas.length === 0, 'PDV sem erro de JS/CSP ' + JSON.stringify(problemas));

// --- Modo claro/escuro do topo ---------------------------------------------
await ir('clientes');
problemas = [];
const modo = () => pagina.evaluate(() => document.documentElement.getAttribute('data-tema-modo'));
const escolher = (valor) => pagina.evaluate((v) => document.querySelector(`[data-tema-escolher="${v}"]`).click(), valor);
await escolher('escuro');
await espera(800);
ok((await modo()) === 'escuro', 'modo escuro sem recarregar');
await ir('os');
ok((await modo()) === 'escuro', 'modo escolhido vale na proxima tela (servidor)');
await escolher('claro');
await espera(800);
ok((await modo()) === 'claro', 'volta ao modo claro');
ok(problemas.length === 0, 'modo claro/escuro sem erro de JS/CSP ' + JSON.stringify(problemas));

// --- Tela Minha Conta -------------------------------------------------------
await ir('mapos/minhaConta');
problemas = [];
ok(await pagina.evaluate(() => ['secao-aparencia', 'secao-senha', 'secao-2fa', 'secao-acessos'].every((id) => !!document.getElementById(id))), 'Minha Conta com as secoes');
await pagina.type('[data-forca-senha]', 'Abc123!xyz');
ok(/forte/i.test(await pagina.$eval('[data-forca-texto]', (e) => e.textContent)), 'indicador de forca da nova senha');
// O servidor recusa senha curta mesmo sem o JS (POST direto com a senha atual certa)
const respostaSenha = await pagina.evaluate(async (senha) => {
    const f = document.querySelector('form[action$="mapos/alterarSenha"]');
    const dados = new FormData(f);
    dados.set('oldSenha', senha);
    dados.set('novaSenha', '123');
    dados.set('confirmarSenha', '123');
    const r = await fetch(f.action, { method: 'POST', body: dados, credentials: 'same-origin' });
    return r.text();
}, SENHA);
ok(/pelo menos 8 caracteres/.test(respostaSenha), 'servidor recusa nova senha curta');
ok(problemas.length === 0, 'Minha Conta sem erro de JS/CSP ' + JSON.stringify(problemas));

await navegador.close();
console.log(falhas ? `\n${falhas} verificacao(oes) falharam` : '\nTodas as telas OK');
process.exit(falhas ? 1 : 0);
