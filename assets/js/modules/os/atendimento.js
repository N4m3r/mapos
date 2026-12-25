// Aba "Atendimento" da OS (views/os/partes/atendimento.php): remove uma foto ou
// uma assinatura do atendimento sem recarregar. O formulário oculto
// [data-atendimento-remover] é enviado pelo botão de confirmação do modal-confirm;
// o endpoint (checkin/removerFoto, checkin/removerAssinatura) responde
// {success, message} e o item sai da tela.

import { ErroHttp, post as postPadrao } from '../../lib/http.js';
import { marcarCarregando } from '../../lib/formulario.js';
import { mostrarToast } from '../../lib/toast.js';

/** Corpo da resposta como objeto, venha como JSON lido ou como texto. */
export function lerCorpo(corpo) {
    if (corpo && typeof corpo === 'object') {
        return corpo;
    }
    try {
        const lido = JSON.parse(String(corpo ?? ''));

        return lido && typeof lido === 'object' ? lido : {};
    } catch {
        return {};
    }
}

export default function iniciar(raiz, { post = postPadrao, doc = document } = {}) {
    const toast = (mensagem, variante) => mostrarToast({ mensagem, variante, duracao: variante === 'danger' ? 8000 : 5000 }, doc);

    doc.addEventListener('submit', async (evento) => {
        const form = evento.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.atendimentoRemover) {
            return;
        }

        evento.preventDefault();
        const tipo = form.dataset.atendimentoRemover;
        const campo = form.querySelector('input[type="hidden"]');
        const id = campo?.value ?? '';
        const dialogo = doc.getElementById(`remover-${tipo}-atendimento`);
        const botao = doc.querySelector(`[type="submit"][form="${form.id}"]`);

        if (id === '') {
            return;
        }

        marcarCarregando(botao, true);
        let corpo;
        try {
            corpo = lerCorpo(await post(form.getAttribute('action'), { [campo.name]: id }));
        } catch (falha) {
            corpo = falha instanceof ErroHttp ? lerCorpo(falha.corpo) : { message: 'Sem conexão com o servidor. Confira a internet e tente de novo.' };
        }
        marcarCarregando(botao, false);
        dialogo?.close?.();

        if (corpo.success === true) {
            doc.querySelector(`[data-atendimento-item="${tipo}-${CSS.escape(id)}"]`)?.remove();
            toast(typeof corpo.message === 'string' && corpo.message !== '' ? corpo.message : 'Removido.', 'success');

            return;
        }
        toast(typeof corpo.message === 'string' && corpo.message !== '' ? corpo.message : 'Não foi possível remover.', 'danger');
    });
}
