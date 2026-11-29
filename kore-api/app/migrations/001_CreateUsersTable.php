<?php

require_once __DIR__ . '/../../kore/Migration.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Migration responsavel por criar a tabela de usuarios internos (administradores e moderadores).
 */
class CreateUsersTable extends Migration
{
    public function up()
    {
        Model::query("CREATE TABLE IF NOT EXISTS `users` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(160) NOT NULL,
            `username` VARCHAR(80) NOT NULL UNIQUE,
            `email` VARCHAR(160) NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `token` VARCHAR(128) NULL,
            `role` ENUM('admin', 'moderator') NOT NULL DEFAULT 'moderator',
            `avatar` VARCHAR(255) NULL DEFAULT NULL,
            `active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            `deleted_at` TIMESTAMP NULL DEFAULT NULL,
            INDEX `idx_users_token` (`token`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }

    public function down()
    {
        Model::query("DROP TABLE IF EXISTS `users`;");
    }
}
