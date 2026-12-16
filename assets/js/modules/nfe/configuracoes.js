// Configurações fiscais (views/nfe/configuracoes.php): perfil da empresa
// aplica o preset nos campos, prévia da reforma tributária, regime normal e
// certificado digital (salvar e testar por AJAX). Todo texto do servidor
// entra por textContent.

import { ErroHttp, get, post } from '../../lib/http.js';

const CLASSES = {
    erro: 'rounded-md bg-danger-soft p-3 text-body-md text-danger-ink',
    sucesso: 'rounded-md bg-success-soft p-3 text-body-md text-success-ink',
    info: 'rounded-md bg-info-soft p-3 text-body-md text-info-ink',
};

/** "0,9" ou "0.9" em número; vazio e lixo viram 0. */
export function numero(valor) {
    return parseFloat(String(valor ?? '').replace(',', '.')) || 0;
}

export function formatar(valor) {
    return valor.toFixed(2).replace('.', ',');
}

/** Texto da prévia: o que a CBS e o IBS custam numa venda de R$ 100,00. */
export function textoPrevia(cbs, ibsUf, ibsMun) {
    return `Numa venda de R$ 100,00: CBS R$ ${formatar(numero(cbs))} · IBS R$ ${formatar(numero(ibsUf) + numero(ibsMun))}`;
}

/** Mensagem para uma falha HTTP ao salvar o certificado. */
export function mensagemDeFalha(status, corpo = '') {
    let mensagem = `Falha de comunicação (HTTP ${status}).`;
    if (status === 404) {
        mensagem += ' O endpoint "salvarCertificado" não existe no servidor: falta publicar o arquivo Nfe.php e limpar o cache do PHP (OPcache).';
    } else if (status === 413) {
        mensagem += ' O arquivo é grande demais para o limite de upload do servidor.';
    } else if (corpo) {
        mensagem += ` Resposta do servidor: ${String(corpo).slice(0, 300)}`;
    }

    return mensagem;
}

function caixa(tipo, texto) {
    const el = document.createElement('div');
    el.className = CLASSES[tipo];
    el.textContent = texto;

    return el;
}

