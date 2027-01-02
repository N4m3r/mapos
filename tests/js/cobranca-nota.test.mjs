import assert from 'node:assert/strict';
import { test } from 'node:test';
import { planoDeCobranca } from '../../assets/js/modules/os/fiscal.js';

test('assistente: 30 dias, e só 50% com boleto quando marcado', () => {
    assert.deepEqual(planoDeCobranca(100, 1, false), [{ cents: 10000, dias: 30, boleto: true }]);
    assert.deepEqual(planoDeCobranca(100.01, 1, true), [{ cents: 5001, dias: 30, boleto: true }, { cents: 5000, dias: 60, boleto: false }]);
});
