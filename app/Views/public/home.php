<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>

<section class="hero">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="chip mb-3" style="background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.2)"><i class="bi bi-stars"></i>Portal lowongan kerja terpercaya</span>
                <h1 class="display-5 mb-3">Temukan pekerjaan <span>impian Anda</span>, bangun karier terbaik.</h1>
                <p class="lead mb-4">Jelajahi lowongan dari perusahaan terverifikasi, lamar dengan satu formulir, dan pantau status lamaran Anda kapan saja.</p>
            </div>
        </div>

        <form class="hero-search glass mt-2" method="get" action="<?= base_url('lowongan') ?>" role="search">
            <div class="row g-2 align-items-center">
                <div class="col-md-5">
                    <div class="field d-flex align-items-center ps-3">
                        <i class="bi bi-search text-muted"></i>
                        <input type="search" class="form-control form-control-lg" name="q" maxlength="100" placeholder="Posisi, perusahaan, atau kata kunci" aria-label="Kata kunci">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="field d-flex align-items-center ps-3">
                        <i class="bi bi-geo-alt text-muted"></i>
                        <input type="text" class="form-control form-control-lg" name="lokasi" maxlength="100" placeholder="Kota / lokasi" aria-label="Lokasi">
                    </div>
                </div>
                <div class="col-md-3 d-grid">
                    <button class="btn btn-accent btn-lg" type="submit"><i class="bi bi-search me-1"></i>Cari Lowongan</button>
                </div>
            </div>
        </form>

        <div class="d-flex gap-4 mt-4 hero-stat">
            <div><strong><?= number_format($stats['jobs'], 0, ',', '.') ?></strong><span>Lowongan aktif</span></div>
            <div><strong><?= number_format($stats['companies'], 0, ',', '.') ?></strong><span>Perusahaan</span></div>
        </div>
    </div>
</section>

<?php if ($categories): ?>
<section class="container mt-5">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <h2 class="h4 fw-bold mb-0">Jelajahi berdasarkan kategori</h2>
        <a href="<?= base_url('lowongan') ?>" class="small fw-600">Semua lowongan <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-3">
        <?php foreach ($categories as $c): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <a class="category-tile" href="<?= base_url('lowongan?kategori=' . (int) $c->id) ?>">
                    <span class="ico"><i class="bi bi-grid-fill"></i></span>
                    <span class="min-w-0">
                        <span class="d-block fw-600 text-truncate"><?= esc($c->name) ?></span>
                        <span class="d-block text-muted small-xs"><?= (int) $c->total ?> lowongan</span>
                    </span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="container mt-5">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <h2 class="h4 fw-bold mb-0">Lowongan terbaru</h2>
        <a href="<?= base_url('lowongan') ?>" class="small fw-600">Lihat semua <i class="bi bi-arrow-right"></i></a>
    </div>
    <?php if ($latest): ?>
        <div class="row g-3">
            <?php foreach ($latest as $job): ?>
                <div class="col-lg-6"><?= view('partials/job_card', ['job' => $job, 'applied' => $applied]) ?></div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="card"><div class="card-body"><?= view('partials/empty', ['icon' => 'bi-briefcase', 'heading' => 'Belum ada lowongan', 'text' => 'Lowongan akan tampil di sini setelah perusahaan memasangnya.']) ?></div></div>
    <?php endif; ?>
</section>

<section class="container mt-5">
    <div class="row g-3">
        <div class="col-md-6">
            <div class="card h-100"><div class="card-body p-4">
                <span class="stat-card ico ico-navy mb-3" style="width:48px;height:48px;padding:0;justify-content:center"><i class="bi bi-person-check fs-4"></i></span>
                <h3 class="h5 fw-bold">Sedang mencari pekerjaan?</h3>
                <p class="text-muted">Buat akun gratis, lengkapi profil, dan lamar lowongan dengan mengunggah berkas yang diminta perusahaan.</p>
                <a class="btn btn-primary" href="<?= base_url('daftar?sebagai=job_seeker') ?>">Daftar sebagai Pencari Kerja</a>
            </div></div>
        </div>
        <div class="col-md-6">
            <div class="card h-100"><div class="card-body p-4">
                <span class="stat-card ico ico-orange mb-3" style="width:48px;height:48px;padding:0;justify-content:center"><i class="bi bi-building fs-4"></i></span>
                <h3 class="h5 fw-bold">Ingin merekrut talenta?</h3>
                <p class="text-muted">Pasang lowongan, atur berkas persyaratan, tinjau pelamar, lalu putuskan diterima atau ditolak dari satu dasbor.</p>
                <a class="btn btn-accent" href="<?= base_url('daftar?sebagai=company') ?>">Daftar sebagai Perusahaan</a>
            </div></div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
