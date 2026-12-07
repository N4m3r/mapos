<?php
// Variaveis: $tipo ('produto'|'servico'), $item (objeto|null)
$this->load->helper('classificacao_fiscal');
$cfg = $this->db->table_exists('configuracoes_nfe') ? $this->db->get_where('configuracoes_nfe', ['id' => 1])->row() : null;
$pad = classificacao_efetiva([], $cfg ?: [], $tipo);
$v = function ($k) use ($item) {
    $x = set_value($k, $item->$k ?? '');

    return html_escape((string) $x);
};
$ehServ = $tipo === 'servico';
$aberto = $v('ibscbs_cst') !== '' || ($ehServ && ($v('nbs') !== '' || $v('cindop') !== '')) || (! $ehServ && $v('origem') !== '');
?>
<div class="ui-secao">
    <details class="reforma-item"<?= $aberto ? ' open' : '' ?>>
        <summary class="ui-secao-titulo" style="cursor:pointer">Reforma tributária <small style="font-weight:normal;opacity:.8">(opcional — o padrão da empresa é usado se ficar vazio)</small></summary>
        <div class="ui-grade" style="margin-top:10px">
            <?php if (! $ehServ) : ?>
            <div class="mb-3">
                <label for="origem" class="form-label">Origem da mercadoria</label>
                <div class="">
                    <select class="form-select" id="origem" name="origem">
                        <?php $o = $v('origem'); ?>
                        <option value="">Padrão (0 - Nacional)</option>
                        <?php foreach (['0' => 'Nacional', '1' => 'Estrangeira, importação direta', '2' => 'Estrangeira, adquirida no mercado interno', '3' => 'Nacional, importado acima de 40%', '4' => 'Nacional, processos básicos', '5' => 'Nacional, importado até 40%', '6' => 'Estrangeira, importação direta sem similar', '7' => 'Estrangeira, mercado interno sem similar', '8' => 'Nacional, importado acima de 70%'] as $k => $t) : ?>
                            <option value="<?= $k ?>"<?= $o === (string) $k ? ' selected' : '' ?>><?= $k ?> - <?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <?php else : ?>
            <div class="mb-3">
                <label for="nbs" class="form-label">NBS <small>(9 dígitos)</small></label>
                <div class=""><input class="form-control" id="nbs" type="text" name="nbs" maxlength="9" value="<?= $v('nbs') ?>" placeholder="Código da Nomenclatura Brasileira de Serviços" /></div>
            </div>
            <div class="mb-3">
                <label for="cindop" class="form-label">Indicador da operação <small>(cIndOp, 6 dígitos)</small></label>
                <div class=""><input class="form-control" id="cindop" type="text" name="cindop" maxlength="6" value="<?= $v('cindop') ?>" placeholder="Padrão da empresa: <?= html_escape($pad['cindop'] ?: 'não definido') ?>" /></div>
            </div>
            <?php endif; ?>
            <div class="mb-3">
                <label for="ibscbs_cst" class="form-label">CST do IBS/CBS <small>(3 dígitos)</small></label>
                <div class=""><input class="form-control" id="ibscbs_cst" type="text" name="ibscbs_cst" maxlength="3" value="<?= $v('ibscbs_cst') ?>" placeholder="Padrão da empresa: <?= html_escape($pad['cst'] ?: 'não definido') ?>" /></div>
            </div>
            <div class="mb-3">
                <label for="ibscbs_cclasstrib" class="form-label">Classificação tributária <small>(cClassTrib, 6 dígitos)</small></label>
                <div class=""><input class="form-control" id="ibscbs_cclasstrib" type="text" name="ibscbs_cclasstrib" maxlength="6" value="<?= $v('ibscbs_cclasstrib') ?>" placeholder="Padrão da empresa: <?= html_escape($pad['cclasstrib'] ?: 'não definido') ?>" /></div>
            </div>
            <?php if (! $ehServ && $this->db->field_exists('icms_cst', 'produtos')) : ?>
            <div class="mb-3">
                <label for="icms_cst" class="form-label">CST do ICMS <small>(regime normal)</small></label>
                <div class="">
                    <select class="form-select" id="icms_cst" name="icms_cst">
                        <?php $ic = $v('icms_cst'); ?>
                        <option value="">Padrão da empresa</option>
                        <?php foreach (['00' => 'Tributada integralmente', '40' => 'Isenta', '41' => 'Não tributada', '50' => 'Suspensão', '60' => 'ICMS cobrado antes por ST'] as $k => $t) : ?>
                            <option value="<?= $k ?>"<?= $ic === (string) $k ? ' selected' : '' ?>><?= $k ?> - <?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label for="icms_aliquota" class="form-label">Alíquota de ICMS <small>(%)</small></label>
                <div class=""><input class="form-control" id="icms_aliquota" type="text" name="icms_aliquota" maxlength="6" value="<?= $v('icms_aliquota') ?>" placeholder="Vazio = padrão da empresa" /></div>
            </div>
            <?php endif; ?>
            <?php if (! $ehServ) : ?>
            <div class="mb-3">
                <label for="p_red_ibscbs" class="form-label">Redução da alíquota <small>(%)</small></label>
                <div class=""><input class="form-control" id="p_red_ibscbs" type="text" name="p_red_ibscbs" maxlength="8" value="<?= $v('p_red_ibscbs') ?>" placeholder="Só se houver redução, de 0 a 100" /></div>
            </div>
            <?php endif; ?>
        </div>
        <p class="form-text" style="margin:6px 0 0">Preencha o CST e a classificação juntos (a classificação começa pelo CST). Se um deles faltar ou não bater, vale o padrão da empresa.</p>
        <?php if ($ehServ) : ?>
            <p style="margin:8px 0 0">
                <button type="button" id="btnSugerirReforma" class="btn btn-sm btn-info"><i class="bx bx-bulb"></i> Sugerir pelo código do serviço</button>
                <span id="msgSugerirReforma" style="margin-left:8px"></span>
            </p>
            <script nonce="<?= csp_nonce() ?>">
            (function () {
                var btn = document.getElementById('btnSugerirReforma'), msg = document.getElementById('msgSugerirReforma');
                btn.addEventListener('click', function () {
                    var cod = (document.getElementById('codigo_servico_municipio').value || '').replace(/\D/g, '');
                    if (cod.length < 4) { msg.textContent = 'Informe antes o código de tributação nacional do serviço.'; return; }
                    var item = cod.substr(0, 2) + '.' + cod.substr(2, 2);
                    msg.textContent = 'Buscando...';
                    fetch('<?= site_url('tributacao/sugerir') ?>/' + encodeURIComponent(item), {credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}})
                        .then(function (r) { return r.json(); })
                        .then(function (j) {
                            var antiga = document.getElementById('sugestoes-lista');
                            if (antiga) antiga.remove();
                            if (!j.ok || !j.sugestoes.length) { msg.textContent = j.mensagem || 'Nenhuma sugestão para este código.'; return; }
                            var aplicar = function (s) {
                                document.getElementById('nbs').value = s.nbs || '';
                                if (s.cindop) document.getElementById('cindop').value = s.cindop;
                                if (s.cclasstrib) {
                                    document.getElementById('ibscbs_cclasstrib').value = s.cclasstrib;
                                    document.getElementById('ibscbs_cst').value = s.cclasstrib.substr(0, 3);
                                }
                            };
                            aplicar(j.sugestoes[0]);
                            if (j.sugestoes.length > 1) {
                                // Um código de serviço tem várias NBS (ex.: 14.06 = alarme, antena, ar-condicionado...):
                                // o usuário escolhe a que descreve o serviço dele.
                                var sel = document.createElement('select');
                                sel.id = 'sugestoes-lista';
                                sel.style.cssText = 'display:block;max-width:100%;margin-top:6px';
                                j.sugestoes.forEach(function (s, i) {
                                    var o = document.createElement('option');
                                    o.value = i;
                                    o.textContent = (s.nbs ? s.nbs + ' - ' : '') + s.descricao + ' (cClassTrib ' + s.cclasstrib + ')';
                                    sel.appendChild(o);
                                });
                                sel.addEventListener('change', function () { aplicar(j.sugestoes[sel.value]); });
                                msg.parentNode.insertBefore(sel, msg.nextSibling);
                            }
                            msg.textContent = j.sugestoes.length > 1
                                ? 'Escolha na lista abaixo a opção que descreve o seu serviço (' + j.sugestoes.length + ' opções). Confira antes de salvar.'
                                : 'Sugestão aplicada. Confira antes de salvar.';
                        })
                        .catch(function () { msg.textContent = 'Não foi possível buscar agora.'; });
                });
            })();
            </script>
        <?php endif; ?>
    </details>
</div>
