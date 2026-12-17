// Rascunho automático de formulários no navegador (localStorage, ADR-003).
//
// Evita perder o que foi digitado se a página fechar ou a conexão cair. O
// rascunho fica só neste navegador e expira em 7 dias. Nunca restaura sozinho
// um formulário inteiro: mostra um aviso com "Restaurar" / "Descartar".
//
//     import { campo, apagar, formulario } from '../../lib/rascunho.js';
//     campo(document.getElementById('checkout-observacao'), 'checkout_obs_12');
//     apagar('checkout_obs_12');
//     formulario(form, 'os_nova_5');
//
// Substitui assets/js/rascunho-form.js (que dependia de jQuery); a chave de
// armazenamento é a mesma, então rascunhos já gravados continuam valendo.

const PREFIXO = 'mapos_rascunho_';
const VALIDADE_MS = 7 * 24 * 60 * 60 * 1000;

export function ler(chave, armazenamento = globalThis.localStorage) {
    try {
        const bruto = armazenamento.getItem(PREFIXO + chave);
        if (!bruto) {
            return null;
        }
        const item = JSON.parse(bruto);
        if (!item || !item.em || (Date.now() - item.em) > VALIDADE_MS) {
            armazenamento.removeItem(PREFIXO + chave);

            return null;
        }

        return item;
    } catch {
        return null;
    }
}

export function salvar(chave, dados, armazenamento = globalThis.localStorage) {
    try {
        armazenamento.setItem(PREFIXO + chave, JSON.stringify({ em: Date.now(), dados }));
    } catch {
        // Sem localStorage (modo privado, cota cheia): segue sem rascunho.
    }
}

export function apagar(chave, armazenamento = globalThis.localStorage) {
    try {
        armazenamento.removeItem(PREFIXO + chave);
    } catch {
        // Nada a apagar.
    }
}

function adiar(funcao, ms) {
    let tempo;

    return () => {
        clearTimeout(tempo);
        tempo = setTimeout(funcao, ms);
    };
}

export function dataHora(ms) {
    const d = new Date(ms);
    const p = (n) => String(n).padStart(2, '0');

    return `${p(d.getDate())}/${p(d.getMonth() + 1)} às ${p(d.getHours())}:${p(d.getMinutes())}`;
}

/** Um campo isolado (sem <form>): restaura só se estiver vazio e grava ao digitar. */
export function campo(elemento, chave) {
    if (!elemento || !chave) {
        return;
    }
    const existente = ler(chave);
    if (existente && !elemento.value) {
        elemento.value = existente.dados;
    }
    if (elemento._rascunho) {
        elemento.removeEventListener('input', elemento._rascunho);
    }
    elemento._rascunho = adiar(() => {
        if (elemento.value) {
            salvar(chave, elemento.value);
        } else {
            apagar(chave);
        }
    }, 600);
    elemento.addEventListener('input', elemento._rascunho);
}

function ignorar(controle) {
    const nome = controle.name || '';
    const tipo = (controle.type || '').toLowerCase();
    const csrf = document.querySelector('meta[name="csrf-token-name"]')?.content || 'MAPOS_CSRF_TOKEN';

    return !nome || nome === csrf || ['file', 'password', 'submit', 'button'].includes(tipo);
}

export function coletar(form) {
    const dados = {};
    for (const controle of form.querySelectorAll('input, select, textarea')) {
        if (ignorar(controle)) {
            continue;
        }
        if (controle.type === 'checkbox' || controle.type === 'radio') {
            dados[`${controle.name}::${controle.value}`] = controle.checked;
        } else {
            dados[controle.name] = controle.value;
        }
    }

    return dados;
}

export function aplicar(form, dados) {
    for (const controle of form.querySelectorAll('input, select, textarea')) {
        if (ignorar(controle)) {
            continue;
        }
        if (controle.type === 'checkbox' || controle.type === 'radio') {
            const k = `${controle.name}::${controle.value}`;
            if (Object.hasOwn(dados, k)) {
                controle.checked = Boolean(dados[k]);
            }
        } else if (Object.hasOwn(dados, controle.name)) {
            controle.value = dados[controle.name];
        }
    }
}

/**
 * Rascunho do formulário inteiro. Só grava se algo mudou em relação ao que a
 * página carregou; se existir um rascunho diferente, mostra o aviso com os
 * botões Restaurar e Descartar no topo do formulário.
 */
export function formulario(form, chave) {
    if (!form || !chave) {
        return;
    }
    const estadoInicial = JSON.stringify(coletar(form));
    const gravar = adiar(() => {
        const atual = coletar(form);
        if (JSON.stringify(atual) !== estadoInicial) {
            salvar(chave, atual);
        }
    }, 800);

    form.addEventListener('input', gravar);
    form.addEventListener('change', gravar);
    // Se a validação barrar o envio, o rascunho continua.
    form.addEventListener('submit', (evento) => {
        if (!evento.defaultPrevented) {
            apagar(chave);
        }
    });

    const existente = ler(chave);
    if (!existente || JSON.stringify(existente.dados) === estadoInicial) {
        return;
    }

    const aviso = document.createElement('div');
    aviso.className = 'mb-3 flex flex-wrap items-center gap-2 rounded-md bg-info-soft p-3 text-caption text-info-ink';
    aviso.setAttribute('role', 'status');
    aviso.append(`Existe um rascunho não salvo deste formulário, de ${dataHora(existente.em)}.`);
    const botao = (rotulo, aoClicar) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'min-h-11 rounded-md border border-info-ink px-3 text-label-md hover:bg-surface';
        b.textContent = rotulo;
        b.addEventListener('click', () => {
            aoClicar();
            aviso.remove();
        });

        return b;
    };
    aviso.append(
        botao('Restaurar', () => aplicar(form, existente.dados)),
        botao('Descartar', () => apagar(chave)),
    );
    form.prepend(aviso);
}
