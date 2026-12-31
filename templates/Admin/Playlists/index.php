<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $playlists
 * @var string $apiKey
 */
$this->assign('title', 'Playlist Google Drive');
?>
<div class="card">
  <div class="card-title">Manajemen Playlist Google Drive</div>
  <div class="card-sub">
    Paste link sharing Google Drive, sistem otomatis mengekstrak <code>gdrive_file_id</code> dan menyusun direct stream URL.
    Stream mode: <strong><?= $apiKey !== '' ? 'Google Drive API v3 (alt=media, API key terpasang)' : 'Fallback publik (API key belum diisi)' ?></strong>.
  </div>
  <div class="toolbar" style="margin-bottom:0;">
    <a href="/admin/playlists/add" class="btn btn-primary">+ Tambah Playlist</a>
    <a href="/admin/playlists/process" class="btn btn-outline">Proses &amp; Upload Video ke Google Drive</a>
    <span class="muted small">Urutan kecil tayang lebih dulu. Playlist dengan target spesifik menggantikan filter yang kosong ("Semua").</span>
  </div>
</div>

<div class="table-wrap">
<table class="table">
  <thead>
    <tr>
      <th>Urutan</th>
      <th>Judul</th>
      <th>Google Drive File ID</th>
      <th>Target</th>
      <th>Direct Stream URL</th>
      <th>Status</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
  <?php if (count($playlists) === 0): ?>
    <tr><td colspan="7" class="muted" style="text-align:center; padding:24px;">Belum ada playlist. Klik <strong>+ Tambah Playlist</strong> untuk menambahkan video Google Drive.</td></tr>
  <?php endif; ?>
  <?php foreach ($playlists as $pl): ?>
    <?php
      $targets = [];
      if ($pl->dealer) {
          $targets[] = 'Dealer: ' . $pl->dealer->nama_dealer;
      }
      if ($pl->target_device) {
          $targets[] = 'TV: ' . $pl->target_device->nama_layar . ' (' . $pl->target_device->kode_perangkat . ')';
      }
      if ($pl->target_wilayah) {
          $targets[] = 'Wilayah: ' . $pl->target_wilayah;
      }
      if ($pl->target_kategori) {
          $targets[] = 'Kategori: ' . $pl->target_kategori;
      }
      if (!$targets) {
          $targets[] = 'Semua Dealer';
      }
      $streamUrl = \App\Model\Entity\Playlist::buildStreamUrl($pl->gdrive_file_id, $apiKey);
    ?>
    <tr>
      <td class="mono"><?= (int)$pl->urutan ?></td>
      <td>
        <div class="dealer-name"><?= h($pl->judul) ?></div>
        <div class="muted small">diperbarui <?= h($pl->modified ? $pl->modified->format('Y-m-d H:i') : '—') ?></div>
      </td>
      <td class="mono small"><?= h($pl->gdrive_file_id) ?></td>
      <td>
        <?php foreach ($targets as $t): ?>
          <span class="badge <?= str_starts_with($t, 'Semua') ? 'badge-off' : 'badge-blue' ?>" style="margin:1px 2px 1px 0; display:inline-block;"><?= h($t) ?></span>
        <?php endforeach; ?>
      </td>
      <td class="small" style="max-width:260px;">
        <div class="mono" style="word-break:break-all; color:#7dd3fc;"><?= h($streamUrl) ?></div>
        <div class="muted" style="word-break:break-all;">Source: <?= h($pl->gdrive_original_url) ?></div>
      </td>
      <td>
        <span class="badge <?= $pl->is_active ? 'badge-ok' : 'badge-off' ?>"><?= $pl->is_active ? 'Aktif' : 'Nonaktif' ?></span>
      </td>
      <td class="actions">
        <a class="btn btn-sm btn-primary" href="/admin/playlists/edit/<?= (int)$pl->id ?>">Edit</a>
        <?= $this->Form->create(null, ['url' => '/admin/playlists/delete/' . $pl->id, 'class' => 'inline-form', 'onsubmit' => "return confirm('Hapus playlist ini?');"]) ?>
          <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
        <?= $this->Form->end() ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
