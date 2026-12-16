// Ações sobre uma nota (views/nfe/gerenciar.php): cancelar, retransmitir
// (mesmo número) e substituir NFS-e. Os modais são do componente modal; o
// modal.js leva nota, número e endpoint do botão da linha para os campos
// data-modal-valor. Todo texto do servidor entra por textContent.

import { ErroHttp, post } from '../../lib/http.js';

export const MIN_JUSTIFICATIVA = 15;

const CLASSES = {
    erro: 'rounded-md bg-danger-soft p-3 text-body-md text-danger-ink whitespace-pre-wrap',
    sucesso: 'rounded-md bg-success-soft p-3 text-body-md text-success-ink',
    info: 'rounded-md bg-info-soft p-3 text-body-md text-info-ink',
};

/** Validação local antes de enviar; devolve a mensagem de erro ou ''. */
export function validarJustificativa(texto) {
    return String(texto ?? '').length < MIN_JUSTIFICATIVA
        ? `A justificativa deve ter no mínimo ${MIN_JUSTIFICATIVA} caracteres.`
        : '';
}

/** Para o motivo 99 (Outros) a descrição tem o mesmo mínimo. */
export function validarSubstituicao(motivo, descricao) {
    return motivo === '99' && String(descricao ?? '').trim().length < MIN_JUSTIFICATIVA
        ? `Para "Outros" (99), a descrição precisa ter no mínimo ${MIN_JUSTIFICATIVA} caracteres.`
        : '';
}

/** Mostra uma mensagem (e, se houver, o retorno técnico) na região de retorno. */
export function mostrarRetorno(regiao, tipo, mensagem, detalhe = '') {
    regiao.replaceChildren();
    const caixa = document.createElement('div');
    caixa.className = CLASSES[tipo];
    caixa.textContent = mensagem;

    if (detalhe) {
        const bloco = document.createElement('details');
        bloco.className = 'mt-2';
        const titulo = document.createElement('summary');
        titulo.className = 'cursor-pointer text-caption font-medium';
        titulo.textContent = 'Ver detalhes técnicos';
        const pre = document.createElement('pre');
        pre.className = 'mt-2 max-h-64 overflow-auto font-mono text-caption whitespace-pre-wrap';
        pre.textContent = detalhe;
        bloco.append(titulo, pre);
        caixa.append(bloco);
    }

    regiao.append(caixa);
}

/** Corpo de resposta (sucesso ou ErroHttp) em { success, message, detalhe, urlDanfe }. */
export function resposta(erroOuCorpo) {
    if (erroOuCorpo instanceof ErroHttp) {
        const corpo = erroOuCorpo.corpo;
        return typeof corpo === 'object' && corpo ? corpo : { success: false, message: erroOuCorpo.message };
    }

    return erroOuCorpo;
}

async function enviar(url, dados) {
    try {
        return resposta(await post(url, dados));
    } catch (erro) {
        return erro instanceof ErroHttp ? resposta(erro) : { success: false, message: 'Falha de comunicação com o servidor.' };
    }
}

export default function iniciar(raiz) {
    const modal = (id) => raiz.querySelector(`#${id}`);
    const campo = (dialogo, nome) => dialogo.querySelector(`[data-nfe-campo="${nome}"]`);
    const retorno = (dialogo) => dialogo.querySelector('[data-nfe-retorno]');

    // Ao fechar um modal depois de um sucesso, recarrega a listagem.
    const recarregarAoFechar = (dialogo, pronto) => {
        dialogo.addEventListener('close', () => {
            if (pronto()) {
                window.location.reload();
            }
        });
    };

    const aoAbrir = (dialogo, preparar) => {
        document.addEventListener('click', (evento) => {
            if (evento.target.closest?.(`[data-modal-abrir="${dialogo.id}"]`)) {
                preparar();
            }
        });
    };

    const executar = async (botao, regiao, mensagemEnvio, requisicao, sucesso) => {
        botao.disabled = true;
        mostrarRetorno(regiao, 'info', mensagemEnvio);
        const r = await requisicao();

        if (r?.success) {
            mostrarRetorno(regiao, 'sucesso', r.message ?? 'Concluído.');
            sucesso(r);
            return true;
        }

        mostrarRetorno(regiao, 'erro', r?.message || 'Falha na operação.', r?.detalhe ?? '');
        botao.disabled = false;
        return false;
    };

    // Cancelar
    const cancelar = modal('modal-cancelar-nota');
    if (cancelar) {
        const botao = cancelar.querySelector('[data-nfe-confirmar="cancelar"]');
        aoAbrir(cancelar, () => {
            retorno(cancelar).replaceChildren();
            campo(cancelar, 'justificativa').value = '';
            botao.disabled = false;
        });
        botao.addEventListener('click', async () => {
            const justificativa = campo(cancelar, 'justificativa').value;
            const erro = validarJustificativa(justificativa);
            if (erro) {
                mostrarRetorno(retorno(cancelar), 'erro', erro);
                return;
            }
            await executar(
                botao,
                retorno(cancelar),
                'Enviando cancelamento…',
                () => enviar(raiz.dataset.urlCancelar, { idNota: campo(cancelar, 'nota').value, justificativa }),
                () => setTimeout(() => window.location.reload(), 1500),
            );
        });
    }

    // Retransmitir
    const retransmitir = modal('modal-retransmitir');
    if (retransmitir) {
        const botao = retransmitir.querySelector('[data-nfe-confirmar="retransmitir"]');
        const danfe = retransmitir.querySelector('[data-nfe-danfe]');
        let ok = false;
        aoAbrir(retransmitir, () => {
            ok = false;
            retorno(retransmitir).replaceChildren();
            danfe.classList.add('hidden');
            botao.hidden = false;
            botao.disabled = false;
        });
        botao.addEventListener('click', async () => {
            ok = await executar(
                botao,
                retorno(retransmitir),
                'Retransmitindo, aguarde…',
                () => enviar(campo(retransmitir, 'endpoint').value, {}),
                (r) => {
                    botao.hidden = true;
                    if (r.urlDanfe) {
                        danfe.querySelector('a').href = r.urlDanfe;
                        danfe.classList.remove('hidden');
                    }
                },
            );
        });
        recarregarAoFechar(retransmitir, () => ok);
    }

    // Substituir NFS-e
    const substituir = modal('modal-substituir-nota');
    if (substituir) {
        const botao = substituir.querySelector('[data-nfe-confirmar="substituir"]');
        let ok = false;
        aoAbrir(substituir, () => {
            ok = false;
            retorno(substituir).replaceChildren();
            campo(substituir, 'descricao').value = '';
            campo(substituir, 'motivo').value = '99';
            botao.hidden = false;
            botao.disabled = false;
        });
        botao.addEventListener('click', async () => {
            const motivo = campo(substituir, 'motivo').value;
            const descricao = campo(substituir, 'descricao').value;
            const erro = validarSubstituicao(motivo, descricao);
            if (erro) {
                mostrarRetorno(retorno(substituir), 'erro', erro);
                return;
            }
            ok = await executar(
                botao,
                retorno(substituir),
                'Substituindo, aguarde…',
                () => enviar(`${raiz.dataset.urlSubstituir}/${encodeURIComponent(campo(substituir, 'nota').value)}`, { cMotivo: motivo, xMotivo: descricao }),
                () => { botao.hidden = true; },
            );
        });
        recarregarAoFechar(substituir, () => ok);
    }
}
