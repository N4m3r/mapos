// Emissão de NF-e a partir da listagem de vendas (views/vendas/vendas.php).
//
// O botão de uma venda faturada (data-modal-abrir="transmitir-nfe-venda" e
// data-valor-id) abre o modal; "Transmitir" faz POST em nfe/emitirNfe/<id>,
// (URL em data-url-emitir do modal), que responde JSON {success, message, urlXml?, urlDanfe?}. Sem recarregar a
// página, o resultado aparece no modal, com os links do XML e do DANFE.

import { ErroHttp, post } from '../../lib/http.js';

/** Mensagem do servidor (corpo JSON) ou texto padrão. */
export function mensagemDaResposta(resposta, padrao = 'Falha de comunicação com o servidor.') {
    const texto = resposta && typeof resposta === 'object' ? resposta.message : null;

    return typeof texto === 'string' && texto.trim() !== '' ? texto : padrao;
}

export default function iniciar(raiz) {
    const modal = raiz.querySelector('#transmitir-nfe-venda');
    if (!modal) {
        return;
    }

    const campoId = modal.querySelector('[data-nfe="id"]');
    const confirmacao = modal.querySelector('[data-nfe="confirmacao"]');
    const retorno = modal.querySelector('[data-nfe="retorno"]');
    const acoes = modal.querySelector('[data-nfe="acoes"]');
    const linkXml = modal.querySelector('[data-nfe="xml"]');
    const linkDanfe = modal.querySelector('[data-nfe="danfe"]');
    const botao = modal.querySelector('[data-nfe="transmitir"]');
    const urlEmitir = modal.dataset.urlEmitir ?? '';
    let emitida = false;

    const mostrar = (texto, erro = false) => {
        retorno.textContent = texto;
        retorno.hidden = texto === '';
        retorno.className = `rounded-md border p-3 text-caption ${erro ? 'border-danger-ink text-danger-ink' : 'border-border text-text'}`;
    };

    const reiniciar = () => {
        emitida = false;
        confirmacao.hidden = false;
        acoes.hidden = true;
        botao.hidden = false;
        botao.disabled = false;
        mostrar('');
    };

    // O gatilho pode estar fora do elemento do módulo (ex.: cabeçalho da venda).
    document.addEventListener('click', (evento) => {
        const gatilho = evento.target.closest?.('[data-modal-abrir="transmitir-nfe-venda"]');
        if (gatilho) {
            campoId.value = gatilho.getAttribute('data-valor-id') ?? '';
            reiniciar();
        }
    });

    modal.addEventListener('close', () => {
        if (emitida) {
            window.location.reload();
        }
    });

    botao.addEventListener('click', async () => {
        const id = Number(campoId.value);
        if (!Number.isInteger(id) || id <= 0) {
            return;
        }

        botao.disabled = true;
        confirmacao.hidden = true;
        mostrar('Transmitindo para a SEFAZ, aguarde...');

        let resposta;
        try {
            resposta = await post(`${urlEmitir.replace(/\/$/, '')}/${id}`, {});
        } catch (erro) {
            mostrar(erro instanceof ErroHttp ? mensagemDaResposta(erro.corpo, erro.message) : 'Falha de comunicação com o servidor.', true);
            confirmacao.hidden = false;
            botao.disabled = false;

            return;
        }

        if (resposta && resposta.success) {
            emitida = true;
            mostrar(mensagemDaResposta(resposta, 'NF-e transmitida.'));
            linkXml.hidden = !resposta.urlXml;
            if (resposta.urlXml) {
                linkXml.href = resposta.urlXml;
            }
            linkDanfe.href = resposta.urlDanfe ?? '#';
            acoes.hidden = false;
            botao.hidden = true;
        } else {
            mostrar(mensagemDaResposta(resposta), true);
            confirmacao.hidden = false;
            botao.disabled = false;
        }
    });
}
