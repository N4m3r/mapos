// PDV (views/pdv/pdv.php): leitura de código de barras ou busca de produto,
// carrinho, pagamentos mistos, cliente/CPF, finalização (pdv/finalizar), cupom e
// NFC-e. Atalhos: F2 busca, F4 finaliza, Enter adiciona, Esc limpa a busca.

import { ErroHttp, get, post } from '../../lib/http.js';

export const dinheiro = (v) => `R$ ${v.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.')}`;

/** "1.234,56", "12,5" ou "12.5" viram número; texto inválido vira 0. */
export function numero(texto) {
    let t = String(texto ?? '').trim();
    if (t.includes(',')) {
        t = t.replace(/\./g, '').replace(',', '.');
    }
    const n = parseFloat(t);

    return Number.isNaN(n) ? 0 : n;
}

export const arredondar = (v) => Math.round(v * 100) / 100;

/** Totais do carrinho: o desconto nunca passa do subtotal; troco só com pagamento acima do total. */
export function calcularTotais(itens, pagamentos, descontoTexto) {
    const subtotal = arredondar(itens.reduce((s, i) => s + i.preco * i.quantidade, 0));
    const desconto = Math.min(arredondar(numero(descontoTexto)), subtotal);
    const total = arredondar(subtotal - desconto);
    const pago = arredondar(pagamentos.reduce((s, p) => s + p.valor, 0));

    return { subtotal, desconto, total, pago, falta: Math.max(0, arredondar(total - pago)), troco: Math.max(0, arredondar(pago - total)) };
}

/** A venda só pode ser finalizada com itens, sem falta e sem troco fora do dinheiro. */
export function podeFinalizar(itens, pagamentos, totais) {
    const temDinheiro = pagamentos.some((p) => p.forma === 'dinheiro');

    return itens.length > 0 && totais.falta === 0 && !(totais.troco > 0 && !temDinheiro);
}

function el(tag, classe = '', texto = null) {
    const e = document.createElement(tag);
    if (classe) {
        e.className = classe;
    }
    if (texto !== null) {
        e.textContent = texto;
    }

    return e;
}

