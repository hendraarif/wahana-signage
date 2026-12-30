<?php
declare(strict_types=1);

namespace App\Service;

use Google\Client as GoogleClient;
use Google\Http\MediaFileUpload;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Drive\Permission;
use RuntimeException;

/**
 * Wrapper Google Drive API v3 dengan Service Account.
 */
class GoogleDriveService
{
    public const DEFAULT_FOLDER_ID = '17NBb15vPa8pAEfPeEabkC3nB6B2euTjM';

    private string $serviceAccountPath;
    private ?GoogleClient $client = null;
    private ?Drive $drive = null;

    public function __construct(?string $serviceAccountPath = null)
    {
        $path = $serviceAccountPath ?: (CONFIG . 'google-service-account.json');
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException(
                'File kredensial Google Service Account tidak ditemukan: ' . basename($path) .
                '. Letakkan file JSON Service Account di config/google-service-account.json.'
            );
        }
        $this->serviceAccountPath = $path;
    }

    public static function credentialPath(): string
    {
        return CONFIG . 'google-service-account.json';
    }

    /**
     * Info ringkas status kredensial untuk ditampilkan di dashboard admin.
     *
     * @return array{exists: bool, email: string, valid_json: bool}
     */
    public static function status(): array
    {
        $path = self::credentialPath();
        if (!is_file($path) || !is_readable($path)) {
            return ['exists' => false, 'email' => '', 'valid_json' => false];
        }
        $raw = (string)file_get_contents($path);
        $json = json_decode($raw, true);

        return [
            'exists' => true,
            'email' => is_array($json) ? (string)($json['client_email'] ?? '') : '',
            'valid_json' => is_array($json) && !empty($json['client_email']) && !empty($json['private_key']),
        ];
    }

    private function client(): GoogleClient
    {
        if ($this->client === null) {
            $client = new GoogleClient();
            $client->setAuthConfig($this->serviceAccountPath);
            $client->addScope(Drive::DRIVE);
            $this->client = $client;
        }

        return $this->client;
    }

    private function drive(): Drive
    {
        if ($this->drive === null) {
            $this->drive = new Drive($this->client());
        }

        return $this->drive;
    }

    /**
     * Unduh file Google Drive ke path lokal secara streaming.
     *
     * @param callable(int,int):void|null $onProgress bytesDone, bytesTotal (0 jika tidak diketahui)
     */
    public function downloadFile(string $fileId, string $destPath, ?callable $onProgress = null): void
    {
        $response = $this->drive()->files->get($fileId, [
            'alt' => 'media',
            'supportsAllDrives' => true,
        ]);
        $body = $response->getBody();
        $total = (int)($response->getHeaderLine('Content-Length') ?: 0);
        $out = @fopen($destPath, 'wb');
        if ($out === false) {
            throw new RuntimeException('Tidak dapat menulis file sementara: ' . $destPath);
        }
        $done = 0;
        try {
            while (!$body->eof()) {
                $chunk = $body->read(1048576);
                if ($chunk === '') {
                    break;
                }
                fwrite($out, $chunk);
                $done += strlen($chunk);
                if ($onProgress !== null) {
                    $onProgress($done, $total);
                }
            }
        } finally {
            fclose($out);
        }

        if ($done === 0) {
            throw new RuntimeException('File Google Drive kosong atau tidak dapat diunduh (ID: ' . $fileId . ').');
        }
    }

    /**
     * Upload file lokal ke folder Drive tujuan secara resumable (chunk 4 MB),
     * lalu set izin anyone/reader.
     *
     * @return array{id: string, url: string}
     */
    public function uploadFile(string $localPath, string $name, string $folderId = ''): array
    {
        $size = filesize($localPath);
        if ($size === false || $size <= 0) {
            throw new RuntimeException('File hasil kompresi tidak ditemukan atau kosong: ' . $localPath);
        }
        $folderId = trim($folderId) !== '' ? trim($folderId) : self::DEFAULT_FOLDER_ID;

        $client = $this->client();
        $drive = $this->drive();
        $file = new DriveFile();
        $file->setName($name);
        $file->setParents([$folderId]);

        $handle = @fopen($localPath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Gagal membaca file hasil kompresi.');
        }

        $chunkSize = 4 * 1024 * 1024;
        $status = false;
        $client->setDefer(true);
        try {
            $request = $drive->files->create($file, [
                'fields' => 'id,name,webViewLink',
                'supportsAllDrives' => true,
            ]);
            $media = new MediaFileUpload($client, $request, 'video/mp4', null, true, $chunkSize);
            $media->setFileSize($size);
            while (!$status && !feof($handle)) {
                $chunk = fread($handle, $chunkSize);
                if ($chunk === false) {
                    throw new RuntimeException('Gagal membaca chunk file hasil kompresi.');
                }
                if ($chunk === '') {
                    break;
                }
                $status = $media->nextChunk($chunk);
            }
        } finally {
            fclose($handle);
            $client->setDefer(false);
        }

        if (!$status instanceof DriveFile) {
            throw new RuntimeException('Upload resumable ke Google Drive tidak selesai.');
        }
        $fileId = (string)$status->getId();
        if ($fileId === '') {
            throw new RuntimeException('Upload ke Google Drive tidak mengembalikan file ID.');
        }

        $permission = new Permission([
            'type' => 'anyone',
            'role' => 'reader',
        ]);
        $this->drive()->permissions->create($fileId, $permission, ['supportsAllDrives' => true]);

        $url = (string)$status->getWebViewLink();
        if ($url === '') {
            $url = 'https://drive.google.com/file/d/' . $fileId . '/view?usp=sharing';
        }

        return ['id' => $fileId, 'url' => $url];
    }
}
