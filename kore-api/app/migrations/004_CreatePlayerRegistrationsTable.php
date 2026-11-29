<?php

require_once __DIR__ . '/../../kore/Migration.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Migration responsavel por criar a tabela de inscricoes de jogadores por evento.
 * Todas as inscricoes entram inicialmente como 'pendente', aguardando aprovacao do mestre ou admin.
 */
class CreatePlayerRegistrationsTable extends Migration
{
    public function up()
    {
        Model::query("CREATE TABLE IF NOT EXISTS `player_registrations` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `event_id` INT NOT NULL,
            `player_name` VARCHAR(160) NOT NULL,
            `player_whatsapp` VARCHAR(40) NOT NULL,
            `whatsapp_normalized` VARCHAR(20) NOT NULL,
            `primary_table_id` INT NOT NULL,
            `reserve_table_id` INT NULL DEFAULT NULL,
            `assigned_table_id` INT NULL DEFAULT NULL,
            `status` ENUM('pendente', 'titular', 'reserva', 'cancelado', 'rejeitado') NOT NULL DEFAULT 'pendente',
            `decision_by_type` ENUM('admin', 'master') NULL DEFAULT NULL,
            `decision_by_id` INT NULL DEFAULT NULL,
            `decision_note` VARCHAR(255) NULL DEFAULT NULL,
            `decided_at` DATETIME NULL DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_reg_event_zap` (`event_id`, `whatsapp_normalized`),
            INDEX `idx_reg_primary_status` (`primary_table_id`, `status`),
            INDEX `idx_reg_assigned_status` (`assigned_table_id`, `status`),
            CONSTRAINT `fk_reg_event` FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_reg_primary_table` FOREIGN KEY (`primary_table_id`) REFERENCES `event_tables`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_reg_reserve_table` FOREIGN KEY (`reserve_table_id`) REFERENCES `event_tables`(`id`) ON DELETE SET NULL,
            CONSTRAINT `fk_reg_assigned_table` FOREIGN KEY (`assigned_table_id`) REFERENCES `event_tables`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }

    public function down()
    {
        Model::query("DROP TABLE IF EXISTS `player_registrations`;");
    }
}
