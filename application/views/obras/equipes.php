<?php
/**
 * Equipes de projeto: lista, cadastro/edição (modal) e exclusão (modal-confirm).
 * O módulo obras/equipes cuida da caixa "Ativa" e da limpeza do cadastro novo.
 *
 * @var list<object> $equipes
 * @var list<object> $usuarios
 */
$pode = $this->permission->checkPermission($this->session->userdata('permissao'), 'cObraEquipe');
$opcoesUsuarios = [];
foreach ($usuarios as $u) {
    $opcoesUsuarios[(string) (int) $u->idUsuarios] = $u->nome;
}
$csrf = new HtmlSeguro('<input type="hidden" name="' . e($this->security->get_csrf_token_name()) . '" value="' . e($this->security->get_csrf_hash()) . '">');
$colunas = [
    ['key' => 'idEquipe', 'label' => '#', 'align' => 'right', 'nowrap' => true],
    ['label' => 'Equipe', 'render' => fn ($q) => $q->nome],
    ['label' => 'Tipo', 'nowrap' => true, 'render' => fn ($q) => component('pill-status', (isset($q->tipo) && $q->tipo === 'terceirizada') ? ['label' => 'Terceirizada', 'variant' => 'warning'] : ['label' => 'Interna', 'variant' => 'info'])],
    ['label' => 'Encarregado', 'render' => fn ($q) => $q->encarregado ?: '—'],
    ['label' => 'Membros', 'align' => 'right', 'render' => fn ($q) => (string) (int) $q->total_membros],
    ['label' => 'Ativa', 'nowrap' => true, 'render' => fn ($q) => component('pill-status', $q->ativo ? ['label' => 'Sim', 'variant' => 'success'] : ['label' => 'Não', 'variant' => 'neutral'])],
    ['label' => 'Ações', 'align' => 'right', 'nowrap' => true, 'render' => function ($q) use ($pode) {
        $acoes = [component('button', ['label' => 'Membros e alocação de ' . $q->nome, 'icon' => 'users', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('obraequipe/membros/' . (int) $q->idEquipe)])];
        if ($pode) {
            $acoes[] = component('button', ['label' => 'Editar ' . $q->nome, 'icon' => 'pencil', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'attrs' => [
                'data-modal-abrir' => 'modal-equipe',
                'data-valor-id' => (string) (int) $q->idEquipe,
                'data-valor-nome' => (string) $q->nome,
                'data-valor-encarregado' => (string) ($q->encarregado_id ?? ''),
                'data-valor-ativo' => $q->ativo ? '1' : '0',
                'data-valor-tipo' => (string) ($q->tipo ?? 'interna'),
                'data-valor-custo' => (string) ($q->custo_padrao ?? ''),
                'data-valor-doc' => (string) ($q->documento ?? ''),
                'data-valor-contato' => (string) ($q->contato ?? ''),
                'data-valor-tel' => (string) ($q->telefone ?? ''),
            ]]);
            $acoes[] = component('button', ['label' => 'Excluir ' . $q->nome, 'icon' => 'trash-2', 'icon_only' => true, 'variant' => 'ghost', 'size' => 'sm', 'class' => 'hover:text-danger-ink', 'attrs' => ['data-modal-abrir' => 'excluir-equipe', 'data-valor-id' => (string) (int) $q->idEquipe, 'data-valor-nome' => (string) $q->nome]]);
        }

        return $acoes;
    }],
];
?>
<div class="flex flex-col gap-4 pt-2 pb-8" <?= js_module('obras/equipes') ?>>
    <?php $this->load->view('obras/_nav'); ?>

    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="font-display text-heading-xl text-text">Equipes de Projeto</h1>
            <p class="text-caption text-muted">Equipes internas e terceirizadas, com encarregado e membros alocados.</p>
        </div>
        <?php if ($pode) { ?>
            <?= component('button', ['label' => 'Nova equipe', 'icon' => 'plus', 'attrs' => ['data-modal-abrir' => 'modal-equipe']]) ?>
        <?php } ?>
    </header>

    <?= component('data-table', [
        'columns' => $colunas,
        'rows' => $equipes,
        'caption' => 'Equipes de projeto',
        'empty' => component('empty-state', ['title' => 'Nenhuma equipe cadastrada', 'message' => 'Crie a primeira equipe para alocar pessoas nos projetos.', 'icon' => 'users', 'class' => 'border-0']),
    ]) ?>
