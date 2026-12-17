// Rede de CFTV do projeto (views/obras/_rede_cftv.php): botão "Testar" de cada
// gravador (provisionamento/testarNvr, JSON {ok, mensagem}).

import { ErroHttp, post } from '../../lib/http.js';

export default function iniciar(raiz, { enviar = post } = {}) {
    raiz.addEventListener('click', async (evento) => {
        const botao = evento.target.closest?.('[data-testar-nvr]');
        if (!botao) {
            return;
        }
        const msg = botao.parentNode.querySelector('[data-nvr-msg]');
        const mostrar = (texto, ok) => {
            msg.textContent = texto;
            msg.classList.toggle('text-success-ink', ok);
            msg.classList.toggle('text-danger-ink', !ok);
        };
        msg.textContent = 'Testando…';
        botao.disabled = true;
        try {
            const r = await enviar(raiz.dataset.urlTestar, { obra_id: botao.dataset.obra, ponto_id: botao.dataset.ponto });
            mostrar(r.mensagem, Boolean(r.ok));
        } catch (falha) {
            mostrar(falha instanceof ErroHttp && falha.corpo?.mensagem ? falha.corpo.mensagem : 'Falha na comunicação com o MapOS.', false);
        }
        botao.disabled = false;
    });
}
