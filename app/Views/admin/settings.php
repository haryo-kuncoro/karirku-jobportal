<?= $this->extend('layouts/panel') ?>
<?= $this->section('content') ?>
<?php
use App\Libraries\BrandImage;
use App\Libraries\Settings as S;

$hints = [
    'siteName'        => 'Tampil di judul halaman, logo teks, email, dan footer.',
    'siteDescription' => 'Ringkasan untuk mesin pencari dan pratinjau tautan (maks. 300 karakter).',
    'footerText'      => 'Baris tambahan di footer, mis. nama pengelola atau hak cipta.',
    'brandShowName'   => 'Nonaktifkan bila logo Anda sudah memuat nama website.',
    'contactPhone'    => 'Contoh: +62 812-3456-7890',
    'socialInstagram' => 'Harus diawali https://',
    'allowSeekerRegistration'  => 'Bila ditutup, halaman Daftar tidak menerima pencari kerja baru.',
    'allowCompanyRegistration' => 'Bila ditutup, perusahaan baru tidak dapat mendaftar sendiri (admin masih bisa menambahkan).',
    'requireEmailVerification' => 'Pencari kerja wajib mengklik tautan di email sebelum bisa masuk. Memerlukan SMTP aktif.',
    'captchaEnabled'  => 'Kotak verifikasi di halaman masuk, daftar, dan lupa password.',
    'loginMaxAttempts'  => 'Setelah batas ini, login dari IP+email tersebut diblokir sementara.',
    'loginDecayMinutes' => 'Lama pemblokiran setelah melewati batas percobaan.',
    'perPage'         => 'Jumlah lowongan/baris per halaman (5–50).',
    'maintenanceMessage' => 'Kosongkan untuk memakai pesan bawaan.',
];
$val = static function (string $k) {
    $old = old($k);
    if (old('group') !== null && $old !== null) {
        return $old;
    }
    return S::current($k);
};
$bounds = static function (string $rules): string {
    $a = preg_match('/greater_than_equal_to\[(\d+)\]/', $rules, $m1) ? ' min="' . $m1[1] . '"' : '';
    $b = preg_match('/less_than_equal_to\[(\d+)\]/', $rules, $m2) ? ' max="' . $m2[1] . '"' : '';
    return $a . $b;
};
$renderFields = static function (string $group) use ($val, $hints, $bounds, $serverMaxKb) {
    foreach (S::keysIn($group) as $k) {
        [, $type, $label, $rules] = S::SCHEMA[$k];
        $hint = $hints[$k] ?? '';
        if ($k === 'maxUploadKb') {
            $hint = 'Berlaku untuk setiap berkas lamaran. Batas server saat ini: ' . $serverMaxKb . ' KB.';
        }
        echo '<div class="mb-3">';
        if ($type === 'bool') {
            $checked = old('group') !== null ? (old($k) === '1') : (bool) S::current($k);
            echo '<div class="form-check form-switch">';
            echo '<input class="form-check-input' . is_invalid($k) . '" type="checkbox" role="switch" id="s-' . $k . '" name="' . $k . '" value="1"' . ($checked ? ' checked' : '') . '>';
            echo '<label class="form-check-label fw-600" for="s-' . $k . '">' . esc($label) . '</label>';
            echo '</div>';
        } else {
            echo '<label class="form-label fw-600" for="s-' . $k . '">' . esc($label) . '</label>';
            $v = esc((string) $val($k), 'attr');
            if ($type === 'text') {
                echo '<textarea class="form-control' . is_invalid($k) . '" id="s-' . $k . '" name="' . $k . '" rows="3" maxlength="300">' . esc((string) $val($k)) . '</textarea>';
            } elseif ($type === 'int') {
                echo '<input type="number" class="form-control' . is_invalid($k) . '" id="s-' . $k . '" name="' . $k . '" value="' . $v . '"' . $bounds($rules) . ' required style="max-width:200px">';
            } else {
                $inputType = str_contains($rules, 'valid_email') ? 'email' : (str_contains($rules, 'valid_url') ? 'url' : 'text');
                echo '<input type="' . $inputType . '" class="form-control' . is_invalid($k) . '" id="s-' . $k . '" name="' . $k . '" value="' . $v . '" maxlength="200"' . (str_contains($rules, 'required') ? ' required' : '') . '>';
            }
        }
        echo field_error($k);
        if ($hint !== '') {
            echo '<div class="form-text">' . esc($hint) . '</div>';
        }
        echo '</div>';
    }
};
$formOpen = static function (string $group, string $confirm = '') {
    echo '<form method="post" action="' . base_url('admin/pengaturan') . '" novalidate' . $confirm . '>';
    echo csrf_field();
    echo '<input type="hidden" name="group" value="' . $group . '">';
};
?>

