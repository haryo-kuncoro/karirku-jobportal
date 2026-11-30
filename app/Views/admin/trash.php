<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>

<div class="alert alert-info small d-flex gap-2"><i class="bi bi-info-circle-fill mt-1"></i>
    <div>Data yang dihapus disimpan di sini. <strong>Pulihkan</strong> untuk mengembalikannya<?= $isSuper ? '; <strong>hapus permanen</strong> (khusus superadmin) menghapus data beserta berkas fisiknya dan tidak dapat dibatalkan' : '' ?>.</div>
</div>

<ul class="nav nav-pills gap-2 mb-3">
    <?php foreach ($entities as $key => $meta): ?>
        <li class="nav-item">
            <a class="btn btn-sm <?= $entity === $key ? 'btn-primary' : 'btn-soft' ?>" href="<?= base_url('admin/sampah?e=' . $key) ?>">
                <i class="bi <?= $meta['icon'] ?> me-1"></i><?= esc($meta['label']) ?>
                <span class="badge <?= $entity === $key ? 'text-bg-light' : 'badge-soft-secondary' ?> ms-1"><?= (int) $counts[$key] ?></span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="card">
    <div class="card-body">
        <form class="row g-2" method="get" action="<?= base_url('admin/sampah') ?>">
            <input type="hidden" name="e" value="<?= esc($entity, 'attr') ?>">
            <div class="col-md-9"><input type="search" class="form-control" name="q" value="<?= esc($q, 'attr') ?>" maxlength="100" placeholder="Cari di tong sampah…" aria-label="Cari"></div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search me-1"></i>Cari</button>
                <?php if ($q !== ''): ?><a class="btn btn-soft btn-icon" href="<?= base_url('admin/sampah?e=' . $entity) ?>" aria-label="Reset"><i class="bi bi-x-lg"></i></a><?php endif; ?>
            </div>
        </form>
    </div>

    <?php if ($page->items): ?>
        <div class="table-responsive">
            <table class="table table-modern mb-0">
                <thead><tr><th>#</th><th>Data</th><th>Dihapus</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($page->items as $r): ?>
                    <tr>
                        <td class="text-muted"><?= (int) $r->id ?></td>
                        <td><div class="fw-600"><?= esc($r->title) ?></div><div class="text-muted small-xs"><?= esc($r->subtitle) ?></div></td>
                        <td class="text-nowrap"><?= esc(tgl($r->deleted_at, true)) ?></td>
                        <td class="text-end text-nowrap">
                            <form class="d-inline" method="post" action="<?= base_url('admin/sampah/pulihkan') ?>"
                                  data-confirm="Data &quot;<?= esc($r->title, 'attr') ?>&quot; akan dipulihkan."
                                  data-confirm-title="Pulihkan data?" data-confirm-btn="Ya, pulihkan" data-confirm-icon="question">
                                <?= csrf_field() ?>
                                <input type="hidden" name="entity" value="<?= esc($entity, 'attr') ?>">
                                <input type="hidden" name="id" value="<?= (int) $r->id ?>">
                                <button class="btn btn-soft btn-sm" type="submit"><i class="bi bi-arrow-counterclockwise me-1"></i>Pulihkan</button>
                            </form>
                            <?php if ($isSuper): ?>
                                <form class="d-inline" method="post" action="<?= base_url('admin/sampah/hapus-permanen') ?>"
                                      data-confirm="&quot;<?= esc($r->title, 'attr') ?>&quot; dihapus PERMANEN beserta data dan berkas terkait. Tindakan ini tidak dapat dibatalkan."
                                      data-confirm-title="Hapus permanen?" data-confirm-btn="Ya, hapus permanen" data-confirm-tone="danger">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="entity" value="<?= esc($entity, 'attr') ?>">
                                    <input type="hidden" name="id" value="<?= (int) $r->id ?>">
                                    <button class="btn btn-soft btn-sm text-danger" type="submit"><i class="bi bi-x-octagon me-1"></i>Hapus permanen</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-body pt-0"><?= $page->links() ?></div>
    <?php else: ?>
        <div class="card-body pt-0"><?= view('partials/empty', ['icon' => 'bi-trash3', 'heading' => 'Tong sampah kosong', 'text' => 'Tidak ada data ' . strtolower($entities[$entity]['label']) . ' yang dihapus.']) ?></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
