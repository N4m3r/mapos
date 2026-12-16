// Navegação por seletor de competência e filtros que enviam ao mudar.
//
// - Grupo de competência: um elemento com data-rh-ir-base="<url com / no fim>"
//   contendo um <input type="month" data-rh-ir-valor> e, opcionalmente,
//   caixas data-rh-ir-flag="chave=valor" e data-rh-ir-sufixo="?voltar=...".
//   Mudar o mês (ou uma caixa) leva a base + mês + query.
// - [data-rh-enviar] (select ou caixa dentro de um <form method=get>): envia o
//   formulário ao mudar.
// Com JavaScript desligado, o botão "Aplicar" do formulário continua valendo.

/** URL final de um grupo de competência. */
export function urlDaCompetencia(base, mes, sufixo = '', flags = []) {
    const partes = [];
    const semInterrogacao = String(sufixo ?? '').replace(/^\?/, '');
    if (semInterrogacao !== '') {
        partes.push(semInterrogacao);
    }
    partes.push(...flags.filter((f) => f !== ''));

    return `${base}${mes}${partes.length ? `?${partes.join('&')}` : ''}`;
}

export default function iniciar(raiz) {
    for (const grupo of raiz.querySelectorAll('[data-rh-ir-base]')) {
        const mes = grupo.querySelector('[data-rh-ir-valor]');
        if (!mes) {
            continue;
        }
        const ir = () => {
            if (!mes.value) {
                return;
            }
            const flags = [...grupo.querySelectorAll('[data-rh-ir-flag]')]
                .filter((c) => c.checked)
                .map((c) => c.dataset.rhIrFlag);
            globalThis.location.assign(urlDaCompetencia(grupo.dataset.rhIrBase, mes.value, grupo.dataset.rhIrSufixo, flags));
        };
        grupo.addEventListener('change', (evento) => {
            if (evento.target === mes || evento.target.matches?.('[data-rh-ir-flag]')) {
                ir();
            }
        });
    }

    raiz.addEventListener('change', (evento) => {
        const campo = evento.target.closest?.('[data-rh-enviar]');
        if (campo?.form) {
            campo.form.requestSubmit();
        }
    });
}
