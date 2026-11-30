<?= $this->extend('layouts/auth') ?>
<?php $this->setVar('inlineError', true); ?>
<?= $this->section('content') ?>
<?php $err = session()->getFlashdata('error'); ?>

<div class="auth-card narrow glass">
    <div class="auth-form">
        <?php if (! empty($sent)): ?>
            <div class="text-center">
                <div class="mail-illus"><i class="bi bi-envelope-check"></i></div>
                <h1 class="h4 fw-bold mb-2">Periksa email Anda</h1>
                <p class="text-muted mb-1">Jika <strong><?= esc($sent) ?></strong> terdaftar, kami telah mengirim tautan untuk membuat password baru.</p>
                <p class="text-muted small">Tautan berlaku <?= (int) jp('resetTtlMinutes') ?> menit dan hanya bisa dipakai sekali. Cek juga folder spam.</p>
                <div class="d-grid gap-2 mt-4">
                    <a class="btn btn-accent" href="<?= base_url('masuk') ?>"><i class="bi bi-box-arrow-in-right me-1"></i>Ke halaman masuk</a>
                    <a class="btn btn-soft" href="<?= base_url('lupa-password') ?>">Pakai email lain</a>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center">
                <div class="mail-illus"><i class="bi bi-key"></i></div>
                <h1 class="h4 fw-bold mb-1">Lupa password?</h1>
                <p class="text-muted">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat password baru.</p>
            </div>

            <?php if (is_string($err) && $err !== ''): ?>
                <div class="alert alert-danger small" role="alert"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= esc($err) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= base_url('lupa-password') ?>" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" id="email" name="email" class="form-control<?= is_invalid('email') ?>" value="<?= esc(old('email'), 'attr') ?>" maxlength="160" autocomplete="email" required autofocus>
                    </div>
                    <?= field_error('email') ?>
                </div>
                <?= $this->include('partials/captcha') ?>
                <div class="d-grid"><button type="submit" class="btn btn-accent btn-lg"><i class="bi bi-send me-1"></i>Kirim tautan</button></div>
            </form>
            <div class="text-center mt-4 small"><a href="<?= base_url('masuk') ?>"><i class="bi bi-arrow-left me-1"></i>Kembali ke halaman masuk</a></div>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
