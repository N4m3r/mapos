// Equipes de projeto (views/obras/equipes.php): o modal de equipe é aberto por
// componentes/modal (data-valor-* preenche os campos); aqui só o que o modal
// não cobre: a caixa "Ativa" e a limpeza ao abrir o cadastro de uma equipe nova.

/** true para "1", "true" e "on"; o resto (vazio, "0") é falso. */
export function marcado(valor) {
    return ['1', 'true', 'on'].includes(String(valor ?? '').toLowerCase());
}

export default function iniciar(raiz) {
    const dialogo = document.querySelector('#modal-equipe'); // o modal fica fora do elemento raiz
    const ativa = document.querySelector('#eq_ativo');
    if (!dialogo || !ativa) {
        return;
    }

    raiz.addEventListener('click', (evento) => {
        const gatilho = evento.target.closest?.('[data-modal-abrir="modal-equipe"]');
        if (!gatilho) {
            return;
        }
        // Equipe nova não traz data-valor-ativo: nasce ativa e com os campos limpos.
        const novo = gatilho.dataset.valorId === undefined;
        ativa.checked = novo ? true : marcado(gatilho.dataset.valorAtivo);
        if (novo) {
            for (const campo of dialogo.querySelectorAll('input:not([type=checkbox]):not([type=hidden]), select')) {
                campo.value = campo.tagName === 'SELECT' ? (campo.id === 'eq_tipo' ? 'interna' : '') : '';
            }
            dialogo.querySelector('#eq_id').value = '';
        }
    });
}
