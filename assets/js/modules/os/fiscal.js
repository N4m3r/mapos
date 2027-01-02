// Notas fiscais da OS (do fork): emissão de NFS-e (serviços) e NF-e (produtos) em
// três passos (revisão, dados, resultado) e boleto/PIX de cada nota autorizada.
//
// Endpoints (controller Nfe e Cobrancas, inalterados):
//   GET  nfe/previewOs/<os>/<nfse|nfe>        {success, cliente, itens, produtos, total, avisos, defaults, ambiente}
//   POST nfe/emitirNfse/<os>                  {success, message, urlXml?, urlDanfe}
//   POST nfe/emitirNfeOs/<os>                 idem, para NF-e
//   POST cobrancas/gerarPorNota               {nota_id, parcelas, vencimento, intervalo_*, por_item}
//   POST cobrancas/verificarPagamento         {idCobranca} → {status, label}
//   POST cobrancas/simularPagamentoCora       {idCobranca}
//
// Os gatilhos são [data-modal-abrir="emitir-nota"] com data-valor-os e
// data-valor-tipo (o modal e o módulo vivem em views/os/partes/modais-fiscal.php),
// e [data-os-boleto] / [data-os-boleto-verificar] / [data-os-boleto-simular] /
// [data-os-pix-copiar] na aba de notas.

import { ErroHttp, get, post } from '../../lib/http.js';

export const dinheiroBr = (valor) => 'R$ ' + (parseFloat(valor) || 0).toFixed(2).replace('.', ',');

/** Mensagem do corpo JSON do servidor ({message}) ou o texto padrão. */
export function mensagemDe(corpo, padrao) {
    const texto = corpo && typeof corpo === 'object' ? corpo.message : null;

    return typeof texto === 'string' && texto.trim() !== '' ? texto : padrao;
}

/** Valor de cada parcela (centavos arredondados para baixo), como o resumo do modal. */
export function valorDaParcela(valor, parcelas) {
    return Math.floor((parseFloat(valor) || 0) * 100 / Math.max(1, parcelas)) / 100;
}

/** Mesma divisão de cobranca_plano() (PHP), para mostrar antes de transmitir. */
export function planoDeCobranca(valor, parcelas) {
    const cents = Math.round((parseFloat(valor) || 0) * 100);

    return Array.from({ length: parcelas }, (_, i) => ({ cents: Math.floor(cents / parcelas) + (i < cents % parcelas ? 1 : 0), dias: 30 * (i + 1) }));
}

/** Valor desta nota: inteira, os 50% de agora ou o saldo da 1ª metade (`anterior`). */
export function valorDaNota(cheio, metade, anterior) {
    const cents = Math.round((parseFloat(cheio) || 0) * 100);
    if (anterior !== null && anterior !== undefined) {
        return (cents - Math.round(anterior * 100)) / 100;
    }

    return (metade ? cents - Math.floor(cents / 2) : cents) / 100;
}

function celula(texto, classe = '') {
    const td = document.createElement('td');
    td.className = `px-2 py-1 ${classe}`.trim();
    td.textContent = texto;

    return td;
}

