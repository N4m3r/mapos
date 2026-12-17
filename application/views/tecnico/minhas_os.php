<?php
/**
 * Minhas OS do técnico: abas por período, busca local e cartões com Abrir,
 * Ligar e WhatsApp. A busca roda em tecnico/busca (sem recarregar).
 *
 * @var string       $aba
 * @var string       $hoje
 * @var array<string,int> $contagens
 * @var list<object> $ordens
 */
$this->load->helper('tecnico_inicio');
$this->load->view('tecnico/_topo', [
    'titulo' => 'Minhas OS',
    'voltar_url' => site_url('tecnico'),
]);

$vaziosMsg = [
    'hoje' => 'Nenhuma visita hoje.',
    'proximos' => 'Nenhuma visita nos próximos dias.',
    'atrasadas' => 'Nenhuma visita atrasada. Tudo em dia!',
    'concluidas' => 'Nenhuma visita concluída recentemente.',
];
?>
<div class="flex flex-col gap-4" <?= js_module('tecnico/busca') ?>>
    <nav aria-label="Filtrar visitas" class="-mx-1 flex gap-1 overflow-x-auto px-1">
        <?php foreach (TecnicoInicio::ABAS as $k => $rot) { ?>
            <a href="<?= e(site_url('tecnico/os?aba=' . $k)) ?>"
               class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded-full border px-4 text-label-md whitespace-nowrap focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring <?= $aba === $k ? 'border-primary bg-primary-tint font-semibold text-text' : 'border-border bg-surface text-muted hover:text-text' ?>"
               <?= $aba === $k ? 'aria-current="page"' : '' ?>>
                <?= e($rot) ?>
                <span class="rounded-full px-1.5 text-caption <?= ($k === 'atrasadas' && ! empty($contagens[$k])) ? 'bg-warning-soft text-warning-ink' : 'bg-surface-subtle text-muted' ?>"><?= e((int) ($contagens[$k] ?? 0)) ?></span>
            </a>
        <?php } ?>
    </nav>

    <?= component('input', ['name' => 'busca', 'label' => 'Buscar cliente, número ou endereço', 'hide_label' => true, 'type' => 'search', 'placeholder' => 'Buscar cliente, número ou endereço', 'attrs' => ['data-busca-campo' => '', 'autocomplete' => 'off']]) ?>

    <ul class="flex flex-col gap-3">
        <?php foreach ($ordens as $os) {
            [$rotTxt, $rotCls] = TecnicoInicio::rotuloOs($os, $hoje);
            [$variante, $icone] = TecnicoInicio::pillDaClasse($rotCls);
            $h = TecnicoInicio::horaVisita($os);
            $dEf = (string) TecnicoInicio::dataEfetiva($os);
            $quando = $dEf !== '' ? date('d/m', strtotime($dEf)) . ($h ? ' às ' . $h : '') : 'Sem data';
            $end = TecnicoInicio::enderecoCurto($os);
            $tipo = trim((string) ($os->tipo_servico ?? ''));
            if ($tipo !== '') {
                $this->load->helper('tipo_servico');
                if (function_exists('tipo_servico_valido') && tipo_servico_valido($tipo)) {
                    $tipo = tipo_servico_rotulo($tipo);
                }
            }
            $fone = ! empty($os->celular) ? $os->celular : (! empty($os->telefone) ? $os->telefone : '');
            $foneTel = preg_replace('/[^\d+]/', '', (string) $fone);
            $wa = TecnicoInicio::foneWhats($fone);
            ?>
            <li class="flex flex-col gap-2 rounded-xl border border-border bg-surface p-4" data-busca="<?= e(TecnicoInicio::textoBusca($os)) ?>">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-label-md text-text"><?= e($quando) ?></span>
                    <?= component('pill-status', ['label' => $rotTxt, 'variant' => $variante]) ?>
                </div>
                <h2 class="text-heading-sm text-text"><?= e($os->nomeCliente ?: 'Cliente') ?> <small class="text-caption font-normal text-muted">(OS <?= e(sprintf('%04d', (int) $os->idOs)) ?>)</small></h2>
                <?php if ($end !== '') { ?>
                    <p class="inline-flex items-start gap-2 text-body-md text-muted"><?= icon('map-pin', ['class' => 'mt-0.5 size-4']) ?><span><?= e($end) ?></span></p>
                <?php } ?>
                <?php if ($tipo !== '') { ?>
                    <p class="inline-flex items-start gap-2 text-body-md text-muted"><?= icon('wrench', ['class' => 'mt-0.5 size-4']) ?><span><?= e($tipo) ?></span></p>
                <?php } ?>
                <?php if (! empty($os->nao_programada)) { ?>
                    <p class="inline-flex items-start gap-2 text-body-md text-muted"><?= icon('circle-alert', ['class' => 'mt-0.5 size-4']) ?><span>Atividade não programada</span></p>
                <?php } ?>
                <div class="mt-1 flex flex-wrap gap-2">
                    <?= component('button', ['label' => 'Abrir', 'icon' => 'chevron-right', 'variant' => 'outline', 'href' => site_url('tecnico/visualizar/' . (int) $os->idOs), 'class' => 'min-h-11 flex-1']) ?>
                    <?php if ($foneTel !== '') { ?>
                        <?= component('button', ['label' => 'Ligar', 'icon' => 'phone', 'variant' => 'ghost', 'href' => 'tel:' . $foneTel, 'class' => 'min-h-11']) ?>
                    <?php } ?>
                    <?php if ($wa !== '') { ?>
                        <?= component('button', ['label' => 'WhatsApp', 'icon' => 'message-circle', 'variant' => 'ghost', 'href' => 'https://wa.me/' . $wa, 'class' => 'min-h-11', 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
                    <?php } ?>
                </div>
            </li>
        <?php } ?>
    </ul>

    <?php if (empty($ordens)) { ?>
        <?= component('empty-state', [
            'title' => $vaziosMsg[$aba],
            'icon' => 'circle-check',
            'action' => $aba === 'hoje' ? component('button', ['label' => 'Ver os próximos dias', 'icon' => 'calendar', 'variant' => 'outline', 'href' => site_url('tecnico/os?aba=proximos')]) : null,
        ]) ?>
    <?php } ?>

    <div data-busca-vazio hidden>
        <?= component('empty-state', ['title' => 'Nada encontrado para essa busca.', 'icon' => 'search-x']) ?>
    </div>

    <?php if (! empty($pode_criar_atividade)) { ?>
        <?= component('button', ['label' => 'Nova atividade não programada', 'icon' => 'plus', 'variant' => 'outline', 'href' => site_url('tecnico/nova_atividade'), 'class' => 'min-h-12']) ?>
    <?php } ?>
</div>

<?php $this->load->view('tecnico/_nav', ['nav_ativo' => 'os', 'pode_ver_sistema' => isset($pode_ver_sistema) ? $pode_ver_sistema : false]); ?>
