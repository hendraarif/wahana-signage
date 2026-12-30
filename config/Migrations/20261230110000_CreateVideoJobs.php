<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateVideoJobs extends BaseMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE `video_jobs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `judul` VARCHAR(150) NOT NULL,
    `source_type` ENUM('gdrive','upload') NOT NULL DEFAULT 'gdrive',
    `source_url` VARCHAR(500) NULL DEFAULT NULL,
    `gdrive_file_id` VARCHAR(100) NULL DEFAULT NULL,
    `upload_path` VARCHAR(255) NULL DEFAULT NULL,
    `target_wilayah` VARCHAR(100) NULL DEFAULT NULL,
    `target_kategori` VARCHAR(50) NULL DEFAULT NULL,
    `target_dealer_id` INT UNSIGNED NULL DEFAULT NULL,
    `urutan` INT NOT NULL DEFAULT 0,
    `status` ENUM('queued','downloading','compressing','uploading','done','failed') NOT NULL DEFAULT 'queued',
    `progress` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `message` TEXT NULL,
    `result_file_id` VARCHAR(100) NULL DEFAULT NULL,
    `result_url` VARCHAR(500) NULL DEFAULT NULL,
    `playlist_id` INT UNSIGNED NULL DEFAULT NULL,
    `started_at` DATETIME NULL DEFAULT NULL,
    `finished_at` DATETIME NULL DEFAULT NULL,
    `created` DATETIME NOT NULL,
    `modified` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_video_jobs_status` (`status`),
    KEY `idx_video_jobs_created` (`created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS `video_jobs`');
    }
}
