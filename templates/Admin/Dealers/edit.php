<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Dealer $dealer
 * @var array $status
 * @var string $baseUrl
 */
$this->assign('title', 'Atur Perangkat · ' . $dealer->nama_dealer);
$autoLoginUrl = $baseUrl . '/player?token=' . $dealer->api_token;
$stateClass = ['playing' => 'ok', 'error' => 'err', 'offline' => 'off'];
?>
<div class="card">
  <div class="card-title">Informasi Dealer</div>
  <dl class="kv">
    <dt>Nama Dealer</dt><dd><strong><?= h($dealer->nama_dealer) ?></strong></dd>
    <dt>Kode Dealer AHM</dt><dd class="mono"><?= h($dealer->kode_dealer_ahm) ?> <span class="muted">(WMS <?= h($dealer->kode_dealer_wms) ?>)</span></dd>
    <dt>Wilayah / Kategori</dt><dd><?= h($dealer->nama_wilayah) ?> · <?= h($dealer->kategori_jaringan) ?> (<?= h($dealer->jenis) ?>)</dd>
    <dt>Status Player</dt><dd><span class="badge badge-<?= $stateClass[$status['state']] ?? 'off' ?>"><?= h($status['label']) ?></span> <span class="muted small"><?= h($status['relative']) ?><?= $status['heartbeat_at'] ? ' · ' . h($status['heartbeat_at']) : '' ?></span></dd>
    <dt>Video Aktif</dt><dd><?= h($dealer->current_video ?: '—') ?></dd>
    <dt>API Token</dt><dd class="mono"><?= h($dealer->api_token) ?></dd>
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
  <div class="card-title">Konfigurasi Perangkat</div>
  <div class="card-sub">Perubahan orientasi layar akan diterapkan otomatis di TV paling lambat 5 menit (saat sync/check) atau segera setelah heartbeat berikutnya.</div>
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
      <div class="hint">Menentukan jenis aplikasi yang dipakai di TV dealer ini.</div>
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
    <a href="/admin/dealers" class="btn btn-ghost">Kembali</a>
  </div>
  <?= $this->Form->end() ?>
</div>

<div class="card">
  <div class="card-title">Ganti Token</div>
  <div class="card-sub">Buat token baru bila token lama bocor. Perangkat yang memakai token lama harus login ulang dengan kode dealer atau URL auto-login baru.</div>
  <?= $this->Form->create(null, ['url' => '/admin/dealers/edit/' . $dealer->id, 'onsubmit' => "return confirm('Buat token baru? Perangkat lama harus login ulang.');"]) ?>
  <input type="hidden" name="action" value="regenerate_token">
  <button type="submit" class="btn btn-danger">Regenerate Token</button>
  <?= $this->Form->end() ?>
</div>
