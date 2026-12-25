// Captura da biometria facial de referência (views/rh/biometria.php).
import { post } from '../../lib/http.js';
import { carregarFacial, lerResposta } from '../../lib/facial.js';

export default async function iniciar(raiz) {
    const video = raiz.querySelector('[data-bio-video]');
    const canvas = raiz.querySelector('[data-bio-canvas]');
    const status = raiz.querySelector('[data-bio-status]');
    const capturar = raiz.querySelector('[data-bio-capturar]');
    const salvar = raiz.querySelector('[data-bio-salvar]');
    const dizer = (t) => { status.textContent = t; };
    const siteBase = new URL('.', document.baseURI).href;
    let descriptor = null;
    let selfie = null;

    navigator.mediaDevices?.getUserMedia({ video: { facingMode: 'user' }, audio: false })
        .then((s) => { video.srcObject = s; })
        .catch(() => dizer('Câmera indisponível'));

    const facial = await carregarFacial(raiz.dataset.siteBase ?? siteBase);
    const ok = facial ? await facial.init(raiz.dataset.modelosUrl, new URL('../../../vendor/face-api/model', import.meta.url).href) : false;
    if (!ok) {
        dizer('Modelos faciais indisponíveis (sem conexão e sem arquivos locais em assets/models/face)');
        return;
    }
    dizer('Pronto — capture o rosto');
    capturar.disabled = false;

    capturar.addEventListener('click', async () => {
        dizer('Detectando rosto…');
        descriptor = await facial.getDescriptor(video);
        if (!descriptor) {
            dizer('Nenhum rosto detectado, tente de novo');
            return;
        }
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        selfie = canvas.toDataURL('image/jpeg', 0.8);
        dizer('Rosto capturado — toque em Salvar');
        salvar.disabled = false;
    });

    salvar.addEventListener('click', async () => {
        if (!descriptor) return;
        const dados = new FormData();
        dados.set('colaborador_id', raiz.dataset.colaborador);
        dados.set('descriptor', JSON.stringify(descriptor));
        if (selfie) dados.set('foto', selfie);
        dizer('Salvando…');
        try {
            const j = lerResposta(await post(raiz.dataset.salvarUrl, dados));
            dizer(j.message ?? '');
            if (j.success) setTimeout(() => { globalThis.location.assign(raiz.dataset.voltarUrl); }, 900);
        } catch {
            dizer('Erro ao salvar.');
        }
    });
}
