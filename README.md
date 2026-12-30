# Wahana Signage — Digital Signage Dealer (CakePHP 5 + PWA + Android TV)

Sistem digital signage untuk jaringan dealer motor: server controller berbasis CakePHP 5, dashboard admin web, REST API player, player web/PWA yang kompatibel TV lama, dan wrapper Android TV/Google TV (Capacitor).

- **Server Controller**: PHP 8.2+ & CakePHP 5.4
- **Admin Dashboard**: monitoring live dealer, manajemen playlist Google Drive, proses & upload video otomatis (download → kompres FFmpeg → upload Google Drive → playlist), konfigurasi perangkat (orientasi layar, OS, token), pengaturan API key & folder upload.
- **REST API**: `/api/login`, `/api/sync`, `/api/heartbeat`, `/api/stream/{id}` (proxy video Google Drive, mendukung Range).
- **Client 1 — Web/PWA** (`clients/web-vidaa/`, dilayani di `/player`): ES5-safe, cocok untuk Hisense VIDAA dan browser TV lama.
- **Client 2 — Android TV/Google TV** (`clients/android-tv/`): wrapper Capacitor 7 (autostart saat boot, keep-awake, simpan video ke storage internal).

> **Data sensitif tidak disertakan di repositori ini.** File `config/app_local.php`, `config/.env`, `config/seed/dealers.csv`, `config/google-service-account.json`, `config/google-oauth-client.json`, `config/google-oauth-token.json`, dan keystore Android sudah di-ignore (lihat `.gitignore`). Ganti semua kredensial placeholder sebelum digunakan di produksi.

---

## 1. Struktur Proyek

```
.
├── config/
│   ├── app_local.example.php      # template konfigurasi lokal (salin → app_local.php)
│   ├── .env.example               # template environment (salin → config/.env)
│   ├── routes.php                 # route admin, api, /player, /clients/web-vidaa
│   ├── Migrations/                # skema: dealers, playlists, settings, users, video_jobs
│   ├── Seeds/                     # AdminUserSeed, DealersSeed, SettingsSeed
│   └── seed/dealers.example.csv   # contoh format data dealer (tanpa data asli)
├── src/
│   ├── Application.php            # middleware, CSRF dikecualikan untuk /api/*
│   ├── Command/ProcessVideoCommand.php  # CLI background: video:process <job_id>
│   ├── Controller/ApiController.php
│   ├── Controller/Admin/{Auth,Dashboard,Dealers,Playlists,Settings}Controller.php
│   ├── Controller/PagesController.php
│   ├── Model/{Entity,Table}/      # Dealer, Playlist, Setting, User, VideoJob
│   └── Service/
│       ├── DealerStatus.php       # online jika heartbeat < 2 menit
│       ├── GoogleDriveService.php # Drive API v3 Service Account (download/upload/share)
│       └── VideoProcessor.php     # pipeline job video (download → FFmpeg → upload → playlist)
├── templates/                     # layout & halaman admin
├── webroot/
│   └── player/                    # hasil scripts/sync_player.sh (jangan edit langsung)
├── clients/
│   ├── web-vidaa/                 # sumber PWA (index.html, css, js, manifest, sw, icons)
│   └── android-tv/                # proyek Capacitor (www, android/, android-patch/, icon-patch/)
├── scripts/
│   ├── start_server.sh            # jalankan/restart PHP built-in server (termasuk batas upload)
│   ├── sync_player.sh             # salin web-vidaa → webroot/player + android-tv/www
│   ├── make_icons.py / make_android_icons.py
│   └── smoke_test.sh              # uji end-to-end backend + API
└── deploy/nginx-promosi-dev.conf  # contoh vhost nginx
```

---

## 2. Prasyarat

- PHP **8.2+** (diuji di PHP 8.5) dengan ekstensi `intl`, `mbstring`, `pdo_mysql`, `curl`, `openssl`, `json`
- MySQL **8.x** / MariaDB
- Composer 2
- **FFmpeg** (dengan encoder `libx264` dan `aac`) untuk fitur proses video:
  ```bash
  sudo apt install -y ffmpeg
  ffmpeg -hide_banner -encoders | grep -E 'libx264|aac'
  ```
- `exec()` PHP tidak boleh di-disable (dipakai menjalankan job video di background)
- Node.js 20+ (opsional, untuk build Android)
- Android SDK + JDK 17 (opsional, untuk kompilasi APK)

---

## 3. Instalasi

```bash
git clone https://github.com/hendraarif/wahana-signage.git
cd wahana-signage

composer install
```

### 3.1 Database

Buat database dan user khusus (contoh):

