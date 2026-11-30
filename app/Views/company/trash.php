<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>

<div class="alert alert-info small d-flex gap-2"><i class="bi bi-info-circle-fill mt-1"></i><div>Lowongan yang Anda hapus tersimpan di sini. Pulihkan kapan saja untuk menampilkannya kembali beserta pelamarnya.</div></div>

<div class="card">
    <div class="card-body">
        <form class="row g-2" method="get" action="<?= base_url('perusahaan/sampah') ?>">
            <div class="col-md-9"><input type="search" class="form-control" name="q" value="<?= esc($q, 'attr') ?>" maxlength="100" placeholder="Cari judul lowongan…" aria-label="Cari"></div>
            <div class="col-md-3"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-search me-1"></i>Cari</button></div>
        </form>
    </div>
    <?php if ($page->items): ?>
        <div class="table-responsive">
            <table class="table table-modern mb-0">
                <thead><tr><th>Lowongan</th><th>Dihapus</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($page->items as $j): ?>
                    <tr>
                        <td><div class="fw-600"><?= esc($j->title) ?></div><div class="text-muted small-xs"><i class="bi bi-geo-alt"></i> <?= esc($j->location) ?></div></td>
                        <td class="text-nowrap"><?= esc(tgl($j->deleted_at, true)) ?></td>
                        <td class="text-end">
                            <form class="d-inline" method="post" action="<?= base_url('perusahaan/sampah/' . (int) $j->id . '/pulihkan') ?>"
                                  data-confirm="Lowongan &quot;<?= esc($j->title, 'attr') ?>&quot; akan dipulihkan ke daftar lowongan Anda."
                                  data-confirm-title="Pulihkan lowongan?" data-confirm-btn="Ya, pulihkan" data-confirm-icon="question">
                                <?= csrf_field() ?>
                                <button class="btn btn-soft btn-sm" type="submit"><i class="bi bi-arrow-counterclockwise me-1"></i>Pulihkan</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-body pt-0"><?= $page->links() ?></div>
    <?php else: ?>
        <div class="card-body pt-0"><?= view('partials/empty', ['icon' => 'bi-trash3', 'heading' => 'Tong sampah kosong']) ?></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
