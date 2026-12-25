<?php
/**
 * Cadastro e edição de colaborador: POST comum com CSRF, seções com título
 * curto, campos em duas colunas a partir de 640px e um único button-primary
 * (Salvar). Desligar e reativar abrem modais; as ações de ficha ficam em
 * botões secundários.
 *
 * @var object|null $colaborador null ao cadastrar
 * @var string      $custom_error mensagem de falha ao salvar (HTML simples do controller)
 */
$edit = isset($colaborador);
$c = $edit ? $colaborador : null;
$val = function ($campo, $padrao = '') use ($c) {
    return $c && isset($c->$campo) && $c->$campo !== null ? (string) $c->$campo : (string) $padrao;
};
$dinheiro = fn ($campo) => $c && ! empty($c->$campo) ? number_format((float) $c->$campo, 2, ',', '.') : '';
$action = $edit ? site_url('rh/editarColaborador/' . $c->id) : site_url('rh/adicionarColaborador');
$erroGeral = trim(strip_tags((string) ($custom_error ?? '')));
$temFoto = $edit && ! empty($c->foto_base64);
$caixa = 'rounded-xl border border-border bg-surface p-4 sm:p-6';
$grade = 'mt-4 grid gap-4 sm:grid-cols-2';
$grade3 = 'mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3';
$campoFile = 'block w-full rounded-sm border border-input bg-field px-3 py-2 text-body-md text-text file:mr-3 file:rounded-sm file:border-0 file:bg-surface-subtle file:px-3 file:py-1 file:text-label-md file:text-text focus:outline-3 focus:outline-offset-0 focus:outline-ring';
$opcoesUnidades = [];
foreach ($unidades as $u) {
    $opcoesUnidades[(string) $u->id] = (string) $u->nome;
}
$opcoesJornadas = [];
foreach ($jornadas as $j) {
    $opcoesJornadas[(string) $j->id] = (string) $j->nome;
}
$opcoesUsuarios = [];
foreach ($usuarios as $u) {
    $opcoesUsuarios[(string) $u->idUsuarios] = $u->nome . ' (' . $u->email . ')';
}
$this->load->view('rh/_subnav', ['ativo' => $rh_ativo ?? 'colaboradores']);
?>
<div class="max-w-4xl mb-8 flex flex-col gap-4 rounded-xl border border-border bg-surface p-4 shadow-elev-1 sm:p-6 print:mb-0 print:border-0 print:p-0 print:shadow-none" <?= js_module('rh/colaborador-form') ?>>
    <?php $this->load->view('rh/_migalha', ['atual' => $edit ? 'Editar ' . $c->nome : 'Novo colaborador']); ?>

    <?= component('page-header', ['title' => ($edit ? 'Editar colaborador' : 'Novo colaborador'), 'subtitle' => 'Dados cadastrais e vínculo do colaborador. Só o nome é obrigatório.', 'icon' => 'user-plus']) ?>

    <?php if ($erroGeral !== '') { ?>
        <?= component('alert', ['variant' => 'danger', 'message' => $erroGeral]) ?>
    <?php } ?>

    <form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" novalidate id="form-colaborador" class="flex flex-col gap-4" <?= js_module('formulario/padrao') ?>>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <?php if ($edit) { ?><input type="hidden" name="id" value="<?= (int) $c->id ?>"><?php } ?>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-pessoais">
            <h2 id="secao-pessoais" class="text-heading-sm text-text">Dados pessoais</h2>
            <div class="mt-4 flex items-start gap-4">
                <?php if ($temFoto) { ?>
                    <?= componenteConteudo(rhAvatar((string) $c->nome, site_url('rh/fotoColaborador/' . $c->id), 'size-24')) ?>
                <?php } else { ?>
                    <img alt="Foto do colaborador" hidden data-rh-foto-previa class="size-24 shrink-0 rounded-full border border-border object-cover">
                    <?= componenteConteudo(rhAvatar($edit ? (string) $c->nome : 'Novo', null, 'size-24', 'text-2xl')) ?>
                <?php } ?>
                <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                    <label for="foto-input" class="text-label-md text-text">Foto do colaborador</label>
                    <input type="file" name="foto" id="foto-input" accept="image/*" aria-describedby="foto-ajuda" class="<?= e($campoFile) ?>" data-rh-foto-entrada>
                    <p id="foto-ajuda" class="text-caption text-muted">Imagem de até 3 MB. No celular, também pode tirar pela câmera.</p>
                    <p class="text-caption text-danger-ink" role="alert" hidden data-rh-foto-aviso>A foto excede 3 MB. Escolha uma imagem menor.</p>
                    <?php if ($temFoto) { ?>
                        <?= component('checkbox', ['name' => 'remover_foto', 'value' => '1', 'label' => 'Remover foto atual']) ?>
                    <?php } ?>
                </div>
            </div>
            <div class="<?= e($grade) ?>">
                <?= component('input', ['name' => 'nome', 'label' => 'Nome completo', 'value' => $val('nome'), 'required' => true, 'autocomplete' => 'off', 'attrs' => ['maxlength' => 255, 'data-msg-vazio' => 'Informe o nome do colaborador.']]) ?>
                <?= component('input', ['name' => 'cpf', 'label' => 'CPF', 'value' => $val('cpf'), 'placeholder' => '000.000.000-00', 'attrs' => ['data-mascara' => 'documento', 'inputmode' => 'numeric', 'maxlength' => 20]]) ?>
                <?= component('input', ['name' => 'rg', 'label' => 'RG', 'value' => $val('rg'), 'attrs' => ['maxlength' => 30]]) ?>
                <?= component('input', ['name' => 'data_nascimento', 'label' => 'Data de nascimento', 'type' => 'date', 'value' => $val('data_nascimento')]) ?>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-contato">
            <h2 id="secao-contato" class="text-heading-sm text-text">Contato</h2>
            <div class="<?= e($grade) ?>">
                <?= component('input', ['name' => 'email', 'label' => 'E-mail', 'type' => 'email', 'value' => $val('email'), 'autocomplete' => 'off', 'attrs' => ['maxlength' => 100, 'pattern' => '[^@\\s]+@[^@\\s]+\\.[^@\\s]+', 'data-msg-invalido' => 'Informe um e-mail válido, como nome@empresa.com.br.']]) ?>
                <?= component('input', ['name' => 'celular', 'label' => 'Celular (WhatsApp)', 'type' => 'tel', 'value' => $val('celular'), 'placeholder' => '(00) 00000-0000', 'attrs' => ['data-mascara' => 'telefone', 'maxlength' => 20]]) ?>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-contrato">
            <h2 id="secao-contrato" class="text-heading-sm text-text">Contrato e cargo</h2>
            <div class="<?= e($grade3) ?>">
                <?= component('input', ['name' => 'cargo', 'label' => 'Cargo', 'value' => $val('cargo'), 'attrs' => ['maxlength' => 100]]) ?>
                <?= component('input', ['name' => 'departamento', 'label' => 'Departamento', 'value' => $val('departamento'), 'attrs' => ['maxlength' => 100]]) ?>
                <?= component('select', ['name' => 'tipo_contrato', 'label' => 'Tipo de contrato', 'options' => ['CLT' => 'CLT', 'PJ' => 'PJ', 'Estagio' => 'Estágio', 'Temporario' => 'Temporário'], 'selected' => $val('tipo_contrato', 'CLT')]) ?>
                <?= component('select', ['name' => 'situacao', 'label' => 'Situação', 'options' => ['1' => 'Ativo', '0' => 'Inativo'], 'selected' => ! $c || $c->situacao ? '1' : '0']) ?>
                <?= component('input', ['name' => 'admissao', 'label' => 'Data de admissão', 'type' => 'date', 'value' => $val('admissao')]) ?>
                <?= component('input', ['name' => 'demissao', 'label' => 'Data de demissão', 'type' => 'date', 'value' => $val('demissao')]) ?>
                <?= component('select', ['name' => 'unidade_id', 'label' => 'Unidade de trabalho', 'placeholder' => '—', 'options' => $opcoesUnidades, 'selected' => $val('unidade_id'), 'class' => 'sm:col-span-2 lg:col-span-1']) ?>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-jornada">
            <h2 id="secao-jornada" class="text-heading-sm text-text">Jornada e ponto</h2>
            <div class="<?= e($grade3) ?>">
                <?= component('select', ['name' => 'jornada_id', 'label' => 'Jornada de trabalho', 'placeholder' => '—', 'options' => $opcoesJornadas, 'selected' => $val('jornada_id')]) ?>
                <?= component('select', ['name' => 'usuarios_id', 'label' => 'Usuário do sistema', 'placeholder' => '— sem acesso —', 'options' => $opcoesUsuarios, 'selected' => $val('usuarios_id'), 'help' => 'Login e registro de ponto.']) ?>
                <?= component('input', ['name' => 'ponto_inicio', 'label' => 'Início do controle de ponto', 'type' => 'date', 'value' => $val('ponto_inicio')]) ?>
            </div>
            <p class="mt-3 text-caption text-muted">
                Enquanto o início do controle estiver vazio, o sistema <strong class="font-semibold text-text">não cobra</strong> faltas nem horas negativas no banco; só conta batidas reais.
                Preencha a data para começar a calcular dívida de dias sem ponto (ex.: data de implantação).
            </p>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-pagamento">
            <h2 id="secao-pagamento" class="text-heading-sm text-text">Pagamento</h2>
            <div class="<?= e($grade) ?>">
                <?= component('input', ['name' => 'salario_base', 'label' => 'Salário base (R$)', 'value' => $dinheiro('salario_base'), 'placeholder' => '0,00', 'attrs' => ['data-mascara' => 'dinheiro', 'inputmode' => 'decimal']]) ?>
                <?= component('input', ['name' => 'valor_hora', 'label' => 'Valor da hora (R$)', 'help' => 'Opcional.', 'value' => $dinheiro('valor_hora'), 'placeholder' => '0,00', 'attrs' => ['data-mascara' => 'dinheiro', 'inputmode' => 'decimal']]) ?>
                <?= component('input', ['name' => 'pix_tipo', 'label' => 'Tipo da chave PIX', 'value' => $val('pix_tipo'), 'placeholder' => 'CPF, e-mail, celular...', 'attrs' => ['maxlength' => 30]]) ?>
                <?= component('input', ['name' => 'pix_chave', 'label' => 'Chave PIX', 'value' => $val('pix_chave'), 'attrs' => ['maxlength' => 100]]) ?>
            </div>
        </section>

        <section class="<?= e($caixa) ?>" aria-labelledby="secao-documentos">
            <h2 id="secao-documentos" class="text-heading-sm text-text">Carteira de trabalho (CTPS) e PIS</h2>
            <div class="<?= e($grade3) ?>">
                <?= component('input', ['name' => 'ctps_numero', 'label' => 'CTPS número', 'value' => $val('ctps_numero'), 'attrs' => ['maxlength' => 20]]) ?>
                <?= component('input', ['name' => 'ctps_serie', 'label' => 'Série', 'value' => $val('ctps_serie'), 'attrs' => ['maxlength' => 10]]) ?>
                <?= component('input', ['name' => 'ctps_uf', 'label' => 'UF', 'value' => $val('ctps_uf'), 'attrs' => ['maxlength' => 2, 'data-rh-maiusculas' => true, 'autocomplete' => 'off']]) ?>
                <?= component('input', ['name' => 'ctps_data_emissao', 'label' => 'Emissão da CTPS', 'type' => 'date', 'value' => $val('ctps_data_emissao')]) ?>
                <?= component('input', ['name' => 'pis_pasep', 'label' => 'PIS/PASEP', 'value' => $val('pis_pasep'), 'placeholder' => '000.00000.00-0', 'attrs' => ['data-rh-mascara' => 'pis', 'inputmode' => 'numeric', 'maxlength' => 14]]) ?>
            </div>
            <div class="mt-4">
                <?= component('textarea', ['name' => 'observacoes', 'label' => 'Observações', 'value' => $val('observacoes'), 'rows' => 3]) ?>
            </div>
        </section>

        <div class="flex flex-wrap items-center gap-2">
            <?= component('button', ['label' => 'Salvar', 'icon' => 'save', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
            <?= component('button', ['label' => (string) ($rh_voltar_rotulo ?? 'Voltar'), 'variant' => 'ghost', 'href' => (string) ($rh_voltar_url ?? site_url('rh/colaboradores'))]) ?>
        </div>
    </form>

    <?php if ($edit) { ?>
        <section class="flex flex-wrap items-center gap-2 rounded-xl border border-border bg-surface p-4" aria-label="Outras ações do colaborador">
            <?= component('button', ['label' => 'Biometria' . (! empty($tem_biometria) ? ' (cadastrada)' : ''), 'icon' => 'camera', 'variant' => 'outline', 'href' => site_url('rh/biometria/' . $c->id)]) ?>
            <?= component('button', ['label' => 'Ficha cadastral', 'icon' => 'file-text', 'variant' => 'outline', 'href' => site_url('rh/fichaCadastralPdf/' . $c->id), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            <?= component('button', ['label' => 'Crachá', 'icon' => 'id-card', 'variant' => 'outline', 'href' => site_url('rh/crachaPdf/' . $c->id), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
            <?php if ($c->situacao) { ?>
                <?= component('button', ['label' => 'Desligar', 'icon' => 'log-out', 'variant' => 'outline', 'class' => 'hover:text-danger-ink', 'attrs' => ['data-modal-abrir' => 'desligar-colaborador']]) ?>
            <?php } else { ?>
                <?= component('button', ['label' => 'Reativar', 'icon' => 'circle-check', 'variant' => 'outline', 'attrs' => ['data-modal-abrir' => 'reativar-colaborador']]) ?>
            <?php } ?>
        </section>
    <?php } ?>
</div>

<?php if ($edit && ! $c->situacao) { ?>
    <form id="form-reativar" method="post" action="<?= e(site_url('rh/reativarColaborador')) ?>" hidden>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="id" value="<?= (int) $c->id ?>">
    </form>
    <?= component('modal', [
        'id' => 'reativar-colaborador',
        'title' => 'Reativar colaborador?',
        'size' => 'sm',
        'body' => 'O cadastro de ' . $c->nome . ' volta a ficar ativo.',
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Reativar', 'type' => 'submit', 'variant' => 'outline', 'attrs' => ['form' => 'form-reativar']]),
        ],
    ]) ?>
<?php } ?>

<?php if ($edit && $c->situacao) { ?>
    <?php $f = fn (array $attrs = []) => ['form' => 'form-desligar'] + $attrs; ?>
    <form id="form-desligar" method="post" action="<?= e(site_url('rh/desligarColaborador')) ?>" hidden>
        <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
        <input type="hidden" name="id" value="<?= (int) $c->id ?>">
    </form>
    <?= component('modal', [
        'id' => 'desligar-colaborador',
        'title' => 'Desligar colaborador',
        'body' => [
            rhBloco('flex flex-col gap-4', [
                rhBloco('text-body-md text-text', ['Desligar ' . $c->nome . '? O cadastro ficará inativo.'], 'p'),
                component('input', ['name' => 'demissao', 'id' => 'desligar-demissao', 'label' => 'Data do desligamento', 'type' => 'date', 'value' => date('Y-m-d'), 'required' => true, 'attrs' => $f()]),
                component('select', ['name' => 'tipo_desligamento', 'id' => 'desligar-tipo', 'label' => 'Tipo', 'attrs' => $f(), 'options' => [
                    'pedido' => 'Pedido de demissão',
                    'sem_justa_causa' => 'Dispensa sem justa causa',
                    'justa_causa' => 'Dispensa por justa causa',
                    'termino_contrato' => 'Término de contrato',
                    'acordo' => 'Acordo entre as partes',
                    'aposentadoria' => 'Aposentadoria',
                    'outro' => 'Outro',
                ]]),
                component('textarea', ['name' => 'motivo_desligamento', 'id' => 'desligar-motivo', 'label' => 'Motivo / observações', 'rows' => 3, 'placeholder' => 'Descreva o motivo...', 'attrs' => $f()]),
            ]),
        ],
        'footer' => [
            component('button', ['label' => 'Cancelar', 'variant' => 'ghost', 'attrs' => ['data-modal-fechar' => true]]),
            component('button', ['label' => 'Confirmar desligamento', 'type' => 'submit', 'variant' => 'danger', 'attrs' => ['form' => 'form-desligar']]),
        ],
    ]) ?>
<?php } ?>
