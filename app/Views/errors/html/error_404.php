<?php helper(['url', 'app']); ?>
<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Halaman tidak ditemukan — <?= esc(jp('siteName')) ?></title>
    <script src="<?= asset('js/theme.js') ?>"></script>
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card narrow glass">
        <div class="auth-form text-center">
            <div class="mail-illus"><i class="bi bi-compass"></i></div>
            <div class="display-5 fw-bold text-orange">404</div>
            <h1 class="h4 fw-bold mb-2">Halaman tidak ditemukan</h1>
            <p class="text-muted"><?= ENVIRONMENT !== 'production' && ! empty($message) && $message !== '(null)' ? esc($message) : 'Halaman yang Anda cari tidak ada, sudah dipindahkan, atau Anda tidak memiliki izin untuk melihatnya.' ?></p>
            <div class="d-flex gap-2 justify-content-center mt-3">
                <a class="btn btn-accent" href="<?= base_url('/') ?>"><i class="bi bi-house me-1"></i>Ke beranda</a>
                <a class="btn btn-soft" href="<?= base_url('lowongan') ?>">Cari lowongan</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
