<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $judul
 * @property string $source_type
 * @property string|null $source_url
 * @property string|null $gdrive_file_id
 * @property string|null $upload_path
 * @property string|null $target_wilayah
 * @property string|null $target_kategori
 * @property int|null $target_dealer_id
 * @property int|null $target_device_id
 * @property int $urutan
 * @property string $status
 * @property int $progress
 * @property string|null $message
 * @property string|null $result_file_id
 * @property string|null $result_url
 * @property int|null $playlist_id
 * @property \Cake\I18n\DateTime|null $started_at
 * @property \Cake\I18n\DateTime|null $finished_at
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 */
class VideoJob extends Entity
{
    protected array $_accessible = [
        '*' => true,
    ];

    public const STATUS_QUEUED = 'queued';
    public const STATUS_DOWNLOADING = 'downloading';
    public const STATUS_COMPRESSING = 'compressing';
    public const STATUS_UPLOADING = 'uploading';
    public const STATUS_DONE = 'done';
    public const STATUS_FAILED = 'failed';

    public const ACTIVE_STATUSES = [
        self::STATUS_QUEUED,
        self::STATUS_DOWNLOADING,
        self::STATUS_COMPRESSING,
        self::STATUS_UPLOADING,
    ];

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }
}
