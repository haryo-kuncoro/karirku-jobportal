<?= $this->extend('layouts/auth') ?>
<?php $this->setVar('inlineError', true); ?>
<?= $this->section('content') ?>
<?php $err = session()->getFlashdata('error'); $allOk = ! $dbError && ! in_array(false, $php, true); ?>

<div class="auth-card narrow glass">
    <div class="auth-form">
        <div class="mb-3"><?= $this->include('partials/brand') ?></div>
        <h1 class="h4 fw-bold mb-1">Instalasi <?= esc(jp('siteName')) ?></h1>
        <p class="text-muted">Satu langkah terakhir: tabel database dibuat otomatis, lalu Anda membuat akun <strong>Superadmin</strong>.</p>

        <?php if (is_string($err) && $err !== ''): ?>
            <div class="alert alert-danger small" role="alert"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= esc($err) ?></div>
        <?php endif; ?>

        <div class="card mb-3"><div class="card-body py-2">
            <ul class="list-unstyled mb-0 small">
                <li class="d-flex justify-content-between py-1">
                    <span>Koneksi database</span>
                    <?= $dbError ? badge('Gagal', 'danger', 'bi-x-circle') : badge('Terhubung', 'success', 'bi-check-circle') ?>
                </li>
                <?php foreach ($php as $label => $ok): ?>
                    <li class="d-flex justify-content-between py-1">
                        <span><?= esc($label) ?></span>
                        <?= $ok ? badge('OK', 'success', 'bi-check-circle') : badge('Tidak terpenuhi', 'danger', 'bi-x-circle') ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div></div>

        <?php if ($dbError): ?>
            <div class="alert alert-warning small"><strong>Database belum terhubung.</strong> Periksa <span class="mono">.env</span> (bagian <span class="mono">database.default.*</span>) dan pastikan database sudah dibuat.<br><span class="text-muted"><?= esc(mb_strimwidth($dbError, 0, 200, '…')) ?></span></div>
        <?php endif; ?>

        <form method="post" action="<?= base_url('install') ?>" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="name">Nama superadmin</label>
                <input type="text" id="name" name="name" class="form-control<?= is_invalid('name') ?>" value="<?= esc(old('name'), 'attr') ?>" maxlength="120" required>
                <?= field_error('name') ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control<?= is_invalid('email') ?>" value="<?= esc(old('email'), 'attr') ?>" maxlength="160" autocomplete="username" required>
                <?= field_error('email') ?>
            </div>
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control<?= is_invalid('password') ?>" minlength="8" maxlength="72" autocomplete="new-password" required>
                    <?= field_error('password') ?>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="password_confirm">Ulangi password</label>
                    <input type="password" id="password_confirm" name="password_confirm" class="form-control<?= is_invalid('password_confirm') ?>" minlength="8" maxlength="72" autocomplete="new-password" required>
                    <?= field_error('password_confirm') ?>
                </div>
            </div>
            <div class="form-text mb-3">Minimal 8 karakter dengan kombinasi huruf dan angka.</div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" id="demo" name="demo" value="1">
                <label class="form-check-label" for="demo">Isi data contoh (perusahaan &amp; lowongan demo, password <span class="mono">Demo12345</span>) <span class="text-muted">— jangan dicentang di server produksi</span></label>
            </div>

            <div class="d-grid">
                <button class="btn btn-accent btn-lg" type="submit" <?= $allOk ? '' : 'disabled' ?>><i class="bi bi-rocket-takeoff me-1"></i>Pasang Aplikasi</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
