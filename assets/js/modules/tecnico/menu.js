// Gaveta de menu da Área do Técnico / Colaborador.
//
// Abre pelo botão #tec-menu-btn ou por qualquer [data-tec-menu-abrir] (a
// tabbar). Fecha com o X, toque fora, Esc ou ao escolher um item. O foco fica
// preso na gaveta enquanto aberta e volta ao botão ao fechar. Também liga o
// "Modo offline" (#toggle-offline), que grava localStorage.offlineEnabled e
// avisa o pwa-tecnico.js pelo evento offlineToggle.

const CHAVE_OFFLINE = 'offlineEnabled';
const FOCAVEIS = 'a[href], button:not([disabled])';

export function offlineLigado(armazenamento = globalThis.localStorage) {
    try {
        return armazenamento.getItem(CHAVE_OFFLINE) !== 'false';
    } catch {
        return true;
    }
}

export function rotuloOffline(ligado) {
    return ligado ? 'Desativar modo offline' : 'Ativar modo offline';
}

export default function iniciar(menu, doc = document) {
    const fundo = doc.getElementById('tec-menu-overlay');
    const fechar = doc.getElementById('tec-menu-fechar');
    const botoes = [doc.getElementById('tec-menu-btn'), ...doc.querySelectorAll('[data-tec-menu-abrir]')].filter(Boolean);
    if (!menu || !fundo || botoes.length === 0) {
        return;
    }

    let aberto = false;
    let origem = botoes[0];

    const focaveis = () => Array.from(menu.querySelectorAll(FOCAVEIS)).filter((el) => el.offsetParent !== null || el === doc.activeElement);

    function abrir(botao) {
        if (aberto) {
            return;
        }
        aberto = true;
        origem = botao;
        menu.hidden = false;
        fundo.hidden = false;
        void menu.offsetWidth; // reflow para a transição de entrada
        menu.dataset.aberto = '';
        fundo.dataset.aberto = '';
        doc.body.classList.add('overflow-hidden');
        botoes.forEach((b) => b.setAttribute('aria-expanded', 'true'));
        (menu.querySelector('[aria-current="page"]') || fechar || focaveis()[0])?.focus();
    }

    function fecharMenu(devolverFoco = true) {
        if (!aberto) {
            return;
        }
        aberto = false;
        delete menu.dataset.aberto;
        delete fundo.dataset.aberto;
        doc.body.classList.remove('overflow-hidden');
        botoes.forEach((b) => b.setAttribute('aria-expanded', 'false'));
        setTimeout(() => {
            if (!aberto) {
                menu.hidden = true;
                fundo.hidden = true;
            }
        }, 220);
        if (devolverFoco) {
            origem.focus();
        }
    }

    botoes.forEach((b) => b.addEventListener('click', () => (aberto ? fecharMenu() : abrir(b))));
    fundo.addEventListener('click', () => fecharMenu());
    fechar?.addEventListener('click', () => fecharMenu());

    // Escolher um item fecha o menu (os links navegam normalmente).
    menu.addEventListener('click', (evento) => {
        const el = evento.target.closest?.('a[href], button[data-tec-menu-item]');
        if (el && menu.contains(el)) {
            fecharMenu(el.tagName === 'BUTTON');
        }
    });

    doc.addEventListener('keydown', (evento) => {
        if (!aberto) {
            return;
        }
        if (evento.key === 'Escape' || evento.key === 'Esc') {
            evento.preventDefault();
            fecharMenu();
            return;
        }
        if (evento.key !== 'Tab') {
            return;
        }
        const lista = focaveis();
        if (lista.length === 0) {
            evento.preventDefault();
            return;
        }
        const primeiro = lista[0];
        const ultimo = lista[lista.length - 1];
        const fora = !menu.contains(doc.activeElement);
        if (evento.shiftKey && (doc.activeElement === primeiro || fora)) {
            evento.preventDefault();
            ultimo.focus();
        } else if (!evento.shiftKey && (doc.activeElement === ultimo || fora)) {
            evento.preventDefault();
            primeiro.focus();
        }
    });

    const alternar = doc.getElementById('toggle-offline');
    if (alternar) {
        const texto = doc.getElementById('toggle-offline-texto') || alternar;
        const atualizar = () => {
            texto.textContent = rotuloOffline(offlineLigado());
        };
        atualizar();
        alternar.addEventListener('click', () => {
            try {
                localStorage.setItem(CHAVE_OFFLINE, offlineLigado() ? 'false' : 'true');
            } catch {
                // Armazenamento bloqueado: o botão só não muda o estado.
            }
            atualizar();
            window.dispatchEvent(new Event('offlineToggle'));
        });
    }
}
