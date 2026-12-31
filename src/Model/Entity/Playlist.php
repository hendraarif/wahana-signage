<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $judul
 * @property string $gdrive_original_url
 * @property string $gdrive_file_id
 * @property string|null $target_wilayah
 * @property string|null $target_kategori
 * @property int|null $target_dealer_id
 * @property int|null $target_device_id
 * @property int $urutan
 * @property bool $is_active
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 * @property \App\Model\Entity\Dealer|null $dealer
 * @property \App\Model\Entity\DealerDevice|null $target_device
 */
class Playlist extends Entity
{
    protected array $_accessible = [
        '*' => true,
    ];

    /**
     * Extract a Google Drive file ID from any common sharing URL (or raw ID).
     */
    public static function extractFileId(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        $patterns = [
            '~/file/d/([a-zA-Z0-9_-]{10,})~',
            '~[?&]id=([a-zA-Z0-9_-]{10,})~',
            '~/d/([a-zA-Z0-9_-]{10,})~',
            '~^([a-zA-Z0-9_-]{20,})$~',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $matches)) {
                return $matches[1];
            }
        }

        return null;
    }

    /**
     * Build the direct stream URL for a Google Drive file.
     * Uses Drive API v3 when an API key is configured, falls back to the
     * public download endpoint otherwise.
     */
    public static function buildStreamUrl(string $fileId, string $apiKey = ''): string
    {
        $apiKey = trim($apiKey);
        if ($apiKey !== '') {
            return 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId)
                . '?alt=media&key=' . rawurlencode($apiKey);
        }

        return 'https://drive.google.com/uc?export=download&id=' . rawurlencode($fileId);
    }

    public static function buildFallbackUrl(string $fileId): string
    {
        return 'https://drive.google.com/uc?export=download&id=' . rawurlencode($fileId);
    }
}
