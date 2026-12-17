// Formulário de colaborador (views/rh/form_colaborador.php): pré-visualização
// da foto (até 3 MB), máscara do PIS/PASEP e UF da CTPS em maiúsculas.
// CPF, celular e valores usam a máscara padrão (data-mascara), aplicada pelo
// módulo formulario/padrao no formulário.

export const LIMITE_FOTO_BYTES = 3 * 1024 * 1024;

/** PIS/PASEP: 000.00000.00-0. */
export function formatarPis(valor) {
    const d = String(valor ?? '').replace(/\D/g, '').slice(0, 11);
    let saida = d.slice(0, 3);
    if (d.length > 3) saida += `.${d.slice(3, 8)}`;
    if (d.length > 8) saida += `.${d.slice(8, 10)}`;
    if (d.length > 10) saida += `-${d.slice(10, 11)}`;

    return saida;
}

export function fotoGrandeDemais(tamanho) {
    return tamanho > LIMITE_FOTO_BYTES;
}

export default function iniciar(raiz) {
    const pis = raiz.querySelector('[data-rh-mascara="pis"]');
    if (pis) {
        pis.value = formatarPis(pis.value);
        pis.addEventListener('input', () => {
            pis.value = formatarPis(pis.value);
        });
    }

    const uf = raiz.querySelector('[data-rh-maiusculas]');
    uf?.addEventListener('input', () => {
        uf.value = uf.value.toUpperCase();
    });

    const entrada = raiz.querySelector('[data-rh-foto-entrada]');
    const previa = raiz.querySelector('[data-rh-foto-previa]');
    const aviso = raiz.querySelector('[data-rh-foto-aviso]');
    entrada?.addEventListener('change', () => {
        const arquivo = entrada.files?.[0];
        if (aviso) {
            aviso.hidden = true;
        }
        if (!arquivo) {
            return;
        }
        if (fotoGrandeDemais(arquivo.size)) {
            entrada.value = '';
            if (aviso) {
                aviso.hidden = false;
            }
            return;
        }
        const leitor = new FileReader();
        leitor.addEventListener('load', () => {
            if (previa && typeof leitor.result === 'string') {
                previa.src = leitor.result;
                previa.hidden = false;
                raiz.querySelector('[data-rh-foto-iniciais]')?.setAttribute('hidden', '');
            }
        });
        leitor.readAsDataURL(arquivo);
    });
}
