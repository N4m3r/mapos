// Ações com confirmação da Central de Notificações (modal-confirm
// "excluir-notificacao"): o botão que abre o modal leva a URL da ação em
// data-acao-url; ao clicar, ela vira o action do formulário POST (com o token
// CSRF) ao qual o botão de confirmar do modal está ligado. Assim a exclusão
// nunca é um link GET.

/** Texto de erro/resultado de uma resposta do servidor ({result, mensagem}). */
export function mensagemDaResposta(respostaOuErro, padrao) {
    const corpo = respostaOuErro?.corpo ?? respostaOuErro;
    const texto = corpo?.mensagem ?? corpo?.message;

    return typeof texto === 'string' && texto !== '' ? texto : padrao;
}

export function ligarAcoes(doc = document) {
    doc.addEventListener('click', (evento) => {
        const gatilho = evento.target.closest?.('[data-acao-url]');
        if (!gatilho) {
            return;
        }

        const modal = doc.getElementById(gatilho.getAttribute('data-modal-abrir') ?? '');
        const idForm = modal?.querySelector('[form]')?.getAttribute('form');
        const formulario = idForm ? doc.getElementById(idForm) : null;
        if (formulario) {
            formulario.setAttribute('action', gatilho.getAttribute('data-acao-url'));
        }
    });
}
