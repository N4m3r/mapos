// Configurar câmera pelo QR (ADR-016) — Área do Técnico (views/tecnico/_provisionar_camera.php).
//
// Lê o QR da etiqueta (BarcodeDetector ou jsQR global), chama provisionamento/iniciar
// e depois provisionamento/passo em sequência até concluir ou parar com uma orientação.

import { criarIcone } from '../../lib/icone.js';
import { carregarJsQR } from '../../lib/jsqr.js';
import { post } from '../../lib/http.js';

/** Serial mais provável de um texto de QR (mesmo critério do servidor). */
export function extrairSerial(txt) {
    const rot = /(?:S\/?N|SERIAL(?:NO)?)\s*[:=]\s*([A-Za-z0-9-]{6,64})/i.exec(txt);
    if (rot) {
        return rot[1].toUpperCase();
    }

    let melhor = '';
    for (let t of txt.split(/[\s,;|{}[\]"'<>]+/)) {
        t = t.replace(/^[:=]+|[:=]+$/g, '');
        if (t.length >= 8 && t.length <= 64 && /[A-Za-z]/.test(t) && /\d/.test(t) && !/^https?:/i.test(t) && t.length > melhor.length) {
            melhor = t;
        }
    }

    return (melhor || txt).toUpperCase();
}

export default function iniciar(raiz, { enviar = post, recarregar = () => window.location.reload() } = {}) {
    const $ = (id) => raiz.querySelector(`#${id}`);
    const modal = $('prov-modal');
    if (!modal) {
        return;
    }
    const cfg = modal.dataset;
    const abrirBtn = $('prov-abrir');
    let stream = null;
    let detector = null;
    let leitorJsQR = null;
    let laco = null;
    let jobId = null;
    let rodando = false;

    const mostrar = (el, sim) => { el.hidden = !sim; };
    const rotuloScan = (icone, texto) => {
        const b = $('prov-scan');
        b.replaceChildren(criarIcone(icone, 'size-5'), document.createTextNode(` ${texto}`));
    };

    function resetar() {
        jobId = null;
        rodando = false;
        mostrar($('prov-form'), true);
        mostrar($('prov-andamento'), false);
        mostrar($('prov-repetir'), false);
        mostrar($('prov-nova'), false);
        $('prov-serial').value = '';
        $('prov-qr').value = '';
        $('prov-ir').disabled = true;
    }

    function beep() {
        try {
            const c = new (window.AudioContext || window.webkitAudioContext)();
            const o = c.createOscillator();
            o.frequency.value = 1100;
            o.connect(c.destination);
            o.start();
            setTimeout(() => { o.stop(); c.close(); }, 110);
        } catch { /* sem áudio */ }
        navigator.vibrate?.(80);
    }

    function pararScan() {
        clearTimeout(laco);
        stream?.getTracks().forEach((t) => t.stop());
        stream = null;
        $('prov-video').hidden = true;
        $('prov-video-dica').hidden = false;
        rotuloScan('camera', 'Abrir câmera');
    }

    function lido(txt) {
        $('prov-qr').value = txt;
        $('prov-serial').value = extrairSerial(txt);
        $('prov-ir').disabled = false;
        beep();
        pararScan();
    }

    function tick() {
        const v = $('prov-video');
        if (!stream) {
            return;
        }
        if (v.readyState >= 2) {
            if (detector) {
                detector.detect(v).then((c) => { if (c?.length && c[0].rawValue) { lido(c[0].rawValue); } }).catch(() => {});
            } else if (leitorJsQR) {
                const cv = $('prov-canvas');
                const w = v.videoWidth;
                const h = v.videoHeight;
                if (w && h) {
                    const esc = Math.min(1, 640 / w);
                    cv.width = Math.round(w * esc);
                    cv.height = Math.round(h * esc);
                    const ctx = cv.getContext('2d', { willReadFrequently: true });
                    ctx.drawImage(v, 0, 0, cv.width, cv.height);
                    const img = ctx.getImageData(0, 0, cv.width, cv.height);
                    const r = leitorJsQR(img.data, img.width, img.height, { inversionAttempts: 'attemptBoth' });
                    if (r?.data) {
                        lido(r.data);
                    }
                }
            }
        }
        if (stream) {
            laco = setTimeout(tick, 180);
        }
    }

    async function iniciarScan() {
        const dica = $('prov-video-dica');
        if (!navigator.mediaDevices?.getUserMedia) {
            dica.textContent = 'Este navegador não abre a câmera. Digite o serial abaixo.';

            return;
        }
        if ('BarcodeDetector' in window) {
            try { detector = new window.BarcodeDetector({ formats: ['qr_code', 'data_matrix'] }); } catch { detector = null; }
        }
        if (!detector) {
            leitorJsQR = await carregarJsQR();
        }
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        } catch {
            dica.textContent = 'Sem acesso à câmera do celular. Libere a permissão ou digite o serial.';

            return;
        }
        const v = $('prov-video');
        v.srcObject = stream;
        v.hidden = false;
        v.play();
        dica.hidden = true;
        rotuloScan('x', 'Fechar câmera');
        tick();
    }

    function pintar(r) {
        const etapas = r.etapas || {};
        const feitas = {};
        (r.log || []).forEach((l) => { if (l.ok) { feitas[l.etapa] = l.msg; } });
        const ol = $('prov-etapas');
        ol.replaceChildren();
        for (const [k, texto] of Object.entries(etapas)) {
            const ok = Boolean(feitas[k]) || r.concluido;
            const agora = !ok && k === r.etapa;
            const erro = agora && r.situacao === 'erro';
            const li = document.createElement('li');
            li.className = `flex items-center gap-2.5 px-1.5 py-2 text-body-md ${agora ? 'font-semibold text-text' : 'text-muted'}`;
            const icone = ok ? 'circle-check' : erro ? 'circle-alert' : agora ? 'loader-circle' : 'circle';
            const cor = ok ? 'text-success-ink' : erro ? 'text-danger-ink' : agora ? 'text-text animate-spin' : 'text-muted';
            li.append(criarIcone(icone, `size-5 ${cor}`));
            const span = document.createElement('span');
            span.textContent = texto;
            li.append(span);
            ol.append(li);
        }
        $('prov-barra').value = r.progresso || 0;
        const msg = $('prov-msg');
        msg.className = `rounded-lg p-3 text-body-md ${r.situacao === 'erro' ? 'bg-danger-soft text-danger-ink' : r.concluido ? 'bg-success-soft text-success-ink' : 'bg-surface-subtle text-text'}`;
        msg.textContent = r.mensagem || '';
        mostrar($('prov-repetir'), r.situacao === 'erro');
        mostrar($('prov-nova'), Boolean(r.concluido || r.situacao === 'erro'));
        if (r.concluido) {
            msg.textContent = `✓ ${r.mensagem || 'Pronto'}${r.ip ? ` — IP ${r.ip}` : ''}${r.canal ? `, canal ${r.canal}` : ''}. Confira a imagem e marque "Configurei".`;
            beep();
        }
    }

    async function proximo() {
        if (!jobId) {
            return;
        }
        rodando = true;
        try {
            const r = await enviar(cfg.passo, { id: jobId });
            pintar(r);
            if (r.situacao === 'andamento' && r.ok !== false) {
                setTimeout(proximo, r.pendente ? 500 : 150);
            } else {
                rodando = false;
            }
        } catch (falha) {
            // celular perdeu sinal / servidor demorou: tenta continuar (o servidor guarda a etapa)
            $('prov-msg').textContent = `Sem resposta do servidor (${falha.status || 'rede'}). Tentando continuar…`;
            setTimeout(proximo, 3000);
        }
    }

    const erroForm = (texto) => {
        const e = $('prov-erro');
        e.textContent = texto;
        e.hidden = texto === '';
    };

    async function comecar() {
        const qr = $('prov-qr').value || $('prov-serial').value;
        if (!qr.trim()) {
            return;
        }
        erroForm('');
        $('prov-ir').disabled = true;
        const sel = $('prov-ponto');
        const nvr = $('prov-nvr');
        try {
            const r = await enviar(cfg.iniciar, { obra_id: cfg.obra, ponto_id: sel.value, nvr_ponto_id: nvr.value, qr });
            if (!r.id) {
                $('prov-ir').disabled = false;
                erroForm(r.mensagem || 'Não foi possível começar.');

                return;
            }
            jobId = r.id;
            mostrar($('prov-form'), false);
            mostrar($('prov-andamento'), true);
            $('prov-camera-nome').textContent = `${sel.options[sel.selectedIndex].text} → ${nvr.options[nvr.selectedIndex].text}`;
            pintar(r);
            proximo();
        } catch {
            $('prov-ir').disabled = false;
            erroForm('Falha na comunicação com o MapOS.');
        }
    }

    modal.addEventListener('close', () => {
        pararScan();
        if (jobId && !$('prov-nova').hidden) {
            recarregar();
        }
    });
    modal.addEventListener('cancel', (evento) => {
        if (rodando) {
            evento.preventDefault();
        }
    });
    abrirBtn?.addEventListener('click', resetar);
    $('prov-scan').addEventListener('click', () => (stream ? pararScan() : iniciarScan()));
    $('prov-serial').addEventListener('input', (evento) => {
        $('prov-qr').value = '';
        $('prov-ir').disabled = evento.target.value.trim().length < 8;
    });
    $('prov-ir').addEventListener('click', comecar);
    $('prov-repetir').addEventListener('click', async () => {
        try {
            const r = await enviar(cfg.repetir, { id: jobId });
            if (r.id) { pintar(r); proximo(); } else { $('prov-msg').textContent = r.mensagem; }
        } catch { $('prov-msg').textContent = 'Falha na comunicação com o MapOS.'; }
    });
    $('prov-nova').addEventListener('click', recarregar);
}
