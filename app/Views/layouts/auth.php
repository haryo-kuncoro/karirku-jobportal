<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
<?= view('partials/head', ['noindex' => true]) ?>
</head>
<body>
<button type="button" class="theme-toggle theme-toggle--floating" data-theme-toggle aria-label="Ganti tema terang / gelap" title="Ganti tema terang / gelap">
    <i class="bi bi-moon-stars-fill i-light" aria-hidden="true"></i>
    <i class="bi bi-sun-fill i-dark" aria-hidden="true"></i>
</button>

<div class="auth-wrap">
    <?= $this->renderSection('content') ?>
</div>

<?= $this->include('partials/foot') ?>
</body>
</html>
