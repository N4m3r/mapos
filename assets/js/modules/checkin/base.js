// Base do fluxo de atendimento do técnico (check-in, fotos, formulários).
//
// - aviso(): mensagem na própria tela, sem alert(), com botão opcional
//   ("Tentar de novo"). Erros ficam até serem fechados.
// - enviar(): POST com token CSRF (lib/http.js). Sem internet, grava na fila
//   offline do aparelho (assets/js/fila-offline.js, window.FilaOffline) e
//   responde {offline: true}, para a tela seguir como se tivesse enviado.
// - emitir()/ouvir(): eventos do fluxo (checkin:iniciado, checkin:finalizado,
//   checkin:fotoEnviada, tec:checklistSalvo) entre os módulos da tela.

import { ErroHttp, post } from '../../lib/http.js';
import { marcarCarregando } from '../../lib/formulario.js';
import { criarIcone } from '../../lib/icone.js';

const CORES = {
    success: 'border-success text-success-ink',
    error: 'border-danger text-danger-ink',
    warning: 'border-warning text-warning-ink',
    info: 'border-info text-info-ink',
};
const ICONES = { success: 'circle-check', error: 'circle-alert', warning: 'triangle-alert', info: 'info' };

export function baseUrl(doc = document) {
    return doc.querySelector('meta[name="base-url"]')?.content ?? '/';
}

export function urlDe(caminho, doc = document) {
    return `${baseUrl(doc)}index.php/${caminho}`;
}

export function semConexao(erro) {
    if (!navigator.onLine) {
        return true;
    }

    return !(erro instanceof ErroHttp);
}

/** Mensagem legível de um erro de envio (servidor, CSRF, rede). */
export function mensagemDoErro(erro, padrao) {
    if (erro instanceof ErroHttp) {
        if (erro.status === 403) {
            return 'Erro de permissão ou token CSRF inválido. Recarregue a página.';
        }
        if (erro.corpo && typeof erro.corpo === 'object' && erro.corpo.message) {
            return String(erro.corpo.message);
        }

        return padrao;
    }

    return 'Sem conexão com a internet. Tente de novo.';
}

export function emitir(nome, detalhe = {}) {
    document.dispatchEvent(new CustomEvent(nome, { detail: detalhe }));
}

export function ouvir(nome, funcao) {
    document.addEventListener(nome, (evento) => funcao(evento.detail ?? {}));
}

/**
 * Aviso na tela. tipo: success | error | warning | info. opcoes.acao =
 * {texto, fn} cria um botão. Sucesso e info somem sozinhos.
 */
export function aviso(mensagem, tipo = 'info', opcoes = {}, doc = document) {
    let caixa = doc.getElementById('tec-aviso');
    if (!caixa) {
        caixa = doc.createElement('div');
        caixa.id = 'tec-aviso';
        caixa.className = 'pointer-events-none fixed inset-x-2 bottom-20 z-[70] mx-auto flex max-w-xl flex-col gap-2 lg:bottom-4';
        doc.body.appendChild(caixa);
    }
    caixa.setAttribute('aria-live', tipo === 'error' || tipo === 'warning' ? 'assertive' : 'polite');

    const variante = tipo in CORES ? tipo : 'info';
    const item = doc.createElement('div');
    item.setAttribute('role', variante === 'error' || variante === 'warning' ? 'alert' : 'status');
    item.className = `pointer-events-auto flex items-center gap-3 rounded-xl border-l-4 border-y border-r border-y-border border-r-border bg-surface px-3 py-3 text-caption text-text shadow-overlay ${CORES[variante]}`;

    const texto = doc.createElement('span');
    texto.className = 'min-w-0 flex-1 text-text';
    texto.textContent = mensagem || '';
    item.append(criarIcone(ICONES[variante], 'size-5', doc), texto);

    if (opcoes.acao?.fn) {
        const botao = doc.createElement('button');
        botao.type = 'button';
        botao.className = 'min-h-11 shrink-0 rounded-md border border-input px-3 text-label-md text-text hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring';
        botao.textContent = opcoes.acao.texto || 'Tentar de novo';
        botao.addEventListener('click', () => {
            item.remove();
            opcoes.acao.fn();
        });
        item.appendChild(botao);
    }

    const fechar = doc.createElement('button');
    fechar.type = 'button';
    fechar.className = 'inline-flex size-11 shrink-0 items-center justify-center rounded-md text-muted hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring';
    fechar.setAttribute('aria-label', 'Fechar aviso');
    fechar.appendChild(criarIcone('x', 'size-4', doc));
    fechar.addEventListener('click', () => item.remove());
    item.appendChild(fechar);

    caixa.replaceChildren(item);
    if (variante === 'success' || variante === 'info') {
        setTimeout(() => item.remove(), 6000);
    }

    return item;
}

/** Campos de um FormData ou objeto para a fila offline (sem o token CSRF, renovado no envio). */
export function camposParaFila(dados) {
    const campos = {};
    if (typeof FormData !== 'undefined' && dados instanceof FormData) {
        dados.forEach((valor, chave) => {
            campos[chave] = valor;
        });
    } else {
        Object.assign(campos, dados);
    }
    const nome = document.querySelector('meta[name="csrf-token-name"]')?.content;
    if (nome) {
        delete campos[nome];
    }

    return campos;
}

/**
 * POST para `caminho` (relativo a index.php/). Devolve a resposta JSON, ou
 * {success: true, offline: true} quando sem internet e guardado na fila.
 * Outros erros são lançados (ErroHttp ou TypeError de rede).
 */
export async function enviar(caminho, dados, descricaoOffline = '') {
    const url = urlDe(caminho);
    try {
        return await post(url, dados);
    } catch (erro) {
        if (descricaoOffline && window.FilaOffline && semConexao(erro)) {
            await window.FilaOffline.guardar(url, camposParaFila(dados), descricaoOffline);

            return { success: true, offline: true };
        }
        throw erro;
    }
}

export { marcarCarregando };
