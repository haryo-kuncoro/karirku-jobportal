<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
<?= $this->include('partials/head') ?>
</head>
<body>
<header class="nav-glass">
    <div class="container d-flex align-items-center flex-wrap gap-2 py-2">
        <?= $this->include('partials/brand') ?>
        <nav class="nav nav-main flex-nowrap" aria-label="Menu utama">
            <a class="nav-link <?= nav_active('/', true) ?>" href="<?= base_url('/') ?>">Beranda</a>
            <a class="nav-link <?= nav_active('lowongan') ?>" href="<?= base_url('lowongan') ?>">Cari Lowongan</a>
        </nav>
        <div class="nav-actions d-flex align-items-center gap-2">
            <?= $this->include('partials/theme_toggle') ?>
            <?php if ($user ?? auth_user()): ?>
                <?= view('partials/user_menu', ['user' => $user ?? auth_user()]) ?>
            <?php else: ?>
                <a class="btn btn-soft d-none d-sm-inline-block" href="<?= base_url('masuk') ?>">Masuk</a>
                <?php if (registration_open()): ?><a class="btn btn-accent" href="<?= base_url('daftar') ?>">Daftar</a><?php else: ?><a class="btn btn-accent d-sm-none" href="<?= base_url('masuk') ?>">Masuk</a><?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</header>

<main>
    <?= $this->renderSection('content') ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div class="footer-about">
                <div>&copy; <?= date('Y') ?> <strong><?= esc(jp('siteName')) ?></strong><?= jp('tagline') !== '' ? ' — ' . esc(jp('tagline')) : '' ?></div>
                <?php if (jp('footerText') !== ''): ?><div class="mt-1"><?= esc(jp('footerText')) ?></div><?php endif; ?>
            </div>
            <?php if (jp('contactEmail') !== '' || jp('contactPhone') !== '' || jp('contactAddress') !== ''): ?>
            <ul class="footer-contact list-unstyled mb-0">
                <?php if (jp('contactEmail') !== ''): ?><li><i class="bi bi-envelope me-1"></i><a href="mailto:<?= esc(jp('contactEmail'), 'attr') ?>"><?= esc(jp('contactEmail')) ?></a></li><?php endif; ?>
                <?php if (jp('contactPhone') !== ''): ?><li><i class="bi bi-telephone me-1"></i><a href="tel:<?= esc(preg_replace('/[^0-9+]/', '', jp('contactPhone')), 'attr') ?>"><?= esc(jp('contactPhone')) ?></a></li><?php endif; ?>
                <?php if (jp('contactAddress') !== ''): ?><li><i class="bi bi-geo-alt me-1"></i><?= esc(jp('contactAddress')) ?></li><?php endif; ?>
            </ul>
            <?php endif; ?>
            <?php
            $socials = ['socialInstagram' => ['bi-instagram', 'Instagram'], 'socialFacebook' => ['bi-facebook', 'Facebook'], 'socialLinkedin' => ['bi-linkedin', 'LinkedIn'], 'socialX' => ['bi-twitter-x', 'X']];
            $hasSocial = false;
            foreach ($socials as $k => $_) { if (jp($k) !== '') { $hasSocial = true; } }
            ?>
            <?php if ($hasSocial): ?>
            <div class="footer-social d-flex gap-2">
                <?php foreach ($socials as $k => [$icon, $label]): if (jp($k) === '') { continue; } ?>
                    <a class="btn btn-soft btn-sm" href="<?= esc(jp($k), 'attr') ?>" target="_blank" rel="noopener noreferrer nofollow" aria-label="<?= esc($label, 'attr') ?>"><i class="bi <?= $icon ?>"></i></a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</footer>

<?= $this->include('partials/foot') ?>
</body>
</html>
