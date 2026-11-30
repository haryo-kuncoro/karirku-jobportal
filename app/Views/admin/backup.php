<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card"><div class="card-body p-4">
            <h2 class="h6 fw-bold mb-2">Buat backup database</h2>
            <p class="text-muted small">Menyimpan seluruh tabel dan data ke satu berkas <?= $gz ? '<span class="mono">.sql.gz</span>' : '<span class="mono">.sql</span>' ?> di folder privat <span class="mono">writable/backups</span> (tidak dapat diakses lewat URL).</p>
            <form method="post" action="<?= base_url('admin/backup') ?>"
                  data-confirm="Database saat ini akan dicadangkan ke server." data-confirm-title="Buat backup sekarang?" data-confirm-btn="Ya, backup" data-confirm-icon="question">
                <?= csrf_field() ?>
                <button class="btn btn-accent w-100" type="submit"><i class="bi bi-database-down me-1"></i>Buat backup</button>
            </form>
            <hr>
            <div class="small text-muted"><i class="bi bi-info-circle me-1"></i>Backup ini mencakup database saja. Berkas unggahan (<span class="mono">writable/uploads</span>) disalin terpisah bila ingin cadangan lengkap.</div>
        </div></div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Daftar backup <span class="badge badge-soft-secondary ms-1"><?= count($backups) ?></span></div>
            <?php if ($backups): ?>
                <div class="table-responsive">
                    <table class="table table-modern mb-0">
                        <thead><tr><th>Berkas</th><th>Ukuran</th><th>Dibuat</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                        <?php foreach ($backups as $b): ?>
                            <tr>
                                <td class="mono small"><?= esc($b['name']) ?></td>
                                <td class="text-nowrap"><?= esc(fmt_bytes($b['size'])) ?></td>
                                <td class="text-nowrap small"><?= esc(tgl(date('Y-m-d H:i:s', $b['time']), true)) ?></td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-soft btn-icon" href="<?= base_url('admin/backup/' . rawurlencode($b['name']) . '/unduh') ?>" title="Unduh" aria-label="Unduh"><i class="bi bi-download"></i></a>
                                    <form class="d-inline" method="post" action="<?= base_url('admin/backup/' . rawurlencode($b['name']) . '/pulihkan') ?>"
                                          data-confirm="SELURUH data saat ini akan ditimpa dengan isi backup ini. Cadangan pengaman dibuat otomatis lebih dulu."
                                          data-confirm-title="Pulihkan database?" data-confirm-btn="Ya, pulihkan" data-confirm-tone="danger" data-confirm-input="password">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="password" value="">
                                        <button class="btn btn-soft btn-icon" type="submit" title="Pulihkan" aria-label="Pulihkan"><i class="bi bi-arrow-counterclockwise"></i></button>
                                    </form>
                                    <form class="d-inline" method="post" action="<?= base_url('admin/backup/' . rawurlencode($b['name']) . '/hapus') ?>"
                                          data-confirm="Berkas backup ini dihapus permanen dari server." data-confirm-title="Hapus backup?" data-confirm-btn="Ya, hapus" data-confirm-tone="danger">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-soft btn-icon text-danger" type="submit" title="Hapus" aria-label="Hapus"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="card-body"><?= view('partials/empty', ['icon' => 'bi-database', 'heading' => 'Belum ada backup', 'text' => 'Buat backup pertama Anda sekarang.']) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
