<?php

use App\Libraries\Auth;

if (! function_exists('auth_user')) {
    function auth_user(): ?object
    {
        return Auth::user();
    }
}

if (! function_exists('jp')) {
    /** Akses cepat ke pengaturan Config\Jobportal. */
    function jp(string $key)
    {
        return config('Jobportal')->{$key};
    }
}

if (! function_exists('asset')) {
    /** URL aset statis dengan penanda versi (cache-busting). */
    function asset(string $path): string
    {
        return base_url('assets/' . ltrim($path, '/')) . '?v=' . rawurlencode(jp('version'));
    }
}

if (! function_exists('company_logo')) {
    /** Logo perusahaan (gambar bila ada, selain itu inisial). $size: '' | 'lg' */
    function company_logo(?int $companyId, ?string $logo, ?string $name, string $size = ''): string
    {
        $cls = 'company-logo' . ($size !== '' ? ' ' . esc($size, 'attr') : '');
        if ($companyId && $logo) {
            return '<span class="' . $cls . '"><img src="' . esc(base_url('logo/' . $companyId), 'attr') . '" alt="" loading="lazy" width="72" height="72"></span>';
        }
        return '<span class="' . $cls . '" aria-hidden="true">' . esc(initials($name)) . '</span>';
    }
}

if (! function_exists('rupiah')) {
    function rupiah($n): string
    {
        return 'Rp ' . number_format((float) $n, 0, ',', '.');
    }
}

if (! function_exists('salary_range')) {
    function salary_range($min, $max): string
    {
        $min = (int) $min;
        $max = (int) $max;
        if ($min > 0 && $max > 0) {
            return rupiah($min) . ' – ' . rupiah($max);
        }
        if ($min > 0) {
            return 'Mulai ' . rupiah($min);
        }
        if ($max > 0) {
            return 'Hingga ' . rupiah($max);
        }
        return 'Gaji dirahasiakan';
    }
}

if (! function_exists('tgl')) {
    /** Tanggal bahasa Indonesia: 28 Nov 2026 (opsional + jam). */
    function tgl(?string $dt, bool $withTime = false): string
    {
        if (! $dt || str_starts_with($dt, '0000')) {
            return '-';
        }
        $ts = strtotime($dt);
        if ($ts === false) {
            return '-';
        }
        $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $out = date('j', $ts) . ' ' . $bln[(int) date('n', $ts)] . ' ' . date('Y', $ts);
        return $withTime ? $out . ' ' . date('H:i', $ts) : $out;
    }
}

if (! function_exists('ago')) {
    function ago(?string $dt): string
    {
        if (! $dt) {
            return '-';
        }
        $diff = time() - (int) strtotime($dt);
        if ($diff < 60) {
            return 'baru saja';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . ' menit lalu';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . ' jam lalu';
        }
        if ($diff < 86400 * 30) {
            return floor($diff / 86400) . ' hari lalu';
        }
        return tgl($dt);
    }
}

if (! function_exists('fmt_bytes')) {
    function fmt_bytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
        }
        return max(1, (int) round($bytes / 1024)) . ' KB';
    }
}

if (! function_exists('snippet')) {
    function snippet(?string $text, int $len = 140): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', (string) $text) ?? '');
        return mb_strlen($text) > $len ? mb_substr($text, 0, $len - 1) . '…' : $text;
    }
}

if (! function_exists('initials')) {
    function initials(?string $name): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name)) ?: [];
        $out   = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            $out .= mb_strtoupper(mb_substr($p, 0, 1));
        }
        return $out !== '' ? $out : '?';
    }
}

if (! function_exists('job_types')) {
    function job_types(): array
    {
        return [
            'full_time'  => 'Penuh Waktu',
            'part_time'  => 'Paruh Waktu',
            'contract'   => 'Kontrak',
            'internship' => 'Magang',
            'freelance'  => 'Freelance',
        ];
    }
}

if (! function_exists('job_type_label')) {
    function job_type_label(?string $t): string
    {
        return job_types()[$t] ?? '-';
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $r): string
    {
        return [
            'superadmin' => 'Superadmin',
            'admin'      => 'Admin',
            'company'    => 'Perusahaan',
            'job_seeker' => 'Pencari Kerja',
        ][$r] ?? '-';
    }
}

if (! function_exists('badge')) {
    /** Lencana kecil berwarna lembut. $tone: primary|accent|success|danger|warning|secondary|info */
    function badge(string $text, string $tone = 'secondary', string $icon = ''): string
    {
        $i = $icon !== '' ? '<i class="bi ' . esc($icon, 'attr') . ' me-1"></i>' : '';
        return '<span class="badge badge-soft-' . esc($tone, 'attr') . '">' . $i . esc($text) . '</span>';
    }
}

