// Página do projeto (views/obras/visualizar.php): abas por hash, itens previstos
// de cada etapa (com busca de produto/serviço), seleção de pontos para repasse e
// OS, prévia do lote de pontos, detalhes do ponto (fragmento HTML do servidor),
// confirmação de ações e fotos em base64 (registro do dia).
//
// Edição de etapa e de ponto usa componentes/modal (data-valor-* nos botões).
// Aqui fica o que o modal não faz: limpar o cadastro novo, marcar caixas e
// abrir/fechar um modal a partir de outro.

import { get } from '../../lib/http.js';

const APELIDOS = { geral: 'resumo', cronograma: 'planejamento', rdo: 'execucao', os: 'execucao', maodeobra: 'execucao', equipe: 'resumo', medicao: 'financeiro' };

/** Nome da aba para um hash (#rdo vira "execucao"); null se não existir em `abas`. */
export function abaDoHash(hash, abas) {
    const h = String(hash ?? '').replace(/^#/, '');
    const nome = APELIDOS[h] ?? h;

    return abas.includes(nome) ? nome : null;
}

/** Identificação de ponto como o servidor gera (2 dígitos, 3 se passar de 99). */
export function identificacaoLote(prefixo, n, largura) {
    return `${prefixo}-${String(n).padStart(largura, '0')}`;
}

/** Texto da prévia do lote de pontos. */
export function previaDoLote(prefixo, inicio, quantidade) {
    const ini = Math.max(1, parseInt(inicio, 10) || 1);
    const qtd = Math.max(1, Math.min(500, parseInt(quantidade, 10) || 1));
    const largura = ini + qtd - 1 > 99 ? 3 : 2;
    const primeiro = identificacaoLote(prefixo, ini, largura);
    const ultimo = identificacaoLote(prefixo, ini + qtd - 1, largura);

    return { qtd, primeiro, ultimo, texto: qtd === 1 ? `Vai criar ${primeiro}.` : `Vai criar ${primeiro} a ${ultimo} (${qtd} pontos).` };
}

/** "0000-00-00" e vazio viram ""; datas válidas passam. */
export function dataParaCampo(valor) {
    return !valor || valor === '0000-00-00' ? '' : valor;
}

export default function iniciar(raiz, { buscar = get, doc = document } = {}) {
    const $ = (seletor, base = raiz) => base.querySelector(seletor);
    const todos = (seletor, base = raiz) => [...base.querySelectorAll(seletor)];

    // ---- Abas ----
    const botoesAba = todos('[data-aba]');
    const nomes = botoesAba.map((b) => b.dataset.aba);
    const mostrar = (nome) => {
        for (const b of botoesAba) {
            const ativa = b.dataset.aba === nome;
            b.setAttribute('aria-selected', String(ativa));
            if (ativa) {
                b.setAttribute('aria-current', 'page');
            } else {
                b.removeAttribute('aria-current');
            }
            for (const c of ['border-primary', 'bg-primary-tint', 'font-semibold', 'text-text']) {
                b.classList.toggle(c, ativa);
            }
            b.classList.toggle('text-muted', !ativa);
            b.classList.toggle('border-border', !ativa);
        }
        for (const p of todos('[data-painel]')) {
            p.hidden = p.dataset.painel !== nome;
        }
    };
    const ir = (nome, atualizarHash = true) => {
        if (!nomes.includes(nome)) {
            return;
        }
        mostrar(nome);
        if (atualizarHash) {
            history.replaceState(null, '', `#${nome}`);
        }
    };
    raiz.addEventListener('click', (evento) => {
        const alvo = evento.target.closest?.('[data-aba], [data-ir-aba]');
        if (!alvo) {
            return;
        }
        const nome = alvo.dataset.aba ?? alvo.dataset.irAba;
        if (nomes.includes(nome)) {
            evento.preventDefault();
            ir(nome);
            if (alvo.dataset.irAba) {
                window.scrollTo(0, 0);
            }
        }
    });
    const inicial = abaDoHash(location.hash, nomes);
    mostrar(inicial ?? nomes[0]);
    if (inicial) {
        doc.getElementById(location.hash.slice(1))?.scrollIntoView();
    }

    // ---- Itens previstos da etapa (abre/fecha) ----
    raiz.addEventListener('click', (evento) => {
        const gatilho = evento.target.closest?.('[data-itens-toggle]');
        if (!gatilho) {
            return;
        }
        evento.preventDefault();
        const linha = doc.getElementById(gatilho.dataset.itensToggle);
        linha.hidden = !linha.hidden;
        gatilho.setAttribute('aria-expanded', String(!linha.hidden));
    });

    // ---- Busca de produto/serviço no formulário de item da etapa ----
    for (const form of todos('[data-form-item]')) {
        const busca = $('[data-item-busca]', form);
        const lista = $('[data-item-lista]', form);
        const ref = $('[data-item-ref]', form);
        const preco = $('[data-item-preco]', form);
        const tipo = $('[data-item-tipo]', form);
        const erro = $('[data-item-erro]', form);
        let espera = null;
        const fechar = () => { lista.hidden = true; };

        busca.addEventListener('input', () => {
            ref.value = '';
            clearTimeout(espera);
            if (busca.value.trim().length < 2) {
                fechar();

                return;
            }
            espera = setTimeout(async () => {
                let itens = [];
                try {
                    itens = await buscar(`${form.dataset.urlBusca}?term=${encodeURIComponent(busca.value.trim())}&tipo=${encodeURIComponent(tipo.value)}`);
                } catch { /* sem resultado */ }
                lista.replaceChildren();
                for (const item of Array.isArray(itens) ? itens : []) {
                    const opcao = doc.createElement('button');
                    opcao.type = 'button';
                    opcao.className = 'block w-full px-3 py-2.5 text-left text-body-md text-text hover:bg-surface-subtle focus-visible:bg-surface-subtle focus-visible:outline-none';
                    opcao.textContent = item.label;
                    opcao.addEventListener('click', () => {
                        ref.value = item.id;
                        preco.value = item.preco ?? '';
                        busca.value = String(item.label).split(' | ')[0];
                        fechar();
                    });
                    lista.append(opcao);
                }
                lista.hidden = lista.children.length === 0;
            }, 250);
        });
        tipo.addEventListener('change', () => { busca.value = ''; ref.value = ''; fechar(); });
        doc.addEventListener('click', (e) => { if (!lista.contains(e.target) && e.target !== busca) { fechar(); } });
        form.addEventListener('submit', (evento) => {
            if (!ref.value) {
                evento.preventDefault();
                erro.textContent = 'Escolha o item na lista de busca.';
                erro.hidden = false;
            }
        });
    }

    // ---- Gerar OS da etapa: preenche o modal ----
    raiz.addEventListener('click', (evento) => {
        const gatilho = evento.target.closest?.('[data-modal-abrir="modal-os-etapa"]');
        if (gatilho) {
            const data = $('#modal-os-etapa [name="data_agendamento"]', doc);
            if (data) {
                data.value = dataParaCampo(gatilho.dataset.valorInicio);
            }
        }
    });

    // ---- Confirmação genérica (formulário do gatilho é enviado ao confirmar) ----
    const confirmar = doc.getElementById('confirmar-acao');
    let formAlvo = null;
    doc.addEventListener('click', (evento) => {
        const gatilho = evento.target.closest?.('[data-confirmar-envio]');
        if (gatilho && confirmar) {
            evento.preventDefault();
            formAlvo = gatilho.closest('form');
            $('[data-confirmar-texto]', confirmar).textContent = gatilho.dataset.confirmarEnvio;
            confirmar.showModal();
        }
    });
    $('[data-confirmar-ok]', confirmar ?? doc.createElement('div'))?.addEventListener('click', (evento) => {
        evento.preventDefault();
        confirmar.close();
        formAlvo?.requestSubmit();
    });

    // ---- Etapa e ponto novos: limpam o modal; edição vem pelos data-valor-* ----
    const limparModal = (modal, padroes = {}) => {
        for (const campo of todos('input:not([type=hidden]):not([type=file]):not([type=checkbox]), select, textarea', modal)) {
            campo.value = padroes[campo.name] ?? '';
        }
        const id = $('[data-modal-valor="id"]', modal);
        if (id) {
            id.value = '';
        }
    };
    doc.addEventListener('click', (evento) => {
        const gatilho = evento.target.closest?.('[data-modal-abrir]');
        if (!gatilho) {
            return;
        }
        const novo = gatilho.dataset.valorId === undefined;
        if (gatilho.dataset.modalAbrir === 'modal-etapa') {
            if (novo) {
                limparModal($('#modal-etapa', doc), { peso_percentual: '0', valor_previsto: '0', percentual_concluido: '0' });
            } else {
                for (const nome of ['inicio', 'fim']) {
                    const campo = $(`#modal-etapa [data-modal-valor="${nome}"]`, doc);
                    if (campo) {
                        campo.value = dataParaCampo(gatilho.dataset[`valor${nome[0].toUpperCase()}${nome.slice(1)}`]);
                    }
                }
            }
        }
        if (gatilho.dataset.modalAbrir === 'modal-ponto') {
            const modal = $('#modal-ponto', doc);
            if (novo) {
                limparModal(modal, { tipo: $('[name="tipo"]', modal).options[0]?.value ?? '' });
            }
            for (const c of todos('[data-foto-preview]', modal)) {
                c.replaceChildren();
            }
            for (const c of todos('input[name="fotos[]"], input[name="fotos_etiqueta[]"]', modal)) {
                c.remove();
            }
            for (const c of todos('input[type=file]', modal)) {
                c.value = '';
            }
        }
    });

    // ---- Lote de pontos: prefixo pelo tipo e prévia ----
    const lote = doc.getElementById('modal-lote');
    if (lote) {
        const tipo = $('#lt_tipo', lote);
        const prefixo = $('#lt_prefixo', lote);
        const previa = $('#lt_previa', lote);
        const atualizar = () => {
            const p = previaDoLote(prefixo.value.trim() || tipo.selectedOptions[0]?.dataset.prefixo || '', $('[name=inicio]', lote).value, $('[name=quantidade]', lote).value);
            previa.textContent = p.texto;

            return p;
        };
        tipo.addEventListener('change', () => { prefixo.value = tipo.selectedOptions[0]?.dataset.prefixo ?? ''; atualizar(); });
        lote.addEventListener('input', atualizar);
        $('form', lote).addEventListener('submit', (evento) => {
            const p = atualizar();
            if (p.qtd > 50 && !window.confirm(`Criar ${p.qtd} pontos (${p.primeiro} a ${p.ultimo})?`)) {
                evento.preventDefault();
            }
        });
        tipo.dispatchEvent(new Event('change'));
    }

    // ---- Seleção de pontos (repasse e OS) ----
    const barra = doc.getElementById('pj-selecao');
    if (barra) {
        const caixas = () => todos('input[name="ponto_ids[]"]');
        const atualizar = () => {
            const n = caixas().filter((c) => c.checked).length;
            $('#pj-sel-qtd', barra).textContent = String(n);
            barra.hidden = n === 0;
        };
        $('#pt-selecionar-todos')?.addEventListener('change', (e) => {
            for (const c of caixas()) {
                c.checked = e.target.checked;
            }
            atualizar();
        });
        raiz.addEventListener('change', (e) => { if (e.target.matches?.('input[name="ponto_ids[]"]')) { atualizar(); } });
        atualizar();

        doc.addEventListener('click', (evento) => {
            if (!evento.target.closest?.('[data-modal-abrir="modal-os-pontos"]')) {
                return;
            }
            const caixa = $('#os_pontos_ids', doc);
            caixa.replaceChildren();
            let n = 0;
            for (const c of caixas().filter((x) => x.checked && x.dataset.semOs === '1')) {
                n++;
                const h = doc.createElement('input');
                h.type = 'hidden';
                h.name = 'pontos[]';
                h.value = c.value;
                caixa.append(h);
            }
            $('#os_pontos_qtd', doc).textContent = String(n);
        });
        $('#form-os-pontos', doc)?.addEventListener('submit', (evento) => {
            if (!$('#os_pontos_ids input', doc)) {
                evento.preventDefault();
                $('#os_pontos_erro', doc).hidden = false;
            }
        });
    }

    // ---- Detalhes do ponto (fragmento HTML do servidor) ----
    const detalhes = doc.getElementById('modal-ponto-detalhes');
    if (detalhes) {
        const corpo = $('#ptd-corpo', detalhes);
        const titulo = $('#ptd-titulo', detalhes);
        const editar = $('#ptd-editar', detalhes);
        let versao = 0;
        let dadosEdicao = null;
        raiz.addEventListener('click', async (evento) => {
            const a = evento.target.closest?.('[data-ponto-detalhes]');
            if (!a) {
                return;
            }
            evento.preventDefault();
            const n = ++versao;
            dadosEdicao = a.dataset.pontoEditar ? JSON.parse(a.dataset.pontoEditar) : null;
            if (editar) {
                editar.hidden = !dadosEdicao;
            }
            titulo.textContent = 'Detalhes do ponto';
            corpo.textContent = 'Carregando...';
            detalhes.showModal();
            try {
                const html = await buscar(`${detalhes.dataset.url}?obra_id=${encodeURIComponent(detalhes.dataset.obra)}&ponto_id=${encodeURIComponent(a.dataset.pontoDetalhes)}`);
                if (n === versao) {
                    corpo.innerHTML = html;
                    const nome = corpo.querySelector('h4')?.textContent.trim();
                    if (nome) {
                        titulo.textContent = `Detalhes de ${nome}`;
                    }
                }
            } catch {
                if (n === versao) {
                    corpo.textContent = 'Não foi possível carregar os detalhes. Verifique a conexão e tente novamente.';
                }
            }
        });
        editar?.addEventListener('click', () => {
            const d = dadosEdicao;
            detalhes.close();
            if (!d) {
                return;
            }
            const botao = doc.createElement('button');
            botao.type = 'button';
            botao.dataset.modalAbrir = 'modal-ponto';
            for (const [k, v] of Object.entries(d)) {
                botao.setAttribute(`data-valor-${k === 'idPonto' ? 'id' : k}`, v ?? '');
            }
            doc.body.append(botao);
            botao.click();
            botao.remove();
        });
    }

    // ---- Fotos do registro do dia (viram dataURL em campos ocultos fotos[]) ----
    for (const entrada of todos('[data-fotos-base64]')) {
        entrada.addEventListener('change', () => {
            const ocultos = doc.getElementById(entrada.dataset.ocultos);
            const previa = doc.getElementById(entrada.dataset.previa);
            ocultos.replaceChildren();
            previa.replaceChildren();
            for (const arquivo of entrada.files) {
                const leitor = new FileReader();
                leitor.onload = () => {
                    const h = doc.createElement('input');
                    h.type = 'hidden';
                    h.name = 'fotos[]';
                    h.value = leitor.result;
                    ocultos.append(h);
                    const img = doc.createElement('img');
                    img.alt = 'Foto do registro';
                    img.className = 'size-20 rounded-md border border-border object-cover';
                    img.src = leitor.result;
                    previa.append(img);
                };
                leitor.readAsDataURL(arquivo);
            }
        });
    }

    // ---- Menu "Mais": fecha ao clicar fora ----
    doc.addEventListener('click', (evento) => {
        for (const d of todos('details[data-menu-mais][open]')) {
            if (!d.contains(evento.target)) {
                d.removeAttribute('open');
            }
        }
    });
}
