// Ações das notas fiscais (assets/js/modules/nfe/acoes.js).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { ErroHttp } from '../../assets/js/lib/http.js';
import { resposta, validarJustificativa, validarSubstituicao } from '../../assets/js/modules/nfe/acoes.js';

test('a justificativa do cancelamento exige 15 caracteres', () => {
    assert.notEqual(validarJustificativa('curta'), '');
    assert.equal(validarJustificativa('uma justificativa longa'), '');
});

test('substituição por "Outros" exige descrição; os outros motivos não', () => {
    assert.notEqual(validarSubstituicao('99', '   pouco   '), '');
    assert.equal(validarSubstituicao('99', 'correção do valor do serviço'), '');
    assert.equal(validarSubstituicao('1', ''), '');
});

test('o corpo JSON de um erro HTTP vira a resposta da operação', () => {
    const erro = new ErroHttp(422, 'x', { success: false, message: 'Rejeitada', detalhe: 'cStat 215' });
    assert.deepEqual(resposta(erro), { success: false, message: 'Rejeitada', detalhe: 'cStat 215' });
    assert.equal(resposta(new ErroHttp(500, 'Erro 500', 'texto')).message, 'Erro 500');
});

import { formatar, mensagemDeFalha, numero, textoPrevia } from '../../assets/js/modules/nfe/configuracoes.js';

test('a prévia da reforma soma o IBS estadual e o municipal', () => {
    assert.equal(textoPrevia('0,9', '0.1', ''), 'Numa venda de R$ 100,00: CBS R$ 0,90 · IBS R$ 0,10');
    assert.equal(numero('abc'), 0);
    assert.equal(formatar(1.005 * 2), '2,01');
});

test('falha ao salvar o certificado explica o status', () => {
    assert.match(mensagemDeFalha(404), /OPcache/);
    assert.match(mensagemDeFalha(413), /limite de upload/);
    assert.match(mensagemDeFalha(500, 'boom'), /boom/);
});
