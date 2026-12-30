<?php
declare(strict_types=1);

namespace App\Service;

use Google\Client as GoogleClient;
use Google\Http\MediaFileUpload;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Drive\Permission;
use RuntimeException;
use Throwable;

/**
 * Wrapper Google Drive API v3.
 * Mendukung OAuth2 akun Google (kuota user, termasuk My Drive) dan Service Account (Shared Drive).
 */
class GoogleDriveService
{
    public const DEFAULT_FOLDER_ID = '17NBb15vPa8pAEfPeEabkC3nB6B2euTjM';
    public const OAUTH_REDIRECT_URI = 'http://localhost';

    private string $serviceAccountPath;
    private ?GoogleClient $client = null;
    private ?Drive $drive = null;

    public function __construct(?string $serviceAccountPath = null)
    {
        $this->serviceAccountPath = $serviceAccountPath ?: self::credentialPath();
        $mode = self::authMode();
        if ($mode === 'oauth_pending') {
            throw new RuntimeException(
                'Otorisasi OAuth Google Drive belum selesai. Jalankan: php bin/cake.php google:authorize'
            );
        }
        if ($mode === 'none') {
            throw new RuntimeException(
                'Kredensial Google Drive tidak ditemukan. Letakkan config/google-oauth-client.json lalu jalankan ' .
                'php bin/cake.php google:authorize, atau letakkan Service Account di config/google-service-account.json.'
            );
        }
    }

    public static function credentialPath(): string
    {
        return CONFIG . 'google-service-account.json';
    }

    public static function oauthClientPath(): string
    {
        return CONFIG . 'google-oauth-client.json';
    }

    public static function oauthTokenPath(): string
    {
        return CONFIG . 'google-oauth-token.json';
    }

    public static function oauthClientConfigured(): bool
    {
        return is_file(self::oauthClientPath()) && is_readable(self::oauthClientPath());
    }

    /**
     * @return array<string,mixed>|null
     */
    private static function readOAuthToken(): ?array
    {
        $path = self::oauthTokenPath();
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }
        $data = json_decode((string)file_get_contents($path), true);

