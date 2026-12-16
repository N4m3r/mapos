// Simulador DAS x regime regular (assets/js/modules/tributacao/simulador.js).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { simular } from '../../assets/js/modules/tributacao/simulador.js';

const base = {
    faturamento_mensal: 10000,
    perc_clientes_empresa: 50,
    aliquota_das_efetiva: 8,
    parcela_ibscbs_no_das: 30,
    aliquota_cbs: 8.8,
    aliquota_ibs: 17.7,
    creditos_compras_mensais: 0,
};

test('o DAS soma o imposto e o crédito do cliente só sobre a parcela de IBS/CBS', () => {
    const r = simular(base);
    assert.equal(r.das.imposto_total, 800);
    assert.equal(r.das.credito_cliente, 120);
    assert.equal(r.das.custo_efetivo, 680);
});

test('crédito acima do débito não abate o DAS', () => {
    const r = simular({ ...base, creditos_compras_mensais: 999999 });
    assert.equal(r.regular.imposto_total, 560);
});

test('sem faturamento não divide por zero', () => {
    const r = simular({ ...base, faturamento_mensal: 0 });
    assert.equal(r.das.perc_faturamento, 0);
    assert.equal(r.melhor, 'empate');
});
