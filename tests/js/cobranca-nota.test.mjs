import assert from 'node:assert/strict';
import { test } from 'node:test';
import { planoDeCobranca, valorDaNota } from '../../assets/js/modules/os/fiscal.js';

test('assistente: parcelas a cada 30 dias', () => {
    assert.deepEqual(planoDeCobranca(100, 1), [{ cents: 10000, dias: 30 }]);
    assert.deepEqual(planoDeCobranca(100.01, 2), [{ cents: 5001, dias: 30 }, { cents: 5000, dias: 60 }]);
});

test('assistente: 50% agora e o saldo na 2ª nota', () => {
    assert.equal(valorDaNota(100.01, true, null), 50.01);
    assert.equal(valorDaNota(100.01, false, 50.01), 50);
    assert.equal(valorDaNota(100.01, false, null), 100.01);
});
