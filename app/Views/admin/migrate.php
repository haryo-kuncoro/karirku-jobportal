<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card"><div class="card-body p-4">
            <h2 class="h6 fw-bold mb-2">Pembaruan skema database</h2>
            <p class="text-muted small">Pengganti perintah <span class="mono">php spark migrate</span>. Unggah berkas migrasi baru ke <span class="mono">app/Database/Migrations</span>, lalu jalankan dari sini. Backup otomatis dibuat sebelum migrasi.</p>

            <?php if ($pending): ?>
                <div class="alert alert-warning small">
                    <strong><?= count($pending) ?> migrasi</strong> menunggu untuk dijalankan:
                    <ul class="mb-0 mt-1 mono"><?php foreach ($pending as $v): ?><li><?= esc($v) ?> — <?= esc($files[$v] ?? '') ?></li><?php endforeach; ?></ul>
                </div>
                <form method="post" action="<?= base_url('admin/migrasi') ?>"
                      data-confirm="Backup database dibuat otomatis, lalu <?= count($pending) ?> migrasi dijalankan." data-confirm-title="Jalankan migrasi?" data-confirm-btn="Ya, jalankan" data-confirm-tone="accent">
                    <?= csrf_field() ?>
                    <button class="btn btn-accent w-100" type="submit"><i class="bi bi-database-gear me-1"></i>Jalankan migrasi</button>
                </form>
            <?php else: ?>
                <div class="alert alert-success small mb-0"><i class="bi bi-check-circle-fill me-1"></i>Skema database sudah yang terbaru.</div>
            <?php endif; ?>
        </div></div>
    </div>

    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">Berkas migrasi <span class="badge badge-soft-secondary ms-1"><?= count($files) ?></span></div>
            <div class="table-responsive">
                <table class="table table-modern mb-0">
                    <thead><tr><th>Versi</th><th>Nama</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($files as $v => $name): ?>
                        <tr>
                            <td class="mono small"><?= esc($v) ?></td>
                            <td><?= esc($name) ?></td>
                            <td><?= in_array((string) $v, $pending, true) ? badge('Menunggu', 'warning', 'bi-hourglass-split') : badge('Sudah dijalankan', 'success', 'bi-check-circle') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Riwayat eksekusi</div>
            <?php if ($history): ?>
                <div class="table-responsive">
                    <table class="table table-modern mb-0">
                        <thead><tr><th>Versi</th><th>Kelas</th><th>Waktu</th></tr></thead>
                        <tbody>
                        <?php foreach ($history as $h): ?>
                            <tr><td class="mono small"><?= esc($h['version']) ?></td><td class="small text-break"><?= esc($h['class']) ?></td><td class="small text-nowrap"><?= esc(tgl($h['time'], true)) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="card-body"><?= view('partials/empty', ['icon' => 'bi-clock-history', 'heading' => 'Belum ada riwayat']) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
