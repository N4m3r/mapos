// Tela de configuração da Cora (views/cobrancas/configCora.php): testar a
// conexão, ver o diagnóstico, copiar a URL do webhook e registrá-lo na Cora.
// As rotas respondem JSON {message}; o erro vira texto na tela (nunca HTML).

import { ErroHttp, post } from '../../lib/http.js';

/** Mensagem legível de um erro do servidor, com o status quando não vem texto. */
export function mensagemDoErro(erro, acao) {
    if (erro instanceof ErroHttp) {
        if (erro.status === 403) {
            return 'Sessão expirada ou sem permissão (HTTP 403). Recarregue a página e tente de novo.';
        }

        const mensagem = erro.corpo?.message ?? erro.message;
        if (mensagem) {
            return String(mensagem);
        }

        return `Erro ao ${acao} (HTTP ${erro.status}).`;
    }

    return erro?.message ? String(erro.message) : `Erro ao ${acao}.`;
}

function mostrar(alvo, texto, erro = false) {
    if (!alvo) {
        return;
    }
    alvo.textContent = texto;
    alvo.classList.toggle('text-danger-ink', erro);
    alvo.classList.toggle('text-muted', !erro);
}

export default function iniciar(raiz) {
    const doc = raiz.ownerDocument ?? document;
    const resultado = (nome) => raiz.querySelector(`[data-cora-resultado="${nome}"]`);

    async function chamar(botao, url, aoResponder, resultadoDe, acao, rotulo) {
        const alvo = resultadoDe();
        botao.disabled = true;
        mostrar(alvo, `${rotulo}…`);

        try {
            aoResponder(await post(url, {}), alvo);
        } catch (erro) {
            mostrar(alvo, mensagemDoErro(erro, acao), true);
            if (botao.dataset.coraAcao === 'diagnostico') {
                const pre = raiz.querySelector('[data-cora-diagnostico]');
                if (pre) {
                    pre.hidden = true;
                }
            }
        } finally {
            botao.disabled = false;
        }
    }

    raiz.addEventListener('click', async (evento) => {
        const botao = evento.target.closest?.('[data-cora-acao]');
        if (!botao) {
            return;
        }

        const acao = botao.dataset.coraAcao;

        if (acao === 'testar') {
            await chamar(botao, raiz.dataset.urlTestar, (dados, alvo) => mostrar(alvo, dados?.message ?? 'Conexão estabelecida.'), () => resultado('testar'), 'testar a conexão', 'Testando');
        } else if (acao === 'diagnostico') {
            await chamar(botao, raiz.dataset.urlDiagnostico, (dados, alvo) => {
                const pre = raiz.querySelector('[data-cora-diagnostico]');
                if (pre) {
                    pre.textContent = JSON.stringify(dados, null, 2);
                    pre.hidden = false;
                }
                mostrar(alvo, 'Diagnóstico coletado.');
            }, () => resultado('testar'), 'gerar o diagnóstico', 'Coletando diagnóstico');
        } else if (acao === 'webhook') {
            await chamar(botao, raiz.dataset.urlWebhook, (dados, alvo) => mostrar(alvo, dados?.message ?? 'Webhook registrado.'), () => resultado('webhook'), 'registrar o webhook', 'Registrando');
        } else if (acao === 'copiar') {
            const campo = doc.getElementById('webhook_url');
            if (!campo) {
                return;
            }
            try {
                await globalThis.navigator.clipboard.writeText(campo.value);
                mostrar(resultado('webhook'), 'URL copiada.');
            } catch {
                campo.select();
                mostrar(resultado('webhook'), 'Não foi possível copiar sozinho: use Ctrl+C.', true);
            }
        }
    });
}
