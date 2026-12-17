// Fluxo de atendimento do técnico: chegada (check-in), fotos de antes e
// depois, formulários da etapa e conclusão (check-out), com assinaturas.
//
// Montado por tecnico/os (views/tecnico/visualizar_os.php) sobre os diálogos de
// views/checkin/atendimento_ui.php. Cada passo continua falando com
// Checkin::status/iniciar/finalizar/adicionarFoto, como no fork. Sem internet,
// início, fim e fotos ficam na fila offline do aparelho (FilaOffline).
//
// Avisa os outros módulos da tela por eventos (base.js): checkin:iniciado,
// checkin:finalizado, checkin:fotoEnviada.

import { post } from '../../lib/http.js';
import * as rascunho from '../../lib/rascunho.js';
import { aviso, emitir, enviar, marcarCarregando, mensagemDoErro, semConexao, urlDe } from './base.js';
import * as formularios from './formularios.js';
import { enviarFoto, processarImagem, validarArquivo } from './fotos.js';
import { garantirAssinatura, marcarAssinado } from './assinatura.js';
import { AssinaturaManager } from '../../lib/assinatura.js';

const mobile = () => window.innerWidth <= 768 || 'ontouchstart' in window;

/**
 * @param {object} cfg {osId, naoProgramada, nomeCliente, documentoCliente, assistente}
 */
