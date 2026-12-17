// Ações do fork na tela da OS (views/os/visualizar.php), sem recarregar a página:
//
// - automação por OS: [data-os-automacao="<url>"] (os/toggleAutomacao);
// - WhatsApp pela Evolution API: [data-os-whatsapp-api="<url>"];
// - links públicos de aprovação e aceite: modais [data-os-link] (gerar, revogar,
//   copiar e enviar pelo WhatsApp);
// - projeto: vincular, desvincular e a prévia da conversão da OS em projeto;
// - autocomplete do cliente de destino ao copiar a OS.
//
// Alguns endpoints do fork respondem JSON sem o cabeçalho de JSON ({success,
// message} ou {result, mensagem}); lerJson() aceita as duas formas.

import { iniciarAutocompletes } from '../../lib/autocomplete.js';
import { marcarCarregando } from '../../lib/formulario.js';
import { ErroHttp, get, post as postPadrao } from '../../lib/http.js';
import { mostrarToast } from '../../lib/toast.js';

/** Corpo da resposta como objeto: aceita JSON já lido ou texto JSON. */
export function lerJson(corpo) {
    if (corpo && typeof corpo === 'object') {
        return corpo;
    }
    try {
        const lido = JSON.parse(String(corpo ?? ''));

        return lido && typeof lido === 'object' ? lido : {};
    } catch {
        return {};
    }
}

/** Sucesso da resposta ({success} ou {result}). */
export function deuCerto(corpo) {
    return corpo.success === true || corpo.result === true;
}

/** Mensagem da resposta ({message} ou {mensagem}) ou o texto padrão. */
export function mensagemDe(corpo, padrao) {
    const texto = corpo?.message ?? corpo?.mensagem;

    return typeof texto === 'string' && texto.trim() !== '' ? texto : padrao;
}

/** Link wa.me com a mensagem e o link da OS; null sem telefone. */
export function linkWhatsApp(telefone, mensagem, url) {
    const numero = String(telefone ?? '').replace(/\D/g, '');

    return numero === '' ? null : `https://wa.me/${numero}?text=${encodeURIComponent(`${mensagem ?? ''}${url ?? ''}`)}`;
}

