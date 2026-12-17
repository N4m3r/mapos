// Modais de cadastro do RH que servem a várias linhas (unidades, jornadas,
// lançamentos, batidas, análise de solicitações).
//
// O gatilho é qualquer elemento com data-modal-abrir="<id do modal>" (o módulo
// componentes/modal abre) e, neste módulo, data-rh-dados com o JSON dos campos:
//
//     {"id": 3, "nome": "Matriz", "dias_semana": ["1","2"], "_titulo": "Editar unidade"}
//
// Ao abrir, o formulário do modal é limpo e recebe os valores:
// - campo com name igual à chave recebe o valor (checkbox: marcado quando 1/true;
//   grupo name="chave[]": marca os valores listados);
// - [data-rh-texto="chave"] recebe o texto (textContent, nunca HTML);
// - [data-rh-mostrar="chave"] fica visível só quando o valor não é vazio;
// - [data-rh-href="chave"] recebe o href quando o valor é uma URL do mesmo site;
// - "_titulo" vira o título do modal ([data-rh-titulo]);
// - "_action" muda o action do formulário.
// Sem data-rh-dados (botão "Novo"), o formulário só volta ao estado inicial,
// com os padrões do próprio HTML.
//
// O formulário pode ficar fora do <dialog> e ser ligado aos campos pelo
// atributo form="<id>" (o slot de modal não aceita <form>); por isso a
// busca de campos usa o form com esse id, além dos campos dentro do modal.

export function listaDeValores(valor) {
    if (Array.isArray(valor)) {
        return valor.map(String);
    }
    if (valor === null || valor === undefined || valor === '') {
        return [];
    }

    return String(valor).split(',').map((parte) => parte.trim());
}

export function marcado(valor) {
    return valor === true || valor === 1 || valor === '1' || valor === 'true';
}

export function urlDoMesmoSite(url, origem = globalThis.location?.origin) {
    try {
        return new URL(String(url), origem).origin === origem;
    } catch {
        return false;
    }
}

function camposDe(dialogo, formulario) {
    const dentro = [...dialogo.querySelectorAll('input, select, textarea')];
    const fora = formulario ? [...formulario.elements].filter((el) => !dialogo.contains(el)) : [];

    return [...dentro, ...fora].filter((el) => el.name && el.type !== 'submit' && el.type !== 'button' && el.name !== csrfNome());
}

function csrfNome() {
    return document.querySelector('meta[name="csrf-token-name"]')?.content ?? '';
}

export function aplicarDados(dialogo, dados, formulario = null) {
    const alvo = formulario ?? dialogo.querySelector('form');
    const campos = camposDe(dialogo, alvo);

    // Estado inicial: reset do <form> só alcança os campos dele; os do modal
    // ligados por form= também são elementos do formulário.
    alvo?.reset();

    for (const campo of campos) {
        const nome = campo.name;
        const grupo = nome.endsWith('[]');
        const chave = grupo ? nome.slice(0, -2) : nome;
        if (!Object.hasOwn(dados, chave)) {
            continue;
        }
        const valor = dados[chave];

        if (campo.type === 'checkbox' && grupo) {
            campo.checked = listaDeValores(valor).includes(campo.value);
        } else if (campo.type === 'checkbox') {
            campo.checked = marcado(valor);
        } else if (campo.type === 'radio') {
            campo.checked = String(valor ?? '') === campo.value;
        } else {
            campo.value = valor ?? '';
        }
    }

    for (const el of dialogo.querySelectorAll('[data-rh-texto]')) {
        const valor = dados[el.dataset.rhTexto];
        el.textContent = valor === undefined || valor === null || valor === '' ? '-' : String(valor);
    }
    for (const el of dialogo.querySelectorAll('[data-rh-mostrar]')) {
        const valor = dados[el.dataset.rhMostrar];
        el.hidden = valor === undefined || valor === null || valor === '' || valor === false || valor === 0;
    }
    for (const el of dialogo.querySelectorAll('[data-rh-href]')) {
        const url = dados[el.dataset.rhHref];
        if (url && urlDoMesmoSite(url)) {
            el.setAttribute('href', String(url));
        }
    }
    const titulo = dialogo.querySelector('[data-rh-titulo]') ?? dialogo.querySelector('h2');
    if (titulo) {
        dialogo.dataset.tituloOriginal ??= titulo.textContent;
        titulo.textContent = String(dados._titulo ?? dialogo.dataset.tituloOriginal);
    }
    if (alvo) {
        const nova = dialogo.dataset.acaoNova;
        const destino = dados._action ?? nova;
        if (destino && urlDoMesmoSite(destino)) {
            alvo.setAttribute('action', String(destino));
        }
    }
    // Erros de validação da abertura anterior.
    for (const aviso of dialogo.querySelectorAll('[data-rh-erro]')) {
        aviso.hidden = true;
    }
}

export default function iniciar() {
    // No documento: o gatilho "Novo" pode estar na topbar, fora da tela.
    document.addEventListener('click', (evento) => {
        const gatilho = evento.target.closest?.('[data-modal-abrir]');
        if (!gatilho) {
            return;
        }
        const dialogo = document.getElementById(gatilho.dataset.modalAbrir);
        if (!dialogo || !('rhFormulario' in dialogo.dataset || gatilho.hasAttribute('data-rh-dados') || gatilho.hasAttribute('data-rh-novo'))) {
            return;
        }

        let dados = {};
        if (gatilho.hasAttribute('data-rh-dados')) {
            try {
                dados = JSON.parse(gatilho.getAttribute('data-rh-dados')) ?? {};
            } catch {
                dados = {};
            }
        }
        const formulario = dialogo.dataset.rhFormulario ? document.getElementById(dialogo.dataset.rhFormulario) : null;
        aplicarDados(dialogo, dados, formulario);
        dialogo.dispatchEvent(new CustomEvent('rh:dados', { detail: dados }));
    });
}
