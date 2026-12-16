// Simulador DAS x regime regular (views/tributacao/simulador.php).
// Espelha simulador_ibscbs() do PHP: o cálculo roda no navegador a cada digitação.

const brl = (v) => `R$ ${v.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
const r2 = (v) => Math.round(v * 100) / 100;
const limitar = (v, a, b) => Math.min(Math.max(v, a), b);

export function simular(p) {
    const fat = Math.max(p.faturamento_mensal, 0);
    const perc = limitar(p.perc_clientes_empresa, 0, 100) / 100;
    const das = Math.max(p.aliquota_das_efetiva, 0) / 100;
    const parcela = limitar(p.parcela_ibscbs_no_das, 0, 100) / 100;
    const aliq = (Math.max(p.aliquota_cbs, 0) + Math.max(p.aliquota_ibs, 0)) / 100;
    const cred = Math.max(p.creditos_compras_mensais, 0);
    const dasTotal = fat * das;
    const dasIC = dasTotal * parcela;
    const cenario = (imposto, credito) => ({
        imposto_total: r2(imposto),
        credito_cliente: r2(credito),
        custo_efetivo: r2(imposto - credito),
        perc_faturamento: fat > 0 ? r2((imposto - credito) / fat * 100) : 0,
    });
    const bruto = fat * aliq;
    // Crédito acima do débito é saldo credor (meses seguintes); não abate o DAS.
    const d = cenario(dasTotal, perc * dasIC);
    const g = cenario(dasTotal - dasIC + Math.max(bruto - cred, 0), perc * bruto);
    const dif = r2(g.custo_efetivo - d.custo_efetivo);
    let melhor;
    let texto;

    if (Math.abs(dif) <= fat * 0.002) {
        melhor = 'empate';
        texto = 'Os dois caminhos ficam praticamente iguais. Se seus clientes são empresas, o regime regular costuma facilitar a venda para eles; se são pessoas físicas, manter o DAS é mais simples.';
    } else if (dif < 0) {
        melhor = 'regular';
        texto = `Pelos números informados, o regime regular tende a custar cerca de ${brl(Math.abs(dif))} a menos por mês, já considerando o crédito que seus clientes empresa recebem.`;
    } else {
        melhor = 'das';
        texto = `Pelos números informados, continuar no DAS tende a custar cerca de ${brl(dif)} a menos por mês.`;
    }
    texto += ' Esta é uma simulação com estimativas (a parcela de IBS/CBS dentro do DAS e as alíquotas podem mudar). Decida com seu contador.';

    return { das: d, regular: g, melhor, recomendacao: texto };
}

export { brl };

export default function iniciar(raiz) {
    const parcelaPadrao = Number(raiz.dataset.parcelaPadrao) || 0;
    const campos = raiz.querySelectorAll('[data-sim]');

    const atualizar = () => {
        const p = {};
        campos.forEach((campo) => {
            const v = parseFloat(campo.value);
            p[campo.dataset.sim] = Number.isNaN(v) ? (campo.dataset.sim === 'parcela_ibscbs_no_das' ? parcelaPadrao : 0) : v;
        });
        const r = simular(p);

        raiz.querySelectorAll('[data-out]').forEach((el) => {
            const [cenario, chave] = el.dataset.out.split('.');
            const v = r[cenario][chave];
            el.textContent = chave === 'perc_faturamento' ? `${v.toLocaleString('pt-BR', { minimumFractionDigits: 2 })}%` : brl(v);
        });
        ['das', 'regular'].forEach((c) => {
            const quadro = raiz.querySelector(`#sim-q-${c}`);
            const melhor = r.melhor === c;
            quadro.toggleAttribute('data-melhor', melhor);
            quadro.querySelector('[data-melhor-pill]')?.classList.toggle('hidden', !melhor);
        });
        raiz.querySelector('#sim-reco').textContent = r.recomendacao;
    };

    campos.forEach((campo) => campo.addEventListener('input', atualizar));
    atualizar();
}
