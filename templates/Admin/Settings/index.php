<?php
/**
 * @var \App\View\AppView $this
 * @var string $apiKey
 * @var string $folderId
 * @var array{exists:bool,email:string,valid_json:bool} $saStatus
 */
$this->assign('title', 'Pengaturan');
?>
<div class="card">
  <div class="card-title">Google Drive — Service Account &amp; Folder Tujuan Upload</div>
  <div class="card-sub">
    Fitur <strong>Proses &amp; Upload Video ke Google Drive</strong> memakai Service Account untuk mengunduh sumber dan mengunggah hasil kompresi.
    Folder tujuan default: <code><?= h(\App\Service\GoogleDriveService::DEFAULT_FOLDER_ID) ?></code>.
  </div>
  <?= $this->Form->create(null, ['url' => '/admin/settings']) ?>
    <div class="field">
      <label for="gdrive-upload-folder-id">ID Folder Google Drive Tujuan Upload</label>
      <input type="text" name="gdrive_upload_folder_id" id="gdrive-upload-folder-id" class="input mono" value="<?= h($folderId) ?>" placeholder="<?= h(\App\Service\GoogleDriveService::DEFAULT_FOLDER_ID) ?>" autocomplete="off">
      <div class="hint">
        Ambil dari URL folder Google Drive: <code>https://drive.google.com/drive/folders/FOLDER_ID</code>.
        Bagikan folder ke email Service Account sebagai <strong>Editor</strong>.
      </div>
    </div>
    <div class="field">
      <label for="gdrive-api-key">Google Drive API Key</label>
      <input type="text" name="gdrive_api_key" id="gdrive-api-key" class="input mono" value="<?= h($apiKey) ?>" placeholder="AIza..." autocomplete="off">
      <div class="hint">
        Dipakai player untuk streaming binary file Google Drive via Drive API v3
        (<code>https://www.googleapis.com/drive/v3/files/{FILE_ID}?alt=media&amp;key={API_KEY}</code>).
        Bila kosong, sistem memakai fallback <code>https://drive.google.com/uc?export=download&amp;id={FILE_ID}</code>.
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
  <div class="card-title">Status Kredensial Google Service Account</div>
  <dl class="kv">
    <dt>File kredensial</dt>
    <dd><div class="code-box">config/google-service-account.json</div></dd>
    <dt>Status file</dt>
    <dd>
      <?php if ($saStatus['exists'] && $saStatus['valid_json']): ?>
        <span class="badge badge-ok">Terpasang &amp; valid</span>
      <?php elseif ($saStatus['exists']): ?>
        <span class="badge badge-warn">Ada, tetapi JSON tidak valid</span>
      <?php else: ?>
        <span class="badge badge-err">Belum ada</span>
      <?php endif; ?>
    </dd>
    <dt>Email Service Account</dt>
    <dd>
      <?php if ($saStatus['email'] !== ''): ?>
        <span class="mono"><?= h($saStatus['email']) ?></span>
      <?php else: ?>
        <span class="muted">— (belum tersedia)</span>
      <?php endif; ?>
    </dd>
  </dl>
  <div class="hint" style="margin-top:8px;">
    Langkah setup:
    <ol class="help-card" style="margin-top:6px;">
      <li>Buat Service Account di Google Cloud Console, aktifkan <strong>Google Drive API</strong>, lalu buat key JSON.</li>
      <li>Simpan file JSON di server sebagai <code>config/google-service-account.json</code> (sudah masuk <code>.gitignore</code>, jangan di-commit).</li>
      <li>Bagikan folder Google Drive tujuan ke email Service Account di atas dengan akses <strong>Editor</strong>.</li>
    </ol>
  </div>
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
