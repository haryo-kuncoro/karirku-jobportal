<?php

namespace App\Libraries;

/**
 * Backup & restore database murni PHP (tanpa mysqldump / exec) agar jalan di shared hosting.
 * Format berkas: kumpulan pernyataan SQL, dipisah baris penanda "-- @@".
 */
class DbBackup
{
    private const SEP = '-- @@';

    public static function dir(): string
    {
        $dir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'backups';
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        if (! is_file($dir . DIRECTORY_SEPARATOR . '.htaccess')) {
            @file_put_contents($dir . DIRECTORY_SEPARATOR . '.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
            @file_put_contents($dir . DIRECTORY_SEPARATOR . 'index.html', '');
        }
        return $dir;
    }

    public static function validName(string $name): bool
    {
        return (bool) preg_match('/^backup-\d{8}-\d{6}-[a-f0-9]{8}\.sql(\.gz)?$/', $name);
    }

    public static function path(string $name): ?string
    {
        if (! self::validName($name)) {
            return null;
        }
        $path = self::dir() . DIRECTORY_SEPARATOR . $name;
        return is_file($path) ? $path : null;
    }

    /** @return list<array{name:string,size:int,time:int}> terbaru di atas */
    public static function all(): array
    {
        $out = [];
        foreach (glob(self::dir() . DIRECTORY_SEPARATOR . 'backup-*.sql*') ?: [] as $file) {
            $name = basename($file);
            if (self::validName($name)) {
                $out[] = ['name' => $name, 'size' => (int) filesize($file), 'time' => (int) filemtime($file)];
            }
        }
        usort($out, static fn ($a, $b) => $b['time'] <=> $a['time']);
        return $out;
    }

    /** Membuat backup baru dan mengembalikan nama berkasnya. */
    public static function create(): string
    {
        @set_time_limit(300);
        $db     = db_connect();
        $useGz  = function_exists('gzopen');
        $name   = 'backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.sql' . ($useGz ? '.gz' : '');
        $path   = self::dir() . DIRECTORY_SEPARATOR . $name;
        $handle = $useGz ? gzopen($path, 'wb6') : fopen($path, 'wb');
        if (! $handle) {
            throw new \RuntimeException('Tidak dapat menulis berkas backup. Periksa izin folder writable/backups.');
        }

        $write = static function (string $text) use ($handle, $useGz): void {
            $useGz ? gzwrite($handle, $text) : fwrite($handle, $text);
        };
        $stmt = static function (string $sql) use ($write): void {
            $write($sql . ";\n" . self::SEP . "\n");
        };

        $write('-- KarirKu database backup' . "\n-- Dibuat: " . date('Y-m-d H:i:s') . "\n-- Database: " . $db->getDatabase() . "\n");
        $write(self::SEP . "\n");
        $stmt('SET NAMES utf8mb4');
        $stmt('SET FOREIGN_KEY_CHECKS=0');
        $stmt("SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO'");

        foreach ($db->listTables() as $table) {
            $row    = $db->query('SHOW CREATE TABLE ' . $db->escapeIdentifiers($table))->getRowArray();
            $create = $row['Create Table'] ?? null;
            if (! $create) {
                continue;
            }
            $stmt('DROP TABLE IF EXISTS ' . $db->escapeIdentifiers($table));
            $stmt($create);

            $offset = 0;
            $chunk  = 300;
            do {
                $rows = $db->table($table)->limit($chunk, $offset)->get()->getResultArray();
                if ($rows) {
                    $cols   = implode(', ', array_map([$db, 'escapeIdentifiers'], array_keys($rows[0])));
                    $values = [];
                    foreach ($rows as $r) {
                        $values[] = '(' . implode(', ', array_map(static fn ($v) => $v === null ? 'NULL' : $db->escape((string) $v), $r)) . ')';
                    }
                    $stmt('INSERT INTO ' . $db->escapeIdentifiers($table) . " ({$cols}) VALUES\n" . implode(",\n", $values));
                }
                $offset += $chunk;
            } while (count($rows) === $chunk);
        }

        $stmt('SET FOREIGN_KEY_CHECKS=1');
        $useGz ? gzclose($handle) : fclose($handle);
        @chmod($path, 0640);

        self::prune();
        return $name;
    }

    /** Memulihkan database dari berkas backup. Mengembalikan jumlah pernyataan yang dijalankan. */
    public static function restore(string $name): int
    {
        $path = self::path($name);
        if ($path === null) {
            throw new \RuntimeException('Berkas backup tidak ditemukan.');
        }
        @set_time_limit(600);

        $gz     = str_ends_with($name, '.gz');
        $handle = $gz ? gzopen($path, 'rb') : fopen($path, 'rb');
        if (! $handle) {
            throw new \RuntimeException('Berkas backup tidak dapat dibaca.');
        }
        $read = static fn () => $gz ? gzgets($handle) : fgets($handle);

        $db    = db_connect();
        $count = 0;
        $buf   = '';

        $run = static function (string $sql) use ($db, &$count): void {
            $sql = trim($sql);
            if ($sql === '' || str_starts_with($sql, '-- ')) {
                // abaikan komentar header
                $sql = trim(preg_replace('/^(--[^\n]*\n)+/', '', $sql) ?? '');
                if ($sql === '') {
                    return;
                }
            }
            $db->simpleQuery($sql) !== false || throw new \RuntimeException('Pernyataan SQL gagal dijalankan: ' . mb_substr($sql, 0, 120));
            $count++;
        };

        try {
            while (($line = $read()) !== false) {
                if (rtrim($line, "\r\n") === self::SEP) {
                    $run($buf);
                    $buf = '';
                    continue;
                }
                $buf .= $line;
            }
            $run($buf);
        } finally {
            $gz ? gzclose($handle) : fclose($handle);
            @$db->simpleQuery('SET FOREIGN_KEY_CHECKS=1');
        }

        cache()->delete('jp_installed');
        return $count;
    }

    public static function delete(string $name): bool
    {
        $path = self::path($name);
        return $path !== null && @unlink($path);
    }

    private static function prune(): void
    {
        $keep = (int) config('Jobportal')->backupKeep;
        if ($keep < 1) {
            return;
        }
        foreach (array_slice(self::all(), $keep) as $old) {
            self::delete($old['name']);
        }
    }
}
