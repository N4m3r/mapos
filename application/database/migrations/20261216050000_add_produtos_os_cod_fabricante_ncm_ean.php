<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Código do fabricante, NCM e EAN por item da OS (produtos_os).
 *
 * O dado correto muda a cada compra (vende-se primeiro, compra-se depois), então
 * cada item pode ter o seu. Coluna vazia (NULL) = vale o do cadastro do produto.
 * Idempotente: só cria a coluna que ainda não existe.
 */
class Migration_add_produtos_os_cod_fabricante_ncm_ean extends CI_Migration
{
    private const COLUNAS = [
        'cod_fabricante' => 'VARCHAR(60) NULL DEFAULT NULL',
        'ncm' => 'VARCHAR(10) NULL DEFAULT NULL',
        'ean' => 'VARCHAR(14) NULL DEFAULT NULL',
    ];

    public function up()
    {
        if (! $this->db->table_exists('produtos_os')) {
            return;
        }

        foreach (self::COLUNAS as $coluna => $definicao) {
            if (! $this->db->field_exists($coluna, 'produtos_os')) {
                $this->db->query("ALTER TABLE `produtos_os` ADD COLUMN `{$coluna}` {$definicao}");
            }
        }
    }

    public function down()
    {
        if (! $this->db->table_exists('produtos_os')) {
            return;
        }

        foreach (array_reverse(array_keys(self::COLUNAS)) as $coluna) {
            if ($this->db->field_exists($coluna, 'produtos_os')) {
                $this->db->query("ALTER TABLE `produtos_os` DROP COLUMN `{$coluna}`");
            }
        }
    }
}