function iniciarEmissao(raiz, doc) {
    const modal = doc.getElementById('emitir-nota');
    if (!modal) {
        return;
    }

    const q = (nome) => modal.querySelector(`[data-nota="${nome}"]`);
    const passos = [q('passo-1'), q('passo-2'), q('passo-3')];
    const estado = { os: '', tipo: 'nfse', emitida: false, dados: { itens: [], produtos: [], total: 0, totalProdutos: 0 } };
    const botoes = { voltar: q('voltar'), avancar: q('avancar'), transmitir: q('transmitir') };

    const mostrarPasso = (n) => {
        passos.forEach((passo, i) => { passo.hidden = i !== n - 1; });
        botoes.voltar.hidden = n !== 2;
        botoes.avancar.hidden = n !== 1;
        botoes.transmitir.hidden = n !== 2;
        q('titulo-passo').textContent = ['Revisão', 'Dados da emissão', 'Resultado'][n - 1];
    };

    const aviso = (alvo, texto, erro = false) => {
        alvo.textContent = texto;
        alvo.hidden = texto === '';
        alvo.className = `rounded-md border p-3 text-caption ${erro ? 'border-danger-ink text-danger-ink' : 'border-border text-text'}`;
    };

    const desenharItens = () => {
        const incluir = estado.tipo === 'nfse' && q('escopo-tudo')?.checked;
        const corpo = q('itens');
        corpo.replaceChildren();
        const linhas = [...estado.dados.itens, ...(incluir ? estado.dados.produtos : [])];
        for (const item of linhas) {
            const tr = document.createElement('tr');
            tr.append(celula(item.descricao), celula(item.quantidade, 'text-right'), celula(dinheiroBr(item.preco), 'text-right'), celula(dinheiroBr(item.subtotal), 'text-right'));
            corpo.append(tr);
        }
        if (linhas.length === 0) {
            const tr = document.createElement('tr');
            const td = celula('Sem itens.');
            td.colSpan = 4;
            tr.append(td);
            corpo.append(tr);
        }
        estado.valor = parseFloat(estado.dados.total) + (incluir ? parseFloat(estado.dados.totalProdutos) : 0);
        desenharPlano();
    };

    const desenharPlano = () => {
        const anterior = estado.dados.anterior ?? null;
        const segunda = anterior !== null;
        const metade = !segunda && q('metade').checked;
        const valor = valorDaNota(estado.valor, metade, anterior);
        q('metade').closest('label').hidden = segunda;
        q('parte').hidden = !segunda && !metade;
        q('parte').textContent = segunda
            ? `2ª nota de 50%: saldo de ${dinheiroBr(valor)} (total ${dinheiroBr(estado.valor)}).`
            : `1ª nota de 50%: ${dinheiroBr(valor)} (total ${dinheiroBr(estado.valor)}).`;
        q('aviso-metade').hidden = estado.tipo !== 'nfe' || (!segunda && !metade);
        q('total').textContent = dinheiroBr(valor);
        q('prazo-campos').hidden = !q('prazo').checked;
        q('plano').textContent = planoDeCobranca(valor, parseInt(q('parcelas').value, 10) || 1)
            .map((p) => `${segunda ? `${p.dias + 30} dias após a 1ª nota` : `${p.dias} dias`}: ${dinheiroBr(p.cents / 100)} (boleto)`)
            .join(' · ');
    };

    // Resposta atrasada de um tipo já trocado não pode sobrescrever a tela.
    let pedido = 0;

    const carregar = async (tipo) => {
        const este = ++pedido;
        estado.tipo = tipo;
        q(`tipo-${tipo}`).checked = true;
        q('confirmacao').textContent = `Você vai emitir uma ${tipo === 'nfe' ? 'NF-e (produtos)' : 'NFS-e (serviços)'}. Confira antes de transmitir.`;
        modal.querySelectorAll('[data-so]').forEach((el) => { el.hidden = el.dataset.so !== estado.tipo; });
        q('titulo-tipo').textContent = estado.tipo === 'nfe' ? 'NF-e (produtos)' : 'NFS-e (serviços)';
        q('cliente-linha').hidden = true;
        q('avisos').replaceChildren();
        q('acoes').hidden = true;
        q('retorno').hidden = true;
        aviso(q('carregando'), 'Carregando dados da OS…');
        botoes.avancar.disabled = true;
        mostrarPasso(1);

        try {
            const dados = await get(`${modal.dataset.urlPreview}/${encodeURIComponent(estado.os)}/${estado.tipo}`);
            if (este !== pedido) {
                return;
            }
            if (!dados.success) {
                aviso(q('carregando'), dados.message ?? 'Não foi possível carregar a OS.', true);

                return;
            }
            q('carregando').hidden = true;
            q('cliente').textContent = `${dados.cliente.nome} (${dados.cliente.documento})`;
            q('cliente-linha').hidden = false;
            estado.dados = { itens: dados.itens ?? [], produtos: dados.produtos ?? [], total: dados.total ?? 0, totalProdutos: dados.totalProdutos ?? 0, anterior: dados.anterior ?? null };
            if (estado.tipo === 'nfse') {
                q('escopo-servicos').checked = true;
                q('escopo').hidden = estado.dados.produtos.length === 0;
                q('produtos-total').textContent = dinheiroBr(estado.dados.totalProdutos);
                const d = dados.defaults ?? {};
                q('ctribnac').value = d.ctribnac ?? '';
                q('ctribmun').value = d.ctribmun ?? '';
                q('aliquota').value = d.aliquota_iss ?? '';
                q('tpret').value = d.tp_ret_issqn ?? 1;
                q('desc').value = d.desc_servico ?? '';
            }
            const avisos = [...(dados.avisos ?? [])];
            if (dados.ambiente === 2) {
                avisos.unshift('Ambiente de HOMOLOGAÇÃO — sem valor fiscal.');
            }
            for (const texto of avisos) {
                const p = document.createElement('p');
                p.className = 'rounded-md border border-border p-2 text-caption text-warning-ink';
                p.textContent = texto;
                q('avisos').append(p);
            }
            desenharItens();
            botoes.avancar.disabled = false;
        } catch {
            if (este === pedido) {
                aviso(q('carregando'), 'Falha ao carregar os dados da OS.', true);
            }
        }
    };

    const abrir = (gatilho) => {
        estado.os = gatilho.getAttribute('data-valor-os') ?? '';
        estado.emitida = false;
        q('prazo').checked = false;
        q('metade').checked = false;
        q('parcelas').value = '1';
        carregar(gatilho.getAttribute('data-valor-tipo') === 'nfe' ? 'nfe' : 'nfse');
    };

    doc.addEventListener('click', (evento) => {
        const gatilho = evento.target.closest?.('[data-modal-abrir="emitir-nota"]');
        if (gatilho) {
            abrir(gatilho);
        }
    });

    q('tipo-nfse').addEventListener('change', () => carregar('nfse'));
    q('tipo-nfe').addEventListener('change', () => carregar('nfe'));
    q('escopo-servicos')?.addEventListener('change', desenharItens);
    q('escopo-tudo')?.addEventListener('change', desenharItens);
    ['prazo', 'parcelas'].forEach((nome) => q(nome).addEventListener('change', desenharPlano));
    // 50% agora costuma ser cobrado em 30 dias: liga o prazo junto (dá para desmarcar).
    q('metade').addEventListener('change', () => {
        q('prazo').checked = q('metade').checked || q('prazo').checked;
        desenharPlano();
    });
    botoes.avancar.addEventListener('click', () => mostrarPasso(2));
    botoes.voltar.addEventListener('click', () => mostrarPasso(1));
    q('previa').addEventListener('click', () => {
        window.open(`${modal.dataset.urlModelo}/${encodeURIComponent(estado.os)}/${estado.tipo}${q('metade').checked ? '?metade=1' : ''}`, '_blank', 'noopener');
    });

    botoes.transmitir.addEventListener('click', async () => {
        botoes.transmitir.disabled = true;
        mostrarPasso(3);
        aviso(q('retorno'), 'Transmitindo, aguarde…');
        const dados = new URLSearchParams();
        let url = `${modal.dataset.urlNfse}/${encodeURIComponent(estado.os)}`;
        if (estado.tipo === 'nfse') {
            dados.set('ctribnac', q('ctribnac').value);
            dados.set('ctribmun', q('ctribmun').value);
            dados.set('aliquota_iss', q('aliquota').value);
            dados.set('tp_ret_issqn', q('tpret').value);
            dados.set('desc_servico', q('desc').value);
            dados.set('info_complementar', q('infocpl').value);
            dados.set('incluir_produtos', q('escopo-tudo').checked ? '1' : '0');
        } else {
            url = `${modal.dataset.urlNfe}/${encodeURIComponent(estado.os)}`;
            dados.set('info_complementar', q('infocpl-nfe').value);
        }

        dados.set('metade', q('metade').checked ? '1' : '0');
        if (q('prazo').checked) {
            dados.set('cobrar_prazo', '1');
            dados.set('parcelas', q('parcelas').value);
        }

        try {
            const resposta = await post(url, dados);
            if (resposta.success) {
                estado.emitida = true;
                aviso(q('retorno'), mensagemDe(resposta, 'Nota transmitida.'));
                q('xml').hidden = !resposta.urlXml;
                if (resposta.urlXml) {
                    q('xml').href = resposta.urlXml;
                }
                q('danfe').href = resposta.urlDanfe ?? '#';
                q('acoes').hidden = false;
            } else {
                aviso(q('retorno'), mensagemDe(resposta, 'A nota não foi autorizada.'), true);
                botoes.transmitir.disabled = false;
                botoes.voltar.hidden = false;
                botoes.transmitir.hidden = false;
            }
        } catch (falha) {
            aviso(q('retorno'), falha instanceof ErroHttp ? mensagemDe(falha.corpo, falha.message) : 'Falha de comunicação com o servidor.', true);
            botoes.transmitir.disabled = false;
            botoes.voltar.hidden = false;
            botoes.transmitir.hidden = false;
        }
    });

    modal.addEventListener('close', () => {
        if (estado.emitida) {
            window.location.reload();
        }
    });
}

