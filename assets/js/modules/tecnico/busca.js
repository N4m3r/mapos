// Busca local na lista de cards (Minhas OS): esconde os itens [data-busca] que
// não contêm o termo digitado e mostra o aviso "nada encontrado".

/** true quando o texto de busca do item contém o termo (já em minúsculas). */
export function combina(textoBusca, termo) {
    return termo === '' || (textoBusca ?? '').includes(termo);
}

export default function iniciar(raiz) {
    const campo = raiz.querySelector('[data-busca-campo]');
    const itens = [...raiz.querySelectorAll('[data-busca]')];
    const vazio = raiz.querySelector('[data-busca-vazio]');
    if (!campo) {
        return;
    }

    campo.addEventListener('input', () => {
        const termo = campo.value.trim().toLowerCase();
        let visiveis = 0;
        for (const item of itens) {
            const ok = combina(item.dataset.busca, termo);
            item.hidden = !ok;
            if (ok) {
                visiveis++;
            }
        }
        if (vazio) {
            vazio.hidden = !(itens.length && visiveis === 0);
        }
    });
}
