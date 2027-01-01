// Favoritos do menu lateral: a estrela ao lado de cada item o fixa no topo.
// Fica no navegador (localStorage), por usuário.
import { criarIcone } from '../../lib/icone.js';

export const chaveFavoritos = (usuario) => `mapos:favoritos:${usuario || '0'}`;

export function alternarFavorito(lista, id) {
    return lista.includes(id) ? lista.filter((item) => item !== id) : [...lista, id];
}

export function lerFavoritos(texto) {
    try {
        const lista = JSON.parse(texto ?? '[]');
        return Array.isArray(lista) ? lista.filter((item) => typeof item === 'string') : [];
    } catch {
        return [];
    }
}

export default function iniciar(nav) {
    const chave = chaveFavoritos(nav.dataset.usuario);
    let favoritos = [];
    try {
        favoritos = lerFavoritos(localStorage.getItem(chave));
    } catch {
        // localStorage bloqueado: favoritos valem só nesta página.
    }

    const links = Array.from(nav.querySelectorAll('ul a[data-menu-id]'));
    const secao = document.createElement('div');
    secao.className = 'v5-rotulo mb-2 border-b border-border pb-2';
    nav.prepend(secao);

    const estrela = (link) => {
        const id = link.dataset.menuId;
        const marcado = favoritos.includes(id);
        const botao = document.createElement('button');
        botao.type = 'button';
        botao.className = 'v5-rotulo inline-flex size-9 shrink-0 items-center justify-center rounded-md text-muted hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring';
        botao.setAttribute('aria-pressed', String(marcado));
        botao.setAttribute('aria-label', `${marcado ? 'Desafixar' : 'Fixar'} ${link.textContent.trim()}`);
        botao.append(criarIcone('star', marcado ? 'size-4 fill-current' : 'size-4'));
        botao.addEventListener('click', (evento) => {
            evento.stopPropagation();
            favoritos = alternarFavorito(favoritos, id);
            try {
                localStorage.setItem(chave, JSON.stringify(favoritos));
            } catch {
                // sem persistência
            }
            desenhar();
        });

        return botao;
    };

    const linha = (link, conteudo) => {
        const div = document.createElement('div');
        div.className = 'flex items-center gap-1';
        div.dataset.favoritoLinha = '';
        conteudo.classList.add('min-w-0', 'flex-1');
        div.append(conteudo, estrela(link));

        return div;
    };

    function desenhar() {
        secao.replaceChildren();
        for (const id of favoritos) {
            const link = links.find((item) => item.dataset.menuId === id);
            if (link) {
                const copia = link.cloneNode(true);
                copia.classList.remove('pl-10');
                copia.classList.add('pl-2.5');
                secao.append(linha(link, copia));
            }
        }
        secao.hidden = secao.childElementCount === 0;

        for (const link of links) {
            const pai = link.parentElement;
            if (pai.dataset.favoritoLinha !== undefined) {
                pai.lastElementChild.replaceWith(estrela(link));
            } else {
                const marcador = document.createComment('');
                link.replaceWith(marcador);
                marcador.replaceWith(linha(link, link));
            }
        }
    }

    desenhar();
}