```sql
CREATE DATABASE signage_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'signage_user'@'localhost' IDENTIFIED BY 'GANTI_PASSWORD_DB';
GRANT ALL PRIVILEGES ON signage_db.* TO 'signage_user'@'localhost';
FLUSH PRIVILEGES;
```

### 3.2 Konfigurasi

```bash
cp config/app_local.example.php config/app_local.php
cp config/.env.example config/.env
```

Edit `config/.env`:

```bash
export DEBUG="false"
export APP_FULL_BASE_URL="https://signage.example.com"   # ganti dengan domain Anda
export SECURITY_SALT="..."                                # php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
export DB_HOST="localhost"
export DB_USER="signage_user"
export DB_PASS="GANTI_PASSWORD_DB"
export DB_NAME="signage_db"
export SIGNAGE_ADMIN_USER="admin"
export SIGNAGE_ADMIN_PASSWORD="GANTI_PASSWORD_ADMIN"
```

Sesuaikan juga regex domain di `config/app_local.php` (`App.fullBaseUrl`) agar redirect memakai domain Anda saat diakses lewat domain, dan otomatis mendeteksi host saat diakses lewat IP/LAN.

> `config/app_local.php` dan `config/.env` **tidak boleh di-commit** (sudah di `.gitignore`).
> Di produksi sebaiknya set variabel environment lewat PHP-FPM/config server, bukan file `.env`.

### 3.2.1 Kredensial Google Drive (fitur Proses & Upload Video)

Fitur `/admin/playlists/process` menggunakan Google Drive API v3. Ada dua opsi autentikasi:

**Opsi A — OAuth2 akun Google (disarankan untuk My Drive / Gmail / Google One):**
1. Di Google Cloud Console: aktifkan **Google Drive API**, buka **OAuth consent screen** (External, tambahkan akun Anda sebagai test user, scope `.../auth/drive`), lalu buat **OAuth Client ID** tipe **Desktop app** dan unduh JSON-nya.
2. Simpan JSON client di server sebagai `config/google-oauth-client.json` (sudah masuk `.gitignore` — jangan di-commit).
3. Jalankan `php bin/cake.php google:authorize`, buka URL yang tampil di browser, login sebagai pemilik folder, lalu tempel kode/URL redirect. Refresh token disimpan di `config/google-oauth-token.json` (juga sudah di-ignore).
4. Folder tujuan cukup folder My Drive milik akun tersebut; ID folder disimpan di menu **Pengaturan** (`gdrive_upload_folder_id`). File hasil upload otomatis di-set *Anyone with the link*.

**Opsi B — Service Account (hanya untuk Shared Drive Google Workspace):**
1. Di Google Cloud Console: aktifkan **Google Drive API**, buat **Service Account**, lalu buat key **JSON**. Simpan sebagai `config/google-service-account.json` (di-ignore).
2. Buat **Shared Drive** di Google Workspace, tambahkan `client_email` Service Account sebagai anggota (**Content manager** atau **Manager**), lalu buat folder tujuan di Shared Drive tersebut. Service Account **tidak memiliki kuota penyimpanan My Drive**, jadi folder tujuan wajib berada di Shared Drive (upload memakai `supportsAllDrives=true`).
3. Salin ID folder Shared Drive tersebut, lalu simpan di menu **Pengaturan** (`/admin/settings`) sebagai `gdrive_upload_folder_id`.
4. Pastikan kebijakan sharing Shared Drive mengizinkan **Anyone with the link** (Viewer) agar file hasil upload dapat diputar player.

Halaman `/admin/playlists/process` dan `/admin/settings` menampilkan metode kredensial aktif & ketersediaan FFmpeg.

Batas upload video lokal di PHP (sesuaikan di `php.ini` / PHP-FPM pool; script `scripts/start_server.sh` sudah memakai flag `-d`):
`upload_max_filesize=1024M`, `post_max_size=1024M`, `max_input_time=600`, `max_execution_time=0`.
Untuk nginx, `client_max_body_size 1024m` (sudah ada di contoh `deploy/nginx-promosi-dev.conf`).

### 3.3 Data Dealer

Salin template CSV lalu isi data dealer Anda (atau pakai `config/seed/dealers.csv` milik Anda sendiri):

```bash
cp config/seed/dealers.example.csv config/seed/dealers.csv
```

Format kolom:

```
no_urut,nama_wilayah,nama_dealer,kode_dealer_ahm,kode_dealer_wms,jenis,kategori_jaringan,tipe_tv,os_type
```

