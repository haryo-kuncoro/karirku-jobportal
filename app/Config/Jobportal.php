<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Pengaturan khusus aplikasi KarirKu (portal lowongan kerja).
 * Ubah nilai di sini atau timpa lewat .env, contoh: jobportal.siteName = 'NamaPortal'
 */
class Jobportal extends BaseConfig
{
    public function __construct()
    {
        parent::__construct();
        // Pengaturan dari halaman admin (tabel settings) menimpa nilai bawaan di bawah ini.
        \App\Libraries\Settings::overlay($this);
    }

    public string $siteName = 'KarirKu';
    public string $tagline  = 'Temukan pekerjaan impian Anda, bangun karier terbaik.';
    public string $version  = '1.5.2';

    /** Jumlah baris per halaman pada daftar/tabel. */
    public int $perPage = 10;

    /** Jumlah maksimum lowongan yang boleh disematkan sekaligus. */
    public int $maxPinned = 5;

    /** Batas ukuran berkas lamaran (KB) dan tipe yang diizinkan (MIME => ekstensi). */
    public int $maxUploadKb = 2048;
    public array $allowedDocMimes = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
    ];

    /** Logo perusahaan. */
    public int $maxLogoKb = 1024;
    public array $allowedLogoMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /** Pembatasan percobaan login (per kombinasi IP + email). */
    public int $loginMaxAttempts  = 5;
    public int $loginDecaySeconds = 900;

    /** Jumlah backup yang dipertahankan otomatis (0 = tanpa batas). */
    public int $backupKeep = 20;

    /**
     * Wajib verifikasi email (via SMTP) untuk pendaftaran job_seeker.
     * Setel jobportal.requireEmailVerification = false di .env bila SMTP belum tersedia.
     */
    public bool $requireEmailVerification = true;

    /** Masa berlaku tautan verifikasi (jam), jeda kirim ulang (detik), batas kirim ulang per hari. */
    public int $verifyTtlHours        = 24;
    public int $resendCooldownSeconds = 60;
    public int $resendMaxPerDay       = 5;

    /** "Saya bukan robot": aktif/tidak, jeda minimum sebelum token sah (detik), masa berlaku token (detik). */
    public bool $captchaEnabled     = true;
    public int $captchaMinSeconds   = 2;
    public int $captchaTtlSeconds   = 900;
    /** Batas penerbitan token captcha per IP per 10 menit (anti banjir). */
    public int $captchaIssuePerTenMin = 120;

    /** Lupa password: masa berlaku tautan (menit). */
    public int $resetTtlMinutes = 60;

    /** Foto profil: ukuran maksimum unggahan (KB), sisi persegi hasil (px), batas piksel sumber (anti decompression bomb). */
    public int $avatarMaxKb      = 2048;
    public int $avatarSize       = 400;
    public int $avatarMaxPixels  = 25000000;

    /** Pengaturan website (diubah superadmin lewat halaman Pengaturan). */
    public string $siteDescription = 'Portal lowongan kerja: temukan lowongan terbaru, lamar dengan mudah, dan pantau status lamaran Anda.';
    public string $footerText      = '';
    public string $contactEmail    = '';
    public string $contactPhone    = '';
    public string $contactAddress  = '';
    public string $socialInstagram = '';
    public string $socialFacebook  = '';
    public string $socialLinkedin  = '';
    public string $socialX         = '';

    /** Berkas branding (nama acak di writable/uploads/branding); kosong = bawaan. */
    public string $logoFile     = '';
    public string $logoDarkFile = '';
    public string $faviconFile  = '';
    public bool $brandShowName  = true;

    public bool $allowSeekerRegistration  = true;
    public bool $allowCompanyRegistration = true;

    public bool $maintenanceMode      = false;
    public string $maintenanceMessage = '';
}
