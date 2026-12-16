// Foto do serviço (etapa "durante"): várias fotos, reduzidas e enviadas uma a
// uma, com progresso e nova tentativa. Ao fechar o diálogo, recarrega a página
// se algo foi enviado, para a galeria refletir.

import { criarIcone } from '../../lib/icone.js';
import { enviarFoto, processarImagem, validarArquivo } from './fotos.js';
import { emitir } from './base.js';

const MAXIMO = 20;

export default function iniciar(raiz) {
    const $ = (id) => document.getElementById(id);
    const dialogo = raiz.closest('dialog');
    const config = () => window.checkinConfig ?? {};
    let itens = [];
    let enviadas = 0;
    let ocupado = false;

    const aviso = (texto) => {
        $('fs-aviso').textContent = texto || '';
        $('fs-aviso').hidden = !texto;
    };

    function atualizarBotao() {
        const pendentes = itens.filter((i) => i.estado === 'pronta' || i.estado === 'erro').length;
        const botao = $('btn-fs-enviar');
        botao.disabled = ocupado || pendentes === 0;
        botao.querySelector('span:not(.sr-only)').textContent = ocupado ? 'Aguarde...' : (pendentes > 1 ? `Enviar ${pendentes} fotos` : 'Enviar foto');
    }

    function desenhar(item) {
        if (!item.el) {
            item.el = document.createElement('div');
            item.el.className = 'relative overflow-hidden rounded-md border border-border bg-surface-subtle';
            $('fs-lista').appendChild(item.el);
        }
        const cor = { ok: 'bg-success text-success-ink', erro: 'bg-danger text-danger-ink' }[item.estado] ?? 'bg-info text-info-ink';
        const [fundo, texto] = cor.split(' ');
        const rotulo = item.estado === 'ok' ? (item.msg || 'Enviada') : item.estado === 'erro' ? (item.msg || 'Falhou') : item.estado === 'enviando' ? `${Math.round(item.pct || 0)}%` : 'Pronta';
        const imagem = document.createElement('img');
        imagem.src = item.dataUrl;
        imagem.alt = 'Foto';
        imagem.className = 'block h-20 w-full object-cover';
        const trilho = document.createElement('div');
        trilho.className = 'h-1.5 bg-border';
        const barra = document.createElement('div');
        barra.className = `h-1.5 ${fundo}`;
        barra.style.width = `${item.estado === 'ok' ? 100 : item.pct || 0}%`;
        trilho.appendChild(barra);
        const legenda = document.createElement('div');
        legenda.className = `px-1 py-0.5 text-center text-micro-cap ${texto}`;
        legenda.textContent = rotulo;
        item.el.replaceChildren(imagem, trilho, legenda);
        if (item.estado === 'pronta' || item.estado === 'erro') {
            const remover = document.createElement('button');
            remover.type = 'button';
            remover.className = 'absolute top-0.5 right-0.5 inline-flex size-9 items-center justify-center rounded-full bg-danger text-on-dark';
            remover.setAttribute('aria-label', 'Remover foto');
            remover.appendChild(criarIcone('x', 'size-4'));
            remover.addEventListener('click', () => {
                if (ocupado) {
                    return;
                }
                itens.splice(itens.indexOf(item), 1);
                item.el.remove();
                atualizarBotao();
            });
            item.el.appendChild(remover);
        }
    }

    function reiniciar() {
        itens = [];
        enviadas = 0;
        ocupado = false;
        $('fs-input').value = '';
        $('fs-descricao').value = '';
        $('fs-lista').replaceChildren();
        $('fs-enviadas').replaceChildren();
        $('fs-enviadas-wrap').hidden = true;
        aviso('');
        atualizarBotao();
    }

    document.addEventListener('click', (evento) => {
        if (evento.target.closest?.('#btn-foto-servico')) {
            reiniciar();
            dialogo.showModal();
        }
    });
    raiz.querySelector('[data-fs-escolher]').addEventListener('click', () => $('fs-input').click());

    $('fs-input').addEventListener('change', async (evento) => {
        const arquivos = [...(evento.target.files ?? [])];
        if (!arquivos.length) {
            return;
        }
        aviso('');
        ocupado = true;
        atualizarBotao();
        for (const arquivo of arquivos) {
            if (itens.length >= MAXIMO) {
                aviso(`Limite de ${MAXIMO} fotos por envio; as demais foram ignoradas.`);
                break;
            }
            const v = validarArquivo(arquivo);
            if (!v.valido) {
                aviso(`${arquivo.name}: ${v.erro}`);
                continue;
            }
            const dataUrl = await processarImagem(arquivo);
            if (!dataUrl) {
                aviso('Não consegui preparar uma das fotos. Tire de novo.');
                continue;
            }
            const item = { dataUrl, estado: 'pronta', pct: 0 };
            itens.push(item);
            desenhar(item);
        }
        evento.target.value = '';
        ocupado = false;
        atualizarBotao();
    });

    async function enviarItem(item, descricao) {
        item.estado = 'enviando';
        item.pct = 0;
        desenhar(item);
        try {
            const r = await enviarFoto({ os_id: config().osId, checkin_id: config().checkinId, foto: item.dataUrl, descricao }, {
                progresso: (f) => {
                    item.pct = f * 100;
                    desenhar(item);
                },
            });
            if (r?.success) {
                item.estado = 'ok';
                enviadas += 1;
                if (r.offline) {
                    item.msg = 'Guardada';
                    aviso('Sem internet: fotos guardadas no aparelho; serão enviadas quando a conexão voltar.');
                }
                $('fs-enviadas-wrap').hidden = false;
                if (r.url) {
                    const mini = document.createElement('img');
                    mini.src = r.url;
                    mini.alt = 'Foto enviada';
                    mini.className = 'size-16 rounded-md border border-border object-cover';
                    $('fs-enviadas').appendChild(mini);
                }
            } else {
                item.estado = 'erro';
                item.msg = r?.message || 'Falhou';
            }
        } catch (erro) {
            item.estado = 'erro';
            item.msg = erro?.status === 403 || erro?.status === 401 ? 'Sessão expirou' : 'Sem conexão';
        }
        desenhar(item);
    }

    $('btn-fs-enviar').addEventListener('click', async () => {
        if (ocupado) {
            return;
        }
        const fila = itens.filter((i) => i.estado === 'pronta' || i.estado === 'erro');
        if (!fila.length) {
            return;
        }
        ocupado = true;
        aviso('');
        atualizarBotao();
        const descricao = $('fs-descricao').value;
        for (const item of fila) {
            await enviarItem(item, descricao);
        }
        ocupado = false;
        atualizarBotao();
        const falhas = itens.filter((i) => i.estado === 'erro').length;
        if (falhas) {
            aviso(`${falhas} foto(s) não foram enviadas. Verifique a internet e toque em Enviar para tentar de novo.`);
        } else {
            emitir('checkin:fotoEnviada', { etapa: 'durante' });
        }
    });

    dialogo.addEventListener('close', () => {
        if (enviadas > 0) {
            window.location.reload();
        }
    });
}
