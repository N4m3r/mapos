// Painel gerencial (views/painelgerencial/index.php): aplica a largura de cada
// barra (data-largura, 0 a 100) pelo CSSOM, que a CSP aceita.

export default function iniciar(raiz) {
    for (const barra of raiz.querySelectorAll('[data-largura]')) {
        const largura = Math.min(100, Math.max(0, Number(barra.dataset.largura) || 0));
        barra.style.width = `${largura}%`;
    }
}