export default function iniciar(raiz, { post = postPadrao, doc = document, recarregar = () => window.location.reload() } = {}) {
    const toast = (mensagem, variante = 'success') => mostrarToast({ mensagem, variante, duracao: variante === 'danger' ? 8000 : 5000 }, doc);

    /** POST que devolve o corpo como objeto, mesmo em erro HTTP. */
    async function enviar(url, dados) {
        try {
            return lerJson(await post(url, dados));
        } catch (falha) {
            if (falha instanceof ErroHttp) {
                return { ...lerJson(falha.corpo), erroHttp: true };
            }

            return { erroRede: true, message: 'Sem conexão com o servidor. Confira a internet e tente de novo.' };
        }
    }

    iniciarAutocompletes(doc.getElementById('duplicar-os') ?? raiz);

    // --- Automação, WhatsApp pela API -------------------------------------
    doc.addEventListener('click', async (evento) => {
        const automacao = evento.target.closest?.('[data-os-automacao]');
        if (automacao) {
            evento.preventDefault();
            marcarCarregando(automacao, true);
            const corpo = await enviar(automacao.dataset.osAutomacao, { idOs: automacao.dataset.id, valor: automacao.dataset.valor });
            if (deuCerto(corpo)) {
                recarregar();

                return;
            }
            marcarCarregando(automacao, false);
            toast(mensagemDe(corpo, 'Falha ao alterar a automação.'), 'danger');

            return;
        }

        const whatsapp = evento.target.closest?.('[data-os-whatsapp-api]');
        if (whatsapp) {
            evento.preventDefault();
            marcarCarregando(whatsapp, true);
            const corpo = await enviar(whatsapp.dataset.osWhatsappApi, {});
            marcarCarregando(whatsapp, false);
            toast(mensagemDe(corpo, deuCerto(corpo) ? 'Enviado.' : 'Falha ao enviar pelo WhatsApp.'), deuCerto(corpo) ? 'success' : 'danger');
        }
    });

    // --- Links de aprovação e aceite --------------------------------------
    doc.querySelectorAll('[data-os-link]').forEach((modal) => {
        const q = (seletor) => modal.querySelector(seletor);
        const caixa = q('[data-os-link-caixa]');
        const campo = q('[data-os-link-campo]');
        const revogar = q('[data-os-link-revogar]');
        const gerar = q('[data-os-link-gerar]');
        const erro = q('[data-os-link-erro]');
        const mostrarErro = (texto) => {
            erro.textContent = texto;
            erro.hidden = texto === '';
        };
        const mostrarLink = (url) => {
            campo.value = url;
            caixa.hidden = url === '';
            revogar.hidden = url === '';
        };

        gerar.addEventListener('click', async () => {
            mostrarErro('');
            marcarCarregando(gerar, true);
            const dados = { idOs: modal.dataset.id, dias: q('input[name="dias"]').value };
            const exige = q('input[name="exige_token"]');
            if (exige) {
                dados.exige_token = exige.checked ? 1 : 0;
                dados.token_numeros = q('textarea[name="token_numeros"]')?.value ?? '';
            }
            const corpo = await enviar(modal.dataset.urlGerar, dados);
            marcarCarregando(gerar, false);
            if (deuCerto(corpo) && corpo.url) {
                mostrarLink(corpo.url);
                gerar.textContent = 'Gerar novo link';
                toast(`Link gerado. Válido até ${corpo.expira}. Copie e envie ao cliente.`);

                return;
            }
            mostrarErro(mensagemDe(corpo, 'Erro ao gerar o link.'));
        });

        revogar.addEventListener('click', async () => {
            if (!window.confirm('Revogar o link? O link atual deixará de funcionar.')) {
                return;
            }
            const corpo = await enviar(modal.dataset.urlRevogar, { idOs: modal.dataset.id });
            if (deuCerto(corpo)) {
                mostrarLink('');
                toast('O link foi desativado.');

                return;
            }
            mostrarErro(mensagemDe(corpo, 'Não foi possível revogar o link.'));
        });

        q('[data-os-link-copiar]').addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(campo.value);
                toast('Link copiado.');
            } catch {
                campo.select();
                toast('Não foi possível copiar sozinho: o link ficou selecionado, use Ctrl+C.', 'warning');
            }
        });

        q('[data-os-link-whatsapp]')?.addEventListener('click', async (evento) => {
            if (!modal.dataset.urlWhatsapp) {
                const url = linkWhatsApp(modal.dataset.telefone, modal.dataset.mensagem, campo.value);
                if (url) {
                    window.open(url, '_blank', 'noopener');
                }

                return;
            }
            const botao = evento.currentTarget;
            marcarCarregando(botao, true);
            const corpo = await enviar(modal.dataset.urlWhatsapp, {});
            marcarCarregando(botao, false);
            if (deuCerto(corpo) && corpo.url) {
                mostrarLink(corpo.url);
            }
            toast(mensagemDe(corpo, deuCerto(corpo) ? 'Enviado.' : 'Falha ao enviar pelo WhatsApp.'), deuCerto(corpo) ? 'success' : 'danger');
        });
    });

    // --- Projeto: vincular, desvincular, etapas e prévia da conversão -----
    const obra = doc.getElementById('vp-obra');
    const etapa = doc.getElementById('vp-etapa');
    const dialogoVincular = doc.getElementById('vincular-projeto');
    obra?.addEventListener('change', async () => {
        etapa.replaceChildren(new Option('— sem etapa —', ''));
        if (!obra.value) {
            return;
        }
        try {
            const corpo = lerJson(await get(`${dialogoVincular.dataset.urlEtapas}?obra_id=${encodeURIComponent(obra.value)}`));
            for (const item of corpo.etapas ?? []) {
                etapa.append(new Option(String(item.nome), String(item.id)));
            }
        } catch {
            toast('Não foi possível carregar as etapas do projeto.', 'warning');
        }
    });

    doc.addEventListener('submit', async (evento) => {
        const form = evento.target;
        const acao = form instanceof HTMLFormElement ? form.dataset.osProjeto : undefined;
        if (!acao) {
            return;
        }
        evento.preventDefault();

        if (acao === 'vincular' && !obra?.value) {
            obra?.focus();
            toast('Escolha o projeto.', 'warning');

            return;
        }
        if (acao === 'desvincular' && !window.confirm('Desvincular esta OS do projeto? A OS não é excluída.')) {
            return;
        }

        const botao = evento.submitter ?? doc.querySelector('[type=submit][form="form-vincular-projeto"]');
        marcarCarregando(botao, true);
        const corpo = await enviar(form.action, new FormData(form));
        if (deuCerto(corpo)) {
            recarregar();

            return;
        }
        marcarCarregando(botao, false);
        toast(mensagemDe(corpo, acao === 'vincular' ? 'Erro ao vincular.' : 'Erro ao desvincular.'), 'danger');
    });

    const previa = doc.querySelector('[data-os-previa]');
    const etapasBox = doc.querySelector('[data-os-previa-etapas]');
    const pontosBox = doc.querySelector('[data-os-previa-pontos]');
    if (previa && etapasBox && pontosBox) {
        let dados = null;

        const texto = (tag, conteudo, classe = '') => {
            const el = doc.createElement(tag);
            el.textContent = conteudo;
            el.className = classe;

            return el;
        };
        const desenharEtapas = () => {
            etapasBox.replaceChildren();
            if (!dados?.etapas?.length) {
                etapasBox.textContent = 'Sem serviços na OS.';

                return;
            }
            if (doc.querySelector('[data-os-etapas="padrao"]')?.checked) {
                etapasBox.textContent = 'As etapas padrão são criadas conforme o tipo escolhido.';

                return;
            }
            const lista = doc.createElement('ul');
            for (const item of dados.etapas) {
                lista.append(texto('li', `${item.codigo_eap} ${item.nome}: ${Number(item.peso_percentual).toFixed(2).replace('.', ',')}%`));
            }
            etapasBox.append(lista);
        };
        const desenharPontos = () => {
            pontosBox.replaceChildren();
            if (!dados?.produtos?.length) {
                pontosBox.textContent = 'A OS não tem produtos.';

                return;
            }
            for (const produto of dados.produtos) {
                const linha = doc.createElement('label');
                linha.className = 'mb-2 flex flex-wrap items-center gap-2 text-caption text-text';
                const seletor = doc.createElement('select');
                seletor.name = `pontos_por_produto[${Number(produto.produtos_id)}]`;
                seletor.setAttribute('form', 'form-converter-projeto');
                seletor.disabled = pontosBox.hidden;
                seletor.className = 'rounded-sm border border-input bg-field px-2 py-1';
                seletor.append(new Option('— não gerar —', 'nenhum'));
                for (const tipo of dados.tipos ?? []) {
                    seletor.append(new Option(String(tipo.rotulo), String(tipo.id), false, tipo.id === produto.tipo));
                }
                linha.append(texto('span', `${produto.descricao} (qtd ${produto.quantidade})`), seletor);
                pontosBox.append(linha);
            }
        };

        previa.addEventListener('click', async () => {
            if (dados) {
                return;
            }
            try {
                const corpo = lerJson(await get(previa.dataset.osPrevia));
                if (corpo.ok) {
                    dados = corpo;
                    desenharEtapas();
                    desenharPontos();
                } else {
                    etapasBox.textContent = corpo.erro || 'Não foi possível carregar a prévia.';
                }
            } catch {
                etapasBox.textContent = 'Falha ao carregar a prévia.';
            }
        });
        doc.querySelectorAll('[data-os-etapas]').forEach((radio) => radio.addEventListener('change', desenharEtapas));
        doc.querySelector('[data-os-gerar-pontos]')?.addEventListener('change', (evento) => {
            pontosBox.hidden = !evento.target.checked;
            pontosBox.querySelectorAll('select').forEach((seletor) => { seletor.disabled = pontosBox.hidden; });
        });
    }
}
