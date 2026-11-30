<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>

<div class="row g-3">
    <div class="col-lg-4">
        <form class="card" method="post" action="<?= base_url('admin/kategori') ?>" novalidate>
            <?= csrf_field() ?>
            <div class="card-body p-4">
                <h2 class="h6 fw-bold mb-3">Tambah kategori</h2>
                <label class="form-label" for="name">Nama kategori</label>
                <input type="text" id="name" name="name" class="form-control<?= is_invalid('name') ?>" maxlength="100" value="<?= esc(old('name'), 'attr') ?>" required>
                <?= field_error('name') ?>
                <button class="btn btn-accent w-100 mt-3" type="submit"><i class="bi bi-plus-lg me-1"></i>Tambah</button>
            </div>
        </form>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <form class="row g-2" method="get" action="<?= base_url('admin/kategori') ?>">
                    <div class="col-8"><input type="search" class="form-control" name="q" value="<?= esc($q, 'attr') ?>" maxlength="100" placeholder="Cari kategori…" aria-label="Cari"></div>
                    <div class="col-4 d-flex gap-2">
                        <button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search me-1"></i>Cari</button>
                        <?php if ($q !== ''): ?><a class="btn btn-soft btn-icon" href="<?= base_url('admin/kategori') ?>" aria-label="Reset"><i class="bi bi-x-lg"></i></a><?php endif; ?>
                    </div>
                </form>
            </div>

            <?php if ($page->items): ?>
                <div class="table-responsive">
                    <table class="table table-modern mb-0">
                        <thead><tr><th>Nama</th><th class="text-center">Lowongan</th><th class="text-end">Aksi</th></tr></thead>
                        <tbody>
                        <?php foreach ($page->items as $k): ?>
                            <tr>
                                <td style="min-width:220px">
                                    <form class="d-flex gap-2" method="post" action="<?= base_url('admin/kategori/' . (int) $k->id) ?>"
                                          data-confirm="Nama kategori akan diperbarui." data-confirm-title="Simpan perubahan?" data-confirm-btn="Ya, simpan" data-confirm-icon="question">
                                        <?= csrf_field() ?>
                                        <input type="text" class="form-control form-control-sm" name="name" maxlength="100" value="<?= esc($k->name, 'attr') ?>" aria-label="Nama kategori" required>
                                        <button class="btn btn-soft btn-sm" type="submit" title="Simpan"><i class="bi bi-check2"></i></button>
                                    </form>
                                </td>
                                <td class="text-center"><?= (int) $k->total_jobs ?></td>
                                <td class="text-end">
                                    <form class="d-inline" method="post" action="<?= base_url('admin/kategori/' . (int) $k->id . '/hapus') ?>"
                                          data-confirm="Kategori &quot;<?= esc($k->name, 'attr') ?>&quot; dipindahkan ke tong sampah. Lowongan yang memakainya tetap ada tanpa kategori di daftar."
                                          data-confirm-title="Hapus kategori?" data-confirm-btn="Ya, hapus" data-confirm-tone="danger">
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
                <div class="card-body pt-0"><?= view('partials/empty', ['icon' => 'bi-tags', 'heading' => 'Belum ada kategori']) ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
