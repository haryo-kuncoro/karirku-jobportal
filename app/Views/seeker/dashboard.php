<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>

<?php if (! $complete): ?>
    <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div><i class="bi bi-person-exclamation me-1"></i>Profil Anda belum lengkap. Perusahaan lebih mudah menilai lamaran dengan profil yang lengkap.</div>
        <a class="btn btn-sm btn-accent" href="<?= base_url('pelamar/profil') ?>">Lengkapi profil</a>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Total lamaran', $stats['total'], 'bi-send', 'ico-navy'],
        ['Menunggu', $stats['pending'], 'bi-hourglass-split', 'ico-orange'],
        ['Diterima', $stats['accepted'], 'bi-check-circle', 'ico-green'],
        ['Ditolak', $stats['rejected'], 'bi-x-circle', 'ico-red'],
    ];
    foreach ($cards as [$label, $num, $icon, $tone]): ?>
        <div class="col-6 col-xl-3">
            <div class="stat-card"><span class="ico <?= $tone ?>"><i class="bi <?= $icon ?>"></i></span>
                <div><div class="num"><?= (int) $num ?></div><div class="lbl"><?= esc($label) ?></div></div></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Lamaran terbaru</span>
        <a class="small fw-600" href="<?= base_url('pelamar/lamaran') ?>">Lihat semua</a>
    </div>
    <?php if ($recent): ?>
        <div class="table-responsive">
            <table class="table table-modern mb-0">
                <thead><tr><th>Posisi</th><th>Perusahaan</th><th>Tanggal</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($recent as $r): ?>
                    <tr>
                        <td class="fw-600"><?= esc($r->title) ?></td>
                        <td><?= esc($r->company_name) ?></td>
                        <td class="text-nowrap"><?= esc(tgl($r->created_at)) ?></td>
                        <td><?= app_status_badge($r->status) ?></td>
                        <td class="text-end"><a class="btn btn-soft btn-sm" href="<?= base_url('pelamar/lamaran/' . (int) $r->id) ?>">Detail</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="card-body">
            <?= view('partials/empty', ['icon' => 'bi-send', 'heading' => 'Belum ada lamaran', 'text' => 'Mulai cari lowongan dan kirim lamaran pertama Anda.']) ?>
            <div class="text-center"><a class="btn btn-accent" href="<?= base_url('lowongan') ?>"><i class="bi bi-search me-1"></i>Cari Lowongan</a></div>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
