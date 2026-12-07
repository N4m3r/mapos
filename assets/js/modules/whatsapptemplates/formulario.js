// Formulário de modelo de WhatsApp (views/whatsapptemplates/novo.php e
// editar.php): os botões de tag (data-tag) inserem a tag na posição do cursor
// do campo de mensagem.

/** Texto com a tag no lugar da seleção, e a nova posição do cursor. */
export function inserirTag(texto, inicio, fim, tag) {
    return {
        texto: texto.slice(0, inicio) + tag + texto.slice(fim),
        cursor: inicio + tag.length,
    };
}

export default function iniciar(raiz) {
    const campo = raiz.querySelector('[data-whatsapp-mensagem]');
    if (!campo) {
        return;
    }

    raiz.addEventListener('click', (evento) => {
        const botao = evento.target.closest?.('[data-tag]');
        if (!botao) {
            return;
        }

        const { texto, cursor } = inserirTag(campo.value, campo.selectionStart ?? campo.value.length, campo.selectionEnd ?? campo.value.length, botao.dataset.tag);
        campo.value = texto;
        campo.focus();
        campo.selectionStart = campo.selectionEnd = cursor;
        campo.dispatchEvent(new Event('input', { bubbles: true }));
    });
}
