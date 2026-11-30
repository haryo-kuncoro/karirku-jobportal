<?= $this->extend('layouts/auth') ?>
<?= $this->section('content') ?>

<div class="auth-card narrow glass">
    <div class="auth-form text-center">
        <div class="mail-illus"><i class="bi bi-envelope-check"></i></div>
        <h1 class="h4 fw-bold mb-2">Periksa email Anda</h1>
        <?php if ($mailOk): ?>
            <p class="text-muted mb-1">Kami telah mengirim tautan verifikasi ke</p>
            <p class="fw-bold mb-3"><?= esc($email) ?></p>
            <p class="text-muted small">Buka email tersebut lalu tekan tombol <strong>Verifikasi Email</strong>. Tautan berlaku <?= (int) jp('verifyTtlHours') ?> jam. Jika tidak ada di kotak masuk, periksa folder spam.</p>
        <?php else: ?>
            <div class="alert alert-warning text-start small">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                Email verifikasi untuk <strong><?= esc($email) ?></strong> belum berhasil dikirim. Silakan coba kirim ulang, atau hubungi administrator bila masalah berlanjut.
            </div>
        <?php endif; ?>

        <form method="post" action="<?= base_url('verifikasi/kirim-ulang') ?>" class="mt-3">
            <?= csrf_field() ?>
            <input type="hidden" name="email" value="<?= esc($email, 'attr') ?>">
            <button type="submit" class="btn btn-soft"><i class="bi bi-arrow-repeat me-1"></i>Kirim ulang email verifikasi</button>
        </form>

        <div class="mt-4 small"><a class="fw-600" href="<?= base_url('masuk') ?>">Sudah verifikasi? Masuk di sini</a></div>
    </div>
</div>

<?= $this->endSection() ?>
