<?php

namespace App\Libraries;

class Installer
{
    /** Apakah aplikasi sudah terpasang (tabel users ada dan sudah punya superadmin). */
    public static function installed(): bool
    {
        if (cache('jp_installed') === true) {
            return true;
        }

        try {
            $db = db_connect();
            if (! $db->tableExists('users')) {
                return false;
            }
            $has = $db->table('users')->where('role', 'superadmin')->countAllResults() > 0;
        } catch (\Throwable $e) {
            return false;
        }

        if ($has) {
            cache()->save('jp_installed', true, 86400);
        }

        return $has;
    }

    /** Menguji koneksi database; mengembalikan pesan galat atau null jika baik. */
    public static function connectionError(): ?string
    {
        try {
            $db = db_connect();
            $db->initialize();
            return $db->connID ? null : 'Tidak dapat terhubung ke database.';
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }
}
