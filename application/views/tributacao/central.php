<?php
/**
 * Central da Reforma Tributária: situação das tabelas e bibliotecas fiscais.
 * Só leitura: não altera nota nem configuração.
 *
 * @var list<array{item: string, situacao: string, mensagem: string}> $itens
 * @var array|null  $verificacao
 * @var list<array> $libs
 * @var array|null  $janela
 */
$situacoes = [
    'ok' => ['OK', 'success'],
    'atencao' => ['Atenção', 'warning'],
    'desatualizado' => ['Desatualizado', 'danger'],
];
$pendencias = 0;
foreach ($itens as $i) {
    if ($i['situacao'] !== 'ok') {
        $pendencias++;
    }
}
$data = static fn ($valor, string $formato = 'd/m/Y') => $valor ? date($formato, strtotime((string) $valor)) : '-';
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Central da Reforma Tributária</h1>
            <p class="text-caption text-muted">Veja se o sistema está com as tabelas e bibliotecas fiscais atualizadas e quais prazos estão chegando.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <?= component('button', ['label' => 'Tabelas da Reforma', 'icon' => 'file-text', 'variant' => 'outline', 'href' => site_url('tributacao/tabelas')]) ?>
            <?= component('button', ['label' => 'Simulador DAS x regular', 'icon' => 'percent', 'variant' => 'outline', 'href' => site_url('tributacao/simulador')]) ?>
            <?= component('button', ['label' => 'Configurações fiscais', 'icon' => 'settings', 'variant' => 'ghost', 'href' => site_url('nfe/configuracoes')]) ?>
        </div>
    </header>

    <?= component('alert', ['variant' => 'info', 'message' => 'Esta tela só mostra a situação. Ela não altera nenhuma nota nem configuração. Quando houver pendência, leia a mensagem e confirme com o seu contador antes de mexer.']) ?>

    <?= component('card', [
        'title' => 'Situação do sistema',
        'padded' => false,
        'body' => [
            $pendencias === 0
                ? component('alert', ['variant' => 'success', 'message' => 'Tudo em dia. Nenhuma pendência encontrada.', 'class' => 'm-4'])
                : component('alert', ['variant' => 'warning', 'message' => $pendencias . ' ponto(s) pedem atenção. Veja abaixo.', 'class' => 'm-4']),
            component('data-table', [
                'caption' => 'Situação das tabelas e bibliotecas fiscais',
                'columns' => [
                    ['key' => 'item', 'label' => 'Item', 'class' => 'min-w-40'],
                    ['label' => 'Situação', 'nowrap' => true, 'render' => static function ($i) use ($situacoes) {
                        $s = $situacoes[$i['situacao']] ?? [(string) $i['situacao'], 'neutral'];

                        return component('pill-status', ['label' => $s[0], 'variant' => $s[1]]);
                    }],
                    ['key' => 'mensagem', 'label' => 'O que fazer', 'class' => 'min-w-48'],
                ],
                'rows' => $itens,
            ]),
        ],
    ]) ?>

    <section class="rounded-xl border border-border bg-surface p-4 sm:p-6" aria-labelledby="titulo-verificacao">
        <h2 id="titulo-verificacao" class="text-heading-sm text-text">Verificação de novidades</h2>
        <?php if (! $verificacao) { ?>
            <p class="mt-2 text-body-md text-text">Ainda não foi feita nenhuma verificação de novidades. Peça ao responsável técnico para rodar o comando mensal (veja a linha de cron abaixo).</p>
        <?php } else { ?>
            <p class="mt-2 text-body-md text-text">Última verificação: <strong class="font-medium"><?= e($data($verificacao['data'] ?? 'now', 'd/m/Y H:i')) ?></strong></p>
            <?php if (! empty($verificacao['avisos'])) { ?>
                <ul class="mt-2 list-disc pl-5 text-body-md text-text">
                    <?php foreach ($verificacao['avisos'] as $aviso) { ?><li><?= e($aviso) ?></li><?php } ?>
                </ul>
            <?php } else { ?>
                <p class="mt-1 text-caption text-muted">Nenhum aviso na última verificação.</p>
            <?php } ?>
        <?php } ?>
    </section>

    <?= component('card', [
        'title' => 'Versões instaladas',
        'padded' => false,
        'body' => component('data-table', [
            'caption' => 'Bibliotecas fiscais instaladas',
            'columns' => [
                ['key' => 'pacote', 'label' => 'Biblioteca'],
                ['label' => 'Instalada', 'render' => static fn ($l) => (string) ($l['instalada'] ?? '-')],
                ['label' => 'Última conhecida', 'render' => static fn ($l) => (string) ($l['ultima'] ?? 'não verificada')],
            ],
            'rows' => $libs,
        ]),
    ]) ?>

    <section class="rounded-xl border border-border bg-surface p-4 sm:p-6" aria-labelledby="titulo-prazos">
        <h2 id="titulo-prazos" class="text-heading-sm text-text">Prazos</h2>
        <?php if ($janela) { ?>
            <p class="mt-2 text-body-md text-text"><strong class="font-medium"><?= e($janela['rotulo']) ?></strong>: de <?= e($data($janela['inicio'])) ?> até <?= e($data($janela['fim'])) ?>.</p>
            <?php if ($janela['aberta']) { ?>
                <p class="mt-1 text-body-md text-text">Janela <strong class="font-medium">aberta</strong>. Faltam <?= (int) $janela['dias_restantes'] ?> dia(s) para fechar.</p>
            <?php } else { ?>
                <p class="mt-1 text-body-md text-text">Abre em <?= (int) $janela['dias_para_abrir'] ?> dia(s).</p>
            <?php } ?>
            <p class="mt-2 text-caption text-muted">As datas futuras dependem de resolução do CGSN. Confira no Portal antes de agir.</p>
        <?php } else { ?>
            <p class="mt-2 text-body-md text-text">Nenhum prazo de opção cadastrado a partir de hoje.</p>
        <?php } ?>
    </section>

    <section class="rounded-xl border border-border bg-surface p-4 sm:p-6" aria-labelledby="titulo-fontes">
        <h2 id="titulo-fontes" class="text-heading-sm text-text">Fontes oficiais</h2>
        <ul class="mt-2 flex list-disc flex-col gap-1 pl-5 text-body-md text-text">
            <li><?= component('link', ['label' => 'Portal Nacional da NF-e (nfe.fazenda.gov.br)', 'href' => 'https://www.nfe.fazenda.gov.br', 'external' => true]) ?></li>
            <li><?= component('link', ['label' => 'NFS-e Nacional (gov.br/nfse), com a documentação', 'href' => 'https://www.gov.br/nfse', 'external' => true]) ?></li>
            <li>Decisão técnica do sistema: <code class="font-mono text-caption">docs/adr/ADR-022-planejamento-tributario-iva.md</code></li>
        </ul>
    </section>

    <section class="rounded-xl border border-border bg-surface p-4 sm:p-6" aria-labelledby="titulo-agendamento">
        <h2 id="titulo-agendamento" class="text-heading-sm text-text">Agendamento mensal (para o TI)</h2>
        <p class="mt-1 text-caption text-muted">Rode uma vez por mês. O comando só consulta as versões e grava o resultado nesta tela.</p>
        <pre class="mt-3 overflow-x-auto rounded-md bg-surface-subtle p-3 font-mono text-caption text-text">0 7 1 * * cd /caminho/do/mapos &amp;&amp; php index.php tributacao verificar</pre>
    </section>
</div>
