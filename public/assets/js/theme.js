/*
 * Penentu tema (light/dark). Dimuat di <head> secara sinkron agar halaman
 * langsung tampil dengan tema yang benar (tanpa kedip). Pilihan pengguna
 * disimpan di localStorage; bila belum memilih, mengikuti pengaturan sistem.
 */
(function () {
  'use strict';
  var KEY = 'karirku-theme';
  var root = document.documentElement;
  var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

  function stored() {
    try { var v = localStorage.getItem(KEY); return v === 'dark' || v === 'light' ? v : null; } catch (e) { return null; }
  }
  function system() { return mq && mq.matches ? 'dark' : 'light'; }
  function apply(t) {
    root.setAttribute('data-bs-theme', t);
    var m = document.querySelector('meta[name="theme-color"]');
    if (m) { m.setAttribute('content', t === 'dark' ? '#0a1426' : '#f4f7fb'); }
  }

  apply(stored() || system());

  window.KarirTheme = {
    get: function () { return root.getAttribute('data-bs-theme') || 'light'; },
    set: function (t) {
      try { localStorage.setItem(KEY, t); } catch (e) { /* penyimpanan diblokir: tetap berlaku untuk halaman ini */ }
      apply(t);
    },
    toggle: function () { this.set(this.get() === 'dark' ? 'light' : 'dark'); }
  };

  if (mq && mq.addEventListener) {
    mq.addEventListener('change', function () { if (!stored()) { apply(system()); } });
  }
})();
