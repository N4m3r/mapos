// Central de Atendimento (views/os/atribuir_tecnico.php).
//
// - troca de status inline (os/alterarStatusAction, JSON {success, message});
// - modal "Atribuir técnico": mostra o aviso de troca quando a OS já tem técnico;
// - não realizadas: reagendar e reabrir (os/resolverNaoRealizadaAction).
//
// Atribuir e remover técnico são formulários POST comuns (com CSRF) nos modais.

import { ErroHttp, post } from '../../lib/http.js';
import { mostrarToast } from '../../lib/toast.js';

/** Mensagem do servidor ({success, message}) ou o texto padrão. */
export function mensagemDaResposta(corpo, padrao) {
    const texto = corpo && typeof corpo === 'object' ? corpo.message : null;

    return typeof texto === 'string' && texto.trim() !== '' ? texto : padrao;
}

export default function iniciar(raiz, { enviar = post, doc = document, recarregar = () => window.location.reload() } = {}) {
    const base = `${(raiz.dataset.urlBase ?? '').replace(/\/$/, '')}/`;

    // ---- Troca de status inline ----
    doc.addEventListener('change', async (evento) => {
        const campo = evento.target.closest?.('[data-central-status]');
        if (!campo) {
            return;
        }

        const atual = campo.dataset.atual;
        const novo = campo.value;
        if (novo === atual) {
            return;
        }

        campo.disabled = true;
        try {
            const corpo = await enviar(`${base}alterarStatusAction`, { os_id: campo.dataset.os, status: novo });
            if (corpo?.success) {
                campo.dataset.atual = novo;
                mostrarToast({ mensagem: mensagemDaResposta(corpo, 'Status alterado.'), variante: 'success' });
            } else {
                campo.value = atual;
                mostrarToast({ mensagem: mensagemDaResposta(corpo, 'Erro ao alterar o status.'), variante: 'danger' });
            }
        } catch (falha) {
            campo.value = atual;
            mostrarToast({ mensagem: falha instanceof ErroHttp ? mensagemDaResposta(falha.corpo, falha.message) : 'Falha de comunicação ao alterar o status.', variante: 'danger' });
        } finally {
            campo.disabled = false;
        }
    });

    // ---- Atribuir: aviso do técnico atual ----
    const atribuir = doc.getElementById('atribuir-tecnico');
    const aviso = atribuir?.querySelector('[data-central-tecnico-atual]');
    doc.addEventListener('click', (evento) => {
        const gatilho = evento.target.closest?.('[data-modal-abrir="atribuir-tecnico"]');
        if (gatilho && aviso) {
            aviso.hidden = !gatilho.dataset.valorTecnico;
        }
    });

    // ---- Não realizadas ----
    const resolver = async (dialogo, dados, botao) => {
        const erro = dialogo.querySelector('[data-central-erro]');
        const mostrarErro = (texto) => {
            if (erro) {
                erro.textContent = texto;
                erro.hidden = texto === '';
            }
        };

        mostrarErro('');
        botao.disabled = true;
        try {
            const corpo = await enviar(`${base}resolverNaoRealizadaAction`, dados);
            if (corpo?.success) {
                recarregar();

                return;
            }
            mostrarErro(mensagemDaResposta(corpo, 'Não foi possível concluir.'));
        } catch (falha) {
            mostrarErro(falha instanceof ErroHttp ? mensagemDaResposta(falha.corpo, falha.message) : 'Falha de comunicação. Tente de novo.');
        }
        botao.disabled = false;
    };

    const reagendar = doc.getElementById('reagendar-os');
    reagendar?.querySelector('[data-central-reagendar]')?.addEventListener('click', (evento) => {
        const data = reagendar.querySelector('#reagendar-data');
        if (!data?.value) {
            const erro = reagendar.querySelector('[data-central-erro]');
            erro.textContent = 'Informe a nova data.';
            erro.hidden = false;

            return;
        }
        resolver(reagendar, { ocorrencia_id: reagendar.querySelector('#reagendar-ocorrencia').value, acao: 'reagendar', nova_data: data.value }, evento.currentTarget);
    });
    reagendar?.addEventListener('close', () => {
        reagendar.querySelector('#reagendar-data').value = '';
        reagendar.querySelector('[data-central-erro]').hidden = true;
    });

    const reabrir = doc.getElementById('reabrir-os');
    reabrir?.querySelector('[data-central-reabrir]')?.addEventListener('click', (evento) => {
        evento.preventDefault();
        resolver(reabrir, { ocorrencia_id: reabrir.querySelector('#reabrir-ocorrencia').value, acao: 'reabrir' }, evento.currentTarget);
    });
}
