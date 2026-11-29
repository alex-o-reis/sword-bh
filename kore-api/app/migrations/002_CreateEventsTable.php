<?php

require_once __DIR__ . '/../../kore/Migration.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Migration responsavel por criar a tabela de eventos da SWORD-BH.
 */
class CreateEventsTable extends Migration
{
    public function up()
    {
        Model::query("CREATE TABLE IF NOT EXISTS `events` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(200) NOT NULL,
            `slug` VARCHAR(220) NOT NULL UNIQUE,
            `event_date` DATE NOT NULL,
            `start_time` VARCHAR(10) NOT NULL DEFAULT '14:00',
            `end_time` VARCHAR(10) NOT NULL DEFAULT '18:00',
            `master_arrival_time` VARCHAR(10) NOT NULL DEFAULT '13:30',
            `venue_name` VARCHAR(180) NOT NULL,
            `venue_address` VARCHAR(255) NULL DEFAULT NULL,
            `venue_cep` VARCHAR(20) NULL DEFAULT NULL,
            `city_state` VARCHAR(120) NOT NULL DEFAULT 'Belo Horizonte - MG',
            `is_free` TINYINT(1) NOT NULL DEFAULT 1,
            `description` TEXT NULL,
            `rules_text` TEXT NULL,
            `flyer_url` VARCHAR(500) NULL DEFAULT NULL,
            `max_table_seats` INT NOT NULL DEFAULT 6,
            `max_player_slots` INT NOT NULL DEFAULT 5,
            `masters_deadline_at` DATETIME NULL DEFAULT NULL,
            `players_open_at` DATETIME NULL DEFAULT NULL,
            `players_deadline_at` DATETIME NULL DEFAULT NULL,
            `status` ENUM('rascunho', 'publicado') NOT NULL DEFAULT 'rascunho',
            `stage` ENUM('rascunho', 'cadastro_mesas', 'moderacao_mesas', 'inscricoes_abertas', 'inscricoes_encerradas', 'concluido') NOT NULL DEFAULT 'rascunho',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_events_date_status` (`event_date`, `status`),
            INDEX `idx_events_stage` (`stage`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }

    public function down()
    {
        Model::query("DROP TABLE IF EXISTS `events`;");
    }
}
