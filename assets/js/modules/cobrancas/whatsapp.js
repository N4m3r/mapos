// "Enviar por WhatsApp" do detalhe da cobrança (views/cobrancas/visualizarCobranca.php).
// O servidor (whatsapp/enviarCobranca/<id>) responde JSON {result, mensagem};
// o resultado vira toast.

import { ErroHttp, post } from '../../lib/http.js';
import { mostrarToast } from '../../lib/toast.js';

/** Mensagem do servidor, ou a padrão quando a resposta não trouxe texto. */
export function mensagemDoEnvio(erroOuResposta, padrao = 'Falha ao enviar pelo WhatsApp.') {
    const corpo = erroOuResposta instanceof ErroHttp ? erroOuResposta.corpo : erroOuResposta;
    const texto = corpo?.mensagem ?? corpo?.message;

    return typeof texto === 'string' && texto !== '' ? texto : padrao;
}

export default function iniciar(raiz) {
    const doc = raiz.ownerDocument ?? document;

    raiz.addEventListener('click', async (evento) => {
        const botao = evento.target.closest?.('[data-whatsapp-cobranca]');
        if (!botao || botao.disabled) {
            return;
        }

        evento.preventDefault();
        botao.disabled = true;
        botao.setAttribute('aria-busy', 'true');

        try {
            const resposta = await post(botao.dataset.url, {});
            mostrarToast({
                mensagem: mensagemDoEnvio(resposta, 'Mensagem enviada.'),
                variante: resposta?.result ? 'success' : 'danger',
            }, doc);
        } catch (erro) {
            mostrarToast({ mensagem: mensagemDoEnvio(erro), variante: 'danger' }, doc);
        } finally {
            botao.disabled = false;
            botao.removeAttribute('aria-busy');
        }
    });
}