- `kode_dealer_ahm` harus unik.
- `os_type`: `vidaa_web` | `android_tv` | `legacy_tv`.
- Seeder idempoten (berdasarkan `kode_dealer_ahm`), aman dijalankan ulang.
- Jika `config/seed/dealers.csv` tidak ada, seeder otomatis memakai `dealers.example.csv` (data contoh).

### 3.4 Migrasi & Seed

```bash
php bin/cake.php migrations migrate
php bin/cake.php seeds run AdminUserSeed,DealersSeed,SettingsSeed
```

Untuk instalasi yang sudah pernah menjalankan seed (mis. menambah default `gdrive_upload_folder_id`):

```bash
php bin/cake.php migrations migrate
php bin/cake.php seeds run SettingsSeed --force
```

### 3.5 Sinkronkan Player & Jalankan Server (development)

```bash
bash scripts/sync_player.sh
PORT=8790 bash scripts/start_server.sh
```

Atau manual:

```bash
cd /path/to/wahana-signage
PHP_CLI_SERVER_WORKERS=4 php -S 0.0.0.0:8790 -t webroot webroot/index.php
```

Uji end-to-end:

```bash
BASE=http://127.0.0.1:8790 ADMIN_PASS='GANTI_PASSWORD_ADMIN' TEST_KODE=10001 TEST_DEALER_NAME='Dealer Contoh Satu' bash scripts/smoke_test.sh
```

---

## 4. Akun Admin & URL

| Fungsi | URL |
|---|---|
| Admin Dashboard | `{baseUrl}/admin` |
| Player PWA | `{baseUrl}/player` |
| Auto-login dealer | `{baseUrl}/player?token={api_token_dealer}` |
| Alias client web | `{baseUrl}/clients/web-vidaa` → redirect `/player` |

- Username admin default: `admin` (bisa diubah lewat `SIGNAGE_ADMIN_USER`).
- Password admin awal: nilai `SIGNAGE_ADMIN_PASSWORD` saat seeder dijalankan (fallback `ChangeMe#2026` bila env tidak diset). **Segera ganti password setelah login pertama.**
- Setiap dealer mendapat `api_token` permanen yang bisa di-regenerate dari halaman **Perangkat Dealer**.

---

## 5. Fitur Admin Dashboard

- **Live Monitoring** (`/admin`): status dealer Online/Playing bila `last_heartbeat` < 2 menit, Offline bila lebih; video aktif, waktu aktif terakhir; polling `/admin/dashboard/status` tiap 10 detik; filter cari & status; tombol **Copy Auto-Login URL** (`{baseUrl}/player?token={api_token}`).
- **Playlist Google Drive** (`/admin/playlists`): paste link sharing → backend mengekstrak `gdrive_file_id` (regex `file/d/ID`, `?id=ID`, `/d/ID`, atau ID polos); direct stream URL `https://www.googleapis.com/drive/v3/files/{ID}?alt=media&key={API_KEY}`; fallback `https://drive.google.com/uc?export=download&id={ID}` bila API key kosong. Target: semua dealer / wilayah / kategori / dealer tertentu (kombinasi AND). Urutan kecil tayang lebih dulu.
- **Proses & Upload Video ke Google Drive** (`/admin/playlists/process`):
  - Form input: Judul Video, Sumber Video (link Google Drive mentah **atau** upload file lokal), Target Wilayah/Kategori/Dealer, dan Urutan.
  - Proses berat dijalankan **background** via CakePHP Console Command `bin/cake.php video:process <job_id>` (`exec('... > /dev/null 2>&1 &')`, log di `logs/video_jobs.log`) dan status disimpan di tabel `video_jobs` (`queued`, `downloading`, `compressing`, `uploading`, `done`, `failed` + progress & pesan) sehingga tidak terkena timeout HTTP/Nginx.
  - Alur job: unduh sumber ke `tmp/videos/` → kompres FFmpeg (`-vcodec libx264 -crf 24 -preset veryfast -vf "scale='min(1920,iw)':-2" -movflags +faststart -acodec aac -b:a 128k`) → upload `output.mp4` ke folder Drive tujuan (OAuth2 akun Google atau Service Account untuk Shared Drive) secara **resumable** (chunk 4 MB, aman untuk file besar) → set permission `anyone` / `reader` → otomatis insert ke tabel `playlists` (dengan target admin) → hapus file mentah & hasil kompresi di `tmp/videos/`.
  - Tabel riwayat & status proses auto-refresh tiap 3 detik via `GET /admin/playlists/jobs` hingga semua job selesai (`done`/`failed`).
