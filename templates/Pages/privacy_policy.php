<?php
/**
 * @var \App\View\AppView $this
 */
$this->assign('title', 'Kebijakan Privasi');
?>
<h1>Kebijakan Privasi</h1>
<p class="doc-meta">Berlaku dan terakhir diperbarui: 30 Desember 2026</p>

<div class="callout">
  <strong>Ringkasan singkat:</strong> Wahana Signage adalah layanan digital signage internal untuk menayangkan materi promosi di perangkat TV dealer. Kami menggunakan akses Google Drive hanya untuk mengunduh, mengompres, mengunggah, dan membagikan video yang dipilih oleh administrator. Kami tidak menjual data pengguna, tidak memakai data Google untuk iklan, dan tidak menggunakan data Google untuk melatih model kecerdasan buatan.
</div>

<div class="toc">
  <strong>Daftar isi</strong>
  <ul>
    <li><a href="#pendahuluan">1. Pendahuluan</a></li>
    <li><a href="#data-dikumpulkan">2. Data yang Dikumpulkan</a></li>
    <li><a href="#penggunaan-google">3. Penggunaan Data Google</a></li>
    <li><a href="#penggunaan-data">4. Cara Kami Menggunakan Data</a></li>
    <li><a href="#berbagi-data">5. Berbagi Data</a></li>
    <li><a href="#keamanan">6. Penyimpanan &amp; Keamanan</a></li>
    <li><a href="#retensi">7. Retensi &amp; Penghapusan</a></li>
    <li><a href="#hak-pengguna">8. Hak Pengguna</a></li>
    <li><a href="#cookie">9. Cookie &amp; Penyimpanan Lokal</a></li>
    <li><a href="#anak">10. Privasi Anak</a></li>
    <li><a href="#perubahan">11. Perubahan Kebijakan</a></li>
    <li><a href="#kontak">12. Kontak</a></li>
  </ul>
</div>

<h2 id="pendahuluan">1. Pendahuluan</h2>
<p>
  Kebijakan Privasi ini menjelaskan bagaimana <strong>Wahana Signage</strong> (&quot;Layanan&quot;, &quot;kami&quot;) yang dioperasikan untuk
  jaringan dealer Wahana di Indonesia mengumpulkan, menggunakan, menyimpan, membagikan, dan melindungi informasi ketika
  Anda menggunakan situs <a href="https://promosi-dev.wahanaartha.com">promosi-dev.wahanaartha.com</a>, dashboard administrator,
  aplikasi player web/PWA, aplikasi Android TV, serta integrasi Google Drive yang tersedia di dalam Layanan.
</p>
<p>
  Layanan ini ditujukan untuk administrator internal dan perangkat TV yang terdaftar pada jaringan dealer. Dengan menggunakan
  Layanan atau menghubungkan akun Google Anda ke Layanan, Anda menyetujui praktik yang dijelaskan dalam Kebijakan Privasi ini.
</p>

<h2 id="data-dikumpulkan">2. Data yang Dikumpulkan</h2>
<h3>a. Data akun administrator</h3>
<p>
  Kami memproses kredensial akun administrator (nama pengguna dan kata sandi yang disimpan dalam bentuk hash) untuk
  autentikasi dan kontrol akses ke dashboard admin.
</p>
<h3>b. Data dealer dan perangkat TV</h3>
<p>
  Untuk mendistribusikan playlist ke jaringan dealer, kami menyimpan dan memproses:
</p>
<ul>
  <li>Data identitas dealer: kode dealer, nama dealer, wilayah, kategori jaringan, jenis/tipe TV, sistem operasi perangkat, dan orientasi layar.</li>
  <li>Token API perangkat yang digunakan player untuk autentikasi ke server.</li>
  <li>Data operasional perangkat: status online/offline, waktu heartbeat terakhir, status pemutaran, dan judul video yang sedang diputar.</li>
  <li>Data teknis: alamat IP, jenis peramban/aplikasi, dan catatan log server yang diperlukan untuk keamanan dan diagnosis gangguan.</li>
</ul>
<h3>c. Data Google Drive dan akun Google</h3>
<p>
  Ketika administrator menggunakan fitur <em>Proses &amp; Upload Video ke Google Drive</em> dan memberikan izin OAuth2 kepada Layanan, kami mengakses dan memproses:
