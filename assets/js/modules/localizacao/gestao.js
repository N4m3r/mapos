// Gestão do técnico no mapa (views/localizacao/gestao.php): tempo real e percurso
// histórico sobre Leaflet (script clássico carregado pela view), com OS do dia,
// replay, heatmap simples e exportação GPX/KML. O texto vindo do servidor passa
// por escapar() antes de entrar nos popups.

import { criarIcone } from '../../lib/icone.js';
import { mostrarToast } from '../../lib/toast.js';

/** GET JSON com a API de callbacks (done/fail/always) que o código do mapa usa. */
function ajax({ url, data, timeout }) {
    const cb = { done: [], fail: [], always: [] };
    const externo = new URL(url, window.location.href).origin !== window.location.origin;
    const qs = data ? (url.includes('?') ? '&' : '?') + new URLSearchParams(data).toString() : '';
    const ctrl = new AbortController();
    const espera = timeout ? setTimeout(() => ctrl.abort(), timeout) : null;
    fetch(url + qs, {
        credentials: externo ? 'omit' : 'same-origin',
        headers: externo ? {} : { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        signal: ctrl.signal,
    })
        .then((r) => (r.ok ? r.json() : Promise.reject(r)))
        .then((j) => cb.done.forEach((f) => f(j)))
        .catch((e) => cb.fail.forEach((f) => f(e)))
        .finally(() => { clearTimeout(espera); cb.always.forEach((f) => f()); });
    const api = {
        done(f) { cb.done.push(f); return api; },
        fail(f) { cb.fail.push(f); return api; },
        always(f) { cb.always.push(f); return api; },
    };

    return api;
}

const aviso = (mensagem) => mostrarToast({ mensagem, variante: 'warning' });

export default function iniciar(raiz) {
    'use strict';

    var BASE = raiz.dataset.base;

    /* ===================== HELPERS ===================== */
    function escapar(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function pad(n) { return ('000' + n).slice(-4); }
    function fmtDist(m) { return (m >= 1000) ? (m / 1000).toFixed(2) + ' km' : Math.round(m) + ' m'; }
    function fmtHora(dt) {
        if (!dt) { return ''; }
        var p = dt.split(' ');
        return p.length > 1 ? p[1].substring(0, 5) : dt;
    }
    function haversine(lat1, lon1, lat2, lon2) {
        var R = 6371000, tr = Math.PI / 180;
        var dLat = (lat2 - lat1) * tr, dLon = (lon2 - lon1) * tr;
        var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(lat1 * tr) * Math.cos(lat2 * tr) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    /* ===================== ABA TEMPO REAL ===================== */
    var TempoReal = (function () {
        var ENDPOINT = BASE + 'index.php/localizacao/tecnicos_ativos?minutos=30';
        var REFRESH_MS = 10000;
        var ultimaOk = 0, emVoo = false, tickTimer = null;

        var mapa = null;
        var marcadores = {}; // usuarios_id -> L.marker
        var primeiraCarga = true;
        var timer = null;
        var ultimaLista = [];
        var filtroTecnico = '';

        // Cor do técnico conforme frescor do sinal e status.
        function corTecnico(t) {
            if (t.ha_minutos != null && t.ha_minutos > 15) { return '#c0392b'; }
            if (t.ha_minutos != null && t.ha_minutos > 5) { return '#e67e22'; }
            return t.status === 'atendimento' ? '#27ae60' : '#2980b9';
        }

        // Cor pela CSSOM: atributo style no HTML montado é bloqueado pela CSP.
        function bolinhaDoTecnico(cor) {
            var bolinha = document.createElement('div');
            bolinha.className = 'size-[18px] rounded-full border-[3px] border-surface shadow-elev-2';
            bolinha.style.background = cor;
            return bolinha;
        }

        function iconeTecnico(t) {
            return L.divIcon({
                className: 'tec-icon',
                html: bolinhaDoTecnico(corTecnico(t)),
                iconSize: [18, 18],
                iconAnchor: [9, 9],
                popupAnchor: [0, -10]
            });
        }

        function popupHtml(t) {
            var html = '<div class="mb-1 text-body-md font-bold text-text">' + escapar(t.nome || 'Técnico') + '</div>';
            var st = (t.ha_minutos != null && t.ha_minutos > 15) ? 'Sem sinal'
                   : (t.status === 'atendimento' ? 'Em atendimento' : 'Em deslocamento');
            html += '<div class="text-caption text-text"><b>Status:</b> ' + st + '</div>';
            if (t.os_id) {
                html += '<div class="text-caption text-text"><b>OS:</b> #' + pad(t.os_id) +
                        (t.os_status ? ' (' + escapar(t.os_status) + ')' : '') + '</div>';
            }
            if (t.cliente) {
                html += '<div class="text-caption text-text"><b>Cliente:</b> ' + escapar(t.cliente) + '</div>';
            }
            if (t.velocidade != null) {
                html += '<div class="text-caption text-text"><b>Velocidade:</b> ' + Math.round(t.velocidade * 3.6) + ' km/h</div>';
            }
            if (t.bateria != null) {
                html += '<div class="text-caption text-text"><b>Bateria:</b> ' + t.bateria + '%</div>';
            }
            if (t.precisao != null) {
                html += '<div class="text-caption text-text"><b>Precisão:</b> ~' + Math.round(t.precisao) + ' m</div>';
            }
            var quando = (t.ha_minutos != null)
                ? (t.ha_minutos <= 0 ? 'agora mesmo' : 'há ' + t.ha_minutos + ' min')
                : (t.data_hora || '');
            html += '<div class="mt-1 text-caption text-muted">Última posição: ' + quando + '</div>';
            html += '<div class="mt-1.5 flex flex-wrap gap-1.5">';
            if (t.os_id) {
                html += '<a class="inline-flex min-h-8 items-center rounded-md border border-input px-2 text-caption text-text no-underline hover:bg-surface-subtle" href="' + BASE +
                        'index.php/os/visualizar/' + t.os_id + '" target="_blank">Abrir OS</a>';
            }
            html += '<a class="inline-flex min-h-8 items-center rounded-md border border-input px-2 text-caption text-text no-underline hover:bg-surface-subtle" href="#" data-percurso-hoje="' + parseInt(t.usuarios_id, 10) + '">Percurso de hoje</a>';
            html += '</div>';
            return html;
        }

        function atualizarMapa(tecnicos) {
            if (filtroTecnico) {
                tecnicos = tecnicos.filter(function (t) { return String(t.usuarios_id) === filtroTecnico; });
            }

            var vistos = {};
            var bounds = [];
            var inativos = 0;

            tecnicos.forEach(function (t) {
                var id = t.usuarios_id;
                var latlng = [t.latitude, t.longitude];
                vistos[id] = true;
                bounds.push(latlng);
                if (t.ha_minutos != null && t.ha_minutos > 15) { inativos++; }

                if (marcadores[id]) {
                    marcadores[id].setLatLng(latlng);
                    marcadores[id].setIcon(iconeTecnico(t));
                    marcadores[id].setPopupContent(popupHtml(t));
                } else {
                    marcadores[id] = L.marker(latlng, { icon: iconeTecnico(t) }).addTo(mapa).bindPopup(popupHtml(t));
                    marcadores[id].bindTooltip(t.nome || 'Técnico', { permanent: false, direction: 'top' });
                }
            });

            Object.keys(marcadores).forEach(function (id) {
                if (!vistos[id]) {
                    mapa.removeLayer(marcadores[id]);
                    delete marcadores[id];
                }
            });

            document.getElementById('loc-total').textContent = tecnicos.length;
            document.getElementById('loc-vazio').style.display = tecnicos.length ? 'none' : 'block';
            document.getElementById('loc-inativos').textContent = inativos ? ('⚠ ' + inativos + ' sem sinal recente') : '';

            if (primeiraCarga && bounds.length) {
                enquadrar();
                primeiraCarga = false;
            }
        }

        function enquadrar() {
            var pts = [];
            Object.keys(marcadores).forEach(function (id) { pts.push(marcadores[id].getLatLng()); });
            if (pts.length === 1) {
                mapa.setView(pts[0], 15);
            } else if (pts.length > 1) {
                mapa.fitBounds(L.latLngBounds(pts).pad(0.2));
            }
        }

        function textoAtualizado() {
            var el = document.getElementById('loc-atualizado');
            if (!el || !ultimaOk) { return; }
            var s = Math.max(0, Math.round((Date.now() - ultimaOk) / 1000));
            el.textContent = 'atualizado há ' + (s < 60 ? s + 's' : Math.floor(s / 60) + ' min');
        }

        function carregar() {
            if (emVoo) { return; }
            emVoo = true;
            ajax({ url: ENDPOINT + '&_=' + Date.now() })
                .done(function (r) {
                    if (r && r.success) {
                        ultimaLista = r.tecnicos || [];
                        atualizarMapa(ultimaLista);
                        ultimaOk = Date.now();
                        textoAtualizado();
                    }
                })
                .always(function () { emVoo = false; });
        }

        function agendar() {
            if (timer) { clearInterval(timer); timer = null; }
            if (tickTimer) { clearInterval(tickTimer); tickTimer = null; }
            if (document.getElementById('loc-auto').checked && !document.hidden) {
                timer = setInterval(carregar, REFRESH_MS);
                tickTimer = setInterval(textoAtualizado, 1000);
            }
        }

        document.addEventListener('visibilitychange', function () {
            if (!mapa) { return; }
            agendar();
            if (!document.hidden) { carregar(); }
        });

        function init() {
            if (mapa) { return; }
            mapa = L.map('mapa-tecnicos').setView([-14.235, -51.925], 4);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19, attribution: '&copy; OpenStreetMap'
            }).addTo(mapa);

            document.getElementById('loc-refresh').addEventListener('click', carregar);
            document.getElementById('loc-fit').addEventListener('click', enquadrar);
            document.getElementById('loc-auto').addEventListener('change', agendar);
            document.getElementById('loc-tecnico').addEventListener('change', function () {
                filtroTecnico = this.value;
                primeiraCarga = true;
                atualizarMapa(ultimaLista);
            });

            carregar();
            agendar();
        }

        return {
            init: init,
            refresh: function () { if (mapa) { mapa.invalidateSize(); } }
        };
    })();

    /* ===================== ABA PERCURSO ===================== */
    var Percurso = (function () {
        var ENDPOINT = BASE + 'index.php/localizacao/trajeto_dados';
        var ENDPOINT_OS = BASE + 'index.php/localizacao/os_do_dia';
        var EXPORT = BASE + 'index.php/localizacao/exportar_trajeto';
        var OSRM = 'https://router.project-osrm.org/route/v1/driving/';
        var CORES = ['#2D335B', '#e74c3c', '#27ae60', '#e67e22', '#8e44ad', '#16a085', '#c0392b', '#2980b9'];
        var LONGE_M = 100; // limiar para "atendida longe do local"

        var mapa = null;
        var camada = null;     // percurso GPS
        var camadaOs = null;   // pinos das OS + rota planejada
        var camadaHeat = null; // heatmap
        var ultimoFiltro = null;
        var ultimoTrajeto = null; // { segmentos, total_pontos, distancia_total }
        var ultimaOsDia = null;   // array de OS
        var ordemOtimizada = null; // array de idOs (roteiro sugerido) ou null
        var pinosOs = {};

        // Replay
        var replayPts = [];    // pontos concatenados ordenados por tempo
        var replayMarker = null;
        var replayTimer = null;
        var replayIdx = 0;

        function osIcon(numero, seq) {
            var label = seq != null ? seq : numero;
            return L.divIcon({
                className: 'os-pin',
                html: '<div class="flex size-[26px] -rotate-45 items-center justify-center rounded-[50%_50%_50%_0] border-2 border-surface bg-progress text-micro-cap font-bold text-on-dark shadow-elev-2"><span class="rotate-45">' + label + '</span></div>',
                iconSize: [26, 26], iconAnchor: [13, 26], popupAnchor: [0, -24]
            });
        }

        /* -------- desenho do percurso GPS -------- */
        function desenharTrajeto() {
            camada.clearLayers();
            if (!ultimoTrajeto) { return; }
            var segmentos = ultimoTrajeto.segmentos || [];
            var legendaHtml = '';

            segmentos.forEach(function (seg, idx) {
                var cor = CORES[idx % CORES.length];
                var latlngs = seg.pontos.map(function (p) { return [p.latitude, p.longitude]; });

                if (latlngs.length >= 2) {
                    L.polyline(latlngs, { color: cor, weight: 4, opacity: 0.8 }).addTo(camada);
                }
                seg.pontos.forEach(function (p) {
                    L.circleMarker([p.latitude, p.longitude], {
                        radius: 3, color: cor, fillColor: cor, fillOpacity: 0.9, weight: 1
                    }).addTo(camada).bindTooltip(fmtHora(p.data_hora), { direction: 'top' });
                });
                if (latlngs.length) {
                    var ini = seg.pontos[0], fim = seg.pontos[seg.pontos.length - 1];
                    var infoOs = seg.os_id ? ('OS #' + pad(seg.os_id) + (seg.cliente ? ' — ' + escapar(seg.cliente) : '')) : 'Atendimento';
                    L.marker([ini.latitude, ini.longitude]).addTo(camada)
                        .bindPopup('<b>Início</b><br>' + infoOs + '<br>' + escapar(fmtHora(ini.data_hora)) +
                                   '<br>Distância: ' + fmtDist(seg.distancia_m));
                    if (seg.pontos.length > 1) {
                        L.circleMarker([fim.latitude, fim.longitude], {
                            radius: 6, color: '#c0392b', fillColor: '#e74c3c', fillOpacity: 1, weight: 2
                        }).addTo(camada).bindPopup('<b>Fim</b><br>' + infoOs + '<br>' + escapar(fmtHora(fim.data_hora)));
                    }
                }
                legendaHtml += '<div><span class="mr-1 inline-block size-3 rounded-xs align-middle" data-cor="' + cor + '"></span>' +
                    (seg.os_id ? 'OS #' + pad(seg.os_id) : 'Atendimento') +
                    (seg.cliente ? ' — ' + escapar(seg.cliente) : '') +
                    ' &middot; ' + escapar(fmtHora(seg.inicio)) + '–' + escapar(fmtHora(seg.fim)) +
                    ' &middot; ' + fmtDist(seg.distancia_m) + ' &middot; ' + seg.total_pontos + ' pts</div>';
            });
            var legenda = document.getElementById('traj-legenda');
            legenda.innerHTML = legendaHtml;
            legenda.querySelectorAll('[data-cor]').forEach(function (el) { el.style.background = el.dataset.cor; });
        }

        // Mapa auxiliar: os_id -> primeiro ponto real do atendimento (do trajeto).
        function pontosRealPorOs() {
            var map = {};
            if (!ultimoTrajeto) { return map; }
            (ultimoTrajeto.segmentos || []).forEach(function (seg) {
                if (seg.os_id && seg.pontos && seg.pontos.length) {
                    map[seg.os_id] = seg.pontos[0];
                }
            });
            return map;
        }

        /* -------- OS do dia: pinos + cards -------- */
        function desenharOsDoDia() {
            camadaOs.clearLayers();
            pinosOs = {};

            var contador = document.getElementById('os-dia-contador');
            var elLista = document.getElementById('os-dia-lista');
            var elVazio = document.getElementById('os-dia-vazio');
            var lista = ultimaOsDia || [];

            contador.textContent = lista.length ? '(' + lista.length + ')' : '';

            if (!lista.length) {
                elLista.innerHTML = '';
                elVazio.textContent = 'Nenhuma OS atribuída a este técnico no período.';
                elVazio.style.display = 'block';
                document.getElementById('traj-otimizar').disabled = true;
                return;
            }
            elVazio.style.display = 'none';

            // Ordena conforme roteiro otimizado, se houver.
            if (ordemOtimizada) {
                var pos = {};
                ordemOtimizada.forEach(function (id, i) { pos[id] = i; });
                lista = lista.slice().sort(function (a, b) {
                    var pa = pos[a.idOs] != null ? pos[a.idOs] : 999;
                    var pb = pos[b.idOs] != null ? pos[b.idOs] : 999;
                    return pa - pb;
                });
            }

            var realPorOs = pontosRealPorOs();
            var comCoord = [];
            var cards = '';

            lista.forEach(function (os, i) {
                var temCoord = (os.latitude != null && os.longitude != null);
                var visitou = !!realPorOs[os.idOs];
                var seq = ordemOtimizada ? (i + 1) : null;

                // Distância planejado × realizado.
                var distReal = null;
                if (temCoord && visitou) {
                    var pr = realPorOs[os.idOs];
                    distReal = haversine(os.latitude, os.longitude, pr.latitude, pr.longitude);
                }

                if (temCoord) {
                    var m = L.marker([os.latitude, os.longitude], { icon: osIcon(os.idOs, seq) })
                        .addTo(camadaOs)
                        .bindPopup('<b>OS #' + pad(os.idOs) + '</b>' +
                            (os.status ? ' <span class="text-muted">(' + escapar(os.status) + ')</span>' : '') +
                            (os.cliente ? '<br>' + escapar(os.cliente) : '') +
                            (os.endereco ? '<br><span class="text-muted">' + escapar(os.endereco) + '</span>' : '') +
                            (distReal != null ? '<br><span class="text-warning-ink">Atendida a ' + fmtDist(distReal) + ' do local</span>' : '') +
                            '<br><a class="mt-1.5 inline-flex min-h-8 items-center rounded-md border border-input px-2 text-caption text-text no-underline hover:bg-surface-subtle" href="' + BASE +
                            'index.php/os/visualizar/' + os.idOs + '" target="_blank">Abrir OS</a>');
                    pinosOs[os.idOs] = m;
                    comCoord.push({ os: os, latlng: [os.latitude, os.longitude] });
                }

                var tag = '';
                if (!visitou) {
                    tag = '<span class="mt-1 inline-block rounded-full px-1.5 text-micro-cap bg-danger-soft text-danger-ink">sem visita</span>';
                } else if (distReal != null && distReal > LONGE_M) {
                    tag = '<span class="mt-1 inline-block rounded-full px-1.5 text-micro-cap bg-warning-soft text-warning-ink">atendida a ' + fmtDist(distReal) + '</span>';
                } else if (visitou) {
                    tag = '<span class="mt-1 inline-block rounded-full px-1.5 text-micro-cap bg-success-soft text-success-ink">visitada</span>';
                }
                if (!temCoord) {
                    tag += ' <span class="mt-1 inline-block rounded-full px-1.5 text-micro-cap bg-neutral-soft text-neutral-ink">sem local</span>';
                }

                cards += '<div class="cursor-pointer rounded-md border border-l-4 border-border p-2 hover:bg-surface-subtle" data-os="' + os.idOs + '" data-cor="' +
                    (visitou ? '#27ae60' : (temCoord ? '#8e44ad' : '#bbb')) + '">' +
                    '<div class="flex items-center justify-between gap-1.5">' +
                        '<span class="text-label-md text-text">' + (seq != null ? '<span class="mr-1 inline-flex size-5 items-center justify-center rounded-full bg-progress text-micro-cap text-on-dark">' + seq + '</span>' : '') + '#' + pad(os.idOs) + '</span>' +
                        '<span class="text-caption font-semibold text-progress-ink">' + escapar(fmtAgenda(os)) + '</span>' +
                    '</div>' +
                    (os.status ? '<div><span class="rounded-full bg-neutral-soft px-2 text-micro-cap text-neutral-ink">' + escapar(os.status) + '</span></div>' : '') +
                    (os.cliente ? '<div class="mt-0.5 text-body-md text-text">' + escapar(os.cliente) + '</div>' : '') +
                    (os.endereco ? '<div class="text-caption text-muted">' + escapar(os.endereco) + '</div>' : '') +
                    (tag ? '<div>' + tag + '</div>' : '') +
                    '</div>';
            });
            elLista.innerHTML = cards;
            elLista.querySelectorAll('[data-cor]').forEach(function (el) { el.style.borderLeftColor = el.dataset.cor; });

            Array.prototype.forEach.call(elLista.querySelectorAll('.os-card'), function (card) {
                card.addEventListener('click', function () {
                    var m = pinosOs[card.getAttribute('data-os')];
                    if (m) { mapa.setView(m.getLatLng(), Math.max(mapa.getZoom(), 15)); m.openPopup(); }
                });
            });

            document.getElementById('traj-otimizar').disabled = comCoord.length < 2;

            desenharRotaPlanejada(comCoord);
        }

        function fmtAgenda(os) {
            var dt = os.agendamento || os.data_inicial;
            if (!dt) { return ''; }
            var p = dt.split(' ');
            if (p.length > 1 && p[1].substring(0, 5) !== '00:00') { return p[1].substring(0, 5); }
            var d = p[0].split('-');
            return d.length === 3 ? d[2] + '/' + d[1] : dt;
        }

        function desenharRotaPlanejada(comCoord) {
            if (!document.getElementById('traj-rota-plan').checked || comCoord.length < 2) { return; }
            var latlngs = comCoord.map(function (c) { return c.latlng; });

            if (document.getElementById('traj-vias').checked) {
                snapVias(latlngs, function (geometria) {
                    L.polyline(geometria || latlngs, { color: '#8e44ad', weight: 3, opacity: 0.75, dashArray: geometria ? null : '8,8' }).addTo(camadaOs);
                });
            } else {
                L.polyline(latlngs, { color: '#8e44ad', weight: 3, opacity: 0.7, dashArray: '8,8' }).addTo(camadaOs);
            }
        }

        // OSRM (best-effort): rota por vias entre os waypoints. Falha → callback(null).
        function snapVias(latlngs, cb) {
            var coords = latlngs.slice(0, 25).map(function (p) { return p[1] + ',' + p[0]; }).join(';');
            ajax({ url: OSRM + coords, data: { overview: 'full', geometries: 'geojson' }, timeout: 8000 })
                .done(function (r) {
                    if (r && r.routes && r.routes[0] && r.routes[0].geometry) {
                        cb(r.routes[0].geometry.coordinates.map(function (c) { return [c[1], c[0]]; }));
                    } else { cb(null); }
                })
                .fail(function () { cb(null); });
        }

        /* -------- Heatmap leve (sem plugin): densidade por sobreposição -------- */
        function desenharHeat() {
            camadaHeat.clearLayers();
            if (!document.getElementById('traj-heat').checked || !ultimoTrajeto) { return; }
            (ultimoTrajeto.segmentos || []).forEach(function (seg) {
                seg.pontos.forEach(function (p) {
                    L.circleMarker([p.latitude, p.longitude], {
                        radius: 16, stroke: false, fillColor: '#e74c3c', fillOpacity: 0.12
                    }).addTo(camadaHeat);
                });
            });
        }

        /* -------- Roteiro otimizado (vizinho mais próximo) -------- */
        function otimizarRoteiro() {
            var lista = (ultimaOsDia || []).filter(function (o) { return o.latitude != null && o.longitude != null; });
            if (lista.length < 2) { return; }

            // Ponto de partida: primeiro ping do técnico, se houver; senão a 1ª OS.
            var partida = null;
            if (ultimoTrajeto && ultimoTrajeto.segmentos && ultimoTrajeto.segmentos.length) {
                var pts = ultimoTrajeto.segmentos[0].pontos;
                if (pts && pts.length) { partida = { latitude: pts[0].latitude, longitude: pts[0].longitude }; }
            }
            var restantes = lista.slice();
            var ordem = [];
            var atual = partida || restantes[0];
            if (!partida) { ordem.push(restantes[0].idOs); restantes.splice(0, 1); atual = lista[0]; }

            while (restantes.length) {
                var melhor = 0, melhorD = Infinity;
                for (var i = 0; i < restantes.length; i++) {
                    var d = haversine(atual.latitude, atual.longitude, restantes[i].latitude, restantes[i].longitude);
                    if (d < melhorD) { melhorD = d; melhor = i; }
                }
                atual = restantes[melhor];
                ordem.push(atual.idOs);
                restantes.splice(melhor, 1);
            }
            ordemOtimizada = ordem;
            // Força a rota planejada ligada para visualizar o roteiro.
            document.getElementById('traj-rota-plan').checked = true;
            desenharOsDoDia();
            ajustarBounds();
        }

        /* -------- Replay -------- */
        function prepararReplay() {
            pararReplay();
            replayPts = [];
            if (ultimoTrajeto) {
                (ultimoTrajeto.segmentos || []).forEach(function (seg) {
                    seg.pontos.forEach(function (p) { replayPts.push(p); });
                });
            }
            replayPts.sort(function (a, b) { return (a.data_hora || '') < (b.data_hora || '') ? -1 : 1; });

            var barra = document.getElementById('traj-replay');
            var range = document.getElementById('rp-range');
            var btn = document.getElementById('traj-replay-btn');
            if (replayPts.length >= 2) {
                barra.style.display = 'flex';
                range.max = replayPts.length - 1;
                range.value = 0;
                btn.disabled = false;
                posicionarReplay(0);
            } else {
                barra.style.display = 'none';
                btn.disabled = true;
            }
        }

        function posicionarReplay(i) {
            replayIdx = i;
            var p = replayPts[i];
            if (!p) { return; }
            var ll = [p.latitude, p.longitude];
            if (!replayMarker) {
                replayMarker = L.circleMarker(ll, { radius: 8, color: '#000', fillColor: '#f1c40f', fillOpacity: 1, weight: 2 }).addTo(camada);
            } else {
                if (!camada.hasLayer(replayMarker)) { replayMarker.addTo(camada); }
                replayMarker.setLatLng(ll);
            }
            document.getElementById('rp-range').value = i;
            document.getElementById('rp-hora').textContent = fmtHora(p.data_hora) || '—';
        }

        function tocarReplay() {
            if (replayTimer) { pararReplay(); return; }
            if (replayIdx >= replayPts.length - 1) { replayIdx = 0; }
            iconeReplay('pause');
            replayTimer = setInterval(function () {
                if (replayIdx >= replayPts.length - 1) { pararReplay(); return; }
                posicionarReplay(replayIdx + 1);
            }, 250);
        }

        function iconeReplay(nome) {
            var b = document.getElementById('rp-play');
            if (b) { b.replaceChildren(criarIcone(nome, 'size-4')); }
        }

        function pararReplay() {
            if (replayTimer) { clearInterval(replayTimer); replayTimer = null; }
            iconeReplay('play');
        }

        /* -------- KPIs -------- */
        function atualizarKpis() {
            var box = document.getElementById('traj-kpis');
            var osDia = ultimaOsDia || [];
            var real = pontosRealPorOs();
            var visitadas = osDia.filter(function (o) { return real[o.idOs]; }).length;
            var semVisita = osDia.length - visitadas;

            var posicoes = ultimoTrajeto ? (ultimoTrajeto.total_pontos || 0) : 0;
            var distancia = ultimoTrajeto ? (ultimoTrajeto.distancia_total || 0) : 0;

            // Tempo em campo: primeiro → último ping de todos os segmentos.
            var ini = null, fim = null;
            if (ultimoTrajeto) {
                (ultimoTrajeto.segmentos || []).forEach(function (s) {
                    if (s.inicio && (!ini || s.inicio < ini)) { ini = s.inicio; }
                    if (s.fim && (!fim || s.fim > fim)) { fim = s.fim; }
                });
            }
            var tempo = '—';
            if (ini && fim) {
                var ms = (new Date(fim.replace(' ', 'T')) - new Date(ini.replace(' ', 'T')));
                if (ms > 0) {
                    var min = Math.round(ms / 60000);
                    tempo = min >= 60 ? (Math.floor(min / 60) + 'h' + ('0' + (min % 60)).slice(-2)) : (min + ' min');
                }
            }

            document.getElementById('kpi-osdia').textContent = osDia.length;
            document.getElementById('kpi-visitadas').textContent = visitadas;
            document.getElementById('kpi-semvisita').textContent = semVisita;
            document.getElementById('kpi-posicoes').textContent = posicoes;
            document.getElementById('kpi-distancia').textContent = fmtDist(distancia);
            document.getElementById('kpi-tempo').textContent = tempo;

            box.style.display = (osDia.length || posicoes) ? 'flex' : 'none';
        }

        /* -------- render coordenado -------- */
        function ajustarBounds() {
            var pts = [];
            if (ultimoTrajeto) {
                (ultimoTrajeto.segmentos || []).forEach(function (s) {
                    s.pontos.forEach(function (p) { pts.push([p.latitude, p.longitude]); });
                });
            }
            Object.keys(pinosOs).forEach(function (id) { pts.push(pinosOs[id].getLatLng()); });
            if (pts.length) { mapa.fitBounds(L.latLngBounds(pts).pad(0.2)); }
        }

        function render() {
            desenharTrajeto();
            desenharOsDoDia();
            desenharHeat();
            atualizarKpis();
            prepararReplay();

            var resumo = document.getElementById('traj-resumo');
            var vazio = document.getElementById('traj-vazio');
            var temPontos = ultimoTrajeto && (ultimoTrajeto.total_pontos || 0) > 0;
            if (temPontos) {
                resumo.style.display = 'block';
                resumo.innerHTML = '<b>' + (ultimoTrajeto.segmentos || []).length + '</b> atendimento(s) &middot; <b>' +
                    ultimoTrajeto.total_pontos + '</b> posições &middot; distância total <b>' + fmtDist(ultimoTrajeto.distancia_total) + '</b>';
                vazio.style.display = 'none';
            } else {
                resumo.style.display = 'none';
                vazio.style.display = (ultimaOsDia && ultimaOsDia.length) ? 'none' : 'block';
                if (ultimoTrajeto) { vazio.style.display = (ultimaOsDia && ultimaOsDia.length) ? 'none' : 'block'; }
            }
            ajustarBounds();
        }

        function filtrosAtuais() {
            var usuario = document.getElementById('traj-tecnico').value;
            var data = document.getElementById('traj-data').value;
            var dataFim = document.getElementById('traj-data-fim').value;
            var os = document.getElementById('traj-os').value;
            return { usuario_id: usuario, data: data, data_fim: dataFim || data, os_id: os || '' };
        }

        function habilitarExport(ligado) {
            document.getElementById('traj-gpx').disabled = !ligado;
            document.getElementById('traj-kml').disabled = !ligado;
        }

        function buscar() {
            var f = filtrosAtuais();
            if (!f.usuario_id || !f.data) { aviso('Selecione o técnico e a data inicial.'); return; }

            ultimoTrajeto = null;
            ultimaOsDia = null;
            ordemOtimizada = null;

            ajax({ url: ENDPOINT_OS, data: f })
                .done(function (r) { ultimaOsDia = (r && r.success && r.os) ? r.os : []; render(); })
                .fail(function () { ultimaOsDia = []; render(); });

            ajax({ url: ENDPOINT, data: f })
                .done(function (r) {
                    if (r && r.success) {
                        ultimoTrajeto = r;
                        var temPontos = (r.total_pontos || 0) > 0;
                        ultimoFiltro = temPontos ? f : null;
                        habilitarExport(temPontos);
                        render();
                    } else {
                        ultimoTrajeto = { segmentos: [], total_pontos: 0, distancia_total: 0 };
                        habilitarExport(false);
                        render();
                    }
                })
                .fail(function () {
                    ultimoTrajeto = { segmentos: [], total_pontos: 0, distancia_total: 0 };
                    habilitarExport(false);
                    render();
                    aviso('Erro de comunicação ao buscar percurso.');
                });
        }

        function carregarPara(usuarioId, data, dataFim) {
            init();
            document.getElementById('traj-tecnico').value = String(usuarioId);
            if (data) { document.getElementById('traj-data').value = data; }
            document.getElementById('traj-data-fim').value = dataFim || data || document.getElementById('traj-data').value;
            document.getElementById('traj-os').value = '';
            buscar();
        }

        function exportar(formato) {
            if (!ultimoFiltro) { return; }
            var qs = new URLSearchParams({ ...ultimoFiltro, formato: formato }).toString();
            window.location = EXPORT + '?' + qs;
        }

        function init() {
            if (mapa) { return; }
            mapa = L.map('mapa-trajeto').setView([-14.235, -51.925], 4);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19, attribution: '&copy; OpenStreetMap'
            }).addTo(mapa);
            camada = L.layerGroup().addTo(mapa);
            camadaOs = L.layerGroup().addTo(mapa);
            camadaHeat = L.layerGroup().addTo(mapa);

            document.getElementById('traj-buscar').addEventListener('click', buscar);
            document.getElementById('traj-gpx').addEventListener('click', function () { exportar('gpx'); });
            document.getElementById('traj-kml').addEventListener('click', function () { exportar('kml'); });
            document.getElementById('traj-rota-plan').addEventListener('change', function () { desenharOsDoDia(); });
            document.getElementById('traj-vias').addEventListener('change', function () { desenharOsDoDia(); });
            document.getElementById('traj-heat').addEventListener('change', desenharHeat);
            document.getElementById('traj-otimizar').addEventListener('click', otimizarRoteiro);
            document.getElementById('traj-replay-btn').addEventListener('click', function () {
                document.getElementById('traj-replay').scrollIntoView({ block: 'nearest' });
                tocarReplay();
            });
            document.getElementById('rp-play').addEventListener('click', tocarReplay);
            document.getElementById('rp-range').addEventListener('input', function () {
                pararReplay();
                posicionarReplay(parseInt(this.value, 10) || 0);
            });
        }

        return {
            init: init,
            carregarPara: carregarPara,
            refresh: function () { if (mapa) { mapa.invalidateSize(); } }
        };
    })();

    /* ===================== TROCA DE ABAS ===================== */
    var botoes = raiz.querySelectorAll('[data-tab]');
    var panes = {
        'tempo-real': document.getElementById('pane-tempo-real'),
        'percurso': document.getElementById('pane-percurso')
    };

    function abrir(tab) {
        botoes.forEach(function (b) {
            var ativa = b.getAttribute('data-tab') === tab;
            b.setAttribute('aria-selected', String(ativa));
            ['border-azulescuro', 'bg-azulescuro', 'font-semibold', 'text-on-dark'].forEach(function (c) { b.classList.toggle(c, ativa); });
            ['bg-surface', 'text-text', 'border-border'].forEach(function (c) { b.classList.toggle(c, !ativa); });
        });
        Object.keys(panes).forEach(function (k) { panes[k].hidden = k !== tab; });
        if (tab === 'tempo-real') {
            TempoReal.init();
            setTimeout(TempoReal.refresh, 60);
        } else {
            Percurso.init();
            setTimeout(Percurso.refresh, 60);
        }
    }

    botoes.forEach(function (b) {
        b.addEventListener('click', function () { abrir(b.getAttribute('data-tab')); });
    });

    function verPercursoHoje(usuarioId) {
        var hoje = new Date();
        var d = hoje.getFullYear() + '-' + ('0' + (hoje.getMonth() + 1)).slice(-2) + '-' + ('0' + hoje.getDate()).slice(-2);
        abrir('percurso');
        setTimeout(function () { Percurso.carregarPara(usuarioId, d, d); }, 80);
    }
    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('[data-percurso-hoje]');
        if (a) { e.preventDefault(); verPercursoHoje(parseInt(a.getAttribute('data-percurso-hoje'), 10)); }
    });

    TempoReal.init();
    setTimeout(TempoReal.refresh, 200);
}
