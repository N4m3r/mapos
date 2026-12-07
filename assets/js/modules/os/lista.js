// Listagem de OS (views/os/os.php): troca rápida de status (os/alterarStatusAction,
// do fork) e autocomplete do cliente de destino ao copiar a OS (os/duplicar).
//
// Os modais são abertos pelo componentes/modal; os valores da linha chegam
// pelos campos [data-modal-valor] (o id da OS no input oculto do formulário).

import { iniciarAutocompletes } from '../../lib/autocomplete.js';
import { marcarCarregando } from '../../lib/formulario.js';
import { ErroHttp, post } from '../../lib/http.js';

/** Mensagem da resposta da troca de status ({success, message}) ou texto padrão. */
export function mensagemDaTroca(corpo, padrao = 'Não foi possível alterar o status.') {
    const texto = corpo && typeof corpo === 'object' ? corpo.message : null;

    return typeof texto === 'string' && texto.trim() !== '' ? texto : padrao;
}

export default function iniciar(raiz, { enviar = post, doc = document, recarregar = () => window.location.reload() } = {}) {
    const duplicar = doc.getElementById('duplicar-os');
    if (duplicar) {
        iniciarAutocompletes(duplicar);
    }

    const form = doc.getElementById('form-status-rapido');
    if (!form) {
        return;
    }

    const dialogo = doc.getElementById('status-rapido');
    const campoStatus = doc.getElementById('status-rapido-novo');
    const erro = dialogo?.querySelector('[data-os-status-erro]');
    const botao = dialogo?.querySelector('button[type="submit"]');

    const mostrarErro = (texto) => {
        if (erro) {
            erro.textContent = texto;
            erro.hidden = texto === '';
        }
    };

    dialogo?.addEventListener('close', () => mostrarErro(''));

    form.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        mostrarErro('');

        if (!campoStatus?.value) {
            mostrarErro('Escolha o novo status.');

            return;
        }

        marcarCarregando(botao, true);
        try {
            const dados = new FormData(form);
            dados.set('status', campoStatus.value);
            const corpo = await enviar(form.action, dados, { headers: { Accept: 'application/json' } });
            if (corpo?.success) {
                recarregar();

                return;
            }
            mostrarErro(mensagemDaTroca(corpo));
        } catch (falha) {
            mostrarErro(falha instanceof ErroHttp ? mensagemDaTroca(falha.corpo, falha.message) : 'Falha de comunicação. Tente de novo.');
        }
        marcarCarregando(botao, false);
    });
}
