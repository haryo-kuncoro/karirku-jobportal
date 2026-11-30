<?= $this->extend('layouts/auth') ?>
<?php $this->setVar('inlineError', true); ?>
<?= $this->section('content') ?>
<?php $err = session()->getFlashdata('error'); $unverified = session()->getFlashdata('unverified_email'); ?>

<div class="auth-card glass">
    <?= $this->include('auth/_brand') ?>
    <div class="auth-form">
        <h1 class="h3 fw-bold mb-1">Selamat datang kembali</h1>
        <p class="text-muted mb-4">Masuk untuk melanjutkan ke akun Anda.</p>

        <?php if (is_string($err) && $err !== ''): ?>
            <div class="alert alert-danger d-flex gap-2 align-items-start" role="alert">
                <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                <div><?= esc($err) ?>
                    <?php if ($unverified): ?>
                        <div class="mt-2"><a class="fw-600" href="<?= base_url('verifikasi/kirim-ulang') ?>"><i class="bi bi-envelope-arrow-up me-1"></i>Kirim ulang email verifikasi</a></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= base_url('masuk') ?>" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" id="email" name="email" class="form-control<?= is_invalid('email') ?>" value="<?= esc(old('email'), 'attr') ?>" maxlength="160" autocomplete="username" required autofocus>
                </div>
                <?= field_error('email') ?>
            </div>
            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-baseline">
                    <label class="form-label" for="password">Password</label>
                    <a class="small" href="<?= base_url('lupa-password') ?>">Lupa password?</a>
                </div>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" id="password" name="password" class="form-control<?= is_invalid('password') ?>" autocomplete="current-password" required>
                    <button class="btn btn-soft" type="button" data-toggle-password="#password" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye"></i></button>
                </div>
                <?= field_error('password') ?>
            </div>
            <?= $this->include('partials/captcha') ?>
            <div class="d-grid mt-4">
                <button class="btn btn-accent btn-lg" type="submit"><i class="bi bi-box-arrow-in-right me-1"></i>Masuk</button>
            </div>
        </form>

        <div class="text-center text-muted small mt-4">
            <?php if (registration_open()): ?>Belum punya akun? <a class="fw-600" href="<?= base_url('daftar') ?>">Daftar sekarang</a><?php endif; ?>
            <div class="mt-2"><a href="<?= base_url('/') ?>"><i class="bi bi-arrow-left me-1"></i>Kembali ke beranda</a></div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
