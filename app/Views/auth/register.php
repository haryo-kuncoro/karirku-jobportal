<?= $this->extend('layouts/auth') ?>
<?php $this->setVar('inlineError', true); ?>
<?= $this->section('content') ?>
<?php
$err     = session()->getFlashdata('error');
$curRole = old('role') ?: $role;
$allowed = array_values(array_filter(['job_seeker', 'company'], static fn ($r) => registration_open($r)));
$curRole = in_array($curRole, $allowed, true) ? $curRole : ($allowed[0] ?? 'job_seeker');
$needMail = \App\Libraries\EmailVerification::required();
?>

<div class="auth-card glass">
    <?= view('auth/_brand', ['brandTitle' => 'Mulai perjalanan karier Anda.', 'brandText' => 'Daftar gratis sebagai pencari kerja atau perusahaan.']) ?>
    <div class="auth-form">
        <h1 class="h3 fw-bold mb-1">Buat akun baru</h1>
        <p class="text-muted mb-3">Pilih jenis akun, lalu lengkapi data di bawah ini.</p>

        <?php if (is_string($err) && $err !== ''): ?>
            <div class="alert alert-danger d-flex gap-2" role="alert"><i class="bi bi-exclamation-triangle-fill mt-1"></i><div><?= esc($err) ?></div></div>
        <?php endif; ?>

        <?php if (! $allowed): ?>
            <div class="alert alert-warning d-flex gap-2" role="alert"><i class="bi bi-lock-fill mt-1"></i><div>Pendaftaran akun baru sedang <strong>ditutup</strong>. Silakan hubungi administrator atau coba lagi nanti.</div></div>
            <a class="btn btn-accent" href="<?= base_url('masuk') ?>"><i class="bi bi-box-arrow-in-right me-1"></i>Masuk</a>
        <?php else: ?>
        <form method="post" action="<?= base_url('daftar') ?>" novalidate>
            <?= csrf_field() ?>
            <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website_url" tabindex="-1" autocomplete="off"></label></div>

            <div class="role-switch btn-group w-100 mb-3<?= count($allowed) < 2 ? ' d-none' : '' ?>" role="group" aria-label="Jenis akun">
                <?php if (in_array('job_seeker', $allowed, true)): ?>
                <input type="radio" class="btn-check" name="role" id="role-seeker" value="job_seeker" data-role-radio <?= $curRole === 'job_seeker' ? 'checked' : '' ?>>
                <label class="btn" for="role-seeker"><i class="bi bi-person me-1"></i>Pencari Kerja</label>
                <?php endif; ?>
                <?php if (in_array('company', $allowed, true)): ?>
                <input type="radio" class="btn-check" name="role" id="role-company" value="company" data-role-radio <?= $curRole === 'company' ? 'checked' : '' ?>>
                <label class="btn" for="role-company"><i class="bi bi-building me-1"></i>Perusahaan</label>
                <?php endif; ?>
            </div>
            <?= field_error('role') ?>

            <div class="mb-3 d-none" data-role-only="company">
                <label class="form-label" for="company_name">Nama perusahaan</label>
                <input type="text" id="company_name" name="company_name" class="form-control<?= is_invalid('company_name') ?>" value="<?= esc(old('company_name'), 'attr') ?>" maxlength="160">
                <?= field_error('company_name') ?>
            </div>

            <div class="mb-3">
                <label class="form-label" for="name" data-role-label>Nama lengkap</label>
                <input type="text" id="name" name="name" class="form-control<?= is_invalid('name') ?>" value="<?= esc(old('name'), 'attr') ?>" maxlength="120" autocomplete="name" required>
                <?= field_error('name') ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control<?= is_invalid('email') ?>" value="<?= esc(old('email'), 'attr') ?>" maxlength="160" autocomplete="email" required>
                <?= field_error('email') ?>
                <?php if ($needMail): ?>
                    <div class="form-text d-none" data-role-only="job_seeker"><i class="bi bi-envelope-check me-1"></i>Kami akan mengirim tautan verifikasi ke email ini. Gunakan email yang aktif.</div>
                <?php endif; ?>
            </div>
            <div class="row g-3">
                <div class="col-sm-6">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group">
                        <input type="password" id="password" name="password" class="form-control<?= is_invalid('password') ?>" minlength="8" maxlength="72" autocomplete="new-password" required>
                        <button class="btn btn-soft" type="button" data-toggle-password="#password" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye"></i></button>
                    </div>
                    <?= field_error('password') ?>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="password_confirm">Ulangi password</label>
                    <input type="password" id="password_confirm" name="password_confirm" class="form-control<?= is_invalid('password_confirm') ?>" minlength="8" maxlength="72" autocomplete="new-password" required>
                    <?= field_error('password_confirm') ?>
                </div>
            </div>
            <div class="form-text mb-3">Minimal 8 karakter dengan kombinasi huruf dan angka.</div>

            <?= $this->include('partials/captcha') ?>
            <div class="d-grid mt-3">
                <button class="btn btn-accent btn-lg" type="submit"><i class="bi bi-person-plus me-1"></i>Daftar</button>
            </div>
        </form>
        <?php endif; ?>

        <div class="text-center text-muted small mt-4">
            Sudah punya akun? <a class="fw-600" href="<?= base_url('masuk') ?>">Masuk</a>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
