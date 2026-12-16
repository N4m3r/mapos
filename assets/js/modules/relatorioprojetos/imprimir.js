// Relatório de acompanhamento de projetos (views/relatorioprojetos/index.php):
// com ?imprimir=1 na URL abre o diálogo de impressão quando todas as imagens
// (fotos, gráficos) terminaram de carregar, para o papel sair completo.

/** true quando a query string pede a impressão automática. */
export function pedeImpressao(busca) {
    return new URLSearchParams(busca).get('imprimir') === '1';
}

export default function iniciar(raiz, { imprimir = () => window.print(), busca = window.location.search } = {}) {
    if (!pedeImpressao(busca)) {
        return;
    }
    const pendentes = [...raiz.ownerDocument.images].filter((img) => !img.complete);
    if (pendentes.length === 0) {
        imprimir();

        return;
    }
    let restantes = pendentes.length;
    const pronto = () => {
        restantes--;
        if (restantes === 0) {
            imprimir();
        }
    };
    for (const img of pendentes) {
        img.addEventListener('load', pronto);
        img.addEventListener('error', pronto);
    }
}
