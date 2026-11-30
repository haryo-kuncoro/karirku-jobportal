<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>

<?php if (! (int) $company->is_verified): ?>
    <div class="alert alert-warning d-flex gap-2">
        <i class="bi bi-hourglass-split mt-1"></i>
        <div><strong>Menunggu verifikasi admin.</strong> Anda sudah dapat membuat lowongan, tetapi lowongan baru tampil di situs publik setelah perusahaan <strong><?= esc($company->name) ?></strong> diverifikasi. Lengkapi <a class="fw-600" href="<?= base_url('perusahaan/profil') ?>">profil perusahaan</a> untuk mempercepat proses.</div>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Total lowongan', $stats['jobs'], 'bi-briefcase', 'ico-navy'],
        ['Lowongan dibuka', $stats['open'], 'bi-door-open', 'ico-green'],
        ['Total pelamar', $stats['apps'], 'bi-people', 'ico-sky'],
        ['Perlu ditinjau', $stats['pending'], 'bi-hourglass-split', 'ico-orange'],
    ];
    foreach ($cards as [$label, $num, $icon, $tone]): ?>
        <div class="col-6 col-xl-3">
            <div class="stat-card"><span class="ico <?= $tone ?>"><i class="bi <?= $icon ?>"></i></span>
                <div><div class="num"><?= (int) $num ?></div><div class="lbl"><?= esc($label) ?></div></div></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
        <span>Pelamar terbaru</span>
        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-accent" href="<?= base_url('perusahaan/lowongan/baru') ?>"><i class="bi bi-plus-lg me-1"></i>Pasang lowongan</a>
            <a class="btn btn-sm btn-soft" href="<?= base_url('perusahaan/pelamar') ?>">Lihat semua</a>
        </div>
    </div>
    <?php if ($recent): ?>
        <div class="table-responsive">
            <table class="table table-modern mb-0">
                <thead><tr><th>Pelamar</th><th>Lowongan</th><th>Masuk</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($recent as $r): ?>
                    <tr>
                        <td><div class="d-flex align-items-center gap-2"><?= avatar_html((int) $r->applicant_id, $r->applicant_name, $r->applicant_avatar) ?><span class="fw-600"><?= esc($r->applicant_name) ?></span></div></td>
                        <td><?= esc($r->job_title) ?></td>
                        <td class="text-nowrap"><?= esc(ago($r->created_at)) ?></td>
                        <td><?= app_status_badge($r->status) ?></td>
                        <td class="text-end"><a class="btn btn-soft btn-sm" href="<?= base_url('perusahaan/pelamar/' . (int) $r->id) ?>">Tinjau</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="card-body"><?= view('partials/empty', ['icon' => 'bi-people', 'heading' => 'Belum ada pelamar', 'text' => 'Pelamar akan muncul di sini setelah ada yang melamar lowongan Anda.']) ?></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
