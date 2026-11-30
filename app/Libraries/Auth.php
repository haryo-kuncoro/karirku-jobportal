<?php

namespace App\Libraries;

/**
 * Autentikasi berbasis sesi. Pengguna dimuat ulang dari database di setiap request,
 * sehingga akun yang dinonaktifkan / dihapus langsung kehilangan akses.
 */
class Auth
{
    public const ROLES = ['superadmin', 'admin', 'company', 'job_seeker'];

    private static bool $loaded = false;
    private static ?object $user = null;

    public static function user(): ?object
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;

        $id = (int) session('uid');
        if ($id < 1) {
            return null;
        }

        // select('*') agar tetap berfungsi saat kode sudah diperbarui tetapi migrasi baru belum dijalankan
        // (admin harus tetap bisa masuk ke halaman Migrasi). Hash password tidak ikut dibawa.
        $user = db_connect()->table('users')
            ->where('id', $id)
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->get()->getRow();

        if ($user) {
            unset($user->password);
            $user->avatar              = $user->avatar ?? null;
            $user->password_changed_at = $user->password_changed_at ?? null;
        }

        // Akun nonaktif/terhapus, atau job_seeker yang belum verifikasi email, tidak dianggap login.
        if (! $user || EmailVerification::needs($user)) {
            session()->remove(['uid', 'role']);
            return null;
        }

        // Password diganti setelah sesi ini dimulai (mis. lewat lupa password) => sesi lama ditutup.
        if ($user->password_changed_at !== null && strtotime($user->password_changed_at) > (int) session('auth_at')) {
            session()->remove(['uid', 'role', 'auth_at']);
            return null;
        }

        return self::$user = $user;
    }

    public static function id(): int
    {
        return (int) (self::user()->id ?? 0);
    }

    public static function role(): ?string
    {
        return self::user()->role ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function is(string ...$roles): bool
    {
        $role = self::role();
        return $role !== null && in_array($role, $roles, true);
    }

    /** Menyimpan identitas ke sesi dan memutar ID sesi (anti session fixation). */
    public static function login(object $user): void
    {
        $session = session();
        $session->regenerate(true);
        $session->set(['uid' => (int) $user->id, 'role' => $user->role, 'auth_at' => time()]);

        db_connect()->table('users')->where('id', $user->id)->update([
            'last_login_at' => date('Y-m-d H:i:s'),
        ]);

        self::$loaded = false;
        self::$user   = null;
    }

    public static function logout(): void
    {
        $session = session();
        $session->remove(['uid', 'role', 'auth_at']);
        $session->regenerate(true);
        self::$loaded = false;
        self::$user   = null;
    }

    /** Halaman awal tiap peran setelah masuk. */
    public static function homeFor(?string $role): string
    {
        return match ($role) {
            'superadmin', 'admin' => 'admin',
            'company'             => 'perusahaan',
            'job_seeker'          => 'pelamar',
            default               => '/',
        };
    }
}