export default function iniciar(raiz) {
    const $ = (seletor) => raiz.querySelector(seletor);
    const campo = (nome) => raiz.querySelector(`[name="${nome}"]`);
    const alternar = (elemento, mostrar) => elemento?.classList.toggle('hidden', !mostrar);

    const op = campo('op_simp_nac');
    const reformaAtiva = campo('reforma_ativa');

    // Regime normal (1): IBS/CBS sempre enviado; o interruptor fica marcado e
    // travado visualmente (sem disabled, para o valor continuar indo no POST).
    const regimeNormal = () => {
        const normal = String(op?.value) === '1';
        alternar($('#avisoRegimeNormal'), normal);
        alternar($('#blocoRegimeNormal'), normal);
        alternar($('#grupoOpcaoIbscbs'), !normal);
        if (normal && reformaAtiva) {
            reformaAtiva.checked = true;
            alternar($('#reforma_campos'), true);
        }
        const caixaSwitch = $('#reforma_ativa_caixa');
        caixaSwitch?.classList.toggle('opacity-60', normal);
        caixaSwitch?.classList.toggle('pointer-events-none', normal);
    };

    // Perfil da empresa: aplica o preset nos campos (inclusive os do "Avançado").
    raiz.querySelectorAll('[data-perfil]').forEach((cartao) => {
        cartao.querySelector('input[type="radio"]').addEventListener('change', () => {
            op.value = cartao.dataset.op;
            if (cartao.dataset.csosn) {
                campo('csosn_padrao').value = cartao.dataset.csosn;
            }
            campo('cfop_padrao').value = cartao.dataset.cfop;
            alternar($('#grupoAliquotaDas'), cartao.dataset.perfil !== 'normal');
            regimeNormal();
        });
    });

    op?.addEventListener('change', regimeNormal);
    reformaAtiva?.addEventListener('change', () => alternar($('#reforma_campos'), reformaAtiva.checked));

    // Prévia dos valores da reforma.
    const previa = $('#reformaPrevia');
    const atualizarPrevia = () => {
        if (previa) {
            previa.textContent = textoPrevia(campo('reforma_cbs')?.value, campo('reforma_ibs_uf')?.value, campo('reforma_ibs_mun')?.value);
        }
    };
    ['reforma_cbs', 'reforma_ibs_uf', 'reforma_ibs_mun'].forEach((nome) => campo(nome)?.addEventListener('input', atualizarPrevia));

    $('#btnReformaOficial')?.addEventListener('click', (evento) => {
        const d = evento.currentTarget.dataset;
        campo('reforma_cbs').value = d.cbs;
        campo('reforma_ibs_uf').value = d.ibsuf;
        campo('reforma_ibs_mun').value = d.ibsmun;
        campo('reforma_cst').value = d.cst;
        campo('reforma_cclasstrib').value = d.cclass;
        atualizarPrevia();
    });

    regimeNormal();
    atualizarPrevia();

    // Certificado: salvar (arquivo + senha) e testar.
    const salvar = $('#btnSalvarCert');
    const testar = $('#btnTestarCert');
    const resultadoSalvar = $('#salvarCertResultado');
    const resultadoTeste = $('#testeCertResultado');

    salvar?.addEventListener('click', async () => {
        const dados = new FormData();
        const arquivo = $('#certificado')?.files[0];
        if (arquivo) {
            dados.append('certificado', arquivo);
        }
        dados.append('senha_certificado', campo('senha_certificado')?.value ?? '');

        salvar.disabled = true;
        resultadoSalvar.replaceChildren(caixa('info', 'Salvando o certificado, aguarde…'));
        try {
            const r = await post(raiz.dataset.urlSalvarCertificado, dados);
            resultadoSalvar.replaceChildren(caixa(r.success ? 'sucesso' : 'erro', r.message ?? ''));
            if (r.success && testar) {
                testar.disabled = false;
            }
        } catch (erro) {
            const corpo = erro instanceof ErroHttp && erro.corpo && typeof erro.corpo === 'object' ? erro.corpo.message : erro.corpo;
            resultadoSalvar.replaceChildren(caixa('erro', erro instanceof ErroHttp ? mensagemDeFalha(erro.status, corpo) : 'Falha de comunicação com o servidor.'));
        } finally {
            salvar.disabled = false;
        }
    });

    testar?.addEventListener('click', async () => {
        testar.disabled = true;
        resultadoTeste.replaceChildren(caixa('info', 'Testando o certificado, aguarde…'));
        try {
            const r = await get(raiz.dataset.urlTestarCertificado);
            const nos = [caixa(r.success ? 'sucesso' : 'erro', r.message ?? '')];
            if (Array.isArray(r.checks) && r.checks.length) {
                const lista = document.createElement('ul');
                lista.className = 'flex flex-col gap-1 text-body-md text-text';
                r.checks.forEach((c) => {
                    const item = document.createElement('li');
                    const estado = c.ok === true ? 'OK' : c.ok === false ? 'Falhou' : 'Atenção';
                    const titulo = document.createElement('strong');
                    titulo.className = 'font-medium';
                    titulo.textContent = `${estado}: ${c.titulo}. `;
                    item.append(titulo, document.createTextNode(String(c.detalhe ?? '')));
                    lista.append(item);
                });
                nos.push(lista);
            }
            resultadoTeste.replaceChildren(...nos);
        } catch (erro) {
            resultadoTeste.replaceChildren(caixa('erro', erro instanceof ErroHttp && erro.message ? erro.message : 'Falha de comunicação com o servidor.'));
        } finally {
            testar.disabled = false;
        }
    });
}