export function criarGerente(cfg, doc = document) {
    const $ = (id) => doc.getElementById(id);
    const estado = { osId: cfg.osId, checkinId: null, emAtendimento: false, enviandoFoto: false };

    const dialogo = {
        checkin: $('modal-checkin'),
        checkout: $('modal-checkout'),
    };

    function abrir(d) {
        if (d && !d.open) {
            d.showModal();
        }
    }

    function fechar(d) {
        if (d?.open) {
            d.close();
        }
    }

    // ------------------------------------------------------------ status e tela

    function atualizarUI() {
        const em = estado.emAtendimento;
        const alternar = (id, visivel) => {
            const botao = $(id);
            if (botao) {
                botao.hidden = !visivel;
            }
        };
        alternar('btn-iniciar-atendimento', !em);
        alternar('btn-nao-realizado-bar', !em);
        alternar('btn-finalizar-atendimento', em);
        alternar('btn-foto-servico', em);
    }

    async function carregarStatus() {
        try {
            const r = await post(urlDe('checkin/status'), { os_id: estado.osId });
            if (r?.success) {
                estado.emAtendimento = Boolean(r.em_atendimento);
                estado.checkinId = r.checkin ? r.checkin.idCheckin : null;
                atualizarUI();
                emitir('checkin:status', { emAtendimento: estado.emAtendimento });
            }
        } catch {
            // Sem rede ou sem permissão: a tela fica com o estado do servidor da última carga.
        }
    }

    // ------------------------------------------------------------ localização

    /** Captura o GPS em segundo plano ao abrir o diálogo (prefixo: checkin | checkout). */
    function capturarLocalizacao(prefixo) {
        const status = $(`${prefixo}-geo-status`);
        const lat = $(`${prefixo}-latitude`);
        const lng = $(`${prefixo}-longitude`);
        if (!status || !lat || !lng) {
            return;
        }
        const mostrar = (texto, classe) => {
            status.textContent = texto;
            status.className = `text-caption ${classe}`;
        };
        if (!('geolocation' in navigator)) {
            mostrar('GPS indisponível neste dispositivo', 'text-danger-ink');

            return;
        }
        lat.value = '';
        lng.value = '';
        mostrar('Obtendo localização...', 'text-muted');
        navigator.geolocation.getCurrentPosition((pos) => {
            lat.value = pos.coords.latitude;
            lng.value = pos.coords.longitude;
            const precisao = pos.coords.accuracy ? ` (±${Math.round(pos.coords.accuracy)} m)` : '';
            mostrar(`Localização capturada${precisao}`, 'text-success-ink');
        }, (erro) => {
            mostrar(erro?.code === 1 ? 'Permissão de localização negada' : 'Não foi possível obter a localização', 'text-danger-ink');
        }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    }

    // ------------------------------------------------------------ diálogos

    function criarAssinaturasDe(dlg, pares) {
        // O canvas só mede certo com o diálogo visível; o celular precisa de mais tempo.
        setTimeout(() => pares.forEach(garantirAssinatura), mobile() ? 300 : 100);
        void dlg;
    }

    function abrirModalCheckin() {
        const obs = $('checkin-observacao');
        obs.value = '';
        rascunho.campo(obs, `checkin_obs_${estado.osId}`);
        $('checkin-latitude').value = '';
        $('checkin-longitude').value = '';
        $('checkin-geo-status').textContent = '';
        AssinaturaManager?.obter('assinatura-tecnico-entrada')?.limpar();
        marcarAssinado('assinatura-tecnico-entrada', false);
        $('preview-fotos-entrada').replaceChildren();

        abrir(dialogo.checkin);
        capturarLocalizacao('checkin');
        criarAssinaturasDe(dialogo.checkin, ['assinatura-tecnico-entrada']);
        formularios.carregar('iniciar', $('formularios-iniciar'), estado.osId);
    }

    function abrirModalCheckout() {
        const obs = $('checkout-observacao');
        obs.value = '';
        rascunho.campo(obs, `checkout_obs_${estado.osId}`);
        $('checkout-latitude').value = '';
        $('checkout-longitude').value = '';
        $('checkout-geo-status').textContent = '';
        for (const id of ['assinatura-tecnico-saida', 'assinatura-cliente-saida']) {
            AssinaturaManager?.obter(id)?.limpar();
            marcarAssinado(id, false);
        }
        $('preview-fotos-saida').replaceChildren();

        abrir(dialogo.checkout);
        capturarLocalizacao('checkout');
        if (!cfg.assistente) {
            formularios.carregar('durante', $('formularios-durante'), estado.osId);
        }
        formularios.carregar('finalizar', $('formularios-finalizar'), estado.osId);

        const nome = $('assinatura-cliente-saida-nome');
        const documento = $('assinatura-cliente-saida-documento');
        if (cfg.nomeCliente && nome) {
            nome.value = cfg.nomeCliente;
            nome.readOnly = true;
        }
        if (cfg.documentoCliente && documento) {
            documento.value = cfg.documentoCliente;
            documento.readOnly = true;
        }
        criarAssinaturasDe(dialogo.checkout, ['assinatura-tecnico-saida', 'assinatura-cliente-saida']);
    }

    // ------------------------------------------------------------ formulários da etapa

    async function salvarFormulario(etapa, container) {
        try {
            await formularios.salvar(etapa, container, estado.osId, estado.checkinId);
        } catch (erro) {
            aviso(`${erro.message} Seus dados continuam na tela.`, 'error', {
                acao: { texto: 'Tentar de novo', fn: () => salvarFormulario(etapa, container) },
            });
        }
    }

    async function salvarChecklist(botao) {
        const erro = $('checklist-erro');
        erro.hidden = true;
        erro.textContent = '';
        marcarCarregando(botao, true);
        try {
            await formularios.salvar('durante', $('formularios-checklist'), estado.osId, estado.checkinId);
            marcarCarregando(botao, false);
            fechar($('modal-checklist'));
            emitir('tec:checklistSalvo');
            aviso('Checklist salvo.', 'success');
        } catch (falha) {
            marcarCarregando(botao, false);
            erro.textContent = `${falha.message || 'Não foi possível salvar.'} Verifique a internet e toque em "Salvar checklist" de novo.`;
            erro.hidden = false;
        }
    }

    // ------------------------------------------------------------ início e fim

    async function iniciarAtendimento() {
        if (!estado.osId) {
            aviso('OS não identificada. Volte à lista e abra a OS de novo.', 'error');

            return;
        }
        const assinatura = AssinaturaManager?.obter('assinatura-tecnico-entrada');
        if (!AssinaturaManager) {
            aviso('A assinatura não carregou. Atualize a página e tente de novo.', 'error');

            return;
        }
        if (!assinatura) {
            aviso('O quadro de assinatura não abriu. Feche esta janela e abra de novo.', 'error');

            return;
        }
        if (assinatura.estaVazio()) {
            aviso('Falta a sua assinatura. Assine no quadro para registrar a chegada.', 'warning');

            return;
        }

        const dados = new FormData();
        dados.append('os_id', estado.osId);
        dados.append('observacao', $('checkin-observacao').value || '');
        dados.append('latitude', $('checkin-latitude').value || '');
        dados.append('longitude', $('checkin-longitude').value || '');
        dados.append('assinatura', assinatura.obterImagem());

        const botao = $('btn-confirmar-checkin');
        marcarCarregando(botao, true);
        try {
            const r = await enviar('checkin/iniciar', dados, `Início do atendimento da OS ${estado.osId}`);
            if (!r.success) {
                aviso(r.message || 'Erro ao iniciar atendimento', 'error');

                return;
            }
            // O formulário da etapa "iniciar" é salvo depois de a chegada ser aceita.
            fechar(dialogo.checkin);
            rascunho.apagar(`checkin_obs_${estado.osId}`);
            if (r.offline) {
                estado.emAtendimento = true;
                atualizarUI();
                emitir('checkin:iniciado', { offline: true });
                aviso('Sem internet: guardado no aparelho, enviaremos quando voltar.', 'warning');
            } else {
                estado.checkinId = r.checkin_id;
                estado.emAtendimento = true;
                atualizarUI();
                emitir('checkin:iniciado', {});
                aviso('Pronto! Chegada registrada.', 'success');
            }
            salvarFormulario('iniciar', $('formularios-iniciar'));
        } catch (erro) {
            aviso(mensagemDoErro(erro, 'Erro ao iniciar atendimento.'), 'error');
        } finally {
            marcarCarregando(botao, false);
        }
    }

    async function finalizarAtendimento() {
        if (!estado.osId) {
            aviso('OS não identificada. Volte à lista e abra a OS de novo.', 'error');

            return;
        }
        if (!AssinaturaManager) {
            aviso('A assinatura não carregou. Atualize a página e tente de novo.', 'error');

            return;
        }
        const tecnico = AssinaturaManager.obter('assinatura-tecnico-saida');
        const cliente = AssinaturaManager.obter('assinatura-cliente-saida');
        if (!tecnico || !cliente) {
            aviso('O quadro de assinatura não abriu. Feche esta janela e abra de novo.', 'error');

            return;
        }
        if (tecnico.estaVazio()) {
            aviso('Falta a sua assinatura. Assine no quadro "Assinatura do Técnico".', 'warning');

            return;
        }
        const clienteOpcional = dialogo.checkout.dataset.naoProgramada === '1';
        if (!clienteOpcional && cliente.estaVazio()) {
            aviso('Falta a assinatura do cliente. Peça para o cliente assinar no quadro "Assinatura do Cliente".', 'warning');

            return;
        }

        const nome = ($('assinatura-cliente-saida-nome')?.value || '').trim() || 'Cliente';
        const dados = new FormData();
        dados.append('os_id', estado.osId);
        dados.append('observacao', $('checkout-observacao').value || '');
        dados.append('nome_cliente', nome);
        dados.append('documento_cliente', $('assinatura-cliente-saida-documento')?.value || '');
        dados.append('latitude', $('checkout-latitude').value || '');
        dados.append('longitude', $('checkout-longitude').value || '');
        dados.append('assinatura_tecnico', tecnico.obterImagem());
        if (!(clienteOpcional && cliente.estaVazio())) {
            dados.append('assinatura_cliente', cliente.obterImagem());
        }

        // As respostas dos formulários valem independente do envio da conclusão.
        if (!cfg.assistente) {
            await salvarFormulario('durante', $('formularios-durante'));
        }
        await salvarFormulario('finalizar', $('formularios-finalizar'));

        const botao = $('btn-confirmar-checkout');
        marcarCarregando(botao, true);
        try {
            const r = await enviar('checkin/finalizar', dados, `Finalização do atendimento da OS ${estado.osId}`);
            if (!r.success) {
                aviso(r.message || 'Erro ao finalizar atendimento', 'error');

                return;
            }
            fechar(dialogo.checkout);
            rascunho.apagar(`checkout_obs_${estado.osId}`);
            estado.checkinId = null;
            estado.emAtendimento = false;
            atualizarUI();
            emitir('checkin:finalizado', { offline: Boolean(r.offline) });
            aviso(r.offline ? 'Sem internet: guardado no aparelho, enviaremos quando voltar.' : 'Pronto! Atendimento concluído.', r.offline ? 'warning' : 'success');
        } catch (erro) {
            aviso(mensagemDoErro(erro, 'Erro ao finalizar atendimento.'), 'error');
        } finally {
            marcarCarregando(botao, false);
        }
    }

    // ------------------------------------------------------------ fotos de antes e depois

    function mostrarPrevia(etapa, dataUrl) {
        const area = $(`preview-fotos-${etapa}`);
        if (!area) {
            return null;
        }
        const caixa = doc.createElement('div');
        caixa.className = 'relative inline-block';
        const imagem = doc.createElement('img');
        imagem.src = dataUrl;
        imagem.alt = 'Foto escolhida';
        imagem.className = 'max-h-28 max-w-28 rounded-md border border-border';
        const estadoTxt = doc.createElement('span');
        estadoTxt.className = 'absolute inset-x-0 top-1/2 -translate-y-1/2 bg-black/70 px-2 py-0.5 text-center text-micro-cap text-on-dark';
        estadoTxt.textContent = 'Enviando...';
        caixa.append(imagem, estadoTxt);
        area.replaceChildren(caixa);

        return area;
    }

    async function processarArquivos(arquivos, etapa) {
        if (estado.enviandoFoto) {
            return;
        }
        const arquivo = [...arquivos][0];
        if (!arquivo) {
            return;
        }
        const validade = validarArquivo(arquivo);
        if (!validade.valido) {
            aviso(validade.erro, 'error');

            return;
        }
        estado.enviandoFoto = true;
        try {
            const dataUrl = await processarImagem(arquivo);
            if (!dataUrl) {
                aviso('Não consegui preparar a foto. Tire a foto de novo.', 'error');

                return;
            }
            const area = mostrarPrevia(etapa, dataUrl);
            try {
                const r = await enviarFoto({ os_id: estado.osId, checkin_id: estado.checkinId, etapa, foto: dataUrl });
                area?.replaceChildren();
                if (r.success) {
                    emitir('checkin:fotoEnviada', { etapa, offline: Boolean(r.offline) });
                    aviso(r.offline ? 'Sem internet: foto guardada no aparelho, enviaremos quando voltar.' : 'Pronto! Foto enviada.', r.offline ? 'warning' : 'success');
                } else {
                    aviso(`Não consegui enviar a foto: ${r.message || 'erro desconhecido'}. Tire a foto de novo.`, 'error');
                }
            } catch (erro) {
                area?.replaceChildren();
                aviso(erro?.status === 403 ? 'Sessão expirada. Recarregue a página.' : 'A foto não foi enviada. Verifique a internet e tire a foto de novo.', 'error');
            }
        } finally {
            estado.enviandoFoto = false;
        }
    }

    function abrirCamera(etapa) {
        if (estado.enviandoFoto) {
            return;
        }
        const entrada = doc.createElement('input');
        entrada.type = 'file';
        entrada.accept = 'image/*';
        entrada.setAttribute('capture', 'camera');
        entrada.hidden = true;
        doc.body.appendChild(entrada);
        entrada.addEventListener('change', () => {
            if (entrada.files?.length) {
                processarArquivos(entrada.files, etapa);
            }
            setTimeout(() => entrada.remove(), 100);
        }, { once: true });
        entrada.click();
    }

    // ------------------------------------------------------------ ligações

    doc.addEventListener('click', (evento) => {
        const alvo = evento.target.closest?.('button, [data-foto-camera], [data-foto-galeria]');
        if (!alvo) {
            return;
        }
        if (alvo.id === 'btn-iniciar-atendimento') {
            evento.preventDefault();
            abrirModalCheckin();
        } else if (alvo.id === 'btn-finalizar-atendimento') {
            evento.preventDefault();
            abrirModalCheckout();
        } else if (alvo.id === 'btn-confirmar-checkin') {
            iniciarAtendimento();
        } else if (alvo.id === 'btn-confirmar-checkout') {
            evento.preventDefault();
            finalizarAtendimento();
        } else if (alvo.id === 'btn-salvar-checklist') {
            salvarChecklist(alvo);
        } else if (alvo.dataset.fotoCamera) {
            abrirCamera(alvo.dataset.fotoCamera);
        } else if (alvo.dataset.fotoGaleria) {
            $(`fotos-${alvo.dataset.fotoGaleria}-input`)?.click();
        }
    });

    doc.addEventListener('change', (evento) => {
        const entrada = evento.target;
        if (entrada.classList?.contains('checkin-foto-input') && entrada.files?.length) {
            processarArquivos(entrada.files, entrada.dataset.etapa || 'durante');
            setTimeout(() => {
                entrada.value = '';
            }, 500);
        }
    });

    carregarStatus();

    return {
        estado,
        atualizarUI,
        carregarStatus,
        abrirModalCheckin,
        abrirModalCheckout,
        abrirCamera,
        abrirChecklist: () => abrir($('modal-checklist')),
        verificarChecklist: async () => {
            const falhou = await formularios.carregar('durante', $('formularios-checklist'), estado.osId);
            if (!falhou && !$('formularios-checklist').querySelector('.form-atendimento')) {
                emitir('tec:semChecklist');
            }
        },
        semConexao,
    };
}
