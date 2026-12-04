<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>

<?php $source = $source ?? ''; ?>
<div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
    <a class="btn btn-accent" href="<?= base_url('admin/lowongan/baru') ?>"><i class="bi bi-plus-lg me-1"></i>Pasang lowongan</a>
</div>

<div class="card">
    <div class="card-body">
        <form class="row g-2" method="get" action="<?= base_url('admin/lowongan') ?>">
            <div class="col-md-4"><input type="search" class="form-control" name="q" value="<?= esc($q, 'attr') ?>" maxlength="100" placeholder="Cari judul, perusahaan, lokasi…" aria-label="Cari"></div>
            <div class="col-md-2">
                <select class="form-select" name="sumber" data-autosubmit aria-label="Filter sumber">
                    <option value="">Semua sumber</option>
                    <option value="admin" <?= $source === 'admin' ? 'selected' : '' ?>>Diunggah admin</option>
                    <option value="perusahaan" <?= $source === 'perusahaan' ? 'selected' : '' ?>>Diunggah perusahaan</option>
                </select>
            </div>
            <div class="col-md-3">
                <select class="form-select" name="status" data-autosubmit aria-label="Filter status">
                    <option value="">Semua status</option>
                    <?php foreach (['open' => 'Dibuka', 'closed' => 'Ditutup', 'draft' => 'Draf'] as $k => $v): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search me-1"></i>Cari</button>
                <?php if ($q !== '' || $status !== '' || $source !== ''): ?><a class="btn btn-soft btn-icon" href="<?= base_url('admin/lowongan') ?>" aria-label="Reset"><i class="bi bi-x-lg"></i></a><?php endif; ?>
            </div>
        </form>
    </div>

    <?php if ($page->items): ?>
        <div class="table-responsive">
            <table class="table table-modern mb-0">
                <thead><tr><th>Lowongan</th><th>Perusahaan</th><th>Status</th><th>Batas</th><th class="text-center">Pelamar</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($page->items as $j): ?>
                    <tr>
                        <td>
                            <div class="fw-600"><?= $j->status === 'open' && (int) $j->is_verified ? '<a href="' . esc(base_url('lowongan/' . $j->public_token), 'attr') . '" target="_blank" rel="noopener">' . esc($j->title) . '</a>' : esc($j->title) ?></div>
                            <div class="text-muted small-xs"><?= $j->pinned_at ? badge('Disematkan', 'warning', 'bi-pin-angle-fill') . ' ' : '' ?><?= $j->posted_by_admin ? badge('Diunggah admin', 'primary') . ' ' : '' ?><i class="bi bi-geo-alt"></i> <?= esc($j->location) ?> · <?= esc(job_type_label($j->job_type)) ?></div>
                        </td>
                        <td><?= esc($j->company_name) ?> <?= (int) $j->is_verified ? '' : badge('Belum verifikasi', 'warning') ?></td>
                        <td><?= job_status_badge($j->status, $j->deadline) ?></td>
                        <td class="text-nowrap"><?= esc(tgl($j->deadline)) ?></td>
                        <td class="text-center"><?= $j->posted_by_admin ? '<a class="fw-600" href="' . esc(base_url('admin/lowongan/' . (int) $j->id . '/pelamar'), 'attr') . '">' . (int) $j->total_apps . '</a>' : (int) $j->total_apps ?></td>
                        <td class="text-end text-nowrap">
                            <?php if ($j->posted_by_admin): ?>
                                <a class="btn btn-soft btn-icon" href="<?= base_url('admin/lowongan/' . (int) $j->id . '/pelamar') ?>" title="Kelola pelamar" aria-label="Kelola pelamar"><i class="bi bi-people"></i></a>
                                <a class="btn btn-soft btn-icon" href="<?= base_url('admin/lowongan/' . (int) $j->id . '/ubah') ?>" title="Ubah" aria-label="Ubah"><i class="bi bi-pencil"></i></a>
                            <?php endif; ?>
                            <form class="d-inline" method="post" action="<?= base_url('admin/lowongan/' . (int) $j->id . '/sematkan') ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-soft btn-icon<?= $j->pinned_at ? ' text-warning' : '' ?>" type="submit" title="<?= $j->pinned_at ? 'Lepas sematan' : 'Sematkan' ?>" aria-label="<?= $j->pinned_at ? 'Lepas sematan' : 'Sematkan' ?>"><i class="bi <?= $j->pinned_at ? 'bi-pin-angle-fill' : 'bi-pin-angle' ?>"></i></button>
                            </form>
                            <form class="d-inline" method="post" action="<?= base_url('admin/lowongan/' . (int) $j->id . '/status') ?>"
                                  data-confirm="<?= $j->status === 'open' ? 'Lowongan ditutup dan tidak tampil di situs publik.' : 'Lowongan dibuka dan tampil di situs publik.' ?>"
                                  data-confirm-title="<?= $j->status === 'open' ? 'Tutup lowongan?' : 'Buka lowongan?' ?>" data-confirm-btn="Ya, lanjutkan">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="<?= $j->status === 'open' ? 'closed' : 'open' ?>">
                                <button class="btn btn-soft btn-icon" type="submit" title="<?= $j->status === 'open' ? 'Tutup' : 'Buka' ?>" aria-label="Ubah status"><i class="bi <?= $j->status === 'open' ? 'bi-door-closed' : 'bi-door-open' ?>"></i></button>
                            </form>
                            <form class="d-inline" method="post" action="<?= base_url('admin/lowongan/' . (int) $j->id . '/hapus') ?>"
                                  data-confirm="&quot;<?= esc($j->title, 'attr') ?>&quot; dipindahkan ke tong sampah dan dapat dipulihkan."
                                  data-confirm-title="Hapus lowongan?" data-confirm-btn="Ya, hapus" data-confirm-tone="danger">
                                <?= csrf_field() ?>
                                <button class="btn btn-soft btn-icon text-danger" type="submit" title="Hapus" aria-label="Hapus"><i class="bi bi-trash3"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-body pt-0"><?= $page->links() ?></div>
    <?php else: ?>
        <div class="card-body pt-0"><?= view('partials/empty', ['icon' => 'bi-briefcase', 'heading' => 'Lowongan tidak ditemukan']) ?></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
