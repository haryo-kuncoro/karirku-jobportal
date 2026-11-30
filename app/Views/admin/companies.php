<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>

<div class="card">
    <div class="card-body">
        <form class="row g-2" method="get" action="<?= base_url('admin/perusahaan') ?>">
            <div class="col-md-6"><input type="search" class="form-control" name="q" value="<?= esc($q, 'attr') ?>" maxlength="100" placeholder="Cari nama perusahaan, email, lokasi…" aria-label="Cari"></div>
            <div class="col-md-3">
                <select class="form-select" name="verifikasi" data-autosubmit aria-label="Filter verifikasi">
                    <option value="">Semua</option>
                    <option value="0" <?= $filter === '0' ? 'selected' : '' ?>>Belum terverifikasi</option>
                    <option value="1" <?= $filter === '1' ? 'selected' : '' ?>>Terverifikasi</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search me-1"></i>Cari</button>
                <?php if ($q !== '' || $filter !== ''): ?><a class="btn btn-soft btn-icon" href="<?= base_url('admin/perusahaan') ?>" aria-label="Reset"><i class="bi bi-x-lg"></i></a><?php endif; ?>
            </div>
        </form>
    </div>

    <?php if ($page->items): ?>
        <div class="table-responsive">
            <table class="table table-modern mb-0">
                <thead><tr><th>Perusahaan</th><th>Kontak</th><th class="text-center">Lowongan</th><th>Verifikasi</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($page->items as $c): ?>
                    <tr>
                        <td>
                            <div class="fw-600"><?= esc($c->name) ?></div>
                            <div class="text-muted small-xs"><?= esc($c->industry ?: '-') ?> · <?= esc($c->location ?: '-') ?></div>
                        </td>
                        <td><div class="small"><?= esc($c->owner_name) ?></div><div class="text-muted small-xs"><?= esc($c->owner_email) ?> <?= $c->is_active ? '' : badge('Nonaktif', 'secondary') ?></div></td>
                        <td class="text-center"><?= (int) $c->total_jobs ?></td>
                        <td><?= (int) $c->is_verified ? badge('Terverifikasi', 'success', 'bi-patch-check-fill') : badge('Menunggu', 'warning', 'bi-hourglass-split') ?></td>
                        <td class="text-end">
                            <form class="d-inline" method="post" action="<?= base_url('admin/perusahaan/' . (int) $c->id . '/verifikasi') ?>"
                                  data-confirm="<?= (int) $c->is_verified ? 'Verifikasi dicabut: lowongan perusahaan ini disembunyikan dari situs publik.' : 'Perusahaan ini akan terverifikasi dan lowongannya tampil di situs publik.' ?>"
                                  data-confirm-title="<?= (int) $c->is_verified ? 'Cabut verifikasi?' : 'Verifikasi perusahaan?' ?>" data-confirm-btn="<?= (int) $c->is_verified ? 'Ya, cabut' : 'Ya, verifikasi' ?>" data-confirm-tone="<?= (int) $c->is_verified ? 'danger' : 'accent' ?>">
                                <?= csrf_field() ?>
                                <button class="btn <?= (int) $c->is_verified ? 'btn-soft' : 'btn-accent' ?> btn-sm" type="submit">
                                    <i class="bi <?= (int) $c->is_verified ? 'bi-patch-minus' : 'bi-patch-check' ?> me-1"></i><?= (int) $c->is_verified ? 'Cabut' : 'Verifikasi' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-body pt-0"><?= $page->links() ?></div>
    <?php else: ?>
        <div class="card-body pt-0"><?= view('partials/empty', ['icon' => 'bi-building', 'heading' => 'Perusahaan tidak ditemukan']) ?></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
