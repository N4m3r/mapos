// Reforma tributária do item (views/tributacao/_classificacao_item.php):
// "Sugerir pelo código do serviço" consulta tributacao/sugerir/<item LC 116> e
// preenche NBS, cIndOp, CST e cClassTrib. Um código de serviço pode ter várias
// NBS (14.06 = alarme, antena, ar-condicionado...): com mais de uma sugestão,
// o usuário escolhe a que descreve o serviço dele.

import { get } from '../../lib/http.js';

/** Item da LC 116 (NN.NN) a partir do código de tributação nacional; null se curto demais. */
export function itemLc116(codigo) {
    const digitos = String(codigo ?? '').replace(/\D/g, '');

    return digitos.length < 4 ? null : `${digitos.slice(0, 2)}.${digitos.slice(2, 4)}`;
}

/** Valores dos campos a partir de uma sugestão { nbs, cindop, cclasstrib }. */
export function camposDaSugestao(sugestao) {
    const cclasstrib = sugestao.cclasstrib ?? '';

    return {
        nbs: sugestao.nbs ?? '',
        cindop: sugestao.cindop ?? '',
        cclasstrib,
        cst: cclasstrib ? cclasstrib.slice(0, 3) : '',
    };
}

export default function iniciar(raiz) {
    const botao = raiz.querySelector('[data-reforma-sugerir]');
    if (!botao) {
        return;
    }

    const formulario = raiz.closest('form') ?? document;
    const mensagem = raiz.querySelector('[data-reforma-msg]');
    const opcoes = raiz.querySelector('[data-reforma-opcoes]');
    const campo = (nome) => raiz.querySelector(`[data-reforma="${nome}"]`);

    const aplicar = (sugestao) => {
        const valores = camposDaSugestao(sugestao);
        campo('nbs').value = valores.nbs;
        if (valores.cindop) {
            campo('cindop').value = valores.cindop;
        }
        if (valores.cclasstrib) {
            campo('cclasstrib').value = valores.cclasstrib;
            campo('cst').value = valores.cst;
        }
    };

    botao.addEventListener('click', async () => {
        const codigo = formulario.querySelector(`[name="${botao.dataset.reformaCodigo}"]`)?.value;
        const item = itemLc116(codigo);
        mensagem.textContent = '';
        opcoes.replaceChildren();
        opcoes.classList.add('hidden');

        if (!item) {
            mensagem.textContent = 'Informe antes o código de tributação nacional do serviço.';
            return;
        }

        botao.disabled = true;
        mensagem.textContent = 'Buscando…';
        try {
            const resposta = await get(`${botao.dataset.reformaSugerir}/${encodeURIComponent(item)}`);
            const sugestoes = resposta.sugestoes ?? [];
            if (!resposta.ok || sugestoes.length === 0) {
                mensagem.textContent = resposta.mensagem || 'Nenhuma sugestão para este código.';
                return;
            }

            aplicar(sugestoes[0]);
            if (sugestoes.length === 1) {
                mensagem.textContent = 'Sugestão aplicada. Confira antes de salvar.';
                return;
            }

            const lista = document.createElement('select');
            lista.setAttribute('aria-label', 'Opções de NBS para o serviço');
            lista.className = 'w-full rounded-lg border border-input bg-field px-3 py-2 text-body-md text-text';
            sugestoes.forEach((sugestao, indice) => {
                const opcao = document.createElement('option');
                opcao.value = String(indice);
                opcao.textContent = `${sugestao.nbs ? `${sugestao.nbs} - ` : ''}${sugestao.descricao} (cClassTrib ${sugestao.cclasstrib})`;
                lista.append(opcao);
            });
            lista.addEventListener('change', () => aplicar(sugestoes[Number(lista.value)]));
            opcoes.append(lista);
            opcoes.classList.remove('hidden');
            mensagem.textContent = `Escolha a opção que descreve o seu serviço (${sugestoes.length} opções). Confira antes de salvar.`;
        } catch {
            mensagem.textContent = 'Não foi possível buscar agora.';
        } finally {
            botao.disabled = false;
        }
    });
}
