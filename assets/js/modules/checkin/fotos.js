// Fotos do atendimento: validação, compressão e envio.
//
// A compressão (lado maior 1600 px, orientação EXIF) é do FotoCompacta
// (assets/js/foto-compacta.js, script clássico compartilhado). O envio usa
// XMLHttpRequest só para ter o progresso do upload (fetch não tem). Sem
// internet, a foto vai para a fila offline do aparelho (FilaOffline) e o envio
// responde como sucesso com offline: true.

import { tokenCsrf } from '../../lib/http.js';
import { camposParaFila, semConexao, urlDe } from './base.js';

export const LIMITE_BYTES = 10 * 1024 * 1024;
const TIPOS = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/heic', 'image/heif', 'image/webp'];
const EXTENSOES = ['jpg', 'jpeg', 'png', 'gif', 'heic', 'heif', 'webp'];

/** {valido, erro} para um arquivo escolhido (o MIME pode vir vazio no celular: vale a extensão). */
export function validarArquivo(arquivo) {
    if (arquivo.size > LIMITE_BYTES) {
        return { valido: false, erro: 'A foto é muito grande (máximo 10MB). Tire outra foto.' };
    }
    const extensao = String(arquivo.name || '').split('.').pop().toLowerCase();
    const tipo = String(arquivo.type || '').toLowerCase();
    if (!TIPOS.includes(tipo) && !EXTENSOES.includes(extensao)) {
        return { valido: false, erro: 'Esse arquivo não é uma foto. Use uma imagem JPG, PNG ou HEIC.' };
    }

    return { valido: true };
}

/** Reduz a foto. Devolve o data URL, ou null se não deu para preparar. */
export async function processarImagem(arquivo) {
    if (window.FotoCompacta?.comprimir) {
        try {
            return await window.FotoCompacta.comprimir(arquivo);
        } catch {
            return null;
        }
    }

    // Sem o helper compartilhado, manda a foto como está (já validada).
    return new Promise((resolve) => {
        const leitor = new FileReader();
        leitor.onload = () => resolve(String(leitor.result));
        leitor.onerror = () => resolve(null);
        leitor.readAsDataURL(arquivo);
    });
}

/**
 * Envia uma foto (data URL) para checkin/adicionarFoto.
 * dados: {os_id, checkin_id?, etapa?, foto, descricao?}. opcoes.progresso(fracao).
 * Resolve com o JSON do servidor, ou {success: true, offline: true}.
 * Rejeita com {status, message} em erro HTTP ou de rede sem fila.
 */
export function enviarFoto(dados, { progresso } = {}) {
    const url = urlDe('checkin/adicionarFoto');
    const campos = {
        os_id: dados.os_id,
        foto: dados.foto,
        descricao: dados.descricao || '',
    };
    if (dados.checkin_id) {
        campos.checkin_id = dados.checkin_id;
    }
    if (dados.etapa) {
        campos.etapa = dados.etapa;
    }

    return new Promise((resolve, reject) => {
        const corpo = new URLSearchParams(Object.entries(campos).map(([k, v]) => [k, String(v)]));
        const csrf = tokenCsrf();
        if (csrf) {
            corpo.set(csrf.campo, csrf.valor);
        }

        const xhr = new XMLHttpRequest();
        xhr.open('POST', url);
        xhr.timeout = 120000;
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.upload.addEventListener('progress', (evento) => {
            if (evento.lengthComputable && progresso) {
                progresso(evento.loaded / evento.total);
            }
        });

        const guardar = async () => {
            if (window.FilaOffline) {
                await window.FilaOffline.guardar(url, camposParaFila(campos), `Foto da OS ${dados.os_id}`);
                resolve({ success: true, offline: true });

                return true;
            }

            return false;
        };

        xhr.addEventListener('load', async () => {
            let json = null;
            try {
                json = JSON.parse(xhr.responseText);
            } catch {
                // Resposta que não é JSON (página de erro).
            }
            if (xhr.status >= 200 && xhr.status < 300 && json) {
                resolve(json);
            } else {
                reject({ status: xhr.status, message: json?.message ?? '' });
            }
        });
        const falhaDeRede = async () => {
            if (semConexao(null) || xhr.status === 0) {
                if (await guardar()) {
                    return;
                }
            }
            reject({ status: 0, message: '' });
        };
        xhr.addEventListener('error', falhaDeRede);
        xhr.addEventListener('timeout', falhaDeRede);
        xhr.addEventListener('abort', () => reject({ status: 0, message: 'cancelado' }));

        xhr.send(corpo);
    });
}
