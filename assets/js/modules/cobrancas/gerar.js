// Modal "Gerar cobrança" da OS e da venda (views/cobrancas/partes/modal-gerar.php).
//
// Busca o resumo em cobrancas/resumo/<tipo>/<id> (itens, desconto, total e
// impostos estimados), deixa escolher o que cobrar (tudo junto, só serviços,
// só produtos ou item a item, em uma cobrança ou uma por item), o gateway e a
// forma de pagamento, e envia por POST a cobrancas/adicionar. Todo texto do
// servidor entra por textContent, nunca como HTML.

import { ErroHttp, get, post } from '../../lib/http.js';
import { lerJson } from '../../lib/dados.js';

export const MODOS = {
    tudo: ['Tudo junto', 'Serviços e produtos numa cobrança só'],
    servicos: ['Só os serviços', 'Uma cobrança só com os serviços'],
    produtos: ['Só os produtos', 'Uma cobrança só com os produtos'],
    separado: ['Cada item separado', 'Uma cobrança para cada serviço ou produto'],
};

const brl = (valor) => `R$ ${Number(valor || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

export const arredondar = (valor) => Math.round(valor * 100) / 100;

/** Itens ainda não cobrados, opcionalmente de um tipo (servico | produto). */
export function livres(resumo, tipo = null) {
    return (resumo.itens ?? []).filter((item) => !item.cobrado && (!tipo || item.tipo === tipo));
}

/** Modos que fazem sentido para os itens que faltam cobrar. */
export function modosDisponiveis(resumo) {
    const modos = ['tudo'];

    if (livres(resumo, 'servico').length && livres(resumo, 'produto').length) {
        modos.push('servicos', 'produtos');
    }
    if (livres(resumo).length > 1) {
        modos.push('separado');
    }

    return modos;
}

/** Tipos de item que vêm marcados em cada modo. */
export function marcaDoModo(modo, tipo) {
    return modo === 'tudo' || modo === 'separado' || (modo === 'servicos' && tipo === 'servico') || (modo === 'produtos' && tipo === 'produto');
}

/**
 * Total do que está marcado: o desconto do documento é rateado
 * proporcionalmente ao valor dos itens escolhidos (igual ao servidor).
 *
 * @param {{subtotal_produtos?: number, subtotal_servicos?: number, outros?: number, desconto?: number}} resumo
 * @param {{nome: string, valor: number}[]} marcados
 */
export function totalDosMarcados(resumo, marcados) {
    const bruto = (resumo.subtotal_produtos ?? 0) + (resumo.subtotal_servicos ?? 0) + (resumo.outros ?? 0);
    const fracaoDesconto = bruto > 0 ? (resumo.desconto ?? 0) / bruto : 0;
    const soma = marcados.reduce((total, item) => total + item.valor, 0);
    const desconto = arredondar(soma * fracaoDesconto);

    return {
        soma,
        desconto,
        total: arredondar(soma - desconto),
        lotes: marcados.map((item) => ({ nome: item.nome, valor: item.valor * (1 - fracaoDesconto) })),
    };
}

/** Rótulo do botão de envio. */
export function rotuloDoEnvio(total, quantidade) {
    if (quantidade > 1) {
        return `Gerar ${quantidade} cobranças (total ${brl(total)})`;
    }

    return total > 0 ? `Gerar cobrança de ${brl(total)}` : 'Gerar cobrança';
}

/** Mensagem de erro do envio, vinda do servidor quando houver. */
export function mensagemDoErro(erro) {
    if (erro instanceof ErroHttp) {
        const texto = erro.corpo?.message ?? erro.message;

        return typeof texto === 'string' && texto.trim() !== '' ? texto.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim() : `Erro ao criar a cobrança (HTTP ${erro.status}).`;
    }

    return 'Erro ao criar a cobrança.';
}

function criar(doc, tag, classe = '', texto = null) {
    const elemento = doc.createElement(tag);
    if (classe) {
        elemento.className = classe;
    }
    if (texto !== null) {
        elemento.textContent = texto;
    }

    return elemento;
}

const CLASSE_OPCAO = 'flex min-w-36 flex-1 cursor-pointer flex-col gap-0.5 rounded-lg border border-input bg-field px-3 py-2 text-label-md text-text has-checked:border-primary has-checked:bg-primary-tint has-focus-visible:outline-3 has-focus-visible:outline-ring';

/** Opção de escolha única (radio nativo dentro de um label). */
function opcao(doc, grupo, valor, titulo, descricao = null) {
    const rotulo = criar(doc, 'label', CLASSE_OPCAO);
    const radio = criar(doc, 'input', 'sr-only');
    radio.type = 'radio';
    radio.name = grupo;
    radio.value = valor;
    rotulo.append(radio, criar(doc, 'span', '', titulo));
    if (descricao) {
        rotulo.append(criar(doc, 'small', 'text-caption font-normal text-muted', descricao));
    }

    return rotulo;
}

export default function iniciar(raiz) {
    const doc = raiz.ownerDocument ?? document;
    const dialogo = raiz.querySelector('dialog');
    if (!dialogo) {
        return;
    }

    const gateways = lerJson('gerar-cobranca-gateways', {}, doc) ?? {};
    const alvoResumo = dialogo.querySelector('[data-gerar-resumo]');
    const alvoGateways = dialogo.querySelector('[data-gerar-gateways]');
    const alvoFormas = dialogo.querySelector('[data-gerar-formas]');
    const alvoAviso = dialogo.querySelector('[data-gerar-aviso]');
    const alvoErro = dialogo.querySelector('[data-gerar-erro]');
    const botao = dialogo.querySelector('[data-gerar-enviar]');
    const rotuloOriginal = botao?.textContent.trim() ?? 'Gerar cobrança';

    let resumo = null;
    let modo = 'tudo';
    let gateway = '';
    let forma = '';
    let total = 0;
    let quantidade = 1;

    const marcados = () => [...alvoResumo.querySelectorAll('input[name="itens[]"]:checked')]
        .map((campo) => ({ nome: campo.dataset.nome ?? '', valor: Number(campo.dataset.valor) || 0 }));

    function atualizarBotao() {
        const pronto = gateway !== '' && forma !== '' && marcados().length > 0;
        botao.disabled = !pronto;
        const texto = botao.querySelector('span') ?? botao;
        texto.textContent = resumo ? rotuloDoEnvio(total, quantidade) : rotuloOriginal;
    }

    function mostrarErro(mensagem) {
        alvoErro.textContent = mensagem ?? '';
        alvoErro.hidden = !mensagem;
    }

    function desenharTotais() {
        const alvo = alvoResumo.querySelector('[data-gerar-totais]');
        if (!alvo || !resumo) {
            return;
        }

        const calculo = totalDosMarcados(resumo, marcados());
        const separado = modo === 'separado';
        total = calculo.total;
        quantidade = separado ? calculo.lotes.length : 1;
        alvo.replaceChildren();

        if (calculo.desconto > 0) {
            alvo.append(criar(doc, 'p', 'text-right text-caption text-muted', `Desconto: - ${brl(calculo.desconto)}`));
        }
        alvo.append(criar(doc, 'p', 'text-right font-display text-heading-lg text-text', `Total: ${brl(total)}`));

        if (separado && calculo.lotes.length > 1) {
            alvo.append(criar(doc, 'p', 'text-right text-caption text-muted',
                `${calculo.lotes.length} cobranças separadas: ${calculo.lotes.map((lote) => `${lote.nome} ${brl(lote.valor)}`).join(' · ')}`));
        }

        const impostos = resumo.impostos ?? {};
        if ((impostos.itens ?? []).length && total > 0) {
            const caixa = criar(doc, 'div', 'mt-2 rounded-lg border border-dashed border-border p-3 text-caption text-muted');
            caixa.append(criar(doc, 'strong', 'font-semibold text-text', 'Impostos estimados (informativo)'));
            let das = 0;
            for (const item of impostos.itens) {
                const valor = Math.round(total * item.percentual) / 100;
                if (String(item.rotulo).startsWith('DAS')) {
                    das += valor;
                }
                caixa.append(criar(doc, 'p', '', `${item.rotulo} (${item.percentual}%): ${brl(valor)} - ${item.nota}`));
            }
            caixa.append(criar(doc, 'p', 'font-semibold text-text', `Líquido estimado: ${brl(total - das)}`));
            if (impostos.aviso) {
                caixa.append(criar(doc, 'p', '', impostos.aviso));
            }
            alvo.append(caixa);
        }

        const credito = impostos.credito_cliente;
        if (credito && total > 0) {
            let texto = `Crédito para o cliente empresa: ${credito.texto}`;
            if (credito.percentual !== null && credito.percentual !== undefined) {
                texto += ` Valor estimado: ${brl(total * Number(credito.percentual) / 100)} (${Number(credito.percentual)}%).`;
            }
            alvo.append(criar(doc, 'p', 'mt-2 text-caption text-muted', texto));
        }

        atualizarBotao();
    }

    function escolherModo(novo) {
        modo = novo;
        alvoResumo.querySelectorAll('input[name="modo"]').forEach((radio) => {
            radio.checked = radio.value === novo;
        });
        alvoResumo.querySelectorAll('input[name="itens[]"]:not(:disabled)').forEach((campo) => {
            campo.checked = marcaDoModo(novo, campo.dataset.tipo);
        });
        desenharTotais();
    }

    function desenharResumo(dados) {
        resumo = dados;
        alvoResumo.replaceChildren();
        alvoResumo.append(criar(doc, 'p', 'text-body-md text-text', `${dados.cliente ?? ''} · ${dados.referencia ?? ''}`));

        if (dados.tudo_cobrado) {
            alvoResumo.append(criar(doc, 'p', 'mt-2 text-caption text-muted', `Tudo desta ${dados.referencia ?? 'cobrança'} já foi cobrado.`));
            total = 0;
            quantidade = 1;
            atualizarBotao();
            return;
        }

        const modos = criar(doc, 'div', 'my-3 flex flex-wrap gap-2', null);
        modos.setAttribute('role', 'radiogroup');
        modos.setAttribute('aria-label', 'O que cobrar');
        for (const chave of modosDisponiveis(dados)) {
            modos.append(opcao(doc, 'modo', chave, MODOS[chave][0], MODOS[chave][1]));
        }
        alvoResumo.append(modos);

        const tabela = criar(doc, 'table', 'w-full text-caption');
        for (const [tipo, titulo] of [['servico', 'Serviços'], ['produto', 'Produtos']]) {
            const itens = (dados.itens ?? []).filter((item) => item.tipo === tipo);
            if (!itens.length) {
                continue;
            }

            const cabeca = criar(doc, 'tr');
            const celula = criar(doc, 'th', 'pt-2 text-left text-caption font-semibold text-muted uppercase', titulo);
            celula.colSpan = 3;
            cabeca.append(celula);
            tabela.append(cabeca);

            for (const item of itens) {
                const linha = criar(doc, 'tr', item.cobrado ? 'opacity-50' : '');
                const rotulo = criar(doc, 'label', 'flex cursor-pointer items-center gap-2 py-0.5 text-text');
                const campo = criar(doc, 'input', 'size-4 accent-[var(--color-primary)]');
                campo.type = 'checkbox';
                campo.name = 'itens[]';
                campo.value = item.chave;
                campo.dataset.tipo = item.tipo;
                campo.dataset.valor = String(Number(item.subtotal) || 0);
                campo.dataset.nome = item.descricao ?? '';
                campo.disabled = Boolean(item.cobrado);
                rotulo.append(campo, criar(doc, 'span', '', `${item.descricao ?? ''}${item.cobrado ? ' (já cobrado)' : ''}`));

                const nome = criar(doc, 'td');
                nome.append(rotulo);
                linha.append(nome,
                    criar(doc, 'td', 'text-right whitespace-nowrap text-muted', `${item.qtd} x ${brl(item.unitario)}`),
                    criar(doc, 'td', 'pl-3 text-right whitespace-nowrap text-text', brl(item.subtotal)));
                tabela.append(linha);
            }
        }
        alvoResumo.append(tabela, criar(doc, 'div', 'mt-3'));
        alvoResumo.lastElementChild.dataset.gerarTotais = '';
        escolherModo('tudo');
    }

    function desenharFormas() {
        alvoFormas.replaceChildren();
        const dados = gateways[gateway] ?? {};
        alvoAviso.textContent = dados.aviso ?? '';
        alvoAviso.hidden = !dados.aviso;

        for (const item of dados.formas ?? []) {
            alvoFormas.append(opcao(doc, 'forma', item.value, item.name));
        }
        if ((dados.formas ?? []).length === 1) {
            forma = dados.formas[0].value;
            alvoFormas.querySelector('input').checked = true;
        }
    }

    function desenharGateways() {
        alvoGateways.replaceChildren();
        const chaves = Object.keys(gateways);
        if (!chaves.length) {
            alvoGateways.append(criar(doc, 'p', 'text-caption text-muted', 'Nenhum gateway de pagamento configurado.'));
            return;
        }
        for (const chave of chaves) {
            alvoGateways.append(opcao(doc, 'gateway', chave, gateways[chave].name));
        }
        if (chaves.length === 1) {
            gateway = chaves[0];
            alvoGateways.querySelector('input').checked = true;
            desenharFormas();
        }
    }

    async function abrir() {
        mostrarErro('');
        gateway = '';
        forma = '';
        desenharGateways();
        atualizarBotao();
        alvoResumo.replaceChildren(criar(doc, 'p', 'text-caption text-muted', 'Carregando…'));

        try {
            desenharResumo(await get(raiz.dataset.urlResumo));
        } catch (erro) {
            resumo = null;
            alvoResumo.replaceChildren(criar(doc, 'p', 'text-caption text-danger-ink', mensagemDoErro(erro)));
            atualizarBotao();
        }
        atualizarBotao();
    }

    doc.addEventListener('click', (evento) => {
        if (evento.target.closest?.('[data-modal-abrir="gerar-cobranca"]')) {
            abrir();
        }
    });

    dialogo.addEventListener('change', (evento) => {
        const campo = evento.target;

        if (campo.name === 'modo') {
            escolherModo(campo.value);
        } else if (campo.name === 'gateway') {
            gateway = campo.value;
            forma = '';
            desenharFormas();
            atualizarBotao();
        } else if (campo.name === 'forma') {
            forma = campo.value;
            atualizarBotao();
        } else if (campo.name === 'itens[]') {
            // Marcar ou desmarcar um item à mão mantém o agrupamento escolhido.
            desenharTotais();
        }
    });

    botao?.addEventListener('click', async () => {
        if (botao.disabled) {
            return;
        }

        const dados = new FormData();
        dados.set('id', raiz.dataset.id);
        dados.set('tipo', raiz.dataset.tipo);
        dados.set('gateway_de_pagamento', gateway);
        dados.set('forma_pagamento', forma);
        dados.set('agrupar', modo === 'separado' ? 'separado' : 'junto');
        alvoResumo.querySelectorAll('input[name="itens[]"]:checked').forEach((campo) => dados.append('itens[]', campo.value));

        mostrarErro('');
        botao.disabled = true;
        botao.setAttribute('aria-busy', 'true');

        try {
            const resposta = await post(raiz.dataset.urlAdicionar, dados);
            const varias = Number(resposta?.total_cobrancas) > 1;
            globalThis.location.href = varias || !resposta?.idCobranca
                ? raiz.dataset.urlLista
                : `${raiz.dataset.urlDetalhe}/${encodeURIComponent(resposta.idCobranca)}`;
        } catch (erro) {
            mostrarErro(mensagemDoErro(erro));
            botao.removeAttribute('aria-busy');
            atualizarBotao();
        }
    });

    // Abertura direta vinda da fila "A cobrar" (?cobrar=1 na OS ou na venda).
    if (/[?&]cobrar=1(&|$)/.test(globalThis.location?.search ?? '') && typeof dialogo.showModal === 'function') {
        dialogo.showModal();
        abrir();
    }
}
