// "Compartilhar resumo" do relatório do técnico: Web Share quando existe, senão
// copia o texto para a área de transferência. O texto vem de page_data('tec-resumo').

import { lerJson } from '../../lib/dados.js';
import { mostrarToast } from '../../lib/toast.js';

export default function iniciar(raiz) {
    const botao = raiz.querySelector('[data-compartilhar]');
    const texto = lerJson('tec-resumo', '');
    if (!botao || !texto) {
        return;
    }

    botao.addEventListener('click', async () => {
        if (navigator.share) {
            try { await navigator.share({ title: 'Meu relatório', text: texto }); } catch { /* cancelado */ }

            return;
        }
        if (navigator.clipboard) {
            await navigator.clipboard.writeText(texto);
            mostrarToast({ mensagem: 'Resumo copiado!', variante: 'success' });
        }
    });
}
