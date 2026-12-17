// Decisão do orçamento na página pública de aprovação (views/aprovacao/publico.php).
//
// Os botões Aprovar e Reprovar são de envio (name="decisao"), então a página
// funciona sem JavaScript e o servidor valida de novo (Aprovacao::confirmar).
// Aqui o navegador só confere o nome e, para reprovar, o motivo; mostra o erro
// no campo e pede a confirmação (data-confirmar do botão) antes de enviar.

import { marcarCarregando, mostrarErroDoCampo } from '../../lib/formulario.js';

/**
 * Erros por campo da decisão. Mensagens vazias significam campo válido.
 *
 * @param {{nome: string, obs: string}} valores
 * @param {{exigeMotivo?: boolean}} opcoes
 */
export function validar({ nome, obs }, { exigeMotivo = false } = {}) {
    const erros = {};

    if (String(nome ?? '').trim() === '') {
        erros.nome = 'Informe seu nome.';
    }
    if (exigeMotivo && String(obs ?? '').trim() === '') {
        erros.obs = 'Descreva o motivo da reprovação.';
    }

    return erros;
}

export default function iniciar(formulario) {
    formulario.noValidate = true;

    const nome = formulario.querySelector('[name="nome"]');
    const obs = formulario.querySelector('[name="obs"]');

    formulario.addEventListener('input', (evento) => {
        if (evento.target.getAttribute?.('aria-invalid') === 'true' && evento.target.value.trim() !== '') {
            mostrarErroDoCampo(evento.target, '');
        }
    });

    formulario.addEventListener('submit', (evento) => {
        const botao = evento.submitter;
        const erros = validar(
            { nome: nome?.value, obs: obs?.value },
            { exigeMotivo: botao?.hasAttribute('data-exige-motivo') ?? false },
        );

        mostrarErroDoCampo(nome, erros.nome ?? '');
        if (obs) {
            mostrarErroDoCampo(obs, erros.obs ?? '');
        }

        if (erros.nome || erros.obs) {
            evento.preventDefault();
            (erros.nome ? nome : obs).focus();
            return;
        }

        const pergunta = botao?.dataset.confirmar;
        if (pergunta && !window.confirm(pergunta)) {
            evento.preventDefault();
            return;
        }

        // O botão desabilitado não envia o name/value dele: o valor da decisão
        // vai num campo oculto antes de travar o botão.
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
