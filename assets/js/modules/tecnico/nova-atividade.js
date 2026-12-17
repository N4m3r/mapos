// Nova atividade não programada do técnico (views/tecnico/nova_atividade.php):
// busca de cliente, serviços e produtos (endpoints tecnico/buscar_*, que
// respondem uma lista JSON de {id, label, ...}), quantidades e assinatura do
// solicitante (AssinaturaManager, módulo ES).

import { get } from '../../lib/http.js';
import { criarIcone } from '../../lib/icone.js';
import { AssinaturaManager } from '../../lib/assinatura.js';

export const MIN_BUSCA = 2;

/** Quantidade inteira >= 1 (texto digitado ou vazio vira 1). */
export function normalizarQuantidade(valor) {
    const n = parseInt(valor, 10);

    return Number.isNaN(n) || n < 1 ? 1 : n;
}

export default function iniciar(raiz, { buscar = get } = {}) {
    const $ = (id) => raiz.querySelector(`#${id}`);
    const base = `${(raiz.dataset.urlBase ?? '').replace(/\/$/, '')}/`;
    const form = $('form-atividade');
    if (!form) {
        return;
    }
    const erro = $('atv-erro');
    const mostrarErro = (texto) => {
        erro.textContent = texto;
        erro.hidden = texto === '';
        if (texto) {
            erro.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    };

    // ---- Autocomplete genérico ----
    function autocomplete({ entrada, lista, endpoint, aoEscolher }) {
        let espera = null;
        const fechar = () => { lista.hidden = true; };

        entrada.addEventListener('input', () => {
            clearTimeout(espera);
            const q = entrada.value.trim();
            if (q.length < MIN_BUSCA) {
                fechar();

                return;
            }
            espera = setTimeout(async () => {
                let itens = [];
                try {
                    itens = (await buscar(`${base}${endpoint}?q=${encodeURIComponent(q)}`)) || [];
                } catch {
                    itens = [];
                }
                lista.replaceChildren();
                if (!Array.isArray(itens) || itens.length === 0) {
                    fechar();

                    return;
                }
                for (const item of itens) {
                    const opcao = document.createElement('button');
                    opcao.type = 'button';
                    opcao.className = 'block w-full px-3 py-3 text-left text-body-md text-text hover:bg-surface-subtle focus-visible:bg-surface-subtle focus-visible:outline-none';
                    opcao.textContent = item.label;
                    opcao.addEventListener('click', () => {
                        aoEscolher(item);
                        entrada.value = '';
                        fechar();
                    });
                    lista.append(opcao);
                }
                lista.hidden = false;
            }, 250);
        });
        document.addEventListener('click', (evento) => {
            if (!lista.contains(evento.target) && evento.target !== entrada) {
                fechar();
            }
        });
        entrada.addEventListener('keydown', (evento) => {
            if (evento.key === 'Escape') {
                fechar();
            }
        });
    }

    // ---- Cliente ----
    const campoChamado = $('chamado_id');
    const exigirChamado = (exige) => {
        campoChamado.required = exige;
        $('chamado-rotulo').textContent = exige ? 'Nº do chamado (obrigatório)' : 'Nº do chamado (opcional)';
        $('chamado-aviso').hidden = !exige;
    };
    autocomplete({
        entrada: $('ac-cliente'),
        lista: $('ac-cliente-list'),
        endpoint: 'buscar_clientes',
        aoEscolher: (item) => {
            $('clientes_id').value = item.id;
            $('cliente-nome').textContent = item.nome + (item.documento ? ` · ${item.documento}` : '');
            $('cliente-selecionado').hidden = false;
            $('ac-cliente-wrap').hidden = true;
            exigirChamado(Boolean(item.exige_chamado));
        },
    });
    $('cliente-remover').addEventListener('click', () => {
        exigirChamado(false);
        $('clientes_id').value = '';
        $('cliente-selecionado').hidden = true;
        $('ac-cliente-wrap').hidden = false;
        $('ac-cliente').focus();
    });

    // ---- Itens (serviços e produtos) ----
    function itens({ entrada, lista, endpoint, container, vazio, campo }) {
        const escolhidos = new Set();
        const atualizarVazio = () => { vazio.hidden = escolhidos.size > 0; };

        const adicionar = (item) => {
            if (escolhidos.has(item.id)) {
                return;
            }
            escolhidos.add(item.id);

            const linha = document.createElement('li');
            linha.className = 'flex items-center gap-2 rounded-lg bg-surface-subtle px-3 py-2';
            const nome = document.createElement('span');
            nome.className = 'min-w-0 flex-1 text-body-md text-text';
            nome.textContent = item.nome;

            const oculto = document.createElement('input');
            oculto.type = 'hidden';
            oculto.name = `${campo}[${item.id}][id]`;
            oculto.value = item.id;

            const qtd = document.createElement('input');
            qtd.type = 'number';
            qtd.min = '1';
            qtd.value = '1';
            qtd.inputMode = 'numeric';
            qtd.name = `${campo}[${item.id}][quantidade]`;
            qtd.setAttribute('aria-label', `Quantidade de ${item.nome}`);
            qtd.className = 'h-11 w-14 rounded-md border border-input bg-field text-center text-body-md text-text';
            qtd.addEventListener('blur', () => { qtd.value = normalizarQuantidade(qtd.value); });

            const botao = (rotulo, icone, aoClicar, extra = '') => {
                const b = document.createElement('button');
                b.type = 'button';
                b.setAttribute('aria-label', rotulo);
                b.className = `inline-flex size-11 items-center justify-center rounded-md text-text hover:bg-surface focus-visible:outline-3 focus-visible:outline-ring ${extra}`;
                b.append(criarIcone(icone, 'size-5'));
                b.addEventListener('click', aoClicar);

                return b;
            };
            const menos = botao(`Diminuir ${item.nome}`, 'minus', () => { qtd.value = normalizarQuantidade((parseInt(qtd.value, 10) || 1) - 1); });
            const mais = botao(`Aumentar ${item.nome}`, 'plus', () => { qtd.value = normalizarQuantidade((parseInt(qtd.value, 10) || 1) + 1); });
            const remover = botao(`Remover ${item.nome}`, 'trash-2', () => {
                linha.remove();
                escolhidos.delete(item.id);
                atualizarVazio();
            }, 'hover:text-danger-ink');

            linha.append(nome, oculto, menos, qtd, mais, remover);
            container.append(linha);
            atualizarVazio();
        };
        autocomplete({ entrada, lista, endpoint, aoEscolher: adicionar });
    }
    itens({ entrada: $('ac-servico'), lista: $('ac-servico-list'), endpoint: 'buscar_servicos', container: $('servicos-lista'), vazio: $('servicos-vazio'), campo: 'servicos' });
    itens({ entrada: $('ac-produto'), lista: $('ac-produto-list'), endpoint: 'buscar_produtos', container: $('produtos-lista'), vazio: $('produtos-vazio'), campo: 'produtos' });

    // ---- Assinatura do solicitante ----
    let gerente = null;
    const marca = $('atv-quer-assinatura');
    marca.addEventListener('change', () => {
        $('atv-assinatura-box').hidden = !marca.checked;
        // Cria depois de exibir, para o canvas medir a largura certa.
        if (marca.checked && !gerente && AssinaturaManager) {
            gerente = AssinaturaManager.criar('solicitante', 'atv-assinatura-canvas');
        }
    });
    $('atv-assinatura-limpar').addEventListener('click', () => gerente?.limpar());

    // ---- Validação no envio ----
    form.addEventListener('submit', (evento) => {
        if (!$('clientes_id').value) {
            evento.preventDefault();
            mostrarErro('Selecione um cliente para abrir a atividade.');

            return;
        }
        if (campoChamado.required && !campoChamado.value.trim()) {
            evento.preventDefault();
            mostrarErro('Este cliente exige o Nº do chamado. Informe o chamado para abrir a atividade.');
            campoChamado.focus();

            return;
        }
        mostrarErro('');
        $('atv-assinatura-hidden').value = marca.checked && gerente && !gerente.estaVazio() ? gerente.obterImagem() : '';
        $('btn-salvar-atividade').disabled = true;
    });
}
