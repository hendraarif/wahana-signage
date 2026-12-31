<?php
/**
 * @var \App\View\AppView $this
 * @var array $rows
 * @var array $wilayahList
 * @var string $q
 * @var string $wilayah
 * @var string $baseUrl
 * @var \Cake\I18n\DateTime $now
 */

$this->assign('title', 'Perangkat Dealer');
?>
<div class="card">
  <div class="card-title">Dealer &amp; Perangkat TV</div>
  <div class="card-sub">Satu dealer dapat memiliki beberapa TV. Klik <strong>Atur</strong> untuk mengelola daftar TV, menambah TV baru, serta mengatur orientasi dan token per TV.</div>
  <form method="get" action="/admin/dealers" class="toolbar" style="margin-bottom:0;">
    <input type="text" name="q" value="<?= h($q) ?>" class="input" placeholder="Cari nama / kode dealer / kode TV...">
    <select name="wilayah" class="input">
      <option value="">Semua Wilayah</option>
      <?php foreach ($wilayahList as $w): ?>
        <option value="<?= h($w) ?>"<?= $wilayah === $w ? ' selected' : '' ?>><?= h($w) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary">Cari</button>
    <a href="/admin/dealers" class="btn btn-ghost">Reset</a>
    <span class="muted small" style="margin-left:auto;"><?= count($rows) ?> dealer ditampilkan</span>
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
      <th>Jumlah TV</th>
      <th>Status TV</th>
      <th>Aksi</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $row): $d = $row['dealer']; ?>
    <tr>
      <td class="mono muted"><?= (int)$d->no_urut ?></td>
      <td class="dealer-name"><?= h($d->nama_dealer) ?></td>
      <td class="mono"><?= h($d->kode_dealer_ahm) ?><div class="muted small">WMS <?= h($d->kode_dealer_wms) ?></div></td>
      <td><?= h($d->nama_wilayah) ?></td>
      <td><?= h($d->kategori_jaringan) ?> <span class="muted small">(<?= h($d->jenis) ?>)</span></td>
      <td><span class="badge badge-blue"><?= (int)$row['device_count'] ?> TV</span></td>
      <td>
        <?php if ($row['online_count'] > 0): ?>
          <span class="badge badge-ok"><?= (int)$row['online_count'] ?>/<?= (int)$row['device_count'] ?> Online</span>
        <?php else: ?>
          <span class="badge badge-off">0/<?= (int)$row['device_count'] ?> Offline</span>
        <?php endif; ?>
        <?php if ($row['error_count'] > 0): ?>
          <span class="badge badge-err"><?= (int)$row['error_count'] ?> Error</span>
        <?php endif; ?>
      </td>
      <td class="actions">
        <a class="btn btn-sm btn-primary" href="/admin/dealers/edit/<?= (int)$d->id ?>">Atur</a>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