</div>

<?php if ($pode) { ?>
    <?= component('modal', [
        'id' => 'modal-equipe',
        'title' => 'Equipe',
        'body' => [
            new HtmlSeguro('<form id="form-equipe" action="' . e(site_url('obraequipe/salvar')) . '" method="post" novalidate class="flex flex-col gap-3">'),
            $csrf,
            new HtmlSeguro('<input type="hidden" name="idEquipe" id="eq_id" value="" data-modal-valor="id">'),
            component('input', ['name' => 'nome', 'id' => 'eq_nome', 'label' => 'Nome da equipe', 'required' => true, 'attrs' => ['data-modal-valor' => 'nome']]),
            component('select', ['name' => 'encarregado_id', 'id' => 'eq_enc', 'label' => 'Encarregado', 'placeholder' => '—', 'options' => $opcoesUsuarios, 'attrs' => ['data-modal-valor' => 'encarregado']]),
            new HtmlSeguro('<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">'),
            component('select', ['name' => 'tipo', 'id' => 'eq_tipo', 'label' => 'Tipo', 'options' => ['interna' => 'Interna', 'terceirizada' => 'Terceirizada'], 'attrs' => ['data-modal-valor' => 'tipo']]),
            component('input', ['name' => 'custo_padrao', 'id' => 'eq_custo', 'label' => 'Custo padrão (R$)', 'placeholder' => 'Diária/empreitada de referência', 'attrs' => ['data-modal-valor' => 'custo', 'data-mascara' => 'dinheiro']]),
            component('input', ['name' => 'documento', 'id' => 'eq_doc', 'label' => 'CPF/CNPJ (terceiro)', 'attrs' => ['data-modal-valor' => 'doc', 'data-mascara' => 'documento']]),
            component('input', ['name' => 'contato', 'id' => 'eq_contato', 'label' => 'Contato', 'attrs' => ['data-modal-valor' => 'contato']]),
            component('input', ['name' => 'telefone', 'id' => 'eq_tel', 'label' => 'Telefone', 'type' => 'tel', 'attrs' => ['data-modal-valor' => 'tel', 'data-mascara' => 'telefone']]),
            new HtmlSeguro('</div>'),
            component('checkbox', ['name' => 'ativo', 'id' => 'eq_ativo', 'label' => 'Ativa', 'value' => '1', 'checked' => true]),
            new HtmlSeguro('</form>'),
        ],
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'outline', 'type' => 'button', 'attrs' => ['data-modal-fechar' => '']]),
            component('button', ['label' => 'Salvar', 'icon' => 'save', 'type' => 'submit', 'attrs' => ['form' => 'form-equipe']]),
        ],
    ]) ?>

    <form id="form-excluir-equipe" method="post" action="<?= e(site_url('obraequipe/excluir')) ?>" hidden>
        <?= componenteConteudo($csrf) ?>
        <input type="hidden" name="idEquipe" value="" data-modal-de="excluir-equipe" data-modal-valor="id">
    </form>
    <?= component('modal-confirm', [
        'id' => 'excluir-equipe',
        'title' => 'Excluir equipe?',
        'message' => [new HtmlSeguro('<strong class="font-semibold text-text" data-modal-valor="nome"></strong>'), ' será excluída. Membros e alocações serão removidos. Essa ação não pode ser desfeita.'],
        'confirm_label' => 'Excluir',
        'confirm_attrs' => ['form' => 'form-excluir-equipe'],
    ]) ?>
<?php } ?>
