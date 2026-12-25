import { test } from 'node:test';
import assert from 'node:assert/strict';
import { somarDias } from '../../assets/js/modules/os/formulario.js';

test('atalho de prazo soma dias virando mês e ano', () => {
    assert.equal(somarDias('2026-12-25', 0), '2026-12-25');
    assert.equal(somarDias('2026-12-25', 7), '2027-01-01');
    assert.equal(somarDias('2028-02-28', '1'), '2028-02-29');
});

test('sem data inicial não inventa prazo', () => {
    assert.equal(somarDias('', 7), null);
    assert.equal(somarDias('25/12/2026', 7), null);
});
