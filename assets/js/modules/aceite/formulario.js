// Aceite do serviço na página pública (views/aceite/publico.php).
//
// Liga o quadro de assinatura (assets/js/lib/assinatura.js, importado) e confere os campos antes de enviar. Os
// botões Aceitar e Recusar são de envio (name="decisao"): sem JavaScript a
// recusa ainda funciona, e o servidor valida tudo de novo (Aceite::confirmar).
//
// - Aceitar exige nome, Nº do chamado (quando a OS pede) e assinatura; a
//   assinatura vai em base64 no campo oculto "assinatura".
// - Recusar exige nome e o motivo.
// - Os dois pedem a confirmação (data-confirmar do botão).

import { marcarCarregando, mostrarErroDoCampo } from '../../lib/formulario.js';
import { AssinaturaCanvas } from '../../lib/assinatura.js';

/**
 * Erros por campo da decisão. Mensagens vazias significam campo válido.
 *
 * @param {{nome: string, obs: string, chamado: string|null, assinaturaVazia: boolean}} valores
 * @param {'aceito'|'recusado'} decisao
 */
export function validar({ nome, obs, chamado = null, assinaturaVazia }, decisao) {
    const erros = {};

    if (String(nome ?? '').trim() === '') {
        erros.nome = 'Informe seu nome.';
    }
    if (decisao === 'aceito') {
        if (chamado !== null && String(chamado).trim() === '') {
            erros.chamado_id = 'Informe o Nº do chamado para aprovar o serviço.';
        }
        if (assinaturaVazia) {
            erros.assinatura = 'Assine no quadro para confirmar o aceite.';
        }
    } else if (String(obs ?? '').trim() === '') {
        erros.obs = 'Descreva o motivo da recusa.';
    }

    return erros;
}

export default function iniciar(formulario) {
    formulario.noValidate = true;

    const campos = {
        nome: formulario.querySelector('[name="nome"]'),
        obs: formulario.querySelector('[name="obs"]'),
        chamado_id: formulario.querySelector('[name="chamado_id"]'),
    };
    const dadosAssinatura = formulario.querySelector('[data-assinatura-dados]');
    const canvas = formulario.querySelector('#canvasAssinatura');
    const caixa = formulario.querySelector('[data-assinatura-caixa]');
    const Assinatura = AssinaturaCanvas;
    const quadro = Assinatura && canvas ? new Assinatura('canvasAssinatura', { altura: 180 }) : null;

    formulario.querySelector('[data-assinatura-limpar]')?.addEventListener('click', () => quadro?.limpar());

    const erroAssinatura = (mensagem) => {
        caixa?.classList.toggle('border-danger', Boolean(mensagem));
        caixa?.classList.toggle('border-input', !mensagem);
        canvas?.setAttribute('aria-invalid', mensagem ? 'true' : 'false');
        mostrarErroDoCampo(canvas, mensagem);
    };

    formulario.addEventListener('input', (evento) => {
        if (evento.target.getAttribute?.('aria-invalid') === 'true' && evento.target.value.trim() !== '') {
            mostrarErroDoCampo(evento.target, '');
        }
    });

    formulario.addEventListener('submit', (evento) => {
        const botao = evento.submitter;
        const decisao = botao?.dataset.decisao === 'recusado' ? 'recusado' : 'aceito';
        const erros = validar({
            nome: campos.nome?.value,
            obs: campos.obs?.value,
            chamado: campos.chamado_id ? campos.chamado_id.value : null,
            assinaturaVazia: quadro ? quadro.estaVazio() : false,
        }, decisao);

        for (const nome of ['nome', 'obs', 'chamado_id']) {
            if (campos[nome]) {
                mostrarErroDoCampo(campos[nome], erros[nome] ?? '');
            }
        }
        erroAssinatura(erros.assinatura ?? '');

        const primeiro = erros.nome ? campos.nome : erros.chamado_id ? campos.chamado_id : erros.assinatura ? canvas : erros.obs ? campos.obs : null;
        if (primeiro) {
            evento.preventDefault();
            primeiro.scrollIntoView?.({ block: 'center' });
            primeiro.focus?.();
            return;
        }

        const pergunta = botao?.dataset.confirmar;
        if (pergunta && !window.confirm(pergunta)) {
            evento.preventDefault();
            return;
        }

        if (dadosAssinatura) {
            dadosAssinatura.value = decisao === 'aceito' && quadro ? quadro.obterImagem() : '';
        }

        // O botão desabilitado não envia o name/value dele: a decisão vai num
        // campo oculto antes de travar o botão.
        if (botao?.name) {
            const oculto = document.createElement('input');
            oculto.type = 'hidden';
            oculto.name = botao.name;
            oculto.value = botao.value;
            oculto.dataset.decisaoOculta = '';
            formulario.append(oculto);
        }
        marcarCarregando(botao, true);
    });

    window.addEventListener('pageshow', () => {
        formulario.querySelectorAll('[data-decisao-oculta]').forEach((campo) => campo.remove());
        for (const botao of formulario.querySelectorAll('[type=submit][aria-busy=true]')) {
            marcarCarregando(botao, false);
        }
    });
}
