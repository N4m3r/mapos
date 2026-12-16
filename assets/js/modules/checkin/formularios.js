// Formulários de atendimento personalizados (checklists por etapa).
//
// Carrega os formulários ativos de cada etapa (iniciar, durante, finalizar)
// dentro de um container e salva as respostas de forma independente do
// check-in. Tudo é montado com a DOM (textContent), nunca com HTML de texto.

import { post } from '../../lib/http.js';
import { urlDe } from './base.js';

const CAMPO = 'block w-full rounded-sm border border-input bg-field px-3 py-2 text-body-md text-text max-sm:min-h-11 focus:outline-3 focus:outline-ring';

function el(tag, classe = '', texto = null) {
    const n = document.createElement(tag);
    if (classe) {
        n.className = classe;
    }
    if (texto !== null) {
        n.textContent = texto;
    }

    return n;
}

function opcaoDe(valor, rotulo, marcada) {
    const o = el('option', '', rotulo);
    o.value = valor;
    o.selected = marcada;

    return o;
}

function grupoMarcavel(tipo, nome, opcoes, selecionado) {
    const caixa = el('div', 'flex flex-wrap gap-x-4 gap-y-1');
    for (const opcao of opcoes) {
        const rotulo = el('label', 'inline-flex min-h-11 items-center gap-2 text-body-md');
        const entrada = el('input', 'fa-input size-5 accent-primary');
        entrada.type = tipo;
        entrada.value = String(opcao);
        if (tipo === 'radio') {
            entrada.name = nome;
        }
        entrada.checked = selecionado.includes(String(opcao));
        rotulo.append(entrada, document.createTextNode(String(opcao)));
        caixa.appendChild(rotulo);
    }

    return caixa;
}

/** Controle de um campo do formulário. Cada controle leva .fa-input. */
export function renderCampo(campo) {
    const caixa = el('div', 'campo-atendimento flex flex-col gap-1.5');
    caixa.dataset.campoId = String(campo.id);
    caixa.dataset.tipo = campo.tipo;
    caixa.dataset.obrigatorio = campo.obrigatorio ? '1' : '0';

    const rotulo = el('label', 'text-label-md text-text', campo.label ?? '');
    if (campo.obrigatorio) {
        rotulo.append(' ', el('span', 'text-danger-ink', '*'));
    }
    caixa.appendChild(rotulo);

    const valor = campo.valor == null ? '' : String(campo.valor);
    const opcoes = Array.isArray(campo.opcoes) ? campo.opcoes : [];
    const comMarcador = (controle) => {
        if (campo.placeholder) {
            controle.placeholder = campo.placeholder;
        }

        return controle;
    };

    if (campo.tipo === 'textarea') {
        const t = comMarcador(el('textarea', `fa-input ${CAMPO}`));
        t.rows = 3;
        t.value = valor;
        caixa.appendChild(t);
    } else if (campo.tipo === 'select' || campo.tipo === 'sim_nao') {
        const s = el('select', `fa-input ${CAMPO}`);
        s.appendChild(opcaoDe('', campo.tipo === 'select' ? '-- selecione --' : '--', false));
        const lista = campo.tipo === 'sim_nao' ? ['Sim', 'Não'] : opcoes;
        for (const o of lista) {
            s.appendChild(opcaoDe(String(o), String(o), valor === String(o)));
        }
        caixa.appendChild(s);
    } else if (campo.tipo === 'radio') {
        caixa.appendChild(grupoMarcavel('radio', `fa_radio_${campo.id}`, opcoes, [valor]));
    } else if (campo.tipo === 'checkbox') {
        caixa.appendChild(grupoMarcavel('checkbox', '', opcoes, valor ? valor.split(',').map((s) => s.trim()) : []));
    } else {
        const tipos = ['number', 'date', 'time', 'email', 'tel'];
        const i = comMarcador(el('input', `fa-input ${CAMPO}`));
        i.type = tipos.includes(campo.tipo) ? campo.tipo : 'text';
        i.value = valor;
        caixa.appendChild(i);
    }

    if (campo.ajuda) {
        caixa.appendChild(el('p', 'text-caption text-muted', campo.ajuda));
    }

    return caixa;
}

export function renderForm(formulario) {
    const caixa = el('div', 'form-atendimento flex flex-col gap-3 rounded-lg border border-border p-3');
    caixa.dataset.formId = String(formulario.id);
    caixa.dataset.obrigatorio = formulario.obrigatorio ? '1' : '0';
    caixa.appendChild(el('h4', 'text-label-md text-text', formulario.nome ?? ''));
    if (formulario.descricao) {
        caixa.appendChild(el('p', 'text-caption text-muted', formulario.descricao));
    }
    for (const campo of formulario.campos ?? []) {
        caixa.appendChild(renderCampo(campo));
    }

    return caixa;
}

