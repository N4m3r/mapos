// Justificar / corrigir ponto (views/colaborador/ocorrencias.php): mostra o
// bloco da batida desejada só na correção de ponto, sincroniza os selects de
// tipo e carrega as batidas do dia escolhido (colaborador/batidasDoDia).

import { get } from '../../lib/http.js';

export function rotuloDaBatida(b) {
    return `${b.label || b.tipo} · ${b.hora}${b.latitude ? ' · com local' : ''}`;
}

export default function iniciar(raiz, { buscar = get } = {}) {
    const $ = (id) => raiz.querySelector(`#${id}`);
    const tipo = $('oc-tipo');
    const bloco = $('bloco-correcao');
    const data = $('oc-data');
    const registro = $('oc-registro');
    const justificar = $('oc-justificar');
    const correcao = $('oc-correcao-tipo');
    if (!tipo || !bloco) {
        return;
    }

    const alternar = () => { bloco.hidden = tipo.value !== 'correcao_ponto'; };
    tipo.addEventListener('change', alternar);
    alternar();

    justificar.addEventListener('change', () => {
        if (justificar.value && correcao) {
            correcao.value = justificar.value;
        }
    });

    registro.addEventListener('change', () => {
        const opcao = registro.options[registro.selectedIndex];
        const t = opcao?.dataset.tipo;
        if (t) {
            justificar.value = t;
            if (correcao) {
                correcao.value = t;
            }
        }
    });

    async function carregar() {
        if (!data.value) {
            return;
        }
        try {
            const lista = await buscar(`${raiz.dataset.urlBatidas}?data=${encodeURIComponent(data.value)}`);
            registro.replaceChildren(new Option('— nenhuma / batida faltante —', ''));
            for (const b of Array.isArray(lista) ? lista : []) {
                const opcao = new Option(rotuloDaBatida(b), b.id);
                opcao.dataset.tipo = b.tipo;
                registro.append(opcao);
            }
        } catch {
            // Sem rede: o campo continua com as opções atuais.
        }
    }
    data.addEventListener('change', carregar);
    if (data.value) {
        carregar();
    }
}
