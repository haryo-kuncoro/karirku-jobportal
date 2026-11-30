<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>

<div class="card">
    <div class="card-body">
        <div class="row g-2">
            <div class="col-lg">
                <form class="row g-2" method="get" action="<?= base_url('perusahaan/lowongan') ?>">
                    <div class="col-md-6"><input type="search" class="form-control" name="q" value="<?= esc($q, 'attr') ?>" maxlength="100" placeholder="Cari judul atau lokasi…" aria-label="Cari"></div>
                    <div class="col-md-3">
                        <select class="form-select" name="status" data-autosubmit aria-label="Filter status">
                            <option value="">Semua status</option>
                            <?php foreach (['open' => 'Dibuka', 'closed' => 'Ditutup', 'draft' => 'Draf'] as $k => $v): ?>
                                <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search me-1"></i>Cari</button>
                        <?php if ($q !== '' || $status !== ''): ?><a class="btn btn-soft btn-icon" href="<?= base_url('perusahaan/lowongan') ?>" aria-label="Reset"><i class="bi bi-x-lg"></i></a><?php endif; ?>
                    </div>
                </form>
            </div>
            <div class="col-lg-auto"><a class="btn btn-accent w-100" href="<?= base_url('perusahaan/lowongan/baru') ?>"><i class="bi bi-plus-lg me-1"></i>Pasang lowongan</a></div>
        </div>
    </div>

    <?php if ($page->items): ?>
        <div class="table-responsive">
            <table class="table table-modern mb-0">
                <thead><tr><th>Lowongan</th><th>Status</th><th>Batas</th><th class="text-center">Pelamar</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($page->items as $j): ?>
                    <tr>
                        <td>
                            <div class="fw-600"><?= esc($j->title) ?></div>
                            <div class="text-muted small-xs"><i class="bi bi-geo-alt"></i> <?= esc($j->location) ?> · <?= esc(job_type_label($j->job_type)) ?></div>
                        </td>
                        <td><?= job_status_badge($j->status, $j->deadline) ?></td>
                        <td class="text-nowrap"><?= esc(tgl($j->deadline)) ?></td>
                        <td class="text-center">
                            <a class="fw-600" href="<?= base_url('perusahaan/lowongan/' . (int) $j->id . '/pelamar') ?>"><?= (int) $j->total_apps ?></a>
                            <?php if ((int) $j->pending_apps > 0): ?><span class="badge badge-soft-warning ms-1"><?= (int) $j->pending_apps ?> baru</span><?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-soft btn-icon" href="<?= base_url('perusahaan/lowongan/' . (int) $j->id . '/pelamar') ?>" title="Lihat pelamar" aria-label="Lihat pelamar"><i class="bi bi-people"></i></a>
                            <a class="btn btn-soft btn-icon" href="<?= base_url('perusahaan/lowongan/' . (int) $j->id . '/ubah') ?>" title="Ubah" aria-label="Ubah"><i class="bi bi-pencil"></i></a>
                            <form class="d-inline" method="post" action="<?= base_url('perusahaan/lowongan/' . (int) $j->id . '/status') ?>"
                                  data-confirm="<?= $j->status === 'open' ? 'Lowongan akan ditutup dan tidak lagi tampil di situs publik.' : 'Lowongan akan dibuka dan tampil di situs publik.' ?>"
                                  data-confirm-title="<?= $j->status === 'open' ? 'Tutup lowongan?' : 'Buka lowongan?' ?>" data-confirm-btn="<?= $j->status === 'open' ? 'Ya, tutup' : 'Ya, buka' ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="<?= $j->status === 'open' ? 'closed' : 'open' ?>">
                                <button class="btn btn-soft btn-icon" type="submit" title="<?= $j->status === 'open' ? 'Tutup lowongan' : 'Buka lowongan' ?>" aria-label="Ubah status"><i class="bi <?= $j->status === 'open' ? 'bi-door-closed' : 'bi-door-open' ?>"></i></button>
                            </form>
                            <form class="d-inline" method="post" action="<?= base_url('perusahaan/lowongan/' . (int) $j->id . '/hapus') ?>"
                                  data-confirm="Lowongan &quot;<?= esc($j->title, 'attr') ?>&quot; dipindahkan ke tong sampah. Anda dapat memulihkannya kapan saja."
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
        <div class="card-body pt-0"><?= view('partials/empty', ['icon' => 'bi-briefcase', 'heading' => 'Belum ada lowongan', 'text' => 'Pasang lowongan pertama Anda untuk mulai menerima pelamar.']) ?></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
