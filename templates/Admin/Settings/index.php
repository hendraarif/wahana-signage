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
    Folder tujuan di Google Drive Anda. Untuk akun Gmail/Google One gunakan <strong>OAuth2 akun Google</strong> (memakai kuota Drive akun tersebut); Service Account hanya mendukung folder <strong>Shared Drive</strong> (Google Workspace).
  </div>
  <?= $this->Form->create(null, ['url' => '/admin/settings']) ?>
    <div class="field">
      <label for="gdrive-upload-folder-id">ID Folder Google Drive Tujuan Upload</label>
      <input type="text" name="gdrive_upload_folder_id" id="gdrive-upload-folder-id" class="input mono" value="<?= h($folderId) ?>" placeholder="<?= h(\App\Service\GoogleDriveService::DEFAULT_FOLDER_ID) ?>" autocomplete="off">
      <div class="hint">
        Ambil ID folder dari URL Google Drive: <code>https://drive.google.com/drive/folders/FOLDER_ID</code>.
        Untuk <strong>OAuth2</strong> cukup gunakan folder My Drive milik akun yang diotorisasi; untuk <strong>Service Account</strong> folder wajib berada di Shared Drive dan email Service Account ditambahkan sebagai Content manager/Manager.
        File hasil upload otomatis di-set <em>Anyone with the link</em> agar bisa diputar player.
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
  <div class="card-title">Status Kredensial Google Drive</div>
  <dl class="kv">
    <dt>Metode aktif</dt>
    <dd>
      <?php if ($saStatus['mode'] === 'oauth'): ?>
        <span class="badge badge-ok">OAuth2 Akun Google</span>
        <?php if ($saStatus['email'] !== ''): ?>
          <span class="mono small"><?= h($saStatus['email']) ?></span>
        <?php else: ?>
          <span class="small muted">Akun Google terhubung</span>
        <?php endif; ?>
      <?php elseif ($saStatus['mode'] === 'service_account'): ?>
        <span class="badge badge-warn">Service Account</span>
        <span class="mono small"><?= h($saStatus['email']) ?></span>
        <div class="small muted">Service Account hanya bisa upload ke Shared Drive (Google Workspace), bukan My Drive.</div>
      <?php elseif ($saStatus['mode'] === 'oauth_pending'): ?>
        <span class="badge badge-warn">OAuth belum diotorisasi</span>
        <div class="small muted">File <code>config/google-oauth-client.json</code> terdeteksi. Jalankan <code>php bin/cake.php google:authorize</code> di server.</div>
      <?php else: ?>
        <span class="badge badge-err">Belum ada</span>
      <?php endif; ?>
    </dd>
    <dt>File OAuth Client</dt>
    <dd>
      <span class="mono small">config/google-oauth-client.json</span> —
      <?php if ($saStatus['oauth_client_exists']): ?>
        <?= $saStatus['oauth_client_valid'] ? 'ada &amp; valid' : 'ada, tetapi format tidak dikenali' ?>
      <?php else: ?>
        belum ada
      <?php endif; ?>
    </dd>
    <dt>Token OAuth</dt>
    <dd>
      <span class="mono small">config/google-oauth-token.json</span> —
      <?= $saStatus['oauth_token_exists'] ? 'terisi (refresh token tersimpan)' : 'belum ada' ?>
    </dd>
    <dt>Service Account</dt>
    <dd>
      <span class="mono small">config/google-service-account.json</span> —
      <?php if ($saStatus['service_account_exists']): ?>
        <?= $saStatus['service_account_valid'] ? 'ada &amp; valid' : 'ada, tetapi JSON tidak valid' ?>
      <?php else: ?>
        belum ada
      <?php endif; ?>
    </dd>
  </dl>
  <div class="hint" style="margin-top:8px;">
    <strong>Opsi A — OAuth2 akun Google pemilik folder My Drive (disarankan untuk Gmail / Google One):</strong>
    <ol class="help-card" style="margin-top:6px;">
      <li>Di Google Cloud Console (project yang sama dengan Service Account), aktifkan <strong>Google Drive API</strong>, buka <strong>OAuth consent screen</strong> (tipe External, tambahkan akun Google Anda sebagai test user, tambahkan scope <code>.../auth/drive</code>).</li>
      <li>Buat <strong>OAuth Client ID</strong> tipe <strong>Desktop app</strong>, unduh JSON-nya, lalu simpan di server sebagai <code>config/google-oauth-client.json</code> (sudah masuk <code>.gitignore</code>, jangan di-commit).</li>
      <li>Jalankan <code>php bin/cake.php google:authorize</code> di server, buka URL yang tampil, login sebagai pemilik folder, lalu tempelkan kode/URL redirect yang muncul.</li>
      <li>Token akan disimpan di <code>config/google-oauth-token.json</code> (sudah masuk <code>.gitignore</code>). Folder tujuan cukup folder My Drive milik akun tersebut.</li>
    </ol>
    <strong>Opsi B — Service Account (hanya untuk Shared Drive Google Workspace):</strong>
    <ol class="help-card" style="margin-top:6px;">
      <li>Buat Service Account di Google Cloud Console, aktifkan <strong>Google Drive API</strong>, lalu buat key JSON dan simpan sebagai <code>config/google-service-account.json</code>.</li>
      <li>Buat Shared Drive di Google Workspace, tambahkan email Service Account sebagai anggota (<strong>Content manager</strong> atau <strong>Manager</strong>), lalu buat folder tujuan di Shared Drive tersebut.</li>
      <li>Salin ID folder Shared Drive dan tempel di kolom <strong>ID Folder Google Drive Tujuan Upload</strong> di atas, lalu simpan.</li>
      <li>Pastikan kebijakan sharing Shared Drive mengizinkan <em>Anyone with the link</em> (Viewer) agar file hasil upload dapat diputar player.</li>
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
