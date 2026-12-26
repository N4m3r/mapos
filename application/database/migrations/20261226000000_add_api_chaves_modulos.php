<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Nível por módulo nas chaves do MCP. Chave sem o campo (criada antes) segue
 * valendo pelo nível antigo (coluna escopo). Idempotente.
 */
class Migration_add_api_chaves_modulos extends CI_Migration
{
    public function up()
    {
        if (! $this->db->field_exists('modulos', 'api_chaves')) {
            $this->db->query('ALTER TABLE `api_chaves` ADD COLUMN `modulos` TEXT NULL DEFAULT NULL AFTER `escopo`');
        }
    }

    public function down()
    {
        if ($this->db->field_exists('modulos', 'api_chaves')) {
            $this->db->query('ALTER TABLE `api_chaves` DROP COLUMN `modulos`');
        }
    }
}
