// Envia o formulário de filtro assim que um campo muda (competência).

export default function iniciar(formulario) {
    formulario.addEventListener('change', () => formulario.requestSubmit());
}
