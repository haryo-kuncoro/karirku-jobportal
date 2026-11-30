<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php $c = $company; $maxLogo = (int) jp('maxLogoKb'); ?>

<div class="row g-3">
    <div class="col-lg-8">
        <form class="card" method="post" action="<?= base_url('perusahaan/profil') ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-1">Profil perusahaan</h2>
                <p class="text-muted small mb-4">Ditampilkan pada halaman lowongan Anda.</p>

                <div class="d-flex align-items-center gap-3 mb-4">
                    <?= company_logo((int) $c->id, $c->logo, $c->name, 'lg') ?>
                    <div class="flex-grow-1">
                        <label class="form-label" for="logo">Logo perusahaan</label>
                        <input type="file" id="logo" name="logo" class="form-control<?= is_invalid('logo') ?>" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-max-kb="<?= $maxLogo ?>">
                        <?= field_error('logo') ?>
                        <div class="form-text">JPG, PNG, atau WebP — maks. <?= esc(\App\Libraries\FileStore::humanKb($maxLogo)) ?>.</div>
                        <?php if ($c->logo): ?>
                            <div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="remove_logo" name="remove_logo" value="1"><label class="form-check-label small" for="remove_logo">Hapus logo saat ini</label></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="name">Nama perusahaan</label>
                        <input type="text" id="name" name="name" class="form-control<?= is_invalid('name') ?>" maxlength="160" value="<?= esc(old('name', $c->name), 'attr') ?>" required>
                        <?= field_error('name') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="industry">Bidang usaha</label>
                        <input type="text" id="industry" name="industry" class="form-control<?= is_invalid('industry') ?>" maxlength="100" value="<?= esc(old('industry', $c->industry), 'attr') ?>" placeholder="Contoh: Perangkat lunak">
                        <?= field_error('industry') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="location">Lokasi</label>
                        <input type="text" id="location" name="location" class="form-control<?= is_invalid('location') ?>" maxlength="120" value="<?= esc(old('location', $c->location), 'attr') ?>" placeholder="Kota, provinsi">
                        <?= field_error('location') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="website">Website</label>
                        <input type="url" id="website" name="website" class="form-control<?= is_invalid('website') ?>" maxlength="200" value="<?= esc(old('website', $c->website), 'attr') ?>" placeholder="https://contoh.co.id">
                        <?= field_error('website') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="phone">Telepon</label>
                        <input type="text" id="phone" name="phone" class="form-control<?= is_invalid('phone') ?>" maxlength="30" value="<?= esc(old('phone', $c->phone), 'attr') ?>">
                        <?= field_error('phone') ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">Tentang perusahaan</label>
                        <textarea id="description" name="description" rows="6" maxlength="3000" class="form-control<?= is_invalid('description') ?>"><?= esc(old('description', $c->description)) ?></textarea>
                        <?= field_error('description') ?>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-transparent p-3"><button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Simpan profil</button></div>
        </form>
    </div>
    <div class="col-lg-4">
        <div class="card"><div class="card-body p-4">
            <h3 class="h6 fw-bold mb-3">Status verifikasi</h3>
            <?= (int) $c->is_verified ? badge('Terverifikasi', 'success', 'bi-patch-check-fill') : badge('Menunggu verifikasi', 'warning', 'bi-hourglass-split') ?>
            <p class="text-muted small mt-3 mb-0">Hanya perusahaan terverifikasi yang lowongannya tampil di situs publik.</p>
        </div></div>
    </div>
</div>

<?= $this->endSection() ?>
