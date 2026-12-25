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
    <nav aria-label="Filtrar visitas" class="grid grid-cols-2 gap-2 sm:grid-cols-4">
        <?php foreach (TecnicoInicio::ABAS as $k => $rot) { ?>
            <a href="<?= e(site_url('tecnico/os?aba=' . $k)) ?>"
               class="flex min-h-13 items-center justify-center gap-2 rounded-lg border-2 px-2 py-1.5 text-center text-base font-bold focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring <?= e($aba === $k ? 'border-azulescuro bg-azulescuro text-on-dark' : 'border-border bg-surface text-text hover:bg-surface-subtle') ?>"
               <?= $aba === $k ? 'aria-current="page"' : '' ?>>
                <?= e($rot) ?>
                <span class="min-w-6 rounded-full px-2 text-label-md <?= e($aba === $k ? 'bg-surface text-azulescuro-ink' : (($k === 'atrasadas' && ! empty($contagens[$k])) ? 'bg-danger text-on-dark' : 'bg-surface-subtle text-text')) ?>"><?= e((int) ($contagens[$k] ?? 0)) ?></span>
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
            $bordaEsq = ['info' => 'border-l-info', 'warning' => 'border-l-warning', 'success' => 'border-l-success', 'danger' => 'border-l-danger', 'progress' => 'border-l-progress'];
            $fone = ! empty($os->celular) ? $os->celular : (! empty($os->telefone) ? $os->telefone : '');
            $foneTel = preg_replace('/[^\d+]/', '', (string) $fone);
            $wa = TecnicoInicio::foneWhats($fone);
            ?>
            <li class="flex flex-col gap-2 rounded-xl border border-l-6 border-border bg-surface p-4 shadow-elev-1 <?= e($bordaEsq[$variante] ?? 'border-l-border') ?>" data-busca="<?= e(TecnicoInicio::textoBusca($os)) ?>">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-lg font-extrabold text-text"><?= e($quando) ?></span>
                    <?= component('pill-status', ['label' => $rotTxt, 'variant' => $variante]) ?>
                </div>
                <h2 class="text-lg font-extrabold text-text [overflow-wrap:anywhere]"><?= e($os->nomeCliente ?: 'Cliente') ?> <small class="text-caption font-normal text-muted">(OS <?= e(sprintf('%04d', (int) $os->idOs)) ?>)</small></h2>
                <?php if ($end !== '') { ?>
                    <p class="inline-flex items-start gap-2 text-body-md text-muted"><?= icon('map-pin', ['class' => 'mt-0.5 size-4']) ?><span><?= e($end) ?></span></p>
                <?php } ?>
                <?php if ($tipo !== '') { ?>
                    <p class="inline-flex items-start gap-2 text-body-md text-muted"><?= icon('wrench', ['class' => 'mt-0.5 size-4']) ?><span><?= e($tipo) ?></span></p>
                <?php } ?>
                <?php if (! empty($os->nao_programada)) { ?>
                    <p class="inline-flex items-start gap-2 text-body-md text-muted"><?= icon('circle-alert', ['class' => 'mt-0.5 size-4']) ?><span>Atividade não programada</span></p>
                <?php } ?>
                <div class="mt-2 grid grid-cols-2 gap-2">
                    <div class="col-span-2"><?= component('button', ['label' => 'Abrir', 'icon' => 'chevron-right', 'variant' => 'teal', 'size' => 'xl', 'block' => true, 'href' => site_url('tecnico/visualizar/' . (int) $os->idOs)]) ?></div>
                    <?php if ($foneTel !== '') { ?>
                        <?= component('button', ['label' => 'Ligar', 'icon' => 'phone', 'variant' => 'success', 'size' => 'xl', 'block' => true, 'href' => 'tel:' . $foneTel]) ?>
                    <?php } ?>
                    <?php if ($wa !== '') { ?>
                        <?= component('button', ['label' => 'WhatsApp', 'icon' => 'message-circle', 'variant' => 'success', 'size' => 'xl', 'block' => true, 'href' => 'https://wa.me/' . $wa, 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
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
        <?= component('button', ['label' => 'Nova atividade não programada', 'icon' => 'plus', 'variant' => 'outline', 'size' => 'xl', 'block' => true, 'href' => site_url('tecnico/nova_atividade')]) ?>
    <?php } ?>
</div>

<?php $this->load->view('tecnico/_nav', ['nav_ativo' => 'os', 'pode_ver_sistema' => isset($pode_ver_sistema) ? $pode_ver_sistema : false]); ?>
