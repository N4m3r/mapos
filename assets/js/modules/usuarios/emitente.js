// Formulário do emitente (views/mapos/emitente.php): preenche o endereço pelo
// CEP (o mesmo do cadastro de cliente) e, com o botão [data-buscar-cnpj-emitente],
// os dados da empresa pelo CNPJ (Receita, na cadeia de APIs do cliente).
// Razão social vai em "nome" e nome fantasia em "nome_fantasia".

import { mostrarErroDoCampo } from '../../lib/formulario.js';
import { somenteDigitos } from '../../lib/mascaras.js';
import { mostrarToast } from '../../lib/toast.js';
import { consultarCnpj, ligarBuscas, preencherSobrescrevendo } from '../clientes/formulario.js';

/** Campos do emitente a partir dos que consultarCnpj() devolve (nomes do cadastro de cliente). */
export function camposDoEmitente(dados) {
    if (!dados) {
        return null;
    }
    const { nomeCliente, contato, ...resto } = dados;

    return { ...resto, nome: nomeCliente, nome_fantasia: contato };
}

export default function iniciar(raiz) {
    const formulario = raiz.matches?.('form') ? raiz : raiz.querySelector('form');
    if (!formulario) {
        return;
    }

    ligarBuscas(formulario, formulario);

    const botao = raiz.querySelector('[data-buscar-cnpj-emitente]');
    const cnpjCampo = formulario.elements.namedItem('cnpj');
    botao?.addEventListener('click', async () => {
        const cnpj = somenteDigitos(cnpjCampo?.value);
        if (cnpj.length !== 14) {
            mostrarErroDoCampo(cnpjCampo, 'Digite um CNPJ com 14 números para buscar os dados da empresa.');
            cnpjCampo?.focus();
            return;
        }

        botao.disabled = true;
        botao.setAttribute('aria-busy', 'true');
        try {
            const dados = camposDoEmitente(await consultarCnpj(cnpj));
            if (!dados) {
                mostrarErroDoCampo(cnpjCampo, 'CNPJ não encontrado na Receita.');
                return;
            }

            mostrarErroDoCampo(cnpjCampo, '');
            const preenchidos = preencherSobrescrevendo(formulario, dados);
            mostrarToast({
                variante: 'success',
                mensagem: preenchidos ? `${preenchidos} campos preenchidos com os dados da Receita. Confira antes de salvar.` : 'Os campos já estavam preenchidos; nada foi alterado.',
            });
        } catch {
            mostrarErroDoCampo(cnpjCampo, 'Não foi possível consultar o CNPJ agora. Tente de novo em instantes.');
        } finally {
            botao.disabled = false;
            botao.removeAttribute('aria-busy');
        }
    });
}
