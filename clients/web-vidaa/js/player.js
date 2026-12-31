/* Wahana Signage Player — ES5-safe untuk Hisense VIDAA / TV lama / Android WebView.
   Fitur: auto-login token permanen, orientasi via CSS transform,
   heartbeat 45 dtk, sync 5 mnt, Instant Streaming First (progressive streaming
   langsung dari stream_url), cache lokal dipakai bila sudah ada, background
   download non-blocking ke Filesystem untuk native Capacitor. */
(function (window, document) {
  'use strict';

  var CFG = window.SIGNAGE_CONFIG || {};
  var SERVER = String(CFG.serverUrl || '').replace(/\/+$/, '');
  var SYNC_MS = CFG.syncIntervalMs || 300000;
  var HB_MS = CFG.heartbeatIntervalMs || 45000;
  var DEBUG = !!CFG.debug;
  /* Batas aman blob XHR (Cache API/IndexedDB) agar RAM TV tidak penuh. */
  var MAX_BLOB_BYTES = (CFG.maxBlobBytes && CFG.maxBlobBytes > 0) ? CFG.maxBlobBytes : 100 * 1024 * 1024;

  function $(id) { return document.getElementById(id); }
  function log() {
    if (!DEBUG || !window.console) return;
    try { console.log.apply(console, arguments); } catch (e) {}
  }

  var isNative = false;
  try {
    isNative = !!(window.Capacitor && window.Capacitor.isNativePlatform && window.Capacitor.isNativePlatform());
  } catch (e) { isNative = false; }

  var el = {};
  var vid = { A: null, B: null };

  var S = {
    token: null,
    dealer: null,
    device: null,
    orientasi: 0,
    osType: 'vidaa_web',
    version: null,
    playlist: [],
    pending: null,
    idx: 0,
    active: null,          /* 'A' | 'B' */
    activeItem: null,
    attempt: null,
    sources: [],
    sourceIndex: 0,
    curObjectUrl: null,
    lastError: false,
    hbTimer: null,
    syncTimer: null,
    nextTimer: null,
    reconnectTimer: null,
    started: false,
    syncing: false,
    dlRun: 0,
    noCache: false,
    offline: false
  };

  /* ---------------- XHR helper ---------------- */
  function api(method, path, body, token, timeoutMs, cb) {
    var xhr = new XMLHttpRequest();
    var done = false;
    function finish(err, data) {
      if (done) return;
      done = true;
      cb(err, data);
    }
    try {
      xhr.open(method, SERVER + path, true);
      xhr.timeout = timeoutMs || 30000;
      if (token) xhr.setRequestHeader('X-Api-Token', token);
      if (body) xhr.setRequestHeader('Content-Type', 'application/json');
      xhr.setRequestHeader('Accept', 'application/json');
    } catch (e) {
      finish({ status: 0, network: true, message: 'XHR tidak didukung' });
      return;
    }
    xhr.onreadystatechange = function () {
      if (xhr.readyState !== 4) return;
      var data = null;
      try { data = JSON.parse(xhr.responseText); } catch (e) {}
      if (xhr.status >= 200 && xhr.status < 300 && data) {
        finish(null, data);
      } else if (xhr.status === 0) {
        finish({ status: 0, network: true, message: 'Tidak dapat terhubung ke server' });
      } else {
        finish({ status: xhr.status, message: (data && data.message) ? data.message : ('HTTP ' + xhr.status), data: data });
      }
    };
    xhr.ontimeout = function () { finish({ status: 0, network: true, message: 'Timeout' }); };
    xhr.onerror = function () { finish({ status: 0, network: true, message: 'Gangguan jaringan' }); };
    try { xhr.send(body ? JSON.stringify(body) : null); } catch (e) { finish({ status: 0, network: true, message: 'Gagal mengirim data' }); }
  }

  /* ---------------- UI helpers ---------------- */
  function showLogin(msg) {
    el.loginCard.style.display = 'block';
    el.statusCard.style.display = 'none';
    el.overlay.className = 'overlay';
    el.loginMsg.textContent = msg || '';
    try { el.kode.focus(); } catch (e) {}
  }
  function showStatus(text, sub, pct) {
    el.loginCard.style.display = 'none';
    el.statusCard.style.display = 'block';
    el.overlay.className = 'overlay';
    el.statusText.textContent = text || '';
    el.statusSub.textContent = sub || '';
    if (typeof pct === 'number' && pct >= 0) {
      el.progressWrap.style.display = 'block';
      el.progressBar.style.width = Math.max(0, Math.min(100, pct)) + '%';
    } else {
      el.progressWrap.style.display = 'none';
    }
  }
  function setStatusSub(sub, pct) {
    el.statusSub.textContent = sub || '';
    if (typeof pct === 'number') {
      el.progressWrap.style.display = 'block';
      el.progressBar.style.width = Math.max(0, Math.min(100, pct)) + '%';
    }
  }
  function hideOverlay() { el.overlay.className = 'overlay hidden'; }
  function updateHud(text) {
    el.hud.textContent = text;
    el.hud.style.display = 'block';
  }
  function clearHud() { el.hud.style.display = 'none'; }

  function applyOrientation() {
    var o = parseInt(S.orientasi, 10) || 0;
    el.stage.className = o === 90 ? 'rot-90' : (o === 270 ? 'rot-270' : '');
  }

  function extractUrlToken() {
    var q = window.location.search || '';
    var m = /[?&]token=([^&#]+)/.exec(q);
    if (!m) return null;
    var t = '';
    try { t = decodeURIComponent(m[1]); } catch (e) { t = m[1]; }
    if (t) {
      try {
        if (window.history && window.history.replaceState) {
          window.history.replaceState(null, '', window.location.pathname + window.location.hash);
        }
      } catch (e2) {}
    }
    return t || null;
  }

  /* ---------------- Auth ---------------- */
  function startWithToken() {
    var token = SigStore.getToken();
    if (!token) { showLogin(''); return; }
    showStatus('Menghubungkan ke server...', '');
    api('POST', '/api/login', { token: token }, null, 15000, function (err, data) {
      if (!err && data && data.success) {
        S.token = data.api_token || token;
        SigStore.setToken(S.token);
        onAuth(data, false);
        return;
      }
      if (err && err.network) {
        SigStore.getPlaylist(function (cached) {
          if (cached && cached.playlists) {
            S.token = token;
            onAuth(cached, true);
          } else {
            showLogin('Server tidak dapat dihubungi. Periksa jaringan lalu tekan Aktifkan kembali.');
            scheduleReconnect(token);
          }
        });
        return;
      }
      SigStore.clearToken();
      showLogin('Token perangkat tidak valid. Masukkan Kode Dealer / Kode TV.');
    });
  }

  function scheduleReconnect(token) {
    if (S.reconnectTimer) clearTimeout(S.reconnectTimer);
    S.reconnectTimer = setTimeout(function () {
      if (S.started) return;
      api('POST', '/api/login', { token: token }, null, 15000, function (err, data) {
        if (!err && data && data.success) {
          S.token = data.api_token || token;
          SigStore.setToken(S.token);
          onAuth(data, false);
        } else if (err && err.network) {
          scheduleReconnect(token);
        } else {
          SigStore.clearToken();
          showLogin('Token perangkat tidak valid. Masukkan Kode Dealer / Kode TV.');
        }
      });
    }, 30000);
  }

  function doLoginFromForm() {
    var kode = (el.kode.value || '').replace(/\s+/g, '');
    if (!kode) { el.loginMsg.textContent = 'Kode dealer / Kode TV wajib diisi.'; return; }
    el.loginBtn.disabled = true;
    el.loginMsg.textContent = '';
    api('POST', '/api/login', { kode: kode, kode_dealer_ahm: kode }, null, 20000, function (err, data) {
      el.loginBtn.disabled = false;
      if (!err && data && data.success) {
        S.token = data.api_token;
        SigStore.setToken(S.token);
        onAuth(data, false);
      } else if (err && err.network) {
        el.loginMsg.textContent = 'Tidak dapat terhubung ke server. Periksa koneksi internet TV.';
      } else {
        el.loginMsg.textContent = (err && err.message) ? err.message : 'Kode dealer / Kode TV tidak ditemukan.';
      }
    });
  }

  function onAuth(payload, offline) {
    S.offline = !!offline;
    S.dealer = payload.dealer || S.dealer;
    S.device = payload.device || S.device;
    S.orientasi = parseInt(payload.orientasi_layar, 10) || 0;
    S.osType = payload.os_type || S.osType;
    applyOrientation();
    if (!offline) SigStore.setPlaylist(payload);
    hideOverlay();
    startHeartbeat();
    startSync();
    requestWakeLock();
    var list = payload.playlists || [];
    var ver = payload.playlist_version || '';
    if (!S.started) {
      S.started = true;
      S.playlist = list;
      S.version = ver;
      prepareInitial();
    } else {
      applyUpdate(list, ver);
    }
  }

  function onTokenRevoked() {
    if (S.syncTimer) { clearInterval(S.syncTimer); S.syncTimer = null; }
    if (S.hbTimer) { clearInterval(S.hbTimer); S.hbTimer = null; }
    if (S.nextTimer) { clearTimeout(S.nextTimer); S.nextTimer = null; }
    S.dlRun++;
    S.token = null;
    S.started = false;
    S.version = null;
    S.pending = null;
    S.playlist = [];
    S.activeItem = null;
    S.lastError = false;
    SigStore.clearToken();
    stopActiveVideo();
    clearHud();
    showLogin('Token perangkat tidak valid lagi. Masukkan ulang Kode Dealer / Kode TV.');
  }

  /* ---------------- Sumber video ---------------- */
  function buildSources(item) {
    var out = [];
    if (!item) return out;
    /* stream_url (Google Drive API v3 direct) didahulukan agar TV tidak streaming lewat proxy server */
    if (item.stream_url) out.push(item.stream_url);
    if (item.proxy_url) out.push(item.proxy_url);
    if (item.fallback_url) out.push(item.fallback_url);
    return out;
  }

  function revokeUrl(u) {
    try { if (u && window.URL && URL.revokeObjectURL) URL.revokeObjectURL(u); } catch (e) {}
  }

  /* ---------------- Native (Capacitor) ---------------- */
  function fsPlugin() {
    try {
      if (window.Capacitor && window.Capacitor.Plugins && window.Capacitor.Plugins.Filesystem) {
        return window.Capacitor.Plugins.Filesystem;
      }
    } catch (e) {}
    return null;
  }
  function nativePath(item) { return 'videos/' + item.gdrive_file_id + '.mp4'; }

  function nativeAvailable(item, cb) {
    var fs = fsPlugin();
    if (!fs) { cb(false); return; }
    try {
      fs.stat({ directory: 'DATA', path: nativePath(item) }).then(
        function () { cb(true); },
        function () { cb(false); }
      );
    } catch (e) { cb(false); }
  }

  function nativeGetPlayUrl(item, cb) {
    var fs = fsPlugin();
    var fallback = buildSources(item)[0] || '';
    if (!fs) { cb(fallback, false, false); return; }
    try {
      fs.getUri({ directory: 'DATA', path: nativePath(item) }).then(function (res) {
        var uri = (res && res.uri) ? res.uri : '';
        if (!uri) { cb(fallback, false, false); return; }
        var webUri = uri;
        try { if (window.Capacitor.convertFileSrc) webUri = window.Capacitor.convertFileSrc(uri); } catch (e) {}
        cb(webUri, false, true);
      }, function () { cb(fallback, false, false); });
    } catch (e) { cb(fallback, false, false); }
  }

  function nativeDownload(item, onProgress, cb) {
    var fs = fsPlugin();
    var sources = buildSources(item);
    if (!fs || !sources.length) { cb('no_fs'); return; }
    var url = sources[0];
    var finalPath = nativePath(item);
    var canRename = typeof fs.rename === 'function';
    var tmpPath = canRename ? finalPath + '.part' : finalPath;
    var done = false;
    var handle = null;
    function cleanupListener() {
      if (!handle) return;
      try {
        var h = handle;
        if (typeof h.remove === 'function') h.remove();
        else if (h && typeof h.then === 'function') h.then(function (x) { try { if (x && x.remove) x.remove(); } catch (e) {} }, function () {});
      } catch (e) {}
      handle = null;
    }
    function finish(err) {
      if (done) return;
      done = true;
      cleanupListener();
      cb(err);
    }
    try {
      try {
        var l = fs.addListener('progress', function (ev) {
          if (onProgress && ev && ev.url === url) onProgress(ev.bytes || 0, ev.contentLength || 0);
        });
        if (l && typeof l.then === 'function') l.then(function (h) { handle = h; }, function () {});
        else handle = l;
      } catch (e2) {}
      fs.downloadFile({ url: url, path: tmpPath, directory: 'DATA', progress: true }).then(function () {
        if (!canRename) { finish(null); return; }
        try {
          fs.rename({ from: tmpPath, to: finalPath, directory: 'DATA', toDirectory: 'DATA' }).then(
            function () { finish(null); },
            function () {
              /* sebagian versi plugin butuh path relatif berbeda; anggap sukses bila file final ada */
              fs.stat({ directory: 'DATA', path: finalPath }).then(function () { finish(null); }, function () { finish('rename'); });
            }
          );
        } catch (e3) { finish('rename'); }
      }, function () { finish('network'); });
    } catch (e) { finish('network'); }
  }

  function nativeCleanup(keepKeys) {
    var fs = fsPlugin();
    if (!fs || typeof fs.readdir !== 'function') return;
    try {
      fs.readdir({ directory: 'DATA', path: 'videos' }).then(function (res) {
        var files = (res && res.files) ? res.files : [];
        for (var i = 0; i < files.length; i++) {
          var name = files[i];
          var key = name.replace(/\.mp4(\.part)?$/, '');
          if (keepKeys.indexOf(key) === -1) {
            try { fs.deleteFile({ directory: 'DATA', path: 'videos/' + name }); } catch (e) {}
          }
        }
      }, function () {});
    } catch (e) {}
  }

  function initNative() {
    if (!isNative) return;
    try {
      var ka = window.Capacitor.Plugins && window.Capacitor.Plugins.KeepAwake;
      if (ka && typeof ka.keepAwake === 'function') {
        var p = ka.keepAwake();
        if (p && p.then) p.then(function () {}, function () {});
      }
    } catch (e) {}
  }

  function requestWakeLock() {
    if (isNative) return;
    try {
      if (navigator.wakeLock && typeof navigator.wakeLock.request === 'function') {
        navigator.wakeLock.request('screen').then(function (lock) {
          try {
            lock.addEventListener('release', function () { setTimeout(requestWakeLock, 5000); });
          } catch (e) {}
        }, function () {});
      }
    } catch (e) {}
  }

  /* ---------------- Cache / download abstractions ---------------- */
  function itemAvailable(item, cb) {
    if (!item || !item.gdrive_file_id) { cb(false); return; }
    if (isNative) { nativeAvailable(item, cb); return; }
    SigVideoStore.has(item.gdrive_file_id, cb);
  }

  function itemSize(item) {
    if (!item) return 0;
    var v = parseInt(item.size || item.file_size || item.filesize, 10);
    return isNaN(v) ? 0 : v;
  }

  function itemTooLarge(item) {
    var size = itemSize(item);
    return size > 0 && size > MAX_BLOB_BYTES;
  }

  function canDownload(item) {
    /* Native Capacitor: unduh ke Filesystem (disk), di latar belakang.
       Non-native (browser TV / web): Instant Streaming First — jangan unduh
       blob XHR ke Cache API/IndexedDB agar RAM TV tidak penuh. */
    if (isNative) return true;
    return false;
  }

  function downloadItem(item, onProgress, cb) {
    if (isNative) { nativeDownload(item, onProgress, cb); return; }
    if (itemTooLarge(item)) { log('lewati cache blob > batas:', item.gdrive_file_id); cb('too_large'); return; }
    SigVideoStore.download(buildSources(item), item.gdrive_file_id, onProgress, function (err) {
      if (err === 'quota' || err === 'idb' || err === 'too_large') S.noCache = true;
      cb(err);
    });
  }

  function cleanupMedia() {
    var keys = [];
    for (var i = 0; i < S.playlist.length; i++) keys.push(String(S.playlist[i].gdrive_file_id));
    if (isNative) { nativeCleanup(keys); return; }
    try { SigVideoStore.cleanup(keys, function () {}); } catch (e) {}
  }

  /* Unduh item yang belum tersedia secara berurutan. onDone(cancelled).
     Non-blocking: tetap di latar, tayangan streaming tidak menunggu unduhan. */
  function downloadMissing(list, label, onDone) {
    var run = ++S.dlRun;
    var i = 0;
    function step() {
      if (run !== S.dlRun) { onDone(true); return; }
      if (i >= list.length) { onDone(false); return; }
      var item = list[i];
      i++;
      if (!item || !item.gdrive_file_id) { step(); return; }
      itemAvailable(item, function (avail) {
        if (run !== S.dlRun) { onDone(true); return; }
        if (avail || !canDownload(item)) { step(); return; }
        updateHud(label + ' (' + i + '/' + list.length + '): ' + (item.judul || 'video'));
        downloadItem(item, function (loaded, total) {
          if (run !== S.dlRun) return;
          var pct = total > 0 ? Math.round(loaded * 100 / total) : 0;
          updateHud(label + ' (' + i + '/' + list.length + '): ' + (item.judul || 'video') + (total > 0 ? ' ' + pct + '%' : ''));
        }, function (err) {
          if (run !== S.dlRun) return;
          if (err) log('download gagal:', item.gdrive_file_id, err);
          if (!err) afterDownloaded(item);
          step();
        });
      });
    }
    step();
  }

  /* Native: setelah unduhan item aktif selesai 100%, alihkan ke file lokal
     tanpa menghentikan tayangan streaming yang sedang berjalan. */
  function afterDownloaded(item) {
    if (!isNative || !item || !S.activeItem) return;
    if (String(S.activeItem.gdrive_file_id) !== String(item.gdrive_file_id)) return;
    if (!S.attempt || S.attempt.isLocal) return;
    switchActiveToLocal(item);
  }

  function switchActiveToLocal(item) {
    var prev = S.attempt;
    if (!prev || prev.isLocal) return;
    nativeGetPlayUrl(item, function (url, isObject, isLocal) {
      if (!isLocal || !url) return;
      if (S.attempt !== prev) return;
      var seekTo = 0;
      try { seekTo = prev.el.currentTime || 0; } catch (e) {}
      S.sourceIndex = 0;
      startVideo(url, null, true, seekTo);
    });
  }

  /* ---------------- Playlist & playback ---------------- */
  function prepareInitial() {
    if (!S.playlist.length) {
      showStatus('Belum ada video aktif', 'Layar menunggu playlist dari admin...');
      return;
    }
    /* Instant Streaming First: langsung putar tanpa menunggu unduhan 100%. */
    beginPlayback();
    startBackground();
  }

  function startBackground() {
    if (!S.playlist.length) { clearHud(); return; }
    /* Native: unduh semua item yang belum ada ke Filesystem di latar belakang.
       Web/non-native: canDownload() false → langsung selesai (streaming saja). */
    downloadMissing(S.playlist, 'Menyiapkan video', function () {
      clearHud();
    });
  }

  function beginPlayback() {
    hideOverlay();
    S.idx = 0;
    playCurrent();
  }

  function applyUpdate(list, ver) {
    if (!ver || ver === S.version) return;
    /* Instant Streaming First: playlist baru langsung dipakai & diputar.
       Unduhan background (native) berjalan di latar tanpa memblokir tayangan. */
    S.version = ver;
    S.playlist = list;
    if (S.nextTimer) { clearTimeout(S.nextTimer); S.nextTimer = null; }
    S.idx = 0;
    if (!S.playlist.length) {
      S.dlRun++;
      stopActiveVideo();
      clearHud();
      showStatus('Belum ada video aktif', 'Layar menunggu playlist dari admin...');
      return;
    }
    cleanupMedia();
    playCurrent();
    startBackground();
  }

  function stopActiveVideo() {
    if (S.active && vid[S.active]) {
      var v = vid[S.active];
      try {
        v.pause();
        v.removeAttribute('src');
        if (v.load) v.load();
      } catch (e) {}
      v.className = 'player-video';
    }
    S.active = null;
    S.attempt = null;
    if (S.curObjectUrl) { revokeUrl(S.curObjectUrl); S.curObjectUrl = null; }
  }

  function playCurrent() {
    if (!S.playlist.length) {
      showStatus('Belum ada video aktif', 'Layar menunggu playlist dari admin...');
      return;
    }
    if (S.idx >= S.playlist.length || S.idx < 0) S.idx = 0;
    var item = S.playlist[S.idx];
    S.activeItem = item;
    S.sources = buildSources(item);
    S.sourceIndex = 0;
    resolveSource(item, function (url, isObject, isLocal) {
      if (!url) { handleSourceError(); return; }
      /* Jika sumber diambil dari cache lokal, jangan majukan sourceIndex
         agar fallback berikutnya tetap stream_url. */
      if (!isObject && !isLocal) S.sourceIndex = 1;
      startVideo(url, isObject ? url : null, !!isLocal);
    });
  }

  function resolveSource(item, cb) {
    if (isNative) { nativeGetPlayUrl(item, cb); return; }
    try {
      SigVideoStore.getBlob(item.gdrive_file_id, function (err, blob) {
        if (blob && window.URL && URL.createObjectURL) {
          try { cb(URL.createObjectURL(blob), true, true); return; } catch (e) { log('createObjectURL gagal', e); }
        }
        cb(buildSources(item)[0] || '', false, false);
      });
    } catch (e) { cb(buildSources(item)[0] || '', false, false); }
  }

  function startVideo(url, objUrl, isLocal, seekTo) {
    if (!url) { handleSourceError(); return; }
    var targetName = S.active === 'A' ? 'B' : 'A';
    var v = vid[targetName];
    var attempt = { el: v, name: targetName, url: url, objUrl: objUrl || null, isLocal: !!isLocal, played: false, muted: false };
    S.attempt = attempt;

    try { v.className = 'player-video'; v.pause(); } catch (e) {}
    try {
      v.muted = false;
      try { v.preload = 'auto'; } catch (e0) {}
      v.src = url;
      if (v.load) v.load();
      if (seekTo && seekTo > 0.3) {
        try { v.currentTime = seekTo; } catch (e1) {}
      }
    } catch (e) {
      handleSourceError();
      return;
    }

    function tryPlay() {
      if (S.attempt !== attempt) return;
      var p;
      try { p = v.play(); } catch (e) { p = null; }
      if (p && typeof p.then === 'function') {
        p.then(function () {
          onPlaying(attempt);
        }, function (err) {
          if (S.attempt !== attempt) return;
          if (err && err.name === 'NotAllowedError' && !attempt.muted) {
            /* autoplay dengan suara diblokir: ulangi tanpa suara */
            attempt.muted = true;
            try { v.muted = true; } catch (e2) {}
            tryPlay();
          } else if (err && err.name === 'AbortError') {
            /* diabaikan: video lain sedang dimuat */
          } else {
            handleSourceError();
          }
        });
      }
      /* browser lama: play() void — status sukses dari event 'playing' */
    }
    attempt.tryPlay = tryPlay;
    tryPlay();
  }

  function onPlaying(attempt) {
    if (!attempt || attempt.played || S.attempt !== attempt) return;
    attempt.played = true;
    var v = attempt.el;
    var prevName = S.active;
    var prev = prevName ? vid[prevName] : null;
    if (prev && prev !== v) {
      try {
        prev.pause();
        prev.removeAttribute('src');
        if (prev.load) prev.load();
      } catch (e) {}
      prev.className = 'player-video';
    }
    v.className = 'player-video active';
    S.active = attempt.name;
    if (S.curObjectUrl && S.curObjectUrl !== attempt.objUrl) revokeUrl(S.curObjectUrl);
    S.curObjectUrl = attempt.objUrl || null;
    S.lastError = false;
    hideOverlay();
  }

  function handleSourceError() {
    var next = (S.sources && S.sourceIndex < S.sources.length) ? S.sources[S.sourceIndex++] : null;
    if (next) {
      startVideo(next, null);
      return;
    }
    S.attempt = null;
    S.lastError = true;
    scheduleNext(4000);
  }

  function scheduleNext(ms) {
    if (S.nextTimer) clearTimeout(S.nextTimer);
    S.nextTimer = setTimeout(function () {
      S.nextTimer = null;
      nextItem();
    }, ms);
  }

  function nextItem() {
    if (!S.playlist.length) {
      showStatus('Belum ada video aktif', 'Layar menunggu playlist dari admin...');
      return;
    }
    S.idx = (S.idx + 1) % S.playlist.length;
    playCurrent();
  }

  function bindVideo(v) {
    v.addEventListener('playing', function () {
      if (S.attempt && S.attempt.el === v) onPlaying(S.attempt);
    });
    v.addEventListener('ended', function () {
      if (S.active && vid[S.active] === v) nextItem();
    });
    v.addEventListener('error', function () {
      if (S.attempt && S.attempt.el === v) handleSourceError();
    });
  }

  /* ---------------- Heartbeat & sync ---------------- */
  function startHeartbeat() {
    if (S.hbTimer) clearInterval(S.hbTimer);
    S.hbTimer = setInterval(sendHeartbeat, HB_MS);
    setTimeout(sendHeartbeat, 1500);
  }

  function sendHeartbeat() {
    if (!S.token) return;
    var title = S.activeItem ? (S.activeItem.judul || '') : '';
    var status = S.lastError ? 'error' : 'playing';
    api('POST', '/api/heartbeat', { status: status, current_video: title }, S.token, 20000, function (err, data) {
      if (err) {
        if (err.status === 401) onTokenRevoked();
        return;
      }
      S.offline = false;
      if (data && data.playlist_version && data.playlist_version !== S.version) {
        syncNow();
      }
      if (data && typeof data.orientasi_layar !== 'undefined') {
        var o = parseInt(data.orientasi_layar, 10) || 0;
        if (o !== (parseInt(S.orientasi, 10) || 0)) {
          S.orientasi = o;
          applyOrientation();
        }
      }
    });
  }

  function startSync() {
    if (S.syncTimer) clearInterval(S.syncTimer);
    S.syncTimer = setInterval(syncNow, SYNC_MS);
    setTimeout(syncNow, 10000);
  }

  function syncNow() {
    if (!S.token || S.syncing) return;
    S.syncing = true;
    api('GET', '/api/sync', null, S.token, 20000, function (err, data) {
      S.syncing = false;
      if (err) {
        if (err.status === 401) onTokenRevoked();
        return;
      }
      if (!data || !data.success) return;
      S.offline = false;
      SigStore.setPlaylist(data);
      var o = parseInt(data.orientasi_layar, 10) || 0;
      if (o !== (parseInt(S.orientasi, 10) || 0)) {
        S.orientasi = o;
        applyOrientation();
      }
      if (S.started) applyUpdate(data.playlists || [], data.playlist_version || '');
    });
  }

  /* ---------------- Boot ---------------- */
  function registerServiceWorker() {
    if (isNative) return;
    if (!navigator.serviceWorker) return;
    try {
      navigator.serviceWorker.register('sw.js').then(function () {}, function () {});
    } catch (e) {}
  }

  function boot() {
    el.stage = $('stage');
    el.overlay = $('overlay');
    el.loginCard = $('loginCard');
    el.statusCard = $('statusCard');
    el.kode = $('kodeInput');
    el.loginBtn = $('loginBtn');
    el.loginMsg = $('loginMsg');
    el.statusText = $('statusText');
    el.statusSub = $('statusSub');
    el.progressWrap = $('progressWrap');
    el.progressBar = $('progressBar');
    el.hud = $('hud');
    vid.A = $('videoA');
    vid.B = $('videoB');

    try {
      if (window.SigVideoStore) window.SigVideoStore.maxBlobBytes = MAX_BLOB_BYTES;
    } catch (e) {}

    bindVideo(vid.A);
    bindVideo(vid.B);

    el.loginBtn.onclick = doLoginFromForm;
    el.kode.onkeydown = function (e) {
      e = e || window.event;
      if (e.keyCode === 13) doLoginFromForm();
    };

    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) requestWakeLock();
    });

    registerServiceWorker();
    initNative();

    var urlToken = extractUrlToken();
    if (urlToken) {
      showStatus('Aktivasi layar...', 'Menyimpan token otomatis');
      SigStore.setToken(urlToken, function () {
        SigStore.hydrate(startWithToken);
      });
    } else {
      SigStore.hydrate(startWithToken);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})(window, document);
