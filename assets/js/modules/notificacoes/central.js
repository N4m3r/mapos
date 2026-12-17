// Central de Notificações (views/notificacoes/central.php): testes de envio da
// aba Canais (e-mail e WhatsApp) e a confirmação de exclusão. O servidor
// responde JSON {result, mensagem}; o resultado aparece no parágrafo
// data-teste-saida.

import { post } from '../../lib/http.js';
import { ligarAcoes, mensagemDaResposta } from './acao.js';

function mostrar(saida, texto, ok) {
    saida.textContent = texto;
    saida.classList.toggle('text-success-ink', ok);
    saida.classList.toggle('text-danger-ink', !ok);
    saida.classList.toggle('text-muted', false);
}

async function enviar(url, dados, saida, botoes) {
    botoes.forEach((b) => { b.disabled = true; });
    mostrar(saida, 'Enviando…', true);

    try {
        const resposta = await post(url, dados);
        mostrar(saida, mensagemDaResposta(resposta, 'Concluído.'), Boolean(resposta?.result));
    } catch (erro) {
        mostrar(saida, mensagemDaResposta(erro, 'Falha na operação.'), false);
    } finally {
        botoes.forEach((b) => { b.disabled = false; });
    }
}

export default function iniciar(raiz) {
    const doc = raiz.ownerDocument ?? document;
    ligarAcoes(doc);

    const campo = (id) => doc.getElementById(id);

    const botoesWpp = [...raiz.querySelectorAll('[data-teste-wpp]')];
    for (const botao of botoesWpp) {
        botao.addEventListener('click', () => {
            const numero = (campo('nt_teste_numero')?.value ?? '').trim();
            const envio = botao.dataset.testeWpp === 'envio';
            const saida = raiz.querySelector('[data-teste-saida="wpp"]');
            if (envio && numero === '') {
                mostrar(saida, 'Informe o número (com DDI e DDD) para enviar o teste.', false);
                return;
            }
            enviar(botao.dataset.url, envio ? { numero } : {}, saida, botoesWpp);
        });
    }

    const botaoEmail = raiz.querySelector('[data-teste-email]');
    botaoEmail?.addEventListener('click', () => {
        const destino = (campo('nt_teste_email')?.value ?? '').trim();
        const saida = raiz.querySelector('[data-teste-saida="email"]');
        if (destino === '') {
            mostrar(saida, 'Informe um e-mail para receber o teste.', false);
            return;
        }
        enviar(botaoEmail.dataset.url, { email: destino }, saida, [botaoEmail]);
    });
}
