<?php
/**
 * Aba Pontos do projeto: rede de CFTV (VPN/MikroTik), acesso aos gravadores e
 * histórico das câmeras configuradas pelo QR (ADR-016).
 * O módulo obras/rede-cftv liga o botão "Testar" dos gravadores.
 *
 * Variáveis: $obra, $cftv = ['disponivel','rede','nvrs','historico'], $ptEdita
 */
if (empty($cftv['disponivel'])) {
    return;
}
$r = $cftv['rede'];
$nvrs = $cftv['nvrs'];
$hist = $cftv['historico'];
$pronto = $r && ! empty($r->tem_senha) && array_filter($nvrs, fn ($n) => $n->pronto);
$situ = ['andamento' => ['Em andamento', 'info'], 'concluido' => ['Concluída', 'success'], 'erro' => ['Parou', 'danger'], 'cancelado' => ['Cancelada', 'neutral']];
$etapas = \Libraries\Cftv\CftvRegras::etapas();
$campoTabela = 'h-10 rounded-md border border-input bg-field px-2 text-body-md text-text';
$csrf = new HtmlSeguro('<input type="hidden" name="' . e($this->security->get_csrf_token_name()) . '" value="' . e($this->security->get_csrf_hash()) . '">');
?>
<details class="rounded-xl border border-border bg-surface" <?= js_module('obras/rede-cftv') ?> data-url-testar="<?= e(site_url('provisionamento/testarNvr')) ?>"<?= $r ? '' : ' open' ?>>
    <summary class="flex min-h-12 cursor-pointer items-center gap-2 px-4 py-3 text-label-md text-text">
        <?= icon('qr-code', ['class' => 'size-5']) ?>Rede de CFTV e configuração automática de câmeras
        <span class="ml-auto"><?= component('pill-status', ['label' => $pronto ? 'Pronto para o técnico' : 'Falta configurar', 'variant' => $pronto ? 'success' : 'warning']) ?></span>
    </summary>

    <div class="flex flex-col gap-4 px-4 pb-4">
        <p class="text-body-md text-muted">
            O técnico lê o QR do serial da câmera nova e o sistema faz o resto: ativa com a senha abaixo, confere o serial,
            dá o próximo IP livre da faixa, reinicia e cadastra no gravador escolhido. O servidor do MapOS precisa alcançar esta rede
            pela VPN do MikroTik.
        </p>

        <?php if ($ptEdita) { ?>
            <form action="<?= e(site_url('provisionamento/salvarRede')) ?>" method="post" autocomplete="off" novalidate class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4" <?= js_module('formulario/padrao') ?>>
                <?= componenteConteudo($csrf) ?>
                <input type="hidden" name="obra_id" value="<?= (int) $obra->idObra ?>">
                <?= component('input', ['name' => 'rede', 'label' => 'Rede de CFTV (/24)', 'required' => true, 'placeholder' => '10.20.30.0/24', 'value' => $r->rede ?? '']) ?>
                <?= component('input', ['name' => 'gateway', 'label' => 'Gateway', 'placeholder' => '10.20.30.254', 'value' => $r->gateway ?? '']) ?>
                <?= component('input', ['name' => 'faixas', 'label' => 'Faixas das câmeras', 'value' => $r->faixas ?? '3-100,129-239', 'help' => '101–128 (Torre de Controle) e 240–249 (gravadores) ficam de fora']) ?>
                <?= component('input', ['name' => 'reservados', 'label' => 'Reservados', 'placeholder' => 'ex.: 243', 'value' => $r->reservados ?? '']) ?>
                <?= component('input', ['name' => 'ip_provisionamento', 'label' => 'IP da câmera nova', 'value' => $r->ip_provisionamento ?? '192.168.1.64', 'help' => '192.168.1.64 (fábrica Hikvision) ou o IP mapeado no MikroTik (netmap) quando há várias obras na mesma VPN']) ?>
                <?= component('input', ['name' => 'cam_usuario', 'label' => 'Usuário', 'value' => $r->cam_usuario ?? 'admin']) ?>
                <?= component('input', ['name' => 'cam_senha', 'label' => 'Senha das câmeras', 'type' => 'password', 'autocomplete' => 'new-password', 'placeholder' => '8 a 16, letras e números', 'help' => ! empty($r->tem_senha) ? 'Definida: deixe em branco para manter.' : null]) ?>
                <?= component('input', ['name' => 'cam_senha2', 'label' => 'Repita a senha', 'type' => 'password', 'autocomplete' => 'new-password']) ?>
                <div class="sm:col-span-2 xl:col-span-4"><?= component('button', ['label' => 'Salvar rede', 'icon' => 'save', 'type' => 'submit']) ?></div>
            </form>

            <h3 class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('monitor', ['class' => 'size-4']) ?>Gravadores do projeto</h3>
            <?php if (! $nvrs) { ?>
                <?= component('alert', ['variant' => 'info', 'message' => new HtmlSeguro('Cadastre o gravador como um ponto do tipo <b>NVR / DVR</b> (com o IP) para escolher onde as câmeras serão adicionadas.')]) ?>
            <?php } else { ?>
                <?php foreach ($nvrs as $n) { ?>
                    <form id="nvr-form-<?= (int) $n->idPonto ?>" action="<?= e(site_url('provisionamento/salvarNvr')) ?>" method="post" autocomplete="off" hidden>
                        <?= componenteConteudo($csrf) ?>
                        <input type="hidden" name="obra_id" value="<?= (int) $obra->idObra ?>">
                        <input type="hidden" name="ponto_id" value="<?= (int) $n->idPonto ?>">
                    </form>
                <?php } ?>
                <div class="overflow-x-auto rounded-lg border border-border">
                    <table class="w-full text-left text-body-md">
                        <caption class="sr-only">Gravadores do projeto</caption>
                        <thead class="bg-surface-subtle text-caption text-muted"><tr><th class="px-2 py-2">Gravador</th><th class="px-2 py-2">IP</th><th class="px-2 py-2">Usuário</th><th class="px-2 py-2">Senha</th><th class="px-2 py-2">Porta</th><th class="px-2 py-2">HTTPS</th><th class="px-2 py-2"><span class="sr-only">Ações</span></th></tr></thead>
                        <tbody>
                            <?php foreach ($nvrs as $n) {
                                $f = 'nvr-form-' . (int) $n->idPonto; ?>
                                <tr class="border-t border-border align-middle">
                                    <td class="px-2 py-2"><strong class="font-medium text-text"><?= e($n->identificacao) ?></strong><?php if ($n->modelo_lido) { ?><br><small class="text-muted"><?= e($n->modelo_lido) ?></small><?php } ?></td>
                                    <td class="px-2 py-2"><?php if ($n->ip) { ?><?= e($n->ip) ?><?php } else { ?><span class="text-danger-ink">sem IP no ponto</span><?php } ?></td>
                                    <td class="px-2 py-2"><input form="<?= e($f) ?>" type="text" name="usuario" value="<?= e($n->usuario) ?>" aria-label="Usuário do gravador" class="<?= e($campoTabela) ?> w-24"></td>
                                    <td class="px-2 py-2"><input form="<?= e($f) ?>" type="password" name="senha" autocomplete="new-password" placeholder="<?= $n->tem_senha ? '•••••• (manter)' : 'senha do NVR' ?>" aria-label="Senha do gravador" class="<?= e($campoTabela) ?> w-36"></td>
                                    <td class="px-2 py-2"><input form="<?= e($f) ?>" type="number" name="porta_http" value="<?= (int) $n->porta_http ?>" aria-label="Porta HTTP" class="<?= e($campoTabela) ?> w-20"></td>
                                    <td class="px-2 py-2"><input form="<?= e($f) ?>" type="checkbox" name="https" value="1" aria-label="Usar HTTPS" class="size-5"<?= $n->https ? ' checked' : '' ?>></td>
                                    <td class="px-2 py-2 whitespace-nowrap">
                                        <?= component('button', ['label' => 'Salvar', 'variant' => 'outline', 'size' => 'sm', 'type' => 'submit', 'attrs' => ['form' => $f]]) ?>
                                        <?php if ($n->tem_senha) { ?><?= component('button', ['label' => 'Testar', 'variant' => 'ghost', 'size' => 'sm', 'type' => 'button', 'attrs' => ['data-testar-nvr' => '', 'data-obra' => (string) (int) $obra->idObra, 'data-ponto' => (string) (int) $n->idPonto]]) ?><?php } ?>
                                        <span data-nvr-msg class="text-caption text-muted"><?= e($n->testado_em ? 'Testado em ' . date('d/m H:i', strtotime($n->testado_em)) : '') ?></span>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>

            <details class="rounded-lg border border-border px-3 py-1">
                <summary class="min-h-11 cursor-pointer py-2 text-label-md text-text">Configuração sugerida no MikroTik (manual)</summary>
                <pre class="mb-2 overflow-x-auto text-caption whitespace-pre-wrap text-muted"># 1) Na interface/VLAN de CFTV do projeto: um endereço na faixa de fábrica Hikvision,
#    para alcançar a câmera nova (192.168.1.64) sem tirar ela da VLAN.
/ip address add address=192.168.1.1/24 interface=&lt;vlan-cftv&gt; comment="MapOS provisionamento"
# 2) Respostas da câmera voltam pelo MikroTik (a câmera de fábrica não conhece a rota da VPN):
/ip firewall nat add chain=srcnat src-address=&lt;rede-da-VPN-do-MapOS&gt; dst-address=192.168.1.0/24 action=masquerade comment="MapOS provisionamento"
# 3) Só se o MapOS atende VÁRIAS obras na mesma VPN (192.168.1.0/24 colide entre elas):
#    publique a faixa de fábrica com um endereço único desta obra e use-o em "IP da câmera nova".
/ip firewall nat add chain=dstnat dst-address=10.250.&lt;N&gt;.0/24 action=netmap to-addresses=192.168.1.0/24 comment="MapOS provisionamento obra N"
# 4) A VPN precisa entregar ao servidor a rota para a rede de CFTV (<?= e($r->rede ?? 'x.x.x.0/24') ?>) e, se usar o item 3, para 10.250.&lt;N&gt;.0/24.</pre>
            </details>
        <?php } ?>

        <?php if ($hist) { ?>
            <h3 class="inline-flex items-center gap-2 text-label-md text-text"><?= icon('history', ['class' => 'size-4']) ?>Câmeras configuradas pelo QR</h3>
            <div class="overflow-x-auto rounded-lg border border-border">
                <table class="w-full text-left text-body-md">
                    <caption class="sr-only">Câmeras configuradas pelo QR</caption>
                    <thead class="bg-surface-subtle text-caption text-muted"><tr><th class="px-2 py-2">Quando</th><th class="px-2 py-2">Câmera</th><th class="px-2 py-2">Serial</th><th class="px-2 py-2">Gravador</th><th class="px-2 py-2">IP</th><th class="px-2 py-2">Canal</th><th class="px-2 py-2">Situação</th><th class="px-2 py-2">Quem</th></tr></thead>
                    <tbody>
                        <?php foreach ($hist as $h) {
                            $s = $situ[$h->situacao] ?? [$h->situacao, 'neutral']; ?>
                            <tr class="border-t border-border align-top" title="<?= e($h->mensagem) ?>">
                                <td class="px-2 py-2 whitespace-nowrap"><?= e(date('d/m H:i', strtotime($h->criado_em))) ?></td>
                                <td class="px-2 py-2"><?= e($h->ponto) ?></td>
                                <td class="px-2 py-2"><small><?= e($h->serial_qr) ?></small></td>
                                <td class="px-2 py-2"><?= e($h->nvr) ?></td>
                                <td class="px-2 py-2"><?= e($h->ip ?? '—') ?></td>
                                <td class="px-2 py-2"><?= $h->canal !== null ? (int) $h->canal : '—' ?></td>
                                <td class="px-2 py-2"><?= component('pill-status', ['label' => $s[0], 'variant' => $s[1]]) ?><?php if ($h->situacao === 'erro') { ?><br><small class="text-muted"><?= e(($etapas[$h->etapa] ?? $h->etapa) . ': ' . $h->mensagem) ?></small><?php } ?></td>
                                <td class="px-2 py-2"><?= e($h->usuario) ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
</details>
