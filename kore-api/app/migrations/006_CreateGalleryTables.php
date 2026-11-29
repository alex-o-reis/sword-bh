<?php

require_once __DIR__ . '/../../kore/Migration.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Migration responsavel por criar as tabelas de galerias e fotos enviadas pela comunidade.
 */
class CreateGalleryTables extends Migration
{
    public function up()
    {
        Model::query("CREATE TABLE IF NOT EXISTS `galleries` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(200) NOT NULL,
            `event_id` INT NULL DEFAULT NULL,
            `gallery_type` ENUM('evento', 'independente') NOT NULL DEFAULT 'independente',
            `cover_image_url` VARCHAR(500) NULL DEFAULT NULL,
            `description` TEXT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT `fk_galleries_event` FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        Model::query("CREATE TABLE IF NOT EXISTS `gallery_photos` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `gallery_id` INT NOT NULL,
            `image_url` VARCHAR(500) NOT NULL,
            `caption` VARCHAR(255) NULL DEFAULT NULL,
            `sender_name` VARCHAR(160) NULL DEFAULT NULL,
            `sender_whatsapp` VARCHAR(40) NULL DEFAULT NULL,
            `status` ENUM('pendente', 'aprovada', 'rejeitada') NOT NULL DEFAULT 'pendente',
            `moderated_by` INT NULL DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_gallery_photos_status` (`gallery_id`, `status`),
            CONSTRAINT `fk_gallery_photos_gallery` FOREIGN KEY (`gallery_id`) REFERENCES `galleries`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_gallery_photos_moderator` FOREIGN KEY (`moderated_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }

    public function down()
    {
        Model::query("DROP TABLE IF EXISTS `gallery_photos`;");
        Model::query("DROP TABLE IF EXISTS `galleries`;");
    }
}
