// Assistente passo a passo do atendimento (Cheguei, fotos de antes, checklist,
// fotos de depois, assinatura e conclusão): camada de interface sobre o fluxo
// de checkin/atendimento.js. O progresso "pulou/checklist" fica no
// localStorage deste aparelho (tecAss:<osId>).

import { criarIcone } from '../../lib/icone.js';
import { ouvir } from './base.js';
import { lerAviso } from '../tecnico/a-caminho.js';

const PASSOS = [
    { id: 'chegou', nome: 'Cheguei', icone: 'check', botao: 'Cheguei no local', dica: 'Registre sua chegada e assine no quadro.' },
    { id: 'antes', nome: 'Fotos de antes', icone: 'camera', botao: 'Tirar foto do antes', dica: 'Fotografe o local e os equipamentos antes de mexer em qualquer coisa.', pulavel: true },
    { id: 'checklist', nome: 'Checklist', icone: 'file-text', botao: 'Preencher checklist', dica: 'Responda as perguntas do serviço.', pulavel: true },
    { id: 'depois', nome: 'Fotos de depois', icone: 'camera', botao: 'Tirar foto do depois', dica: 'Fotografe como ficou o serviço pronto.', pulavel: true },
    { id: 'concluir', nome: 'Assinatura e conclusão', icone: 'circle-check', botao: 'Concluir atendimento', dica: 'Peça a assinatura do cliente e conclua.' },
];

export function passoAtual(feito) {
    const indice = PASSOS.findIndex((p) => !feito(p.id));

    return indice === -1 ? PASSOS.length : indice;
}

const BOTAO = 'inline-flex min-h-12 items-center justify-center gap-2 rounded-md px-4 text-button-cap uppercase focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring';

function el(tag, classe = '', texto = null) {
    const n = document.createElement(tag);
    n.className = classe;
    if (texto !== null) {
        n.textContent = texto;
    }

    return n;
}

function botao(rotulo, icone, classe, dados = {}, desabilitado = false) {
    const b = el('button', `${BOTAO} ${classe}`);
    b.type = 'button';
    b.disabled = desabilitado;
    Object.assign(b.dataset, dados);
    if (icone) {
        b.appendChild(criarIcone(icone, 'size-5'));
    }
    b.appendChild(el('span', '', rotulo));

    return b;
}

