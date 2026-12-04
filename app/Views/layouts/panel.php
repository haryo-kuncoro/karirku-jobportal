<?php
$user    = auth_user();
$heading = strstr((string) ($title ?? ''), ' — ', true) ?: ($title ?? '');
?>
<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
<?= view('partials/head', ['noindex' => true]) ?>
</head>
<body>
<div class="panel-shell">

    <aside class="sidebar" aria-label="Menu samping">
        <div class="mb-3 px-1"><?= $this->include('partials/brand') ?></div>
        <div class="sidebar-label"><?= esc(role_label($user->role)) ?></div>
        <?= view('partials/nav_menu', ['user' => $user, 'navScope' => 'side']) ?>
    </aside>

    <div class="offcanvas offcanvas-start offcanvas-nav" tabindex="-1" id="navCanvas" aria-labelledby="navCanvasLabel">
        <div class="offcanvas-header">
            <span id="navCanvasLabel"><?= $this->include('partials/brand') ?></span>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body pt-0">
            <div class="sidebar-label"><?= esc(role_label($user->role)) ?></div>
            <?= view('partials/nav_menu', ['user' => $user, 'navScope' => 'off']) ?>
        </div>
    </div>

    <div class="panel-main">
        <header class="topbar">
            <button class="btn btn-soft btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#navCanvas" aria-controls="navCanvas" aria-label="Buka menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <h1><?= esc($heading) ?></h1>
            <div class="ms-auto d-flex align-items-center gap-2">
                <a class="btn btn-soft btn-icon" href="<?= base_url('/') ?>" title="Lihat situs" aria-label="Lihat situs"><i class="bi bi-box-arrow-up-right"></i></a>
                <?= $this->include('partials/theme_toggle') ?>
                <?= view('partials/user_menu', ['user' => $user]) ?>
            </div>
        </header>

        <main class="panel-content">
            <?= $this->renderSection('content') ?>
        </main>
    </div>
</div>
<?= $this->include('partials/foot') ?>
</body>
</html>
