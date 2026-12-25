// Modo preto: tokens.css bate com o script de contraste e os pares passam.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { PRETO, TEMAS, razao, sobre } from '../../scripts/contraste-temas.mjs';
import { aplicarModo, MODOS } from '../../assets/js/lib/tema.js';

const css = readFileSync(new URL('../../assets/src/tokens.css', import.meta.url), 'utf8');
const bloco = css.slice(css.indexOf(':root.dark[data-tema-modo="preto"]'));
const regra = bloco.slice(0, bloco.indexOf('}'));

test('tokens do modo preto batem com o script de contraste', () => {
    for (const [nome, chave] of [['bg', 'canvas'], ['surface', 'surface'], ['surface-subtle', 'subtle'], ['border', 'border'], ['input', 'input']]) {
        assert.match(regra, new RegExp(`--mapos-${nome}: ${PRETO[chave]};`), nome);
    }
});

test('texto, borda de campo e cor de ação têm contraste sobre o preto', () => {
    for (const fundo of [PRETO.surface, PRETO.subtle]) {
        assert.ok(razao('#ffffff', fundo) >= 4.5);
        assert.ok(razao(sobre('#ffffff', 0.72, fundo), fundo) >= 4.5, 'texto secundário');
        assert.ok(razao(PRETO.input, fundo) >= 3, 'borda de campo');
        for (const [tema, modos] of Object.entries(TEMAS)) {
            assert.ok(razao(modos.dark.strong, fundo) >= 4.5, `destaque ${tema}`);
        }
    }
});

test('o modo preto liga a classe dark e é aceito', () => {
    const classes = new Set();
    const html = { dataset: {}, classList: { toggle: (c, ligar) => (ligar ? classes.add(c) : classes.delete(c)) } };
    aplicarModo(html, 'preto', false);
    assert.ok(MODOS.includes('preto'));
    assert.equal(html.dataset.temaModo, 'preto');
    assert.ok(classes.has('dark'));
});
