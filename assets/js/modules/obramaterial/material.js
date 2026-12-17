// Material da obra (views/obramaterial/entregar.php e receber.php): itens por
// código de barras (BarcodeDetector, com digitação manual sempre disponível),
// fotos e assinatura. Os campos seguem o controller Obramaterial: produto_id[],
// descricao[], cod_barras[], unidade[], quantidade[] (entrega) ou
// quantidade_conferida[] e valor_unitario[] (recebimento).

import { criarIcone } from '../../lib/icone.js';
import { get } from '../../lib/http.js';

const CAMPO = 'h-11 w-full rounded-md border border-input bg-field px-2 text-body-md text-text';

/** Soma delta à quantidade, nunca abaixo de zero e sem ruído de ponto flutuante. */
export function ajustarQuantidade(valor, delta) {
    const base = parseFloat(valor);
    const novo = (Number.isNaN(base) ? 0 : base) + delta;

    return Math.max(0, Math.round(novo * 1000) / 1000);
}

function el(tag, classe = '', atributos = {}) {
    const e = document.createElement(tag);
    if (classe) {
        e.className = classe;
    }
    for (const [k, v] of Object.entries(atributos)) {
        e.setAttribute(k, v);
    }

    return e;
}

export default function iniciar(raiz, { buscar = get } = {}) {
    const $ = (id) => raiz.querySelector(`#${id}`);
    const modo = raiz.dataset.modo;
    const urlBusca = raiz.dataset.buscarUrl;
    const corpo = $('itens-tbody');
    const aviso = $('scanner-status');
    let stream = null;
    let detector = null;
    let quadro = null;
    let ultimo = { cod: '', ts: 0 };

    const status = (texto) => { aviso.textContent = texto ?? ''; };

    function beep() {
        try {
            const c = new (window.AudioContext || window.webkitAudioContext)();
            const o = c.createOscillator();
            o.frequency.value = 880;
            o.connect(c.destination);
            o.start();
            setTimeout(() => { o.stop(); c.close(); }, 120);
        } catch { /* sem áudio */ }
    }

    // ---- Itens ----
    function campoTexto(nome, valor, rotulo, largura = '') {
        const i = el('input', `${CAMPO} ${largura}`, { type: 'text', name: `${nome}[]`, 'aria-label': rotulo });
        i.value = valor ?? '';

        return i;
    }

    function novaLinha(dados = {}) {
        const tr = el('tr', 'border-t border-border align-top');
        const celula = (conteudo, rotulo) => {
            const td = el('td', 'px-2 py-2', rotulo ? { 'data-label': rotulo } : {});
            td.append(...(Array.isArray(conteudo) ? conteudo : [conteudo]));
            tr.append(td);

            return td;
        };

        const produto = el('input', '', { type: 'hidden', name: 'produto_id[]' });
        produto.value = dados.produto_id ?? '';
        celula([produto, campoTexto('descricao', dados.descricao, 'Descrição do item')], 'Item');
        celula(campoTexto('cod_barras', dados.cod_barras, 'Código de barras', 'min-w-28'), 'Código');
        celula(campoTexto('unidade', dados.unidade, 'Unidade', 'w-16 min-w-16'), 'Un.');

        const qtd = el('input', `${CAMPO} w-20 text-center`, { type: 'number', step: '0.001', min: '0', inputmode: 'decimal', name: modo === 'receber' ? 'quantidade_conferida[]' : 'quantidade[]', 'aria-label': 'Quantidade' });
        qtd.value = dados.qtd ?? 1;
        const botao = (rotulo, icone, delta) => {
            const b = el('button', 'inline-flex size-11 items-center justify-center rounded-md border border-input text-text hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-ring', { type: 'button', 'aria-label': rotulo, tabindex: '-1' });
            b.append(criarIcone(icone, 'size-5'));
            b.addEventListener('click', () => { qtd.value = ajustarQuantidade(qtd.value, delta); });

            return b;
        };
        const passo = el('div', 'flex items-center gap-1');
        passo.append(botao('Diminuir', 'minus', -1), qtd, botao('Aumentar', 'plus', 1));
        celula(passo, 'Qtd.');

        if (modo === 'receber') {
            const preco = el('input', `${CAMPO} w-28`, { type: 'number', step: '0.01', min: '0', inputmode: 'decimal', name: 'valor_unitario[]', 'aria-label': 'Valor unitário (R$)' });
            preco.value = dados.preco ?? 0;
            celula(preco, 'Valor unit. (R$)');
        }

        const remover = el('button', 'inline-flex size-11 items-center justify-center rounded-md text-text hover:bg-surface-subtle hover:text-danger-ink focus-visible:outline-3 focus-visible:outline-ring', { type: 'button', 'aria-label': 'Remover item' });
        remover.append(criarIcone('trash-2', 'size-5'));
        remover.addEventListener('click', () => tr.remove());
        celula(remover, '');

        corpo.append(tr);

        return tr;
    }

    const linhaDoCodigo = (cod) => [...corpo.querySelectorAll('input[name="cod_barras[]"]')].find((i) => i.value === cod)?.closest('tr') ?? null;

    async function registrarCodigo(texto) {
        const cod = (texto ?? '').trim();
        if (!cod) {
            return;
        }
        const existente = linhaDoCodigo(cod);
        if (existente) {
            const q = existente.querySelector('input[name^="quantidade"]');
            q.value = ajustarQuantidade(q.value, 1);
            status('Item já na lista: +1');
            beep();

            return;
        }
        status(`Buscando ${cod}...`);
        let p = null;
        try {
            p = await buscar(`${urlBusca}?cod=${encodeURIComponent(cod)}`);
        } catch { /* trata como avulso */ }
        if (p && !p.erro) {
            novaLinha({ produto_id: p.id, descricao: p.descricao, cod_barras: p.cod_barras, unidade: p.unidade || '', preco: p.preco || 0 });
            status(`Adicionado: ${p.descricao}`);
        } else {
            novaLinha({ cod_barras: cod, descricao: '' });
            status(`Código ${cod} não cadastrado — adicionado como avulso.`);
        }
        beep();
    }

    // ---- Câmera ----
    const video = $('scanner-video');
    const botaoScan = $('btn-scan');
    const rotuloScan = (texto) => { botaoScan.querySelector('span').textContent = texto; };

    function ler() {
        if (!stream) {
            return;
        }
        if (detector && video.readyState >= 2) {
            detector.detect(video).then((codes) => {
                const cod = codes?.[0]?.rawValue;
                const agora = Date.now();
                if (cod && (cod !== ultimo.cod || agora - ultimo.ts > 1500)) {
                    ultimo = { cod, ts: agora };
                    registrarCodigo(cod);
                }
            }).catch(() => {});
        }
        quadro = requestAnimationFrame(ler);
    }

    function pararScan() {
        cancelAnimationFrame(quadro);
        stream?.getTracks().forEach((t) => t.stop());
        stream = null;
        video.hidden = true;
        video.srcObject = null;
        rotuloScan('Ler código');
    }

    async function iniciarScan() {
        if (!('BarcodeDetector' in window)) {
            status('Este navegador não suporta leitura por câmera — digite o código manualmente.');

            return;
        }
        detector ??= new window.BarcodeDetector();
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        } catch {
            status('Não foi possível acessar a câmera.');

            return;
        }
        video.hidden = false;
        video.srcObject = stream;
        video.play();
        rotuloScan('Parar');
        status('Câmera ativa — aponte para o código.');
        quadro = requestAnimationFrame(ler);
    }

    botaoScan.addEventListener('click', () => (stream ? pararScan() : iniciarScan()));
    window.addEventListener('beforeunload', pararScan);

    const cod = $('cod-barras');
    const adicionarCodigo = () => { registrarCodigo(cod.value); cod.value = ''; cod.focus(); };
    cod.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            adicionarCodigo();
        }
    });
    $('btn-add-cod').addEventListener('click', adicionarCodigo);
    $('btn-add-manual').addEventListener('click', () => novaLinha({}));

    // ---- Assinatura (traços no canvas, enviados como PNG em um campo oculto) ----
    const canvas = $('assinatura');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        const oculto = $('assinatura_hidden');
        let desenhando = false;
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
        const ponto = (e) => {
            const r = canvas.getBoundingClientRect();

            return { x: (e.clientX - r.left) * (canvas.width / r.width), y: (e.clientY - r.top) * (canvas.height / r.height) };
        };
        canvas.addEventListener('pointerdown', (e) => {
            desenhando = true;
            canvas.setPointerCapture(e.pointerId);
            const p = ponto(e);
            ctx.strokeStyle = getComputedStyle(canvas).color;
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
        });
        canvas.addEventListener('pointermove', (e) => {
            if (desenhando) {
                const p = ponto(e);
                ctx.lineTo(p.x, p.y);
                ctx.stroke();
            }
        });
        const fim = () => {
            if (desenhando) {
                desenhando = false;
                oculto.value = canvas.toDataURL('image/png');
            }
        };
        canvas.addEventListener('pointerup', fim);
        canvas.addEventListener('pointercancel', fim);
        $('assinatura_limpar').addEventListener('click', () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            oculto.value = '';
        });
    }

    // ---- Fotos (viram dataURL em campos ocultos fotos[]) ----
    $('fotos-input')?.addEventListener('change', (evento) => {
        const ocultos = $('fotos-hidden');
        const previa = $('fotos-prev');
        ocultos.replaceChildren();
        previa.replaceChildren();
        for (const arquivo of evento.target.files) {
            const leitor = new FileReader();
            leitor.onload = () => {
                const h = el('input', '', { type: 'hidden', name: 'fotos[]' });
                h.value = leitor.result;
                ocultos.append(h);
                const img = el('img', 'size-20 rounded-md border border-border object-cover', { alt: 'Foto do material' });
                img.src = leitor.result;
                previa.append(img);
            };
            leitor.readAsDataURL(arquivo);
        }
    });

    if (!corpo.children.length) {
        novaLinha({});
    }
}
