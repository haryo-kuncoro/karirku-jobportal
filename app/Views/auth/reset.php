<?= $this->extend('layouts/auth') ?>
<?php $this->setVar('inlineError', true); ?>
<?= $this->section('content') ?>
<?php $err = session()->getFlashdata('error'); ?>

<div class="auth-card narrow glass">
    <div class="auth-form">
        <div class="text-center">
            <div class="mail-illus"><i class="bi bi-shield-lock"></i></div>
            <h1 class="h4 fw-bold mb-1">Buat password baru</h1>
            <p class="text-muted">Untuk akun <strong><?= esc($user->email) ?></strong></p>
        </div>

        <?php if (is_string($err) && $err !== ''): ?>
            <div class="alert alert-danger small" role="alert"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= esc($err) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= base_url('reset-password/' . $token) ?>" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="password">Password baru</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" id="password" name="password" class="form-control<?= is_invalid('password') ?>" minlength="8" maxlength="72" autocomplete="new-password" required autofocus>
                    <button class="btn btn-soft" type="button" data-toggle-password="#password" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye"></i></button>
                </div>
                <?= field_error('password') ?>
                <div class="form-text">Minimal 8 karakter dengan kombinasi huruf dan angka.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password_confirm">Ulangi password baru</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                    <input type="password" id="password_confirm" name="password_confirm" class="form-control<?= is_invalid('password_confirm') ?>" minlength="8" maxlength="72" autocomplete="new-password" required>
                </div>
                <?= field_error('password_confirm') ?>
            </div>
            <div class="d-grid"><button type="submit" class="btn btn-accent btn-lg"><i class="bi bi-check2-circle me-1"></i>Simpan password</button></div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
