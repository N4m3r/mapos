<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Patch panel descarregado Furukawa 24P 1U (ref. 35050238): codigo do fabricante e NCM.
 * NCM 85177099 conforme cadastro de distribuidores (confirme com o contador).
 * EAN nao preenchido: nao ha EAN brasileiro confirmado para esse modelo.
 * Preenche SOMENTE campos vazios.
 */
class Migration_preencher_patch_panel_furukawa extends CI_Migration
{
    public function up()
    {
        if (! $this->db->table_exists('produtos') || ! $this->db->field_exists('cod_fabricante', 'produtos')) {
            return;
        }

        foreach ([54, 446] as $id) {
            $p = $this->db->select('descricao, ncm, cod_fabricante')->where('idProdutos', $id)->get('produtos')->row();
            if (! $p || stripos((string) $p->descricao, 'PATCH PANEL DESCARREGADO') !== 0) {
                continue;
            }
            $set = [];
            if (trim((string) $p->cod_fabricante) === '') {
                $set['cod_fabricante'] = '35050238';
            }
            if (trim((string) $p->ncm) === '') {
                $set['ncm'] = '85177099';
            }
            if ($set) {
                $this->db->where('idProdutos', $id)->update('produtos', $set);
            }
        }
    }

    public function down()
    {
    }
}
