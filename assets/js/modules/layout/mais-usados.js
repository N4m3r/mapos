// Barra "Mais usados" da topbar (portada do menu-lateral.js do fork).
//
// Conta quantas vezes o usuário abre cada item da sidebar (clique ou visita) e
// mostra os 5 mais usados como atalhos na topbar. O uso fica no localStorage,
// por usuário ('mapos.menu.uso.<id>'). Sem storage (modo privado, cota cheia)
// a barra simplesmente não aparece.
//
// Iniciado pelo data-module="layout/mais-usados" do <nav id="v5-mais-usados">
// (views/tema/conteudo.php). Lê os links da sidebar (#v5-sidebar a[data-menu-id]).

import { criarIcone } from '../../lib/icone.js';

export const MAX_ENTRADAS = 50;
export const MAX_MAIS_USADOS = 5;
// Soma das contagens acima da qual tudo cai pela metade (o uso antigo perde peso).
export const LIMITE_DECAIMENTO = 300;

// Mais usado primeiro; empate resolvido pelo uso mais recente.
export function ordem(uso, a, b) {
    return (uso[b].n - uso[a].n) || ((uso[b].ultimo || 0) - (uso[a].ultimo || 0));
}

/**
 * Aplica o decaimento e o limite de entradas. Devolve um novo objeto.
 */
export function podar(uso) {
    const novo = {};
    for (const [id, dado] of Object.entries(uso)) {
        novo[id] = { n: dado.n || 0, ultimo: dado.ultimo || 0 };
    }

    let ids = Object.keys(novo);
    const soma = ids.reduce((total, id) => total + novo[id].n, 0);

    if (soma > LIMITE_DECAIMENTO) {
        for (const id of ids) {
            novo[id].n = Math.floor(novo[id].n / 2);
            if (novo[id].n < 1) {
                delete novo[id];
            }
        }
        ids = Object.keys(novo);
    }

    if (ids.length > MAX_ENTRADAS) {
        ids.sort((a, b) => ordem(novo, a, b));
        for (const id of ids.slice(MAX_ENTRADAS)) {
            delete novo[id];
        }
    }

    return novo;
}

/**
 * Soma uma visita ao item. Devolve o uso novo (não altera o recebido).
 */
export function contar(uso, id, agora = Date.now()) {
    if (!id) {
        return uso;
    }

    const atual = uso[id] ?? { n: 0, ultimo: 0 };

    return podar({ ...uso, [id]: { n: (atual.n || 0) + 1, ultimo: agora } });
}

/**
 * Ids mais usados que o usuário ainda vê na sidebar, do primeiro ao último.
 */
export function maisUsados(uso, visiveis, max = MAX_MAIS_USADOS) {
    return Object.keys(uso)
        .filter((id) => visiveis.includes(id) && uso[id] && uso[id].n > 0)
        .sort((a, b) => ordem(uso, a, b))
        .slice(0, max);
}

function lerUso(chave) {
    try {
        const dados = JSON.parse(globalThis.localStorage?.getItem(chave) ?? 'null');

        return dados && typeof dados === 'object' && !Array.isArray(dados) ? dados : {};
    } catch {
        return {};
    }
}

function gravarUso(chave, uso) {
    try {
        globalThis.localStorage?.setItem(chave, JSON.stringify(uso));
    } catch {
        // Sem storage: não há histórico.
    }
}

function criarChip(link) {
    const rotulo = (link.getAttribute('title') || link.textContent || '').replace(/\s+/g, ' ').trim();

    const a = document.createElement('a');
    a.href = link.getAttribute('href') || '#';
    a.dataset.menuId = link.dataset.menuId;
    a.title = rotulo;
    a.className = 'inline-flex h-9 max-w-40 items-center gap-1.5 rounded-md px-2.5 text-sm font-medium text-muted hover:bg-surface-subtle hover:text-text focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring';
    if (link.getAttribute('aria-current') === 'page') {
        a.setAttribute('aria-current', 'page');
        a.classList.add('bg-primary-tint', 'text-text');
    }

    try {
        a.appendChild(criarIcone(link.dataset.menuIcone || 'file', 'size-4'));
    } catch {
        // Ícone fora da lista: o chip segue só com o texto.
    }

    const texto = document.createElement('span');
    texto.className = 'truncate';
    texto.textContent = rotulo;
    a.appendChild(texto);

    return a;
}

export default function iniciar(barra) {
    const sidebar = document.getElementById('v5-sidebar');
    if (!sidebar) {
        return;
    }

    const chave = `mapos.menu.uso.${barra.dataset.usuario || '0'}`;
    const links = {};
    for (const a of sidebar.querySelectorAll('a[data-menu-id]')) {
        links[a.dataset.menuId] = a;
    }

    const registrar = (id) => {
        gravarUso(chave, contar(lerUso(chave), id));
    };

    // Tela atual: conta uma vez por sessão do navegador, para o F5 não inflar.
    const atual = sidebar.querySelector('a[aria-current="page"][data-menu-id]');
    if (atual) {
        const visto = `mapos.menu.visto.${barra.dataset.usuario || '0'}.${atual.dataset.menuId}`;
        try {
            if (!globalThis.sessionStorage?.getItem(visto)) {
                globalThis.sessionStorage?.setItem(visto, '1');
                registrar(atual.dataset.menuId);
            }
        } catch {
            // Sem sessionStorage: só os cliques contam.
        }
    }

    // Clique em qualquer item da sidebar ou da própria barra.
    for (const raiz of [sidebar, barra]) {
        raiz.addEventListener('click', (evento) => {
            const a = evento.target.closest?.('a[data-menu-id]');
            if (a) {
                registrar(a.dataset.menuId);
            }
        });
    }

    const montar = () => {
        const ids = maisUsados(lerUso(chave), Object.keys(links));
        barra.replaceChildren();

        if (ids.length === 0) {
            barra.dataset.tem = 'false';
            return;
        }

        for (const id of ids) {
            barra.appendChild(criarChip(links[id]));
        }

        const limpar = document.createElement('button');
        limpar.type = 'button';
        limpar.title = 'Limpar mais usados';
        limpar.className = 'inline-flex size-8 shrink-0 items-center justify-center rounded-md text-muted hover:bg-surface-subtle hover:text-text focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring';
        limpar.appendChild(criarIcone('x', 'size-4'));
        const sr = document.createElement('span');
        sr.className = 'sr-only';
        sr.textContent = 'Limpar mais usados';
        limpar.appendChild(sr);
        limpar.addEventListener('click', () => {
            try {
                globalThis.localStorage?.removeItem(chave);
            } catch {
                // Ignora.
            }
            montar();
        });
        barra.appendChild(limpar);

        barra.dataset.tem = 'true';
    };

    montar();
}
