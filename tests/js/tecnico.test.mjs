import assert from 'node:assert/strict';
import { test } from 'node:test';

import { mensagemDaResposta } from '../../assets/js/modules/os/central.js';
import { combina } from '../../assets/js/modules/tecnico/busca.js';
import { numeroWhatsApp } from '../../assets/js/modules/tecnico/assinatura-solicitante.js';
import { normalizarQuantidade } from '../../assets/js/modules/tecnico/nova-atividade.js';
import { extrairSerial } from '../../assets/js/modules/tecnico/provisionar-camera.js';

test('extrairSerial lê o rótulo S/N ou SN do QR', () => {
    assert.equal(extrairSerial('MODEL:DS-2CD S/N: k12345678 FW:1'), 'K12345678');
    assert.equal(extrairSerial('SERIAL=abc-12345'), 'ABC-12345');
});

test('extrairSerial escolhe o maior token com letras e números e ignora URLs', () => {
    assert.equal(extrairSerial('https://x.com/a1b2c3d4e5 DS2CD2143G0 ab12'), 'DS2CD2143G0');
    assert.equal(extrairSerial('semserie'), 'SEMSERIE');
});

test('normalizarQuantidade devolve inteiro >= 1', () => {
    assert.equal(normalizarQuantidade('3'), 3);
    assert.equal(normalizarQuantidade('0'), 1);
    assert.equal(normalizarQuantidade('-4'), 1);
    assert.equal(normalizarQuantidade(''), 1);
    assert.equal(normalizarQuantidade('abc'), 1);
});

test('numeroWhatsApp acrescenta 55 só ao número sem país', () => {
    assert.equal(numeroWhatsApp('(11) 91234-5678'), '5511912345678');
    assert.equal(numeroWhatsApp('+55 11 91234-5678'), '5511912345678');
    assert.equal(numeroWhatsApp(''), '');
    assert.equal(numeroWhatsApp(null), '');
});

test('combina: busca vazia mostra tudo e o termo filtra o texto da OS', () => {
    assert.equal(combina('joão rua a', ''), true);
    assert.equal(combina('joão rua a', 'rua'), true);
    assert.equal(combina('joão rua a', 'maria'), false);
    assert.equal(combina(undefined, 'x'), false);
});

test('mensagemDaResposta usa o texto do servidor ou o padrão', () => {
    assert.equal(mensagemDaResposta({ message: 'Sem permissão.' }, 'Erro'), 'Sem permissão.');
    assert.equal(mensagemDaResposta({ message: '  ' }, 'Erro'), 'Erro');
    assert.equal(mensagemDaResposta(null, 'Erro'), 'Erro');
});
