// Gráficos do relatório de atendimentos (views/relatorioatendimentos/relatorio.php),
// no Chart.js 4 de assets/vendor. Os dados chegam em page_data()
// ("relatorioatendimentos-dados") e as cores vêm dos tokens (--color-*), lidas
// de novo quando o modo claro/escuro muda. Cada gráfico é um <canvas
// data-grafico="..."> com aria-label.

import { lerJson } from '../../lib/dados.js';
import { carregarScript } from '../../lib/script.js';

const VENDOR = new URL('../../../vendor/', import.meta.url);

export function corDoToken(nome, estilo = getComputedStyle(document.documentElement)) {
    return estilo.getPropertyValue(`--color-${nome}`).trim();
}

/** "2026-12-07" → "07/12", sem passar pelo fuso (new Date("AAAA-MM-DD") é UTC). */
export function rotuloDoDia(data) {
    const [, mes, dia] = String(data).split('-');

    return `${dia}/${mes}`;
}

/** Configurações dos quatro gráficos a partir dos dados e das cores resolvidas. */
export function configuracoes(dados, c) {
    const eixos = {
        x: { grid: { display: false }, ticks: { color: c.texto } },
        y: { beginAtZero: true, grid: { color: c.grade }, ticks: { color: c.texto, precision: 0 } },
    };
    const base = { maintainAspectRatio: false, plugins: { legend: { display: false } } };
    const numero = (v) => Number(v) || 0;

    return {
        'atendimentos-dia': {
            type: 'line',
            data: {
                labels: dados.porDia.map((d) => rotuloDoDia(d.data)),
                datasets: [{ label: 'Atendimentos', data: dados.porDia.map((d) => numero(d.quantidade)), borderColor: c.info, backgroundColor: c.infoSoft, fill: true, tension: 0.3, pointRadius: 3 }],
            },
            options: { ...base, interaction: { mode: 'index', intersect: false }, scales: eixos },
        },
        'atendimentos-tecnico': {
            type: 'bar',
            data: {
                labels: dados.porTecnico.map((d) => d.tecnico),
                datasets: [{ label: 'Atendimentos', data: dados.porTecnico.map((d) => numero(d.quantidade)), backgroundColor: c.progressSoft, borderColor: c.progress, borderWidth: 1.5, borderRadius: 4 }],
            },
            options: { ...base, scales: eixos },
        },
        status: {
            type: 'doughnut',
            data: {
                labels: dados.porStatus.map((d) => d.status),
                datasets: [{
                    data: dados.porStatus.map((d) => numero(d.quantidade)),
                    backgroundColor: dados.porStatus.map((d) => (d.status === 'Finalizado' ? c.successSoft : c.warningSoft)),
                    borderColor: dados.porStatus.map((d) => (d.status === 'Finalizado' ? c.success : c.warning)),
                    borderWidth: 2,
                }],
            },
            options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom', labels: { color: c.texto, usePointStyle: true } } } },
        },
        'tempo-medio': {
            type: 'bar',
            data: {
                labels: dados.tempoMedio.map((d) => d.tecnico),
                datasets: [{ label: 'Horas', data: dados.tempoMedio.map((d) => numero(d.tempo_medio_horas)), backgroundColor: c.neutralSoft, borderColor: c.neutral, borderWidth: 1.5, borderRadius: 4 }],
            },
            options: { ...base, scales: { ...eixos, y: { ...eixos.y, ticks: { color: c.texto } } } },
        },
    };
}

function cores() {
    return {
        texto: corDoToken('muted'),
        grade: corDoToken('border'),
        info: corDoToken('info'),
        infoSoft: corDoToken('info-soft'),
        progress: corDoToken('accent-violet'),
        progressSoft: corDoToken('progress-soft'),
        success: corDoToken('success'),
        successSoft: corDoToken('success-soft'),
        warning: corDoToken('warning'),
        warningSoft: corDoToken('warning-soft'),
        neutral: corDoToken('accent-violet-mid'),
        neutralSoft: corDoToken('neutral-soft'),
    };
}

export default async function iniciar(raiz, doc = document) {
    const dados = lerJson('relatorioatendimentos-dados', null, doc);
    const canvas = [...raiz.querySelectorAll('canvas[data-grafico]')];
    if (!dados || canvas.length === 0) {
        return;
    }

    await carregarScript(new URL('chart.js/chart.umd.min.js', VENDOR).href, doc);

    const graficos = [];
    const desenhar = () => {
        for (const g of graficos.splice(0)) {
            g.destroy();
        }
        const configs = configuracoes(dados, cores());
        for (const el of canvas) {
            const config = configs[el.dataset.grafico];
            if (config) {
                graficos.push(new globalThis.Chart(el, config));
            }
        }
    };

    desenhar();
    // O modo claro/escuro troca data-tema-modo/class no <html>: redesenha com as cores novas.
    new MutationObserver(desenhar).observe(doc.documentElement, { attributes: true, attributeFilter: ['class', 'data-tema-modo', 'data-tema'] });
}
