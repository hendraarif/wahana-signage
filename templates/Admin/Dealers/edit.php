<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Dealer $dealer
 * @var array $deviceRows
 * @var string $baseUrl
 */
$this->assign('title', 'Atur Dealer · ' . $dealer->nama_dealer);
$stateClass = ['playing' => 'ok', 'error' => 'err', 'offline' => 'off'];
?>
<div class="card">
  <div class="card-title">Informasi Dealer</div>
  <dl class="kv">
    <dt>Kode Dealer AHM</dt><dd class="mono"><?= h($dealer->kode_dealer_ahm) ?> <span class="muted">(WMS <?= h($dealer->kode_dealer_wms) ?>)</span></dd>
    <dt>Wilayah / Kategori</dt><dd><?= h($dealer->nama_wilayah) ?> · <?= h($dealer->kategori_jaringan) ?> (<?= h($dealer->jenis) ?>)</dd>
  </dl>
  <?= $this->Form->create($dealer, ['url' => '/admin/dealers/edit/' . $dealer->id]) ?>
  <div class="form-grid">
    <div class="field">
      <?= $this->Form->control('nama_dealer', ['label' => 'Nama Dealer', 'class' => 'input']) ?>
    </div>
    <div class="field">
      <?= $this->Form->control('nama_wilayah', ['label' => 'Nama Wilayah', 'class' => 'input']) ?>
    </div>
    <div class="field">
      <?= $this->Form->control('kategori_jaringan', ['label' => 'Kategori Jaringan', 'class' => 'input']) ?>
    </div>
  </div>
  <div class="form-actions">
    <button type="submit" class="btn btn-primary">Simpan Informasi Dealer</button>
    <a href="/admin/dealers" class="btn btn-ghost">Kembali</a>
  </div>
  <?= $this->Form->end() ?>
</div>

<div class="card">
  <div class="card-title">Daftar TV (<?= count($deviceRows) ?>)</div>
  <div class="card-sub">Setiap TV memiliki Kode TV, token, orientation, dan status sendiri. TV dapat menayangkan playlist yang berbeda-beda.</div>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Nama Layar</th>
          <th>Kode TV</th>
          <th>Tipe TV / OS</th>
          <th>Orientasi</th>
          <th>Status</th>
          <th>Video Aktif</th>
          <th>Auto-Login URL</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php if (count($deviceRows) === 0): ?>
        <tr><td colspan="8" class="muted" style="text-align:center; padding:20px;">Belum ada TV. Tambahkan TV pertama di bawah.</td></tr>
      <?php endif; ?>
      <?php foreach ($deviceRows as $row): $dv = $row['device']; $st = $row['status']; $autoLoginUrl = $baseUrl . '/player?token=' . $dv->api_token; ?>
        <tr>
          <td><strong><?= h($dv->nama_layar) ?></strong></td>
          <td class="mono"><?= h($dv->kode_perangkat) ?></td>
          <td>
            <div><?= h($dv->tipe_tv ?: '—') ?></div>
            <span class="badge <?= $dv->os_type === 'vidaa_web' ? 'badge-blue' : ($dv->os_type === 'android_tv' ? 'badge-warn' : 'badge-off') ?>"><?= h($dv->os_type) ?></span>
          </td>
          <td><?= (int)$dv->orientasi_layar ?>°</td>
          <td><span class="badge badge-<?= $stateClass[$st['state']] ?? 'off' ?>"><?= h($st['label']) ?></span></td>
          <td><?= h($dv->current_video ?: '—') ?></td>
          <td style="max-width:260px;">
            <div class="code-box" style="word-break:break-all; font-size:11px;"><?= h($autoLoginUrl) ?></div>
            <button type="button" class="btn btn-sm btn-outline copy-btn" style="margin-top:6px;" data-copy="<?= h($autoLoginUrl) ?>" data-label="Copy Auto-Login URL">Copy Auto-Login URL</button>
          </td>
          <td class="actions">
            <a class="btn btn-sm btn-primary" href="/admin/dealers/device/edit/<?= (int)$dv->id ?>">Edit TV</a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-title">Tambah TV Baru</div>
  <div class="card-sub">Kode TV dibuat otomatis (contoh: <?= h($dealer->kode_dealer_ahm) ?>-02) dan token unik akan dibuatkan sistem.</div>
  <?= $this->Form->create(null, ['url' => '/admin/dealers/device/add/' . $dealer->id]) ?>
  <div class="form-grid">
    <div class="field">
      <label for="add-nama-layar">Nama Layar / Lokasi</label>
      <input type="text" name="nama_layar" id="add-nama-layar" class="input" maxlength="100" placeholder="Contoh: TV Showroom 1 / TV Ruang Tunggu">
    </div>
    <div class="field">
      <label for="add-tipe-tv">Tipe TV</label>
      <input type="text" name="tipe_tv" id="add-tipe-tv" class="input" maxlength="150" placeholder="Contoh: Hisense 43A6H">
    </div>
    <div class="field">
      <label for="add-os-type">OS / Tipe Player</label>
      <select name="os_type" id="add-os-type" class="input">
        <option value="vidaa_web">vidaa_web — Hisense VIDAA OS (Web/PWA)</option>
        <option value="android_tv">android_tv — Google TV / Android TV (APK Capacitor)</option>
        <option value="legacy_tv">legacy_tv — TV lama (Web/PWA legacy)</option>
      </select>
    </div>
    <div class="field">
      <label for="add-orientasi">Orientasi Layar</label>
      <select name="orientasi_layar" id="add-orientasi" class="input">
        <option value="0">0° — Horizontal (Normal)</option>
        <option value="90">90° — Vertikal (TV diputar 90° searah jarum jam)</option>
        <option value="270">270° — Vertikal (TV diputar 90° berlawanan jarum jam)</option>
      </select>
    </div>
  </div>
  <div class="form-actions">
    <button type="submit" class="btn btn-primary">Tambah TV</button>
  </div>
  <?= $this->Form->end() ?>
</div>
