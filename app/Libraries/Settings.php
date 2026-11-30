<?php

namespace App\Libraries;

/**
 * Pengaturan website yang disimpan di tabel `settings` dan menimpa nilai bawaan Config\Jobportal.
 * Hanya kunci yang terdaftar di SCHEMA yang pernah dibaca/ditulis (daftar putih).
 * Rahasia seperti kredensial SMTP TIDAK disimpan di sini — tetap di .env.
 */
class Settings
{
    /** Kelompok (tab) pada halaman admin. */
    public const GROUPS = [
        'umum'        => ['Umum', 'bi-gear'],
        'branding'    => ['Logo & Tampilan', 'bi-palette'],
        'kontak'      => ['Kontak & Sosial', 'bi-telephone'],
        'akses'       => ['Pendaftaran & Keamanan', 'bi-shield-check'],
        'batas'       => ['Batas & Paginasi', 'bi-sliders'],
        'email'       => ['Email', 'bi-envelope-at'],
        'pemeliharaan' => ['Pemeliharaan', 'bi-cone-striped'],
    ];

    /**
     * key => group, type (string|text|bool|int|file), label, rules (aturan validasi CI4).
     * Kunci bertipe `file` hanya diubah lewat unggah gambar, bukan formulir teks.
     */
    public const SCHEMA = [
        'siteName'        => ['umum', 'string', 'Nama website', 'required|min_length[2]|max_length[60]'],
        'tagline'         => ['umum', 'string', 'Tagline', 'permit_empty|max_length[160]'],
        'siteDescription' => ['umum', 'text', 'Deskripsi website (meta SEO)', 'permit_empty|max_length[300]'],
        'footerText'      => ['umum', 'string', 'Teks tambahan footer', 'permit_empty|max_length[200]'],

        'brandShowName'   => ['branding', 'bool', 'Tampilkan nama website di samping logo', ''],
        'logoFile'        => ['branding', 'file', 'Logo', ''],
        'logoDarkFile'    => ['branding', 'file', 'Logo mode gelap', ''],
        'faviconFile'     => ['branding', 'file', 'Favicon', ''],

        'contactEmail'    => ['kontak', 'string', 'Email kontak', 'permit_empty|valid_email|max_length[160]'],
        'contactPhone'    => ['kontak', 'string', 'Telepon / WhatsApp', 'permit_empty|regex_match[/^[0-9+()\-\s]{6,30}$/]'],
        'contactAddress'  => ['kontak', 'text', 'Alamat', 'permit_empty|max_length[300]'],
        'socialInstagram' => ['kontak', 'string', 'Instagram (URL)', 'permit_empty|valid_url_strict[https]|max_length[200]'],
        'socialFacebook'  => ['kontak', 'string', 'Facebook (URL)', 'permit_empty|valid_url_strict[https]|max_length[200]'],
        'socialLinkedin'  => ['kontak', 'string', 'LinkedIn (URL)', 'permit_empty|valid_url_strict[https]|max_length[200]'],
        'socialX'         => ['kontak', 'string', 'X / Twitter (URL)', 'permit_empty|valid_url_strict[https]|max_length[200]'],

        'allowSeekerRegistration'  => ['akses', 'bool', 'Pendaftaran pencari kerja dibuka', ''],
        'allowCompanyRegistration' => ['akses', 'bool', 'Pendaftaran perusahaan dibuka', ''],
        'requireEmailVerification' => ['akses', 'bool', 'Wajib verifikasi email pencari kerja', ''],
        'captchaEnabled'           => ['akses', 'bool', 'Aktifkan "Saya bukan robot"', ''],
        'loginMaxAttempts'         => ['akses', 'int', 'Maks. percobaan login gagal', 'required|integer|greater_than_equal_to[3]|less_than_equal_to[20]'],
        'loginDecayMinutes'        => ['akses', 'int', 'Lama pemblokiran login (menit)', 'required|integer|greater_than_equal_to[1]|less_than_equal_to[1440]'],

        'perPage'         => ['batas', 'int', 'Baris per halaman', 'required|integer|greater_than_equal_to[5]|less_than_equal_to[50]'],
        'maxUploadKb'     => ['batas', 'int', 'Ukuran maks. berkas lamaran (KB)', 'required|integer|greater_than_equal_to[256]|less_than_equal_to[10240]'],

        'maintenanceMode'    => ['pemeliharaan', 'bool', 'Aktifkan mode pemeliharaan', ''],
        'maintenanceMessage' => ['pemeliharaan', 'text', 'Pesan untuk pengunjung', 'permit_empty|max_length[300]'],
    ];

