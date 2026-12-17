// Agenda da equipe (views/agenda/agenda.php), no FullCalendar 6 de
// assets/vendor, como a agenda do painel (modules/painel/painel.js).
//
// - Eventos de agenda/eventos (JSON), filtrados pelo técnico escolhido; a cor
//   de cada técnico aparece na borda do evento (o fundo e o texto seguem os
//   tokens, para manter o contraste nos modos claro e escuro).
// - Com data-editavel="true", arrastar uma OS reagenda em agenda/mover (POST
//   os_id e inicio AAAA-MM-DD HH:MM). Se o servidor recusa (OS finalizada,
//   sem permissão), o evento volta para o lugar e o motivo aparece num toast.
// - Clicar numa OS abre a OS (o evento traz a url).
//
// A biblioteca só é carregada quando a tela tem o calendário.

import { ErroHttp, get, post } from '../../lib/http.js';
import { carregarScript } from '../../lib/script.js';
import { mostrarToast } from '../../lib/toast.js';

const VENDOR = new URL('../../../vendor/', import.meta.url);

const dois = (n) => String(n).padStart(2, '0');

/** Date (hora local) → "AAAA-MM-DD HH:MM", o formato que agenda/mover aceita. */
export function formatarInicio(data) {
    return `${data.getFullYear()}-${dois(data.getMonth() + 1)}-${dois(data.getDate())} ${dois(data.getHours())}:${dois(data.getMinutes())}`;
}

/** URL de agenda/eventos com o período visível e o técnico escolhido. */
export function urlDosEventos(base, inicio, fim, tecnico = '') {
    const url = new URL(base, 'http://x');
    url.searchParams.set('start', inicio);
    url.searchParams.set('end', fim);
    if (tecnico) {
        url.searchParams.set('tecnico', tecnico);
    }

    return base.startsWith('http') ? url.href : url.pathname + url.search;
}

/** Mensagem do servidor para um reagendamento recusado. */
export function mensagemDoErro(erro) {
    if (erro instanceof ErroHttp) {
        return erro.corpo?.mensagem || erro.corpo?.message || (erro.status === 403 ? 'Você não tem permissão para reagendar O.S.' : 'Erro ao reagendar.');
    }

    return 'Erro ao reagendar.';
}

export default async function iniciar(raiz, doc = document) {
    const alvo = raiz.querySelector('[data-agenda-calendario]');
    if (!alvo) {
        return;
    }

    // As cores dos técnicos vêm do servidor em data-cor; o estilo é aplicado
    // pelo CSSOM, que a CSP aceita.
    for (const marca of raiz.querySelectorAll('[data-cor]')) {
        marca.style.backgroundColor = marca.dataset.cor;
    }

    const aviso = (mensagem, ok) => mostrarToast({ mensagem, variante: ok ? 'success' : 'danger' }, doc);

    await carregarScript(new URL('fullcalendar/fullcalendar.global.min.js', VENDOR).href, doc);
    await carregarScript(new URL('fullcalendar/locales/pt-br.global.min.js', VENDOR).href, doc);

    const filtro = raiz.querySelector('[data-agenda-tecnico]');
    const editavel = raiz.dataset.editavel === 'true';
    const celular = globalThis.matchMedia?.('(max-width: 767px)').matches ?? false;

    alvo.querySelector('[data-agenda-carregando]')?.remove();

    const agenda = new globalThis.FullCalendar.Calendar(alvo, {
        locale: 'pt-br',
        initialView: celular ? 'listWeek' : 'timeGridWeek',
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek' },
        buttonHints: { prev: 'Anterior', next: 'Próximo', today: 'Ir para hoje' },
        slotMinTime: '06:00:00',
        slotMaxTime: '22:00:00',
        allDaySlot: false,
        nowIndicator: true,
        height: 'auto',
        editable: editavel,
        eventDurationEditable: false,
        events: (periodo, sucesso, falha) => {
            get(urlDosEventos(raiz.dataset.eventos, periodo.startStr, periodo.endStr, filtro?.value ?? ''))
                .then((eventos) => sucesso(Array.isArray(eventos) ? eventos : []))
                .catch((erro) => {
                    aviso(erro instanceof ErroHttp && erro.status === 403 ? 'Sua sessão expirou. Recarregue a página.' : 'Não foi possível carregar a agenda.', false);
                    falha(erro);
                });
        },
        // A cor do técnico vira só a borda; fundo e texto vêm dos tokens.
        eventDataTransform: (evento) => ({ ...evento, color: undefined, extendedProps: { ...evento.extendedProps, cor: evento.color } }),
        eventClassNames: (info) => (info.event.classNames.includes('agenda-concluida') ? ['opacity-60', 'line-through'] : []),
        eventDidMount: (info) => {
            const { cor, tecnico, status, local } = info.event.extendedProps;
            info.el.style.setProperty('--fc-event-bg-color', 'var(--color-surface-subtle)');
            info.el.style.setProperty('--fc-event-border-color', cor || 'var(--color-muted)');
            info.el.style.borderLeftWidth = '4px';
            info.el.title = `${info.event.title}\n${tecnico} · ${status}${local ? `\n${local}` : ''}`;
        },
        eventDrop: (info) => {
            post(raiz.dataset.mover, { os_id: info.event.id, inicio: formatarInicio(info.event.start) })
                .then((resposta) => {
                    aviso(resposta.mensagem || resposta.message, Boolean(resposta.result));
                    if (!resposta.result) {
                        info.revert();
                    }
                })
                .catch((erro) => {
                    aviso(mensagemDoErro(erro), false);
                    info.revert();
                });
        },
    });

    agenda.render();
    filtro?.addEventListener('change', () => agenda.refetchEvents());
}
