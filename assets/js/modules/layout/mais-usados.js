// Barra de abas (chips) das páginas visitadas da topbar, como na versão anterior.
//
// Cada tela aberta pelo menu vira uma aba com ícone, nome e "x" para fechar; a
// aba da página atual fica destacada. As abas e o uso (contagem de visitas,
// funções contar/maisUsados abaixo) ficam no localStorage, por usuário
// ('mapos.menu.abas.<id>' e 'mapos.menu.uso.<id>'). Sem storage (modo privado,
// cota cheia) a barra simplesmente não aparece.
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

export const MAX_ABAS = 6;

/**
 * Lista de abas depois de visitar `id`: a visita entra no fim se ainda não
 * estiver e a lista é cortada no limite (as mais antigas saem, menos a atual).
 */
export function abrirAba(abas, id, max = MAX_ABAS) {
    if (!id) {
        return abas;
    }

    const nova = abas.includes(id) ? [...abas] : [...abas, id];

    while (nova.length > max) {
        const fora = nova.findIndex((outro) => outro !== id);
        nova.splice(fora, 1);
    }

    return nova;
}

/** Lista sem a aba `id`. */
export function fecharAba(abas, id) {
    return abas.filter((outro) => outro !== id);
}

function lerAbas(chave) {
    try {
        const dados = JSON.parse(globalThis.localStorage?.getItem(chave) ?? 'null');

        return Array.isArray(dados) ? dados.filter((x) => typeof x === 'string') : [];
    } catch {
        return [];
    }
}

function gravarAbas(chave, abas) {
    try {
        globalThis.localStorage?.setItem(chave, JSON.stringify(abas));
    } catch {
        // Sem storage: não há histórico.
    }
}

function rotuloDe(link) {
    return (link.getAttribute('title') || link.textContent || '').replace(/\s+/g, ' ').trim();
}

function criarAba(link, atual, aoFechar) {
    const rotulo = rotuloDe(link);
    const caixa = document.createElement('span');
    caixa.className = 'inline-flex h-8 max-w-48 shrink-0 items-center rounded-full border border-border bg-surface text-[0.6875rem] text-muted';

    const a = document.createElement('a');
    a.href = link.getAttribute('href') || '#';
    a.dataset.menuId = link.dataset.menuId;
    a.title = rotulo;
    a.className = 'inline-flex h-full min-w-0 items-center gap-1.5 rounded-l-full pr-1 pl-3 hover:text-text focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring';

    try {
        a.appendChild(criarIcone(link.dataset.menuIcone || 'file', 'size-3.5 shrink-0'));
    } catch {
        // Ícone fora da lista: a aba segue só com o texto.
    }

    const texto = document.createElement('span');
    texto.className = 'truncate';
    texto.textContent = rotulo;
    a.appendChild(texto);
    caixa.appendChild(a);

    if (atual) {
        a.setAttribute('aria-current', 'page');
        caixa.className += ' border-input bg-sidebar-ativo font-semibold text-sidebar-ativo-texto';
        caixa.classList.remove('bg-surface', 'text-muted');
    }

    const fechar = document.createElement('button');
    fechar.type = 'button';
    fechar.title = `Fechar a aba ${rotulo}`;
    fechar.className = 'inline-flex size-6 shrink-0 items-center justify-center rounded-full pr-0.5 hover:text-text focus-visible:outline-3 focus-visible:outline-ring';
    fechar.appendChild(criarIcone('x', 'size-3'));
    const sr = document.createElement('span');
    sr.className = 'sr-only';
    sr.textContent = `Fechar a aba ${rotulo}`;
    fechar.appendChild(sr);
    fechar.addEventListener('click', () => aoFechar(link.dataset.menuId, atual));
    caixa.appendChild(fechar);

    return caixa;
}

export default function iniciar(barra) {
    const sidebar = document.getElementById('v5-sidebar');
    if (!sidebar) {
        return;
    }

    const usuario = barra.dataset.usuario || '0';
    const chave = `mapos.menu.uso.${usuario}`;
    const chaveAbas = `mapos.menu.abas.${usuario}`;
    const links = {};
    for (const a of sidebar.querySelectorAll('a[data-menu-id]')) {
        links[a.dataset.menuId] = a;
    }

    const registrar = (id) => {
        gravarUso(chave, contar(lerUso(chave), id));
    };

    const atualLink = sidebar.querySelector('a[aria-current="page"][data-menu-id]');
    const atualId = atualLink?.dataset.menuId ?? null;

    // Tela atual: conta uma vez por sessão do navegador, para o F5 não inflar.
    if (atualLink) {
        const visto = `mapos.menu.visto.${usuario}.${atualId}`;
        try {
            if (!globalThis.sessionStorage?.getItem(visto)) {
                globalThis.sessionStorage?.setItem(visto, '1');
                registrar(atualId);
            }
        } catch {
            // Sem sessionStorage: só os cliques contam.
        }
    }

    // A página atual entra nas abas; só valem ids que o usuário ainda vê no menu.
    let abas = lerAbas(chaveAbas).filter((id) => links[id]);
    abas = abrirAba(abas, atualId);
    gravarAbas(chaveAbas, abas);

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
        barra.replaceChildren();

        if (abas.length === 0) {
            barra.dataset.tem = 'false';
            return;
        }

        const aoFechar = (id, eraAtual) => {
            const indice = abas.indexOf(id);
            abas = fecharAba(abas, id);
            gravarAbas(chaveAbas, abas);

            if (eraAtual && abas.length > 0) {
                // Fechou a aba da página aberta: vai para a vizinha.
                const vizinha = links[abas[Math.max(0, indice - 1)]];
                if (vizinha) {
                    window.location.href = vizinha.getAttribute('href');
                    return;
                }
            }

            montar();
        };

        for (const id of abas) {
            barra.appendChild(criarAba(links[id], id === atualId, aoFechar));
        }

        barra.dataset.tem = 'true';
    };

    montar();
}