    private static ?array $stored = null;

    /** Seluruh nilai tersimpan (key => string). Aman bila tabel belum ada (sebelum migrasi). */
    public static function stored(): array
    {
        if (self::$stored !== null) {
            return self::$stored;
        }
        self::$stored = [];

        try {
            $db = db_connect();
            if (cache('jp_settings_ready') !== true) {
                if (! $db->tableExists('settings')) {
                    return self::$stored;
                }
                cache()->save('jp_settings_ready', true, 3600);
            }
            foreach ($db->table('settings')->get()->getResult() as $r) {
                if (isset(self::SCHEMA[$r->setting_key])) {
                    self::$stored[$r->setting_key] = (string) $r->value;
                }
            }
        } catch (\Throwable $e) {
            // DB belum siap (mis. sebelum instalasi): pakai nilai bawaan.
        }

        return self::$stored;
    }

    public static function cast(string $type, ?string $v)
    {
        return match ($type) {
            'bool'  => $v === '1',
            'int'   => (int) $v,
            default => (string) $v,
        };
    }

    /** Menimpa properti Config\Jobportal dengan nilai tersimpan. Dipanggil dari konstruktor config. */
    public static function overlay(object $cfg): void
    {
        foreach (self::stored() as $key => $raw) {
            $type = self::SCHEMA[$key][1];
            $val  = self::cast($type, $raw);
            if ($key === 'loginDecayMinutes') {
                $cfg->loginDecaySeconds = max(60, (int) $val * 60);
            } elseif (property_exists($cfg, $key)) {
                $cfg->$key = $val;
            }
        }
    }

    /** Nilai saat ini (setelah timpa) untuk ditampilkan di formulir. */
    public static function current(string $key)
    {
        $cfg = config('Jobportal');
        if ($key === 'loginDecayMinutes') {
            return intdiv((int) $cfg->loginDecaySeconds, 60);
        }

        return $cfg->$key ?? null;
    }

    public static function keysIn(string $group, bool $editableOnly = true): array
    {
        $keys = [];
        foreach (self::SCHEMA as $k => $d) {
            if ($d[0] === $group && (! $editableOnly || $d[1] !== 'file')) {
                $keys[] = $k;
            }
        }

        return $keys;
    }

    /** Menyimpan nilai (sudah tervalidasi). $values: key => scalar. Mengembalikan [old, new] kunci yang berubah. */
    public static function save(array $values, ?int $userId): array
    {
        $db  = db_connect();
        $old = $new = [];
        $now = date('Y-m-d H:i:s');

        foreach ($values as $key => $val) {
            if (! isset(self::SCHEMA[$key])) {
                continue;
            }
            $type = self::SCHEMA[$key][1];
            $str  = $type === 'bool' ? ($val ? '1' : '0') : trim((string) $val);
            $prev = self::current($key);
            $prevStr = is_bool($prev) ? ($prev ? '1' : '0') : (string) $prev;

            if ($prevStr !== $str) {
                $old[$key] = $prevStr;
                $new[$key] = $str;
            }
            $db->table('settings')->upsert([
                'setting_key' => $key,
                'value'       => $str,
                'updated_by'  => $userId,
                'updated_at'  => $now,
            ]);
        }

        self::$stored = null; // paksa baca ulang
        self::refreshConfig();

        return [$old, $new];
    }

    /** Menerapkan ulang nilai tersimpan ke instance config yang sedang berjalan (untuk sisa request ini). */
    public static function refreshConfig(): void
    {
        self::overlay(config('Jobportal'));
    }
}
