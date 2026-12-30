<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\GoogleDriveService;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;

/**
 * Otorisasi OAuth2 Google Drive:
 * bin/cake.php google:authorize [--url] [--code=...]
 */
class GoogleAuthorizeCommand extends Command
{
    public static function getDescription(): string
    {
        return 'Otorisasi OAuth2 akun Google untuk upload/download Google Drive (menyimpan refresh token).';
    }

    public static function defaultName(): string
    {
        return 'google:authorize';
    }

    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        $parser->addOption('url', [
            'help' => 'Tampilkan URL otorisasi saja tanpa menukar kode',
            'boolean' => true,
        ]);
        $parser->addOption('code', [
            'help' => 'Kode otorisasi atau URL redirect lengkap dari Google',
            'default' => null,
        ]);

        return $parser;
    }

    public function execute(Arguments $args, ConsoleIo $io): ?int
    {
        try {
            if (!GoogleDriveService::oauthClientConfigured()) {
                $io->err('File config/google-oauth-client.json tidak ditemukan.');
                $io->err('Unduh OAuth Client ID (Desktop app) dari Google Cloud Console lalu simpan sebagai config/google-oauth-client.json.');

                return static::CODE_ERROR;
            }

            $url = GoogleDriveService::buildOAuthUrl();
            if ($args->getOption('url')) {
                $io->out($url);

                return static::CODE_SUCCESS;
            }

            $io->out('Buka URL berikut di browser, login sebagai pemilik folder Google Drive, lalu izinkan akses:');
            $io->out($url);
            $io->out('Setelah redirect ke http://localhost/?code=..., salin URL lengkap atau kode tersebut.');

            $code = trim((string)($args->getOption('code') ?? ''));
            if ($code === '') {
                $code = trim((string)$io->ask('Tempel kode otorisasi atau URL redirect lengkap:'));
            }
            if ($code === '') {
                $io->err('Kode otorisasi kosong.');

                return static::CODE_ERROR;
            }

            if (preg_match('/[?&]code=([^&]+)/', $code, $matches)) {
                $code = urldecode($matches[1]);
            }

            $token = GoogleDriveService::exchangeOAuthCode($code);
            $email = (string)($token['email'] ?? '-');
            $io->out('<success>OAuth berhasil disimpan ke config/google-oauth-token.json.</success>');
            $io->out('Akun Google: ' . $email);

            return static::CODE_SUCCESS;
        } catch (\Throwable $e) {
            $io->err('Gagal otorisasi OAuth: ' . $e->getMessage());

            return static::CODE_ERROR;
        }
    }
}
