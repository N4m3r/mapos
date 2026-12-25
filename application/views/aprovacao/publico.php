<?php
/**
 * Página pública de aprovação de OS, aberta pelo cliente no link temporário
 * (sem login). Visual da área do cliente, mobile-first (publico/inicio.php).
 *
 * Fluxo: orçamento -> (opcional) código de verificação -> Aprovar/Reprovar.
 * Os botões de decisão são de envio (name="decisao"): funcionam sem
 * JavaScript, e o módulo aprovacao/decisao.js só confere o nome e o motivo e
 * pede a confirmação antes de enviar.
 *
 * @var string      $situacao  invalido | expirado | pendente | aprovado | reprovado
 * @var object|null $os
 * @var string|null $erro
 * @var string|null $info
 * @var string      $token
 * @var object|null $emitente
 */
$publico = ['titulo' => 'Aprovação de orçamento', 'cor' => 'azul', 'cabecalho' => 'Aprovação de Ordem de Serviço', 'emitente' => $emitente ?? null];
include APPPATH . 'views/publico/inicio.php';

$dataHora = static fn ($d) => $d ? date('d/m/Y H:i', strtotime((string) $d)) : '';
$variantes = ['pendente' => 'warning', 'aprovado' => 'success', 'reprovado' => 'danger'];
$rotulos = ['pendente' => 'Aguardando sua aprovação', 'aprovado' => 'Aprovada', 'reprovado' => 'Reprovada'];
$caixa = 'border-t border-border pt-5';
$csrfNome = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<?php if ($situacao === 'invalido') { ?>
    <?= component('empty-state', [
        'title' => 'Link inválido',
        'message' => 'Este link de aprovação não existe ou foi revogado. Peça um novo link à empresa.',
        'icon' => 'circle-alert',
        'action' => component('button', ['label' => 'Pedir o link pelo chamado', 'variant' => 'outline', 'icon' => 'mail', 'href' => site_url('aprovacao/solicitar')]),
        'class' => 'bg-surface',
    ]) ?>

<?php } elseif ($situacao === 'expirado') { ?>
    <?= component('empty-state', [
        'title' => 'Link expirado',
        'message' => 'O prazo para aprovação da OS nº ' . (int) $os->idOs . ' expirou em ' . (dataBr($os->aprovacao_expira) ?: '--') . '. Solicite um novo link à empresa.',
        'icon' => 'history',
        'action' => component('button', ['label' => 'Pedir o link pelo chamado', 'variant' => 'outline', 'icon' => 'mail', 'href' => site_url('aprovacao/solicitar')]),
        'class' => 'bg-surface',
    ]) ?>

<?php } else { ?>
    <?php if (! empty($erro)) { ?>
        <?= component('alert', ['message' => (string) $erro, 'variant' => 'danger']) ?>
    <?php } ?>
    <?php if (! empty($info)) { ?>
        <?= component('alert', ['message' => (string) $info, 'variant' => 'info']) ?>
    <?php } ?>

    <?php if ($situacao === 'aprovado') { ?>
        <?= component('alert', ['variant' => 'success', 'title' => 'Orçamento aprovado', 'message' => 'Por ' . $os->aprovacao_nome . ' em ' . $dataHora($os->aprovacao_data) . '.']) ?>
    <?php } elseif ($situacao === 'reprovado') { ?>
        <?= component('alert', ['variant' => 'danger', 'title' => 'Orçamento reprovado', 'message' => 'Por ' . $os->aprovacao_nome . ' em ' . $dataHora($os->aprovacao_data) . (! empty($os->aprovacao_obs) ? '. Motivo: ' . $os->aprovacao_obs : '.')]) ?>
    <?php } ?>

    <section class="<?= e($caixa) ?>" aria-labelledby="titulo-os">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h1 id="titulo-os" class="font-display text-heading-md text-text">OS nº <?= (int) $os->idOs ?></h1>
            <?= component('pill-status', ['label' => $rotulos[$situacao] ?? $situacao, 'variant' => $variantes[$situacao] ?? 'neutral']) ?>
        </div>

        <dl class="mt-4 grid gap-x-6 gap-y-3 sm:grid-cols-2">
            <?php foreach ([
                'Cliente' => (string) $os->nomeCliente,
                'Data de abertura' => dataBr($os->dataInicial) ?: '--',
                'Responsável' => (string) ($os->nome_responsavel ?? '--'),
                'Status atual' => (string) ($os->status ?: '--'),
            ] as $rotulo => $valor) { ?>
                <div>
                    <dt class="text-caption text-muted"><?= e($rotulo) ?></dt>
                    <dd class="text-body-md text-text [overflow-wrap:anywhere]"><?= e($valor) ?></dd>
                </div>
            <?php } ?>
        </dl>

        <?php if (! empty($os->descricaoProduto) || ! empty($os->defeito)) { ?>
            <dl class="mt-4 flex flex-col gap-3 border-t border-border pt-4">
                <?php if (! empty($os->descricaoProduto)) { ?>
                    <div>
                        <dt class="text-caption text-muted">Equipamento / produto</dt>
                        <dd class="text-body-md text-text [overflow-wrap:anywhere]"><?= nl2br(e(strip_tags((string) $os->descricaoProduto))) ?></dd>
                    </div>
                <?php } ?>
                <?php if (! empty($os->defeito)) { ?>
                    <div>
                        <dt class="text-caption text-muted">Defeito relatado</dt>
                        <dd class="text-body-md text-text [overflow-wrap:anywhere]"><?= nl2br(e(strip_tags((string) $os->defeito))) ?></dd>
                    </div>
                <?php } ?>
            </dl>
        <?php } ?>
    </section>

    <?php
    $mostrarPreco = true;
    include APPPATH . 'views/publico/_itens_os.php';
    $precisaVerificar = ! empty($exigeToken) && empty($codigoValidado);
    ?>

    <?php if ($situacao === 'pendente' && $precisaVerificar) { ?>
        <section class="<?= e($caixa) ?> flex flex-col gap-4" aria-labelledby="titulo-verificacao">
            <div>
                <p class="text-caption text-muted">Passo 1 de 2: peça o código e digite-o para liberar a aprovação.</p>
                <h2 id="titulo-verificacao" class="flex items-center gap-2 text-heading-sm text-text"><?= icon('shield-check', ['class' => 'size-5 text-muted']) ?> Verificação de segurança</h2>
                <p class="mt-1 text-body-md text-muted">
                    Para sua proteção, é preciso confirmar sua identidade com um código antes de aprovar. Enviaremos o código para
                    <strong class="text-text"><?= e($canalMascarado ?: 'seu contato cadastrado') ?></strong><?php if (! empty($qtdDestinos) && $qtdDestinos > 1) { ?> e mais <?= (int) $qtdDestinos - 1 ?> contato(s) cadastrado(s)<?php } ?>.
                </p>
            </div>

            <form method="post" action="<?= e(site_url('aprovacao/enviarCodigo')) ?>">
                <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfHash) ?>">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <?= component('button', ['label' => ! empty($codigoEnviado) ? 'Reenviar código' : 'Enviar código', 'type' => 'submit', 'variant' => empty($codigoEnviado) ? 'primary' : 'outline', 'icon' => 'mail', 'class' => 'w-full sm:w-auto']) ?>
            </form>

            <?php if (! empty($codigoEnviado)) { ?>
                <form method="post" action="<?= e(site_url('aprovacao/validarCodigo')) ?>" novalidate class="flex flex-col gap-4 border-t border-border pt-4" <?= js_module('formulario/padrao') ?>>
                    <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfHash) ?>">
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <?= component('input', [
                        'name' => 'codigo',
                        'id' => 'codigo',
                        'label' => 'Código recebido',
                        'placeholder' => '000000',
                        'required' => true,
                        'autocomplete' => 'one-time-code',
                        'class' => 'max-w-48 text-xl tracking-[0.4em]',
                        'attrs' => ['inputmode' => 'numeric', 'pattern' => '[0-9]*', 'maxlength' => 6, 'data-msg-vazio' => 'Digite o código de 6 dígitos.'],
                    ]) ?>
                    <?= component('button', ['label' => 'Validar código', 'type' => 'submit', 'icon' => 'check', 'class' => 'w-full sm:w-auto sm:self-start', 'attrs' => ['data-rotulo-carregando' => 'Validando…']]) ?>
                </form>
            <?php } ?>
        </section>
    <?php } ?>

    <?php if ($situacao === 'pendente' && ! $precisaVerificar) { ?>
        <section class="<?= e($caixa) ?> flex flex-col gap-4" aria-labelledby="titulo-decisao">
            <div>
                <p class="mb-2 text-caption text-muted">Seu próximo passo: revise o orçamento e escolha Aprovar ou Reprovar.</p>
                <h2 id="titulo-decisao" class="text-heading-sm text-text">Confirme sua decisão</h2>
                <p class="mt-1 text-body-md text-muted">Revise o orçamento acima e informe se autoriza a execução do serviço.</p>
            </div>

            <form method="post" action="<?= e(site_url('aprovacao/confirmar')) ?>" novalidate class="flex flex-col gap-4" <?= js_module('aprovacao/decisao') ?>>
                <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfHash) ?>">
                <input type="hidden" name="token" value="<?= e($token) ?>">

                <?= component('input', [
                    'name' => 'nome',
                    'id' => 'nome',
                    'label' => 'Seu nome',
                    'placeholder' => 'Nome de quem está aprovando',
                    'required' => true,
                    'autocomplete' => 'name',
                    'attrs' => ['maxlength' => 150, 'data-msg-vazio' => 'Informe seu nome.'],
                ]) ?>

                <?= component('textarea', [
                    'name' => 'obs',
                    'id' => 'obs',
                    'label' => 'Motivo (obrigatório para reprovar)',
                    'rows' => 3,
                    'placeholder' => 'Descreva o motivo, se for reprovar',
                    'attrs' => ['data-msg-vazio' => 'Descreva o motivo da reprovação.'],
                ]) ?>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <?= component('button', ['label' => 'Aprovar orçamento', 'type' => 'submit', 'size' => 'lg', 'icon' => 'check', 'name' => 'decisao', 'value' => 'aprovado', 'class' => 'sm:flex-1', 'attrs' => ['data-confirmar' => 'Confirma a APROVAÇÃO deste orçamento?']]) ?>
                    <?= component('button', ['label' => 'Reprovar', 'type' => 'submit', 'size' => 'lg', 'variant' => 'outline', 'icon' => 'x', 'name' => 'decisao', 'value' => 'reprovado', 'class' => 'sm:flex-1', 'attrs' => ['data-confirmar' => 'Confirma a REPROVAÇÃO deste orçamento?', 'data-exige-motivo' => true]]) ?>
                </div>
            </form>

            <p class="text-center text-caption text-muted">Válido até <?= e(dataBr($os->aprovacao_expira) ?: '--') ?>. Este link é pessoal e deixa de funcionar após a sua decisão.</p>
        </section>
    <?php } ?>
<?php } ?>
<?php include APPPATH . 'views/publico/fim.php'; ?>
