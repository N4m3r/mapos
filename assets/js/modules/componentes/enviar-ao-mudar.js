// Envia o formulário GET quando um campo com data-enviar-ao-mudar muda (por
// exemplo, o "Mostrar N registros" da barra do data-table). Sem JavaScript o
// botão "Aplicar" ao lado do campo faz o mesmo.

export default function iniciar(formulario) {
    for (const botao of formulario.querySelectorAll('[data-enviar-botao]')) {
        botao.hidden = true;
    }

    formulario.addEventListener('change', (evento) => {
        if (evento.target.closest?.('[data-enviar-ao-mudar]')) {
            formulario.requestSubmit();
        }
    });
}
