// Análise de ocorrências e ausências (modal "Analisar"): recusar exige a
// justificativa ao colaborador. Aprovar e recusar são dois botões de envio
// com name="status" (value aprovado/recusado), então o status segue no POST
// sem JavaScript; o servidor também confere a justificativa.
//
//     <form data-module="rh/analise" data-rh-campo="<id do textarea>" data-rh-erro="<id do aviso>">

export function recusaSemJustificativa(status, resposta) {
    return status === 'recusado' && String(resposta ?? '').trim() === '';
}

export default function iniciar(formulario) {
    const campo = document.getElementById(formulario.dataset.rhCampo ?? '');
    const aviso = document.getElementById(formulario.dataset.rhErro ?? '');

    formulario.addEventListener('submit', (evento) => {
        const status = evento.submitter?.value ?? '';
        if (!recusaSemJustificativa(status, campo?.value)) {
            if (aviso) {
                aviso.hidden = true;
            }
            return;
        }

        evento.preventDefault();
        if (aviso) {
            aviso.hidden = false;
        }
        campo?.setAttribute('aria-invalid', 'true');
        campo?.focus();
    });

    campo?.addEventListener('input', () => {
        campo.removeAttribute('aria-invalid');
        if (aviso) {
            aviso.hidden = true;
        }
    });
}
