<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Envios já aceitos do app (cabeçalho X-Envio-Id): o mesmo envio repetido
 * recebe a resposta guardada em vez de gravar de novo. Idempotente.
 */
class Migration_create_api_envios extends CI_Migration
{
    public function up()
    {
        $this->db->query(
            'CREATE TABLE IF NOT EXISTS `api_envios` (
                `usuarios_id` INT NOT NULL,
                `envio_id` VARCHAR(64) NOT NULL,
                `codigo` SMALLINT NULL DEFAULT NULL,
                `resposta` MEDIUMTEXT NULL,
                `criado_em` DATETIME NOT NULL,
                PRIMARY KEY (`usuarios_id`, `envio_id`),
                KEY `api_envios_criado` (`criado_em`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS `api_envios`');
    }
}
