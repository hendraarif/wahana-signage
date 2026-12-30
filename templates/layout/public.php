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
<title><?= $this->fetch('title') ?> · Wahana Signage</title>
<style>
* { box-sizing: border-box; }
html, body { margin: 0; padding: 0; }
body {
  font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
  background: #f4f7fb;
  color: #1f2937;
  line-height: 1.7;
  font-size: 15px;
}
.site-header {
  background: linear-gradient(135deg, #111827 0%, #1e293b 65%, #0f172a 100%);
  color: #e5edf8;
  padding: 18px 20px;
  border-bottom: 3px solid #e11d48;
}
.site-header-inner {
  max-width: 920px;
  margin: 0 auto;
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  align-items: center;
  justify-content: space-between;
}
.brand {
  display: flex;
  align-items: center;
  gap: 10px;
  font-weight: 800;
  font-size: 17px;
  letter-spacing: .2px;
  color: #fff;
  text-decoration: none;
}
.brand-logo {
  width: 34px; height: 34px; border-radius: 10px;
  background: linear-gradient(135deg, #e11d48 0%, #f97316 100%);
  display: inline-flex; align-items: center; justify-content: center;
  font-weight: 800; color: #fff; font-size: 17px;
}
.site-nav { display: flex; flex-wrap: wrap; gap: 16px; font-size: 13.5px; }
.site-nav a { color: #cbd5e1; text-decoration: none; font-weight: 600; }
.site-nav a:hover, .site-nav a.active { color: #fff; text-decoration: underline; }
.page-wrap { max-width: 920px; margin: 28px auto 48px; padding: 0 20px; }
.doc-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 30px 34px;
  box-shadow: 0 10px 30px rgba(15, 23, 42, .07);
}
.doc-card h1 { margin: 0 0 6px; font-size: 27px; line-height: 1.3; color: #0f172a; }
.doc-meta { color: #64748b; font-size: 13px; margin: 0 0 22px; }
.doc-card h2 {
  font-size: 18px;
  margin: 28px 0 8px;
  padding-top: 18px;
  border-top: 1px solid #eef2f7;
  color: #0f172a;
}
.doc-card h2:first-of-type { border-top: 0; padding-top: 0; }
.doc-card h3 { font-size: 15.5px; margin: 18px 0 6px; color: #1e293b; }
.doc-card p { margin: 8px 0; }
.doc-card ul, .doc-card ol { margin: 8px 0 12px; padding-left: 22px; }
.doc-card li { margin: 5px 0; }
.doc-card a { color: #be123c; }
.callout {
  background: #fff7ed;
  border: 1px solid #fed7aa;
  border-left: 4px solid #f97316;
  border-radius: 8px;
  padding: 13px 16px;
  margin: 16px 0;
  font-size: 14px;
}
.callout strong { color: #9a3412; }
.toc {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 14px 18px;
  margin: 0 0 22px;
  font-size: 13.5px;
}
.toc strong { display: block; margin-bottom: 6px; color: #334155; }
.toc ul { margin: 0; padding-left: 18px; columns: 2; column-gap: 28px; }
.toc li { margin: 3px 0; break-inside: avoid; }
.toc a { color: #1d4ed8; text-decoration: none; }
.toc a:hover { text-decoration: underline; }
.site-footer {
  max-width: 920px;
  margin: 0 auto;
  padding: 0 20px 36px;
  color: #64748b;
  font-size: 12.5px;
  text-align: center;
}
.site-footer a { color: #475569; }
.hero { padding-bottom: 8px; }
.hero-kicker {
  display: inline-block;
  background: #eff6ff;
  color: #1d4ed8;
  border: 1px solid #bfdbfe;
  border-radius: 999px;
  padding: 4px 12px;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: .3px;
  text-transform: uppercase;
  margin-bottom: 12px;
}
.hero h1 { margin: 0 0 10px; font-size: 31px; line-height: 1.25; color: #0f172a; }
.hero .lead { font-size: 16px; color: #475569; margin: 0; }
.hero-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px; }
.btn {
  display: inline-block;
  padding: 10px 18px;
  border-radius: 9px;
  font-size: 14px;
  font-weight: 700;
  text-decoration: none;
  border: 1px solid transparent;
}
.btn-primary { background: linear-gradient(135deg, #e11d48 0%, #f97316 100%); color: #fff; }
.btn-primary:hover { opacity: .92; }
.btn-outline { border-color: #cbd5e1; color: #334155; background: #fff; }
.btn-outline:hover { background: #f8fafc; }
.section-title { margin: 30px 0 8px; font-size: 19px; color: #0f172a; }
.grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin: 12px 0 4px; }
.feature {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 15px 16px;
}
.feature h3 { margin: 0 0 6px; font-size: 15px; color: #0f172a; }
.feature p { margin: 0; font-size: 13.5px; color: #475569; }
.doc-card ol { padding-left: 22px; }
.cta-band {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 16px 18px;
  margin: 26px 0 8px;
}
.cta-band strong { color: #0f172a; }
.cta-band p { margin: 4px 0 0; font-size: 14px; color: #475569; }
@media (max-width: 720px) {
  .grid { grid-template-columns: 1fr; }
}
@media (max-width: 640px) {
  .doc-card { padding: 22px 18px; }
  .doc-card h1 { font-size: 23px; }
  .toc ul { columns: 1; }
}
</style>
</head>
<body>
<header class="site-header">
  <div class="site-header-inner">
    <a class="brand" href="/">
      <span class="brand-logo">W</span>
      <span>Wahana Signage</span>
    </a>
    <nav class="site-nav" aria-label="Navigasi utama">
      <a href="/">Beranda</a>
      <a href="/privacy-policy/">Kebijakan Privasi</a>
      <a href="/term_of_service/">Syarat &amp; Ketentuan</a>
    </nav>
  </div>
</header>
<main class="page-wrap">
  <article class="doc-card">
    <?= $this->fetch('content') ?>
  </article>
</main>
<footer class="site-footer">
  &copy; <?= date('Y') ?> Wahana Signage — Digital Signage Dealer Network.
  <a href="/">Beranda</a> ·
  <a href="/privacy-policy/">Kebijakan Privasi</a> ·
  <a href="/term_of_service/">Syarat &amp; Ketentuan</a>
</footer>
</body>
</html>
