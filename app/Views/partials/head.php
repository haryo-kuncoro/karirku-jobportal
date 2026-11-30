<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#f4f7fb">
<meta name="color-scheme" content="light dark">
<meta name="robots" content="<?= ($noindex ?? false) ? 'noindex, nofollow' : 'index, follow' ?>">
<title><?= esc($title ?? jp('siteName')) ?></title>
<meta name="description" content="<?= esc($description ?? jp('siteDescription'), 'attr') ?>">
<?php
$ogTitle = $title ?? jp('siteName');
$ogDesc  = $description ?? jp('siteDescription');
$ogImage = $ogImage ?? asset('img/og-default.png');
$ogUrl   = $canonical ?? current_url();
?>
<link rel="canonical" href="<?= esc($ogUrl, 'attr') ?>">
<meta property="og:site_name" content="<?= esc(jp('siteName'), 'attr') ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="id_ID">
<meta property="og:url" content="<?= esc($ogUrl, 'attr') ?>">
<meta property="og:title" content="<?= esc($ogTitle, 'attr') ?>">
<meta property="og:description" content="<?= esc($ogDesc, 'attr') ?>">
<meta property="og:image" content="<?= esc($ogImage, 'attr') ?>">
<meta property="og:image:alt" content="<?= esc($ogTitle, 'attr') ?>">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="<?= esc($ogTitle, 'attr') ?>">
<meta name="twitter:description" content="<?= esc($ogDesc, 'attr') ?>">
<meta name="twitter:image" content="<?= esc($ogImage, 'attr') ?>">
<?php if ($fav = brand_url('favicon')): ?>
<link rel="icon" type="image/png" href="<?= esc($fav, 'attr') ?>">
<?php else: ?>
<link rel="icon" type="image/svg+xml" href="<?= asset('img/logo.svg') ?>">
<?php endif; ?>
<!-- Penentu tema dimuat sinkron agar tidak ada kedip tema -->
<script src="<?= asset('js/theme.js') ?>"></script>
<link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= asset('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
<link rel="stylesheet" href="<?= asset('vendor/sweetalert2/sweetalert2.min.css') ?>">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
