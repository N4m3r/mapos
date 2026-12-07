<?php
/**
 * Botão + janela "Configurar câmera pelo QR" (ADR-016) na página do projeto do técnico.
 * Variáveis: $obra, $pontos, $cftv_pronto, $cftv_nvrs, $cftv_rede
 */
if (empty($cftv_rede) && empty($cftv_pronto)) {
    return;
}
$cameras = array_values(array_filter($pontos ?? [], fn ($p) => $p->tipo === 'camera' && $p->status !== 'testado'));
usort($cameras, fn ($a, $b) => (empty($a->serie) ? 0 : 1) <=> (empty($b->serie) ? 0 : 1) ?: strnatcasecmp($a->identificacao, $b->identificacao));
?>
<div class="info-card" style="display:flex;align-items:center;gap:12px;">
    <i class='bx bx-qr-scan' style="font-size:34px;color:var(--tec-primary, #3f4fc4);"></i>
    <div style="flex:1;">
        <strong>Configurar câmera pelo QR</strong>
        <div style="font-size:13px;color:var(--tec-muted, #666);">
            <?php if ($cftv_pronto): ?>
                Ligue UMA câmera nova por vez, leia o QR do serial e o sistema ativa, dá o IP e cadastra no gravador.
            <?php else: ?>
                O escritório ainda precisa cadastrar a rede de CFTV e o acesso ao gravador deste projeto.
            <?php endif; ?>
        </div>
    </div>
    <?php if ($cftv_pronto && $cameras): ?>
        <button type="button" class="btn-tec success" id="prov-abrir" style="min-height:48px;"><i class='bx bx-qr-scan'></i> Ler QR</button>
    <?php endif; ?>
</div>

<?php if ($cftv_pronto && $cameras): ?>
<div id="prov-modal" role="dialog" aria-modal="true" aria-labelledby="prov-titulo" hidden
     data-iniciar="<?= site_url('provisionamento/iniciar') ?>" data-passo="<?= site_url('provisionamento/passo') ?>"
     data-repetir="<?= site_url('provisionamento/repetir') ?>" data-cancelar="<?= site_url('provisionamento/cancelar') ?>"
     data-obra="<?= (int) $obra->idObra ?>"
     style="position:fixed;inset:0;z-index:2000;background:rgba(10,12,30,.6);display:none;align-items:flex-end;justify-content:center;">
    <div style="background:var(--tec-card, #fff);color:var(--tec-text, #1d2033);width:100%;max-width:520px;max-height:94vh;overflow:auto;border-radius:20px 20px 0 0;padding:18px;">
        <div style="display:flex;align-items:center;justify-content:space-between;">
            <h3 id="prov-titulo" style="margin:0;font-size:19px;"><i class='bx bx-qr-scan'></i> Configurar câmera</h3>
            <button type="button" id="prov-fechar" aria-label="Fechar" style="background:none;border:0;font-size:28px;line-height:1;color:inherit;">&times;</button>
        </div>

        <div id="prov-form">
            <label class="ponto-campo" style="display:block;margin-top:12px;">Câmera (ponto)
                <select id="prov-ponto" class="ponto-input" style="width:100%;min-height:46px;">
                    <?php foreach ($cameras as $c): ?>
                        <option value="<?= (int) $c->idPonto ?>"><?= html_escape($c->identificacao) ?><?= ! empty($c->local) ? ' — ' . html_escape($c->local) : '' ?><?= ! empty($c->serie) ? ' (já tem série)' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="ponto-campo" style="display:block;margin-top:10px;">Gravador
                <select id="prov-nvr" class="ponto-input" style="width:100%;min-height:46px;">
                    <?php foreach ($cftv_nvrs as $n): ?>
                        <option value="<?= (int) $n->idPonto ?>"><?= html_escape($n->identificacao) ?> · <?= html_escape($n->ip) ?><?= ! empty($n->local) ? ' — ' . html_escape($n->local) : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div style="margin-top:12px;position:relative;border-radius:14px;overflow:hidden;background:#000;aspect-ratio:4/3;">
                <video id="prov-video" playsinline muted style="width:100%;height:100%;object-fit:cover;display:none;"></video>
                <div id="prov-video-dica" style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#fff;text-align:center;padding:20px;font-size:15px;">
                    Toque em “Abrir câmera” e aponte para o QR da etiqueta da câmera.
                </div>
                <div style="position:absolute;inset:18%;border:3px solid rgba(255,255,255,.85);border-radius:16px;pointer-events:none;"></div>
            </div>
            <canvas id="prov-canvas" style="display:none;"></canvas>
            <button type="button" class="btn-tec info block" id="prov-scan" style="margin-top:10px;min-height:48px;width:100%;"><i class='bx bx-camera'></i> Abrir câmera</button>

            <label class="ponto-campo" style="display:block;margin-top:10px;">Serial (lido do QR ou digitado)
                <input type="text" id="prov-serial" class="ponto-input" style="width:100%;min-height:46px;font-family:monospace;text-transform:uppercase;" placeholder="ex.: K12345678" autocomplete="off">
            </label>
            <input type="hidden" id="prov-qr">
            <button type="button" class="btn-tec success block" id="prov-ir" style="margin-top:12px;min-height:52px;width:100%;font-size:17px;" disabled><i class='bx bx-cog'></i> Configurar câmera</button>
        </div>

        <div id="prov-andamento" hidden>
            <div style="margin:14px 0 6px;font-weight:700;" id="prov-camera-nome"></div>
            <div style="height:10px;border-radius:5px;background:var(--tec-line, #e4e6f2);overflow:hidden;">
                <div id="prov-barra" style="height:100%;width:0;background:linear-gradient(90deg,#667eea,#764ba2);transition:width .4s;"></div>
            </div>
            <ol id="prov-etapas" style="list-style:none;padding:0;margin:12px 0;"></ol>
            <div id="prov-msg" role="status" aria-live="polite" style="padding:12px;border-radius:12px;background:var(--tec-bg, #f4f5fb);font-size:15px;"></div>
            <div style="display:flex;gap:8px;margin-top:12px;">
                <button type="button" class="btn-tec warning" id="prov-repetir" hidden style="flex:1;min-height:48px;"><i class='bx bx-revision'></i> Tentar de novo</button>
                <button type="button" class="btn-tec neutral" id="prov-nova" hidden style="flex:1;min-height:48px;"><i class='bx bx-plus'></i> Próxima câmera</button>
            </div>
        </div>
    </div>
</div>
<script nonce="<?= csp_nonce() ?>" src="<?= base_url('assets/js/jsQR.js') ?>?v=<?= asset_versao('assets/js/jsQR.js', '1') ?>"></script>
<script nonce="<?= csp_nonce() ?>" src="<?= base_url('assets/js/provisionar-camera.js') ?>?v=<?= asset_versao('assets/js/provisionar-camera.js', '1') ?>"></script>
<?php endif; ?>
