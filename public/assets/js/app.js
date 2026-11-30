/*
 * KarirKu — interaksi sisi klien. Tanpa inline-script (kompatibel CSP "script-src 'self'").
 *  - Toggle tema, toast flash (SweetAlert2)
 *  - Konfirmasi persetujuan via SweetAlert2: <form data-confirm="..."> atau <button data-confirm="...">
 *      data-confirm-title, data-confirm-btn, data-confirm-tone="danger|accent|primary",
 *      data-confirm-icon, data-confirm-input="note|password" (menulis ke input tersembunyi bernama sama)
 *  - Cegah kirim ganda, tampil/sembunyi sandi, baris berkas dinamis, validasi ukuran berkas.
 */
(function () {
  'use strict';

  var hasSwal = typeof window.Swal !== 'undefined';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* ---------------------------------------------------------------- tema */
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-theme-toggle]') && window.KarirTheme) { window.KarirTheme.toggle(); }
  });

  /* ---------------------------------------------------------------- flash */
  var flash = $('#flash-data');
  if (flash && hasSwal) {
    ['error', 'warning', 'success', 'info'].some(function (type) {
      var msg = flash.getAttribute('data-' + type);
      if (!msg) { return false; }
      window.Swal.fire({
        toast: true, position: 'top-end', icon: type, title: msg,
        showConfirmButton: false, timer: type === 'error' || type === 'warning' ? 8000 : 4500, timerProgressBar: true,
        didOpen: function (t) {
          t.addEventListener('mouseenter', window.Swal.stopTimer);
          t.addEventListener('mouseleave', window.Swal.resumeTimer);
        }
      });
      return true;
    });
  }

  /* ---------------------------------------------------------------- kirim form + konfirmasi */
  var bypass = new WeakSet();

  function lockForm(form, submitter) {
    if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') { return; }
    // Ditunda agar nilai tombol pengirim sudah terbaca browser sebelum dinonaktifkan.
    setTimeout(function () {
      $$('button[type="submit"], input[type="submit"]', form).forEach(function (b) {
        b.disabled = true;
        b.setAttribute('data-locked', '1');
      });
      if (submitter && submitter.tagName === 'BUTTON' && !submitter.querySelector('.spinner-border')) {
        submitter.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>');
      }
    }, 30);
  }

  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) { return; }
    $$('[data-locked]').forEach(function (b) {
      b.disabled = false;
      b.removeAttribute('data-locked');
      var s = b.querySelector('.spinner-border');
      if (s) { s.remove(); }
    });
  });

  function submitNow(form, submitter) {
    bypass.add(form);
    if (typeof form.requestSubmit === 'function') {
      try { form.requestSubmit(submitter || undefined); return; } catch (err) { /* jatuh ke cara lama */ }
    }
    if (submitter && submitter.name) {
      var h = document.createElement('input');
      h.type = 'hidden'; h.name = submitter.name; h.value = submitter.value;
      form.appendChild(h);
    }
    bypass.delete(form);
    form.submit();
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!(form instanceof HTMLFormElement) || e.defaultPrevented) { return; }

    if (bypass.has(form)) { bypass.delete(form); lockForm(form, e.submitter); return; }

    var src = null;
    if (e.submitter && e.submitter.hasAttribute('data-confirm')) { src = e.submitter; }
    else if (form.hasAttribute('data-confirm')) { src = form; }
    if (!src) { lockForm(form, e.submitter); return; }

    e.preventDefault();
    var d = src.dataset;
    var submitter = e.submitter;

    if (!hasSwal) {
      if (window.confirm(d.confirm)) { submitNow(form, submitter); }
      return;
    }

    var tone = d.confirmTone || 'primary';
    var opts = {
      title: d.confirmTitle || 'Apakah Anda yakin?',
      text: d.confirm,
      icon: d.confirmIcon || (tone === 'danger' ? 'warning' : 'question'),
      showCancelButton: true,
      confirmButtonText: d.confirmBtn || 'Ya, lanjutkan',
      cancelButtonText: 'Batal',
      reverseButtons: true,
      focusCancel: tone === 'danger',
      customClass: { confirmButton: tone === 'danger' ? 'swal-danger' : (tone === 'accent' ? 'swal-accent' : '') }
    };

    if (d.confirmInput === 'note') {
      opts.input = 'textarea';
      opts.inputLabel = d.confirmInputLabel || 'Catatan untuk pelamar (opsional)';
      opts.inputPlaceholder = 'Tulis catatan singkat...';
      opts.inputAttributes = { maxlength: '1000' };
    } else if (d.confirmInput === 'password') {
      opts.input = 'password';
      opts.inputLabel = d.confirmInputLabel || 'Masukkan password Anda untuk konfirmasi';
      opts.inputAttributes = { autocomplete: 'current-password' };
      opts.inputValidator = function (v) { return v ? undefined : 'Password wajib diisi.'; };
    }

    window.Swal.fire(opts).then(function (res) {
      if (!res.isConfirmed) { return; }
      if (d.confirmInput) {
        var field = form.querySelector('[name="' + d.confirmInput + '"]');
        if (field) { field.value = res.value || ''; }
      }
      submitNow(form, submitter);
    });
  });

  /* ---------------------------------------------------------------- tampil/sembunyi sandi */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-toggle-password]');
    if (!btn) { return; }
    var input = $(btn.getAttribute('data-toggle-password'));
    if (!input) { return; }
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    var i = btn.querySelector('i');
    if (i) { i.className = show ? 'bi bi-eye-slash' : 'bi bi-eye'; }
    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
  });

  /* ---------------------------------------------------------------- filter otomatis */
  document.addEventListener('change', function (e) {
    var el = e.target;
    if (el.matches && el.matches('[data-autosubmit]') && el.form) { el.form.submit(); }
  });

  /* ---------------------------------------------------------------- ukuran berkas */
  document.addEventListener('change', function (e) {
    var el = e.target;
    if (!el.matches || !el.matches('input[type="file"][data-max-kb]') || !el.files || !el.files[0]) { return; }
    var maxKb = parseInt(el.getAttribute('data-max-kb'), 10) || 0;
    if (maxKb && el.files[0].size > maxKb * 1024) {
      el.value = '';
      var msg = 'Ukuran berkas maksimal ' + (maxKb >= 1024 ? (maxKb / 1024) + ' MB' : maxKb + ' KB') + '.';
      if (hasSwal) { window.Swal.fire({ icon: 'warning', title: 'Berkas terlalu besar', text: msg, confirmButtonText: 'Mengerti' }); }
      else { window.alert(msg); }
    }
  });

  /* ---------------------------------------------------------------- pilihan peran pada pendaftaran */
  var roleRadios = $$('input[name="role"][data-role-radio]');
  function syncRole() {
    var cur = roleRadios.filter(function (r) { return r.checked; })[0];
    if (!cur) { return; }
    $$('[data-role-only]').forEach(function (el) {
      var on = el.getAttribute('data-role-only') === cur.value;
      el.classList.toggle('d-none', !on);
      $$('input', el).forEach(function (i) { i.disabled = !on; });
    });
    $$('[data-role-label]').forEach(function (el) {
      el.textContent = cur.value === 'company' ? 'Nama penanggung jawab' : 'Nama lengkap';
    });
  }
  if (roleRadios.length) {
    roleRadios.forEach(function (r) { r.addEventListener('change', syncRole); });
    syncRole();
  }

  /* ---------------------------------------------------------------- berkas persyaratan dinamis (form lowongan) */
  var docs = $('#docs-list');
  if (docs) {
    var tpl = $('#doc-row-tpl');
    var addBtn = $('#doc-add');
    var max = parseInt(docs.getAttribute('data-max') || '10', 10);

    var reindex = function () {
      var rows = $$('.doc-row', docs);
      rows.forEach(function (row, i) {
        $$('[data-name]', row).forEach(function (inp) {
          inp.name = 'docs[' + i + '][' + inp.getAttribute('data-name') + ']';
        });
      });
      if (addBtn) { addBtn.disabled = rows.length >= max; }
      var empty = $('#docs-empty');
      if (empty) { empty.classList.toggle('d-none', rows.length > 0); }
    };

    if (addBtn && tpl) {
      addBtn.addEventListener('click', function () {
        if ($$('.doc-row', docs).length >= max) { return; }
        docs.appendChild(tpl.content.cloneNode(true));
        reindex();
        var last = docs.lastElementChild;
        var f = last && last.querySelector('input[data-name="label"]');
        if (f) { f.focus(); }
      });
    }
    docs.addEventListener('click', function (e) {
      var rm = e.target.closest('[data-doc-remove]');
      if (rm) { rm.closest('.doc-row').remove(); reindex(); }
    });
    reindex();
  }

  /* ---------------------------------------------------------------- "Saya bukan robot" */
  $$('[data-captcha]').forEach(function (box) {
    var form = box.closest('form');
    if (!form) { return; }
    var check = $('[data-captcha-check]', box);
    var tokenInput = $('[data-captcha-token]', box);
    var label = $('[data-captcha-label]', box);
    var hint = $('[data-captcha-hint]', box);
    var icon = $('.captcha-mark i', box);
    var csrf = $('input[type="hidden"][name^="csrf"]', form);
    var submits = $$('button[type="submit"], input[type="submit"]', form);
    var busy = false, expiry = null;

    function setState(state, text, hintText) {
      box.setAttribute('data-state', state);
      label.textContent = text;
      if (hint && hintText) { hint.textContent = hintText; }
      icon.className = 'bi ' + (state === 'ok' ? 'bi-patch-check-fill' : state === 'loading' ? 'bi-hourglass-split' : state === 'error' ? 'bi-exclamation-triangle-fill' : 'bi-shield-check');
    }
    function gate(open) {
      submits.forEach(function (b) { b.disabled = !open; if (open) { b.removeAttribute('data-locked'); } });
    }
    function reset(hintText) {
      clearTimeout(expiry);
      tokenInput.value = '';
      check.checked = false;
      check.disabled = false;
      busy = false;
      setState('idle', 'Saya bukan robot', hintText || 'Centang kotak ini untuk melanjutkan.');
      gate(false);
    }

    check.addEventListener('change', function () {
      if (!check.checked) { if (!busy && !tokenInput.value) { return; } reset(); return; }
      if (busy || tokenInput.value) { return; }
      busy = true;
      setState('loading', 'Memverifikasi…', 'Mohon tunggu sebentar.');
      var fd = new FormData();
      if (csrf) { fd.append(csrf.name, csrf.value); }
      fetch(box.getAttribute('data-url'), {
        method: 'POST', body: fd, credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
      }).then(function (r) {
        if (!r.ok) { throw r; }
        return r.json();
      }).then(function (d) {
        setTimeout(function () {
          tokenInput.value = d.token || 'off';
          check.disabled = true;
          busy = false;
          setState('ok', 'Terverifikasi', 'Verifikasi selesai. Anda dapat melanjutkan.');
          gate(true);
          expiry = setTimeout(function () { reset('Verifikasi kedaluwarsa. Centang kembali.'); }, Math.max(30, (d.ttl || 900) - 60) * 1000);
        }, ((d.wait || 0) * 1000) + 400);
      }).catch(function () {
        reset();
        setState('error', 'Verifikasi gagal', 'Tidak dapat menghubungi server. Coba centang lagi.');
      });
    });

    form.addEventListener('submit', function (e) {
      if (!tokenInput.value) {
        e.preventDefault(); e.stopPropagation();
        setState('error', 'Saya bukan robot', 'Selesaikan verifikasi terlebih dahulu.');
      }
    }, true);

    window.addEventListener('pageshow', function (e) { if (e.persisted) { reset(); } });
    reset();
  });

})();
