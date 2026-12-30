<?php
/**
 * @var \App\View\AppView $this
 * @var array $currentUser
 */
$controller = (string)$this->request->getParam('controller');
$active = function (string $name) use ($controller): string {
    return strcasecmp($controller, $name) === 0 ? ' active' : '';
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $this->fetch('title') ?> · Wahana Digital Signage</title>
<style>
:root {
  --bg: #0b1220;
  --panel: #111a2e;
  --panel-2: #16223a;
  --border: #223150;
  --text: #e7eef8;
  --muted: #8ea3c2;
  --accent: #e11d48;
  --accent-2: #fb7185;
  --ok: #22c55e;
  --warn: #f59e0b;
  --err: #ef4444;
  --blue: #38bdf8;
  --radius: 12px;
}
* { box-sizing: border-box; }
html, body { margin: 0; padding: 0; }
body {
  font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
  background: var(--bg);
  color: var(--text);
  font-size: 14px;
  line-height: 1.5;
}
a { color: var(--blue); text-decoration: none; }
a:hover { text-decoration: underline; }
.app { display: flex; min-height: 100vh; }
.sidebar {
  width: 232px;
  flex-shrink: 0;
  background: linear-gradient(180deg, #0f172a 0%, #0b1326 100%);
  border-right: 1px solid var(--border);
  display: flex;
  flex-direction: column;
  padding: 18px 14px;
  position: sticky;
  top: 0;
  height: 100vh;
}
.brand { display: flex; align-items: center; gap: 10px; padding: 4px 6px 18px; border-bottom: 1px solid var(--border); margin-bottom: 14px; }
.brand-logo {
  width: 38px; height: 38px; border-radius: 10px;
  background: linear-gradient(135deg, var(--accent) 0%, #f97316 100%);
  display: flex; align-items: center; justify-content: center;
  font-weight: 800; font-size: 18px; color: #fff; flex-shrink: 0;
  box-shadow: 0 4px 14px rgba(225, 29, 72, .35);
}
.brand-name { font-weight: 700; font-size: 15px; letter-spacing: .2px; }
.brand-sub { font-size: 11px; color: var(--muted); }
.nav { display: flex; flex-direction: column; gap: 4px; flex: 1; }
.nav-item {
  display: block; padding: 10px 12px; border-radius: 9px;
  color: #b6c6de; font-weight: 500; transition: background .15s, color .15s;
}
.nav-item:hover { background: rgba(148, 163, 184, .1); color: #fff; text-decoration: none; }
.nav-item.active { background: rgba(225, 29, 72, .16); color: #fff; box-shadow: inset 3px 0 0 var(--accent); }
.sidebar-foot { border-top: 1px solid var(--border); padding-top: 10px; font-size: 13px; }
.main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.topbar {
  display: flex; align-items: center; justify-content: space-between; gap: 12px;
  padding: 14px 26px;
  background: rgba(11, 18, 32, .85);
  border-bottom: 1px solid var(--border);
  position: sticky; top: 0; z-index: 20;
  backdrop-filter: blur(6px);
}
.page-title { font-size: 18px; margin: 0; font-weight: 700; }
.topbar-right { display: flex; align-items: center; gap: 10px; }
.user-chip { font-size: 12px; color: var(--muted); background: var(--panel); border: 1px solid var(--border); padding: 4px 10px; border-radius: 999px; }
.logout-form { display: inline; margin: 0; }
.content { padding: 22px 26px 60px; max-width: 1500px; width: 100%; }
.card { background: var(--panel); border: 1px solid var(--border); border-radius: var(--radius); padding: 18px; margin-bottom: 18px; }
.card-title { font-size: 15px; font-weight: 700; margin: 0 0 10px; }
.card-sub { color: var(--muted); font-size: 13px; margin: -4px 0 12px; }
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 12px; margin-bottom: 18px; }
.stat-card { background: var(--panel); border: 1px solid var(--border); border-radius: var(--radius); padding: 14px 16px; }
.stat-label { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; }
.stat-value { font-size: 28px; font-weight: 800; margin-top: 4px; }
.stat-sub { font-size: 11px; color: var(--muted); margin-top: 2px; }
.stat-online .stat-value { color: var(--ok); }
.stat-offline .stat-value { color: #94a3b8; }
.stat-error .stat-value { color: var(--err); }
.badge { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; letter-spacing: .2px; white-space: nowrap; }
.badge-ok { background: rgba(34, 197, 94, .16); color: #4ade80; border: 1px solid rgba(34, 197, 94, .35); }
.badge-err { background: rgba(239, 68, 68, .16); color: #f87171; border: 1px solid rgba(239, 68, 68, .35); }
.badge-off { background: rgba(148, 163, 184, .14); color: #94a3b8; border: 1px solid rgba(148, 163, 184, .3); }
.badge-blue { background: rgba(56, 189, 248, .14); color: #7dd3fc; border: 1px solid rgba(56, 189, 248, .35); }
.badge-warn { background: rgba(245, 158, 11, .15); color: #fbbf24; border: 1px solid rgba(245, 158, 11, .35); }
.table-wrap { overflow-x: auto; border: 1px solid var(--border); border-radius: var(--radius); background: var(--panel); }
table.table { width: 100%; border-collapse: collapse; font-size: 13px; }
.table th {
  text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase;
  letter-spacing: .5px; color: var(--muted); background: var(--panel-2);
  border-bottom: 1px solid var(--border); white-space: nowrap;
}
.table td { padding: 10px 12px; border-bottom: 1px solid rgba(34, 49, 80, .55); vertical-align: middle; }
.table tbody tr:last-child td { border-bottom: 0; }
.table tbody tr:hover { background: rgba(148, 163, 184, .04); }
.mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
.small { font-size: 11.5px; }
.muted { color: var(--muted); }
.dealer-name { font-weight: 600; }
.actions { white-space: nowrap; }
.actions .btn { margin-right: 4px; }
.btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 6px;
  padding: 8px 14px; border-radius: 8px; border: 1px solid transparent;
  font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none;
  transition: filter .15s, background .15s; line-height: 1.2; font-family: inherit;
}
.btn:hover { text-decoration: none; filter: brightness(1.1); }
.btn-sm { padding: 5px 9px; font-size: 11.5px; border-radius: 7px; }
.btn-primary { background: linear-gradient(135deg, var(--accent), #ef4444); color: #fff; }
.btn-outline { background: transparent; border-color: var(--border); color: var(--text); }
.btn-outline:hover { background: rgba(148, 163, 184, .1); }
.btn-ghost { background: var(--panel-2); border-color: var(--border); color: var(--text); }
.btn-danger { background: rgba(239, 68, 68, .14); border-color: rgba(239, 68, 68, .4); color: #fca5a5; }
.btn-block { width: 100%; padding: 11px 14px; font-size: 14px; }
.btn:disabled { opacity: .55; cursor: not-allowed; }
.toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 14px; }
.input, select.input, textarea.input {
  background: var(--bg); border: 1px solid var(--border); color: var(--text);
  border-radius: 8px; padding: 8px 11px; font-size: 13px; font-family: inherit; width: 100%;
}
.input:focus { outline: 2px solid rgba(56, 189, 248, .45); outline-offset: 1px; border-color: var(--blue); }
.toolbar .input { width: auto; min-width: 220px; }
.field { margin-bottom: 14px; }
.field > label, .input > label { display: block; font-weight: 600; font-size: 12.5px; margin-bottom: 5px; color: #c8d6ea; }
.field .hint { font-size: 11.5px; color: var(--muted); margin-top: 4px; }
.field .error-message, .error-message { color: #fca5a5; font-size: 12px; margin-top: 4px; }
.form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0 18px; }
.form-actions { display: flex; gap: 8px; align-items: center; margin-top: 6px; flex-wrap: wrap; }
.message { padding: 11px 14px; border-radius: 10px; margin-bottom: 14px; font-size: 13px; cursor: pointer; border: 1px solid transparent; }
.message.success { background: rgba(34, 197, 94, .13); border-color: rgba(34, 197, 94, .4); color: #86efac; }
.message.error { background: rgba(239, 68, 68, .13); border-color: rgba(239, 68, 68, .4); color: #fca5a5; }
.message.warning { background: rgba(245, 158, 11, .13); border-color: rgba(245, 158, 11, .4); color: #fcd34d; }
.message.info { background: rgba(56, 189, 248, .13); border-color: rgba(56, 189, 248, .4); color: #7dd3fc; }
.message.hidden { display: none; }
.help-card ol { margin: 8px 0 0; padding-left: 20px; color: #c3d1e5; }
.help-card li { margin-bottom: 6px; }
.help-card code, .card code { background: rgba(148, 163, 184, .14); padding: 1px 6px; border-radius: 5px; font-size: 12px; color: #e2e8f0; word-break: break-all; }
.code-box { background: #0a1020; border: 1px solid var(--border); border-radius: 9px; padding: 10px 12px; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; color: #a5f3fc; word-break: break-all; }
.preview-box { background: #0a1020; border: 1px dashed var(--border); border-radius: 9px; padding: 10px 12px; font-size: 12px; word-break: break-all; color: #a5f3fc; margin-top: 8px; }
.inline-form { display: inline; margin: 0; }
.kv { display: grid; grid-template-columns: 160px 1fr; gap: 6px 12px; font-size: 13px; }
.kv dt { color: var(--muted); }
.kv dd { margin: 0; }
@media (max-width: 960px) {
  .sidebar { width: 100%; height: auto; position: static; flex-direction: row; align-items: center; padding: 10px 12px; gap: 10px; }
  .brand { border: 0; padding: 0; margin: 0; }
  .brand-sub { display: none; }
  .nav { flex-direction: row; flex-wrap: wrap; }
  .sidebar-foot { display: none; }
  .app { flex-direction: column; }
  .content { padding: 16px 14px 50px; }
  .topbar { padding: 10px 14px; }
}
</style>
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-logo">W</div>
      <div>
        <div class="brand-name">Wahana Signage</div>
        <div class="brand-sub">promosi-dev.wahanaartha.com</div>
      </div>
    </div>
    <nav class="nav">
      <a href="/admin" class="nav-item<?= $active('Dashboard') ?>">Live Monitoring</a>
      <a href="/admin/playlists" class="nav-item<?= $active('Playlists') ?>">Playlist Google Drive</a>
      <a href="/admin/dealers" class="nav-item<?= $active('Dealers') ?>">Perangkat Dealer</a>
      <a href="/admin/settings" class="nav-item<?= $active('Settings') ?>">Pengaturan</a>
    </nav>
    <div class="sidebar-foot">
      <a href="/player/" target="_blank" rel="noopener" class="nav-item">Buka Player &#8599;</a>
    </div>
  </aside>
  <div class="main">
    <header class="topbar">
      <h1 class="page-title"><?= $this->fetch('title') ?></h1>
      <div class="topbar-right">
        <span class="user-chip"><?= h($currentUser['nama'] ?? $currentUser['username'] ?? 'Admin') ?></span>
        <?= $this->Form->create(null, ['url' => '/admin/logout', 'class' => 'logout-form']) ?>
        <button type="submit" class="btn btn-ghost btn-sm">Keluar</button>
        <?= $this->Form->end() ?>
      </div>
    </header>
    <main class="content">
      <?= $this->Flash->render() ?>
      <?= $this->fetch('content') ?>
    </main>
  </div>
</div>
<script>
(function () {
  function copyToClipboard(text, done) {
    function fallback() {
      var ta = document.createElement('textarea');
      ta.value = text;
      ta.style.position = 'fixed';
      ta.style.top = '-1000px';
      ta.style.opacity = '0';
      document.body.appendChild(ta);
      ta.focus();
      ta.select();
      var ok = false;
      try { ok = document.execCommand('copy'); } catch (e) {}
      document.body.removeChild(ta);
      done(ok);
    }
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(function () { done(true); }, fallback);
    } else {
      fallback();
    }
  }
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest ? ev.target.closest('.copy-btn') : null;
    if (!btn) return;
    ev.preventDefault();
    var text = btn.getAttribute('data-copy') || '';
    var original = btn.getAttribute('data-label') || btn.textContent;
    copyToClipboard(text, function (ok) {
      btn.textContent = ok ? 'Tersalin!' : 'Gagal menyalin';
      btn.classList.add(ok ? 'btn-ok' : 'btn-err');
      setTimeout(function () {
        btn.textContent = original;
        btn.classList.remove('btn-ok', 'btn-err');
      }, 1600);
    });
  });
})();
</script>
</body>
</html>