function iniciarBoleto(raiz, doc) {
    const modal = doc.getElementById('gerar-boleto');
    const q = (nome) => modal?.querySelector(`[data-boleto="${nome}"]`);
    const estado = { nota: '', bruto: 0, liquido: 0 };
    const mensagem = (texto, erro = true) => {
        const alvo = q('retorno');
        if (alvo) {
            alvo.textContent = texto;
            alvo.hidden = texto === '';
            alvo.className = `rounded-md border p-3 text-caption ${erro ? 'border-danger-ink text-danger-ink' : 'border-border text-text'}`;
        }
    };

    const resumo = () => {
        const porItem = q('modo-item').checked;
        q('parcelas-linha').hidden = porItem;
        const parcelas = parseInt(q('parcelas').value, 10) || 1;
        q('intervalo-linha').hidden = porItem || parcelas <= 1;
        q('dias-linha').hidden = q('intervalo-tipo').value !== 'dias';
        let texto;
        if (porItem) {
            texto = `Um boleto para cada item da nota, somando ${dinheiroBr(estado.liquido)}.`;
        } else if (parcelas <= 1) {
            texto = `Boleto único de ${dinheiroBr(estado.liquido)}.`;
        } else {
            texto = `${parcelas} boletos de aprox. ${dinheiroBr(valorDaParcela(estado.liquido, parcelas))}.`;
        }
        q('resumo').textContent = texto;
    };

    doc.addEventListener('click', async (evento) => {
        const alvo = evento.target;
        const abrir = alvo.closest?.('[data-modal-abrir="gerar-boleto"]');
        if (abrir && modal) {
            const iss = parseFloat(abrir.getAttribute('data-valor-iss')) || 0;
            estado.nota = abrir.getAttribute('data-valor-nota') ?? '';
            estado.bruto = parseFloat(abrir.getAttribute('data-valor-bruto')) || 0;
            const liquido = parseFloat(abrir.getAttribute('data-valor-liquido'));
            estado.liquido = Number.isNaN(liquido) ? Math.round((estado.bruto - iss) * 100) / 100 : liquido;
            q('nota').value = estado.nota;
            q('valor').textContent = dinheiroBr(estado.bruto);
            q('iss-linha').hidden = iss <= 0;
            q('iss').textContent = `− ${dinheiroBr(iss)}`;
            q('liquido').textContent = dinheiroBr(estado.liquido);
            q('parcelas').value = '1';
            q('modo-unico').checked = true;
            q('vencimento').value = '';
            q('intervalo-tipo').value = 'mensal';
            q('intervalo-dias').value = '30';
            q('gerar').disabled = false;
            mensagem('');
            resumo();

            return;
        }

        const copiar = alvo.closest?.('[data-os-pix-copiar]');
        if (copiar) {
            evento.preventDefault();
            const pix = copiar.getAttribute('data-pix') ?? '';
            try {
                await navigator.clipboard.writeText(pix);
                copiar.setAttribute('aria-label', 'Código PIX copiado');
                copiar.textContent = 'Copiado';
            } catch {
                window.prompt('Copie o código PIX:', pix);
            }

            return;
        }

        const saldo = alvo.closest?.('[data-os-boleto-saldo]');
        if (saldo) {
            evento.preventDefault();
            if (!window.confirm('Gerar o boleto da próxima parcela, com vencimento em 30 dias?')) {
                return;
            }
            saldo.disabled = true;
            try {
                const resposta = await post(saldo.getAttribute('data-url'), { nota_id: saldo.getAttribute('data-nota-id'), saldo: 1 });
                if (resposta?.message && !resposta.charge_id && !resposta.idCobranca) {
                    throw new Error(resposta.message);
                }
                window.location.reload();
            } catch (falha) {
                window.alert(falha instanceof ErroHttp ? mensagemDe(falha.corpo, falha.message) : falha.message);
                saldo.disabled = false;
            }

            return;
        }

        const verificar = alvo.closest?.('[data-os-boleto-verificar], [data-os-boleto-simular]');
        if (verificar) {
            evento.preventDefault();
            const simular = verificar.hasAttribute('data-os-boleto-simular');
            if (simular && !window.confirm('Marcar o boleto como pago no ambiente de teste da Cora (homologação)?')) {
                return;
            }
            verificar.disabled = true;
            try {
                const resposta = await post(verificar.getAttribute('data-url'), { idCobranca: verificar.getAttribute('data-id') });
                const rotulo = doc.querySelector(`[data-os-boleto-status="${verificar.getAttribute('data-id')}"]`);
                if (rotulo && !simular) {
                    rotulo.textContent = resposta.label || resposta.status;
                }
                if (['PAID', 'RECEIVED', 'CONFIRMED'].includes(resposta.status) || simular) {
                    window.location.reload();

                    return;
                }
            } catch (falha) {
                window.alert(falha instanceof ErroHttp ? mensagemDe(falha.corpo, falha.message) : 'Falha de comunicação.');
            }
            verificar.disabled = false;
        }
    });

    if (!modal) {
        return;
    }

    ['parcelas', 'modo-unico', 'modo-item', 'intervalo-tipo', 'intervalo-dias'].forEach((nome) => {
        q(nome).addEventListener('change', resumo);
        q(nome).addEventListener('input', resumo);
    });

    q('gerar').addEventListener('click', async () => {
        q('gerar').disabled = true;
        mensagem('Gerando…', false);
        try {
            const resposta = await post(modal.dataset.urlGerar, {
                nota_id: estado.nota,
                parcelas: q('parcelas').value,
                vencimento: q('vencimento').value,
                intervalo_tipo: q('intervalo-tipo').value,
                intervalo_dias: q('intervalo-dias').value,
                por_item: q('modo-item').checked ? 1 : 0,
            });
            if (resposta?.message && !resposta.charge_id && !resposta.idCobranca) {
                mensagem(resposta.message);
                q('gerar').disabled = false;

                return;
            }
            window.location.reload();
        } catch (falha) {
            mensagem(falha instanceof ErroHttp ? mensagemDe(falha.corpo, falha.message) : 'Erro ao gerar o boleto. Confira a aba de notas antes de tentar de novo: ele pode ter sido criado.');
            q('gerar').disabled = false;
        }
    });
}

export default function iniciar(raiz, doc = document) {
    iniciarEmissao(raiz, doc);
    iniciarBoleto(raiz, doc);
}
