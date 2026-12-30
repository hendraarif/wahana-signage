<?php

use function Cake\Core\env;

/*
 * Contoh konfigurasi lokal.
 * Salin file ini menjadi config/app_local.php lalu sesuaikan nilainya.
 * config/app_local.php TIDAK boleh di-commit (sudah ada di .gitignore).
 *
 * Nilai sensitif dapat diisi langsung di sini atau lewat environment
 * variable (lihat config/.env.example).
 */
return [
    'debug' => filter_var(env('DEBUG', false), FILTER_VALIDATE_BOOLEAN),

    /*
     * Security and encryption configuration
     * Ganti SECURITY_SALT dengan string acak 64+ karakter di produksi.
     */
    'Security' => [
        'salt' => env('SECURITY_SALT', '__GANTI_DENGAN_RANDOM_SALT__'),
    ],

    /*
     * URL dasar aplikasi.
     * Bila diakses lewat domain produksi -> pakai APP_FULL_BASE_URL.
     * Bila diakses lewat IP/host LAN (mis. saat uji coba) -> false (auto-detect
     * dari request) agar redirect tetap berfungsi.
     * Sesuaikan regex domain di bawah dengan domain Anda.
     */
    'App' => [
        'timezone' => env('APP_DEFAULT_TIMEZONE', 'Asia/Jakarta'),
        'fullBaseUrl' => (isset($_SERVER['HTTP_HOST']) && !preg_match('/^signage\.example\.com(:\d+)?$/i', (string)$_SERVER['HTTP_HOST']))
            ? false
            : env('APP_FULL_BASE_URL', 'https://signage.example.com'),
    ],

    'Datasources' => [
        'default' => [
            'host' => env('DB_HOST', 'localhost'),
            //'port' => '3306',
            'username' => env('DB_USER', 'signage_user'),
            'password' => env('DB_PASS', '__GANTI_PASSWORD_DB__'),
            'database' => env('DB_NAME', 'signage_db'),
            'url' => env('DATABASE_URL', null),
        ],

        'test' => [
            'host' => 'localhost',
            'username' => 'signage_user',
            'password' => '__GANTI_PASSWORD_DB__',
            'database' => 'test_signage_db',
            'url' => env('DATABASE_TEST_URL', 'sqlite://127.0.0.1/tmp/tests.sqlite'),
        ],
    ],

    'EmailTransport' => [
        'default' => [
            'host' => 'localhost',
            'port' => 25,
            'username' => null,
            'password' => null,
            'client' => null,
            'url' => env('EMAIL_TRANSPORT_DEFAULT_URL', null),
        ],
    ],
];
