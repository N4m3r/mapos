// Quadro de assinatura do técnico (views/checkin/assinatura_canvas.php).
//
// O desenho é do AssinaturaCanvas/AssinaturaManager (assets/js/lib/assinatura.js,
// módulo ES compartilhado com o aceite público). Este módulo liga os
// botões de cada quadro (limpar, desfazer, pré-visualizar) e a tela cheia: no
// celular o canvas do modal é pequeno, então o overlay ocupa a tela toda e, ao
// confirmar, devolve os traços vetoriais ao quadro de origem.

import { criarIcone } from '../../lib/icone.js';
import { aviso } from './base.js';
import { AssinaturaCanvas, AssinaturaManager } from '../../lib/assinatura.js';

const LADO_MOBILE = () => window.innerWidth <= 768 || 'ontouchstart' in window;

/** Cria (uma vez) a assinatura do quadro `id`, já visível. */
export function garantirAssinatura(id) {
    const gerente = AssinaturaManager;
    if (!gerente) {
        return null;
    }
    const existente = gerente.obter(id);
    if (existente) {
        existente._ajustarTamanhoCanvas();

        return existente;
    }
    const canvas = document.getElementById(`${id}-canvas`);
    if (!canvas) {
        return null;
    }
    const mobile = LADO_MOBILE();
    const largura = mobile ? Math.max(canvas.parentElement.clientWidth - 20, 280) : 400;
    try {
        return gerente.criar(id, `${id}-canvas`, { cor: '#000', espessura: mobile ? 3 : 2, largura, altura: mobile ? 220 : 150 });
    } catch (erro) {
        console.error(`Erro ao criar a assinatura ${id}`, erro);

        return null;
    }
}

export function marcarAssinado(id, assinado) {
    const quadro = document.getElementById(id);
    if (!quadro) {
        return;
    }
    if (assinado) {
        quadro.dataset.assinado = '';
    } else {
        delete quadro.dataset.assinado;
    }
    const dica = quadro.querySelector('[data-assinatura-dica]');
    if (dica) {
        dica.textContent = assinado ? 'Assinado. Toque para refazer' : 'Toque para assinar em tela cheia';
    }
}

// ---------------------------------------------------------------- tela cheia

let sobreposicao = null;
let grande = null;
let alvo = null;

function el(tag, classe = '', texto = '') {
    const n = document.createElement(tag);
    n.className = classe;
    if (texto) {
        n.textContent = texto;
    }

    return n;
}

function botao(rotulo, icone, classe, acao) {
    const b = el('button', `inline-flex min-h-13 flex-1 items-center justify-center gap-2 rounded-md px-3 text-button-cap uppercase focus-visible:outline-3 focus-visible:outline-ring ${classe}`);
    b.type = 'button';
    b.append(criarIcone(icone, 'size-5'), el('span', '', rotulo));
    b.addEventListener('click', acao);

    return b;
}

function mostrarErro(mensagem) {
    const caixa = sobreposicao?.querySelector('[data-fs-erro]');
    if (caixa) {
        caixa.textContent = mensagem || '';
        caixa.hidden = !mensagem;
    }
}

function construir() {
    if (sobreposicao) {
        return;
    }
    sobreposicao = el('div', 'fixed inset-0 z-[90] hidden flex-col bg-bg text-text data-[aberto]:flex');
    sobreposicao.setAttribute('role', 'dialog');
    sobreposicao.setAttribute('aria-modal', 'true');

    const cabecalho = el('div', 'flex shrink-0 items-center justify-between gap-2 border-b border-border bg-surface px-4 py-2');
    const titulos = el('div', 'min-w-0');
    titulos.append(el('h2', 'truncate text-label-md', 'Assinatura'), el('p', 'text-caption text-muted', 'Gire o aparelho na horizontal para ter mais espaço.'));
    titulos.firstChild.dataset.fsTitulo = '';
    const giro = el('button', 'inline-flex min-h-11 items-center gap-1.5 rounded-md border border-input px-3 text-caption text-text hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring');
    giro.type = 'button';
    giro.append(criarIcone('monitor', 'size-4'), el('span', '', 'Paisagem'));
    giro.addEventListener('click', alternarPaisagem);
    const fechar = el('button', 'inline-flex size-11 items-center justify-center rounded-md text-muted hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring');
    fechar.type = 'button';
    fechar.setAttribute('aria-label', 'Fechar');
    fechar.appendChild(criarIcone('x', 'size-6'));
    fechar.addEventListener('click', fecharTelaCheia);
    const acoes = el('div', 'flex items-center gap-1');
    acoes.append(giro, fechar);
    cabecalho.append(titulos, acoes);

    const erro = el('p', 'bg-danger-soft px-3 py-2 text-center text-caption text-danger-ink');
    erro.hidden = true;
    erro.setAttribute('role', 'alert');
    erro.dataset.fsErro = '';

    const corpo = el('div', 'min-h-0 flex-1 p-3');
    const area = el('div', 'relative h-full w-full overflow-hidden rounded-xl border-2 border-dashed border-input bg-white');
    const canvas = el('canvas', 'absolute inset-0 h-full w-full cursor-crosshair touch-none select-none');
    canvas.id = 'assinatura-fs-canvas';
    area.append(canvas, el('div', 'pointer-events-none absolute inset-x-[6%] bottom-[26%] border-b-2 border-hairline-cloud'));
    corpo.appendChild(area);

    const rodape = el('div', 'flex shrink-0 gap-2 border-t border-border bg-surface px-4 py-2 pb-[calc(0.5rem+env(safe-area-inset-bottom))]');
    rodape.append(
        botao('Limpar', 'x', 'border border-hairline-cool text-text hover:bg-surface-subtle', () => {
            grande?.limpar();
            mostrarErro('');
        }),
        botao('Desfazer', 'chevron-left', 'border border-hairline-cool text-text hover:bg-surface-subtle', () => {
            grande?.desfazer();
            mostrarErro('');
        }),
        botao('Confirmar', 'check', 'bg-primary text-on-primary hover:bg-primary-hover', confirmar),
    );

    sobreposicao.append(cabecalho, erro, corpo, rodape);
    document.body.appendChild(sobreposicao);
}

