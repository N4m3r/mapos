// Registro da execução do projeto (views/tecnico/projeto.php): assinatura do
// cliente opcional. O desenho é do AssinaturaManager (assets/js/lib/assinatura.js,
// módulo ES); este módulo mostra o quadro, liga limpar/desfazer e grava a
// imagem no campo oculto ao enviar. Marcou "coletar assinatura" e não assinou:
// não registra.

import { AssinaturaManager } from '../../lib/assinatura.js';

export default function iniciar(raiz) {
    const $ = (seletor) => raiz.querySelector(seletor);
    const marca = $('#reg-quer-assinatura');
    const caixa = $('#reg-assinatura-box');
    const oculto = $('#reg-assinatura-hidden');
    const form = $('#formRegistro');
    const erro = $('#reg-assinatura-erro');
    if (!marca || !caixa || !form) {
        return;
    }

    let gerente = null;
    const mostrarErro = (texto) => {
        erro.textContent = texto;
        erro.hidden = texto === '';
    };

    marca.addEventListener('change', () => {
        caixa.hidden = !marca.checked;
        // Cria depois de exibir, para o canvas medir a largura certa.
        if (marca.checked && !gerente && AssinaturaManager) {
            gerente = AssinaturaManager.criar('rdo', 'reg-assinatura-canvas');
        }
    });
    $('#reg-assinatura-limpar')?.addEventListener('click', () => { gerente?.limpar(); mostrarErro(''); });
    $('#reg-assinatura-desfazer')?.addEventListener('click', () => { gerente?.desfazer(); mostrarErro(''); });

    form.addEventListener('submit', (evento) => {
        oculto.value = '';
        if (!marca.checked || !gerente) {
            return;
        }
        const v = gerente.validar();
        if (!v.ok) {
            evento.preventDefault();
            mostrarErro(`${v.motivo} Ou desmarque "Coletar assinatura do cliente".`);
            caixa.scrollIntoView({ behavior: 'smooth', block: 'center' });

            return;
        }
        mostrarErro('');
        oculto.value = gerente.obterImagem();
    });
}
