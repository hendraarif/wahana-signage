<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $dealers
 * @var iterable $devices
 * @var array $wilayahList
 * @var array $kategoriList
 * @var iterable $jobsList
 * @var string $folderId
 * @var array{exists:bool,email:string,valid_json:bool} $saStatus
 * @var string $ffmpegPath
 * @var string $maxUpload
 * @var string $maxPost
 * @var bool $hasActiveJobs
 * @var array $old
 */
$this->assign('title', 'Proses & Upload Video ke Google Drive');

$statusMap = [
    'queued' => ['label' => 'Menunggu', 'badge' => 'badge-off'],
    'downloading' => ['label' => 'Downloading', 'badge' => 'badge-blue'],
    'compressing' => ['label' => 'Compressing', 'badge' => 'badge-warn'],
    'uploading' => ['label' => 'Uploading', 'badge' => 'badge-blue'],
    'done' => ['label' => 'Done', 'badge' => 'badge-ok'],
    'failed' => ['label' => 'Failed', 'badge' => 'badge-err'],
];
$oldJudul = (string)($old['judul'] ?? '');
$oldLink = (string)($old['gdrive_original_url'] ?? '');
$oldUrutan = isset($old['urutan']) ? (int)$old['urutan'] : 0;
$oldWilayah = (string)($old['target_wilayah'] ?? '');
$oldKategori = (string)($old['target_kategori'] ?? '');
$oldDealerId = (int)($old['target_dealer_id'] ?? 0);
$oldDeviceId = (int)($old['target_device_id'] ?? 0);
?>
<style>
.progress-track { background: #0a1020; border: 1px solid var(--border); border-radius: 999px; height: 9px; width: 110px; overflow: hidden; }
.progress-bar { background: linear-gradient(90deg, var(--blue), var(--ok)); height: 100%; width: 0%; transition: width .4s ease; }
.progress-bar.is-failed { background: var(--err); }
.job-msg { max-width: 340px; word-break: break-word; }
.job-result { max-width: 220px; word-break: break-all; }
</style>

<div class="card">
  <div class="card-title">Proses &amp; Upload Video ke Google Drive</div>
  <div class="card-sub">
    Masukkan link Google Drive mentah <strong>atau</strong> upload file video lokal. Server menjalankan proses background:
    <strong>download &rarr; kompres FFmpeg (H.264 CRF 24, maks. 1080p) &rarr; upload ke folder Drive tujuan &rarr; simpan ke playlist</strong>.
    Pantau status di tabel riwayat di bawah (auto-refresh).
  </div>
  <dl class="kv">
    <dt>Folder Drive tujuan</dt>
    <dd>
      <span class="mono"><?= h($folderId) ?></span> <a href="/admin/settings" class="small">(ubah di Pengaturan)</a>
      <div class="small muted">Akun Gmail/Google One memakai <strong>OAuth2 akun Google</strong> ke folder My Drive; Service Account hanya untuk folder <strong>Shared Drive</strong> (Google Workspace).</div>
    </dd>
    <dt>Kredensial Google Drive</dt>
    <dd>
      <?php if ($saStatus['mode'] === 'oauth'): ?>
        <span class="badge badge-ok">OAuth2 Akun Google</span>
        <span class="mono small"><?= h($saStatus['email'] !== '' ? $saStatus['email'] : 'Akun Google terhubung') ?></span>
      <?php elseif ($saStatus['mode'] === 'service_account'): ?>
        <span class="badge badge-warn">Service Account</span>
        <span class="mono small"><?= h($saStatus['email']) ?></span>
        <div class="small muted">Service Account tidak punya kuota My Drive; gunakan folder Shared Drive atau beralih ke OAuth2 di menu Pengaturan.</div>
      <?php elseif ($saStatus['mode'] === 'oauth_pending'): ?>
        <span class="badge badge-warn">OAuth belum diotorisasi</span>
        <div class="small muted">Jalankan <code>php bin/cake.php google:authorize</code> di server untuk menyelesaikan otorisasi.</div>
      <?php else: ?>
        <span class="badge badge-err">Belum ada</span>
        <span class="small muted">Atur OAuth2 atau Service Account sesuai petunjuk di menu <a href="/admin/settings">Pengaturan</a>.</span>
      <?php endif; ?>
    </dd>
    <dt>FFmpeg</dt>
    <dd>
      <?php if ($ffmpegPath !== ''): ?>
        <span class="badge badge-ok">Tersedia</span> <span class="mono small"><?= h($ffmpegPath) ?></span>
      <?php else: ?>
        <span class="badge badge-err">Tidak ditemukan</span>
        <span class="small muted">Install dengan <code>sudo apt install -y ffmpeg</code>.</span>
      <?php endif; ?>
    </dd>
    <dt>Batas upload PHP</dt>
    <dd><span class="mono small">upload_max_filesize=<?= h($maxUpload) ?>, post_max_size=<?= h($maxPost) ?></span></dd>
  </dl>
</div>

<div class="card">
  <div class="card-title">Buat Job Baru</div>
  <?= $this->Form->create(null, ['url' => '/admin/playlists/process', 'type' => 'file']) ?>
  <div class="form-grid">
    <div class="field">
      <label for="job-judul">Judul Video</label>
      <input type="text" name="judul" id="job-judul" class="input" maxlength="150" required value="<?= h($oldJudul) ?>" placeholder="Contoh: Promo Honda Beat Desember 2026">
    </div>
    <div class="field">
      <label for="job-urutan">Urutan Tayang</label>
      <input type="number" name="urutan" id="job-urutan" class="input" min="0" value="<?= $oldUrutan ?>">
      <div class="hint">Angka kecil tayang lebih dulu.</div>
    </div>
  </div>

  <div class="form-grid">
    <div class="field">
      <label for="job-link">Sumber A — Link Google Drive Mentah</label>
      <input type="text" name="gdrive_original_url" id="job-link" class="input" value="<?= h($oldLink) ?>" placeholder="https://drive.google.com/file/d/FILE_ID/view?usp=sharing" autocomplete="off">
      <div class="hint">File ID diekstrak otomatis. File sumber harus bisa diakses Service Account (share ke email Service Account) atau publik.</div>
    </div>
    <div class="field">
      <label for="job-file">Sumber B — Upload File Video Lokal</label>
      <input type="file" name="video_file" id="job-file" class="input" accept="video/*,.mp4,.mov,.m4v,.mkv,.webm,.avi,.mpg,.mpeg">
      <div class="hint">Pilih salah satu sumber saja. Format: mp4, mov, m4v, mkv, webm, avi, mpg, mpeg. Batas server saat ini: <?= h($maxUpload) ?> (upload_max_filesize) / <?= h($maxPost) ?> (post_max_size).</div>
    </div>
  </div>

  <div class="form-grid">
    <div class="field">
      <label for="job-wilayah">Target Wilayah</label>
      <select name="target_wilayah" id="job-wilayah" class="input">
        <option value="">Semua Wilayah</option>
        <?php foreach ($wilayahList as $w): ?>
          <option value="<?= h($w) ?>" <?= $oldWilayah === (string)$w ? 'selected' : '' ?>><?= h($w) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="job-kategori">Target Kategori Jaringan</label>
      <select name="target_kategori" id="job-kategori" class="input">
        <option value="">Semua Kategori</option>
        <?php foreach ($kategoriList as $k): ?>
          <option value="<?= h($k) ?>" <?= $oldKategori === (string)$k ? 'selected' : '' ?>><?= h($k) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="job-dealer">Target Dealer Spesifik</label>
      <select name="target_dealer_id" id="job-dealer" class="input">
        <option value="">Semua Dealer</option>
        <?php foreach ($dealers as $d): ?>
          <option value="<?= (int)$d->id ?>" <?= $oldDealerId === (int)$d->id ? 'selected' : '' ?>>
            <?= h($d->no_urut . '. ' . $d->nama_dealer . ' — ' . $d->nama_wilayah . ' (' . $d->kode_dealer_ahm . ')') ?>
          </option>
        <?php endforeach; ?>
      </select>
      <div class="hint">Bila diisi, filter wilayah/kategori juga harus cocok (AND).</div>
    </div>
    <div class="field">
      <label for="job-device">Target TV Spesifik</label>
      <select name="target_device_id" id="job-device" class="input">
        <option value="">Semua TV (mengikuti target dealer/wilayah/kategori)</option>
        <?php foreach ($devices as $dv): ?>
          <option value="<?= (int)$dv->id ?>" <?= $oldDeviceId === (int)$dv->id ? 'selected' : '' ?>>
            <?= h($dv->dealer->nama_dealer . ' — ' . $dv->nama_layar . ' (' . $dv->kode_perangkat . ')') ?>
          </option>
        <?php endforeach; ?>
      </select>
      <div class="hint">Paling spesifik: bila dipilih, hanya TV ini yang memutar video. Target dealer otomatis mengikuti dealer TV.</div>
    </div>
  </div>

  <div class="form-actions">
    <button type="submit" class="btn btn-primary" id="job-submit">Proses &amp; Upload Video</button>
    <a href="/admin/playlists" class="btn btn-ghost">Kembali ke Playlist</a>
    <span class="muted small" id="job-submit-note"></span>
  </div>
  <?= $this->Form->end() ?>
</div>

<div class="card">
  <div class="card-title">Riwayat &amp; Status Proses</div>
  <div class="card-sub">
    Status diperbarui otomatis setiap 3 detik selama masih ada job berjalan
    (<span class="badge badge-off">Menunggu</span> / <span class="badge badge-blue">Downloading</span> / <span class="badge badge-warn">Compressing</span> / <span class="badge badge-blue">Uploading</span>).
  </div>
  <div class="table-wrap">
    <table class="table" id="jobs-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Waktu</th>
          <th>Judul &amp; Sumber</th>
          <th>Target</th>
          <th>Status</th>
          <th>Progres</th>
          <th>Pesan</th>
          <th>Hasil</th>
        </tr>
      </thead>
      <tbody id="jobs-tbody">
      <?php if (count($jobsList) === 0): ?>
        <tr id="jobs-empty-row"><td colspan="8" class="muted" style="text-align:center; padding:24px;">Belum ada job pemrosesan video.</td></tr>
      <?php endif; ?>
      <?php foreach ($jobsList as $job): ?>
        <?php
          $meta = $statusMap[$job->status] ?? ['label' => $job->status, 'badge' => 'badge-off'];
          $targets = [];
          if ($job->dealer) {
              $targets[] = 'Dealer: ' . $job->dealer->nama_dealer;
          }
          if ($job->target_device) {
              $targets[] = 'TV: ' . $job->target_device->nama_layar . ' (' . $job->target_device->kode_perangkat . ')';
          }
          if ($job->target_wilayah) {
              $targets[] = 'Wilayah: ' . $job->target_wilayah;
          }
          if ($job->target_kategori) {
              $targets[] = 'Kategori: ' . $job->target_kategori;
          }
          $targetText = $targets ? implode(', ', $targets) : 'Semua Dealer';
          $pct = max(0, min(100, (int)$job->progress));
        ?>
        <tr data-job-id="<?= (int)$job->id ?>">
          <td class="mono">#<?= (int)$job->id ?></td>
          <td class="small"><?= h($job->created ? $job->created->format('Y-m-d H:i') : '—') ?></td>
          <td>
            <div class="dealer-name"><?= h($job->judul) ?></div>
            <div class="muted small" style="word-break:break-all;">
              <?= $job->source_type === 'upload' ? 'Upload: ' : 'Drive: ' ?><?= h((string)$job->source_url) ?>
            </div>
            <div class="muted small">Urutan: <?= (int)$job->urutan ?></div>
          </td>
          <td class="small"><?= h($targetText) ?></td>
          <td><span class="badge <?= h($meta['badge']) ?>" data-role="status"><?= h($meta['label']) ?></span></td>
          <td>
            <div class="progress-track"><div class="progress-bar <?= $job->status === 'failed' ? 'is-failed' : '' ?>" data-role="bar" style="width: <?= $pct ?>%;"></div></div>
            <div class="small mono" data-role="progress" style="margin-top:3px;"><?= $pct ?>%</div>
          </td>
          <td class="small job-msg" data-role="message"><?= h((string)($job->message ?? '')) ?></td>
          <td class="small job-result" data-role="result">
            <?php if ($job->result_url): ?>
              <a href="<?= h($job->result_url) ?>" target="_blank" rel="noopener">Buka di Google Drive</a>
              <?php if ($job->playlist_id): ?>
                <br><a href="/admin/playlists/edit/<?= (int)$job->playlist_id ?>">Edit playlist #<?= (int)$job->playlist_id ?></a>
              <?php endif; ?>
            <?php else: ?>
              <span class="muted">—</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
(function () {
  var STATUS = {
    queued: ['Menunggu', 'badge-off'],
    downloading: ['Downloading', 'badge-blue'],
    compressing: ['Compressing', 'badge-warn'],
    uploading: ['Uploading', 'badge-blue'],
    done: ['Done', 'badge-ok'],
    failed: ['Failed', 'badge-err']
  };
  var pollTimer = null;
  var active = <?= $hasActiveJobs ? 'true' : 'false' ?>;

  var form = document.querySelector('form[action="/admin/playlists/process"]');
  if (form) {
    form.addEventListener('submit', function () {
      var btn = document.getElementById('job-submit');
      var note = document.getElementById('job-submit-note');
      if (btn) { btn.disabled = true; btn.textContent = 'Mengunggah & membuat job...'; }
      if (note) { note.textContent = 'Upload file besar dapat memerlukan waktu beberapa saat. Jangan tutup halaman.'; }
    });
  }

  function rowFor(id) {
    return document.querySelector('tr[data-job-id="' + id + '"]');
  }

  function cell(row, role) {
    return row.querySelector('[data-role="' + role + '"]');
  }

  function renderJob(job) {
    var row = rowFor(job.id);
    if (!row) return;
    var meta = STATUS[job.status] || [job.status, 'badge-off'];
    var statusEl = cell(row, 'status');
    if (statusEl) {
      statusEl.textContent = meta[0];
      statusEl.className = 'badge ' + meta[1];
    }
    var pct = Math.max(0, Math.min(100, parseInt(job.progress, 10) || 0));
    var bar = cell(row, 'bar');
    if (bar) {
      bar.style.width = pct + '%';
      bar.className = 'progress-bar' + (job.status === 'failed' ? ' is-failed' : '');
    }
    var prog = cell(row, 'progress');
    if (prog) prog.textContent = pct + '%';
    var msg = cell(row, 'message');
    if (msg) msg.textContent = job.message || '';
    var resultEl = cell(row, 'result');
    if (resultEl && job.result_url) {
      resultEl.textContent = '';
      var a = document.createElement('a');
      a.href = job.result_url;
      a.target = '_blank';
      a.rel = 'noopener';
      a.textContent = 'Buka di Google Drive';
      resultEl.appendChild(a);
      if (job.playlist_id) {
        resultEl.appendChild(document.createElement('br'));
        var a2 = document.createElement('a');
        a2.href = '/admin/playlists/edit/' + job.playlist_id;
        a2.textContent = 'Edit playlist #' + job.playlist_id;
        resultEl.appendChild(a2);
      }
    }
  }

  function poll() {
    fetch('/admin/playlists/jobs', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { if (!r.ok) throw new Error('http'); return r.json(); })
      .then(function (data) {
        var jobs = (data && data.jobs) ? data.jobs : [];
        var anyActive = false;
        for (var i = 0; i < jobs.length; i++) {
          renderJob(jobs[i]);
          if (jobs[i].active) anyActive = true;
        }
        active = anyActive;
        if (active) {
          schedule();
        }
      })
      .catch(function () {
        if (active) schedule();
      });
  }

  function schedule() {
    if (pollTimer) clearTimeout(pollTimer);
    pollTimer = setTimeout(poll, 3000);
  }

  if (active) schedule();
})();
</script>
