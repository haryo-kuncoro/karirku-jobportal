<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>

<div class="card">
    <div class="card-body">
        <form class="row g-2" method="get" action="<?= base_url('pelamar/lamaran') ?>">
            <div class="col-md-6">
                <input type="search" class="form-control" name="q" value="<?= esc($q, 'attr') ?>" maxlength="100" placeholder="Cari posisi atau perusahaan…" aria-label="Cari">
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status" data-autosubmit aria-label="Filter status">
                    <option value="">Semua status</option>
                    <?php foreach (['pending' => 'Menunggu', 'reviewed' => 'Ditinjau', 'accepted' => 'Diterima', 'rejected' => 'Ditolak'] as $k => $v): ?>
                        <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search me-1"></i>Cari</button>
                <?php if ($q !== '' || $status !== ''): ?><a class="btn btn-soft btn-icon" href="<?= base_url('pelamar/lamaran') ?>" aria-label="Reset"><i class="bi bi-x-lg"></i></a><?php endif; ?>
            </div>
        </form>
    </div>

    <?php if ($page->items): ?>
        <div class="table-responsive">
            <table class="table table-modern mb-0">
                <thead><tr><th>Posisi</th><th>Perusahaan</th><th>Dikirim</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($page->items as $a): ?>
                    <tr>
                        <td>
                            <div class="fw-600"><?= esc($a->title) ?></div>
                            <div class="text-muted small-xs"><i class="bi bi-geo-alt"></i> <?= esc($a->location) ?><?= $a->job_deleted ? ' · <span class="text-danger">lowongan dihapus</span>' : '' ?></div>
                        </td>
                        <td><?= esc($a->company_name) ?></td>
                        <td class="text-nowrap"><?= esc(tgl($a->created_at, true)) ?></td>
                        <td><?= app_status_badge($a->status) ?></td>
                        <td class="text-end"><a class="btn btn-soft btn-sm" href="<?= base_url('pelamar/lamaran/' . (int) $a->id) ?>">Detail</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-body pt-0"><?= $page->links() ?></div>
    <?php else: ?>
        <div class="card-body pt-0"><?= view('partials/empty', ['icon' => 'bi-clock-history', 'heading' => 'Belum ada riwayat lamaran', 'text' => 'Lamaran yang Anda kirim akan muncul di sini.']) ?></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
