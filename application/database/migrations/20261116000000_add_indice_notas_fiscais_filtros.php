<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Índice composto em notas_fiscais para os filtros da tela de notas
 * (tipo, status, período de emissão). Idempotente.
 */
class Migration_add_indice_notas_fiscais_filtros extends CI_Migration
{
    private $indice = 'idx_notas_tipo_status_emissao';

    public function up()
    {
        if (! $this->db->table_exists('notas_fiscais')) {
            return;
        }

        $existe = $this->db->query(
            'SHOW INDEX FROM `notas_fiscais` WHERE Key_name = ?',
            [$this->indice]
        )->num_rows() > 0;

        if (! $existe) {
            $this->db->query('CREATE INDEX `' . $this->indice . '` ON `notas_fiscais` (`tipo`, `status`, `data_emissao`)');
        }
    }

    public function down()
    {
        if (! $this->db->table_exists('notas_fiscais')) {
            return;
        }

        $existe = $this->db->query(
            'SHOW INDEX FROM `notas_fiscais` WHERE Key_name = ?',
            [$this->indice]
        )->num_rows() > 0;

        if ($existe) {
            $this->db->query('DROP INDEX `' . $this->indice . '` ON `notas_fiscais`');
        }
    }
}
