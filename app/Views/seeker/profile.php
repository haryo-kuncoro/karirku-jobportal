<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php $u = auth_user(); $p = $profile; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card"><div class="card-body p-4">
            <h2 class="h5 fw-bold mb-1">Profil pencari kerja</h2>
            <p class="text-muted small mb-4">Informasi ini dilihat perusahaan saat Anda melamar.</p>
            <form method="post" action="<?= base_url('pelamar/profil') ?>" novalidate>
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="phone">Nomor telepon / WhatsApp</label>
                        <input type="text" id="phone" name="phone" class="form-control<?= is_invalid('phone') ?>" maxlength="30" value="<?= esc(old('phone', $p->phone ?? ''), 'attr') ?>" autocomplete="tel">
                        <?= field_error('phone') ?>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="location">Domisili</label>
                        <input type="text" id="location" name="location" class="form-control<?= is_invalid('location') ?>" maxlength="120" value="<?= esc(old('location', $p->location ?? ''), 'attr') ?>" placeholder="Kota, provinsi">
                        <?= field_error('location') ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="headline">Headline</label>
                        <input type="text" id="headline" name="headline" class="form-control<?= is_invalid('headline') ?>" maxlength="160" value="<?= esc(old('headline', $p->headline ?? ''), 'attr') ?>" placeholder="Contoh: Fresh graduate Akuntansi, mahir Excel">
                        <?= field_error('headline') ?>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="summary">Ringkasan diri</label>
                        <textarea id="summary" name="summary" rows="6" maxlength="2000" class="form-control<?= is_invalid('summary') ?>" placeholder="Ceritakan pengalaman, keahlian, dan tujuan karier Anda."><?= esc(old('summary', $p->summary ?? '')) ?></textarea>
                        <?= field_error('summary') ?>
                    </div>
                </div>
                <div class="mt-4"><button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Simpan profil</button></div>
            </form>
        </div></div>
    </div>
    <div class="col-lg-4">
        <div class="card"><div class="card-body p-4">
            <h2 class="h6 fw-bold mb-3">Foto profil</h2>
            <?= view('partials/avatar_form', ['u' => $u, 'back' => 'pelamar/profil', 'stack' => true, 'note' => 'Foto ini terlihat oleh perusahaan yang Anda lamar.']) ?>
            <hr>
            <div class="mb-3 min-w-0"><div class="fw-bold text-truncate"><?= esc($u->name) ?></div><div class="text-muted small text-truncate"><?= esc($u->email) ?></div></div>
            <a class="btn btn-soft w-100" href="<?= base_url('akun') ?>"><i class="bi bi-shield-lock me-1"></i>Ubah nama, email &amp; password</a>
        </div></div>
    </div>
</div>

<?= $this->endSection() ?>
