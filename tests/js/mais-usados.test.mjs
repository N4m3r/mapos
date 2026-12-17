import assert from 'node:assert/strict';
import { test } from 'node:test';

import { contar, LIMITE_DECAIMENTO, maisUsados, MAX_MAIS_USADOS, podar } from '../../assets/js/modules/layout/mais-usados.js';

test('contar soma uma visita e guarda o instante', () => {
    const uso = contar({}, 'os', 1000);
    assert.deepEqual(uso, { os: { n: 1, ultimo: 1000 } });
    assert.equal(contar(uso, 'os', 2000).os.n, 2);
    assert.deepEqual(contar(uso, ''), uso);
});

test('maisUsados ordena por contagem, desempata pelo mais recente e limita a 5', () => {
    const uso = {
        a: { n: 3, ultimo: 1 },
        b: { n: 3, ultimo: 9 },
        c: { n: 1, ultimo: 1 },
        d: { n: 2, ultimo: 1 },
        e: { n: 2, ultimo: 2 },
        f: { n: 1, ultimo: 5 },
        g: { n: 5, ultimo: 1 },
    };
    const ids = Object.keys(uso);
    assert.deepEqual(maisUsados(uso, ids), ['g', 'b', 'a', 'e', 'd']);
    assert.equal(maisUsados(uso, ids).length, MAX_MAIS_USADOS);
    assert.deepEqual(maisUsados(uso, ['c']), ['c'], 'só o que o usuário vê no menu');
});

test('podar corta o uso pela metade quando a soma passa do limite', () => {
    const podado = podar({ a: { n: LIMITE_DECAIMENTO, ultimo: 1 }, b: { n: 1, ultimo: 1 } });
    assert.equal(podado.a.n, LIMITE_DECAIMENTO / 2);
    assert.equal(podado.b, undefined);
});
