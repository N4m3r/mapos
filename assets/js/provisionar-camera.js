/**
 * Configurar câmera pelo QR (ADR-016) — Área do Técnico.
 * Lê o QR da etiqueta (BarcodeDetector ou jsQR), chama provisionamento/iniciar e depois
 * provisionamento/passo em sequência até concluir ou parar com uma orientação.
 * Requer jQuery + csrf.js (token CSRF automático nas chamadas $.post).
 */
(function () {
    'use strict';
    var M = document.getElementById('prov-modal');
    if (!M) { return; }
    function $id(i) { return document.getElementById(i); }
    // "hidden" perde para o display das classes (.btn-tec): controla o display direto
    function ver(el, sim) { if (typeof el === 'string') { el = $id(el); } el.hidden = false; el.style.display = sim ? '' : 'none'; }
    function visivel(i) { return $id(i).style.display !== 'none'; }
    var cfg = M.dataset;
    var stream = null, detector = null, loop = null, jobId = null, rodando = false;

    function abrir() { M.hidden = false; M.style.display = 'flex'; resetar(); }
    function fechar() {
        pararScan();
        if (rodando) {
            if (!window.confirm('A configuração continua no servidor só até a etapa atual. Fechar mesmo assim?')) { return; }
        }
        M.style.display = 'none';
        if (jobId && visivel('prov-nova')) { window.location.reload(); }
    }
    function resetar() {
        jobId = null; rodando = false;
        ver('prov-form', true); ver('prov-andamento', false); ver('prov-repetir', false); ver('prov-nova', false);
        $id('prov-serial').value = ''; $id('prov-qr').value = ''; $id('prov-ir').disabled = true;
    }

    /* ------------------------------------------------ leitor de QR */
    function beep() {
        try {
            var c = new (window.AudioContext || window.webkitAudioContext)(), o = c.createOscillator();
            o.frequency.value = 1100; o.connect(c.destination); o.start();
            setTimeout(function () { o.stop(); c.close(); }, 110);
        } catch (e) { /* sem áudio */ }
        if (navigator.vibrate) { navigator.vibrate(80); }
    }
    function lido(txt) {
        $id('prov-qr').value = txt;
        // serial mais provável: mesmo critério do servidor (token longo com letras e números)
        var melhor = '';
        var rot = /(?:S\/?N|SERIAL(?:NO)?)\s*[:=]\s*([A-Za-z0-9\-]{6,64})/i.exec(txt);
        if (rot) { melhor = rot[1]; } else {
            txt.split(/[\s,;|{}\[\]"'<>]+/).forEach(function (t) {
                t = t.replace(/^[:=]+|[:=]+$/g, '');
                if (t.length >= 8 && t.length <= 64 && /[A-Za-z]/.test(t) && /\d/.test(t) && !/^https?:/i.test(t) && t.length > melhor.length) { melhor = t; }
            });
        }
        $id('prov-serial').value = (melhor || txt).toUpperCase();
        $id('prov-ir').disabled = false;
        beep();
        pararScan();
    }
    function tick() {
        var v = $id('prov-video');
        if (!stream) { return; }
        if (v.readyState >= 2) {
            if (detector) {
                detector.detect(v).then(function (c) { if (c && c.length && c[0].rawValue) { lido(c[0].rawValue); } }).catch(function () {});
            } else if (window.jsQR) {
                var cv = $id('prov-canvas'), w = v.videoWidth, h = v.videoHeight;
                if (w && h) {
                    var esc = Math.min(1, 640 / w);
                    cv.width = Math.round(w * esc); cv.height = Math.round(h * esc);
                    var ctx = cv.getContext('2d', { willReadFrequently: true });
                    ctx.drawImage(v, 0, 0, cv.width, cv.height);
                    var img = ctx.getImageData(0, 0, cv.width, cv.height);
                    var r = window.jsQR(img.data, img.width, img.height, { inversionAttempts: 'attemptBoth' });
                    if (r && r.data) { lido(r.data); }
                }
            }
        }
        if (stream) { loop = setTimeout(tick, 180); }
    }
    function iniciarScan() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            $id('prov-video-dica').textContent = 'Este navegador não abre a câmera. Digite o serial abaixo.';
            return;
        }
        if ('BarcodeDetector' in window) {
            try { detector = new window.BarcodeDetector({ formats: ['qr_code', 'data_matrix'] }); } catch (e) { detector = null; }
        }
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (s) {
            stream = s;
            var v = $id('prov-video');
            v.srcObject = s; v.style.display = 'block'; v.play();
            $id('prov-video-dica').style.display = 'none';
            $id('prov-scan').innerHTML = '<i class="bx bx-stop"></i> Fechar câmera';
            tick();
        }).catch(function () {
            $id('prov-video-dica').textContent = 'Sem acesso à câmera do celular. Libere a permissão ou digite o serial.';
        });
    }
    function pararScan() {
        clearTimeout(loop);
        if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; }
        var v = $id('prov-video');
        if (v) { v.style.display = 'none'; }
        var d = $id('prov-video-dica');
        if (d) { d.style.display = 'flex'; }
        var b = $id('prov-scan');
        if (b) { b.innerHTML = '<i class="bx bx-camera"></i> Abrir câmera'; }
    }

    /* ------------------------------------------------ andamento */
    function pintar(r) {
        var etapas = r.etapas || {}, chaves = Object.keys(etapas), ol = $id('prov-etapas');
        var feitas = {};
        (r.log || []).forEach(function (l) { if (l.ok) { feitas[l.etapa] = l.msg; } });
        ol.innerHTML = '';
        chaves.forEach(function (k) {
            var li = document.createElement('li');
            var ok = !!feitas[k] || r.concluido;
            var agora = !ok && k === r.etapa;
            var erro = agora && r.situacao === 'erro';
            li.style.cssText = 'display:flex;align-items:center;gap:10px;padding:8px 6px;font-size:15px;' + (agora ? 'font-weight:700;' : '');
            var cor = ok ? '#12a454' : erro ? '#e5484d' : agora ? '#3f4fc4' : '#b9bdd0';
            var ic = ok ? 'bx-check' : erro ? 'bx-x' : agora ? 'bx-loader-alt bx-spin' : 'bx-radio-circle';
            li.innerHTML = '<i class="bx ' + ic + '" style="font-size:22px;color:' + cor + ';"></i><span></span>';
            li.querySelector('span').textContent = etapas[k];
            ol.appendChild(li);
        });
        $id('prov-barra').style.width = (r.progresso || 0) + '%';
        var msg = $id('prov-msg');
        msg.textContent = r.mensagem || '';
        msg.style.background = r.situacao === 'erro' ? '#fdecec' : r.concluido ? '#eaf8ef' : 'var(--tec-bg, #f4f5fb)';
        msg.style.color = r.situacao === 'erro' ? '#a8262b' : r.concluido ? '#0d7a3e' : 'inherit';
        ver('prov-repetir', r.situacao === 'erro');
        ver('prov-nova', !!(r.concluido || r.situacao === 'erro'));
        if (r.concluido) {
            msg.textContent = '✓ ' + (r.mensagem || 'Pronto') + (r.ip ? ' — IP ' + r.ip : '') + (r.canal ? ', canal ' + r.canal : '') + '. Confira a imagem e marque "Configurei".';
            beep();
        }
    }
    function proximo() {
        if (!jobId) { return; }
        rodando = true;
        $.post(cfg.passo, { id: jobId }, function (r) {
            pintar(r);
            if (r.situacao === 'andamento' && r.ok !== false) {
                setTimeout(proximo, r.pendente ? 500 : 150);
            } else {
                rodando = false;
            }
        }, 'json').fail(function (x) {
            // celular perdeu sinal / servidor demorou: tenta continuar (o servidor guarda a etapa)
            $id('prov-msg').textContent = 'Sem resposta do servidor (' + (x.status || 'rede') + '). Tentando continuar…';
            setTimeout(proximo, 3000);
        });
    }
    function comecar() {
        var qr = $id('prov-qr').value || $id('prov-serial').value;
        if (!qr.trim()) { return; }
        $id('prov-ir').disabled = true;
        var sel = $id('prov-ponto');
        $.post(cfg.iniciar, { obra_id: cfg.obra, ponto_id: sel.value, nvr_ponto_id: $id('prov-nvr').value, qr: qr }, function (r) {
            if (!r.id) {
                $id('prov-ir').disabled = false;
                window.alert(r.mensagem || 'Não foi possível começar.');
                return;
            }
            jobId = r.id;
            ver('prov-form', false); ver('prov-andamento', true);
            $id('prov-camera-nome').textContent = sel.options[sel.selectedIndex].text + ' → ' + $id('prov-nvr').options[$id('prov-nvr').selectedIndex].text;
            pintar(r);
            proximo();
        }, 'json').fail(function () { $id('prov-ir').disabled = false; window.alert('Falha na comunicação com o MapOS.'); });
    }

    $id('prov-abrir').addEventListener('click', abrir);
    $id('prov-fechar').addEventListener('click', fechar);
    $id('prov-scan').addEventListener('click', function () { if (stream) { pararScan(); } else { iniciarScan(); } });
    $id('prov-serial').addEventListener('input', function () { $id('prov-qr').value = ''; $id('prov-ir').disabled = this.value.trim().length < 8; });
    $id('prov-ir').addEventListener('click', comecar);
    $id('prov-repetir').addEventListener('click', function () {
        $.post(cfg.repetir, { id: jobId }, function (r) {
            if (r.id) { pintar(r); proximo(); } else { window.alert(r.mensagem); }
        }, 'json');
    });
    $id('prov-nova').addEventListener('click', function () { window.location.reload(); });
})();
