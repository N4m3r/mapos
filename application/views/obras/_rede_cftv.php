<?php
/**
 * Aba Pontos do projeto: rede de CFTV (VPN/MikroTik), acesso aos gravadores e
 * histórico das câmeras configuradas pelo QR (ADR-016).
 * Variáveis: $obra, $cftv = ['disponivel','rede','nvrs','historico'], $ptEdita
 */
if (empty($cftv['disponivel'])) {
    return;
}
$r = $cftv['rede'];
$nvrs = $cftv['nvrs'];
$hist = $cftv['historico'];
$pronto = $r && ! empty($r->tem_senha) && array_filter($nvrs, fn ($n) => $n->pronto);
$situ = ['andamento' => ['Em andamento', 'info'], 'concluido' => ['Concluída', 'sucesso'], 'erro' => ['Parou', 'perigo'], 'cancelado' => ['Cancelada', 'neutro']];
$etapas = \Libraries\Cftv\CftvRegras::etapas();
?>
<details class="pj-card cftv-card" style="margin:12px 0;padding:12px 16px;"<?= $r ? '' : ' open' ?>>
    <summary style="cursor:pointer;font-weight:700;font-size:15px;display:flex;align-items:center;gap:8px;">
        <i class="bx bx-qr-scan"></i> Rede de CFTV e configuração automática de câmeras
        <span class="ui-selo <?= $pronto ? 'sucesso' : 'alerta' ?>" style="margin-left:auto;"><?= $pronto ? 'Pronto para o técnico' : 'Falta configurar' ?></span>
    </summary>

    <p style="margin:10px 0;color:#667;">
        O técnico lê o QR do serial da câmera nova e o sistema faz o resto: ativa com a senha abaixo, confere o serial,
        dá o próximo IP livre da faixa, reinicia e cadastra no gravador escolhido. O servidor do MapOS precisa alcançar esta rede
        pela VPN do MikroTik.
    </p>

    <?php if ($ptEdita): ?>
    <form action="<?= site_url('provisionamento/salvarRede') ?>" method="post" autocomplete="off" class="cftv-form">
        <input type="hidden" name="obra_id" value="<?= (int) $obra->idObra ?>">
        <div class="row-fluid">
            <div class="span3"><label>Rede de CFTV (/24)<input type="text" name="rede" required class="span12" placeholder="10.20.30.0/24" value="<?= html_escape($r->rede ?? '') ?>"></label></div>
            <div class="span3"><label>Gateway<input type="text" name="gateway" class="span12" placeholder="10.20.30.254" value="<?= html_escape($r->gateway ?? '') ?>"></label></div>
            <div class="span3"><label>Faixas das câmeras<input type="text" name="faixas" class="span12" value="<?= html_escape($r->faixas ?? '3-100,129-239') ?>" title="101–128 (Torre de Controle) e 240–249 (gravadores) ficam de fora"></label></div>
            <div class="span3"><label>Reservados<input type="text" name="reservados" class="span12" placeholder="ex.: 243" value="<?= html_escape($r->reservados ?? '') ?>"></label></div>
        </div>
        <div class="row-fluid">
            <div class="span3"><label>IP da câmera nova
                <input type="text" name="ip_provisionamento" class="span12" value="<?= html_escape($r->ip_provisionamento ?? '192.168.1.64') ?>" title="192.168.1.64 (fábrica Hikvision) ou o IP mapeado no MikroTik (netmap) quando há várias obras na mesma VPN">
            </label></div>
            <div class="span2"><label>Usuário<input type="text" name="cam_usuario" class="span12" value="<?= html_escape($r->cam_usuario ?? 'admin') ?>"></label></div>
            <div class="span3"><label>Senha das câmeras <?= ! empty($r->tem_senha) ? '<small>(definida — deixe em branco para manter)</small>' : '' ?>
                <input type="password" name="cam_senha" class="span12" autocomplete="new-password" placeholder="8 a 16, letras e números">
            </label></div>
            <div class="span2"><label>Repita<input type="password" name="cam_senha2" class="span12" autocomplete="new-password"></label></div>
            <div class="span2" style="padding-top:22px;"><button type="submit" class="button btn btn-mini btn-success"><span class="button__icon"><i class="bx bx-save"></i></span><span class="button__text2">Salvar rede</span></button></div>
        </div>
    </form>

    <h4 style="margin:14px 0 6px;font-size:14px;"><i class="bx bx-hdd"></i> Gravadores do projeto</h4>
    <?php if (! $nvrs): ?>
        <div class="ui-dica"><i class="bx bx-info-circle"></i><div>Cadastre o gravador como um ponto do tipo <b>NVR / DVR</b> (com o IP) para escolher onde as câmeras serão adicionadas.</div></div>
    <?php else: ?>
        <?php foreach ($nvrs as $n): ?>
            <form id="nvr-form-<?= (int) $n->idPonto ?>" action="<?= site_url('provisionamento/salvarNvr') ?>" method="post" autocomplete="off" style="display:none;">
                <input type="hidden" name="obra_id" value="<?= (int) $obra->idObra ?>">
                <input type="hidden" name="ponto_id" value="<?= (int) $n->idPonto ?>">
            </form>
        <?php endforeach; ?>
        <table class="table table-condensed" style="margin:0;">
            <thead><tr><th>Gravador</th><th>IP</th><th>Usuário</th><th>Senha</th><th>Porta</th><th>HTTPS</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($nvrs as $n): $f = 'nvr-form-' . (int) $n->idPonto; ?>
                <tr>
                    <td><strong><?= html_escape($n->identificacao) ?></strong><?php if ($n->modelo_lido): ?><br><small><?= html_escape($n->modelo_lido) ?></small><?php endif; ?></td>
                    <td><?= $n->ip ? html_escape($n->ip) : '<span style="color:#c33">sem IP no ponto</span>' ?></td>
                    <td><input form="<?= $f ?>" type="text" name="usuario" value="<?= html_escape($n->usuario) ?>" style="width:90px;"></td>
                    <td><input form="<?= $f ?>" type="password" name="senha" autocomplete="new-password" placeholder="<?= $n->tem_senha ? '•••••• (manter)' : 'senha do NVR' ?>" style="width:130px;"></td>
                    <td><input form="<?= $f ?>" type="number" name="porta_http" value="<?= (int) $n->porta_http ?>" style="width:70px;"></td>
                    <td><input form="<?= $f ?>" type="checkbox" name="https" value="1"<?= $n->https ? ' checked' : '' ?>></td>
                    <td style="white-space:nowrap;">
                        <button form="<?= $f ?>" type="submit" class="btn btn-mini">Salvar</button>
                        <?php if ($n->tem_senha): ?><button type="button" class="btn btn-mini js-testar-nvr" data-obra="<?= (int) $obra->idObra ?>" data-ponto="<?= (int) $n->idPonto ?>">Testar</button><?php endif; ?>
                        <span class="js-nvr-msg" style="font-size:12px;"><?= $n->testado_em ? 'Testado em ' . date('d/m H:i', strtotime($n->testado_em)) : '' ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <details style="margin-top:10px;">
        <summary style="cursor:pointer;font-size:13px;"><i class="bx bx-terminal"></i> Configuração sugerida no MikroTik (manual)</summary>
        <pre style="font-size:12px;white-space:pre-wrap;margin-top:6px;"># 1) Na interface/VLAN de CFTV do projeto: um endereço na faixa de fábrica Hikvision,
