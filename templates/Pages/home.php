<?php
/**
 * @var \App\View\AppView $this
 */
$this->assign('title', 'Digital Signage Jaringan Dealer');
?>
<div class="hero">
  <span class="hero-kicker">Digital Signage · Jaringan Dealer Wahana</span>
  <h1>Wahana Signage</h1>
  <p class="lead">
    Platform digital signage untuk mengelola, mendistribusikan, dan menayangkan video promosi di perangkat TV
    seluruh jaringan dealer — dari satu dashboard terpusat.
  </p>
  <div class="hero-actions">
    <a class="btn btn-primary" href="/privacy-policy/">Kebijakan Privasi</a>
    <a class="btn btn-outline" href="/term_of_service/">Syarat &amp; Ketentuan</a>
  </div>
</div>

<h2 class="section-title">Apa itu Wahana Signage?</h2>
<p>
  Wahana Signage adalah layanan digital signage internal yang digunakan untuk mengirim materi promosi ke TV pada
  jaringan dealer. Administrator mengelola playlist video, memantau status setiap perangkat TV (online/offline dan
  video yang sedang diputar), serta memproses video promosi agar siap ditayangkan. Perangkat TV terdaftar mengunduh
  playlist dan menjalankan pemutaran secara otomatis, termasuk saat koneksi internet terganggu.
</p>

<h2 class="section-title">Fitur Utama</h2>
<div class="grid">
  <div class="feature">
    <h3>Manajemen Playlist</h3>
    <p>Tambah, ubah, dan atur urutan video promosi untuk ditayangkan di grup dealer tertentu.</p>
  </div>
  <div class="feature">
    <h3>Pemantauan Perangkat</h3>
    <p>Pantau status online/offline, heartbeat terakhir, dan video yang sedang diputar pada tiap TV dealer.</p>
  </div>
  <div class="feature">
    <h3>Pemrosesan Video Otomatis</h3>
    <p>Unduh video sumber, kompresi dengan FFmpeg, unggah ke Google Drive, lalu masukkan ke playlist secara otomatis.</p>
  </div>
  <div class="feature">
    <h3>Player Web &amp; Android TV</h3>
    <p>Player web/PWA dan aplikasi Android TV mendukung perangkat Hisense VIDAA, Android TV, dan browser modern.</p>
  </div>
  <div class="feature">
    <h3>Sinkronisasi Playlist</h3>
    <p>Perangkat mengambil playlist terbaru dari server dan tetap dapat memutar video saat jaringan terputus.</p>
  </div>
  <div class="feature">
    <h3>REST API Terpadu</h3>
    <p>API untuk autentikasi perangkat, sinkronisasi playlist, heartbeat, dan streaming video.</p>
  </div>
</div>

<h2 class="section-title">Cara Kerja Singkat</h2>
<ol>
  <li>Administrator masuk ke dashboard untuk mengelola video dan playlist.</li>
  <li>Video promosi dapat diproses (kompresi FFmpeg) dan diunggah ke Google Drive melalui integrasi yang aman.</li>
  <li>Playlist didistribusikan ke perangkat TV dealer yang terdaftar melalui API Layanan.</li>
  <li>Setiap TV memutar video sesuai playlist dan mengirimkan status heartbeat ke server.</li>
</ol>

<h2 class="section-title">Integrasi Google Drive &amp; Privasi</h2>
<p>
  Fitur pemrosesan video menggunakan Google Drive API v3 dengan otorisasi OAuth2 akun Google administrator.
  Akses Google Drive hanya digunakan untuk mengunduh video sumber yang dipilih, mengunggah video hasil kompresi ke
  folder tujuan, mengatur izin berbagi file agar dapat diputar oleh player, dan menayangkan video pada TV dealer.
</p>
<p>
  Kami <strong>tidak</strong> menggunakan data Google untuk iklan, menjual data, atau melatih model kecerdasan buatan.
  Penggunaan data dari Google API mematuhi
  <a href="https://developers.google.com/terms/api-services-user-data-policy" target="_blank" rel="noopener">Google API Services User Data Policy</a>,
  termasuk <strong>Limited Use Requirements</strong>. Selengkapnya baca
  <a href="/privacy-policy/">Kebijakan Privasi</a> dan <a href="/term_of_service/">Syarat &amp; Ketentuan</a> kami.
</p>

<div class="cta-band">
  <strong>Butuh informasi lebih lanjut?</strong>
  <p>
    Hubungi kami di <a href="mailto:hendraarif.st@gmail.com">hendraarif.st@gmail.com</a> atau kunjungi
    <a href="https://promosi-dev.wahanaartha.com">promosi-dev.wahanaartha.com</a>.
  </p>
</div>

<p class="doc-meta">
  Administrator jaringan dealer dapat masuk melalui <a href="/admin/login">halaman login administrator</a>.
</p>