        return is_array($data) ? $data : null;
    }

    /**
     * Mode autentikasi aktif: oauth, oauth_pending, service_account, atau none.
     */
    public static function authMode(): string
    {
        if (self::oauthClientConfigured()) {
            $token = self::readOAuthToken();
            if (is_array($token) && !empty($token['refresh_token']) && !empty($token['access_token'])) {
                return 'oauth';
            }

            return 'oauth_pending';
        }
        if (is_file(self::credentialPath()) && is_readable(self::credentialPath())) {
            return 'service_account';
        }

        return 'none';
    }

    /**
     * Info ringkas status kredensial untuk ditampilkan di dashboard admin.
     *
     * @return array<string,mixed>
     */
    public static function status(): array
    {
        $mode = self::authMode();
        $token = self::readOAuthToken();
        $oauthClientExists = self::oauthClientConfigured();
        $oauthTokenExists = is_array($token) && !empty($token['refresh_token']);

        $oauthClientValid = false;
        if ($oauthClientExists) {
            $clientJson = json_decode((string)file_get_contents(self::oauthClientPath()), true);
            $inner = is_array($clientJson) ? ($clientJson['installed'] ?? $clientJson['web'] ?? $clientJson) : null;
            $oauthClientValid = is_array($inner) && !empty($inner['client_id']) && !empty($inner['client_secret']);
        }

        $saExists = is_file(self::credentialPath()) && is_readable(self::credentialPath());
        $saEmail = '';
        $saValid = false;
        if ($saExists) {
            $saJson = json_decode((string)file_get_contents(self::credentialPath()), true);
            $saEmail = is_array($saJson) ? (string)($saJson['client_email'] ?? '') : '';
            $saValid = is_array($saJson) && !empty($saJson['client_email']) && !empty($saJson['private_key']);
        }

        $email = '';
        if ($mode === 'oauth') {
            $email = (string)($token['email'] ?? '');
        } elseif ($mode === 'service_account') {
            $email = $saEmail;
        }

        return [
            'mode' => $mode,
            'exists' => in_array($mode, ['oauth', 'service_account'], true),
            'valid_json' => match ($mode) {
                'oauth' => true,
                'oauth_pending' => $oauthClientValid,
                'service_account' => $saValid,
                default => false,
            },
            'email' => $email,
            'oauth_client_exists' => $oauthClientExists,
            'oauth_client_valid' => $oauthClientValid,
            'oauth_token_exists' => $oauthTokenExists,
            'service_account_exists' => $saExists,
            'service_account_valid' => $saValid,
            'service_account_email' => $saEmail,
        ];
    }

    private static function newOAuthClient(?string $redirectUri = null): GoogleClient
    {
        if (!self::oauthClientConfigured()) {
            throw new RuntimeException(
                'File config/google-oauth-client.json tidak ditemukan. Unduh OAuth Client ID (Desktop app) dari Google Cloud Console.'
            );
        }
        $client = new GoogleClient();
        $client->setAuthConfig(self::oauthClientPath());
        $client->setScopes([Drive::DRIVE]);
        $client->setAccessType('offline');
        $client->setIncludeGrantedScopes(true);
        if ($redirectUri !== null) {
            $client->setRedirectUri($redirectUri);
        }

        return $client;
    }

    public static function buildOAuthUrl(string $redirectUri = self::OAUTH_REDIRECT_URI): string
    {
        $client = self::newOAuthClient($redirectUri);
        $client->setPrompt('consent');

        return $client->createAuthUrl();
    }

    /**
     * Tukar authorization code menjadi token, simpan ke config/google-oauth-token.json.
     *
     * @return array<string,mixed>
     */
    public static function exchangeOAuthCode(string $code, string $redirectUri = self::OAUTH_REDIRECT_URI): array
    {
        $client = self::newOAuthClient($redirectUri);
        $token = $client->fetchAccessTokenWithAuthCode($code);
        if (!is_array($token) || isset($token['error']) || empty($token['access_token'])) {
            $error = is_array($token)
                ? (string)($token['error_description'] ?? $token['error'] ?? 'unknown error')
                : 'respons token kosong';
            throw new RuntimeException('Gagal menukar kode OAuth: ' . $error);
        }
        if (empty($token['refresh_token'])) {
            throw new RuntimeException(
                'Token OAuth tidak berisi refresh_token. Cabut akses aplikasi di Google Account lalu ulangi otorisasi.'
            );
        }

        $client->setAccessToken($token);
        try {
            $drive = new Drive($client);
            $about = $drive->about->get(['fields' => 'user(emailAddress,displayName)']);
            $user = $about->getUser();
            if ($user !== null && $user->getEmailAddress()) {
                $token['email'] = (string)$user->getEmailAddress();
            }
        } catch (Throwable $e) {
            // email hanya info tambahan
        }

        $json = json_encode($token, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false || @file_put_contents(self::oauthTokenPath(), $json) === false) {
            throw new RuntimeException('Gagal menyimpan token OAuth ke ' . self::oauthTokenPath());
        }
        @chmod(self::oauthTokenPath(), 0600);

        return $token;
    }

    private function client(): GoogleClient
    {
        if ($this->client === null) {
            $client = new GoogleClient();
            if (self::authMode() === 'oauth') {
                $client->setAuthConfig(self::oauthClientPath());
                $client->setScopes([Drive::DRIVE]);
                $client->setAccessType('offline');
                $token = self::readOAuthToken();
                if ($token === null) {
                    throw new RuntimeException('Token OAuth Google Drive tidak dapat dibaca.');
                }
                $client->setAccessToken($token);
            } else {
                $client->setAuthConfig($this->serviceAccountPath);
                $client->addScope(Drive::DRIVE);
            }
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
