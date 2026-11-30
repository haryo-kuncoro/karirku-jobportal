<?= $this->extend('layouts/auth') ?>
<?php $this->setVar('inlineError', true); ?>
<?= $this->section('content') ?>
<?php $err = session()->getFlashdata('error'); ?>

<div class="auth-card narrow glass">
    <div class="auth-form">
        <div class="text-center">
            <div class="mail-illus"><i class="bi bi-envelope-arrow-up"></i></div>
            <h1 class="h4 fw-bold mb-1">Kirim ulang verifikasi</h1>
            <p class="text-muted">Masukkan email yang Anda pakai saat mendaftar. Kami akan mengirim tautan verifikasi yang baru.</p>
        </div>

        <?php if (is_string($err) && $err !== ''): ?>
            <div class="alert alert-danger small" role="alert"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= esc($err) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= base_url('verifikasi/kirim-ulang') ?>" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control<?= is_invalid('email') ?>" value="<?= esc(old('email') ?: $email, 'attr') ?>" maxlength="160" autocomplete="email" required autofocus>
                <?= field_error('email') ?>
            </div>
            <div class="d-grid"><button type="submit" class="btn btn-accent btn-lg"><i class="bi bi-send me-1"></i>Kirim tautan verifikasi</button></div>
        </form>
        <div class="text-center mt-4 small"><a href="<?= base_url('masuk') ?>"><i class="bi bi-arrow-left me-1"></i>Kembali ke halaman masuk</a></div>
    </div>
</div>

<?= $this->endSection() ?>
