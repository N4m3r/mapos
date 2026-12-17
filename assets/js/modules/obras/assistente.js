// Assistente "Novo projeto" (views/obras/adicionar.php): 3 passos numa página.
// Dados do servidor em <script type="application/json" id="dados-assistente">:
// { pontos: {tipo: {rotulo}}, sugeridos: {tipoProjeto: [tipos]}, urlEtapas }.

import { lerJson } from '../../lib/dados.js';
import { get } from '../../lib/http.js';

export function dataParaTempo(texto) {
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(texto).trim());

    return m ? new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3])).getTime() : null;
}

export default function iniciar(raiz) {
    const dados = lerJson('dados-assistente', { pontos: {}, sugeridos: {}, urlEtapas: '' });
    const $ = (seletor) => raiz.querySelector(seletor);
    const $$ = (seletor) => [...raiz.querySelectorAll(seletor)];
    const form = $('#formObra');
    if (!form) {
        return;
    }

    let passo = 1;
    let tipoAtual = '';
    let tipoCarregado = null;
    let tipoPontos = null;

    const tipoValor = () => {
        const marcado = $('.pa-tipo[aria-checked="true"]');
        if (!marcado) {
            return '';
        }

        return marcado.dataset.tipo === 'outro' ? $('#campo-tipo_outro').value.trim() : marcado.dataset.valor;
    };
    const erro = (nome, texto = null, ligado = true) => {
        const el = $(`[data-erro="${nome}"]`);
        if (el) {
            if (texto) {
                el.textContent = texto;
            }
            el.hidden = !ligado;
        }
    };
    const limparErros = () => $$('[data-erro]').forEach((el) => { el.hidden = true; });

    for (const botao of $$('.pa-tipo')) {
        botao.addEventListener('click', () => {
            $$('.pa-tipo').forEach((b) => b.setAttribute('aria-checked', 'false'));
            botao.setAttribute('aria-checked', 'true');
            tipoAtual = botao.dataset.tipo;
            $('#paOutro').hidden = tipoAtual !== 'outro';
            if (tipoAtual === 'outro') {
                $('#campo-tipo_outro').focus();
            }
            erro('tipo', null, false);
        });
    }
    $('#campo-nome').addEventListener('input', () => erro('nome', null, false));
    $('#campo-tipo_outro').addEventListener('input', () => erro('tipo', null, false));
    for (const id of ['#campo-data_inicio_prevista', '#campo-data_fim_prevista']) {
        $(id).addEventListener('change', () => erro('datas', null, false));
    }

    const itemEtapa = (nome) => {
        const li = document.createElement('li');
        const rotulo = document.createElement('label');
        rotulo.className = 'flex items-center gap-2 text-body-md text-text';
        const caixa = document.createElement('input');
        caixa.type = 'checkbox';
        caixa.name = 'etapas[]';
        caixa.value = nome;
        caixa.checked = true;
        caixa.className = 'size-4 accent-primary';
        const texto = document.createElement('span');
        texto.textContent = nome;
        rotulo.append(caixa, texto);
        li.append(rotulo);

        return li;
    };
    const aviso = (lista, texto) => {
        const li = document.createElement('li');
        li.className = 'text-caption text-muted';
        li.dataset.aviso = '';
        li.textContent = texto;
        lista.replaceChildren(li);
    };

    async function carregarEtapas() {
        const v = tipoValor();
        if (tipoCarregado === v) {
            return;
        }
        tipoCarregado = v;
        const ul = $('#paEtapas');
        aviso(ul, 'Carregando etapas...');
        try {
            const r = await get(`${dados.urlEtapas}?tipo=${encodeURIComponent(v)}`);
            const etapas = (typeof r === 'object' && r?.etapas) || [];
            if (etapas.length === 0) {
                aviso(ul, 'Nenhuma etapa sugerida. Adicione abaixo.');
            } else {
                ul.replaceChildren(...etapas.map(itemEtapa));
            }
        } catch {
            aviso(ul, 'Não foi possível carregar as etapas sugeridas. Adicione as suas abaixo.');
        }
    }

    function adicionarEtapa() {
        const campo = $('#campo-paEtapaExtra');
        const nome = campo.value.trim();
        if (!nome) {
            return;
        }
        const existente = $$('#paEtapas input').find((i) => i.value.toLowerCase() === nome.toLowerCase());
        if (existente) {
            existente.checked = true;
        } else {
            $('#paEtapas [data-aviso]')?.remove();
            $('#paEtapas').append(itemEtapa(nome));
        }
        campo.value = '';
        campo.focus();
    }
    $('#paEtapaAdd').addEventListener('click', adicionarEtapa);
    $('#campo-paEtapaExtra').addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            adicionarEtapa();
        }
    });

    function ajustar(entrada, delta) {
        let v = (parseInt(entrada.value, 10) || 0) + delta;
        v = Math.max(0, Math.min(500, v));
        if (String(v) !== entrada.value && entrada.value !== '') {
            entrada.value = String(v);
        }
    }
    const stepper = (tipo) => {
        const p = dados.pontos[tipo];
        const caixa = document.createElement('div');
        caixa.className = 'pa-ponto flex items-center justify-between gap-3 rounded-md border border-border px-3 py-2';
        caixa.dataset.tipo = tipo;
        const nome = document.createElement('span');
        nome.className = 'text-label-md text-text';
        nome.textContent = p.rotulo;
        const grupo = document.createElement('span');
        grupo.className = 'pa-step inline-flex items-center gap-1';
        const entrada = document.createElement('input');
        entrada.type = 'number';
        entrada.min = '0';
        entrada.max = '500';
        entrada.value = '0';
        entrada.name = `pontos[${tipo}]`;
        entrada.className = 'w-16 rounded-sm border border-input bg-field px-2 py-1 text-center text-body-md text-text';
        entrada.setAttribute('aria-label', `Quantidade de ${p.rotulo}`);
        entrada.addEventListener('input', () => ajustar(entrada, 0));
        const botao = (texto, rotulo, delta) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'inline-flex size-9 items-center justify-center rounded-md border border-hairline-cool text-text hover:bg-surface-subtle';
            b.textContent = texto;
            b.setAttribute('aria-label', `${rotulo} ${p.rotulo}`);
            b.addEventListener('click', () => ajustar(entrada, delta));

            return b;
        };
        grupo.append(botao('−', 'Menos', -1), entrada, botao('+', 'Mais', 1));
        caixa.append(nome, grupo);

        return caixa;
    };
    function montarPontos() {
        if (tipoPontos === tipoAtual) {
            return;
        }
        tipoPontos = tipoAtual;
        const sugeridos = dados.sugeridos[tipoAtual] || dados.sugeridos.outro || [];
        $('#paPontos').replaceChildren(...sugeridos.map(stepper));
        $('#paPontosMais').replaceChildren(...Object.keys(dados.pontos).filter((t) => !sugeridos.includes(t)).map(stepper));
    }
    const alternar = (botao, alvo) => {
        const aberto = botao.getAttribute('aria-expanded') === 'true';
        botao.setAttribute('aria-expanded', String(!aberto));
        alvo.hidden = aberto;
    };
    $('#paMais').addEventListener('click', (e) => alternar(e.currentTarget, $('#paPontosMais')));
    $('#paDetalhesBt').addEventListener('click', (e) => alternar(e.currentTarget, $('#paDetalhes')));

    function resumo() {
        const etapas = $$('#paEtapas input:checked').length;
        let total = 0;
        const partes = [];
        for (const entrada of $$('.pa-step input')) {
            const v = parseInt(entrada.value, 10) || 0;
            if (v > 0) {
                total += v;
                partes.push(`${v} ${dados.pontos[entrada.closest('.pa-ponto').dataset.tipo].rotulo}`);
            }
        }
        const linhas = [
            ['Projeto', $('#campo-nome').value.trim()],
            ['Cliente', $('#cliente-busca').value.trim() || 'Não informado'],
            ['Tipo', tipoValor()],
            ['Etapas', String(etapas)],
            ['Pontos', total ? `${total} (${partes.join(', ')})` : 'Nenhum'],
            ['Técnicos', String($$('input[name="tecnicos[]"]:checked').length)],
        ];
        const dl = document.createElement('dl');
        dl.className = 'grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-body-md';
        for (const [rotulo, valor] of linhas) {
            const dt = document.createElement('dt');
            dt.className = 'text-label-md text-muted';
            dt.textContent = rotulo;
            const dd = document.createElement('dd');
            dd.className = 'text-text';
            dd.textContent = valor;
            dl.append(dt, dd);
        }
        const titulo = document.createElement('h3');
        titulo.className = 'text-heading-sm text-text';
        titulo.textContent = 'Resumo';
        $('#paResumo').replaceChildren(titulo, dl);
    }

    function validar(n) {
        let ok = true;
        limparErros();
        if (n === 1) {
            if (!$('#campo-nome').value.trim()) {
                erro('nome');
                $('#campo-nome').focus();
                ok = false;
            }
            if (!tipoValor()) {
                erro('tipo', tipoAtual === 'outro' ? 'Informe qual é o tipo.' : 'Escolha o tipo do projeto.');
                if (ok) {
                    (tipoAtual === 'outro' ? $('#campo-tipo_outro') : $('.pa-tipo')).focus();
                }
                ok = false;
            }
            const busca = $('#cliente-busca');
            if (ok && !busca.checkValidity()) {
                busca.reportValidity();
                ok = false;
            }
        }
        if (n === 3) {
            const a = dataParaTempo($('#campo-data_inicio_prevista').value);
            const b = dataParaTempo($('#campo-data_fim_prevista').value);
            if (a && b && b < a) {
                erro('datas');
                $('#campo-data_fim_prevista').focus();
                ok = false;
            }
        }

        return ok;
    }

    function ir(n) {
        passo = n;
        for (const painel of $$('[data-painel]')) {
            painel.hidden = painel.dataset.painel !== String(n);
        }
        for (const li of $$('#paPassos li')) {
            const p = Number(li.dataset.passo);
            li.dataset.estado = p === n ? 'ativo' : p < n ? 'feito' : '';
            if (p === n) {
                li.setAttribute('aria-current', 'step');
            } else {
                li.removeAttribute('aria-current');
            }
        }
        $('#paVoltar').hidden = n === 1;
        $('#paAvancar').hidden = n === 3;
        $('#paCriar').hidden = n !== 3;
        $('#paInfo').textContent = `Passo ${n} de 3`;
        if (n === 2) {
            carregarEtapas();
            montarPontos();
        }
        if (n === 3) {
            resumo();
        }
        $('#paPassos').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    $('#paAvancar').addEventListener('click', () => {
        if (validar(passo)) {
            $('#tipo_obra').value = tipoValor();
            ir(passo + 1);
        }
    });
    $('#paVoltar').addEventListener('click', () => passo > 1 && ir(passo - 1));
    for (const li of $$('#paPassos li')) {
        li.addEventListener('click', () => Number(li.dataset.passo) < passo && ir(Number(li.dataset.passo)));
    }
    form.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT' && !['submit', 'search'].includes(e.target.type)) {
            e.preventDefault();
            if (passo < 3) {
                $('#paAvancar').click();
            }
        }
    });
    form.addEventListener('submit', (e) => {
        if (!validar(1)) {
            e.preventDefault();
            ir(1);

            return;
        }
        if (!validar(3)) {
            e.preventDefault();
            ir(3);

            return;
        }
        $('#tipo_obra').value = tipoValor();
        $('#paCriar').disabled = true;
    });
}
