<?php

require_once __DIR__ . '/../../kore/Migration.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Migration responsavel por criar as tabelas de auditoria administrativa e log de envios WhatsApp (KZAP).
 */
class CreateAuditAndWhatsappTables extends Migration
{
    public function up()
    {
        Model::query("CREATE TABLE IF NOT EXISTS `audit_logs` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NULL DEFAULT NULL,
            `actor_name` VARCHAR(160) NOT NULL,
            `action` VARCHAR(160) NOT NULL,
            `entity_type` VARCHAR(80) NOT NULL,
            `entity_id` INT NULL DEFAULT NULL,
            `details_json` TEXT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_audit_entity` (`entity_type`, `entity_id`),
            CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        Model::query("CREATE TABLE IF NOT EXISTS `whatsapp_notifications` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `event_id` INT NULL DEFAULT NULL,
            `recipient_type` ENUM('master', 'player', 'admin', 'test') NOT NULL,
            `recipient_name` VARCHAR(160) NULL DEFAULT NULL,
            `recipient_phone` VARCHAR(40) NOT NULL,
            `message_text` TEXT NOT NULL,
            `context_key` VARCHAR(80) NOT NULL,
            `status` ENUM('pendente', 'enviado', 'erro', 'desativado') NOT NULL DEFAULT 'pendente',
            `provider_response` TEXT NULL,
            `sent_at` DATETIME NULL DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_wa_event_status` (`event_id`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }

    public function down()
    {
        Model::query("DROP TABLE IF EXISTS `whatsapp_notifications`;");
        Model::query("DROP TABLE IF EXISTS `audit_logs`;");
    }
}
