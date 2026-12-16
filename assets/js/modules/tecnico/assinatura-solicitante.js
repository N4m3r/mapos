// Assinatura do solicitante da OS (views/tecnico/assinatura_solicitante.php):
// assinar no aparelho (AssinaturaManager, módulo ES), ou gerar o link
// público e enviar por WhatsApp, e-mail ou cópia. Os endpoints respondem JSON
// {success, message, ...}; o CSRF vai pelo post() de lib/http.js.

import { ErroHttp, post } from '../../lib/http.js';
import { AssinaturaManager } from '../../lib/assinatura.js';

/** Número para wa.me: só dígitos, com 55 na frente quando vier sem o país. */
export function numeroWhatsApp(texto) {
    const n = String(texto ?? '').replace(/\D/g, '');

    return n !== '' && n.length <= 11 ? `55${n}` : n;
}

export default function iniciar(raiz, { enviar = post, ir = (url) => { window.location.href = url; } } = {}) {
    const $ = (id) => raiz.querySelector(`#${id}`);
    const osId = raiz.dataset.osId;
    const base = `${(raiz.dataset.urlBase ?? '').replace(/\/$/, '')}/`;
    const aviso = $('asg-msg');

    const msg = (texto, ok) => {
        aviso.textContent = texto;
        aviso.className = `rounded-lg p-3 text-label-md ${ok ? 'bg-success-soft text-success-ink' : 'bg-danger-soft text-danger-ink'}`;
        aviso.hidden = false;
        aviso.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };
    const mensagemDe = (falha, padrao) => (falha instanceof ErroHttp && falha.corpo?.message ? falha.corpo.message : padrao);

    // ---- Abas ----
    const abas = [...raiz.querySelectorAll('[data-asg-aba]')];
    for (const aba of abas) {
        aba.addEventListener('click', () => {
            for (const outra of abas) {
                const ativa = outra === aba;
                outra.setAttribute('aria-selected', String(ativa));
                for (const classe of ['border-primary', 'bg-primary-tint', 'font-semibold']) {
                    outra.classList.toggle(classe, ativa);
                }
                outra.classList.toggle('border-border', !ativa);
                $(outra.dataset.asgAba).hidden = !ativa;
            }
        });
    }

    // ---- Quadro de assinatura ----
    const gerente = AssinaturaManager;
    let assinatura = null;
    if (gerente) {
        gerente.criar('solicitante', 'asg-canvas');
        assinatura = gerente.obter('solicitante');
    }
    $('asg-limpar').addEventListener('click', () => assinatura?.limpar());
    $('asg-desfazer').addEventListener('click', () => assinatura?.desfazer());

    const salvar = $('asg-salvar');
    const rotuloSalvar = (salvar.querySelector('span') ?? salvar).textContent.trim();
    const rotulo = (texto) => {
        const alvo = salvar.querySelector('span') ?? salvar;
        alvo.textContent = texto;
    };
    let enviando = false;
    salvar.addEventListener('click', async () => {
        if (enviando) {
            return;
        }
        if (!assinatura) {
            msg('O quadro de assinatura não carregou. Recarregue a página.', false);

            return;
        }
        const v = assinatura.validar();
        if (!v.ok) {
            msg(v.motivo, false);

            return;
        }
        enviando = true;
        salvar.disabled = true;
        rotulo('Enviando...');
        try {
            const res = await enviar(`${base}salvar_assinatura_solicitante`, {
                os_id: osId,
                assinatura: assinatura.obterImagem(),
                nome: $('asg-nome').value.trim(),
                documento: $('asg-doc').value.trim(),
            });
            if (res?.success) {
                rotulo('Salvo');
                msg(res.message || 'Assinatura registrada!', true);
                setTimeout(() => ir(`${base}visualizar/${osId}`), 1200);

                return;
            }
            msg(res?.message || 'Erro ao salvar.', false);
            rotulo(rotuloSalvar);
        } catch (falha) {
            const motivo = falha instanceof ErroHttp && falha.status === 403
                ? 'Sua sessão expirou. Recarregue a página e entre novamente.'
                : mensagemDe(falha, 'Não foi possível enviar a assinatura (sem conexão?).');
            msg(`${motivo} Sua assinatura continua na tela: toque em "Tentar novamente".`, false);
            rotulo('Tentar novamente');
        }
        enviando = false;
        salvar.disabled = false;
    });

    // ---- Link público ----
    const textoLink = $('asg-link-text');
    const linkAtual = () => textoLink?.textContent.trim() ?? '';
    const mostrarLink = (link) => {
        textoLink.textContent = link;
        $('asg-link-container').hidden = false;
    };

    $('asg-whats')?.addEventListener('click', () => {
        const link = linkAtual();
        if (!link) {
            msg('Gere o link primeiro.', false);

            return;
        }
        const num = numeroWhatsApp($('asg-wa-num').value);
        if (!num) {
            msg('Informe um número de WhatsApp.', false);

            return;
        }
        window.open(`https://wa.me/${num}?text=${encodeURIComponent(`Olá! Por favor, assine a confirmação do serviço neste link: ${link}`)}`, '_blank', 'noopener');
    });

    const comBotao = async (botao, tarefa, erroPadrao) => {
        botao.disabled = true;
        try {
            await tarefa();
        } catch (falha) {
            msg(mensagemDe(falha, erroPadrao), false);
        }
        botao.disabled = false;
    };

    $('asg-enviar-email')?.addEventListener('click', (e) => comBotao(e.currentTarget, async () => {
        const email = $('asg-email').value.trim();
        if (!email) {
            msg('Informe um e-mail.', false);

            return;
        }
        const res = await enviar(`${base}enviar_link_solicitante_email`, { os_id: osId, email });
        if (res?.success) {
            if (res.link) {
                mostrarLink(res.link);
            }
            msg(res.message || 'E-mail enviado!', true);
        } else {
            msg(res?.message || 'Erro ao enviar o e-mail.', false);
        }
    }, 'Erro de comunicação ao enviar o e-mail.'));

    $('asg-gerar-link')?.addEventListener('click', (e) => comBotao(e.currentTarget, async () => {
        const res = await enviar(`${base}gerar_link_solicitante`, { os_id: osId });
        if (res?.success) {
            mostrarLink(res.link);
            msg(`Link gerado! Válido até ${res.expira}.`, true);
        } else {
            msg(res?.message || 'Erro ao gerar link.', false);
        }
    }, 'Erro de comunicação ao gerar o link.'));

    $('asg-copiar')?.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(linkAtual());
            msg('Link copiado!', true);
        } catch {
            msg('Não foi possível copiar. Selecione o link e copie manualmente.', false);
        }
    });
}