function alternarPaisagem() {
    try {
        if (document.fullscreenElement) {
            screen.orientation?.unlock?.();
            document.exitFullscreen();

            return;
        }
        const pedir = sobreposicao.requestFullscreen || sobreposicao.webkitRequestFullscreen;
        if (!pedir) {
            mostrarErro('Gire o aparelho manualmente para a horizontal.');

            return;
        }
        const resposta = pedir.call(sobreposicao);
        const travar = () => screen.orientation?.lock?.('landscape').catch(() => {});
        if (resposta?.then) {
            resposta.then(travar).catch(() => {});
        } else {
            travar();
        }
    } catch {
        // Tela cheia é opcional; sem ela o técnico gira o aparelho.
    }
}

export function abrirTelaCheia(containerId, titulo) {
    construir();
    alvo = containerId;
    sobreposicao.querySelector('[data-fs-titulo]').textContent = titulo || 'Assinatura';
    mostrarErro('');
    sobreposicao.dataset.aberto = '';
    document.body.classList.add('overflow-hidden');
    // Espera o layout do overlay para medir o canvas e recarregar a assinatura existente.
    setTimeout(() => {
        grande?.destruir?.();
        grande = new AssinaturaCanvas('assinatura-fs-canvas', {
            espessura: 4,
            preencherContainer: true,
            onChange: () => mostrarErro(''),
        });
        const origem = AssinaturaManager?.obter(containerId);
        if (origem?.temTracos()) {
            if (origem.tracos.length) {
                grande.definirTracos(origem.obterTracos());
            } else if (origem._base) {
                grande.carregarImagem(origem.obterImagem('image/png', { recortar: false }));
            }
        }
    }, 60);
}

export function fecharTelaCheia() {
    try {
        if (document.fullscreenElement) {
            document.exitFullscreen();
        }
        screen.orientation?.unlock?.();
    } catch {
        // Sem Fullscreen API (iPhone): nada a desfazer.
    }
    delete sobreposicao.dataset.aberto;
    document.body.classList.remove('overflow-hidden');
    grande?.destruir?.();
    grande = null;
    alvo = null;
}

function confirmar() {
    const origem = AssinaturaManager?.obter(alvo);
    if (!origem || !grande) {
        fecharTelaCheia();

        return;
    }
    const id = alvo;
    if (!grande.temTracos()) {
        origem.limpar();
        marcarAssinado(id, false);
        fecharTelaCheia();

        return;
    }
    const validade = grande.validar();
    if (!validade.ok) {
        mostrarErro(validade.motivo);

        return;
    }
    if (grande.tracos.length) {
        origem.definirTracos(grande.obterTracos());
        marcarAssinado(id, true);
    } else {
        origem.carregarImagem(grande.obterImagem('image/png', { recortar: false }), () => marcarAssinado(id, true));
    }
    fecharTelaCheia();
}

// ---------------------------------------------------------------- quadro

export default function iniciar(quadro) {
    const id = quadro.id;
    const obter = () => AssinaturaManager?.obter(id) ?? null;
    const previa = quadro.querySelector('[data-assinatura-preview]');

    quadro.addEventListener('click', (evento) => {
        const gatilho = evento.target.closest?.('[data-assinatura-acao]');
        if (!gatilho) {
            return;
        }
        const acao = gatilho.dataset.assinaturaAcao;
        const assinatura = acao === 'ampliar' ? garantirAssinatura(id) : obter();

        if (acao === 'ampliar') {
            abrirTelaCheia(id, gatilho.dataset.titulo);

            return;
        }
        if (!assinatura) {
            aviso('Assinatura não inicializada. Feche e reabra a janela.', 'error');

            return;
        }
        if (acao === 'limpar') {
            assinatura.limpar();
            previa.hidden = true;
            marcarAssinado(id, false);
        } else if (acao === 'desfazer') {
            assinatura.desfazer?.();
            previa.hidden = true;
        } else if (acao === 'preview') {
            const validade = assinatura.validar();
            if (!validade.ok) {
                aviso(validade.motivo || 'Nenhuma assinatura foi feita ainda.', 'warning');

                return;
            }
            previa.querySelector('img').src = assinatura.obterImagem();
            previa.hidden = false;
        }
    });
}
