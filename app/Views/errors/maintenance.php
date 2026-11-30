<?php helper(['url', 'app']); ?>
<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Sedang dalam pemeliharaan — <?= esc(jp('siteName')) ?></title>
    <script src="<?= asset('js/theme.js') ?>"></script>
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card narrow glass">
        <div class="auth-form text-center">
            <div class="d-flex justify-content-center mb-3"><?= view('partials/brand') ?></div>
            <div class="mail-illus"><i class="bi bi-cone-striped"></i></div>
            <h1 class="h4 fw-bold mb-2">Sedang dalam pemeliharaan</h1>
            <p class="text-muted"><?= esc(jp('maintenanceMessage') !== '' ? jp('maintenanceMessage') : 'Kami sedang melakukan pembaruan sistem. Silakan kembali beberapa saat lagi.') ?></p>
            <a class="small" href="<?= base_url('masuk') ?>"><i class="bi bi-box-arrow-in-right me-1"></i>Masuk sebagai admin</a>
        </div>
    </div>
</div>
</body>
</html>
