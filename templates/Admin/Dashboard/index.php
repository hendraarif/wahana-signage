<?php
/**
 * @var \App\View\AppView $this
 * @var array $rows
 * @var array $stats
 * @var iterable $playlists
 * @var string $apiKey
 * @var string $baseUrl
 */
$this->assign('title', 'Live Monitoring');
$stateClass = ['playing' => 'ok', 'error' => 'err', 'offline' => 'off'];
$activePlaylistCount = 0;
foreach ($playlists as $pl) {
    if ($pl->is_active) {
        $activePlaylistCount++;
    }
}
?>
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-label">Total Dealer</div>
    <div class="stat-value" id="stat-dealers"><?= (int)$stats['dealers'] ?></div>
    <div class="stat-sub">terdaftar di sistem</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total TV</div>
    <div class="stat-value" id="stat-total"><?= (int)$stats['total'] ?></div>
    <div class="stat-sub">perangkat di semua dealer</div>
  </div>
  <div class="stat-card stat-online">
    <div class="stat-label">Online · Playing</div>
    <div class="stat-value" id="stat-playing"><?= (int)$stats['playing'] ?></div>
    <div class="stat-sub">heartbeat &lt; 2 menit</div>
  </div>
  <div class="stat-card stat-offline">
    <div class="stat-label">Offline</div>
    <div class="stat-value" id="stat-offline"><?= (int)$stats['offline'] ?></div>
    <div class="stat-sub">tidak ada heartbeat</div>
  </div>
  <div class="stat-card stat-error">
    <div class="stat-label">Error</div>
    <div class="stat-value" id="stat-error"><?= (int)$stats['error'] ?></div>
    <div class="stat-sub">player melaporkan gangguan</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Playlist</div>
    <div class="stat-value"><?= (int)$activePlaylistCount ?></div>
    <div class="stat-sub">aktif dari <?= count($playlists) ?> total · API key Drive: <?= $apiKey !== '' ? 'terpasang' : 'belum diisi' ?></div>
  </div>
</div>

<?php if ($apiKey === ''): ?>
<div class="card" style="border-color: rgba(245,158,11,.45); background: rgba(245,158,11,.08);">
  <strong>Google Drive API Key belum diisi.</strong>
  Sistem masih memakai fallback link publik <code>drive.google.com/uc?export=download&amp;id=...</code>.
  Untuk file berukuran besar (&gt; 100 MB) Google dapat menampilkan halaman konfirmasi sehingga video gagal diputar.
  <a href="/admin/settings">Isi API Key di Pengaturan &rarr;</a>
</div>
<?php endif; ?>

<div class="card help-card">
  <div class="card-title">Panduan pemasangan di TV Hisense VIDAA</div>
  <ol>
    <li>Buka <strong>Browser</strong> di TV, lalu buka URL auto-login <strong>per TV</strong> dari tombol <em>Copy Auto-Login URL</em> di tabel bawah (contoh: <code><?= h($baseUrl) ?>/player?token=...</code>). Gunakan URL yang berbeda untuk setiap TV.</li>
    <li>Halaman player langsung full-screen dan memutar playlist tanpa form login. Token tersimpan permanen di perangkat.</li>
    <li>Pilih menu browser &rarr; <strong>Tambahkan ke Beranda / Pin / Add to Home Screen</strong> agar ikon <em>Wahana Signage</em> muncul di launcher TV.</li>
    <li>Semua pembaruan playlist &amp; orientasi layar diambil otomatis setiap 5 menit (heartbeat 45 detik).</li>
  </ol>
</div>

<div class="toolbar">
  <input type="text" id="filter-q" class="input" placeholder="Cari dealer, kode dealer, kode/nama TV, wilayah, tipe TV...">
  <select id="filter-state" class="input">
    <option value="">Semua Status</option>
    <option value="playing">Online · Playing</option>
    <option value="offline">Offline</option>
    <option value="error">Error</option>
  </select>
  <span class="muted small">Preferensi disimpan di browser ini.</span>
  <span class="muted small" style="margin-left:auto;">Update otomatis tiap 10 dtk · server: <span id="last-refresh"><?= h(date('Y-m-d H:i:s')) ?></span></span>
</div>

