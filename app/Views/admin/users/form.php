<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php
$isEdit = $row !== null;
$action = $isEdit ? base_url('admin/pengguna/' . (int) $row->id) : base_url('admin/pengguna');
$self   = $isEdit && (int) $row->id === (int) auth_user()->id;
$curRole = old('role', $isEdit ? $row->role : 'job_seeker');
?>

<div class="row"><div class="col-lg-7">
<form class="card" method="post" action="<?= $action ?>" novalidate>
    <?= csrf_field() ?>
    <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-4"><?= $isEdit ? 'Ubah pengguna' : 'Tambah pengguna' ?></h2>

        <div class="mb-3">
            <label class="form-label" for="role">Peran</label>
            <?php if ($isEdit): ?>
                <input type="text" class="form-control" value="<?= esc(role_label($row->role), 'attr') ?>" disabled>
                <div class="form-text">Peran tidak dapat diubah setelah akun dibuat.</div>
            <?php else: ?>
                <select id="role" name="role" class="form-select<?= is_invalid('role') ?>">
                    <?php foreach ($roles as $r): ?><option value="<?= $r ?>" <?= $curRole === $r ? 'selected' : '' ?>><?= esc(role_label($r)) ?></option><?php endforeach; ?>
                </select>
                <?= field_error('role') ?>
            <?php endif; ?>
        </div>

        <?php if (! $isEdit): ?>
            <div class="mb-3">
                <label class="form-label" for="company_name">Nama perusahaan <span class="text-muted fw-normal">(khusus peran Perusahaan)</span></label>
                <input type="text" id="company_name" name="company_name" class="form-control<?= is_invalid('company_name') ?>" maxlength="160" value="<?= esc(old('company_name'), 'attr') ?>">
                <?= field_error('company_name') ?>
            </div>
        <?php endif; ?>

        <div class="mb-3">
            <label class="form-label" for="name">Nama</label>
            <input type="text" id="name" name="name" class="form-control<?= is_invalid('name') ?>" maxlength="120" value="<?= esc(old('name', $isEdit ? $row->name : ''), 'attr') ?>" required>
            <?= field_error('name') ?>
        </div>
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" id="email" name="email" class="form-control<?= is_invalid('email') ?>" maxlength="160" value="<?= esc(old('email', $isEdit ? $row->email : ''), 'attr') ?>" required>
            <?= field_error('email') ?>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Password <?= $isEdit ? '<span class="text-muted fw-normal">(kosongkan bila tidak diubah)</span>' : '' ?></label>
            <input type="password" id="password" name="password" class="form-control<?= is_invalid('password') ?>" minlength="8" maxlength="72" autocomplete="new-password" <?= $isEdit ? '' : 'required' ?>>
            <?= field_error('password') ?>
            <div class="form-text">Minimal 8 karakter dengan kombinasi huruf dan angka.</div>
        </div>

        <?php if (! $self): ?>
            <div class="form-check form-switch mb-2">
                <input type="hidden" name="is_active" value="0">
                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" <?= old('is_active', $isEdit ? (string) $row->is_active : '1') === '1' ? 'checked' : '' ?>>
                <label class="form-check-label" for="is_active">Akun aktif</label>
            </div>
        <?php endif; ?>
    </div>
    <div class="card-footer bg-transparent p-3 d-flex gap-2">
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Simpan</button>
        <a class="btn btn-soft" href="<?= base_url('admin/pengguna') ?>">Batal</a>
    </div>
</form>
</div></div>

<?= $this->endSection() ?>
