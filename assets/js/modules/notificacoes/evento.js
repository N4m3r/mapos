// Tela de um evento de notificação (views/notificacoes/evento.php): carrega os
// grupos de WhatsApp da instância, monta os chips dos filtros de clientes e de
// projetos a partir do autocomplete (lib/autocomplete.js) e liga a
// confirmação de exclusão.

import { get } from '../../lib/http.js';
import { criarIcone } from '../../lib/icone.js';
import { iniciarAutocompletes } from '../../lib/autocomplete.js';
import { ligarAcoes, mensagemDaResposta } from './acao.js';

const CLASSES_CHIP = 'inline-flex items-center gap-1.5 rounded-full border border-border bg-surface-subtle py-1 pr-1 pl-3 text-caption text-text';
const CLASSES_REMOVER = 'inline-flex size-6 items-center justify-center rounded-full text-muted hover:bg-surface hover:text-danger-ink focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring';
const CLASSES_CAIXA = 'peer size-5 shrink-0 cursor-pointer rounded-xs border border-input accent-primary';

/** Adiciona o chip (nome + campo oculto) se o id ainda não estiver na lista. */
export function adicionarChip(lista, id, rotulo, doc = document) {
    const valor = String(id);
    if ([...lista.querySelectorAll('input[type="hidden"]')].some((campo) => campo.value === valor)) {
        return false;
    }

    const chip = doc.createElement('li');
    chip.className = CLASSES_CHIP;
    chip.dataset.chip = '';
    chip.append(doc.createTextNode(rotulo));

    const oculto = doc.createElement('input');
    oculto.type = 'hidden';
    oculto.name = lista.dataset.campo;
    oculto.value = valor;

    const remover = doc.createElement('button');
    remover.type = 'button';
    remover.className = CLASSES_REMOVER;
    remover.dataset.chipRemover = '';
    remover.setAttribute('aria-label', `Remover ${rotulo}`);
    remover.append(criarIcone('x', 'size-4', doc));

    chip.append(oculto, remover);
    lista.append(chip);

    return true;
}

/** Caixa de seleção de um grupo de WhatsApp, já marcada se for o caso. */
export function criarGrupo(grupo, marcado, doc = document) {
    const rotulo = doc.createElement('label');
    rotulo.className = 'inline-flex cursor-pointer items-center gap-2 text-label-md text-text';

    const caixa = doc.createElement('input');
    caixa.type = 'checkbox';
    caixa.name = 'whatsapp_grupos[]';
    caixa.value = grupo.id;
    caixa.checked = marcado;
    caixa.className = CLASSES_CAIXA;

    const nome = doc.createElement('span');
    nome.textContent = grupo.nome || grupo.id;
    rotulo.append(caixa, nome);

    if (grupo.nome) {
        const jid = doc.createElement('small');
        jid.className = 'text-caption text-muted';
        jid.textContent = grupo.id;
        rotulo.append(jid);
    }

    return rotulo;
}

export default function iniciar(raiz) {
    const doc = raiz.ownerDocument ?? document;
    ligarAcoes(doc);

    // Chips dos filtros: o autocomplete escolhe, o chip guarda e o campo
    // visível volta a ficar vazio para a próxima busca.
    iniciarAutocompletes(raiz);
    for (const wrapper of raiz.querySelectorAll('[data-chips-alvo]')) {
        const lista = raiz.querySelector(`[data-chips="${wrapper.dataset.chipsAlvo}"]`);
        wrapper.addEventListener('autocomplete-escolha', (evento) => {
            const { id, valor } = evento.detail.item;
            if (lista && id !== '') {
                adicionarChip(lista, id, valor, doc);
            }
            const visivel = wrapper.querySelector('input:not([type="hidden"])');
            const oculto = doc.getElementById(wrapper.dataset.autocompleteAlvo);
            if (visivel) {
                visivel.value = '';
                visivel.setCustomValidity?.('');
            }
            if (oculto) {
                oculto.value = '';
            }
        });
    }
    raiz.addEventListener('click', (evento) => {
        evento.target.closest?.('[data-chip-remover]')?.closest('[data-chip]')?.remove();
    });

    // Grupos de WhatsApp da instância Evolution.
    const botao = raiz.querySelector('[data-carregar-grupos]');
    const saida = raiz.querySelector('[data-grupos-saida]');
    const caixa = raiz.querySelector('[data-grupos]');
    botao?.addEventListener('click', async () => {
        botao.disabled = true;
        saida.textContent = 'Carregando…';
        try {
            const resposta = await get(botao.dataset.url);
            if (!resposta?.result) {
                saida.textContent = mensagemDaResposta(resposta, 'Falha ao carregar grupos.');
                return;
            }

            const grupos = Array.isArray(resposta.grupos) ? resposta.grupos : [];
            const marcados = [...caixa.querySelectorAll('input:checked')].map((campo) => campo.value);
            const conhecidos = new Set(grupos.map((g) => g.id));
            caixa.replaceChildren(
                ...grupos.map((g) => criarGrupo(g, marcados.includes(g.id), doc)),
                ...marcados.filter((jid) => !conhecidos.has(jid)).map((jid) => criarGrupo({ id: jid }, true, doc)),
            );
            if (!caixa.children.length) {
                const vazio = doc.createElement('p');
                vazio.className = 'text-caption text-muted';
                vazio.textContent = 'Nenhum grupo encontrado nesta instância.';
                caixa.append(vazio);
            }
            saida.textContent = `${grupos.length} grupo(s) carregado(s).`;
        } catch (erro) {
            saida.textContent = mensagemDaResposta(erro, 'Falha ao carregar grupos.');
        } finally {
            botao.disabled = false;
        }
    });
}
