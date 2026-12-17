// Painel de cobrança dos chamados (views/chamadoscobranca/index.php): barra de
// ações em lote conforme a seleção, "selecionar todas", impressão e o CSV com
// os filtros da tela (inclusive as situações marcadas).

/** Endereço do CSV com a query string atual. */
export function urlDoCsv(base, busca) {
    const consulta = String(busca ?? '').replace(/^\?/, '');

    return base.split('?')[0] + (consulta ? `?${consulta}` : '');
}

export default function iniciar(raiz) {
    const doc = raiz.ownerDocument ?? document;
    const todos = raiz.querySelector('[data-selecionar-todas]');
    const barra = raiz.querySelector('[data-lote]');
    const qtd = raiz.querySelector('[data-lote-qtd]');
    const caixas = () => [...raiz.querySelectorAll('input[name="selecionados[]"]')];

    const atualizar = () => {
        const n = caixas().filter((c) => c.checked).length;
        if (qtd) qtd.textContent = String(n);
        if (barra) barra.hidden = n === 0;
    };

    todos?.addEventListener('change', () => {
        caixas().forEach((c) => { c.checked = todos.checked; });
        atualizar();
    });
    raiz.addEventListener('change', (evento) => {
        if (evento.target?.name === 'selecionados[]') atualizar();
    });

    raiz.querySelector('[data-acao="imprimir"]')?.addEventListener('click', () => doc.defaultView?.print());

    const csv = raiz.querySelector('[data-csv]');
    csv?.addEventListener('click', (evento) => {
        evento.preventDefault();
        doc.defaultView.location.href = urlDoCsv(csv.getAttribute('href'), doc.defaultView.location.search);
    });
}
