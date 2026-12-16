// Rastreio de localização do técnico em tempo real.
//
// Enquanto houver atendimento ativo (check-in aberto) na OS aberta na tela, o
// aparelho envia a posição GPS a cada ~15 s para Tecnico::registrar_localizacao.
// O GPS só é acionado durante o atendimento (privacidade e bateria). Reavalia o
// status no servidor a cada 20 s, sem GPS.

import { post } from '../../lib/http.js';
import { urlDe } from '../checkin/base.js';

const INTERVALO_STATUS = 20000;
const INTERVALO_PING = 15000;

export default function iniciar(osId) {
    let vigia = null;
    let posicao = null;
    let ultimo = 0;

    const bateria = async () => {
        try {
            const b = await navigator.getBattery?.();

            return b ? Math.round((b.level || 0) * 100) : '';
        } catch {
            return '';
        }
    };

    async function enviarPing() {
        if (!posicao) {
            return;
        }
        ultimo = Date.now();
        try {
            const r = await post(urlDe('tecnico/registrar_localizacao'), {
                os_id: osId,
                latitude: posicao.latitude,
                longitude: posicao.longitude,
                precisao: posicao.accuracy ?? '',
                velocidade: posicao.speed ?? '',
                bateria: await bateria(),
            });
            if (r && r.active === false) {
                parar();
            }
        } catch {
            // Mantém o rastreio; tenta no próximo ciclo.
        }
    }

    function ligar() {
        if (vigia !== null || !('geolocation' in navigator)) {
            return;
        }
        vigia = navigator.geolocation.watchPosition((p) => {
            posicao = p.coords;
            if (Date.now() - ultimo >= INTERVALO_PING) {
                enviarPing();
            }
        }, () => {}, { enableHighAccuracy: true, maximumAge: 10000, timeout: 20000 });
    }

    function parar() {
        if (vigia !== null) {
            navigator.geolocation.clearWatch(vigia);
            vigia = null;
        }
    }

    async function checar() {
        try {
            const r = await post(urlDe('checkin/status'), { os_id: osId });
            if (r?.success && r.em_atendimento) {
                ligar();
            } else {
                parar();
            }
        } catch {
            // Sem rede: mantém o estado atual.
        }
    }

    checar();
    setInterval(checar, INTERVALO_STATUS);
    setInterval(() => {
        if (vigia !== null && posicao && Date.now() - ultimo >= INTERVALO_PING) {
            enviarPing();
        }
    }, INTERVALO_PING);
}
