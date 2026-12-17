// Visitas "não deu para fazer" do técnico (views/tecnico/nao_realizadas.php):
// reagendar (modal com a nova data) e tentar de novo (modal de confirmação).
// Os endpoints respondem JSON {success, message}.

import { ErroHttp, post } from '../../lib/http.js';

export function mensagem(corpo, padrao) {
    const texto = corpo && typeof corpo === 'object' ? corpo.message : null;

    return typeof texto === 'string' && texto.trim() !== '' ? texto : padrao;
}

export default function iniciar(raiz, { enviar = post, doc = document, recarregar = () => window.location.reload() } = {}) {
    const base = `${(raiz.dataset.urlBase ?? '').replace(/\/$/, '')}/`;

    const ligar = (idModal, seletorBotao, montar, padraoOk) => {
        const dialogo = doc.getElementById(idModal);
        const botao = dialogo?.querySelector(seletorBotao);
        if (!dialogo || !botao) {
            return;
        }
        const erro = dialogo.querySelector('[data-nr-erro]');
        const mostrar = (texto) => {
            erro.textContent = texto;
            erro.hidden = texto === '';
        };
        dialogo.addEventListener('close', () => mostrar(''));

        botao.addEventListener('click', async (evento) => {
            evento.preventDefault();
            const montado = montar(dialogo);
            if (typeof montado === 'string') {
                mostrar(montado);

                return;
            }
            mostrar('');
            botao.disabled = true;
            try {
                const corpo = await enviar(`${base}${montado.rota}`, montado.dados);
                if (corpo?.success) {
                    recarregar();

                    return;
                }
                mostrar(mensagem(corpo, padraoOk));
            } catch (falha) {
                mostrar(falha instanceof ErroHttp ? mensagem(falha.corpo, falha.message) : 'Erro de conexão.');
            }
            botao.disabled = false;
        });
    };

    ligar('reagendar-visita', '[data-nr-confirmar]', (d) => {
        const data = d.querySelector('#reag-data').value;
        if (!data) {
            return 'Escolha uma data.';
        }

        return { rota: 'reagendar_atividade', dados: { ocorrencia_id: d.querySelector('#reag-ocorrencia').value, nova_data: data } };
    }, 'Não foi possível reagendar.');

    ligar('reabrir-visita', '[data-nr-confirmar]', (d) => ({ rota: 'reabrir_atividade', dados: { ocorrencia_id: d.querySelector('#reabrir-ocorrencia').value } }), 'Não foi possível reabrir.');
}
