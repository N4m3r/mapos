<?php
/**
 * Aviso da Área do Colaborador quando o acesso não pode ser concluído
 * (RH não ativado ou usuário sem cadastro de colaborador vinculado).
 *
 * Renderizado inline em vez de redirecionar para base_url(): como o painel
 * principal (Mapos) reencaminha o perfil "colaborador" de volta para cá,
 * um redirect aqui geraria loop (ERR_TOO_MANY_REDIRECTS).
 */
$titulo = isset($titulo) ? $titulo : 'Área do Colaborador';
$mensagem = isset($mensagem) ? $mensagem : 'Não foi possível abrir a Área do Colaborador.';
// return=true para que o cabeçalho entre no buffer desta view (capturada como
// string pelo controller antes do exit), e não no buffer de saída do CI.
echo componenteConteudo(new HtmlSeguro($this->load->view('colaborador/_topo', ['titulo' => $titulo], true)));
?>
<div class="mx-auto mt-6 flex max-w-lg flex-col items-center gap-3 rounded-xl border border-border bg-surface shadow-elev-1 p-6 text-center">
    <span class="inline-flex size-14 items-center justify-center rounded-full bg-warning-soft text-warning-ink"><?= icon('triangle-alert', ['class' => 'size-7']) ?></span>
    <h2 class="text-heading-sm text-text">Acesso indisponível</h2>
    <p class="text-body-md text-muted"><?= e($mensagem) ?></p>
    <?= component('button', ['label' => 'Sair', 'icon' => 'log-out', 'href' => site_url('login/sair'), 'class' => 'min-h-12']) ?>
</div>
    </main>
</body>
</html>
