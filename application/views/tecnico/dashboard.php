<?php
$this->load->helper('tecnico_inicio');
$hora = (int) date('H');
$saud = ($hora < 12) ? 'Bom dia' : (($hora < 18) ? 'Boa tarde' : 'Boa noite');
$nome = isset($nome_tecnico) ? $nome_tecnico : $this->session->userdata('nome_admin');
$primeiro = trim(explode(' ', trim((string) $nome))[0]);
$dias = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
$dataExtenso = ucfirst($dias[(int) date('w')]) . ', ' . date('d/m/Y');

$this->load->view('tecnico/_topo', [
    'titulo' => 'Área do Técnico',
    'header_sub' => $saud . ', ' . $primeiro . '!',
]);

$filaQtd = (int) ($fila_qtd ?? 0);
$nrQtd = (int) ($nao_realizadas_pendentes ?? 0);
$atrQtd = (int) ($qtd_atrasadas ?? 0);
$prox = $proxima ?? null;


$pillDe = static function ($os, $hoje) {
    [$txt, $cls] = TecnicoInicio::rotuloOs($os, $hoje);
    [$variante, $icone] = TecnicoInicio::pillDaClasse($cls);

    return [$txt, $variante];
};
?>
<div class="flex flex-col gap-4" <?= js_module('tecnico/a-caminho') ?>>
    <header>
        <h2 class="font-display text-heading-lg text-text"><?= e($saud . ', ' . $primeiro) ?>!</h2>
        <p class="inline-flex items-center gap-2 text-body-md text-muted"><?= icon('calendar', ['class' => 'size-4']) ?><?= e($dataExtenso) ?></p>
    </header>

    <?php if ($prox) {
        $os = $prox['os'];
        $continuar = !empty($prox['continuar']);
        $hr = TecnicoInicio::horaVisita($os);
        $dEf = (string) TecnicoInicio::dataEfetiva($os);
        $ehHoje = substr($dEf, 0, 10) === $hoje;
        $quando = $ehHoje ? 'hoje' : date('d/m/Y', strtotime($dEf));
        $quando = $hr ? ($quando === 'hoje' ? 'Hoje às ' . $hr : $quando . ' às ' . $hr) : ($ehHoje ? 'Hoje' : $quando);
        $end = TecnicoInicio::enderecoCurto($os);
        $rota = TecnicoInicio::urlRota($os);
        $tipo = trim((string) ($os->tipo_servico ?? ''));
        if ($tipo !== '') {
            $this->load->helper('tipo_servico');
            if (function_exists('tipo_servico_valido') && tipo_servico_valido($tipo)) {
                $tipo = tipo_servico_rotulo($tipo);
            }
        }
        ?>
        <section class="flex flex-col gap-2 rounded-2xl border-2 bg-surface p-4 shadow-elev-1 <?= $continuar ? 'border-success' : 'border-azulescuro' ?>" aria-label="Próxima visita">
            <p class="inline-flex items-center gap-2 text-sm font-extrabold tracking-wider uppercase <?= $continuar ? 'text-success-ink' : 'text-azulescuro-ink' ?>"><?= icon($continuar ? 'play' : 'navigation', ['class' => 'size-4']) ?><?= $continuar ? 'Atendimento em andamento' : 'Próxima visita' ?></p>
            <h2 class="text-xl font-extrabold text-text [overflow-wrap:anywhere]"><?= e($os->nomeCliente ?: 'Cliente') ?></h2>
            <p class="inline-flex items-center gap-2 text-body-md text-muted"><?= icon('clock', ['class' => 'size-4']) ?><span><?= e($quando) ?> · OS <?= e(sprintf('%04d', (int) $os->idOs)) ?></span></p>
            <?php if ($end !== '') { ?>
                <p class="inline-flex items-start gap-2 text-body-md text-muted"><?= icon('map-pin', ['class' => 'mt-0.5 size-4']) ?><span><?= e($end) ?></span></p>
            <?php } ?>
            <?php if ($tipo !== '') { ?>
                <p class="inline-flex items-start gap-2 text-body-md text-muted"><?= icon('wrench', ['class' => 'mt-0.5 size-4']) ?><span><?= e($tipo) ?></span></p>
            <?php } ?>
            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                <?= component('button', ['label' => $continuar ? 'Continuar atendimento' : 'Abrir atendimento', 'icon' => $continuar ? 'play' : 'chevron-right', 'variant' => $continuar ? 'success' : 'blue', 'size' => 'xl', 'block' => true, 'href' => site_url('tecnico/visualizar/' . (int) $os->idOs)]) ?>
                <?php if ($rota !== '') { ?>
                    <?= component('button', ['label' => 'Ir até lá', 'icon' => 'map-pin', 'variant' => 'outline', 'size' => 'xl', 'block' => true, 'href' => $rota, 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
                <?php } ?>
                <?php if (! $continuar) { ?>
                    <?= component('button', ['label' => 'Estou a caminho', 'icon' => 'navigation', 'variant' => 'outline', 'size' => 'xl', 'block' => true, 'attrs' => ['data-a-caminho' => (string) (int) $os->idOs]]) ?>
                <?php } ?>
            </div>
        </section>
    <?php } else { ?>
        <?= component('empty-state', [
            'title' => 'Nenhuma visita marcada para você agora',
            'icon' => 'circle-check',
            'action' => component('button', ['label' => 'Ver próximos dias', 'icon' => 'calendar', 'variant' => 'outline', 'href' => site_url('tecnico/os?aba=proximos')]),
        ]) ?>
    <?php } ?>

    <?php if ($atrQtd > 0 || $nrQtd > 0 || $filaQtd > 0) { ?>
        <section aria-labelledby="atencao" class="flex flex-col gap-2">
            <h2 id="atencao" class="inline-flex items-center gap-2 text-lg font-extrabold text-text"><?= icon('bell', ['class' => 'size-5 text-azulescuro-ink']) ?>Precisa da sua atenção</h2>
            <?php foreach ([
                [$atrQtd, site_url('tecnico/os?aba=atrasadas'), 'circle-alert', 'Visitas atrasadas', 'warning'],
                [$nrQtd, site_url('tecnico/nao_realizadas'), 'calendar', 'Não deu para fazer: reagendar', 'warning'],
                [$filaQtd, site_url('tecnico/fila'), 'upload', 'Pontos de projeto esperando você', 'info'],
            ] as [$qtd, $href, $icone, $rotulo, $variante]) { ?>
                <?php if ($qtd > 0) { ?>
                    <a href="<?= e($href) ?>" class="flex min-h-15 items-center gap-3 rounded-xl border-2 px-3 py-3 hover:opacity-90 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring <?= $variante === 'warning' ? 'border-warning bg-warning-soft' : 'border-info bg-info-soft' ?>">
                        <?= icon($icone, ['class' => 'size-7 shrink-0 ' . ($variante === 'warning' ? 'text-warning-ink' : 'text-info-ink')]) ?>
                        <span class="flex-1 text-base font-semibold text-text"><?= e($rotulo) ?></span>
                        <?= component('pill-status', ['label' => (string) $qtd, 'variant' => $variante, 'dot' => false]) ?>
                    </a>
                <?php } ?>
            <?php } ?>
        </section>
    <?php } ?>

    <section aria-labelledby="hoje" class="flex flex-col gap-2">
        <h2 id="hoje" class="inline-flex items-center gap-2 text-lg font-extrabold text-text"><?= icon('calendar', ['class' => 'size-5 text-azulescuro-ink']) ?>Hoje</h2>
        <?php if (! empty($do_dia)) { ?>
            <ul class="flex flex-col gap-2">
                <?php foreach ($do_dia as $o) {
                    [$rotTxt, $variante] = $pillDe($o, $hoje);
                    $h = TecnicoInicio::horaVisita($o);
                    ?>
                    <li>
                        <a class="flex min-h-14 items-center gap-3 rounded-xl border border-border bg-surface shadow-elev-1 px-3 py-2 hover:bg-surface-subtle focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring" href="<?= e(site_url('tecnico/visualizar/' . (int) $o->idOs)) ?>">
                            <span class="min-w-14 shrink-0 text-lg font-extrabold text-text"><?= e($h ?: '--:--') ?></span>
                            <span class="min-w-0 flex-1 text-base font-semibold text-text [overflow-wrap:anywhere]"><?= e($o->nomeCliente ?: 'Cliente') ?></span>
                            <?= component('pill-status', ['label' => $rotTxt, 'variant' => $variante]) ?>
                        </a>
                    </li>
                <?php } ?>
            </ul>
        <?php } else { ?>
            <p class="text-body-md text-muted">Nenhuma visita hoje.</p>
        <?php } ?>
        <p class="text-caption text-muted" aria-label="Números do dia"><strong class="text-text"><?= count($do_dia ?? []) ?></strong> visitas hoje · <strong class="text-text"><?= (int) ($qtd_concluidas_hoje ?? 0) ?></strong> concluídas</p>
    </section>

    <div class="flex flex-col gap-2">
        <?php if (! empty($pode_criar_atividade)) { ?>
            <?= component('button', ['label' => 'Nova atividade não programada', 'icon' => 'plus', 'variant' => 'outline', 'size' => 'xl', 'block' => true, 'href' => site_url('tecnico/nova_atividade')]) ?>
        <?php } ?>
        <?= component('button', ['label' => 'Ver todas as minhas OS', 'icon' => 'list', 'variant' => 'outline', 'size' => 'xl', 'block' => true, 'href' => site_url('tecnico/os')]) ?>
    </div>
</div>

<?php $this->load->view('tecnico/_nav', ['nav_ativo' => 'home', 'pode_ver_sistema' => isset($pode_ver_sistema) ? $pode_ver_sistema : false]); ?>