<div class="table-wrap">
<table class="table" id="dealers-table">
  <thead>
    <tr>
      <th>#</th>
      <th>Dealer</th>
      <th>TV</th>
      <th>Wilayah</th>
      <th>Tipe TV / OS</th>
      <th>Status</th>
      <th>Video Aktif</th>
      <th>Terakhir Aktif</th>
      <th>Orientasi</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $row): $dv = $row['device']; $d = $row['dealer']; $st = $row['status']; ?>
    <tr data-id="<?= (int)$dv->id ?>" data-state="<?= h($st['state']) ?>" data-search="<?= h(strtolower($d->no_urut . ' ' . $d->nama_dealer . ' ' . $d->nama_wilayah . ' ' . $d->kode_dealer_ahm . ' ' . $d->kode_dealer_wms . ' ' . $d->kategori_jaringan . ' ' . $dv->nama_layar . ' ' . $dv->kode_perangkat . ' ' . $dv->tipe_tv . ' ' . $dv->os_type)) ?>">
      <td class="mono muted"><?= (int)$d->no_urut ?></td>
      <td>
        <div class="dealer-name"><?= h($d->nama_dealer) ?></div>
        <div class="muted small">AHM <?= h($d->kode_dealer_ahm) ?> · WMS <?= h($d->kode_dealer_wms) ?> · <?= h($d->kategori_jaringan) ?></div>
      </td>
      <td>
        <div><strong><?= h($dv->nama_layar) ?></strong></div>
        <div class="muted small mono"><?= h($dv->kode_perangkat) ?></div>
      </td>
      <td><?= h($d->nama_wilayah) ?></td>
      <td>
        <div><?= h($dv->tipe_tv ?: '—') ?></div>
        <div class="muted small"><?= h($dv->os_type) ?></div>
      </td>
      <td><span class="badge badge-<?= $stateClass[$st['state']] ?? 'off' ?> js-state" data-role="badge"><?= h($st['label']) ?></span></td>
      <td class="js-video"><?= h($dv->current_video ?: '—') ?></td>
      <td class="js-heartbeat">
        <div><?= h($st['relative']) ?></div>
        <div class="muted small"><?= h($st['heartbeat_at'] ?: '—') ?></div>
      </td>
      <td><?= (int)$dv->orientasi_layar ?>°</td>
      <td class="actions">
        <button type="button" class="btn btn-sm btn-outline copy-btn" data-copy="<?= h($baseUrl . '/player?token=' . $dv->api_token) ?>" data-label="Copy Auto-Login URL">Copy Auto-Login URL</button>
        <a class="btn btn-sm btn-ghost" href="/admin/dealers/device/edit/<?= (int)$dv->id ?>">Atur</a>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>

<script>
(function () {
  var table = document.getElementById('dealers-table');
  var qInput = document.getElementById('filter-q');
  var stateSelect = document.getElementById('filter-state');
  var STORAGE_Q = 'signage_filter_q';
  var STORAGE_STATE = 'signage_filter_state';

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function applyFilters() {
    var q = (qInput.value || '').toLowerCase().trim();
    var st = stateSelect.value;
    var rows = table.querySelectorAll('tbody tr');
    for (var i = 0; i < rows.length; i++) {
      var tr = rows[i];
      var hay = tr.getAttribute('data-search') || '';
      var rowState = tr.getAttribute('data-state') || '';
      var visible = (!q || hay.indexOf(q) !== -1) && (!st || rowState === st);
      tr.style.display = visible ? '' : 'none';
    }
  }
  function restoreFilter() {
    try {
      qInput.value = localStorage.getItem(STORAGE_Q) || '';
      stateSelect.value = localStorage.getItem(STORAGE_STATE) || '';
    } catch (e) {}
  }
  function saveFilter() {
    try {
      localStorage.setItem(STORAGE_Q, qInput.value || '');
      localStorage.setItem(STORAGE_STATE, stateSelect.value || '');
    } catch (e) {}
  }
  qInput.addEventListener('input', function () { saveFilter(); applyFilters(); });
  stateSelect.addEventListener('change', function () { saveFilter(); applyFilters(); });
  restoreFilter();
  applyFilters();

  function setText(id, val) {
    var el = document.getElementById(id);
    if (el) el.textContent = val;
  }
  function refresh() {
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '/admin/dashboard/status', true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.onload = function () {
      if (xhr.status !== 200) return;
      var data;
      try { data = JSON.parse(xhr.responseText); } catch (e) { return; }
      if (!data || !data.success) return;
      setText('stat-dealers', data.stats.dealers);
      setText('stat-total', data.stats.total);
      setText('stat-playing', data.stats.playing);
      setText('stat-offline', data.stats.offline);
      setText('stat-error', data.stats.error);
      setText('last-refresh', data.server_time);
      var items = data.devices || [];
      var map = {};
      for (var i = 0; i < items.length; i++) { map[items[i].id] = items[i]; }
      var rows = table.querySelectorAll('tbody tr');
      for (var r = 0; r < rows.length; r++) {
        var tr = rows[r];
        var d = map[tr.getAttribute('data-id')];
        if (!d) continue;
        tr.setAttribute('data-state', d.state);
        var badge = tr.querySelector('[data-role="badge"]');
        if (badge) {
          badge.textContent = d.label;
          badge.className = 'badge js-state badge-' + (d.state === 'playing' ? 'ok' : (d.state === 'error' ? 'err' : 'off'));
        }
        var vid = tr.querySelector('.js-video');
        if (vid) vid.textContent = d.current_video || '—';
        var hb = tr.querySelector('.js-heartbeat');
        if (hb) hb.innerHTML = '<div>' + esc(d.relative) + '</div><div class="muted small">' + esc(d.heartbeat_at || '—') + '</div>';
      }
      applyFilters();
    };
    xhr.onerror = function () {};
    xhr.send();
  }
  setInterval(refresh, 10000);
})();
</script>
