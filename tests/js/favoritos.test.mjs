import assert from 'node:assert/strict';
import { test } from 'node:test';
import { telasDoMenu } from '../../assets/js/modules/layout/busca.js';
import { alternarFavorito, lerFavoritos } from '../../assets/js/modules/layout/favoritos.js';

test('favorito liga e desliga', () => {
    assert.deepEqual(alternarFavorito(['os'], 'vendas'), ['os', 'vendas']);
    assert.deepEqual(alternarFavorito(['os', 'vendas'], 'os'), ['vendas']);
});

test('favoritos gravados inválidos viram lista vazia', () => {
    assert.deepEqual(lerFavoritos('{'), []);
    assert.deepEqual(lerFavoritos('{"a":1}'), []);
    assert.deepEqual(lerFavoritos(null), []);
});

test('busca de telas ignora acento e caixa', () => {
    assert.deepEqual(telasDoMenu([{ titulo: 'Relatórios' }, { titulo: 'Vendas' }], 'RELATORIO'), [{ titulo: 'Relatórios' }]);
});
