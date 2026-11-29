<?php

require_once __DIR__ . '/../../kore/Migration.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Migration responsavel por criar a tabela de mesas cadastradas para cada evento.
 * Mantem original_synopsis (texto enviado pelo mestre) e final_synopsis (texto revisado pela curadoria).
 */
class CreateEventTablesTable extends Migration
{
    public function up()
    {
        Model::query("CREATE TABLE IF NOT EXISTS `event_tables` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `event_id` INT NOT NULL,
            `display_order` INT NOT NULL DEFAULT 0,
            `master_name` VARCHAR(160) NOT NULL,
            `master_whatsapp` VARCHAR(40) NOT NULL,
            `master_whatsapp_normalized` VARCHAR(20) NOT NULL,
            `master_token` VARCHAR(64) NOT NULL UNIQUE,
            `game_title` VARCHAR(200) NOT NULL,
            `game_category` VARCHAR(80) NOT NULL DEFAULT 'RPG',
            `target_audience_type` ENUM('nenhum', 'infanto_juvenil', 'feminino', 'lgbtqiapn', 'outro') NOT NULL DEFAULT 'nenhum',
            `target_audience_label` VARCHAR(200) NULL DEFAULT NULL,
            `original_synopsis` TEXT NOT NULL,
            `final_synopsis` TEXT NOT NULL,
            `image_url` VARCHAR(600) NULL DEFAULT NULL,
            `player_slots` INT NOT NULL DEFAULT 5,
            `status` ENUM('pendente', 'aprovada', 'rejeitada') NOT NULL DEFAULT 'pendente',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_event_tables_event_status` (`event_id`, `status`, `display_order`),
            CONSTRAINT `fk_event_tables_event` FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }

    public function down()
    {
        Model::query("DROP TABLE IF EXISTS `event_tables`;");
    }
}
