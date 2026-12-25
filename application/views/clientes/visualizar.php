<?php
/**
 * Ficha do cliente (#2841), migrada para os componentes da v5.
 *
 * - Cabeçalho com o nome, o tipo (pill-status) e o documento; "Editar
 *   cliente" é a ação principal, na topbar; "Excluir" fica no cabeçalho, em
 *   ghost, e confirma num modal-confirm.
 * - Abas por link (?aba=dados|os|vendas), com o total de cada lista: só a
 *   aba aberta consulta as OS ou as vendas.
 * - OS e vendas, das mais recentes às mais antigas, em data-table paginada
 *   (?inicio=), com status em pill-status e as ações conforme as permissões
 *   de OS e de vendas.
 *
 * @var object $cliente
 * @var string $aba          dados | os | vendas
 * @var int    $total_os
 * @var int    $total_vendas
 * @var list<object> $os
 * @var list<object> $vendas
 * @var array<string, bool> $pode
 * @var array|null $paginacao  props do componente pagination (null na aba Dados)
 */
$id = (int) $cliente->idClientes;
$url = static fn (string $aba) => site_url('clientes/visualizar/' . $id) . ($aba === 'dados' ? '' : listagemQuery(['aba' => $aba]));
// Descrição da OS (HTML do editor) como texto curto, cortando por caractere.
$texto = static fn ($html, int $limite = 90) => mb_strimwidth(trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES, 'UTF-8'))), 0, $limite, '…', 'UTF-8');
$campos = static fn (array $itens) => array_filter($itens, static fn ($valor) => $valor !== null && $valor !== '');

$endereco = trim(implode(', ', array_filter([
    trim(($cliente->rua ?? '') . ' ' . ($cliente->numero ?? '')),
    $cliente->complemento ?? '',
    $cliente->bairro ?? '',
])), ', ');
$cidade = trim(implode(' / ', array_filter([$cliente->cidade ?? '', $cliente->estado ?? ''])));

$sim = static fn ($valor) => ! empty($valor) ? 'Sim' : null;
$opcao = static fn ($valor, array $opcoes) => $opcoes[(string) $valor] ?? null;

