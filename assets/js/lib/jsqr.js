// Carregador sob demanda do jsQR (leitor de QR em JavaScript, biblioteca de
// terceiros em UMD: assets/js/terceiros/jsQR.js). Só é baixado quando o navegador
// não tem BarcodeDetector. Devolve a função jsQR ou null se não carregar.

let carregando = null;

export function carregarJsQR(doc = document, win = window) {
    if (typeof win.jsQR === 'function') {
        return Promise.resolve(win.jsQR);
    }
    carregando ??= new Promise((resolve) => {
        const s = doc.createElement('script');
        const nonce = doc.querySelector('script[nonce]')?.nonce;
        if (nonce) {
            s.setAttribute('nonce', nonce);
        }
        s.src = new URL('../terceiros/jsQR.js', import.meta.url).href;
        s.onload = () => resolve(typeof win.jsQR === 'function' ? win.jsQR : null);
        s.onerror = () => resolve(null);
        doc.head.appendChild(s);
    });

    return carregando;
}
