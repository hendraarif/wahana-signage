<?php
/**
 * @var \App\View\AppView $this
 * @var iterable $dealers
 * @var array $wilayahList
 * @var string $q
 * @var string $wilayah
 * @var string $baseUrl
 * @var \Cake\I18n\DateTime $now
 */
use App\Service\DealerStatus;

$this->assign('title', 'Perangkat Dealer');
$stateClass = ['playing' => 'ok', 'error' => 'err', 'offline' => 'off'];
?>
<div class="card">
  <div class="card-title">Konfigurasi Perangkat &amp; Orientasi Layar</div>
  <div class="card-sub">Atur orientasi layar (0° horizontal, 90°/270° untuk TV horizontal yang dipasang vertikal) dan tipe OS/player tiap dealer.</div>
  <form method="get" action="/admin/dealers" class="toolbar" style="margin-bottom:0;">
    <input type="text" name="q" value="<?= h($q) ?>" class="input" placeholder="Cari nama / kode / tipe TV...">
    <select name="wilayah" class="input">
      <option value="">Semua Wilayah</option>
      <?php foreach ($wilayahList as $w): ?>
        <option value="<?= h($w) ?>"<?= $wilayah === $w ? ' selected' : '' ?>><?= h($w) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Cari</button>
    <a href="/admin/dealers" class="btn btn-ghost">Reset</a>
    <span class="muted small" style="margin-left:auto;"><?= count($dealers) ?> dealer ditampilkan</span>
  </form>
</div>

<div class="table-wrap">
<table class="table">
  <thead>
    <tr>
      <th>#</th>
      <th>Dealer</th>
      <th>Kode</th>
      <th>Wilayah</th>
      <th>Kategori</th>
      <th>Tipe TV</th>
      <th>OS / Player</th>
      <th>Orientasi</th>
      <th>Status</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($dealers as $d): $st = DealerStatus::evaluate($d->last_heartbeat, $d->status_player, $now); ?>
    <tr>
      <td class="mono muted"><?= (int)$d->no_urut ?></td>
      <td class="dealer-name"><?= h($d->nama_dealer) ?></td>
      <td class="mono"><?= h($d->kode_dealer_ahm) ?><div class="muted small">WMS <?= h($d->kode_dealer_wms) ?></div></td>
      <td><?= h($d->nama_wilayah) ?></td>
      <td><?= h($d->kategori_jaringan) ?> <span class="muted small">(<?= h($d->jenis) ?>)</span></td>
      <td><?= h($d->tipe_tv ?: '—') ?></td>
      <td>
        <span class="badge <?= $d->os_type === 'vidaa_web' ? 'badge-blue' : ($d->os_type === 'android_tv' ? 'badge-warn' : 'badge-off') ?>"><?= h($d->os_type) ?></span>
      </td>
      <td><?= (int)$d->orientasi_layar ?>°</td>
      <td><span class="badge badge-<?= $stateClass[$st['state']] ?? 'off' ?>"><?= h($st['label']) ?></span></td>
      <td class="actions">
        <a class="btn btn-sm btn-primary" href="/admin/dealers/edit/<?= (int)$d->id ?>">Atur</a>
        <button type="button" class="btn btn-sm btn-outline copy-btn" data-copy="<?= h($baseUrl . '/player?token=' . $d->api_token) ?>" data-label="Copy URL">Copy URL</button>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
