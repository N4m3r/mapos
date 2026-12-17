// Modal de unidade: latitude, longitude e raio do geofence do ponto.
// - "Usar minha localização" preenche os campos pelo GPS;
// - com a biblioteca Leaflet (assets/vendor/leaflet/ ou CDN, se a CSP deixar),
//   o mapa deixa marcar o ponto com toque e arrastar o pino; sem ela, os
//   campos continuam valendo;
// - a busca de endereço usa o Nominatim, quando a CSP permite a conexão.

export function coordenadaValida(lat, lng) {
    return Number.isFinite(lat) && Number.isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180;
}

function script(src) {
    return new Promise((ok, erro) => {
        const s = document.createElement('script');
        s.src = src;
        s.addEventListener('load', () => ok());
        s.addEventListener('error', () => erro(new Error(src)));
        document.head.appendChild(s);
    });
}

function css(href) {
    const l = document.createElement('link');
    l.rel = 'stylesheet';
    l.href = href;
    document.head.appendChild(l);
}

async function carregarLeaflet(base) {
    if (globalThis.L) return globalThis.L;
    const origens = [
        [`${base}assets/vendor/leaflet/leaflet.css`, `${base}assets/vendor/leaflet/leaflet.js`],
        ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'],
    ];
    for (const [estilo, codigo] of origens) {
        try {
            css(estilo);
            await script(codigo);
            if (globalThis.L) return globalThis.L;
        } catch { /* tenta a próxima origem */ }
    }

    return null;
}

export default function iniciar(raiz) {
    const dialogo = raiz.querySelector('dialog');
    if (!dialogo) return;
    const campo = (id) => dialogo.querySelector(`#${id}`);
    const lat = campo('u-lat');
    const lng = campo('u-lng');
    const raio = campo('u-raio');
    const alvo = dialogo.querySelector('[data-unidade-mapa]');
    const aviso = dialogo.querySelector('[data-unidade-mapa-aviso]');
    const base = new URL('.', document.baseURI).href;
    let mapa = null;
    let pino = null;
    let circulo = null;
    let L = null;

    const definir = (la, lo, mover = false) => {
        lat.value = Number(la).toFixed(7);
        lng.value = Number(lo).toFixed(7);
        desenhar(mover);
    };

    function desenhar(centralizar) {
        if (!mapa || !L) return;
        const la = parseFloat(lat.value);
        const lo = parseFloat(lng.value);
        if (pino) mapa.removeLayer(pino);
        if (circulo) mapa.removeLayer(circulo);
        pino = null;
        circulo = null;
        if (!coordenadaValida(la, lo)) return;
        pino = L.marker([la, lo], { draggable: true }).addTo(mapa);
        pino.on('dragend', () => { const p = pino.getLatLng(); definir(p.lat, p.lng); });
        circulo = L.circle([la, lo], { radius: parseInt(raio.value || '150', 10) }).addTo(mapa);
        if (centralizar) mapa.setView([la, lo], 17);
    }

    async function abrirMapa() {
        if (!alvo) return;
        L ??= await carregarLeaflet(base);
        if (!L) {
            if (aviso) aviso.hidden = false;
            return;
        }
        if (!mapa) {
            mapa = L.map(alvo);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(mapa);
            mapa.on('click', (e) => definir(e.latlng.lat, e.latlng.lng));
        }
        const la = parseFloat(lat.value);
        const lo = parseFloat(lng.value);
        mapa.setView(coordenadaValida(la, lo) ? [la, lo] : [-14.235, -51.925], coordenadaValida(la, lo) ? 16 : 4);
        desenhar(false);
        setTimeout(() => mapa.invalidateSize(), 150);
    }

    document.addEventListener('click', (e) => {
        if (e.target.closest?.('[data-modal-abrir]')?.dataset.modalAbrir === dialogo.id) {
            setTimeout(abrirMapa, 200);
        }
    });
    dialogo.addEventListener('rh:dados', () => setTimeout(() => desenhar(false), 250));
    raio.addEventListener('input', () => circulo?.setRadius(parseInt(raio.value || '150', 10)));

    dialogo.querySelector('[data-unidade-minha-loc]')?.addEventListener('click', () => {
        if (!navigator.geolocation) return;
        navigator.geolocation.getCurrentPosition(
            (p) => definir(p.coords.latitude, p.coords.longitude, true),
            () => { lat.focus(); },
            { enableHighAccuracy: true },
        );
    });

    dialogo.querySelector('[data-unidade-buscar]')?.addEventListener('click', async () => {
        const q = campo('u-endereco').value.trim();
        if (!q) return;
        try {
            const r = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
            const d = await r.json();
            if (d?.length) definir(parseFloat(d[0].lat), parseFloat(d[0].lon), true);
        } catch { /* sem conexão liberada: o usuário digita as coordenadas */ }
    });
}
