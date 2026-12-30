<?php
/**
 * @var \App\View\AppView $this
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $this->fetch('title') ?> · Wahana Digital Signage</title>
<style>
* { box-sizing: border-box; }
html, body { margin: 0; padding: 0; height: 100%; }
body {
  font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
  background: radial-gradient(1200px 600px at 15% 10%, #1e293b 0%, #0b1220 55%, #070b14 100%);
  color: #e7eef8;
  font-size: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  min-height: 100vh;
  padding: 20px;
}
.login-card {
  width: 100%;
  max-width: 400px;
  background: rgba(17, 26, 46, .92);
  border: 1px solid #223150;
  border-radius: 18px;
  padding: 32px 28px 28px;
  box-shadow: 0 24px 60px rgba(0, 0, 0, .45);
}
.login-brand { text-align: center; margin-bottom: 22px; }
.brand-logo {
  width: 54px; height: 54px; border-radius: 15px; margin: 0 auto 12px;
  background: linear-gradient(135deg, #e11d48 0%, #f97316 100%);
  display: flex; align-items: center; justify-content: center;
  font-weight: 800; font-size: 25px; color: #fff;
  box-shadow: 0 8px 24px rgba(225, 29, 72, .4);
}
.login-brand h1 { font-size: 19px; margin: 0 0 4px; }
.login-brand p { margin: 0; color: #8ea3c2; font-size: 12.5px; }
.field { margin-bottom: 14px; }
.field label { display: block; font-weight: 600; font-size: 12.5px; margin-bottom: 5px; color: #c8d6ea; }
.field input {
  width: 100%; padding: 11px 12px; border-radius: 9px;
  border: 1px solid #223150; background: #0b1220; color: #e7eef8; font-size: 14px;
}
.field input:focus { outline: 2px solid rgba(56, 189, 248, .45); border-color: #38bdf8; }
.btn {
  display: inline-flex; align-items: center; justify-content: center;
  padding: 11px 16px; border-radius: 9px; border: 0; cursor: pointer;
  font-size: 14px; font-weight: 700; color: #fff;
  background: linear-gradient(135deg, #e11d48, #ef4444); font-family: inherit;
}
.btn:hover { filter: brightness(1.08); }
.btn-block { width: 100%; margin-top: 6px; }
.message { padding: 10px 12px; border-radius: 9px; margin-bottom: 14px; font-size: 13px; cursor: pointer; }
.message.error { background: rgba(239, 68, 68, .13); border: 1px solid rgba(239, 68, 68, .4); color: #fca5a5; }
.message.success { background: rgba(34, 197, 94, .13); border: 1px solid rgba(34, 197, 94, .4); color: #86efac; }
.login-foot { text-align: center; margin-top: 18px; font-size: 11.5px; color: #64748b; }
</style>
</head>
<body>
<div class="login-card">
  <div class="login-brand">
    <div class="brand-logo">W</div>
    <h1>Wahana Digital Signage</h1>
    <p>Panel Admin · promosi-dev.wahanaartha.com</p>
  </div>
  <?= $this->Flash->render() ?>
  <?= $this->fetch('content') ?>
  <div class="login-foot">Khusus administrator · Digital Signage 113 dealer</div>
</div>
</body>
</html>
