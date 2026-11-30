<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php $u = auth_user(); ?>

<div class="card mb-3"><div class="card-body p-4">
    <h2 class="h5 fw-bold mb-3">Foto profil</h2>
    <?= view('partials/avatar_form', ['u' => $u, 'back' => 'akun', 'note' => $u->role === 'job_seeker' ? 'Foto profil Anda akan terlihat oleh perusahaan yang Anda lamar.' : '']) ?>
</div></div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">Data akun</h2>
            <form method="post" action="<?= base_url('akun') ?>" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="name">Nama</label>
                    <input type="text" id="name" name="name" class="form-control<?= is_invalid('name') ?>" maxlength="120" value="<?= esc(old('name', $u->name), 'attr') ?>" required>
                    <?= field_error('name') ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control<?= is_invalid('email') ?>" maxlength="160" value="<?= esc(old('email', $u->email), 'attr') ?>" required>
                    <?= field_error('email') ?>
                </div>
                <div class="mb-3 small text-muted">Peran: <strong><?= esc(role_label($u->role)) ?></strong></div>
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Simpan</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100"><div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3">Ganti password</h2>
            <form method="post" action="<?= base_url('akun/password') ?>" novalidate
                  data-confirm="Password Anda akan diganti dengan yang baru." data-confirm-title="Ganti password?" data-confirm-btn="Ya, ganti" data-confirm-icon="question">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="current_password">Password saat ini</label>
                    <input type="password" id="current_password" name="current_password" class="form-control<?= is_invalid('current_password') ?>" autocomplete="current-password" required>
                    <?= field_error('current_password') ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="new_password">Password baru</label>
                    <input type="password" id="new_password" name="new_password" class="form-control<?= is_invalid('new_password') ?>" minlength="8" maxlength="72" autocomplete="new-password" required>
                    <?= field_error('new_password') ?>
                    <div class="form-text">Minimal 8 karakter dengan kombinasi huruf dan angka.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="new_password_confirm">Ulangi password baru</label>
                    <input type="password" id="new_password_confirm" name="new_password_confirm" class="form-control<?= is_invalid('new_password_confirm') ?>" minlength="8" maxlength="72" autocomplete="new-password" required>
                    <?= field_error('new_password_confirm') ?>
                </div>
                <button class="btn btn-accent" type="submit"><i class="bi bi-key me-1"></i>Ganti password</button>
            </form>
        </div></div>
    </div>
</div>

<?= $this->endSection() ?>
