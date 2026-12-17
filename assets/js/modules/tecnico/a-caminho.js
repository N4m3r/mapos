// "Estou a caminho": avisa o cliente por WhatsApp (POST tecnico/a_caminho).
// Sem internet não enfileira: avisa o técnico que o cliente não foi avisado.
// O servidor é a fonte da verdade da anti-repetição; o localStorage só evita
// mostrar o botão de novo neste aparelho. Qualquer [data-a-caminho="<osId>"]
// (assistente da OS e cartão do início) dispara o aviso.

import { post } from '../../lib/http.js';
import { aviso } from '../checkin/base.js';

const chave = (osId) => `tecACaminho:${osId}`;

export function lerAviso(osId, armazenamento = globalThis.localStorage) {
    try {
        const v = JSON.parse(armazenamento.getItem(chave(osId)) || 'null');
        if (v && v.dia === new Date().toDateString()) {
            return v;
        }
    } catch {
        // Valor corrompido: ignora.
    }

    return null;
}

function gravarAviso(osId, hora) {
    try {
        localStorage.setItem(chave(osId), JSON.stringify({ hora, dia: new Date().toDateString() }));
    } catch {
        // Armazenamento bloqueado.
    }
}

function textoOk(hora) {
    const s = document.createElement('span');
    s.className = 'inline-flex min-h-11 items-center rounded-md bg-success-soft px-3 text-label-md text-success-ink';
    s.setAttribute('role', 'status');
    s.textContent = `Cliente avisado às ${hora}`;

    return s;
}

export default function iniciar(raiz) {
    const url = raiz.dataset.url || `${document.querySelector('meta[name="base-url"]')?.content ?? '/'}index.php/tecnico/a_caminho`;
    window.TecACaminho = { lerAviso };

    for (const botao of document.querySelectorAll('[data-a-caminho]')) {
        const feito = lerAviso(botao.dataset.aCaminho);
        if (feito) {
            botao.replaceWith(textoOk(feito.hora));
        }
    }

    document.addEventListener('click', async (evento) => {
        const botao = evento.target.closest?.('[data-a-caminho]');
        if (!botao || botao.disabled) {
            return;
        }
        const osId = botao.dataset.aCaminho;
        if (!navigator.onLine) {
            aviso('Sem internet: o cliente não foi avisado.', 'error');

            return;
        }
        const rotulo = botao.innerHTML;
        botao.disabled = true;
        botao.textContent = 'Avisando...';
        try {
            const r = await post(url, { os_id: osId });
            if (!r?.success) {
                throw new Error(r?.message || 'Não foi possível avisar o cliente.');
            }
            const hora = r.hora || new Date().toTimeString().slice(0, 5);
            gravarAviso(osId, hora);
            document.dispatchEvent(new CustomEvent('tec:aCaminho', { detail: { osId, hora } }));
            botao.replaceWith(textoOk(hora));
        } catch (erro) {
            botao.disabled = false;
            botao.innerHTML = rotulo;
            aviso(erro?.corpo?.message || erro.message || 'Sem internet: o cliente não foi avisado.', 'error');
        }
    });
}
