<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Provisionamento de câmeras pelo QR do serial (ADR-016).
 *  - obra_rede_cftv: rede de CFTV do projeto (alcançada pela VPN/MikroTik) e senha padrão das câmeras
 *  - obra_nvr_acesso: credenciais ISAPI de cada gravador (ponto tipo "nvr") do projeto
 *  - obra_provisionamentos: cada câmera configurada (etapas, resultado, quem fez)
 *  - permissão eProvisionarCftv
 * Idempotente.
 */
class Migration_add_provisionamento_cftv extends CI_Migration
{
    public function up()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS `obra_rede_cftv` (
            `obra_id` INT(11) NOT NULL,
            `rede` VARCHAR(18) NOT NULL COMMENT 'ex.: 10.20.30.0/24',
            `gateway` VARCHAR(15) NULL DEFAULT NULL,
            `faixas` VARCHAR(120) NOT NULL DEFAULT '3-100,129-239',
            `reservados` VARCHAR(255) NULL DEFAULT NULL,
            `ip_provisionamento` VARCHAR(15) NOT NULL DEFAULT '192.168.1.64',
            `cam_usuario` VARCHAR(32) NOT NULL DEFAULT 'admin',
            `cam_senha` TEXT NULL COMMENT 'cifrada (CftvCripto)',
            `observacao` VARCHAR(255) NULL DEFAULT NULL,
            `atualizado_por` INT(11) NULL DEFAULT NULL,
            `atualizado_em` DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (`obra_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE IF NOT EXISTS `obra_nvr_acesso` (
            `ponto_id` INT(11) NOT NULL,
            `obra_id` INT(11) NOT NULL,
            `usuario` VARCHAR(32) NOT NULL DEFAULT 'admin',
            `senha` TEXT NULL COMMENT 'cifrada (CftvCripto)',
            `porta_http` INT(11) NOT NULL DEFAULT 80,
            `https` TINYINT(1) NOT NULL DEFAULT 0,
            `modelo` VARCHAR(80) NULL DEFAULT NULL,
            `testado_em` DATETIME NULL DEFAULT NULL,
            `atualizado_em` DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (`ponto_id`),
            KEY `idx_nvr_acesso_obra` (`obra_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE IF NOT EXISTS `obra_provisionamentos` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `obra_id` INT(11) NOT NULL,
            `ponto_id` INT(11) NOT NULL,
            `nvr_ponto_id` INT(11) NOT NULL,
            `serial_qr` VARCHAR(80) NOT NULL,
            `etapa` VARCHAR(20) NOT NULL DEFAULT 'localizar',
            `situacao` VARCHAR(12) NOT NULL DEFAULT 'andamento' COMMENT 'andamento|concluido|erro|cancelado',
            `ip` VARCHAR(15) NULL DEFAULT NULL,
            `canal` INT(11) NULL DEFAULT NULL,
            `mensagem` VARCHAR(255) NULL DEFAULT NULL,
            `dados` MEDIUMTEXT NULL COMMENT 'estado da máquina de etapas (JSON, sem senhas)',
            `usuario_id` INT(11) NOT NULL,
            `criado_em` DATETIME NOT NULL,
            `atualizado_em` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_prov_obra` (`obra_id`, `situacao`),
            KEY `idx_prov_ponto` (`ponto_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Permissão: quem já usa a Área do Técnico ou edita projetos começa com ela marcada.
        if ($this->db->table_exists('permissoes')) {
            foreach ($this->db->get('permissoes')->result() as $g) {
                set_error_handler(static function () {
                    return true;
                });
                $perms = unserialize((string) $g->permissoes);
                restore_error_handler();
                if (! is_array($perms) || array_key_exists('eProvisionarCftv', $perms)) {
                    continue;
                }
                $perms['eProvisionarCftv'] = (! empty($perms['vTecnicoDashboard']) || ! empty($perms['eObras'])) ? 1 : 0;
                $this->db->where('idPermissao', $g->idPermissao)->update('permissoes', ['permissoes' => serialize($perms)]);
            }
        }
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS `obra_provisionamentos`');
        $this->db->query('DROP TABLE IF EXISTS `obra_nvr_acesso`');
        $this->db->query('DROP TABLE IF EXISTS `obra_rede_cftv`');
        if ($this->db->table_exists('permissoes')) {
            foreach ($this->db->get('permissoes')->result() as $g) {
                set_error_handler(static function () {
                    return true;
                });
                $perms = unserialize((string) $g->permissoes);
                restore_error_handler();
                if (is_array($perms) && array_key_exists('eProvisionarCftv', $perms)) {
                    unset($perms['eProvisionarCftv']);
                    $this->db->where('idPermissao', $g->idPermissao)->update('permissoes', ['permissoes' => serialize($perms)]);
                }
            }
        }
    }
}
