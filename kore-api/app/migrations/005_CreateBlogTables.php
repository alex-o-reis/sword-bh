<?php

require_once __DIR__ . '/../../kore/Migration.php';
require_once __DIR__ . '/../../kore/Model.php';

/**
 * Migration responsavel por criar as tabelas do blog (cronicas e categorias).
 */
class CreateBlogTables extends Migration
{
    public function up()
    {
        Model::query("CREATE TABLE IF NOT EXISTS `blog_categories` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(120) NOT NULL UNIQUE,
            `slug` VARCHAR(140) NOT NULL UNIQUE,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        Model::query("CREATE TABLE IF NOT EXISTS `blog_posts` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(220) NOT NULL,
            `slug` VARCHAR(240) NOT NULL UNIQUE,
            `summary` TEXT NULL,
            `content` LONGTEXT NOT NULL,
            `cover_image_url` VARCHAR(500) NULL DEFAULT NULL,
            `views_count` INT NOT NULL DEFAULT 0,
            `status` ENUM('rascunho', 'publicado') NOT NULL DEFAULT 'publicado',
            `author_id` INT NULL DEFAULT NULL,
            `published_at` DATETIME NULL DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_blog_posts_status_pub` (`status`, `published_at`),
            CONSTRAINT `fk_blog_posts_author` FOREIGN KEY (`author_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        Model::query("CREATE TABLE IF NOT EXISTS `blog_post_categories` (
            `post_id` INT NOT NULL,
            `category_id` INT NOT NULL,
            PRIMARY KEY (`post_id`, `category_id`),
            CONSTRAINT `fk_bpc_post` FOREIGN KEY (`post_id`) REFERENCES `blog_posts`(`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_bpc_category` FOREIGN KEY (`category_id`) REFERENCES `blog_categories`(`id`) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }

    public function down()
    {
        Model::query("DROP TABLE IF EXISTS `blog_post_categories`;");
        Model::query("DROP TABLE IF EXISTS `blog_posts`;");
        Model::query("DROP TABLE IF EXISTS `blog_categories`;");
    }
}
