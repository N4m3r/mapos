// Medidor de segurança da senha (usuarios/formulario e mapos/minhaConta).
//
// Mesma pontuação de senha_forca() em general_helper.php (o valor gravado em
// usuarios.senha_forca) e de assets/js/forca-senha.js: 1 fraca, 2 razoável,
// 3 boa, 4 forte. Se mudar uma, mude as outras.
//
// A view marca o elemento com js_module('usuarios/forca-senha') e dentro dele:
// o campo [data-forca-senha], um <progress max="4" data-forca-barra> e o texto
// [data-forca-texto] (que guarda a dica inicial).

const OBVIAS = ['123456', '1234567', '12345678', '123456789', '1234567890', '654321', '111111', '000000',
    'senha', 'senha123', 'senha1234', 'password', 'qwerty', 'abc123', 'admin', 'admin123', 'mapos', 'mapos123'];

const NIVEIS = [null, 'Fraca', 'Razoável', 'Boa', 'Forte'];

export function forcaSenha(senha) {
    if (!senha) {
        return 0;
    }
    const tamanho = Array.from(senha).length;
    if (tamanho < 6 || OBVIAS.includes(senha.toLowerCase()) || /^(.)\1*$/u.test(senha)) {
        return 1;
    }
    let pontos = 1;
    if (tamanho >= 10) pontos++;
    if (/[a-z]/.test(senha) && /[A-Z]/.test(senha)) pontos++;
    if (/\d/.test(senha)) pontos++;
    if (/[^A-Za-z0-9]/.test(senha)) pontos++;

    return Math.max(1, Math.min(pontos, 4));
}

export default function iniciar(raiz) {
    const campo = raiz.querySelector('[data-forca-senha]');
    const barra = raiz.querySelector('[data-forca-barra]');
    const texto = raiz.querySelector('[data-forca-texto]');
    if (!campo || !barra || !texto) {
        return;
    }
    const textoInicial = texto.textContent;

    campo.addEventListener('input', () => {
        const nivel = forcaSenha(campo.value);
        barra.value = nivel;
        texto.textContent = nivel === 0
            ? textoInicial
            : `Força: ${NIVEIS[nivel]}${Array.from(campo.value).length < 6 ? ' (use pelo menos 6 caracteres)' : ''}`;
    });
}
