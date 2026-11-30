<?php

namespace App\Controllers\Admin;

/**
 * Migrasi database lewat browser (pengganti "php spark migrate").
 * Cukup unggah berkas migrasi baru ke app/Database/Migrations lalu tekan tombol di sini.
 */
class Migrate extends SuperBase
{
    /** @return array<string,string> versi => nama migrasi, seluruh berkas migrasi yang ditemukan */
    private static function discovered(): array
    {
        $out = [];
        foreach (\Config\Services::migrations()->findMigrations() as $m) {
            $out[(string) $m->version] = (string) ($m->name ?? $m->class ?? $m->version);
        }
        ksort($out);

        return $out;
    }

    /** @return list<string> versi yang sudah tercatat di tabel migrasi */
    private static function appliedVersions(): array
    {
        $db    = db_connect();
        $table = config('Migrations')->table ?? 'migrations';
        if (! $db->tableExists($table)) {
            return [];
        }

        return array_map('strval', array_column($db->table($table)->select('version')->get()->getResultArray(), 'version'));
    }

    /** @return list<string> versi migrasi yang belum dijalankan */
    public static function pending(): array
    {
        try {
            return array_values(array_diff(array_keys(self::discovered()), self::appliedVersions()));
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** @return list<array{version:string,class:string,time:?string}> */
    private function history(): array
    {
        $db    = db_connect();
        $table = config('Migrations')->table ?? 'migrations';
        if (! $db->tableExists($table)) {
            return [];
        }

        return array_map(static fn ($r) => [
            'version' => (string) $r->version,
            'class'   => (string) $r->class,
            'time'    => isset($r->time) && is_numeric($r->time) ? date('Y-m-d H:i:s', (int) $r->time) : null,
        ], $db->table($table)->orderBy('id', 'DESC')->get()->getResult());
    }

    public function index()
    {
        return view('admin/migrate', [
            'title'   => 'Migrasi Database — ' . jp('siteName'),
            'pending' => self::pending(),
            'files'   => self::discovered(),
            'history' => $this->history(),
        ]);
    }

    public function run()
    {
        $before = self::pending();
        if (! $before) {
            return $this->ok('admin/migrasi', 'Database sudah menggunakan skema terbaru.');
        }

        // Cadangan otomatis sebelum mengubah skema.
        $safety = null;
        try {
            $safety = \App\Libraries\DbBackup::create();
        } catch (\Throwable $e) {
            log_message('warning', 'Backup pra-migrasi gagal: ' . $e->getMessage());
        }

        try {
            \Config\Services::migrations()->latest();
        } catch (\Throwable $e) {
            log_message('error', 'Migrasi gagal: ' . $e->getMessage());
            audit('migrate.run', 'migrations', null, 'Migrasi GAGAL: ' . mb_substr($e->getMessage(), 0, 300));

            return $this->fail('admin/migrasi', 'Migrasi gagal: ' . $e->getMessage());
        }

        audit(
            'migrate.run',
            'migrations',
            null,
            'Menjalankan ' . count($before) . ' migrasi: ' . implode(', ', $before) . ($safety ? ". Cadangan pra-migrasi: {$safety}." : '.')
        );

        return $this->ok('admin/migrasi', count($before) . ' migrasi berhasil dijalankan.');
    }
}