$secoes = [
    'Identificação' => $campos([
        'CPF ou CNPJ' => $cliente->documento,
        'Inscrição estadual' => $cliente->ie ?? null,
        'Inscrição municipal' => $cliente->im ?? null,
        'Pessoa de contato' => $cliente->contato,
        'Cadastrado em' => dataBr($cliente->dataCadastro),
    ]),
    'Contato' => $campos([
        'Telefone' => $cliente->telefone,
        'Celular' => $cliente->celular,
        'E-mail' => $cliente->email ? component('link', ['label' => $cliente->email, 'href' => 'mailto:' . $cliente->email]) : null,
        'E-mail secundário' => ! empty($cliente->email_secundario) ? component('link', ['label' => $cliente->email_secundario, 'href' => 'mailto:' . $cliente->email_secundario]) : null,
        'WhatsApp de notificação' => $cliente->whatsapp_notificacao ?? null,
    ]),
    'Endereço' => $campos([
        'Logradouro' => $endereco,
        'Cidade' => $cidade,
        'CEP' => $cliente->cep,
    ]),
    'Dados fiscais' => $campos([
        'Indicador de IE (NF-e)' => $opcao($cliente->ind_ie_dest ?? null, ['1' => 'Contribuinte de ICMS', '2' => 'Isento de inscrição estadual', '9' => 'Não contribuinte']),
        'Regime tributário' => $opcao($cliente->regime_tributario ?? null, ['mei' => 'MEI', 'simples' => 'Simples Nacional', 'normal' => 'Regime normal']),
        'ISS na NFS-e' => $opcao($cliente->tp_ret_issqn ?? null, ['1' => 'Não retido', '2' => 'Retido']),
        'Órgão público' => $sim($cliente->orgao_publico ?? null),
        'Inscrição SUFRAMA' => $cliente->inscricao_suframa ?? null,
    ]),
    'Aprovação e faturamento' => $campos([
        'Automação na aprovação' => $sim($cliente->automacao_aprovacao ?? null),
        'Aprovação com código' => $sim($cliente->aprovacao_exige_token ?? null),
        'Números para o código' => $cliente->aprovacao_token_numeros ?? null,
        'Faturamento agendado' => $sim($cliente->faturamento_agendado ?? null),
        'Exige nº do chamado' => $sim($cliente->exige_chamado ?? null),
    ]),
];
// Seções opcionais (fork) só aparecem quando há algo preenchido.
foreach (['Dados fiscais', 'Aprovação e faturamento'] as $opcional) {
    if ($secoes[$opcional] === []) {
        unset($secoes[$opcional]);
    }
}
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <section class="rounded-xl border border-border bg-surface p-4 shadow-card sm:p-5">
    <?= component('page-header', ['icon' => 'user', 'title' => $cliente->nomeCliente . ' · ' . ($cliente->fornecedor ? 'Fornecedor' : 'Cliente'), 'subtitle' => ($cliente->fornecedor ? 'Fornecedor' : 'Cliente') . ' nº ' . $id . ($cliente->documento ? ' · ' . $cliente->documento : ''),
            'actions' => [...($cliente->email ? [component('button', ['label' => 'Área do cliente', 'icon' => 'key-round', 'href' => site_url('mine') . '?' . http_build_query(['e' => $cliente->email]), 'variant' => 'teal', 'attrs' => ['target' => '_blank', 'rel' => 'noopener']])] : []),
            ...($pode['excluir'] ? [component('button', ['label' => 'Excluir', 'icon' => 'trash-2', 'variant' => 'red', 'attrs' => ['data-modal-abrir' => 'excluir-cliente']])] : []),
            ]]) ?>

    <?= component('tabs', [
        'label' => 'Seções do cliente',
        'items' => [
            ['label' => 'Dados', 'url' => $url('dados'), 'active' => $aba === 'dados', 'icon' => 'user'],
            ['label' => 'Ordens de serviço', 'short' => 'OS', 'url' => $url('os'), 'active' => $aba === 'os', 'icon' => 'file-text', 'count' => $total_os],
            ['label' => 'Vendas', 'url' => $url('vendas'), 'active' => $aba === 'vendas', 'icon' => 'shopping-cart', 'count' => $total_vendas],
        ],
    ]) ?>

    <?php if ($aba === 'dados') { ?>
        <div class="flex flex-col gap-2">
            <?php $primeira = true; ?>
            <?php foreach ($secoes as $titulo => $itens) { ?>
                <details class="group overflow-hidden rounded-lg border border-border" <?= $primeira ? 'open' : '' ?>>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-2 bg-info-soft px-4 py-3 text-body-md font-medium text-info-ink focus-visible:outline-3 focus-visible:-outline-offset-3 focus-visible:outline-ring [&::-webkit-details-marker]:hidden">
                        <span><?= e($titulo) ?></span>
                        <?= icon('chevron-down', ['class' => 'size-4 transition-transform group-open:rotate-180']) ?>
                    </summary>
                    <?php if ($itens === []) { ?>
                        <p class="px-4 py-3 text-caption text-muted">Nada informado.</p>
                    <?php } else { ?>
                        <dl class="divide-y divide-border">
                            <?php foreach ($itens as $rotulo => $valor) { ?>
                                <div class="grid grid-cols-[minmax(0,10rem)_minmax(0,1fr)] sm:grid-cols-[14rem_minmax(0,1fr)]">
                                    <dt class="border-r border-border px-4 py-2 text-right text-caption font-semibold text-text"><?= e($rotulo) ?></dt>
                                    <dd class="px-4 py-2 text-caption [overflow-wrap:anywhere] text-text"><?= componenteConteudo($valor) ?></dd>
                                </div>
                            <?php } ?>
                        </dl>
                    <?php } ?>
                </details>
                <?php $primeira = false; ?>
            <?php } ?>
        </div>
    <?php } elseif ($aba === 'os') { ?>
        <?= component('data-table', [
            'caption' => 'Ordens de serviço do cliente',
            'rows' => $os,
            'empty' => component('empty-state', ['title' => 'Nenhuma ordem de serviço', 'message' => 'As ordens de serviço deste cliente aparecem aqui.', 'icon' => 'file-text', 'class' => 'border-0']),
            'columns' => [
                ['key' => 'idOs', 'label' => 'Nº', 'align' => 'right', 'nowrap' => true],
                ['label' => 'Status', 'nowrap' => true, 'render' => fn ($o) => component('pill-status', osStatusPill($o->status))],
                ['label' => 'Entrada', 'align' => 'right', 'nowrap' => true, 'render' => fn ($o) => dataBr($o->dataInicial)],
                ['label' => 'Previsão', 'align' => 'right', 'nowrap' => true, 'hide_until' => 'md', 'render' => fn ($o) => dataBr($o->dataFinal)],
                ['label' => 'Descrição', 'class' => 'min-w-48', 'hide_until' => 'xl', 'render' => fn ($o) => $texto($o->descricaoProduto)],
                ['label' => 'Defeito', 'class' => 'min-w-48', 'hide_until' => 'xl', 'render' => fn ($o) => $texto($o->defeito ?? '')],
                ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => function ($o) use ($pode) {
                    $acoes = [];
                    if ($pode['ver_os']) {
                        $acoes[] = component('button', ['label' => 'Ver OS ' . $o->idOs, 'icon' => 'eye', 'icon_only' => true, 'tone' => 'view', 'size' => 'sm', 'href' => site_url('os/visualizar/' . $o->idOs)]);
                    }
                    if ($pode['editar_os']) {
                        $acoes[] = component('button', ['label' => 'Editar OS ' . $o->idOs, 'icon' => 'pencil', 'icon_only' => true, 'tone' => 'edit', 'size' => 'sm', 'href' => site_url('os/editar/' . $o->idOs)]);
                    }

                    return $acoes;
                }],
            ],
        ]) ?>
        <?= component('pagination', $paginacao) ?>
    <?php } else { ?>
        <?= component('data-table', [
            'caption' => 'Vendas do cliente',
            'rows' => $vendas,
            'empty' => component('empty-state', ['title' => 'Nenhuma venda', 'message' => 'As vendas para este cliente aparecem aqui.', 'icon' => 'shopping-cart', 'class' => 'border-0']),
            'columns' => [
                ['key' => 'idVendas', 'label' => 'Nº', 'align' => 'right', 'nowrap' => true],
                ['label' => 'Data', 'align' => 'right', 'nowrap' => true, 'render' => fn ($v) => dataBr($v->dataVenda)],
                ['label' => 'Situação', 'nowrap' => true, 'render' => fn ($v) => component('pill-status', vendaFaturadaPill($v->faturado))],
                ['label' => 'Total', 'align' => 'right', 'nowrap' => true, 'render' => fn ($v) => dinheiro($v->valorTotal)],
                ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => function ($v) use ($pode) {
                    $acoes = [];
                    if ($pode['ver_venda']) {
                        $acoes[] = component('button', ['label' => 'Ver venda ' . $v->idVendas, 'icon' => 'eye', 'icon_only' => true, 'tone' => 'view', 'size' => 'sm', 'href' => site_url('vendas/visualizar/' . $v->idVendas)]);
                    }
                    if ($pode['editar_venda']) {
                        $acoes[] = component('button', ['label' => 'Editar venda ' . $v->idVendas, 'icon' => 'pencil', 'icon_only' => true, 'tone' => 'edit', 'size' => 'sm', 'href' => site_url('vendas/editar/' . $v->idVendas)]);
                    }

                    return $acoes;
                }],
            ],
        ]) ?>
        <?= component('pagination', $paginacao) ?>
    <?php } ?>

    <div class="mt-4 flex flex-wrap justify-center gap-2 border-t border-border pt-4">
        <?php if (! empty($pode['editar'])) { ?>
            <?= component('button', ['label' => 'Editar', 'icon' => 'pencil', 'variant' => 'teal', 'href' => site_url('clientes/editar/' . $id)]) ?>
        <?php } ?>
        <?= component('button', ['label' => 'Voltar', 'icon' => 'rotate-ccw', 'variant' => 'orange', 'href' => site_url('clientes')]) ?>
    </div>
    </section>
</div>

<?php if ($pode['excluir']) { ?>
    <form id="form-excluir-cliente" method="post" action="<?= e(site_url('clientes/excluir')) ?>" hidden>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="id" value="<?= e($id) ?>">
    </form>
    <?= component('modal-confirm', [
        'id' => 'excluir-cliente',
        'title' => 'Excluir cliente?',
        // Marcação estática; o nome entra como texto (escapado pelo componente).
        'message' => [
            new HtmlSeguro('<strong class="font-semibold text-text">'),
            $cliente->nomeCliente,
            new HtmlSeguro('</strong>'),
            ' e tudo o que estiver ligado a ele (ordens de serviço, vendas e lançamentos) serão removidos. Essa ação não pode ser desfeita.',
        ],
        'confirm_label' => 'Excluir',
        'confirm_attrs' => ['form' => 'form-excluir-cliente'],
    ]) ?>
<?php } ?>