- **Perangkat Dealer** (`/admin/dealers`, `/admin/dealers/edit/{id}`): cari & filter wilayah; ubah nama wilayah, kategori, tipe TV, `os_type` (`vidaa_web`/`android_tv`/`legacy_tv`), `orientasi_layar` (`0`/`90`/`270`), regenerate `api_token`.
- **Pengaturan** (`/admin/settings`): `gdrive_api_key`, `gdrive_upload_folder_id` (ID folder Drive tujuan upload), dan status kredensial Google Drive (OAuth2 akun Google / Service Account + email). Disarankan API key diisi untuk file > 100 MB. File Drive harus di-share *Anyone with the link*.

---

## 6. REST API Player

CSRF dikecualikan untuk `/api/*`; CORS `Access-Control-Allow-Origin: *` aktif. Token dikirim via header `X-Api-Token`, `Authorization: Bearer <token>`, query `?token=`, atau body.

| Method | Path | Auth | Keterangan |
|---|---|---|---|
| POST | `/api/login` | – | Body `{"kode_dealer_ahm":"10001"}` atau `{"token":"..."}`. Response: `api_token`, `dealer{...}`, `orientasi_layar`, `os_type`, `playlist_version`, `playlists[]` |
| GET | `/api/sync` | token | Cek perubahan playlist & orientasi. Response sama seperti login tanpa `api_token` |
| POST | `/api/heartbeat` | token | Body `{"status":"playing\|offline\|error","current_video":"Judul"}` tiap 45 dtk. Response: `success`, `server_time`, `playlist_version`, `orientasi_layar` |
| GET | `/api/stream/{playlist_id}?token=...` | token | Proxy video Google Drive (Range, Content-Length, Cache-Control no-store) agar player tidak terkena CORS/redirect Drive |

Item playlist pada response memuat: `id`, `judul`, `gdrive_file_id`, `stream_url`, `download_url`, `fallback_url`, `proxy_url`, `urutan`, `modified`.
`playlist_version` = sha1 dari daftar `id:fileId:modified` + orientasi + os_type → berubah otomatis saat admin mengubah playlist/orientasi.

Contoh:

```bash
curl -X POST http://127.0.0.1:8790/api/login -H 'Content-Type: application/json' -d '{"kode_dealer_ahm":"10001"}'
curl http://127.0.0.1:8790/api/sync -H 'X-Api-Token: <token>'
curl -X POST http://127.0.0.1:8790/api/heartbeat -H 'X-Api-Token: <token>' -H 'Content-Type: application/json' -d '{"status":"playing","current_video":"Promo Desember"}'
```

---

## 7. Client 1 — Web Player / PWA (`/player`)

Sumber di `clients/web-vidaa/` (ES5-safe, tanpa build tool):

- **Token permanen**: disimpan di `localStorage` + cookie 10 tahun (`max-age=315360000`) + IndexedDB (`signage_kv`). Mendukung `?token=...` untuk auto-login (token dihapus dari URL). Bila token direset admin (401), player kembali ke form kode dealer.
- **Orientasi layar**: `orientasi_layar` 90/270 → CSS transform full-viewport (`#stage.rot-90` / `.rot-270`).
- **Heartbeat** tiap 45 detik, **sync** tiap 5 menit; perubahan `playlist_version` dari heartbeat memicu sync langsung.
- **Instant Streaming First**: begitu playlist diterima, `<video preload="auto">` langsung diarahkan ke `stream_url` (Google Drive API v3 direct) → `proxy_url` → `fallback_url` dan langsung `play()` untuk progressive streaming, tanpa layar tunggu unduhan 100%. Cache lokal (bila video sudah pernah tersimpan) tetap dipakai lebih dulu.
- **Cache video aman memori**: pada browser TV/web non-native, unduhan blob XHR ke Cache API/IndexedDB dilewati (streaming langsung) dan blob di atas 100 MB ditolak (`maxBlobBytes`) agar RAM TV tidak penuh. Kuota tetap dicek dengan `navigator.storage.estimate()`.
- **Background download native (Capacitor)**: video diunduh ke `Filesystem` di latar belakang tanpa memblokir tayangan streaming; setelah unduhan item aktif selesai 100%, playback dialihkan ke file lokal.
- **Update playlist instan**: playlist baru langsung diputar (streaming) saat sync; pembersihan cache/file lama berjalan otomatis.
- Dua elemen `<video>` (A/B) untuk pergantian tanpa kedip; autoplay bersuara dicoba dulu, fallback mute.
- Fallback offline: payload playlist terakhir disimpan lokal dan diputar bila server tak terjangkau.
- `manifest.json` (`display: fullscreen`) + `sw.js` cache app shell agar bisa di-pin / Add to Home Screen di TV.

