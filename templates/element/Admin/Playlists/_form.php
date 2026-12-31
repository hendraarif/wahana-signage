<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Playlist $playlist
 * @var iterable $dealers
 * @var iterable $devices
 * @var array $wilayahList
 * @var array $kategoriList
 * @var string $apiKey
 */
$isEdit = !$playlist->isNew();
$formUrl = $isEdit ? '/admin/playlists/edit/' . $playlist->id : '/admin/playlists/add';
$dealerOptions = [];
foreach ($dealers as $d) {
    $dealerOptions[$d->id] = $d->no_urut . '. ' . $d->nama_dealer . ' — ' . $d->nama_wilayah . ' (' . $d->kode_dealer_ahm . ')';
}
$deviceOptions = [];
foreach ($devices as $dv) {
    $deviceOptions[$dv->id] = $dv->dealer->nama_dealer . ' — ' . $dv->nama_layar . ' (' . $dv->kode_perangkat . ')';
}
$wilayahOptions = [];
foreach ($wilayahList as $w) {
    $wilayahOptions[$w] = $w;
}
$kategoriOptions = [];
foreach ($kategoriList as $k) {
    $kategoriOptions[$k] = $k;
}
?>
<div class="card">
  <div class="card-title"><?= $isEdit ? 'Edit Playlist' : 'Tambah Playlist' ?></div>
  <div class="card-sub">Tempel link sharing Google Drive (contoh: <code>https://drive.google.com/file/d/FILE_ID/view?usp=sharing</code>). Pastikan file dibagikan "Anyone with the link".</div>

  <?= $this->Form->create($playlist, ['url' => $formUrl]) ?>
  <div class="form-grid">
    <div class="field">
      <?= $this->Form->control('judul', ['label' => 'Judul Video', 'class' => 'input', 'placeholder' => 'Contoh: Promo Honda Beat Desember 2026']) ?>
    </div>
    <div class="field">
      <?= $this->Form->control('urutan', ['label' => 'Urutan Tayang', 'type' => 'number', 'class' => 'input', 'min' => 0]) ?>
      <div class="hint">Angka kecil tayang lebih dulu.</div>
    </div>
  </div>

  <div class="field">
    <?= $this->Form->control('gdrive_original_url', ['label' => 'Link Sharing Google Drive', 'class' => 'input', 'placeholder' => 'https://drive.google.com/file/d/FILE_ID/view?usp=sharing', 'id' => 'gdrive-url']) ?>
    <div class="hint">File ID diekstrak otomatis dari link <code>/file/d/{ID}</code>, <code>?id={ID}</code>, atau ID mentah.</div>
    <div class="preview-box" id="url-preview">Direct stream URL akan tampil di sini setelah link diisi.</div>
  </div>

  <div class="form-grid">
    <div class="field">
      <?= $this->Form->control('target_wilayah', ['label' => 'Target Wilayah', 'type' => 'select', 'class' => 'input', 'empty' => 'Semua Wilayah', 'options' => $wilayahOptions]) ?>
      <div class="hint">Kosongkan untuk semua wilayah.</div>
    </div>
    <div class="field">
      <?= $this->Form->control('target_kategori', ['label' => 'Target Kategori Jaringan', 'type' => 'select', 'class' => 'input', 'empty' => 'Semua Kategori', 'options' => $kategoriOptions]) ?>
      <div class="hint">Kosongkan untuk semua kategori (Reguler / Wing / Big Wing).</div>
    </div>
    <div class="field">
      <?= $this->Form->control('target_dealer_id', ['label' => 'Target Dealer Spesifik', 'type' => 'select', 'class' => 'input', 'empty' => 'Semua Dealer', 'options' => $dealerOptions]) ?>
      <div class="hint">Khusus satu dealer (semua TV di dealer tersebut). Bila diisi, filter wilayah/kategori juga harus cocok.</div>
    </div>
    <div class="field">
      <?= $this->Form->control('target_device_id', ['label' => 'Target TV Spesifik', 'type' => 'select', 'class' => 'input', 'empty' => 'Semua TV (mengikuti target dealer/wilayah/kategori)', 'options' => $deviceOptions]) ?>
      <div class="hint">Paling spesifik: hanya TV ini yang memutar video. Bila dipilih, target dealer otomatis mengikuti dealer TV.</div>
    </div>
  </div>

  <div class="field">
    <?= $this->Form->control('is_active', ['label' => 'Aktif (tayang di TV)', 'type' => 'checkbox']) ?>
  </div>

  <div class="form-actions">
    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Playlist' ?></button>
    <a href="/admin/playlists" class="btn btn-ghost">Kembali</a>
  </div>
  <?= $this->Form->end() ?>
</div>

<script>
(function () {
  var input = document.getElementById('gdrive-url');
  var preview = document.getElementById('url-preview');
  var API_KEY = <?= json_encode($apiKey) ?>;

  function extractId(url) {
    url = String(url || '').trim();
    if (!url) return '';
    var patterns = [
      /\/file\/d\/([a-zA-Z0-9_-]{10,})/,
      /[?&]id=([a-zA-Z0-9_-]{10,})/,
      /\/d\/([a-zA-Z0-9_-]{10,})/,
      /^([a-zA-Z0-9_-]{20,})$/
    ];
    for (var i = 0; i < patterns.length; i++) {
      var m = url.match(patterns[i]);
      if (m) return m[1];
    }
    return '';
  }
  function render() {
    var id = extractId(input.value);
    if (!id) {
      preview.textContent = input.value.trim() === '' ? 'Direct stream URL akan tampil di sini setelah link diisi.' : 'Link belum dikenali — periksa kembali format link Google Drive.';
      return;
    }
    var url;
    if (API_KEY) {
      url = 'https://www.googleapis.com/drive/v3/files/' + encodeURIComponent(id) + '?alt=media&key=' + encodeURIComponent(API_KEY);
    } else {
      url = 'https://drive.google.com/uc?export=download&id=' + encodeURIComponent(id);
    }
    preview.textContent = 'File ID: ' + id + '  →  ' + url;
  }
  if (input) {
    input.addEventListener('input', render);
    input.addEventListener('change', render);
    render();
  }
})();
</script>