export default function iniciar(raiz, { buscarJson = get, enviar = post } = {}) {
    const $ = (id) => document.getElementById(id); // modais ficam fora do elemento raiz
    const formas = JSON.parse(raiz.dataset.formas ?? '{}');
    const base = `${(raiz.dataset.urlBase ?? '').replace(/\/$/, '')}/`;
    let itens = [];
    let pagamentos = [];
    let cliente = null;
    let ultimaVenda = null;
    let ultimaBusca = '';
    let formaAtual = null;

    const busca = $('pdvBusca');
    const resultados = $('pdvResultados');
    const final = $('pdvFinal');

    function renderizar() {
        const corpo = $('pdvItens');
        corpo.replaceChildren();
        if (!itens.length) {
            const tr = el('tr');
            const td = el('td', 'px-3 py-8 text-center text-muted', 'Nenhum item. Leia o código de barras ou busque pelo nome.');
            td.colSpan = 5;
            tr.append(td);
            corpo.append(tr);
        }
        itens.forEach((item, n) => {
            const tr = el('tr', 'border-t border-border');
            tr.append(el('td', 'px-3 py-2 text-text', item.descricao));
            const tdQ = el('td', 'px-2 py-2 text-center');
            const q = el('input', 'h-10 w-16 rounded-md border border-input bg-field text-center text-body-md text-text');
            q.type = 'number';
            q.min = '1';
            q.step = '1';
            q.value = item.quantidade;
            q.setAttribute('aria-label', `Quantidade de ${item.descricao}`);
            q.addEventListener('change', () => { const v = parseInt(q.value, 10); item.quantidade = v > 0 ? v : 1; renderizar(); });
            tdQ.append(q);
            tr.append(tdQ);
            tr.append(el('td', 'px-3 py-2 text-right text-text', dinheiro(item.preco)));
            tr.append(el('td', 'px-3 py-2 text-right text-text', dinheiro(arredondar(item.preco * item.quantidade))));
            const tdR = el('td', 'px-2 py-2');
            const r = el('button', 'inline-flex size-10 items-center justify-center rounded-md text-text hover:bg-surface-subtle hover:text-danger-ink focus-visible:outline-3 focus-visible:outline-ring', '×');
            r.type = 'button';
            r.setAttribute('aria-label', `Remover ${item.descricao}`);
            r.addEventListener('click', () => { itens.splice(n, 1); renderizar(); busca.focus(); });
            tdR.append(r);
            tr.append(tdR);
            corpo.append(tr);
        });

        const t = calcularTotais(itens, pagamentos, $('pdvDesconto').value);
        $('pdvQtdItens').textContent = String(itens.reduce((s, i) => s + i.quantidade, 0));
        $('pdvSubtotal').textContent = dinheiro(t.subtotal);
        $('pdvTotal').textContent = dinheiro(t.total);
        $('pdvFalta').textContent = dinheiro(t.falta);
        $('pdvTroco').textContent = dinheiro(t.troco);

        const lista = $('pdvPagamentos');
        lista.replaceChildren();
        pagamentos.forEach((p, n) => {
            const linha = el('div', 'flex items-center justify-between gap-2 border-b border-dashed border-border py-1 text-body-md');
            linha.append(el('span', 'text-text', formas[p.forma] ?? p.forma));
            const dir = el('span', 'inline-flex items-center gap-1 text-text', dinheiro(p.valor));
            const x = el('button', 'inline-flex size-9 items-center justify-center rounded-md hover:bg-surface-subtle hover:text-danger-ink focus-visible:outline-3 focus-visible:outline-ring', '×');
            x.type = 'button';
            x.setAttribute('aria-label', `Remover pagamento em ${formas[p.forma] ?? p.forma}`);
            x.addEventListener('click', () => { pagamentos.splice(n, 1); renderizar(); });
            dir.append(x);
            linha.append(dir);
            lista.append(linha);
        });

        $('pdvFinalizar').disabled = !podeFinalizar(itens, pagamentos, t);
    }

    function adicionar(produto) {
        const existente = itens.find((i) => i.id === produto.id);
        if (existente) {
            existente.quantidade++;
        } else {
            itens.push({ id: produto.id, descricao: produto.descricao, preco: Number(produto.preco), quantidade: 1 });
        }
        resultados.hidden = true;
        resultados.replaceChildren();
        busca.value = '';
        busca.focus();
        renderizar();
    }

    function opcao(produto, ativo) {
        const b = el('button', `flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-body-md text-text hover:bg-surface-subtle ${ativo ? 'bg-surface-subtle' : ''}`);
        b.type = 'button';
        b.dataset.ativo = ativo ? '1' : '0';
        const esq = el('span');
        esq.append(document.createTextNode(produto.descricao), el('small', 'ml-1 text-muted', ` ${produto.codigo || ''} · estoque ${produto.estoque}`));
        b.append(esq, el('strong', 'font-medium', dinheiro(Number(produto.preco))));
        b.addEventListener('click', () => adicionar(produto));
        b.produto = produto;

        return b;
    }

    async function procurar(adicionarSeUnico) {
        const termo = busca.value.trim();
        if (!termo) {
            resultados.hidden = true;

            return;
        }
        ultimaBusca = termo;
        let lista = [];
        try {
            lista = await buscarJson(`${base}pdv/produtos?termo=${encodeURIComponent(termo)}`);
        } catch { /* sem resultado */ }
        if (termo !== ultimaBusca) {
            return;
        }
        if (adicionarSeUnico && lista.length === 1) {
            adicionar(lista[0]);

            return;
        }
        resultados.replaceChildren();
        if (!lista.length) {
            resultados.append(el('div', 'px-3 py-2 text-muted', 'Nenhum produto encontrado'));
        }
        lista.forEach((p, n) => resultados.append(opcao(p, n === 0)));
        resultados.hidden = false;
    }

    let espera = null;
    busca.addEventListener('input', () => { clearTimeout(espera); espera = setTimeout(() => procurar(false), 250); });
    busca.addEventListener('keydown', (e) => {
        const opcoes = [...resultados.children].filter((c) => c.produto);
        const i = opcoes.findIndex((c) => c.dataset.ativo === '1');
        if (e.key === 'Enter') {
            e.preventDefault();
            const ativa = !resultados.hidden && opcoes[i]?.produto;
            if (ativa) {
                adicionar(ativa);
            } else {
                procurar(true);
            }
        } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            const novo = e.key === 'ArrowDown' ? Math.min(opcoes.length - 1, i + 1) : Math.max(0, i - 1);
            opcoes.forEach((c, n) => { c.dataset.ativo = n === novo ? '1' : '0'; c.classList.toggle('bg-surface-subtle', n === novo); });
        } else if (e.key === 'Escape') {
            busca.value = '';
            resultados.hidden = true;
        }
    });
    $('pdvDesconto').addEventListener('input', renderizar);

    // ---- Pagamento: o modal pede o valor ----
    const modalPag = $('pdv-pagamento');
    raiz.querySelectorAll('[data-forma]').forEach((botao) => {
        botao.addEventListener('click', () => {
            formaAtual = botao.dataset.forma;
            const t = calcularTotais(itens, pagamentos, $('pdvDesconto').value);
            $('pdv-pag-forma').textContent = formas[formaAtual] ?? formaAtual;
            $('pdv-pag-valor').value = t.falta.toFixed(2).replace('.', ',');
            modalPag.showModal();
            $('pdv-pag-valor').select();
        });
    });
    $('pdv-pag-form').addEventListener('submit', (evento) => {
        evento.preventDefault();
        const valor = numero($('pdv-pag-valor').value);
        if (valor > 0) {
            pagamentos.push({ forma: formaAtual, valor: arredondar(valor) });
            renderizar();
        }
        modalPag.close();
    });

    // ---- Cliente ----
    const caixaClientes = $('pdvClientes');
    let esperaCli = null;
    $('pdvCliente').addEventListener('input', (e) => {
        cliente = null;
        const termo = e.target.value.trim();
        clearTimeout(esperaCli);
        if (termo.length < 2) {
            caixaClientes.hidden = true;

            return;
        }
        esperaCli = setTimeout(async () => {
            let lista = [];
            try { lista = await buscarJson(`${base}pdv/clientes?termo=${encodeURIComponent(termo)}`); } catch { /* ignora */ }
            caixaClientes.replaceChildren();
            for (const c of lista) {
                const b = el('button', 'flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-body-md text-text hover:bg-surface-subtle');
                b.type = 'button';
                b.append(el('span', '', c.nome), el('small', 'text-muted', c.documento || ''));
                b.addEventListener('click', () => {
                    cliente = c;
                    $('pdvCliente').value = c.nome;
                    caixaClientes.hidden = true;
                    if (c.documento && !$('pdvCpf').value) {
                        $('pdvCpf').value = c.documento;
                    }
                });
                caixaClientes.append(b);
            }
            caixaClientes.hidden = lista.length === 0;
        }, 250);
    });

    function limpar() {
        itens = [];
        pagamentos = [];
        cliente = null;
        ultimaVenda = null;
        $('pdvDesconto').value = '0,00';
        $('pdvCliente').value = '';
        $('pdvCpf').value = '';
        final.close();
        renderizar();
        busca.focus();
    }
    // Fechar o resumo (Esc ou clique fora) também encerra a venda: o carrinho não pode ser reenviado.
    final.addEventListener('close', () => { if (ultimaVenda) { limpar(); } });
    $('pdvCancelar').addEventListener('click', () => {
        if (!itens.length) {
            limpar();
        } else {
            $('pdv-cancelar').showModal();
        }
    });
    $('pdv-cancelar-ok').addEventListener('click', () => { $('pdv-cancelar').close(); limpar(); });

    // ---- Finalizar ----
    const erroFinal = $('pdvErro');
    async function finalizar() {
        if ($('pdvFinalizar').disabled) {
            return;
        }
        const t = calcularTotais(itens, pagamentos, $('pdvDesconto').value);
        $('pdvFinalizar').disabled = true;
        erroFinal.hidden = true;
        try {
            const r = await enviar(`${base}pdv/finalizar`, {
                venda: JSON.stringify({
                    itens: itens.map((i) => ({ produto: i.id, quantidade: i.quantidade })),
                    desconto: t.desconto,
                    pagamentos,
                    cliente: cliente ? cliente.id : null,
                    cpf: $('pdvCpf').value,
                }),
            });
            ultimaVenda = r;
            $('pdvFinalNumero').textContent = `#${r.venda}`;
            $('pdvFinalTotal').textContent = dinheiro(Number(r.liquido));
            $('pdvFinalTroco').textContent = r.troco > 0 ? `Troco: ${dinheiro(Number(r.troco))}` : '';
            $('pdvFinalCupom').href = r.cupom;
            $('pdvFinalNfce').textContent = '';
            const nfce = $('pdvEmitirNfce');
            if (nfce) {
                nfce.disabled = false;
                nfce.hidden = false;
            }
            final.showModal();
            $('pdvNovaVenda').focus();
        } catch (falha) {
            erroFinal.textContent = (falha instanceof ErroHttp && falha.corpo?.mensagem) || 'Erro ao finalizar a venda.';
            erroFinal.hidden = false;
            renderizar();
        }
    }
    $('pdvFinalizar').addEventListener('click', finalizar);
    $('pdvNovaVenda').addEventListener('click', limpar);

    $('pdvEmitirNfce')?.addEventListener('click', async (evento) => {
        const botao = evento.currentTarget;
        const msg = $('pdvFinalNfce');
        botao.disabled = true;
        msg.className = 'text-caption text-muted';
        msg.textContent = 'Transmitindo para a SEFAZ...';
        try {
            const r = await enviar(ultimaVenda.nfce, {});
            if (r.success || r.result) {
                msg.className = 'text-caption text-success-ink';
                msg.textContent = r.message || 'NFC-e autorizada';
                if (r.urlDanfe) {
                    const a = el('a', 'ml-1 underline', 'Imprimir DANFCE');
                    a.href = r.urlDanfe;
                    a.target = '_blank';
                    a.rel = 'noopener';
                    msg.append(a);
                }
                botao.hidden = true;
            } else {
                msg.className = 'text-caption text-danger-ink';
                msg.textContent = r.message || 'Falha ao emitir';
                botao.disabled = false;
            }
        } catch {
            msg.className = 'text-caption text-danger-ink';
            msg.textContent = 'Erro de comunicação ao emitir a NFC-e. A venda está registrada; tente pela tela da venda.';
            botao.disabled = false;
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'F2') {
            e.preventDefault();
            busca.focus();
            busca.select();
        }
        if (e.key === 'F4') {
            e.preventDefault();
            finalizar();
        }
        if (e.key === 'Enter' && final.open && document.activeElement?.id !== 'pdvEmitirNfce') {
            e.preventDefault();
            limpar();
        }
    }, true); // captura: roda antes dos atalhos globais, que respeitam o preventDefault
    renderizar();
}
