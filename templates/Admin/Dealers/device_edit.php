<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\DealerDevice $device
 * @var \App\Model\Entity\Dealer $dealer
 * @var array $status
 * @var string $baseUrl
 * @var bool $isLastDevice
 */
$this->assign('title', 'Atur TV · ' . $device->nama_layar . ' · ' . $dealer->nama_dealer);
$autoLoginUrl = $baseUrl . '/player?token=' . $device->api_token;
$stateClass = ['playing' => 'ok', 'error' => 'err', 'offline' => 'off'];
?>
<div class="card">
  <div class="card-title">Informasi TV</div>
  <dl class="kv">
    <dt>Dealer</dt><dd><strong><?= h($dealer->nama_dealer) ?></strong> <span class="muted small">AHM <?= h($dealer->kode_dealer_ahm) ?> · <?= h($dealer->nama_wilayah) ?></span></dd>
    <dt>Nama Layar</dt><dd><?= h($device->nama_layar) ?></dd>
    <dt>Kode TV</dt><dd class="mono"><?= h($device->kode_perangkat) ?></dd>
    <dt>Status Player</dt><dd><span class="badge badge-<?= $stateClass[$status['state']] ?? 'off' ?>"><?= h($status['label']) ?></span> <span class="muted small"><?= h($status['relative']) ?><?= $status['heartbeat_at'] ? ' · ' . h($status['heartbeat_at']) : '' ?></span></dd>
    <dt>Video Aktif</dt><dd><?= h($device->current_video ?: '—') ?></dd>
    <dt>API Token</dt><dd class="mono"><?= h($device->api_token) ?></dd>
    <dt>Auto-Login URL</dt>
    <dd>
      <div class="code-box"><?= h($autoLoginUrl) ?></div>
      <div style="margin-top:8px;">
        <button type="button" class="btn btn-sm btn-primary copy-btn" data-copy="<?= h($autoLoginUrl) ?>" data-label="Copy Auto-Login URL">Copy Auto-Login URL</button>
      </div>
    </dd>
  </dl>
</div>

<div class="card">
  <div class="card-title">Konfigurasi TV</div>
  <div class="card-sub">Perubahan orientasi layar akan diterapkan otomatis di TV paling lambat 5 menit (saat sync/check) atau segera setelah heartbeat berikutnya.</div>
  <?= $this->Form->create($device, ['url' => '/admin/dealers/device/edit/' . $device->id]) ?>
  <div class="form-grid">
    <div class="field">
      <?= $this->Form->control('nama_layar', ['label' => 'Nama Layar / Lokasi', 'class' => 'input']) ?>
    </div>
    <div class="field">
      <?= $this->Form->control('tipe_tv', ['label' => 'Tipe TV', 'class' => 'input']) ?>
    </div>
    <div class="field">
      <?= $this->Form->control('os_type', [
          'label' => 'OS / Tipe Player',
          'type' => 'select',
          'class' => 'input',
          'options' => [
              'vidaa_web' => 'vidaa_web — Hisense VIDAA OS (Web/PWA)',
              'android_tv' => 'android_tv — Google TV / Android TV (APK Capacitor)',
              'legacy_tv' => 'legacy_tv — TV lama (Web/PWA legacy)',
          ],
      ]) ?>
      <div class="hint">Menentukan jenis aplikasi yang dipakai di TV ini.</div>
    </div>
    <div class="field">
      <?= $this->Form->control('orientasi_layar', [
          'label' => 'Orientasi Layar',
          'type' => 'select',
          'class' => 'input',
          'options' => [
              0 => '0° — Horizontal (Normal)',
              90 => '90° — Vertikal (TV diputar 90° searah jarum jam)',
              270 => '270° — Vertikal (TV diputar 90° berlawanan jarum jam)',
          ],
      ]) ?>
      <div class="hint">Gunakan 90° atau 270° bila TV horizontal (43") dipasang vertikal / portrait.</div>
    </div>
  </div>
  <div class="form-actions">
    <button type="submit" class="btn btn-primary">Simpan Konfigurasi</button>
    <a href="/admin/dealers/edit/<?= (int)$dealer->id ?>" class="btn btn-ghost">Kembali ke Dealer</a>
  </div>
  <?= $this->Form->end() ?>
</div>

<div class="card">
  <div class="card-title">Ganti Token TV</div>
  <div class="card-sub">Buat token baru untuk TV ini saja bila token lama bocor atau TV akan dipindahkan. TV lain di dealer ini tidak terpengaruh.</div>
  <?= $this->Form->create(null, ['url' => '/admin/dealers/device/regenerate-token/' . $device->id, 'onsubmit' => "return confirm('Buat token baru untuk TV ini? TV ini harus login ulang dengan kode TV atau URL auto-login baru.');"]) ?>
  <button type="submit" class="btn btn-danger">Regenerate Token TV</button>
  <?= $this->Form->end() ?>
</div>

<div class="card">
  <div class="card-title">Hapus TV</div>
  <div class="card-sub">
    <?php if ($isLastDevice): ?>
      TV ini adalah satu-satunya TV milik dealer sehingga tidak dapat dihapus.
    <?php else: ?>
      Menghapus TV tidak menghapus playlist. Playlist yang menargetkan TV ini perlu diarahkan ulang ke TV lain atau ke dealer.
    <?php endif; ?>
  </div>
  <?php if (!$isLastDevice): ?>
    <?= $this->Form->create(null, ['url' => '/admin/dealers/device/delete/' . $device->id, 'onsubmit' => "return confirm('Hapus TV ini? Tindakan ini tidak dapat dibatalkan.');"]) ?>
    <button type="submit" class="btn btn-danger">Hapus TV</button>
    <?= $this->Form->end() ?>
  <?php endif; ?>
</div>