if (! function_exists('app_status_badge')) {
    function app_status_badge(?string $s): string
    {
        return match ($s) {
            'pending'  => badge('Menunggu', 'warning', 'bi-hourglass-split'),
            'reviewed' => badge('Ditinjau', 'info', 'bi-eye'),
            'accepted' => badge('Diterima', 'success', 'bi-check-circle'),
            'rejected' => badge('Ditolak', 'danger', 'bi-x-circle'),
            default    => badge('-', 'secondary'),
        };
    }
}

if (! function_exists('job_status_badge')) {
    function job_status_badge(?string $s, ?string $deadline = null): string
    {
        if ($s === 'open' && $deadline && $deadline < date('Y-m-d')) {
            return badge('Kedaluwarsa', 'secondary', 'bi-clock-history');
        }
        return match ($s) {
            'open'   => badge('Dibuka', 'success', 'bi-door-open'),
            'closed' => badge('Ditutup', 'danger', 'bi-door-closed'),
            'draft'  => badge('Draf', 'secondary', 'bi-pencil'),
            default  => badge('-', 'secondary'),
        };
    }
}

if (! function_exists('active_badge')) {
    function active_badge($active): string
    {
        return $active ? badge('Aktif', 'success') : badge('Nonaktif', 'secondary');
    }
}

if (! function_exists('multiline')) {
    /** Teks polos -> HTML aman dengan baris baru. */
    function multiline(?string $text): string
    {
        return nl2br(esc((string) $text), false);
    }
}

if (! function_exists('nav_active')) {
    function nav_active(string $path, bool $exact = false, array $also = []): string
    {
        // Path relatif terhadap baseURL, sehingga tetap benar bila aplikasi dipasang di subfolder
        // (mis. http://localhost/karirku/) atau memakai index.php di URL.
        $current = trim(service('request')->getUri()->getRoutePath(), '/');
        $path    = trim($path, '/');
        foreach ($also as $extra) {
            $extra = trim($extra, '/');
            if ($current === $extra || str_starts_with($current, $extra . '/')) {
                return 'active';
            }
        }
        if ($exact) {
            return $current === $path ? 'active' : '';
        }
        return ($current === $path || str_starts_with($current, $path . '/')) ? 'active' : '';
    }
}

if (! function_exists('panel_menu')) {
    /** Menu sidebar per peran. Setiap item: [label, ikon, path, exact?] */
    /**
     * Menu panel per peran, dikelompokkan: [['group' => judul|null, 'items' => [[label, ikon, path, exact?, extraPrefix?], ...]], ...]
     */
    function panel_menu(?string $role): array
    {
        $akun = ['Akun & Password', 'bi-shield-lock', 'akun'];

        switch ($role) {
            case 'job_seeker':
                return [
                    ['group' => null, 'items' => [['Dashboard', 'bi-speedometer2', 'pelamar', true]]],
                    ['group' => 'Lowongan', 'items' => [
                        ['Cari Lowongan', 'bi-search', 'lowongan', true, ['pelamar/lamar']],
                        ['Riwayat Lamaran', 'bi-clock-history', 'pelamar/lamaran'],
                    ]],
                    ['group' => 'Akun', 'items' => [
                        ['Profil Saya', 'bi-person-vcard', 'pelamar/profil'],
                        $akun,
                    ]],
                ];
            case 'company':
                return [
                    ['group' => null, 'items' => [['Dashboard', 'bi-speedometer2', 'perusahaan', true]]],
                    ['group' => 'Rekrutmen', 'items' => [
                        ['Lowongan Saya', 'bi-briefcase', 'perusahaan/lowongan'],
                        ['Semua Pelamar', 'bi-people', 'perusahaan/pelamar'],
                        ['Tong Sampah', 'bi-trash3', 'perusahaan/sampah'],
                    ]],
                    ['group' => 'Akun', 'items' => [
                        ['Profil Perusahaan', 'bi-building', 'perusahaan/profil'],
                        $akun,
                    ]],
                ];
            case 'admin':
            case 'superadmin':
                $system = [
                    ['Audit Log', 'bi-journal-text', 'admin/audit-log'],
                    ['Tong Sampah', 'bi-trash3', 'admin/sampah'],
                ];
                if ($role === 'superadmin') {
                    $system[] = ['Pengaturan', 'bi-gear', 'admin/pengaturan'];
                    $system[] = ['Backup Database', 'bi-database-down', 'admin/backup'];
                    $system[] = ['Migrasi Database', 'bi-database-gear', 'admin/migrasi'];
                }

                return [
                    ['group' => null, 'items' => [['Dashboard', 'bi-speedometer2', 'admin', true]]],
                    ['group' => 'Rekrutmen', 'items' => [
                        ['Lowongan', 'bi-briefcase', 'admin/lowongan'],
                        ['Lamaran', 'bi-file-earmark-person', 'admin/lamaran'],
                        ['Pelamar Admin', 'bi-person-check', 'admin/pelamar'],
                        ['Kategori', 'bi-tags', 'admin/kategori'],
                    ]],
                    ['group' => 'Pengguna', 'items' => [
                        ['Pengguna', 'bi-people', 'admin/pengguna'],
                        ['Perusahaan', 'bi-building', 'admin/perusahaan'],
                    ]],
                    ['group' => 'Sistem', 'items' => $system],
                    ['group' => 'Akun', 'items' => [$akun]],
                ];
        }

        return [];
    }
}

