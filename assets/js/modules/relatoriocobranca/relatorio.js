// Relatório "Cobrança do mês" (views/relatoriocobranca/index.php): impressão.

export default function iniciar(raiz) {
    const doc = raiz.ownerDocument ?? document;
    raiz.querySelector('[data-acao="imprimir"]')?.addEventListener('click', () => doc.defaultView?.print());
}
