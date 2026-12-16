// Contagem do inventário (views/inventarios/contar.php): filtro por nome ou
// código, "só diferenças", diferença ao vivo enquanto digita e Enter para o
// próximo campo (leitor de código de barras / digitação rápida).

/** Valor digitado ("1,5") em número; null se vazio ou inválido. */
export function lerContado(texto) {
    const valor = String(texto ?? '').replace(',', '.').trim();
    if (valor === '' || Number.isNaN(Number(valor))) {
        return null;
    }

    return parseFloat(valor);
}

/** Diferença entre o contado e o estoque atual, com 3 casas; null sem contagem. */
export function diferenca(contado, atual) {
    return contado === null ? null : Math.round((contado - atual) * 1000) / 1000;
}

export function formatarDiferenca(valor) {
    return `${valor > 0 ? '+' : ''}${String(valor).replace('.', ',')}`;
}

/** A linha aparece se casa com o termo e, quando pedido, tem diferença. */
export function linhaVisivel(busca, termo, soDiferencas, temDiferenca) {
    return (!termo || busca.includes(termo)) && (!soDiferencas || temDiferenca);
}

const PILULA = {
    positivo: 'inline-flex items-center rounded-full bg-success-soft px-2.5 py-0.5 text-[0.8125rem] leading-[1.6] font-semibold text-success-ink',
    negativo: 'inline-flex items-center rounded-full bg-danger-soft px-2.5 py-0.5 text-[0.8125rem] leading-[1.6] font-semibold text-danger-ink',
};

export default function iniciar(raiz) {
    const filtro = raiz.querySelector('[data-inv-filtro]');
    const soDiferencas = raiz.querySelector('[data-inv-so-diferencas]');
    const linhas = raiz.querySelectorAll('#tabelaInventario tbody tr');

    const aplicar = () => {
        const termo = filtro.value.trim().toLowerCase();
        linhas.forEach((tr) => {
            tr.hidden = !linhaVisivel(tr.dataset.busca, termo, soDiferencas.checked, tr.dataset.diferenca === '1');
        });
    };
    filtro.addEventListener('input', aplicar);
    soDiferencas.addEventListener('change', aplicar);

    const campos = () => [...raiz.querySelectorAll('.campo-contado')].filter((c) => !c.closest('tr').hidden);

    raiz.querySelectorAll('.campo-contado').forEach((campo) => {
        campo.addEventListener('input', () => {
            const tr = campo.closest('tr');
            const celula = tr.querySelector('[data-inv-diferenca]');
            const dif = diferenca(lerContado(campo.value), parseFloat(campo.dataset.atual));
            celula.replaceChildren();

            if (dif === null) {
                tr.dataset.diferenca = '0';
                return;
            }
            const marca = document.createElement('span');
            if (dif === 0) {
                marca.className = 'text-muted';
                marca.textContent = '0';
            } else {
                marca.className = dif < 0 ? PILULA.negativo : PILULA.positivo;
                marca.textContent = formatarDiferenca(dif);
            }
            celula.append(marca);
            tr.dataset.diferenca = dif === 0 ? '0' : '1';
        });
    });

    // Enter vai para o próximo campo em vez de enviar o formulário.
    raiz.querySelector('#formInventario')?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.classList.contains('campo-contado')) {
            e.preventDefault();
            const lista = campos();
            const proximo = lista[lista.indexOf(e.target) + 1];
            if (proximo) {
                proximo.focus();
                proximo.select();
            }
        }
    });
}