if (! function_exists('audit')) {
    function audit(string $action, ?string $entity = null, ?int $entityId = null, ?string $description = null, ?array $old = null, ?array $new = null): void
    {
        \App\Libraries\Audit::log($action, $entity, $entityId, $description, $old, $new);
    }
}

if (! function_exists('flash_errors')) {
    /** Daftar galat validasi dari sesi flash. */
    function flash_errors(): array
    {
        $e = session()->getFlashdata('errors');
        return is_array($e) ? $e : [];
    }
}

if (! function_exists('field_error')) {
    function field_error(string $field): string
    {
        $e = flash_errors();
        return isset($e[$field]) ? '<div class="invalid-feedback d-block">' . esc($e[$field]) . '</div>' : '';
    }
}

if (! function_exists('is_invalid')) {
    function is_invalid(string $field): string
    {
        return isset(flash_errors()[$field]) ? ' is-invalid' : '';
    }
}

if (! function_exists('audit_tone')) {
    /** Warna lencana audit berdasarkan kata terakhir aksi. */
    function audit_tone(string $action): string
    {
        $verb = substr(strrchr('.' . $action, '.'), 1);
        return match (true) {
            in_array($verb, ['create', 'register', 'apply', 'restore', 'login', 'install', 'verify_email'], true) => 'success',
            in_array($verb, ['delete', 'purge', 'login_failed', 'cancel', 'reject', 'verify_email_failed'], true) => 'danger',
            in_array($verb, ['update', 'status', 'toggle', 'verify', 'decide', 'password', 'resend_verification', 'reset_request', 'password_reset', 'avatar'], true) => 'warning',
            in_array($verb, ['view', 'download', 'logout'], true)                                  => 'info',
            default                                                                              => 'secondary',
        };
    }
}

if (! function_exists('avatar_html')) {
    /**
     * Foto profil bulat; bila belum ada foto, tampil inisial nama.
     * $size: '' (36px) | 'md' | 'lg' | 'xl'. Foto dilayani lewat /foto/{id} (hak akses dicek di server).
     */
    function avatar_html(int $userId, ?string $name, ?string $avatar, string $size = '', string $extra = ''): string
    {
        $cls = trim('avatar ' . ($size !== '' ? 'avatar-' . $size : '') . ' ' . $extra);
        if ($avatar) {
            $src = base_url('foto/' . $userId) . '?v=' . substr($avatar, 0, 8);
            return '<img class="' . esc($cls, 'attr') . ' avatar-img" src="' . esc($src, 'attr') . '" alt="Foto ' . esc((string) $name, 'attr') . '" loading="lazy" decoding="async">';
        }
        return '<span class="' . esc($cls, 'attr') . ' avatar-navy" aria-hidden="true">' . esc(initials($name)) . '</span>';
    }
}

if (! function_exists('brand_url')) {
    /** URL gambar branding kustom ('logo' | 'logo-dark' | 'favicon') atau null bila belum diunggah. */
    function brand_url(string $kind): ?string
    {
        $map = ['logo' => 'logoFile', 'logo-dark' => 'logoDarkFile', 'favicon' => 'faviconFile'];
        $f   = (string) (jp($map[$kind] ?? '') ?? '');

        return $f !== '' ? base_url('brand/' . $kind) . '?v=' . substr($f, 0, 8) : null;
    }
}

if (! function_exists('registration_open')) {
    /** Apakah pendaftaran terbuka untuk peran tertentu ('job_seeker' | 'company'); tanpa argumen = salah satunya. */
    function registration_open(?string $role = null): bool
    {
        $seeker  = (bool) jp('allowSeekerRegistration');
        $company = (bool) jp('allowCompanyRegistration');

        return match ($role) {
            'job_seeker' => $seeker,
            'company'    => $company,
            default      => $seeker || $company,
        };
    }
}