export default function iniciarAssistente(raiz, cfg, gerente) {
    const KEY = `tecAss:${cfg.osId}`;
    let local = {};
    try {
        local = JSON.parse(localStorage.getItem(KEY) || '{}') || {};
    } catch {
        local = {};
    }
    local.pulou ??= {};
    const gravar = () => {
        try {
            localStorage.setItem(KEY, JSON.stringify(local));
        } catch {
            // Sem espaço ou modo privado.
        }
    };
    const st = { chegou: Boolean(cfg.chegou), antes: cfg.antes || 0, depois: cfg.depois || 0, checklist: Boolean(local.checklist), semChecklist: false, encerrado: false };

    const feito = (id) => ({
        chegou: st.chegou,
        antes: st.antes > 0 || Boolean(local.pulou.antes) || !cfg.permFotos,
        checklist: st.checklist || st.semChecklist || Boolean(local.pulou.checklist),
        depois: st.depois > 0 || Boolean(local.pulou.depois) || !cfg.permFotos,
        concluir: st.encerrado,
    }[id]);

    function textoFeito(id) {
        const plural = (n) => `${n} ${n > 1 ? 'fotos enviadas' : 'foto enviada'}`;
        if (id === 'antes' && st.antes > 0) {
            return plural(st.antes);
        }
        if (id === 'depois' && st.depois > 0) {
            return plural(st.depois);
        }
        if (id === 'checklist' && st.semChecklist && !st.checklist) {
            return 'Sem checklist neste serviço';
        }
        if (local.pulou[id]) {
            return 'Pulado';
        }
        if ((id === 'antes' || id === 'depois') && !cfg.permFotos) {
            return 'Sem permissão de fotos';
        }

        return 'Feito';
    }

    function render() {
        const atual = passoAtual(feito);
        const feitos = PASSOS.filter((p) => feito(p.id)).length;
        const pct = Math.round((feitos * 100) / PASSOS.length);
        const nos = [];

        const progresso = el('div', 'flex flex-col gap-1');
        progresso.setAttribute('role', 'progressbar');
        progresso.setAttribute('aria-valuemin', '0');
        progresso.setAttribute('aria-valuemax', String(PASSOS.length));
        progresso.setAttribute('aria-valuenow', String(feitos));
        progresso.setAttribute('aria-label', 'Progresso do atendimento');
        progresso.appendChild(el('p', 'text-label-md text-text', atual < PASSOS.length ? `Passo ${atual + 1} de ${PASSOS.length}` : 'Tudo pronto'));
        const trilho = el('div', 'h-2 overflow-hidden rounded-full bg-press-light');
        const barra = el('span', 'block h-full rounded-full bg-primary');
        barra.style.width = `${pct}%`;
        trilho.appendChild(barra);
        progresso.appendChild(trilho);
        nos.push(progresso);

        const lista = el('ol', 'flex flex-col gap-1');
        PASSOS.forEach((p, i) => {
            const ok = feito(p.id);
            const item = el('li', `flex min-h-11 items-center gap-3 rounded-md px-2 ${i === atual ? 'bg-primary-tint font-semibold' : ''}`);
            if (i === atual) {
                item.setAttribute('aria-current', 'step');
            }
            const numero = el('span', `inline-flex size-7 shrink-0 items-center justify-center rounded-full text-caption ${ok ? 'bg-success-soft text-success-ink' : 'bg-surface-subtle text-muted'}`, ok ? '✓' : String(i + 1));
            numero.setAttribute('aria-hidden', 'true');
            item.append(numero, el('span', 'flex-1 text-body-md', p.nome), el('span', 'text-caption text-muted', ok ? textoFeito(p.id) : (i === atual ? 'Agora' : 'Falta')));
            lista.appendChild(item);
        });
        nos.push(lista);

        if (!st.chegou && cfg.permCheckin) {
            const caixa = el('div', 'flex');
            const av = lerAviso(cfg.osId);
            if (av) {
                caixa.appendChild(el('span', 'inline-flex min-h-11 items-center rounded-md bg-success-soft px-3 text-label-md text-success-ink', `Cliente avisado às ${av.hora}`));
            } else {
                caixa.appendChild(botao('Estou a caminho', 'circle-check', 'border border-hairline-cool text-text hover:bg-surface-subtle', { aCaminho: String(cfg.osId) }));
            }
            nos.push(caixa);
        }

        if (atual < PASSOS.length) {
            const p = PASSOS[atual];
            const bloqueado = (p.id === 'chegou' && !cfg.permCheckin) || (p.id === 'concluir' && !cfg.permCheckout);
            const caixa = el('div', 'flex flex-col gap-2 rounded-xl border border-border p-3');
            caixa.appendChild(el('p', 'text-body-md text-text', p.dica));
            caixa.appendChild(botao(p.botao, p.icone, 'bg-primary text-on-primary hover:bg-primary-hover disabled:bg-disabled-bg disabled:text-disabled', { passo: p.id }, bloqueado));
            if (bloqueado) {
                caixa.appendChild(el('p', 'text-caption text-muted', 'Você não tem permissão para este passo. Fale com o escritório.'));
            }
            if (p.pulavel) {
                caixa.appendChild(botao('Pular este passo', null, 'text-primary-strong underline', { pular: p.id }));
            }
            nos.push(caixa);
        }

        const extras = el('div', 'flex flex-wrap gap-2');
        if (st.chegou && cfg.permFotos) {
            extras.appendChild(botao('Enviar foto extra', 'image', 'border border-hairline-cool text-text hover:bg-surface-subtle', { passo: 'extra' }));
        }
        if (cfg.naoRealizado) {
            extras.appendChild(botao('Não deu para fazer o serviço', 'x', 'border border-danger text-danger-ink hover:bg-danger-soft', { passo: 'nao' }));
        }
        nos.push(extras);

        raiz.replaceChildren(...nos);
    }

    function acao(id) {
        switch (id) {
            case 'chegou': gerente.abrirModalCheckin(); break;
            case 'antes': gerente.abrirCamera('entrada'); break;
            case 'checklist': gerente.abrirChecklist(); break;
            case 'depois': gerente.abrirCamera('saida'); break;
            case 'concluir': gerente.abrirModalCheckout(); break;
            case 'extra': document.getElementById('btn-foto-servico')?.click(); break;
            case 'nao': document.getElementById('btn-nao-realizado-bar')?.click(); break;
            default: break;
        }
    }

    raiz.addEventListener('click', (evento) => {
        const passo = evento.target.closest?.('[data-passo]');
        const pular = evento.target.closest?.('[data-pular]');
        if (passo) {
            acao(passo.dataset.passo);
        } else if (pular) {
            local.pulou[pular.dataset.pular] = true;
            gravar();
            render();
        }
    });

    ouvir('checkin:iniciado', () => { st.chegou = true; render(); });
    ouvir('checkin:status', ({ emAtendimento }) => {
        if (emAtendimento && !st.chegou) {
            st.chegou = true;
            render();
        }
    });
    document.addEventListener('tec:aCaminho', render);
    ouvir('checkin:fotoEnviada', ({ etapa }) => {
        if (etapa === 'entrada') { st.antes += 1; }
        if (etapa === 'saida') { st.depois += 1; }
        render();
    });
    ouvir('tec:checklistSalvo', () => { st.checklist = true; local.checklist = true; gravar(); render(); });
    ouvir('tec:semChecklist', () => { st.semChecklist = true; render(); });
    ouvir('checkin:finalizado', () => {
        st.encerrado = true;
        try {
            localStorage.removeItem(KEY);
        } catch {
            // Ignora.
        }
        render();
        setTimeout(() => window.location.reload(), 2500);
    });

    render();
    // Descobre se há checklist neste serviço; sem ele o passo some sozinho.
    if (cfg.permFotos !== undefined) {
        gerente.verificarChecklist?.();
    }
}
