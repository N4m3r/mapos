// Carrega o reconhecimento facial sob demanda: face-api (global faceapi) e a
// camada assets/js/rh-facial.js (global RhFacial). Tudo servido daqui
// (assets/vendor/face-api/, a CSP não libera CDN). Se não carregar, devolve
// null e o ponto segue só com selfie e GPS.

const LOCAL = 'assets/vendor/face-api/face-api.min.js';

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
            await carregarScript(base + LOCAL);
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
