<?php
/**
 * Membros e alocação de uma equipe de projeto. Remoções por modal-confirm
 * (formulário POST com CSRF); os dados dos formulários vão direto ao controller.
 *
 * @var object       $equipe
 * @var list<object> $membros
 * @var list<object> $alocacoes
 * @var list<object> $obras
 * @var list<object> $usuarios
 */
$pode = $this->permission->checkPermission($this->session->userdata('permissao'), 'cObraEquipe');
$dataBr = static fn ($x) => (! empty($x) && $x !== '0000-00-00') ? date('d/m/Y', strtotime($x)) : '—';
$csrf = new HtmlSeguro('<input type="hidden" name="' . e($this->security->get_csrf_token_name()) . '" value="' . e($this->security->get_csrf_hash()) . '">');
$opcoesUsuarios = [];
foreach ($usuarios as $u) {
    $opcoesUsuarios[(string) (int) $u->idUsuarios] = $u->nome;
}
$opcoesObras = [];
foreach ($obras as $o) {
    $opcoesObras[(string) (int) $o->idObra] = $o->nome;
}
$botaoRemover = static fn (string $modal, string $rotulo, array $valores) => component('button', ['label' => $rotulo, 'icon' => 'trash-2', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'class' => 'hover:text-danger-ink', 'attrs' => ['data-modal-abrir' => $modal] + $valores]);

$colunasMembros = [
    ['label' => 'Nome', 'render' => fn ($m) => $m->nome_usuario ?: $m->nome],
    ['label' => 'Função', 'render' => fn ($m) => (string) $m->funcao],
    ['label' => 'Diária', 'align' => 'right', 'nowrap' => true, 'render' => fn ($m) => 'R$ ' . number_format((float) $m->valor_diaria, 2, ',', '.')],
];
$colunasAloc = [
    ['label' => 'Projeto', 'render' => fn ($a) => component('link', ['label' => $a->obra_nome, 'href' => site_url('obras/visualizar/' . (int) $a->obra_id)])],
    ['label' => 'Início', 'nowrap' => true, 'render' => fn ($a) => $dataBr($a->data_inicio)],
    ['label' => 'Fim', 'nowrap' => true, 'render' => fn ($a) => $dataBr($a->data_fim)],
];
if ($pode) {
    $colunasMembros[] = ['label' => 'Ações', 'align' => 'right', 'render' => fn ($m) => $botaoRemover('remover-membro', 'Remover membro', ['data-valor-id' => (string) (int) $m->idMembro, 'data-valor-nome' => (string) ($m->nome_usuario ?: $m->nome)])];
    $colunasAloc[] = ['label' => 'Ações', 'align' => 'right', 'render' => fn ($a) => $botaoRemover('remover-alocacao', 'Remover alocação', ['data-valor-id' => (string) (int) $a->idAlocacao, 'data-valor-nome' => (string) $a->obra_nome])];
}
?>
<div class="flex flex-col gap-4 pt-2 pb-8">
    <?php $this->load->view('obras/_nav'); ?>

    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Equipe: <?= e($equipe->nome) ?></h1>
            <p class="text-caption text-muted">Membros da equipe e alocação em projetos.</p>
        </div>
        <?= component('button', ['label' => 'Voltar', 'icon' => 'chevron-left', 'variant' => 'outline', 'href' => site_url('obraequipe')]) ?>
    </header>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <section class="flex flex-col gap-3" aria-labelledby="membros">
            <h2 id="membros" class="text-heading-sm text-text">Membros</h2>
            <?= component('data-table', ['columns' => $colunasMembros, 'rows' => $membros, 'caption' => 'Membros da equipe', 'empty' => component('empty-state', ['title' => 'Sem membros', 'message' => 'Adicione pessoas à equipe pelo formulário abaixo.', 'icon' => 'users', 'class' => 'border-0'])]) ?>
            <?php if ($pode) { ?>
                <form action="<?= e(site_url('obraequipe/salvarMembro')) ?>" method="post" novalidate class="grid grid-cols-1 gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-2" <?= js_module('formulario/padrao') ?>>
                    <?= componenteConteudo($csrf) ?>
                    <input type="hidden" name="equipe_id" value="<?= (int) $equipe->idEquipe ?>">
                    <?= component('select', ['name' => 'colaborador_id', 'label' => 'Colaborador (cadastrado)', 'placeholder' => '— usar nome livre —', 'options' => $opcoesUsuarios]) ?>
                    <?= component('input', ['name' => 'nome', 'label' => 'ou Nome']) ?>
                    <?= component('input', ['name' => 'funcao', 'label' => 'Função', 'placeholder' => 'Técnico, Instalador...']) ?>
                    <div class="grid grid-cols-2 gap-3">
                        <?= component('input', ['name' => 'valor_diaria', 'label' => 'Diária (R$)', 'type' => 'number', 'value' => '0', 'attrs' => ['step' => '0.01', 'min' => 0]]) ?>
                        <?= component('input', ['name' => 'valor_hora', 'label' => 'Valor/hora', 'type' => 'number', 'value' => '0', 'attrs' => ['step' => '0.01', 'min' => 0]]) ?>
                    </div>
                    <div class="sm:col-span-2"><?= component('button', ['label' => 'Adicionar membro', 'icon' => 'plus', 'type' => 'submit', 'variant' => 'outline']) ?></div>
                </form>
            <?php } ?>
        </section>

        <section class="flex flex-col gap-3" aria-labelledby="alocacao">
            <h2 id="alocacao" class="text-heading-sm text-text">Alocação em projetos</h2>
            <?= component('data-table', ['columns' => $colunasAloc, 'rows' => $alocacoes, 'caption' => 'Alocação em projetos', 'empty' => component('empty-state', ['title' => 'Não alocada', 'message' => 'Aloque a equipe em um projeto pelo formulário abaixo.', 'icon' => 'folder-open', 'class' => 'border-0'])]) ?>
            <?php if ($pode) { ?>
                <form action="<?= e(site_url('obraequipe/alocar')) ?>" method="post" novalidate class="grid grid-cols-1 gap-3 rounded-xl border border-border bg-surface p-4 sm:grid-cols-2" <?= js_module('formulario/padrao') ?>>
                    <?= componenteConteudo($csrf) ?>
                    <input type="hidden" name="equipe_id" value="<?= (int) $equipe->idEquipe ?>">
                    <div class="sm:col-span-2"><?= component('select', ['name' => 'obra_id', 'label' => 'Projeto', 'placeholder' => '— Selecione —', 'options' => $opcoesObras, 'required' => true]) ?></div>
                    <?= component('input', ['name' => 'data_inicio', 'label' => 'Início', 'type' => 'date']) ?>
                    <?= component('input', ['name' => 'data_fim', 'label' => 'Fim', 'type' => 'date']) ?>
                    <div class="sm:col-span-2"><?= component('button', ['label' => 'Alocar', 'icon' => 'plus', 'type' => 'submit', 'variant' => 'outline']) ?></div>
                </form>
            <?php } ?>
        </section>
    </div>
