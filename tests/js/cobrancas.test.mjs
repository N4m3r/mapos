// Módulos das cobranças (assets/js/modules/cobrancas): regras de cálculo do
// modal "Gerar cobrança" e mensagens de erro.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { ErroHttp } from '../../assets/js/lib/http.js';
import { marcaDoModo, mensagemDoErro, modosDisponiveis, rotuloDoEnvio, totalDosMarcados } from '../../assets/js/modules/cobrancas/gerar.js';
import { mensagemDoErro as erroDaCora } from '../../assets/js/modules/cobrancas/cora.js';
import { mensagemDoEnvio } from '../../assets/js/modules/cobrancas/whatsapp.js';

const resumo = {
    subtotal_produtos: 50,
    subtotal_servicos: 50,
    outros: 0,
    desconto: 10,
    itens: [
        { chave: 's:1', tipo: 'servico', cobrado: false },
        { chave: 'p:1', tipo: 'produto', cobrado: false },
        { chave: 'p:2', tipo: 'produto', cobrado: true },
    ],
};

test('modosDisponiveis oferece só os modos que fazem sentido', () => {
    assert.deepEqual(modosDisponiveis(resumo), ['tudo', 'servicos', 'produtos', 'separado']);
    assert.deepEqual(modosDisponiveis({ itens: [{ chave: 's:1', tipo: 'servico', cobrado: false }] }), ['tudo']);
    assert.deepEqual(modosDisponiveis({ itens: [{ chave: 's:1', tipo: 'servico' }, { chave: 's:2', tipo: 'servico' }] }), ['tudo', 'separado']);
});

test('marcaDoModo marca os itens do tipo do modo', () => {
    assert.equal(marcaDoModo('tudo', 'servico'), true);
    assert.equal(marcaDoModo('servicos', 'servico'), true);
    assert.equal(marcaDoModo('servicos', 'produto'), false);
    assert.equal(marcaDoModo('produtos', 'produto'), true);
    assert.equal(marcaDoModo('separado', 'produto'), true);
});

test('totalDosMarcados rateia o desconto pelo valor escolhido', () => {
    const tudo = totalDosMarcados(resumo, [{ nome: 'A', valor: 50 }, { nome: 'B', valor: 50 }]);
    assert.equal(tudo.desconto, 10);
    assert.equal(tudo.total, 90);

    const parte = totalDosMarcados(resumo, [{ nome: 'A', valor: 50 }]);
    assert.equal(parte.desconto, 5);
    assert.equal(parte.total, 45);
    assert.equal(parte.lotes[0].valor, 45);

    assert.equal(totalDosMarcados({ desconto: 0 }, []).total, 0);
});

test('rotuloDoEnvio mostra o total e a quantidade de cobranças', () => {
    assert.match(rotuloDoEnvio(90, 1), /^Gerar cobrança de R\$\s90,00$/);
    assert.match(rotuloDoEnvio(90, 3), /^Gerar 3 cobranças \(total R\$\s90,00\)$/);
    assert.equal(rotuloDoEnvio(0, 1), 'Gerar cobrança');
});

test('mensagens de erro usam o texto do servidor sem HTML', () => {
    assert.equal(mensagemDoErro(new ErroHttp(500, 'x', { message: '<p>Falhou <b>feio</b></p>' })), 'Falhou feio');
    assert.equal(mensagemDoErro(new ErroHttp(500, '', null)), 'Erro ao criar a cobrança (HTTP 500).');
    assert.match(erroDaCora(new ErroHttp(403, '', null), 'testar'), /HTTP 403/);
    assert.equal(erroDaCora(new ErroHttp(500, 'x', { message: 'Sem certificado' }), 'testar'), 'Sem certificado');
    assert.equal(mensagemDoEnvio({ mensagem: 'Enviado' }), 'Enviado');
    assert.equal(mensagemDoEnvio(null), 'Falha ao enviar pelo WhatsApp.');
});
