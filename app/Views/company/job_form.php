<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php
$isEdit = $job !== null;
$action = $formAction ?? ($isEdit ? base_url('perusahaan/lowongan/' . (int) $job->id) : base_url('perusahaan/lowongan'));
$cancel = $cancelUrl ?? base_url('perusahaan/lowongan');
$v      = static fn (string $k, $default = '') => old($k, $isEdit ? ($job->{$k} ?? $default) : $default);

// Baris berkas persyaratan: dari input lama (bila validasi gagal) atau dari database / bawaan.
$oldDocs = service('request')->getOldInput('docs');
$rows    = [];
if (is_array($oldDocs)) {
    foreach ($oldDocs as $d) {
        if (is_array($d)) {
            $rows[] = (object) ['id' => (int) ($d['id'] ?? 0), 'label' => (string) ($d['label'] ?? ''), 'is_required' => ! empty($d['required']) ? 1 : 0];
        }
    }
} else {
    $rows = $docs;
}
?>

<form method="post" action="<?= $action ?>" novalidate>
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3"><div class="card-body p-4">
                <h2 class="h5 fw-bold mb-4"><?= $isEdit ? 'Ubah lowongan' : 'Informasi lowongan' ?></h2>
                <div class="row g-3">
                    <?php if (isset($companies)): ?>
                    <div class="col-12">
                        <label class="form-label" for="company_id">Perusahaan</label>
                        <select id="company_id" name="company_id" class="form-select<?= is_invalid('company_id') ?>" required>
                            <option value="">— Pilih perusahaan —</option>
                            <?php foreach ($companies as $co): ?>
                                <option value="<?= (int) $co->id ?>" <?= (int) $v('company_id') === (int) $co->id ? 'selected' : '' ?>><?= esc($co->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error('company_id') ?>
                        <div class="form-text">Nama &amp; logo perusahaan ini tampil di lowongan. Pelamar dikelola oleh admin, bukan oleh perusahaan.</div>
                    </div>
                    <?php endif; ?>
                    <div class="col-12">
                        <label class="form-label" for="title">Judul lowongan</label>
                        <input type="text" id="title" name="title" class="form-control<?= is_invalid('title') ?>" maxlength="160" value="<?= esc($v('title'), 'attr') ?>" placeholder="Contoh: Staf Administrasi Gudang" required>
                        <?= field_error('title') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="category_id">Kategori</label>
                        <select id="category_id" name="category_id" class="form-select<?= is_invalid('category_id') ?>">
                            <option value="">— Pilih kategori —</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c->id ?>" <?= (int) $v('category_id') === (int) $c->id ? 'selected' : '' ?>><?= esc($c->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error('category_id') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="job_type">Tipe pekerjaan</label>
                        <select id="job_type" name="job_type" class="form-select<?= is_invalid('job_type') ?>" required>
                            <?php foreach (job_types() as $k => $label): ?>
                                <option value="<?= $k ?>" <?= $v('job_type', 'full_time') === $k ? 'selected' : '' ?>><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= field_error('job_type') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="location">Lokasi penempatan</label>
                        <input type="text" id="location" name="location" class="form-control<?= is_invalid('location') ?>" maxlength="120" value="<?= esc($v('location'), 'attr') ?>" placeholder="Kota atau Remote" required>
                        <?= field_error('location') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="deadline">Batas lamaran</label>
                        <input type="date" id="deadline" name="deadline" class="form-control<?= is_invalid('deadline') ?>" value="<?= esc($v('deadline'), 'attr') ?>">
                        <?= field_error('deadline') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="salary_min">Gaji minimum (Rp)</label>
                        <input type="number" id="salary_min" name="salary_min" class="form-control<?= is_invalid('salary_min') ?>" min="0" step="1" inputmode="numeric" value="<?= esc($v('salary_min'), 'attr') ?>">
                        <?= field_error('salary_min') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="salary_max">Gaji maksimum (Rp)</label>
                        <input type="number" id="salary_max" name="salary_max" class="form-control<?= is_invalid('salary_max') ?>" min="0" step="1" inputmode="numeric" value="<?= esc($v('salary_max'), 'attr') ?>">
                        <?= field_error('salary_max') ?>
                        <div class="form-text">Kosongkan keduanya bila gaji dirahasiakan.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">Deskripsi pekerjaan</label>
                        <textarea id="description" name="description" rows="7" maxlength="10000" class="form-control<?= is_invalid('description') ?>" required><?= esc($v('description')) ?></textarea>
                        <?= field_error('description') ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="requirements">Persyaratan</label>
                        <textarea id="requirements" name="requirements" rows="5" maxlength="10000" class="form-control<?= is_invalid('requirements') ?>"><?= esc($v('requirements')) ?></textarea>
                        <?= field_error('requirements') ?>
                    </div>
                </div>
            </div></div>

            <div class="card"><div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                    <h2 class="h5 fw-bold mb-0">Berkas yang diminta dari pelamar</h2>
                    <button type="button" class="btn btn-soft btn-sm" id="doc-add"><i class="bi bi-plus-lg me-1"></i>Tambah berkas</button>
                </div>
                <p class="text-muted small mb-3">Pelamar wajib mengunggah berkas bertanda <em>Wajib</em> sebelum dapat mengirim lamaran. Maksimal 10 berkas.</p>
                <div id="docs-list" data-max="10">
                    <?php foreach ($rows as $i => $d): ?>
                        <div class="doc-row d-flex flex-wrap gap-2 align-items-center mb-2">
                            <input type="hidden" data-name="id" name="docs[<?= $i ?>][id]" value="<?= (int) $d->id ?>">
                            <input type="text" class="form-control flex-grow-1" style="min-width:180px;width:auto" data-name="label" name="docs[<?= $i ?>][label]" maxlength="100" value="<?= esc($d->label, 'attr') ?>" placeholder="Nama berkas, mis. CV" aria-label="Nama berkas">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" role="switch" data-name="required" name="docs[<?= $i ?>][required]" value="1" id="docreq-<?= $i ?>" <?= (int) $d->is_required ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="docreq-<?= $i ?>">Wajib</label>
                            </div>
                            <button type="button" class="btn btn-soft btn-icon text-danger" data-doc-remove title="Hapus berkas" aria-label="Hapus berkas"><i class="bi bi-trash3"></i></button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div id="docs-empty" class="text-muted small d-none"><i class="bi bi-info-circle me-1"></i>Belum ada berkas yang diminta. Pelamar dapat melamar tanpa unggahan berkas.</div>
                <template id="doc-row-tpl">
                    <div class="doc-row d-flex flex-wrap gap-2 align-items-center mb-2">
                        <input type="hidden" data-name="id" value="0">
                        <input type="text" class="form-control flex-grow-1" style="min-width:180px;width:auto" data-name="label" maxlength="100" placeholder="Nama berkas, mis. Ijazah" aria-label="Nama berkas">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" data-name="required" value="1" checked>
                            <label class="form-check-label small">Wajib</label>
                        </div>
                        <button type="button" class="btn btn-soft btn-icon text-danger" data-doc-remove title="Hapus berkas" aria-label="Hapus berkas"><i class="bi bi-trash3"></i></button>
                    </div>
                </template>
            </div></div>
        </div>

        <div class="col-lg-4">
            <div class="card sticky-side"><div class="card-body p-4">
                <h3 class="h6 fw-bold mb-3">Publikasi</h3>
                <label class="form-label" for="status">Status lowongan</label>
                <select id="status" name="status" class="form-select<?= is_invalid('status') ?>">
                    <?php foreach (['open' => 'Dibuka (tampil publik)', 'draft' => 'Draf (disembunyikan)', 'closed' => 'Ditutup'] as $k => $label): ?>
                        <option value="<?= $k ?>" <?= $v('status', 'open') === $k ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('status') ?>
                <div class="d-grid gap-2 mt-4">
                    <button class="btn btn-accent" type="submit"><i class="bi bi-check2 me-1"></i><?= $isEdit ? 'Simpan perubahan' : 'Simpan lowongan' ?></button>
                    <a class="btn btn-soft" href="<?= $cancel ?>">Batal</a>
                </div>
            </div></div>
        </div>
    </div>
</form>

<?= $this->endSection() ?>
