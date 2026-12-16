// Filtros da listagem de notas fiscais (views/nfe/gerenciar.php): status e
// datas aplicam ao trocar; a busca aplica após 400 ms sem digitar. Enter envia
// na hora (comportamento nativo).

export const ATRASO_BUSCA = 400;

export default function iniciar(formulario) {
    const aplicar = () => formulario.requestSubmit();

    ['status', 'de', 'ate'].forEach((nome) => {
        formulario.elements[nome]?.addEventListener('change', aplicar);
    });

    const busca = formulario.elements.q;
    if (!busca) {
        return;
    }

    let temporizador = null;
    let ultimo = busca.value;

    busca.addEventListener('input', () => {
        clearTimeout(temporizador);
        temporizador = setTimeout(() => {
            if (busca.value !== ultimo) {
                ultimo = busca.value;
                aplicar();
            }
        }, ATRASO_BUSCA);
    });

    formulario.addEventListener('submit', () => clearTimeout(temporizador));
}
