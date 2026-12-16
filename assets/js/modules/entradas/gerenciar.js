// Entradas e créditos (views/entradas/gerenciar.php): mostra/oculta as caixas
// de importação e de lançamento manual, envia a data de pagamento ao mudar e
// confirma a exclusão (o botão da linha leva a URL em data-valor-href).

export default function iniciar(raiz) {
    raiz.addEventListener('click', (evento) => {
        const gatilho = evento.target.closest('[data-alternar]');
        if (!gatilho) {
            return;
        }
        const caixa = document.getElementById(gatilho.dataset.alternar);
        const aberta = caixa.classList.toggle('hidden') === false;
        gatilho.setAttribute('aria-expanded', String(aberta));
        if (aberta) {
            caixa.querySelector('input:not([type="hidden"])')?.focus();
        }
    });

    raiz.addEventListener('change', (evento) => {
        const formulario = evento.target.closest('form[data-entradas-pagamento]');
        if (formulario) {
            formulario.requestSubmit();
        }
    });

    let destino = null;
    raiz.addEventListener('click', (evento) => {
        const linha = evento.target.closest('[data-modal-abrir="excluir-entrada"]');
        if (linha) {
            destino = linha.dataset.valorHref;
        }
    });
    document.querySelector('[data-excluir-entrada]')?.addEventListener('click', () => {
        // A exclusão é POST com o token CSRF: o formulário oculto recebe a URL da linha.
        const form = document.getElementById('form-excluir-entrada');
        if (destino && form) {
            form.action = destino;
            form.submit();
        }
    });
}
