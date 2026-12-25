// Editores de e-mail (views/emails/editarTemplate.php e layoutTemplate.php):
// - botões [data-tag] inserem a tag no cursor do último campo [data-campo-tags]
//   focado (o corpo, se nenhum foi focado);
// - [data-acao="previsualizar"] copia os campos atuais para o formulário
//   oculto [data-previa] (cada <input type=hidden> recebe o valor do campo de
//   mesmo name) e o envia para o iframe; uma pré-visualização já abre ao carregar.

import { tokenCsrf } from '../../lib/http.js';

export function inserirNoCursor(campo, texto) {
    const inicio = campo.selectionStart ?? campo.value.length;
    const fim = campo.selectionEnd ?? inicio;

    campo.value = campo.value.slice(0, inicio) + texto + campo.value.slice(fim);
    const posicao = inicio + texto.length;
    campo.focus();
    campo.setSelectionRange(posicao, posicao);
}

export function copiarParaPrevia(previa, origem) {
    for (const oculto of previa.querySelectorAll('input[type=hidden]')) {
        const campo = origem.querySelector(`[name="${oculto.name}"]`);
        if (campo && campo !== oculto && 'value' in campo) {
            oculto.value = campo.value;
        }
    }
}

// A pré-visualização é um POST que regenera o token do CSRF: sem isto, o
// próximo envio (prévia ou "Salvar") vai com o token velho e recebe 403.
export function sincronizarCsrf(raiz, csrf) {
    if (!csrf) {
        return;
    }
    for (const campo of raiz.querySelectorAll(`input[name="${csrf.campo}"]`)) {
        campo.value = csrf.valor;
    }
}

export default function iniciar(raiz) {
    const previa = raiz.querySelector('form[data-previa]');
    const campos = Array.from(raiz.querySelectorAll('[data-campo-tags]'));
    let ultimo = raiz.querySelector('textarea[data-campo-tags]') ?? campos[0] ?? null;

    for (const campo of campos) {
        campo.addEventListener('focus', () => {
            ultimo = campo;
        });
    }

    for (const botao of raiz.querySelectorAll('[data-tag]')) {
        botao.addEventListener('click', () => {
            if (ultimo) {
                inserirNoCursor(ultimo, botao.dataset.tag);
            }
        });
    }

    const previsualizar = () => {
        if (!previa) {
            return;
        }
        sincronizarCsrf(raiz, tokenCsrf());
        // Os campos de edição ficam fora do formulário oculto, no <main> da página.
        copiarParaPrevia(previa, raiz);
        previa.submit();
    };

    raiz.addEventListener('submit', () => sincronizarCsrf(raiz, tokenCsrf()), true);
    raiz.querySelector('[data-acao="previsualizar"]')?.addEventListener('click', previsualizar);
    previsualizar();
}