#    para alcançar a câmera nova (192.168.1.64) sem tirar ela da VLAN.
/ip address add address=192.168.1.1/24 interface=&lt;vlan-cftv&gt; comment="MapOS provisionamento"
# 2) Respostas da câmera voltam pelo MikroTik (a câmera de fábrica não conhece a rota da VPN):
/ip firewall nat add chain=srcnat src-address=&lt;rede-da-VPN-do-MapOS&gt; dst-address=192.168.1.0/24 action=masquerade comment="MapOS provisionamento"
# 3) Só se o MapOS atende VÁRIAS obras na mesma VPN (192.168.1.0/24 colide entre elas):
#    publique a faixa de fábrica com um endereço único desta obra e use-o em "IP da câmera nova".
/ip firewall nat add chain=dstnat dst-address=10.250.&lt;N&gt;.0/24 action=netmap to-addresses=192.168.1.0/24 comment="MapOS provisionamento obra N"
# 4) A VPN precisa entregar ao servidor a rota para a rede de CFTV (<?= html_escape($r->rede ?? 'x.x.x.0/24') ?>) e, se usar o item 3, para 10.250.&lt;N&gt;.0/24.</pre>
    </details>
    <?php endif; ?>

    <?php if ($hist): ?>
        <h4 style="margin:14px 0 6px;font-size:14px;"><i class="bx bx-history"></i> Câmeras configuradas pelo QR</h4>
        <table class="table table-condensed" style="margin:0;">
            <thead><tr><th>Quando</th><th>Câmera</th><th>Serial</th><th>Gravador</th><th>IP</th><th>Canal</th><th>Situação</th><th>Quem</th></tr></thead>
            <tbody>
            <?php foreach ($hist as $h): $s = $situ[$h->situacao] ?? [$h->situacao, 'neutro']; ?>
                <tr title="<?= html_escape($h->mensagem) ?>">
                    <td><?= date('d/m H:i', strtotime($h->criado_em)) ?></td>
                    <td><?= html_escape($h->ponto) ?></td>
                    <td><small><?= html_escape($h->serial_qr) ?></small></td>
                    <td><?= html_escape($h->nvr) ?></td>
                    <td><?= html_escape($h->ip ?? '—') ?></td>
                    <td><?= $h->canal !== null ? (int) $h->canal : '—' ?></td>
                    <td><span class="ui-selo <?= $s[1] ?>"><?= $s[0] ?></span><?php if ($h->situacao === 'erro'): ?><br><small><?= html_escape($etapas[$h->etapa] ?? $h->etapa) ?>: <?= html_escape($h->mensagem) ?></small><?php endif; ?></td>
                    <td><?= html_escape($h->usuario) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</details>
<script nonce="<?= csp_nonce() ?>">
document.addEventListener('click', function (e) {
    var b = e.target.closest('.js-testar-nvr');
    if (!b || typeof $ === 'undefined') return;
    var msg = b.parentNode.querySelector('.js-nvr-msg');
    msg.textContent = 'Testando…';
    b.disabled = true;
    $.post('<?= site_url('provisionamento/testarNvr') ?>', { obra_id: b.dataset.obra, ponto_id: b.dataset.ponto }, function (r) {
        msg.textContent = r.mensagem;
        msg.style.color = r.ok ? '#12a454' : '#e5484d';
    }, 'json').fail(function () { msg.textContent = 'Falha na comunicação com o MapOS.'; msg.style.color = '#e5484d'; })
      .always(function () { b.disabled = false; });
});
</script>