<div class="row g-3">
    <div class="col-lg-3">
        <div class="card"><div class="list-group list-group-flush settings-nav" role="tablist">
            <?php foreach ($groups as $gk => [$gl, $gi]): ?>
                <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 <?= $tab === $gk ? 'active' : '' ?>" href="<?= base_url('admin/pengaturan?tab=' . $gk) ?>"<?= $tab === $gk ? ' aria-current="page"' : '' ?>>
                    <i class="bi <?= $gi ?>"></i><span><?= esc($gl) ?></span>
                </a>
            <?php endforeach; ?>
        </div></div>
    </div>

    <div class="col-lg-9">
        <div class="card"><div class="card-body p-4">
            <h2 class="h5 fw-bold mb-3"><i class="bi <?= $groups[$tab][1] ?> me-2 text-accent"></i><?= esc($groups[$tab][0]) ?></h2>

            <?php if (in_array($tab, ['umum', 'kontak', 'akses', 'batas'], true)): ?>
                <?php $formOpen($tab); $renderFields($tab); ?>
                    <button class="btn btn-accent" type="submit"><i class="bi bi-check2-circle me-1"></i>Simpan pengaturan</button>
                </form>

            <?php elseif ($tab === 'branding'): ?>
                <?php $formOpen('branding'); $renderFields('branding'); ?>
                    <button class="btn btn-accent btn-sm" type="submit"><i class="bi bi-check2-circle me-1"></i>Simpan</button>
                </form>
                <hr class="my-4">
                <p class="text-muted small">Format PNG, JPG, atau WebP. Gambar diproses ulang di server (transparansi dipertahankan). SVG tidak diterima demi keamanan. Bila hanya satu logo diunggah, logo itu dipakai di mode terang dan gelap.</p>
                <div class="row g-3">
                    <?php
                    $cards = [
                        'logo'      => ['Logo (mode terang)', 'Disarankan latar transparan, berwarna gelap. Maks. 480×160 px, 1 MB.', false],
                        'logo-dark' => ['Logo (mode gelap)', 'Versi terang untuk latar gelap/navy (juga dipakai di sidebar dan halaman masuk).', true],
                        'favicon'   => ['Favicon', 'Ikon tab browser, dijadikan persegi 128×128 px. Maks. 512 KB.', false],
                    ];
                    foreach ($cards as $kind => [$cl, $cd, $isDark]):
                        $url = brand_url($kind);
                    ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="border rounded-3 p-3 h-100 d-flex flex-column">
                            <div class="fw-600"><?= esc($cl) ?></div>
                            <div class="text-muted small-xs mb-2"><?= esc($cd) ?></div>
                            <div class="brand-preview<?= $isDark ? ' is-dark' : '' ?> mb-3">
                                <?php if ($url): ?><img src="<?= esc($url, 'attr') ?>" alt="<?= esc($cl, 'attr') ?>"><?php else: ?><span class="text-muted small">Bawaan</span><?php endif; ?>
                            </div>
                            <form method="post" action="<?= base_url('admin/pengaturan/gambar/' . $kind) ?>" enctype="multipart/form-data" class="mt-auto">
                                <?= csrf_field() ?>
                                <input type="file" class="form-control form-control-sm mb-2" name="image" accept="image/png,image/jpeg,image/webp" required>
                                <button class="btn btn-primary btn-sm w-100" type="submit"><i class="bi bi-upload me-1"></i>Unggah</button>
                            </form>
                            <?php if ($url): ?>
                            <form method="post" action="<?= base_url('admin/pengaturan/gambar/' . $kind . '/hapus') ?>" class="mt-2"
                                  data-confirm="Gambar akan dihapus dan tampilan kembali ke bawaan." data-confirm-title="Hapus gambar?" data-confirm-btn="Ya, hapus" data-confirm-tone="danger" data-confirm-icon="warning">
                                <?= csrf_field() ?>
                                <button class="btn btn-soft btn-sm text-danger w-100" type="submit"><i class="bi bi-trash me-1"></i>Hapus (pakai bawaan)</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

            <?php elseif ($tab === 'email'): ?>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <dl class="row mb-0 small">
                            <dt class="col-5 text-muted">Status</dt><dd class="col-7"><?= $smtp['ok'] ? '<span class="badge badge-soft-success">Terkonfigurasi</span>' : '<span class="badge badge-soft-danger">Belum dikonfigurasi</span>' ?></dd>
                            <dt class="col-5 text-muted">Protokol</dt><dd class="col-7 mono"><?= esc($smtp['protocol']) ?></dd>
                            <dt class="col-5 text-muted">Host : port</dt><dd class="col-7 mono"><?= esc($smtp['host'] ?: '—') ?><?= $smtp['host'] ? ' : ' . (int) $smtp['port'] : '' ?></dd>
                            <dt class="col-5 text-muted">Enkripsi</dt><dd class="col-7 mono"><?= esc($smtp['crypto'] ?: 'tanpa') ?></dd>
                            <dt class="col-5 text-muted">Autentikasi</dt><dd class="col-7"><?= $smtp['auth'] ? 'Ya (user diisi)' : 'Tidak' ?></dd>
                            <dt class="col-5 text-muted">Pengirim</dt><dd class="col-7 mono"><?= esc($smtp['from'] ?: '—') ?></dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <div class="alert alert-info small mb-0"><i class="bi bi-lock me-1"></i>Kredensial SMTP (host, user, password) sengaja <strong>tidak</strong> disimpan di database. Ubah lewat berkas <span class="mono">.env</span> (kunci <span class="mono">email.*</span>) di server. Nama pengirim mengikuti nama website.</div>
                    </div>
                </div>
                <hr>
                <h3 class="h6 fw-bold">Kirim email uji</h3>
                <p class="text-muted small">Mengirim satu email percobaan ke alamat akun Anda (<strong><?= esc(auth_user()->email) ?></strong>) untuk memastikan SMTP berfungsi.</p>
                <form method="post" action="<?= base_url('admin/pengaturan/tes-email') ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-accent" type="submit"><i class="bi bi-send me-1"></i>Kirim email uji</button>
                </form>

            <?php elseif ($tab === 'pemeliharaan'): ?>
                <div class="alert alert-warning small"><i class="bi bi-exclamation-triangle me-1"></i>Saat mode ini aktif, semua pengunjung dan pengguna selain <strong>admin/superadmin</strong> melihat halaman pemeliharaan (HTTP 503). Anda tetap dapat masuk lewat <span class="mono">/masuk</span>.</div>
                <?php $formOpen('pemeliharaan', ' data-confirm="Pengaturan pemeliharaan akan langsung berlaku untuk seluruh pengunjung." data-confirm-title="Simpan pengaturan pemeliharaan?" data-confirm-btn="Ya, simpan" data-confirm-icon="warning"'); $renderFields('pemeliharaan'); ?>
                    <button class="btn btn-accent" type="submit"><i class="bi bi-check2-circle me-1"></i>Simpan pengaturan</button>
                </form>
            <?php endif; ?>
        </div></div>
    </div>
</div>

<?= $this->endSection() ?>
