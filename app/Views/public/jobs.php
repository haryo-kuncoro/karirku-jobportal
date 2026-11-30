<?= $this->extend('layouts/public') ?>
<?= $this->section('content') ?>

<div class="container">
    <div class="page-head">
        <h1 class="h3">Cari Lowongan</h1>
        <p class="text-muted mb-0">Temukan posisi yang sesuai dengan keahlian dan minat Anda.</p>
    </div>

    <form class="card mb-4" method="get" action="<?= base_url('lowongan') ?>" role="search">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-lg-4">
                    <label class="form-label" for="q">Kata kunci</label>
                    <input type="search" id="q" class="form-control" name="q" maxlength="100" value="<?= esc($filters['q'], 'attr') ?>" placeholder="Posisi, perusahaan, deskripsi">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="lokasi">Lokasi</label>
                    <input type="text" id="lokasi" class="form-control" name="lokasi" maxlength="100" value="<?= esc($filters['lokasi'], 'attr') ?>" placeholder="Kota">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="kategori">Kategori</label>
                    <select id="kategori" class="form-select" name="kategori">
                        <option value="">Semua</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c->id ?>" <?= (int) $filters['kategori'] === (int) $c->id ? 'selected' : '' ?>><?= esc($c->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="tipe">Tipe</label>
                    <select id="tipe" class="form-select" name="tipe">
                        <option value="">Semua</option>
                        <?php foreach (job_types() as $k => $v): ?>
                            <option value="<?= esc($k, 'attr') ?>" <?= $filters['tipe'] === $k ? 'selected' : '' ?>><?= esc($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2 d-flex align-items-end gap-2">
                    <button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-search me-1"></i>Cari</button>
                    <?php if ($filters['q'] !== '' || $filters['lokasi'] !== '' || $filters['kategori'] || $filters['tipe'] !== ''): ?>
                        <a class="btn btn-soft btn-icon" href="<?= base_url('lowongan') ?>" title="Reset filter" aria-label="Reset filter"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </form>

    <?php if ($page->items): ?>
        <div class="d-flex flex-column gap-3">
            <?php foreach ($page->items as $job): ?>
                <?= view('partials/job_card', ['job' => $job, 'applied' => $applied]) ?>
            <?php endforeach; ?>
        </div>
        <?= $page->links() ?>
    <?php else: ?>
        <div class="card"><div class="card-body"><?= view('partials/empty', ['icon' => 'bi-search', 'heading' => 'Lowongan tidak ditemukan', 'text' => 'Coba ubah kata kunci atau longgarkan filter pencarian.']) ?></div></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
