<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Senha temporaria do primeiro acesso (libraries/Senha_temporaria.php):
 * usuarios.senha_temporaria = 1 obriga a criar a propria senha no login;
 * usuarios.senha_temporaria_expira e o prazo dessa senha.
 *
 * Idempotente.
 */
class Migration_add_usuarios_senha_temporaria extends CI_Migration
{
    public function up()
    {
        if (! $this->db->table_exists('usuarios')) {
            return;
        }
        if (! $this->db->field_exists('senha_temporaria', 'usuarios')) {
            $this->db->query('ALTER TABLE `usuarios` ADD COLUMN `senha_temporaria` TINYINT(1) NOT NULL DEFAULT 0 AFTER `senha`');
        }
        if (! $this->db->field_exists('senha_temporaria_expira', 'usuarios')) {
            $this->db->query('ALTER TABLE `usuarios` ADD COLUMN `senha_temporaria_expira` DATETIME NULL DEFAULT NULL AFTER `senha_temporaria`');
        }
    }

    public function down()
    {
        if (! $this->db->table_exists('usuarios')) {
            return;
        }
        foreach (['senha_temporaria_expira', 'senha_temporaria'] as $coluna) {
            if ($this->db->field_exists($coluna, 'usuarios')) {
                $this->dbforge->drop_column('usuarios', $coluna);
            }
        }
    }
}
