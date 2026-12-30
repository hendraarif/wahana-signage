/* Penyimpanan token & data kecil secara permanen:
   localStorage + Cookie (10 tahun) + IndexedDB (kv). ES5-safe. */
(function (window, document) {
  'use strict';

  var TOKEN_KEY = 'signage_token';
  var PLAYLIST_KEY = 'signage_playlist';
  var IDB_NAME = 'signage_kv';
  var IDB_STORE = 'kv';
  var COOKIE_MAX_AGE = 315360000; /* 10 tahun (detik) */
  var mem = {};

  function lsGet(k) {
    try { return window.localStorage.getItem(k); } catch (e) { return mem['ls:' + k] || null; }
  }
  function lsSet(k, v) {
    mem['ls:' + k] = v;
    try { window.localStorage.setItem(k, v); } catch (e) {}
  }
  function lsDel(k) {
    delete mem['ls:' + k];
    try { window.localStorage.removeItem(k); } catch (e) {}
  }

  function cookieGet(name) {
    var parts = document.cookie ? document.cookie.split('; ') : [];
    for (var i = 0; i < parts.length; i++) {
      var idx = parts[i].indexOf('=');
      if (idx > -1 && parts[i].substring(0, idx) === name) {
        try { return decodeURIComponent(parts[i].substring(idx + 1)); } catch (e) { return parts[i].substring(idx + 1); }
      }
    }
    return null;
  }
  function cookieSet(name, value, maxAge) {
    document.cookie = name + '=' + encodeURIComponent(value) + '; max-age=' + maxAge + '; path=/; SameSite=Lax';
  }
  function cookieDel(name) {
    document.cookie = name + '=; max-age=0; path=/';
  }

  function openKv(cb) {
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
  function idbSet(key, value, cb) {
    openKv(function (db) {
      if (!db) { if (cb) cb(); return; }
      try {
        var tx = db.transaction(IDB_STORE, 'readwrite');
        tx.objectStore(IDB_STORE).put(value, key);
        tx.oncomplete = function () { db.close(); if (cb) cb(); };
        tx.onerror = function () { db.close(); if (cb) cb(); };
      } catch (e) { db.close(); if (cb) cb(); }
    });
  }
  function idbGet(key, cb) {
    openKv(function (db) {
      if (!db) { cb(null); return; }
      try {
        var tx = db.transaction(IDB_STORE, 'readonly');
        var req = tx.objectStore(IDB_STORE).get(key);
        req.onsuccess = function () { var v = req.result; db.close(); cb(v === undefined ? null : v); };
        req.onerror = function () { db.close(); cb(null); };
      } catch (e) { db.close(); cb(null); }
    });
  }
  function idbDel(key) {
    openKv(function (db) {
      if (!db) return;
      try {
        var tx = db.transaction(IDB_STORE, 'readwrite');
        tx.objectStore(IDB_STORE).delete(key);
        tx.oncomplete = function () { db.close(); };
      } catch (e) { db.close(); }
    });
  }

  var Store = {
    getToken: function () {
      return lsGet(TOKEN_KEY) || cookieGet(TOKEN_KEY) || mem['token'] || null;
    },
    setToken: function (token, cb) {
      mem['token'] = token;
      lsSet(TOKEN_KEY, token);
      cookieSet(TOKEN_KEY, token, COOKIE_MAX_AGE);
      idbSet('token', token, cb);
    },
    clearToken: function () {
      delete mem['token'];
      lsDel(TOKEN_KEY);
      cookieDel(TOKEN_KEY);
      idbDel('token');
      lsDel(PLAYLIST_KEY);
      idbDel('playlist');
    },
    /* Ambil token dari IndexedDB bila localStorage/cookie kosong (pemulihan). */
    hydrate: function (cb) {
      idbGet('token', function (v) {
        if (v && typeof v === 'string' && !Store.getToken()) {
          mem['token'] = v;
          lsSet(TOKEN_KEY, v);
          cookieSet(TOKEN_KEY, v, COOKIE_MAX_AGE);
        }
        cb();
      });
    },
    setPlaylist: function (payload, cb) {
      var json = '';
      try { json = JSON.stringify(payload); } catch (e) { json = ''; }
      if (json) {
        lsSet(PLAYLIST_KEY, json);
        idbSet('playlist', json, cb);
      } else if (cb) { cb(); }
    },
    getPlaylist: function (cb) {
      var raw = lsGet(PLAYLIST_KEY);
      if (raw) {
        try { cb(JSON.parse(raw)); return; } catch (e) {}
      }
      idbGet('playlist', function (v) {
        if (!v) { cb(null); return; }
        try { cb(JSON.parse(v)); } catch (e) { cb(null); }
      });
    },
    setKv: function (key, value, cb) { lsSet('kv:' + key, String(value)); idbSet('kv:' + key, value, cb); },
    getKv: function (key, cb) {
      var v = lsGet('kv:' + key);
      if (v !== null) { cb(v); return; }
      idbGet('kv:' + key, function (val) { cb(val === null ? null : String(val)); });
    }
  };

  window.SigStore = Store;
})(window, document);