### Pemasangan di Hisense VIDAA

1. Hubungkan TV ke internet.
2. Buka aplikasi **Browser** di TV.
3. Buka URL auto-login dealer dari tombol **Copy Auto-Login URL** di dashboard admin, contoh `https://signage.example.com/player?token=...`.
4. Layar langsung aktif dan memutar playlist tanpa form login.
5. Opsional: *Add to Home Screen / Pin to Home* agar bisa dibuka dari home TV.
6. Reset perangkat: admin klik **Regenerate Token**, lalu masukkan ulang kode dealer di TV.

> Browser TV lama tidak selalu memiliki Cache API (hanya tersedia di HTTPS/localhost). Pada HTTP biasa player otomatis memakai IndexedDB.

---

## 8. Client 2 — Android TV / Google TV (Capacitor)

Proyek di `clients/android-tv/` (Capacitor 7, `appId com.wahanaartha.signage`). Panduan build APK lengkap ada di [`clients/android-tv/README.md`](clients/android-tv/README.md).

Ringkasan:
- `www/` = salinan player (`scripts/sync_player.sh`) dengan `js/config.js` berisi `serverUrl` absolut server.
- Plugin: `@capacitor/filesystem` (unduh/simpan MP4 ke storage internal `DATA/videos`, diputar via `Capacitor.convertFileSrc`) dan `@capacitor-community/keep-awake` (+ `FLAG_KEEP_SCREEN_ON` & immersive mode di `MainActivity`).
- Autostart: `BootReceiver` (`BOOT_COMPLETED`/QuickBoot) + kategori `LEANBACK_LAUNCHER` + banner TV 320×180.
- Patch native di `clients/android-tv/android-patch/`, ikon di `clients/android-tv/icon-patch/`; folder `android/` sudah berisi hasil `cap add android` yang dipatch.
- Kompilasi `.apk` membutuhkan Android SDK + JDK 17.

---

## 9. Deploy Produksi (nginx + PHP-FPM)

1. Arahkan DNS domain Anda ke server (A record).
2. Salin `deploy/nginx-promosi-dev.conf` ke `/etc/nginx/sites-available/`, sesuaikan `server_name`, `root`, dan path sertifikat SSL.
3. Aktifkan: `sudo ln -s /etc/nginx/sites-available/<file> /etc/nginx/sites-enabled/ && sudo nginx -t && sudo systemctl reload nginx`.
4. Pastikan PHP-FPM berjalan dan socket di vhost sesuai versi PHP.
5. Set `APP_FULL_BASE_URL` = domain Anda dan `SECURITY_SALT` acak di environment/fpm pool; `DEBUG=false`.
6. Buka port 443 di firewall.

---

## 10. Sinkronisasi Perubahan Player

Setiap mengubah file di `clients/web-vidaa/`:

```bash
bash scripts/sync_player.sh                                                  # default domain
SIGNAGE_SERVER_URL=https://domain-anda.example bash scripts/sync_player.sh   # domain lain
```

Untuk Android: `cd clients/android-tv && npx cap sync android`.

---

## 11. Keamanan & Checklist Sebelum Produksi

- [ ] `config/app_local.php`, `config/.env`, `config/seed/dealers.csv`, `config/google-service-account.json`, `config/google-oauth-client.json`, `config/google-oauth-token.json`, `*.keystore` tidak pernah di-commit (sudah di `.gitignore`).
- [ ] Kredensial Google (Service Account / OAuth client / token) disimpan hanya di server (`config/`) dengan izin file ketat (mis. `chmod 600`), tidak dibagikan lewat chat/commit.
- [ ] `SECURITY_SALT` diisi string acak unik, `DEBUG=false`.
- [ ] Password DB dan password admin diganti dari nilai placeholder; password admin sebaiknya diubah lewat seed/env sebelum deploy.
- [ ] HTTPS aktif (wajib untuk Cache API & keamanan token); `allowMixedContent`/`usesCleartextTraffic` dimatikan bila hanya HTTPS.
- [ ] Google Drive API key diisi lewat dashboard admin (tidak disimpan di repo); file Drive di-share *Anyone with the link*.
- [ ] Endpoint `/api/stream/{id}` memvalidasi token dealer; batasi akses langsung ke DB/folder `config/`.
- [ ] Backup database & file `config/app_local.php`/`.env` di lokasi aman.

---

## 12. Catatan

- Endpoint API tidak membatasi jumlah device per token; token permanen sampai di-regenerate.
- Folder `webroot/player/` dan `clients/android-tv/www/` adalah hasil generate `scripts/sync_player.sh`; edit sumber di `clients/web-vidaa/`.
