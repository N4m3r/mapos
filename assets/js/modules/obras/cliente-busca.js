// Escolha do cliente por nome ou CNPJ/CPF (views/obras/_cliente_busca.php).
// O texto do campo é uma das opções do datalist; o id dela vai no campo oculto.
// Texto que não é de um cliente da lista barra o envio (setCustomValidity).

export default function iniciar(raiz) {
    const campo = raiz.querySelector('input[type=search]');
    const oculto = raiz.querySelector('input[type=hidden]');
    const lista = raiz.querySelector('datalist');
    if (!campo || !oculto || !lista) {
        return;
    }

    const ids = new Map([...lista.options].map((opcao) => [opcao.value, opcao.dataset.id]));
    const mensagem = campo.dataset.msgInvalido || 'Escolha um cliente da lista.';

    const atualizar = () => {
        const texto = campo.value.trim();
        const id = ids.get(texto);
        oculto.value = id ?? '';
        campo.setCustomValidity(texto === '' || id ? '' : mensagem);
    };

    campo.addEventListener('input', atualizar);
    campo.addEventListener('change', atualizar);
    atualizar();
}
