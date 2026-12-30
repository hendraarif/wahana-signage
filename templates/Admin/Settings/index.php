<?php
/**
 * @var \App\View\AppView $this
 * @var string $apiKey
 */
$this->assign('title', 'Pengaturan');
?>
<div class="card">
  <div class="card-title">Google Drive API Key</div>
  <div class="card-sub">
    API Key dipakai untuk mengakses binary file Google Drive melalui Drive API v3
    (<code>https://www.googleapis.com/drive/v3/files/{FILE_ID}?alt=media&amp;key={API_KEY}</code>).
    Bila kosong, sistem memakai fallback <code>https://drive.google.com/uc?export=download&amp;id={FILE_ID}</code>.
  </div>
  <?= $this->Form->create(null, ['url' => '/admin/settings']) ?>
    <div class="field">
      <label for="gdrive-api-key">Google Drive API Key</label>
      <input type="text" name="gdrive_api_key" id="gdrive-api-key" class="input mono" value="<?= h($apiKey) ?>" placeholder="AIza..." autocomplete="off">
      <div class="hint">
        Buat di Google Cloud Console &rarr; APIs &amp; Services &rarr; Enable <strong>Google Drive API</strong> &rarr; Credentials &rarr; API key.
        File video harus dibagikan <em>Anyone with the link</em>.
      </div>
      <div class="hint">Status saat ini: <strong><?= $apiKey !== '' ? 'API Key terpasang (' . strlen($apiKey) . ' karakter)' : 'Belum diisi — memakai fallback link publik' ?></strong></div>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
    </div>
  <?= $this->Form->end() ?>
</div>

<div class="card">
  <div class="card-title">Contoh Format URL</div>
  <dl class="kv">
    <dt>Link sharing Drive</dt>
    <dd><div class="code-box">https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz/view?usp=sharing</div></dd>
    <dt>File ID</dt>
    <dd><div class="code-box">1AbCdEfGhIjKlMnOpQrStUvWxYz</div></dd>
    <dt>Stream (API v3)</dt>
    <dd><div class="code-box">https://www.googleapis.com/drive/v3/files/1AbCdEfGhIjKlMnOpQrStUvWxYz?alt=media&amp;key=<?= $apiKey !== '' ? h($apiKey) : '{API_KEY}' ?></div></dd>
    <dt>Stream (fallback)</dt>
    <dd><div class="code-box">https://drive.google.com/uc?export=download&amp;id=1AbCdEfGhIjKlMnOpQrStUvWxYz</div></dd>
  </dl>
</div>
