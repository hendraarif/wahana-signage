/* Cache video lokal: Cache API (bila tersedia di secure context) + fallback IndexedDB blob.
   Semua fungsi callback-style agar kompatibel dengan browser TV lama (ES5). */
(function (window) {
  'use strict';

  var CACHE_NAME = 'signage-videos-v1';
  var CACHE_PREFIX = 'https://signage.local/video/';
  var IDB_NAME = 'signage_media';
  var IDB_STORE = 'videos';

  function cacheKey(key) { return CACHE_PREFIX + encodeURIComponent(key); }

  function hasCacheApi() {
    try {
      return !!(window.caches && typeof window.caches.open === 'function' && typeof window.Response === 'function');
    } catch (e) { return false; }
  }

  function cacheOpen(cb) {
    try {
      window.caches.open(CACHE_NAME).then(
        function (cache) { cb(cache); },
        function () { cb(null); }
      );
    } catch (e) { cb(null); }
  }

  function openMedia(cb) {
    if (!window.indexedDB) { cb(null); return; }
    try {
      var req = window.indexedDB.open(IDB_NAME, 1);
      req.onupgradeneeded = function () {
        try { if (!req.result.objectStoreNames.contains(IDB_STORE)) req.result.createObjectStore(IDB_STORE); } catch (e) {}
      };
      req.onsuccess = function () { cb(req.result); };
      req.onerror = function () { cb(null); };
      req.onblocked = function () { cb(null); };
    } catch (e) { cb(null); }
  }

  function idbGet(key, cb) {
    openMedia(function (db) {
      if (!db) { cb(null); return; }
      try {
        var tx = db.transaction(IDB_STORE, 'readonly');
        var req = tx.objectStore(IDB_STORE).get(key);
        req.onsuccess = function () { var v = req.result; db.close(); cb(v === undefined ? null : v); };
        req.onerror = function () { db.close(); cb(null); };
      } catch (e) { try { db.close(); } catch (e2) {} cb(null); }
    });
  }

  function idbHas(key, cb) {
    openMedia(function (db) {
      if (!db) { cb(false); return; }
      try {
        var tx = db.transaction(IDB_STORE, 'readonly');
        var store = tx.objectStore(IDB_STORE);
        if (typeof store.getKey === 'function') {
          var req = store.getKey(key);
          req.onsuccess = function () { db.close(); cb(req.result !== undefined && req.result !== null); };
          req.onerror = function () { db.close(); cb(false); };
        } else {
          var req2 = store.get(key);
          req2.onsuccess = function () { db.close(); cb(req2.result !== undefined && req2.result !== null); };
          req2.onerror = function () { db.close(); cb(false); };
        }
      } catch (e) { try { db.close(); } catch (e2) {} cb(false); }
    });
  }

  function idbPut(key, blob, cb) {
    openMedia(function (db) {
      if (!db) { cb('idb'); return; }
      try {
        var tx = db.transaction(IDB_STORE, 'readwrite');
        tx.objectStore(IDB_STORE).put(blob, key);
        tx.oncomplete = function () { db.close(); cb(null); };
        tx.onerror = function () {
          var err = tx.error && tx.error.name === 'QuotaExceededError' ? 'quota' : 'idb';
          db.close();
          cb(err);
        };
        tx.onabort = function () { db.close(); cb('quota'); };
      } catch (e) {
        try { db.close(); } catch (e2) {}
        cb('idb');
      }
    });
  }

  function idbDel(key) {
    openMedia(function (db) {
      if (!db) return;
      try {
        var tx = db.transaction(IDB_STORE, 'readwrite');
        tx.objectStore(IDB_STORE).delete(key);
        tx.oncomplete = function () { db.close(); };
      } catch (e) { try { db.close(); } catch (e2) {} }
    });
  }

  function cacheDel(key) {
    if (!hasCacheApi()) return;
    cacheOpen(function (cache) {
      if (!cache) return;
      try { cache.delete(cacheKey(key)); } catch (e) {}
    });
  }

  function cacheHas(key, cb) {
    if (!hasCacheApi()) { idbHas(key, cb); return; }
    cacheOpen(function (cache) {
      if (!cache) { idbHas(key, cb); return; }
      try {
        cache.match(cacheKey(key)).then(
          function (resp) { if (resp) cb(true); else idbHas(key, cb); },
          function () { idbHas(key, cb); }
        );
      } catch (e) { idbHas(key, cb); }
    });
  }

  function cacheGetBlob(key, cb) {
    if (!hasCacheApi()) { idbGet(key, cb); return; }
    cacheOpen(function (cache) {
      if (!cache) { idbGet(key, cb); return; }
      try {
        cache.match(cacheKey(key)).then(
          function (resp) {
            if (!resp) { idbGet(key, cb); return; }
            resp.blob().then(
              function (blob) { cb(blob); },
              function () { idbGet(key, cb); }
            );
          },
          function () { idbGet(key, cb); }
        );
      } catch (e) { idbGet(key, cb); }
    });
  }

  function cachePut(key, blob, cb) {
    if (!hasCacheApi()) { idbPut(key, blob, cb); return; }
    cacheOpen(function (cache) {
      if (!cache) { idbPut(key, blob, cb); return; }
      try {
        var resp = new window.Response(blob, { headers: { 'Content-Type': 'video/mp4' } });
        cache.put(cacheKey(key), resp).then(
          function () { cb(null); },
          function () { idbPut(key, blob, cb); }
        );
      } catch (e) { idbPut(key, blob, cb); }
    });
  }

  function xhrDownload(url, onProgress, cb, maxBytes) {
    var xhr = new XMLHttpRequest();
    var finished = false;
    var abortReason = 'aborted';
    function done(err, blob) {
      if (finished) return;
      finished = true;
      cb(err, blob);
    }
    try {
      xhr.open('GET', url, true);
      xhr.responseType = 'blob';
      xhr.timeout = 0;
    } catch (e) { done('network'); return; }
    xhr.onprogress = function (ev) {
      /* Lindungi RAM TV: batalkan bila ukuran file melewati batas (default 100 MB). */
      if (maxBytes > 0 && ev.lengthComputable && ev.total > maxBytes) {
        abortReason = 'too_large';
        try { xhr.abort(); } catch (e) {}
        done('too_large');
        return;
      }
      if (!onProgress) return;
      var total = ev.lengthComputable ? ev.total : 0;
      /* onProgress boleh return false untuk membatalkan (mis. kuota penuh) */
      if (onProgress(ev.loaded, total) === false) {
        abortReason = 'quota';
        try { xhr.abort(); } catch (e) {}
        done('quota');
      }
    };
    xhr.onload = function () {
      if (xhr.status >= 200 && xhr.status < 300) {
        var blob = xhr.response;
        if (!blob || !blob.size) { done('network'); return; }
        if (maxBytes > 0 && blob.size > maxBytes) { done('too_large'); return; }
        done(null, blob);
      } else {
        done('http_' + xhr.status);
      }
    };
    xhr.onerror = function () { done('network'); };
    xhr.ontimeout = function () { done('network'); };
    xhr.onabort = function () { done(abortReason); };
    try { xhr.send(); } catch (e) { done('network'); }
  }

  var Store = {
    /* Batas ukuran blob XHR yang boleh diunduh ke Cache API/IndexedDB (default 100 MB). */
    maxBlobBytes: 100 * 1024 * 1024,

    hasCacheApi: hasCacheApi,

    has: function (key, cb) { cacheHas(String(key), cb); },

    getBlob: function (key, cb) { cacheGetBlob(String(key), cb); },

    saveBlob: function (key, blob, cb) { cachePut(String(key), blob, cb || function () {}); },

    deleteBlob: function (key) { cacheDel(String(key)); idbDel(String(key)); },

    /* Estimasi kuota storage browser (navigator.storage.estimate). */
    estimate: function (cb) {
      try {
        if (navigator.storage && typeof navigator.storage.estimate === 'function') {
          navigator.storage.estimate().then(
            function (est) { cb({ quota: est.quota || 0, usage: est.usage || 0 }); },
            function () { cb(null); }
          );
        } else { cb(null); }
      } catch (e) { cb(null); }
    },

    /* Unduh dari daftar URL (dicoba berurutan) lalu simpan ke cache lokal.
       cb(err|string, info) dengan info {fromCache:bool} */
    download: function (urls, key, onProgress, cb) {
      var list = [];
      for (var i = 0; i < urls.length; i++) { if (urls[i]) list.push(urls[i]); }
      if (!list.length) { cb('no_url'); return; }
      var maxBytes = parseInt(Store.maxBlobBytes, 10) || 0;
      if (maxBytes <= 0) maxBytes = 100 * 1024 * 1024;
      var idx = 0;
      var settled = false;
      function finish(err, info) {
        if (settled) return;
        settled = true;
        cb(err, info);
      }

      function tryNext(lastErr) {
        if (settled) return;
        if (idx >= list.length) { finish(lastErr || 'network'); return; }
        var url = list[idx++];
        /* Estimasi kuota fresh tiap file; sisakan 10% ruang bebas. */
        Store.estimate(function (est) {
          var limit = 0;
          if (est && est.quota > 0) limit = est.quota * 0.9 - est.usage;
          xhrDownload(url, function (loaded, total) {
            if (onProgress) onProgress(loaded, total);
            if (limit > 0 && total > 0 && total > limit) return false;
            return true;
          }, function (err, blob) {
            if (settled) return;
            if (err) {
              if (err === 'quota') { finish('quota'); return; }
              if (err === 'too_large') { finish('too_large'); return; }
              tryNext(err);
              return;
            }
            if (blob.size > maxBytes) { finish('too_large'); return; }
            if (limit > 0 && blob.size > limit) { finish('quota'); return; }
            Store.saveBlob(key, blob, function (saveErr) {
              if (saveErr) { finish(saveErr); return; }
              finish(null, { fromCache: true, size: blob.size });
            });
          }, maxBytes);
        });
      }
      tryNext(null);
    },

    /* Hapus video yang tidak ada di daftar keepKeys. */
    cleanup: function (keepKeys, cb) {
      var keep = {};
      for (var i = 0; i < keepKeys.length; i++) keep[String(keepKeys[i])] = true;

      function sweepIdb() {
        openMedia(function (db) {
          if (!db) { if (cb) cb(); return; }
          try {
            var tx = db.transaction(IDB_STORE, 'readwrite');
            var store = tx.objectStore(IDB_STORE);
            var req = store.openCursor();
            req.onsuccess = function () {
              var cur = req.result;
              if (!cur) return;
              if (!keep[String(cur.key)]) { try { cur.delete(); } catch (e) {} }
              cur.continue();
            };
            tx.oncomplete = function () { db.close(); if (cb) cb(); };
            tx.onerror = function () { db.close(); if (cb) cb(); };
          } catch (e) { try { db.close(); } catch (e2) {} if (cb) cb(); }
        });
      }

      if (!hasCacheApi()) { sweepIdb(); return; }
      cacheOpen(function (cache) {
        if (!cache) { sweepIdb(); return; }
        try {
          cache.keys().then(function (reqs) {
            var jobs = [];
            for (var j = 0; j < reqs.length; j++) {
              var u = reqs[j].url || String(reqs[j]);
              if (u.indexOf(CACHE_PREFIX) !== 0) continue;
              var k = '';
              try { k = decodeURIComponent(u.substring(CACHE_PREFIX.length)); } catch (e) { k = u.substring(CACHE_PREFIX.length); }
              if (!keep[k]) jobs.push(cache.delete(reqs[j]));
            }
            if (!jobs.length) { sweepIdb(); return; }
            var left = jobs.length;
            function oneDone() { left--; if (left <= 0) sweepIdb(); }
            for (var m = 0; m < jobs.length; m++) {
              try { jobs[m].then(oneDone, oneDone); } catch (e) { oneDone(); }
            }
          }, function () { sweepIdb(); });
        } catch (e) { sweepIdb(); }
      });
    }
  };

  window.SigVideoStore = Store;
})(window);
