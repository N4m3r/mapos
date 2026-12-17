// Relatório de ciclo/faturamento das OS (views/relatorios/rel_ciclo_os.php):
// liga o autocomplete de cliente (mesmo do módulo relatorios/filtros) e o
// botão Imprimir, que imprime a página já renderizada.

import filtros from './filtros.js';

export default function iniciar(raiz) {
    filtros(raiz);

    raiz.querySelector('[data-acao="imprimir"]')?.addEventListener('click', () => window.print());
}