</div>

<?php if ($pode) { ?>
    <form id="form-remover-membro" method="post" action="<?= e(site_url('obraequipe/excluirMembro')) ?>" hidden>
        <?= componenteConteudo($csrf) ?>
        <input type="hidden" name="equipe_id" value="<?= (int) $equipe->idEquipe ?>">
        <input type="hidden" name="idMembro" value="" data-modal-de="remover-membro" data-modal-valor="id">
    </form>
    <?= component('modal-confirm', ['id' => 'remover-membro', 'title' => 'Remover membro?', 'message' => [new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'), ' sai da equipe.'], 'confirm_label' => 'Remover', 'confirm_attrs' => ['form' => 'form-remover-membro']]) ?>

    <form id="form-remover-alocacao" method="post" action="<?= e(site_url('obraequipe/desalocar')) ?>" hidden>
        <?= componenteConteudo($csrf) ?>
        <input type="hidden" name="equipe_id" value="<?= (int) $equipe->idEquipe ?>">
        <input type="hidden" name="idAlocacao" value="" data-modal-de="remover-alocacao" data-modal-valor="id">
    </form>
    <?= component('modal-confirm', ['id' => 'remover-alocacao', 'title' => 'Remover alocação?', 'message' => ['A equipe deixa de estar alocada em ', new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'), '.'], 'confirm_label' => 'Remover', 'confirm_attrs' => ['form' => 'form-remover-alocacao']]) ?>
<?php } ?>
