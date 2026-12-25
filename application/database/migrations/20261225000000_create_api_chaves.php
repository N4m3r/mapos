<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Chaves de API (MCP): acesso sem senha, com nível próprio e revogável.
 * Só o hash SHA-256 da chave é gravado. Idempotente.
 */
class Migration_create_api_chaves extends CI_Migration
{
    public function up()
    {
        $this->db->query(
            'CREATE TABLE IF NOT EXISTS `api_chaves` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `usuarios_id` INT NOT NULL,
                `nome` VARCHAR(80) NOT NULL,
                `hash` CHAR(64) NOT NULL,
                `prefixo` VARCHAR(12) NOT NULL,
                `escopo` VARCHAR(12) NOT NULL,
                `criada_em` DATETIME NOT NULL,
                `ultimo_uso_em` DATETIME NULL DEFAULT NULL,
                `revogada_em` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `api_chaves_hash` (`hash`),
                KEY `api_chaves_usuario` (`usuarios_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS `api_chaves`');
    }
}
