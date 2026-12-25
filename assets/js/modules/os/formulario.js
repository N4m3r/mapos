// Formulário de OS (views/os/formulario.php, #2842): liga os autocompletes de
// cliente, técnico e termo de garantia (lib/autocomplete.js) e os atalhos da
// data de entrega (data-prazo="dias", contados da data inicial). A validação, o
// carregamento do botão e o envio ficam com o módulo formulario/padrao, no
// <form>.

import { iniciarAutocompletes } from '../../lib/autocomplete.js';

/** aaaa-mm-dd somado de N dias; null se a data não vale. */
export function somarDias(iso, dias) {
    const partes = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso ?? ''));
    if (!partes) {
        return null;
    }
    const data = new Date(Date.UTC(Number(partes[1]), Number(partes[2]) - 1, Number(partes[3]) + Number(dias)));

    return data.toISOString().slice(0, 10);
}

export default function iniciar(elemento) {
    iniciarAutocompletes(elemento);

    const inicial = elemento.querySelector?.('[name="dataInicial"]');
    const final = elemento.querySelector?.('[name="dataFinal"]');
    if (!inicial || !final) {
        return;
    }

    const botoes = [...elemento.querySelectorAll('[data-prazo]')];
    const marcar = () => {
        for (const botao of botoes) {
            botao.setAttribute('aria-pressed', String(final.value !== '' && somarDias(inicial.value, botao.dataset.prazo) === final.value));
        }
    };

    for (const botao of botoes) {
        botao.addEventListener('click', () => {
            const data = somarDias(inicial.value, botao.dataset.prazo);
            if (data === null) {
                inicial.focus();

                return;
            }
            final.value = data;
            // Avisa a validação do formulário de que o campo mudou.
            final.dispatchEvent(new Event('input', { bubbles: true }));
            final.dispatchEvent(new Event('change', { bubbles: true }));
            marcar();
        });
    }
    inicial.addEventListener('change', marcar);
    final.addEventListener('change', marcar);
    marcar();
}
