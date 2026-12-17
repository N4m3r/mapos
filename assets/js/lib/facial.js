// Carrega o reconhecimento facial sob demanda: face-api (global faceapi) e a
// camada assets/js/rh-facial.js (global RhFacial). Tenta o arquivo local em
// assets/vendor/face-api/ e, se não existir, o CDN. Se nada carregar (CSP,
// sem rede), devolve null e o ponto segue só com selfie e GPS.

const LOCAL = 'assets/vendor/face-api/face-api.min.js';
const CDN = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js';

function carregarScript(src) {
    return new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = src;
        s.async = true;
        s.addEventListener('load', () => resolve());
        s.addEventListener('error', () => reject(new Error(`falha ao carregar ${src}`)));
        document.head.appendChild(s);
    });
}

export async function carregarFacial(baseUrl) {
    const base = baseUrl.endsWith('/') ? baseUrl : `${baseUrl}/`;
    try {
        if (typeof globalThis.faceapi === 'undefined') {
            try {
                await carregarScript(base + LOCAL);
            } catch {
                await carregarScript(CDN);
            }
        }
        if (!globalThis.RhFacial) {
            await carregarScript(`${base}assets/js/rh-facial.js`);
        }
    } catch {
        return null;
    }

    return globalThis.RhFacial ?? null;
}

export function lerResposta(resposta) {
    if (typeof resposta === 'string') {
        try {
            return JSON.parse(resposta);
        } catch {
            return { success: false, message: 'Resposta inesperada do servidor.' };
        }
    }

    return resposta ?? {};
}
