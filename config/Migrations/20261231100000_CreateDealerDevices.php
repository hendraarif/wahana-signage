<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateDealerDevices extends BaseMigration
{
    public function up(): void
    {
        $this->execute(<<<'SQL'
CREATE TABLE `dealer_devices` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `dealer_id` INT UNSIGNED NOT NULL,
    `nama_layar` VARCHAR(100) NOT NULL DEFAULT 'TV 1',
    `kode_perangkat` VARCHAR(40) NOT NULL,
    `api_token` VARCHAR(64) NOT NULL,
    `tipe_tv` VARCHAR(150) NULL DEFAULT NULL,
    `os_type` ENUM('vidaa_web','android_tv','legacy_tv') NOT NULL DEFAULT 'vidaa_web',
    `orientasi_layar` SMALLINT NOT NULL DEFAULT 0,
    `last_heartbeat` DATETIME NULL DEFAULT NULL,
    `current_video` VARCHAR(255) NULL DEFAULT NULL,
    `status_player` ENUM('playing','offline','error') NOT NULL DEFAULT 'offline',
    `created` DATETIME NOT NULL,
    `modified` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_dealer_devices_kode_perangkat` (`kode_perangkat`),
    UNIQUE KEY `uniq_dealer_devices_api_token` (`api_token`),
    KEY `idx_dealer_devices_dealer` (`dealer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

        // Setiap dealer lama mendapat satu perangkat default dengan token lama agar TV tidak perlu login ulang.
        $this->execute(<<<'SQL'
INSERT INTO `dealer_devices` (
    `dealer_id`, `nama_layar`, `kode_perangkat`, `api_token`, `tipe_tv`, `os_type`,
    `orientasi_layar`, `last_heartbeat`, `current_video`, `status_player`, `created`, `modified`
)
SELECT
    `id`, 'TV 1', CONCAT(`kode_dealer_ahm`, '-01'), `api_token`, `tipe_tv`, `os_type`,
    `orientasi_layar`, `last_heartbeat`, `current_video`, `status_player`, `created`, `modified`
FROM `dealers`
SQL);

        $this->execute(<<<'SQL'
ALTER TABLE `playlists`
    ADD COLUMN `target_device_id` INT UNSIGNED NULL DEFAULT NULL AFTER `target_dealer_id`,
    ADD KEY `idx_playlists_target_device` (`target_device_id`)
SQL);

        $this->execute(<<<'SQL'
ALTER TABLE `video_jobs`
    ADD COLUMN `target_device_id` INT UNSIGNED NULL DEFAULT NULL AFTER `target_dealer_id`,
    ADD KEY `idx_video_jobs_target_device` (`target_device_id`)
SQL);

        $this->execute(<<<'SQL'
ALTER TABLE `dealers`
    DROP INDEX `uniq_dealers_api_token`,
    DROP COLUMN `api_token`,
    DROP COLUMN `tipe_tv`,
    DROP COLUMN `os_type`,
    DROP COLUMN `orientasi_layar`,
    DROP COLUMN `last_heartbeat`,
    DROP COLUMN `current_video`,
    DROP COLUMN `status_player`
SQL);
    }

    public function down(): void
    {
        $this->execute(<<<'SQL'
ALTER TABLE `dealers`
    ADD COLUMN `tipe_tv` VARCHAR(150) NULL DEFAULT NULL,
    ADD COLUMN `os_type` ENUM('vidaa_web','android_tv','legacy_tv') NOT NULL DEFAULT 'vidaa_web',
    ADD COLUMN `orientasi_layar` SMALLINT NOT NULL DEFAULT 0,
    ADD COLUMN `api_token` VARCHAR(64) NOT NULL DEFAULT '',
    ADD COLUMN `last_heartbeat` DATETIME NULL DEFAULT NULL,
    ADD COLUMN `current_video` VARCHAR(255) NULL DEFAULT NULL,
    ADD COLUMN `status_player` ENUM('playing','offline','error') NOT NULL DEFAULT 'offline'
SQL);

        $this->execute(<<<'SQL'
UPDATE `dealers` d
JOIN (
    SELECT `dealer_id`, MIN(`id`) AS `device_id`
    FROM `dealer_devices`
    GROUP BY `dealer_id`
) f ON f.`dealer_id` = d.`id`
JOIN `dealer_devices` dd ON dd.`id` = f.`device_id`
SET
    d.`tipe_tv` = dd.`tipe_tv`,
    d.`os_type` = dd.`os_type`,
    d.`orientasi_layar` = dd.`orientasi_layar`,
    d.`api_token` = dd.`api_token`,
    d.`last_heartbeat` = dd.`last_heartbeat`,
    d.`current_video` = dd.`current_video`,
    d.`status_player` = dd.`status_player`
SQL);

        $this->execute('ALTER TABLE `dealers` ADD UNIQUE KEY `uniq_dealers_api_token` (`api_token`)');
        $this->execute('ALTER TABLE `playlists` DROP KEY `idx_playlists_target_device`, DROP COLUMN `target_device_id`');
        $this->execute('ALTER TABLE `video_jobs` DROP KEY `idx_video_jobs_target_device`, DROP COLUMN `target_device_id`');
        $this->execute('DROP TABLE IF EXISTS `dealer_devices`');
    }
}
