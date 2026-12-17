// Configurações (views/mapos/configurar.php, #2846): os botões de marcador
// ({CLIENTE_NOME}...) inserem o texto na mensagem de WhatsApp, na posição do
// cursor. Na aba API, o botão data-copiar copia a URL base da API.

import { copiar } from '../conecte/copiar.js';
import { mostrarToast } from '../../lib/toast.js';
import { post } from '../../lib/http.js';

/** Texto com o marcador inserido entre inicio e fim, e a nova posição do cursor. */
export function inserirMarcador(texto, marcador, inicio = texto.length, fim = inicio) {
    const novo = texto.slice(0, inicio) + marcador + texto.slice(fim);

    return { texto: novo, cursor: inicio + marcador.length };
}

/** Envia o e-mail de teste com anexo (mapos/testarEmailAnexo) e mostra o resultado em toast. */
async function enviarTesteDeEmail(botao, doc) {
    const campo = doc.getElementById(botao.dataset.testeEmail);
    const url = botao.closest('[data-teste-email-url]')?.dataset.testeEmailUrl;
    const email = campo?.value.trim() ?? '';
    if (!url || email === '') {
        mostrarToast({ mensagem: 'Informe o e-mail de destino.', variante: 'warning' }, doc);
        return;
    }

    botao.disabled = true;
    try {
        const resposta = await post(url, { email });
        mostrarToast({ mensagem: resposta.mensagem ?? 'E-mail de teste enviado.', variante: 'success' }, doc);
    } catch (erro) {
        mostrarToast({ mensagem: erro.corpo?.mensagem ?? erro.message ?? 'Falha no envio.', variante: 'danger' }, doc);
    } finally {
        botao.disabled = false;
    }
}

export default function iniciar(raiz, { doc = document } = {}) {
    // A barra de abas rola na horizontal: a aba aberta pode ficar fora da
    // área visível (celular, ou as últimas abas a 1280px).
    raiz.querySelector('nav [aria-current="page"]')?.scrollIntoView?.({ block: 'nearest', inline: 'center' });

    raiz.addEventListener('click', (evento) => {
        const botaoTeste = evento.target.closest?.('[data-teste-email]');
        if (botaoTeste) {
            enviarTesteDeEmail(botaoTeste, doc);
            return;
        }

        const botaoCopiar = evento.target.closest?.('[data-copiar]');
        const alvoCopiar = botaoCopiar ? doc.getElementById(botaoCopiar.dataset.copiar) : null;
        if (alvoCopiar) {
            copiar(alvoCopiar).then((copiou) => mostrarToast(copiou
                ? { mensagem: 'URL copiada.', variante: 'success' }
                : { mensagem: 'Não foi possível copiar sozinho: a URL ficou selecionada, use Ctrl+C.', variante: 'warning' }, doc));
            return;
        }

        const botao = evento.target.closest?.('[data-marcador]');
        const campo = botao ? doc.getElementById(botao.dataset.marcadorAlvo) : null;
        if (!campo) {
            return;
        }

        const { texto, cursor } = inserirMarcador(campo.value, botao.dataset.marcador, campo.selectionStart ?? campo.value.length, campo.selectionEnd ?? campo.value.length);
        campo.value = texto;
        campo.focus();
        campo.setSelectionRange?.(cursor, cursor);
    });
}