function lerCampo(campo) {
    const tipo = campo.dataset.tipo;
    if (tipo === 'checkbox') {
        return [...campo.querySelectorAll('input.fa-input:checked')].map((i) => i.value);
    }
    if (tipo === 'radio') {
        return campo.querySelector('input.fa-input:checked')?.value ?? '';
    }

    return campo.querySelector('.fa-input')?.value ?? '';
}

export function coletarValores(formulario) {
    const valores = {};
    for (const campo of formulario.querySelectorAll('.campo-atendimento')) {
        valores[campo.dataset.campoId] = lerCampo(campo);
    }

    return valores;
}

/** Rótulo do primeiro campo obrigatório vazio, ou null. */
export function primeiroObrigatorioVazio(container) {
    for (const campo of container.querySelectorAll('.campo-atendimento[data-obrigatorio="1"]')) {
        const valor = lerCampo(campo);
        const preenchido = Array.isArray(valor) ? valor.length > 0 : String(valor).trim() !== '';
        if (!preenchido) {
            return campo.querySelector('label').firstChild.textContent.trim();
        }
    }

    return null;
}

/** Achata {valores: {id: v | [v]}} para o formato do PHP (valores[id], valores[id][]). */
export function corpoDaResposta({ formularioId, osId, etapa, checkinId, valores }) {
    const corpo = new URLSearchParams();
    corpo.set('formulario_id', String(formularioId));
    corpo.set('os_id', String(osId));
    corpo.set('etapa', etapa);
    corpo.set('checkin_id', checkinId || '');
    for (const [id, valor] of Object.entries(valores)) {
        if (Array.isArray(valor)) {
            valor.forEach((v) => corpo.append(`valores[${id}][]`, v));
        } else {
            corpo.set(`valores[${id}]`, valor);
        }
    }

    return corpo;
}

/**
 * Carrega os formulários da etapa em `container`. Devolve true se houve erro de
 * carga (o container ganha "Tentar de novo"). Sem formulários, deixa vazio.
 */
export async function carregar(etapa, container, osId) {
    if (!container) {
        return false;
    }
    container.replaceChildren(el('p', 'text-caption text-muted', 'Carregando formulários...'));

    try {
        const resposta = await post(urlDe('formularios/porEtapa'), { etapa, os_id: osId });
        if (!resposta?.success || !resposta.formularios?.length) {
            container.replaceChildren();

            return false;
        }
        const bloco = el('div', 'formularios-atendimento-bloco flex flex-col gap-3');
        bloco.appendChild(el('h3', 'text-label-md text-text', 'Formulários'));
        resposta.formularios.forEach((f) => bloco.appendChild(renderForm(f)));
        container.replaceChildren(bloco);

        return false;
    } catch {
        // Avisa o técnico e deixa tentar de novo (antes ficava vazio, sem aviso).
        const caixa = el('div', 'fa-erro-carregar flex flex-col items-start gap-2 rounded-md bg-danger-soft p-3 text-danger-ink');
        caixa.setAttribute('role', 'alert');
        caixa.appendChild(el('p', 'text-caption', 'Não consegui abrir o checklist. Verifique a internet.'));
        const botao = el('button', 'min-h-11 rounded-md border border-danger-ink px-3 text-label-md hover:bg-surface focus-visible:outline-3 focus-visible:outline-ring', 'Tentar de novo');
        botao.type = 'button';
        botao.addEventListener('click', () => carregar(etapa, container, osId));
        caixa.appendChild(botao);
        container.replaceChildren(caixa);

        return true;
    }
}

/**
 * Salva as respostas de todos os formulários do container. Sem formulários,
 * resolve. Obrigatório vazio ou falha de envio rejeita com a mensagem.
 */
export async function salvar(etapa, container, osId, checkinId) {
    if (!container || !container.querySelector('.form-atendimento')) {
        return;
    }
    const faltando = primeiroObrigatorioVazio(container);
    if (faltando) {
        throw new Error(`Preencha o campo obrigatório: ${faltando}`);
    }

    try {
        await Promise.all([...container.querySelectorAll('.form-atendimento')].map((formulario) => post(urlDe('formularios/salvarResposta'), corpoDaResposta({
            formularioId: formulario.dataset.formId,
            osId,
            etapa,
            checkinId,
            valores: coletarValores(formulario),
        }))));
    } catch {
        throw new Error('Não foi possível salvar as respostas dos formulários.');
    }
}
