// Contagem do inventário (assets/js/modules/inventarios/contar.js).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { diferenca, formatarDiferenca, lerContado, linhaVisivel } from '../../assets/js/modules/inventarios/contar.js';

test('lê a quantidade com vírgula e ignora vazio ou lixo', () => {
    assert.equal(lerContado('1,5'), 1.5);
    assert.equal(lerContado(' '), null);
    assert.equal(lerContado('abc'), null);
});

test('diferença com 3 casas e sinal', () => {
    assert.equal(diferenca(10, 7.1), 2.9);
    assert.equal(diferenca(null, 3), null);
    assert.equal(formatarDiferenca(2.5), '+2,5');
    assert.equal(formatarDiferenca(-1), '-1');
});

test('filtro por texto e por diferença', () => {
    assert.equal(linhaVisivel('cabo hdmi 123', 'hdmi', false, false), true);
    assert.equal(linhaVisivel('cabo hdmi 123', 'usb', false, false), false);
    assert.equal(linhaVisivel('cabo', '', true, false), false);
    assert.equal(linhaVisivel('cabo', '', true, true), true);
});
