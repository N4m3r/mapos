<?php
/**
 * Agenda da equipe (ADR-005, F6): OS com data de atendimento agendada, por
 * técnico, no FullCalendar 6 de assets/vendor (como a agenda do painel).
 *
 * O módulo agenda/agenda.js busca os eventos em agenda/eventos (JSON), mostra
 * a cor de cada técnico no marcador do evento e, com permissão de editar,
 * reagenda a OS arrastada em agenda/mover. A ação principal (Atribuir /
 * agendar OS) fica na topbar, pelo controller.
 *
 * @var list<object> $tecnicos     idUsuarios, nome, cor
 * @var bool         $podeEditar
 * @var bool         $disponivel   coluna data_agendamento existe
 * @var list<object> $semData      OS com técnico e sem data
 */
$caixa = 'rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6';
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('agenda/agenda') ?>
     data-eventos="<?= e(site_url('agenda/eventos')) ?>"
     data-mover="<?= e(site_url('agenda/mover')) ?>"
     data-editavel="<?= $podeEditar ? 'true' : 'false' ?>">
    <?= component('page-header', [
        'title' => 'Agenda da equipe',
        'icon' => 'calendar',
        'subtitle' => 'Visão semanal das OS de cada técnico' . ($podeEditar ? '. Arraste uma OS para outro horário para reagendar.' : '.'),
        'actions' => array_values(array_filter([
            $podeEditar ? component('button', ['label' => 'Atribuir / agendar OS', 'icon' => 'plus', 'variant' => 'success', 'href' => site_url('os/atribuir')]) : null,
            component('button', ['label' => 'Painel de SLA', 'icon' => 'history', 'variant' => 'teal', 'href' => site_url('sla')]),
        ])),
    ]) ?>

    <?php if (! $disponivel) { ?>
        <?= component('alert', ['variant' => 'warning', 'message' => 'O campo de agendamento ainda não existe no banco. Rode as migrations (Configurações > Atualizar banco de dados).']) ?>
    <?php } ?>

    <div class="grid gap-4 xl:grid-cols-[minmax(0,1fr)_18rem]">
        <section class="<?= e($caixa) ?> min-w-0" aria-labelledby="titulo-calendario">
            <h2 id="titulo-calendario" class="sr-only">Calendário</h2>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="sm:w-64">
                    <?= component('select', [
                        'name' => 'tecnico',
                        'id' => 'filtro-tecnico',
                        'label' => 'Técnico',
                        'placeholder' => 'Todos',
                        'options' => array_column(array_map(static fn ($t) => [(string) (int) $t->idUsuarios, (string) $t->nome], $tecnicos), 1, 0),
                        'attrs' => ['data-agenda-tecnico' => true],
                    ]) ?>
                </div>
                <ul class="flex flex-wrap gap-x-4 gap-y-1 text-caption text-muted" aria-label="Cor de cada técnico">
                    <?php foreach ($tecnicos as $t) { ?>
                        <li class="inline-flex items-center gap-1.5"><span class="size-3 rounded-xs bg-neutral" data-cor="<?= e((string) $t->cor) ?>" aria-hidden="true"></span><?= e((string) $t->nome) ?></li>
                    <?php } ?>
                    <li class="inline-flex items-center gap-1.5"><span class="size-3 rounded-xs bg-muted" aria-hidden="true"></span>Sem técnico</li>
                </ul>
            </div>

            <div class="painel-agenda mt-4 min-h-96" data-agenda-calendario aria-live="polite">
                <p class="text-caption text-muted" data-agenda-carregando>Carregando a agenda…</p>
            </div>
        </section>

        <aside class="<?= e($caixa) ?> min-w-0 self-start" aria-labelledby="titulo-sem-data">
            <h2 id="titulo-sem-data" class="text-heading-sm text-text">Com técnico e sem data</h2>
            <?php if (empty($semData)) { ?>
                <?= component('empty-state', ['title' => 'Nenhuma OS', 'message' => 'Todas as OS com técnico já têm data.', 'icon' => 'circle-check', 'class' => 'mt-3 border-0 px-2 py-6']) ?>
            <?php } else { ?>
                <ul class="mt-3 divide-y divide-border">
                    <?php foreach ($semData as $os) { ?>
                        <li class="py-2">
                            <?= component('link', ['label' => '#' . (int) $os->idOs . ' ' . (string) $os->nomeCliente, 'href' => site_url('os/visualizar/' . (int) $os->idOs), 'class' => 'font-medium [overflow-wrap:anywhere]']) ?>
                            <p class="text-caption text-muted"><?= e(trim((string) $os->tecnico . ' · ' . (string) $os->status, ' ·')) ?></p>
                        </li>
                    <?php } ?>
                </ul>
            <?php } ?>
        </aside>
    </div>
</div>