</p>
<ul>
  <li>Informasi dasar akun Google yang mengotorisasi, seperti alamat email dan nama tampilan, untuk menampilkan status koneksi di dashboard admin.</li>
  <li>Token OAuth2 (termasuk refresh token) yang disimpan di server untuk mengakses Google Drive API v3 atas nama akun yang mengotorisasi.</li>
  <li>File dan folder Google Drive yang dipilih atau diunggah oleh administrator, termasuk ID file, nama file, metadata, serta isi video yang perlu diunduh, dikompres, diunggah, atau ditayangkan.</li>
</ul>

<h2 id="penggunaan-google">3. Penggunaan Data Google</h2>
<p>
  Penggunaan dan transfer oleh Layanan terhadap informasi yang diterima dari Google API akan mematuhi
  <a href="https://developers.google.com/terms/api-services-user-data-policy" target="_blank" rel="noopener">Google API Services User Data Policy</a>,
  termasuk <strong>Limited Use Requirements</strong>. Secara khusus:
</p>
<ul>
  <li>Kami hanya menggunakan akses Google Drive untuk menyediakan fitur yang terlihat oleh pengguna, yaitu mengunduh video sumber yang ditentukan administrator, mengompres video dengan FFmpeg, mengunggah hasilnya ke folder Google Drive tujuan, mengatur izin berbagi file agar dapat ditayangkan di TV dealer, dan menayangkan video tersebut melalui player.</li>
  <li>Kami <strong>tidak</strong> menggunakan data Google untuk iklan, penargetan iklan, profiling komersial, penjualan data, atau pelatihan model kecerdasan buatan/machine learning.</li>
  <li>Kami <strong>tidak</strong> menjual data Google dan tidak mengalihkannya kepada pihak ketiga yang tidak berkaitan dengan penyediaan Layanan.</li>
  <li>Akses terhadap data Google dilakukan secara otomatis oleh server dan hanya oleh administrator yang berwenang untuk tujuan operasional Layanan.</li>
  <li>Administrator dapat mencabut akses Layanan kapan saja melalui pengaturan keamanan Akun Google (<em>Third-party apps with account access</em>). Setelah akses dicabut, Layanan tidak dapat lagi mengakses Google Drive akun tersebut sampai otorisasi diberikan kembali.</li>
</ul>

<h2 id="penggunaan-data">4. Cara Kami Menggunakan Data</h2>
<p>Data yang dikumpulkan digunakan untuk:</p>
<ul>
  <li>Menyediakan, mengoperasikan, dan memelihara fitur digital signage, termasuk distribusi playlist dan pemantauan status dealer.</li>
  <li>Menjalankan proses video: mengunduh sumber, kompresi FFmpeg, unggah ke Google Drive, dan penyimpanan playlist.</li>
  <li>Mengautentikasi administrator dan perangkat TV serta mencegah akses tidak sah.</li>
  <li>Memantau kesehatan sistem, mendiagnosis gangguan, dan meningkatkan keamanan Layanan.</li>
  <li>Memenuhi kewajiban hukum yang berlaku.</li>
</ul>
<p>Kami tidak menggunakan data untuk membuat keputusan otomatis yang memiliki dampak hukum bagi seseorang.</p>

<h2 id="berbagi-data">5. Berbagi Data</h2>
<p>Kami dapat membagikan informasi terbatas dalam kondisi berikut:</p>
<ul>
  <li><strong>Google Drive / Google API:</strong> untuk menyimpan dan mengunduh video sesuai instruksi administrator. File hasil upload diatur menjadi <em>Anyone with the link — Viewer</em> agar dapat diputar oleh player di TV dealer.</li>
  <li><strong>Perangkat TV dealer:</strong> playlist, URL video, dan data terkait ditransfer melalui API Layanan ke perangkat yang terdaftar.</li>
  <li><strong>Penyedia infrastruktur:</strong> server hosting, basis data, dan layanan jaringan yang membantu mengoperasikan Layanan dengan kewajiban kerahasiaan dan keamanan.</li>
  <li><strong>Otoritas hukum:</strong> apabila diwajibkan oleh hukum, peraturan, atau proses hukum yang sah.</li>
</ul>
<p>Kami tidak menjual, menyewakan, atau memperdagangkan data pribadi kepada pihak ketiga.</p>

