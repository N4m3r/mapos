// Editor de campos do formulário de atendimento (views/formularios/form.php).
// Os dados chegam por page_data('formulario-dados'): tipos, quais tipos têm
// opções e os campos já salvos. Os campos seguem o nome campos[i][...] que o
// controller Formularios::camposDoPost lê.

import { lerJson } from '../../lib/dados.js';
import { criarIcone } from '../../lib/icone.js';

const ENTRADA = 'h-11 w-full rounded-md border border-input bg-field px-3 text-body-md text-text';

/** true quando o tipo pede a lista de opções (seleção, escolha única/múltipla). */
export function pedeOpcoes(tipo, comOpcoes) {
    return comOpcoes.includes(tipo);
}

function el(tag, classe = '', atributos = {}) {
    const e = document.createElement(tag);
    if (classe) {
        e.className = classe;
    }
    for (const [k, v] of Object.entries(atributos)) {
        e.setAttribute(k, v);
    }

    return e;
}

export default function iniciar(raiz) {
    const dados = lerJson('formulario-dados', { tipos: {}, comOpcoes: [], campos: [] });
    const lista = raiz.querySelector('#lista-campos');
    const erro = raiz.querySelector('#form-erro');
    let indice = 0;

    const rotulado = (texto, controle, classe = 'flex flex-col gap-1') => {
        const l = el('label', classe);
        const t = el('span', 'text-label-md text-text');
        t.textContent = texto;
        l.append(t, controle);

        return l;
    };

    function novoCampo(d = {}) {
        const i = indice++;
        const p = `campos[${i}]`;
        const tipo = d.tipo || 'texto';
        const item = el('div', 'campo-item flex flex-col gap-3 rounded-xl border border-border bg-surface-subtle p-4');

        const rotulo = el('input', ENTRADA, { type: 'text', name: `${p}[label]`, maxlength: '200', placeholder: 'Ex.: Nível do óleo' });
        rotulo.value = d.label ?? '';

        const seletor = el('select', `${ENTRADA} campo-tipo`, { name: `${p}[tipo]` });
        for (const [k, nome] of Object.entries(dados.tipos)) {
            const o = el('option', '', { value: k });
            o.textContent = nome;
            o.selected = k === tipo;
            seletor.append(o);
        }

        const obrig = el('input', 'size-5', { type: 'checkbox', name: `${p}[obrigatorio]`, value: '1' });
        obrig.checked = Boolean(d.obrigatorio);
        const obrigRotulo = el('label', 'inline-flex min-h-11 items-center gap-2 text-body-md text-text');
        obrigRotulo.append(obrig, document.createTextNode('Obrigatório'));

        const remover = el('button', 'inline-flex size-11 items-center justify-center rounded-md text-text hover:bg-surface hover:text-danger-ink focus-visible:outline-3 focus-visible:outline-ring', { type: 'button', 'aria-label': 'Remover campo' });
        remover.append(criarIcone('trash-2', 'size-5'));
        remover.addEventListener('click', () => item.remove());

        const linha1 = el('div', 'grid grid-cols-1 items-end gap-3 md:grid-cols-[2fr_1fr_auto]');
        const acoes = el('div', 'flex items-center gap-2');
        acoes.append(obrigRotulo, remover);
        linha1.append(rotulado('Rótulo do campo', rotulo), rotulado('Tipo', seletor), acoes);

        const opcoes = el('textarea', `${ENTRADA} h-auto py-2`, { name: `${p}[opcoes]`, rows: '3', placeholder: 'Opção 1\nOpção 2\nOpção 3' });
        opcoes.value = d.opcoes ?? '';
        const blocoOpcoes = rotulado('Opções (uma por linha)', opcoes);
        blocoOpcoes.hidden = !pedeOpcoes(tipo, dados.comOpcoes);
        seletor.addEventListener('change', () => { blocoOpcoes.hidden = !pedeOpcoes(seletor.value, dados.comOpcoes); });

        const ph = el('input', ENTRADA, { type: 'text', name: `${p}[placeholder]`, maxlength: '200' });
        ph.value = d.placeholder ?? '';
        const ajuda = el('input', ENTRADA, { type: 'text', name: `${p}[ajuda]`, maxlength: '255' });
        ajuda.value = d.ajuda ?? '';
        const linha3 = el('div', 'grid grid-cols-1 gap-3 md:grid-cols-2');
        linha3.append(rotulado('Texto de exemplo (placeholder)', ph), rotulado('Texto de ajuda', ajuda));

        item.append(linha1, blocoOpcoes, linha3);
        lista.append(item);
    }

    raiz.querySelector('#btn-add-campo').addEventListener('click', () => novoCampo());
    if (dados.campos.length) {
        dados.campos.forEach(novoCampo);
    } else {
        novoCampo();
    }

    raiz.querySelector('#form-formulario').addEventListener('submit', (evento) => {
        if (lista.querySelectorAll('.campo-item').length === 0) {
            evento.preventDefault();
            erro.textContent = 'Adicione ao menos um campo ao formulário.';
            erro.hidden = false;
        }
    });
}
