<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php $maxDay = max(1, max($days)); ?>

<?php if ($isSuper && ($extra['pending_migrations'] ?? 0) > 0): ?>
    <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div><i class="bi bi-database-gear me-1"></i><strong><?= (int) $extra['pending_migrations'] ?> migrasi database</strong> belum dijalankan.</div>
        <a class="btn btn-sm btn-accent" href="<?= base_url('admin/migrasi') ?>">Jalankan migrasi</a>
    </div>
<?php endif; ?>
<?php if ($stats['unverified'] > 0): ?>
    <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div><i class="bi bi-patch-question me-1"></i><strong><?= (int) $stats['unverified'] ?> perusahaan</strong> menunggu verifikasi.</div>
        <a class="btn btn-sm btn-soft" href="<?= base_url('admin/perusahaan?verifikasi=0') ?>">Tinjau</a>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Pencari kerja', $stats['seekers'], 'bi-person-lines-fill', 'ico-navy'],
        ['Perusahaan', $stats['companies'], 'bi-building', 'ico-orange'],
        ['Lowongan dibuka', $stats['open_jobs'] . ' / ' . $stats['jobs'], 'bi-briefcase', 'ico-green'],
        ['Lamaran', $stats['apps'], 'bi-file-earmark-person', 'ico-sky'],
        ['Lamaran menunggu', $stats['pending'], 'bi-hourglass-split', 'ico-orange'],
        ['Admin', $stats['admins'], 'bi-shield-check', 'ico-navy'],
        ['Di tong sampah', $stats['trash'], 'bi-trash3', 'ico-red'],
    ];
    foreach ($cards as [$label, $num, $icon, $tone]): ?>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="stat-card"><span class="ico <?= $tone ?>"><i class="bi <?= $icon ?>"></i></span>
                <div><div class="num"><?= esc((string) $num) ?></div><div class="lbl"><?= esc($label) ?></div></div></div>
        </div>
    <?php endforeach; ?>
    <?php if ($isSuper): ?>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="stat-card"><span class="ico ico-green"><i class="bi bi-database-down"></i></span>
                <div><div class="fw-bold"><?= ! empty($extra['last_backup']) ? esc(ago(date('Y-m-d H:i:s', (int) $extra['last_backup']))) : 'Belum ada' ?></div><div class="lbl">Backup terakhir</div></div></div>
        </div>
    <?php endif; ?>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-header">Lamaran 7 hari terakhir</div><div class="card-body">
            <div class="bars" role="img" aria-label="Grafik lamaran per hari">
                <?php foreach ($days as $date => $n): ?>
                    <div class="bar"><b><?= (int) $n ?></b><i style="height:<?= max(3, (int) round($n / $maxDay * 100)) ?>%"></i><span><?= esc(date('d/m', strtotime($date))) ?></span></div>
                <?php endforeach; ?>
            </div>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center"><span>Aktivitas terbaru</span><a class="small fw-600" href="<?= base_url('admin/audit-log') ?>">Audit log</a></div>
            <?php if ($logs): ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($logs as $l): ?>
                        <li class="list-group-item bg-transparent d-flex gap-2 align-items-start">
                            <span class="badge badge-soft-<?= audit_tone($l->action) ?> mt-1"><?= esc($l->action) ?></span>
                            <div class="min-w-0 flex-grow-1 small">
                                <div class="text-truncate"><?= esc($l->description ?: '-') ?></div>
                                <div class="text-muted small-xs"><?= esc($l->user_name ?: 'Sistem') ?> · <?= esc(ago($l->created_at)) ?></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="card-body"><?= view('partials/empty', ['icon' => 'bi-journal-text', 'heading' => 'Belum ada aktivitas']) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
