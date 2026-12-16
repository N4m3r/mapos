// Tela da OS do técnico (views/tecnico/visualizar_os.php).
//
// Liga o fluxo de atendimento (checkin/atendimento), o assistente passo a
// passo, o rastreio de localização, o "estou a caminho", as observações do
// técnico, o visor de fotos e o "não deu para fazer" (com reagendar e reabrir).

import { lerJson } from '../../lib/dados.js';
import { post } from '../../lib/http.js';
import { criarGerente } from '../checkin/atendimento.js';
import iniciarAssistente from '../checkin/assistente.js';
import { aviso, ouvir, urlDe } from '../checkin/base.js';
import iniciarLocalizacao from './localizacao.js';
import iniciarACaminho from './a-caminho.js';

export default function iniciar(raiz) {
    const cfg = lerJson('tec-os-dados', {});
    const $ = (id) => document.getElementById(id);
    const url = (m) => urlDe(`tecnico/${m}`);

    // Estado compartilhado: tecnico-posicao.js se cala quando há osId (esta tela rastreia).
    window.checkinConfig = { baseUrl: document.querySelector('meta[name="base-url"]')?.content ?? '/', osId: cfg.osId, debug: false };

    iniciarACaminho(raiz);

    let gerente = null;
    if (cfg.atendimento) {
        gerente = criarGerente({
            osId: cfg.osId,
            assistente: Boolean(cfg.assistente),
            nomeCliente: cfg.nomeCliente,
            documentoCliente: cfg.documentoCliente,
        });
        Object.defineProperty(window.checkinConfig, 'checkinId', { get: () => gerente.estado.checkinId });
        iniciarLocalizacao(cfg.osId);
    }
    const assistente = $('tec-assistente');
    if (assistente && gerente) {
        iniciarAssistente(assistente, cfg.assistenteCfg ?? {}, gerente);
    }

    // ---- Observações do técnico
    const cartao = $('obs-tec-card');
    if (cartao && !cfg.somenteLeitura) {
        const texto = $('obs-tec-texto');
        const msg = $('obs-tec-msg');
        const botao = $('obs-tec-add');
        const lista = $('obs-tec-lista');
        const render = (itens) => {
            lista.replaceChildren(...(itens ?? []).map((o) => {
                const d = document.createElement('div');
                d.className = 'border-b border-border py-2 text-body-md last:border-b-0';
                const q = document.createElement('small');
                q.className = 'block text-caption text-muted';
                q.textContent = `${o.hora} · ${o.autor}`;
                const t = document.createElement('span');
                t.className = 'whitespace-pre-wrap';
                t.textContent = o.texto;
                d.append(q, t);

                return d;
            }));
        };
        const listar = async () => {
            try {
                const r = await (await fetch(`${url('listar_observacoes')}/${cfg.osId}`, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
                if (r?.success) {
                    render(r.itens);
                }
            } catch {
                // Sem rede: a lista aparece quando voltar.
            }
        };
        botao.addEventListener('click', async () => {
            const t = texto.value.trim();
            if (!t) {
                msg.textContent = 'Escreva a observação antes de adicionar.';

                return;
            }
            msg.textContent = '';
            botao.disabled = true;
            try {
                const r = await post(url('adicionar_observacao'), { os_id: cfg.osId, texto: t });
                if (r?.success) {
                    texto.value = '';
                    listar();
                } else {
                    msg.textContent = r?.message || 'Não foi possível salvar. Seu texto foi mantido.';
                }
            } catch {
                msg.textContent = 'Sem conexão. Seu texto foi mantido, tente de novo.';
            } finally {
                botao.disabled = false;
            }
        });
        ouvir('checkin:iniciado', () => { cartao.hidden = false; listar(); });
        ouvir('checkin:finalizado', () => { cartao.hidden = true; });
        listar();
    }

    // ---- Visor de fotos (deslizar, toque duplo para ampliar)
    const visor = $('foto-visor');
    if (visor) {
        const imagem = $('foto-visor-img');
        let lista = [];
        let indice = 0;
        let ampliada = false;
        let sx = 0;
        let sy = 0;
        let toque = 0;
        const mostrar = (i) => {
            if (i < 0 || i >= lista.length) { return; }
            indice = i;
            ampliada = false;
            imagem.src = lista[i];
            imagem.style.transform = '';
            $('foto-visor-ant').hidden = i === 0;
            $('foto-visor-prox').hidden = i === lista.length - 1;
        };
        raiz.addEventListener('click', (evento) => {
            const foto = evento.target.closest?.('[data-foto-visor]');
            if (!foto) { return; }
            lista = [...raiz.querySelectorAll('[data-foto-visor]')].map((f) => f.dataset.fotoVisor);
            mostrar(Math.max(0, lista.indexOf(foto.dataset.fotoVisor)));
            visor.showModal();
        });
        $('foto-visor-ant').addEventListener('click', () => mostrar(indice - 1));
        $('foto-visor-prox').addEventListener('click', () => mostrar(indice + 1));
        $('foto-visor-fechar').addEventListener('click', () => visor.close());
        visor.addEventListener('touchstart', (e) => { sx = e.touches[0].clientX; sy = e.touches[0].clientY; }, { passive: true });
        visor.addEventListener('touchend', (e) => {
            const t = e.changedTouches[0];
            const dx = t.clientX - sx;
            const dy = t.clientY - sy;
            const agora = Date.now();
            if (Math.abs(dx) < 10 && Math.abs(dy) < 10 && e.target === imagem) {
                if (agora - toque < 300) {
                    ampliada = !ampliada;
                    imagem.style.transform = ampliada ? 'scale(2.5)' : '';
                    toque = 0;
                } else {
                    toque = agora;
                }

                return;
            }
            if (!ampliada && Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) {
                mostrar(indice + (dx < 0 ? 1 : -1));
            }
        });
        visor.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') { mostrar(indice - 1); } else if (e.key === 'ArrowRight') { mostrar(indice + 1); }
        });
    }

    // ---- Não deu para fazer, reagendar, reabrir
    const abrirDialogo = (id) => $(id)?.showModal();
    const aoRedirecionar = (destino) => setTimeout(() => { window.location.href = destino; }, 1200);
    const falha = (erro, padrao) => aviso(erro?.corpo?.message || (erro?.status ? padrao : 'Sem conexão com a internet. Tente de novo.'), 'error');

    raiz.addEventListener('click', async (evento) => {
        const alvo = evento.target.closest?.('button');
        if (!alvo) { return; }
        if (alvo.id === 'btn-nao-realizado-bar') {
            abrirDialogo('naoRealizadoModal');
        } else if (alvo.id === 'nr-confirmar') {
            const motivo = $('nr-motivo').value;
            const obs = $('nr-obs').value.trim();
            if (!motivo && obs === '') {
                aviso('Escolha um motivo ou escreva o que aconteceu.', 'warning');

                return;
            }
            alvo.disabled = true;
            try {
                const r = await post(url('nao_realizado'), { os_id: cfg.osId, motivo_id: motivo, observacao: obs });
                if (r?.success) {
                    aviso(r.message || 'Registrado.', 'success');
                    aoRedirecionar(url('nao_realizadas'));
                } else {
                    aviso(r?.message || 'Não consegui registrar. Tente de novo.', 'error');
                    alvo.disabled = false;
                }
            } catch (erro) {
                falha(erro, 'Não consegui registrar. Tente de novo.');
                alvo.disabled = false;
            }
        } else if (alvo.dataset.reagendar) {
            $('reag-ocorrencia').value = alvo.dataset.reagendar;
            abrirDialogo('reagendarModal');
        } else if (alvo.id === 'reag-confirmar') {
            const data = $('reag-data').value;
            if (!data) {
                aviso('Escolha uma data.', 'warning');

                return;
            }
            try {
                const r = await post(url('reagendar_atividade'), { ocorrencia_id: $('reag-ocorrencia').value, nova_data: data });
                aviso(r?.message || (r?.success ? 'Reagendado.' : 'Não consegui reagendar.'), r?.success ? 'success' : 'error');
                if (r?.success) { aoRedirecionar(window.location.href); }
            } catch (erro) {
                falha(erro, 'Não consegui reagendar.');
            }
        } else if (alvo.dataset.reabrir) {
            if (!window.confirm('Reabrir esta OS para refazer o serviço?')) { return; }
            alvo.disabled = true;
            try {
                const r = await post(url('reabrir_atividade'), { ocorrencia_id: alvo.dataset.reabrir });
                aviso(r?.message || (r?.success ? 'Reaberta.' : 'Não consegui reabrir.'), r?.success ? 'success' : 'error');
                if (r?.success) { aoRedirecionar(window.location.href); } else { alvo.disabled = false; }
            } catch (erro) {
                falha(erro, 'Não consegui reabrir.');
                alvo.disabled = false;
            }
        }
    });
}
