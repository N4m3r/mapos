// Apuração de IBS/CBS (views/entradas/apuracao.php): ao imprimir, abre todos
// os detalhes para o papel sair completo.

export default function iniciar(raiz) {
    raiz.querySelector('[data-apuracao-imprimir]')?.addEventListener('click', () => {
        raiz.querySelectorAll('[data-apuracao-detalhe]').forEach((detalhe) => {
            detalhe.open = true;
        });
        window.print();
    });
}