<h2 id="keamanan">6. Penyimpanan &amp; Keamanan</h2>
<p>
  Kami menerapkan langkah teknis dan organisasi yang wajar untuk melindungi data, termasuk transmisi melalui HTTPS,
  pembatasan akses ke dashboard admin, penyimpanan file kredensial dan token OAuth di luar repositori publik dengan izin
  file ketat, serta pencatatan log yang terbatas. Meskipun demikian, tidak ada metode transmisi atau penyimpanan data yang
  sepenuhnya bebas risiko; kami berupaya mengurangi risiko tersebut secara berkelanjutan.
</p>

<h2 id="retensi">7. Retensi &amp; Penghapusan</h2>
<p>
  Kami menyimpan data selama diperlukan untuk penyediaan Layanan dan pemenuhan kewajiban hukum. Secara umum:
</p>
<ul>
  <li>Data dealer, playlist, dan riwayat job video disimpan selama akun/layanan aktif.</li>
  <li>File sementara hasil unduhan dan kompresi di folder <code>tmp/videos/</code> dihapus setelah proses job selesai.</li>
  <li>File video hasil upload berada di Google Drive akun yang mengotorisasi dan dapat dihapus langsung dari Google Drive atau melalui permintaan kepada kami.</li>
  <li>Token OAuth disimpan sampai akses dicabut melalui Akun Google atau diminta penghapusannya kepada kami.</li>
</ul>
<p>
  Untuk meminta penghapusan data, silakan hubungi kontak pada bagian 12. Kami akan memproses permintaan yang sah dalam
  waktu yang wajar, kecuali data tertentu wajib disimpan menurut hukum.
</p>

<h2 id="hak-pengguna">8. Hak Pengguna</h2>
<p>Anda dapat:</p>
<ul>
  <li>Meminta informasi mengenai data yang kami simpan tentang Anda.</li>
  <li>Meminta koreksi data yang tidak akurat.</li>
  <li>Meminta penghapusan data, dengan memperhatikan batasan hukum dan kebutuhan operasional Layanan.</li>
  <li>Mencabut izin akses Google kapan saja melalui <a href="https://myaccount.google.com/permissions" target="_blank" rel="noopener">myaccount.google.com/permissions</a>.</li>
  <li>Mengajukan keberatan atau pertanyaan mengenai pemrosesan data.</li>
</ul>

<h2 id="cookie">9. Cookie &amp; Penyimpanan Lokal</h2>
<p>
  Layanan menggunakan cookie sesi untuk autentikasi administrator. Aplikasi player TV menyimpan token perangkat dan
  playlist terakhir di penyimpanan lokal peramban/perangkat (<em>localStorage</em>, <em>IndexedDB</em>, cookie, atau
  penyimpanan aplikasi) agar dapat berjalan dan memutar playlist saat koneksi terganggu. Kami tidak menggunakan cookie
  iklan atau pelacakan lintas situs pihak ketiga.
</p>

<h2 id="anak">10. Privasi Anak</h2>
<p>
  Layanan ini ditujukan untuk penggunaan internal jaringan dealer dan administrator yang berwenang. Layanan tidak
  ditujukan untuk anak-anak dan kami tidak dengan sengaja mengumpulkan data pribadi anak-anak.
</p>

<h2 id="perubahan">11. Perubahan Kebijakan</h2>
<p>
  Kami dapat memperbarui Kebijakan Privasi ini dari waktu ke waktu. Perubahan akan dipublikasikan di halaman ini beserta
  tanggal pembaruan. Penggunaan Layanan yang berkelanjutan setelah pembaruan berarti Anda menyetujui kebijakan yang
  berlaku.
</p>

<h2 id="kontak">12. Kontak</h2>
<p>
  Jika Anda memiliki pertanyaan, keluhan, atau permintaan terkait privasi dan data, silakan hubungi:
</p>
<ul>
  <li>Email: <a href="mailto:hendraarif.st@gmail.com">hendraarif.st@gmail.com</a></li>
  <li>Situs: <a href="https://promosi-dev.wahanaartha.com">https://promosi-dev.wahanaartha.com</a></li>
  <li>Istilah terkait: <a href="/term_of_service/">Syarat &amp; Ketentuan</a></li>
</ul>
