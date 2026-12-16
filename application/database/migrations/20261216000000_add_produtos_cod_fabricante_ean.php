<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Adiciona Código do fabricante e EAN ao cadastro de produtos
 * (NCM já existe). Idempotente.
 */
class Migration_add_produtos_cod_fabricante_ean extends CI_Migration
{
    public function up()
    {
        if (! $this->db->table_exists('produtos')) {
            return;
        }

        if (! $this->db->field_exists('cod_fabricante', 'produtos')) {
            $this->db->query("ALTER TABLE `produtos` ADD COLUMN `cod_fabricante` VARCHAR(60) NULL DEFAULT NULL AFTER `codDeBarra`");
        }

        if (! $this->db->field_exists('ean', 'produtos')) {
            $this->db->query("ALTER TABLE `produtos` ADD COLUMN `ean` VARCHAR(14) NULL DEFAULT NULL AFTER `cod_fabricante`");
        }
    }

    public function down()
    {
        if (! $this->db->table_exists('produtos')) {
            return;
        }

        foreach (['ean', 'cod_fabricante'] as $col) {
            if ($this->db->field_exists($col, 'produtos')) {
                $this->db->query("ALTER TABLE `produtos` DROP COLUMN `{$col}`");
            }
        }
    }
}
