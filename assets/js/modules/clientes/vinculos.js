// Acesso multi-CNPJ no formulário de cliente (views/clientes/formulario.php):
// filtra a lista por nome/documento e marca ou desmarca só os itens visíveis.

/** Itens da lista cujo texto de busca contém o termo (sem diferenciar maiúsculas). */
export function itemCombina(textoBusca, termo) {
    const q = String(termo ?? '').toLowerCase().trim();

    return q === '' || String(textoBusca ?? '').includes(q);
}

export default function iniciar(raiz) {
    const busca = raiz.querySelector('[data-vinculo-busca]');
    const lista = raiz.querySelector('[data-vinculo-lista]');
    const contador = raiz.querySelector('[data-vinculo-contador]');
    if (!busca || !lista) {
        return;
    }

    const itens = [...lista.querySelectorAll('[data-vinculo-item]')];
    const visiveis = () => itens.filter((item) => !item.hidden);
    const atualizar = () => {
        const marcados = lista.querySelectorAll('input[type="checkbox"]:checked').length;
        if (contador) {
            contador.textContent = `${marcados} selecionado(s)`;
        }
    };

    busca.addEventListener('input', () => {
        for (const item of itens) {
            item.hidden = !itemCombina(item.dataset.busca, busca.value);
        }
    });
    // Enter na busca não pode enviar o formulário.
    busca.addEventListener('keydown', (evento) => {
        if (evento.key === 'Enter') {
            evento.preventDefault();
        }
    });
    lista.addEventListener('change', atualizar);
    raiz.querySelectorAll('[data-vinculo-marcar]').forEach((botao) => {
        botao.addEventListener('click', () => {
            for (const item of visiveis()) {
                item.querySelector('input').checked = botao.dataset.vinculoMarcar === '1';
            }
            atualizar();
        });
    });
    atualizar();
}
