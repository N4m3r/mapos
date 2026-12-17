// Troca de competência (mês) no espelho e no holerite do colaborador: ao
// escolher o mês no campo [data-competencia], vai para <data-url-base>/<AAAA-MM>.

/** URL da competência (sem barra duplicada); vazio quando o valor não é AAAA-MM. */
export function urlDaCompetencia(base, valor) {
    return /^\d{4}-\d{2}$/.test(valor) ? `${String(base).replace(/\/$/, '')}/${valor}` : null;
}

export default function iniciar(raiz, { ir = (url) => { window.location.href = url; } } = {}) {
    const campo = raiz.querySelector('[data-competencia]');
    if (!campo) {
        return;
    }
    campo.addEventListener('change', () => {
        const url = urlDaCompetencia(raiz.dataset.urlBase ?? '', campo.value);
        if (url) {
            ir(url);
        }
    });
}
