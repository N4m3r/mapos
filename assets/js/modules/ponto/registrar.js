// Registrar ponto (views/ponto/registrar.php): relógio, selfie, GPS com
// geofence, vínculo com OS/projeto e reconhecimento facial opcional. A batida
// vai por POST (CSRF) para ponto/registrar e a lista do dia é atualizada na hora.

import { carregarFacial } from '../../lib/facial.js';
import { ErroHttp, post } from '../../lib/http.js';
import { criarIcone } from '../../lib/icone.js';
import { mostrarToast } from '../../lib/toast.js';

/** Distância em metros entre dois pontos (fórmula de haversine). */
export function distanciaEmMetros(la1, lo1, la2, lo2) {
    const R = 6371000;
    const dLa = ((la2 - la1) * Math.PI) / 180;
    const dLo = ((lo2 - lo1) * Math.PI) / 180;
    const a = Math.sin(dLa / 2) ** 2 + Math.cos((la1 * Math.PI) / 180) * Math.cos((la2 * Math.PI) / 180) * Math.sin(dLo / 2) ** 2;

    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

/** Dentro do raio da unidade? null quando a unidade não tem coordenadas. */
export function dentroDoRaio(lat, lng, unidade) {
    const ulat = parseFloat(unidade.lat);
    const ulng = parseFloat(unidade.lng);
    if (Number.isNaN(ulat) || Number.isNaN(ulng)) {
        return null;
    }
    const raio = parseInt(unidade.raio || '150', 10);

    return { dentro: distanciaEmMetros(lat, lng, ulat, ulng) <= raio, distancia: distanciaEmMetros(lat, lng, ulat, ulng) };
}

export default function iniciar(raiz, { enviar = post } = {}) {
    const $ = (id) => raiz.querySelector(`#${id}`);
    const cfg = JSON.parse(raiz.dataset.config);
    const rotulos = cfg.rotulos;
    const geo = { lat: null, lng: null, ok: null };
    let refDescriptor = null;
    let faceScore = null;
    let camOk = false;
    let Facial = null;

    const toast = (mensagem, variante) => mostrarToast({ mensagem, variante: variante === 'error' ? 'danger' : 'success' });
    const selo = (el, variante, icone, texto) => {
        el.className = `inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-caption font-medium ${variante === 'ok' ? 'bg-success-soft text-success-ink' : variante === 'warn' ? 'bg-warning-soft text-warning-ink' : 'bg-neutral-soft text-neutral-ink'}`;
        el.replaceChildren(criarIcone(icone, 'size-4'), document.createTextNode(texto));
    };
    const setGeo = (variante, texto) => selo($('geo-badge'), variante, 'map-pin', texto);
    const setFace = (variante, texto) => selo($('face-badge'), variante, 'user', `Facial: ${texto}`);

    // ---- Relógio ----
    const relogio = () => {
        const d = new Date();
        $('relogio').textContent = `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
        $('data-hoje').textContent = d.toLocaleDateString('pt-BR', { weekday: 'long', day: '2-digit', month: 'long' });
    };
    relogio();
    setInterval(relogio, 20000);

    // ---- Câmera ----
    const video = $('cam');
    const canvas = $('canvas');
    const semCamera = () => {
        camOk = false;
        video.hidden = true;
        $('cam-off').hidden = false;
        setFace('off', 'sem câmera');
    };
    if (navigator.mediaDevices?.getUserMedia) {
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 480, height: 640 }, audio: false })
            .then((stream) => { video.srcObject = stream; camOk = true; })
            .catch(semCamera);
    } else {
        semCamera();
    }
    const capturarSelfie = () => {
        if (!camOk || !video.videoWidth) {
            return null;
        }
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

        return canvas.toDataURL('image/jpeg', 0.8);
    };

    // ---- GPS e geofence ----
    const selUnidade = $('unidade');
    const selOs = $('os-vinculo');
    const selObra = $('obra-vinculo');
    const osSel = () => selOs?.value || '';
    const obraSel = () => selObra?.value || '';

    function avaliarGeofence() {
        if (!selUnidade || geo.lat === null) {
            setGeo('', 'GPS obtido');

            return;
        }
        const o = selUnidade.options[selUnidade.selectedIndex];
        const r = dentroDoRaio(geo.lat, geo.lng, { lat: o.dataset.lat, lng: o.dataset.lng, raio: o.dataset.raio });
        if (r === null) {
            setGeo('', 'GPS obtido (unidade sem geofence)');
            geo.ok = null;

            return;
        }
        geo.ok = r.dentro;
        setGeo(r.dentro ? 'ok' : 'warn', `${r.dentro ? 'Dentro' : 'Fora'} da área (${Math.round(r.distancia)}m)`);
    }
    function atualizarGeo() {
        if (!navigator.geolocation) {
            setGeo('warn', 'GPS indisponível');

            return;
        }
        navigator.geolocation.getCurrentPosition((pos) => {
            geo.lat = pos.coords.latitude;
            geo.lng = pos.coords.longitude;
            avaliarGeofence();
        }, () => setGeo('warn', 'Sem permissão de localização'), { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 });
    }
    atualizarGeo();
    selUnidade?.addEventListener('change', avaliarGeofence);

    // OS e projeto são mutuamente exclusivos: escolher um limpa o outro.
    selOs?.addEventListener('change', () => {
        if (selOs.value && selObra) {
            selObra.value = '';
        }
        if (selUnidade) {
            selUnidade.disabled = Boolean(selOs.value);
        }
        if (selOs.value) {
            setGeo('ok', `Atendimento OS #${selOs.value}: local registrado como prova`);
        } else {
            avaliarGeofence();
        }
    });
    selObra?.addEventListener('change', () => { if (selObra.value && selOs) { selOs.value = ''; } });

    // ---- Facial (assíncrono, não bloqueia a tela) ----
    (async () => {
        try {
            Facial = await carregarFacial(cfg.baseUrl);
            if (!Facial || !(await Facial.init(cfg.modelsUrl, cfg.modelsCdn))) {
                setFace('off', cfg.faceObrigatorio ? 'indisponível' : 'opcional');

                return;
            }
            const resp = await fetch(cfg.descriptorUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            const j = await resp.json();
            if (j.success && j.tem_biometria) {
                refDescriptor = j.descriptor;
                setFace('warn', 'pronto');
            } else {
                setFace('off', 'sem cadastro');
            }
        } catch {
            setFace('off', 'indisponível');
        }
    })();

    async function avaliarFace() {
        faceScore = null;
        if (!Facial?.isReady() || !refDescriptor || !camOk) {
            return;
        }
        const desc = await Facial.getDescriptor(video);
        if (!desc) {
            setFace('warn', 'rosto não detectado');

            return;
        }
        faceScore = Facial.compare(refDescriptor, desc);
        setFace(faceScore >= cfg.faceScoreMinimo ? 'ok' : 'warn', `${faceScore >= cfg.faceScoreMinimo ? 'confere' : 'baixa'} (${faceScore.toFixed(2)})`);
    }

    // ---- Bater ponto ----
    const btn = $('btn-bater');
    const btnSaida = $('btn-saida');
    const rotuloBotao = (el, texto) => el.replaceChildren(criarIcone('circle-check', 'size-5'), document.createTextNode(` ${texto}`));

    function adicionarBatida(tipo, hora, fora, osId) {
        $('sem-batidas')?.remove();
        const linha = document.createElement('div');
        linha.className = `flex items-center justify-between gap-2 rounded-lg border bg-surface px-3 py-2.5 text-body-md ${fora ? 'border-warning' : 'border-border'}`;
        const esq = document.createElement('span');
        esq.className = 'text-text';
        esq.textContent = rotulos[tipo] || tipo;
        if (osId || fora) {
            const s = document.createElement('small');
            s.className = 'ml-2 text-caption text-muted';
            s.textContent = osId ? `OS #${String(osId).padStart(4, '0')}` : 'fora da área';
            esq.append(s);
        }
        if (geo.lat !== null) {
            const a = document.createElement('a');
            a.href = `https://www.google.com/maps?q=${geo.lat},${geo.lng}`;
            a.target = '_blank';
            a.rel = 'noopener';
            a.title = 'Ver no mapa';
            a.className = 'ml-2 inline-flex align-middle text-muted';
            a.append(criarIcone('map-pin', 'size-4'));
            esq.append(a);
        }
        const h = document.createElement('strong');
        h.className = 'text-label-md text-text';
        h.textContent = hora;
        linha.append(esq, h);
        $('lista-batidas').append(linha);
    }

    async function executarBatida(tipo, botao) {
        botao.disabled = true;
        atualizarGeo();
        await avaliarFace();

        if (cfg.faceObrigatorio && (faceScore === null || faceScore < cfg.faceScoreMinimo)) {
            toast('Reconhecimento facial obrigatório e não confirmado. Ajuste a iluminação e tente novamente.', 'error');
            botao.disabled = false;

            return;
        }
        if (cfg.geofenceObrigatorio && !osSel() && !obraSel() && geo.ok === false) {
            toast('Você está fora da área permitida. Aproxime-se do local.', 'error');
            botao.disabled = false;

            return;
        }

        const dados = new FormData();
        dados.append('tipo', tipo);
        const selfie = capturarSelfie();
        if (selfie) {
            dados.append('foto', selfie);
        }
        if (geo.lat !== null) {
            dados.append('latitude', geo.lat);
            dados.append('longitude', geo.lng);
        }
        if (faceScore !== null) {
            dados.append('face_score', faceScore.toFixed(4));
        }
        if (osSel()) {
            dados.append('os_id', osSel());
        } else if (obraSel()) {
            dados.append('obra_id', obraSel());
        } else if (selUnidade) {
            dados.append('unidade_id', selUnidade.value);
        }

        try {
            const j = await enviar(cfg.registrarUrl, dados);
            if (j.success) {
                adicionarBatida(tipo, j.hora, j.fora_area, j.os_id);
                if (j.proximo_tipo) {
                    btn.dataset.tipo = j.proximo_tipo;
                    rotuloBotao(btn, `Registrar ${rotulos[j.proximo_tipo] || 'Entrada'}`);
                    $('proximo-tipo-label').textContent = rotulos[j.proximo_tipo] || 'Entrada';
                }
                toast(j.message, 'success');
            } else {
                toast(j.message || 'Erro ao registrar.', 'error');
            }
        } catch (falha) {
            toast(falha instanceof ErroHttp && falha.corpo?.message ? falha.corpo.message : 'Falha de conexão ao registrar o ponto.', 'error');
        }
        botao.disabled = false;
    }

    btn.addEventListener('click', () => executarBatida(btn.dataset.tipo, btn));
    btnSaida?.addEventListener('click', () => executarBatida('saida', btnSaida));
}
