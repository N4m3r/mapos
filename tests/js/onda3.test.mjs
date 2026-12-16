import assert from 'node:assert/strict';
import { test } from 'node:test';

import { urlDaCompetencia } from '../../assets/js/modules/colaborador/competencia.js';
import { urlDeExclusao } from '../../assets/js/modules/formularios/gerenciar.js';
import { pedeOpcoes } from '../../assets/js/modules/formularios/form.js';
import { ajustarQuantidade } from '../../assets/js/modules/obramaterial/material.js';
import { marcado } from '../../assets/js/modules/obras/equipes.js';
import { abaDoHash, dataParaCampo, identificacaoLote, previaDoLote } from '../../assets/js/modules/obras/visualizar.js';
import { arredondar, calcularTotais, dinheiro, numero, podeFinalizar } from '../../assets/js/modules/pdv/pdv.js';
import { dentroDoRaio, distanciaEmMetros } from '../../assets/js/modules/ponto/registrar.js';
import { pedeImpressao } from '../../assets/js/modules/relatorioprojetos/imprimir.js';

test('PDV: numero entende vírgula e ponto, texto inválido vira 0', () => {
    assert.equal(numero('1.234,56'), 1234.56);
    assert.equal(numero('12,5'), 12.5);
    assert.equal(numero('12.5'), 12.5);
    assert.equal(numero('abc'), 0);
    assert.equal(numero(null), 0);
    assert.equal(dinheiro(1234.5), 'R$ 1.234,50');
});

test('PDV: totais limitam o desconto ao subtotal e calculam falta e troco', () => {
    const itens = [{ preco: 10, quantidade: 3 }, { preco: 5.5, quantidade: 2 }];
    const t = calcularTotais(itens, [{ forma: 'dinheiro', valor: 50 }], '1,00');
    assert.equal(t.subtotal, 41);
    assert.equal(t.desconto, 1);
    assert.equal(t.total, 40);
    assert.equal(t.troco, 10);
    assert.equal(t.falta, 0);
    assert.equal(calcularTotais(itens, [], '999').desconto, 41);
    assert.equal(arredondar(0.1 + 0.2), 0.3);
});

test('PDV: só finaliza com itens, sem falta e sem troco fora do dinheiro', () => {
    const itens = [{ preco: 10, quantidade: 1 }];
    const pago = (forma, valor) => [{ forma, valor }];
    assert.equal(podeFinalizar([], [], calcularTotais([], [], '0')), false);
    assert.equal(podeFinalizar(itens, pago('pix', 5), calcularTotais(itens, pago('pix', 5), '0')), false);
    assert.equal(podeFinalizar(itens, pago('pix', 10), calcularTotais(itens, pago('pix', 10), '0')), true);
    assert.equal(podeFinalizar(itens, pago('pix', 12), calcularTotais(itens, pago('pix', 12), '0')), false);
    assert.equal(podeFinalizar(itens, pago('dinheiro', 12), calcularTotais(itens, pago('dinheiro', 12), '0')), true);
});

test('Projeto: abas por hash (com apelidos antigos) e prévia do lote de pontos', () => {
    const abas = ['resumo', 'planejamento', 'pontos', 'execucao', 'material', 'financeiro'];
    assert.equal(abaDoHash('#pontos', abas), 'pontos');
    assert.equal(abaDoHash('#rdo', abas), 'execucao');
    assert.equal(abaDoHash('#medicao', abas), 'financeiro');
    assert.equal(abaDoHash('#nada', abas), null);
    assert.equal(identificacaoLote('CAM', 7, 2), 'CAM-07');
    assert.equal(previaDoLote('CAM', '1', '16').texto, 'Vai criar CAM-01 a CAM-16 (16 pontos).');
    assert.equal(previaDoLote('CAM', '95', '10').ultimo, 'CAM-104');
    assert.equal(previaDoLote('CAM', '', '9999').qtd, 500);
    assert.equal(previaDoLote('PR', '3', '1').texto, 'Vai criar PR-03.');
    assert.equal(dataParaCampo('0000-00-00'), '');
    assert.equal(dataParaCampo('2026-12-16'), '2026-12-16');
});

test('Material: quantidade nunca fica negativa e não acumula ruído decimal', () => {
    assert.equal(ajustarQuantidade('1', -1), 0);
    assert.equal(ajustarQuantidade('0', -1), 0);
    assert.equal(ajustarQuantidade('0.1', 0.2), 0.3);
    assert.equal(ajustarQuantidade('abc', 1), 1);
});

test('Ponto: distância e geofence', () => {
    assert.ok(distanciaEmMetros(0, 0, 0, 0) < 0.001);
    const d = distanciaEmMetros(-23.55, -46.63, -23.55, -46.63 + 0.001);
    assert.ok(d > 100 && d < 120);
    assert.equal(dentroDoRaio(-23.55, -46.63, { lat: '-23.55', lng: '-46.63', raio: '150' }).dentro, true);
    assert.equal(dentroDoRaio(-23.55, -46.629, { lat: '-23.55', lng: '-46.63', raio: '50' }).dentro, false);
    assert.equal(dentroDoRaio(1, 1, { lat: '', lng: '', raio: '150' }), null);
});

test('Colaborador e formulários: URLs de navegação e de exclusão', () => {
    assert.equal(urlDaCompetencia('http://x/colaborador/espelho/', '2026-12'), 'http://x/colaborador/espelho/2026-12');
    assert.equal(urlDaCompetencia('http://x', ''), null);
    assert.equal(urlDaCompetencia('http://x', '2026-1'), null);
    assert.equal(urlDeExclusao('http://x/formularios/excluir/', '7'), 'http://x/formularios/excluir/7');
    assert.equal(urlDeExclusao('http://x', '7; drop'), null);
    assert.equal(pedeOpcoes('select', ['select', 'radio']), true);
    assert.equal(pedeOpcoes('texto', ['select', 'radio']), false);
});

test('Equipes e relatório: caixa ativa e impressão automática', () => {
    assert.equal(marcado('1'), true);
    assert.equal(marcado('on'), true);
    assert.equal(marcado('0'), false);
    assert.equal(marcado(undefined), false);
    assert.equal(pedeImpressao('?tipo=semanal&imprimir=1'), true);
    assert.equal(pedeImpressao('?imprimir=0'), false);
    assert.equal(pedeImpressao(''), false);
});
