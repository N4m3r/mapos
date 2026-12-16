// Relatório de OS realizadas (views/relatorioos/index.php): o botão Imprimir
// imprime a página já renderizada (os filtros e botões somem no papel).

export default function iniciar(raiz) {
    raiz.querySelector('[data-acao="imprimir"]')?.addEventListener('click', () => window.print());
}
