<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateSignageTables extends BaseMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE `dealers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `no_urut` INT NULL DEFAULT NULL,
    `nama_wilayah` VARCHAR(100) NOT NULL DEFAULT '',
    `nama_dealer` VARCHAR(150) NOT NULL,
    `kode_dealer_ahm` VARCHAR(20) NOT NULL,
    `kode_dealer_wms` VARCHAR(20) NULL DEFAULT NULL,
    `jenis` VARCHAR(30) NULL DEFAULT NULL,
    `kategori_jaringan` VARCHAR(50) NULL DEFAULT NULL,
    `tipe_tv` VARCHAR(150) NULL DEFAULT NULL,
    `os_type` ENUM('vidaa_web','android_tv','legacy_tv') NOT NULL DEFAULT 'vidaa_web',
    `orientasi_layar` SMALLINT NOT NULL DEFAULT 0,
    `api_token` VARCHAR(64) NOT NULL,
    `last_heartbeat` DATETIME NULL DEFAULT NULL,
    `current_video` VARCHAR(255) NULL DEFAULT NULL,
    `status_player` ENUM('playing','offline','error') NOT NULL DEFAULT 'offline',
    `created` DATETIME NOT NULL,
    `modified` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_dealers_kode_dealer_ahm` (`kode_dealer_ahm`),
    UNIQUE KEY `uniq_dealers_api_token` (`api_token`),
    KEY `idx_dealers_wilayah` (`nama_wilayah`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE `playlists` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `judul` VARCHAR(150) NOT NULL,
    `gdrive_original_url` VARCHAR(500) NOT NULL,
    `gdrive_file_id` VARCHAR(100) NOT NULL,
    `target_wilayah` VARCHAR(100) NULL DEFAULT NULL,
    `target_kategori` VARCHAR(50) NULL DEFAULT NULL,
    `target_dealer_id` INT UNSIGNED NULL DEFAULT NULL,
    `urutan` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created` DATETIME NOT NULL,
    `modified` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_playlists_active_urutan` (`is_active`, `urutan`),
    KEY `idx_playlists_target_dealer` (`target_dealer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE `settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key` VARCHAR(100) NOT NULL,
    `setting_value` TEXT NULL,
    `created` DATETIME NULL DEFAULT NULL,
    `modified` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_settings_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        $this->execute(<<<'SQL'
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(50) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `nama` VARCHAR(100) NULL DEFAULT NULL,
    `role` VARCHAR(20) NOT NULL DEFAULT 'admin',
    `last_login` DATETIME NULL DEFAULT NULL,
    `created` DATETIME NOT NULL,
    `modified` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS `users`');
        $this->execute('DROP TABLE IF EXISTS `settings`');
        $this->execute('DROP TABLE IF EXISTS `playlists`');
        $this->execute('DROP TABLE IF EXISTS `dealers`');
    }
}
