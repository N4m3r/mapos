// Lista de formulários de atendimento (views/formularios/gerenciar.php):
// o modal de exclusão é um só; ao abrir, o formulário POST aponta para
// formularios/excluir/<id> do botão da linha.

/** URL de exclusão (sem barra duplicada); null se o id não for numérico. */
export function urlDeExclusao(base, id) {
    return /^\d+$/.test(String(id)) ? `${String(base).replace(/\/$/, '')}/${id}` : null;
}

export default function iniciar(raiz) {
    const form = document.querySelector('#form-excluir-formulario'); // fora do elemento raiz
    if (!form) {
        return;
    }
    document.addEventListener('click', (evento) => {
        const gatilho = evento.target.closest?.('[data-modal-abrir="excluir-formulario"]');
        const url = gatilho ? urlDeExclusao(form.dataset.urlBase, gatilho.dataset.valorId) : null;
        if (url) {
            form.action = url;
        }
    });
}
