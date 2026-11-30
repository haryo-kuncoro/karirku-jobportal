<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Penyimpanan berkas privat di WRITEPATH/uploads.
 * - Nama berkas di disk acak (tanpa ekstensi), nama asli hanya di database.
 * - Tipe berkas divalidasi dari ISI berkas (finfo), bukan dari ekstensi / header klien.
 * - Berkas hanya dilayani oleh controller Files setelah pemeriksaan hak akses.
 */
class FileStore
{
    public static function root(): string
    {
        $root = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads';
        if (! is_dir($root)) {
            mkdir($root, 0750, true);
        }
        // Lapisan pengaman tambahan bila folder writable ikut terekspos di hosting.
        if (! is_file($root . DIRECTORY_SEPARATOR . '.htaccess')) {
            @file_put_contents($root . DIRECTORY_SEPARATOR . '.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
            @file_put_contents($root . DIRECTORY_SEPARATOR . 'index.html', '');
        }
        return $root;
    }

    public static function dir(string $sub): string
    {
        $dir = self::root() . DIRECTORY_SEPARATOR . $sub;
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        return $dir;
    }

    public static function path(string $sub, string $stored): string
    {
        // Nama tersimpan selalu hex; tolak apa pun selain itu (anti path traversal).
        if (! preg_match('/^[a-f0-9]{40}$/', $stored)) {
            return '';
        }
        return self::root() . DIRECTORY_SEPARATOR . $sub . DIRECTORY_SEPARATOR . $stored;
    }

    public static function delete(string $sub, ?string $stored): void
    {
        if (! $stored) {
            return;
        }
        $path = self::path($sub, $stored);
        if ($path !== '' && is_file($path)) {
            @unlink($path);
        }
    }

    public static function detectMime(string $path): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        return (string) $finfo->file($path);
    }

    /** Nama berkas asli yang aman untuk disimpan/ditampilkan. */
    public static function safeName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F"<>|:*?\/\\\\]+/u', '', $name) ?? '';
        $name = trim($name);
        return mb_substr($name !== '' ? $name : 'berkas', 0, 150);
    }

    /**
     * Memvalidasi lalu memindahkan unggahan.
     *
     * @param array<string,string> $allowed MIME => ekstensi
     *
     * @return array{stored:string,mime:string,size:int,original:string}|string  array bila sukses, string pesan galat bila gagal
     */
    public static function store(?UploadedFile $file, string $sub, array $allowed, int $maxKb, string $label = 'Berkas')
    {
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return "{$label} belum dipilih.";
        }
        if ($file->getError() === UPLOAD_ERR_INI_SIZE || $file->getError() === UPLOAD_ERR_FORM_SIZE) {
            return "{$label} melebihi batas ukuran yang diizinkan server.";
        }
        if (! $file->isValid()) {
            return "{$label} gagal diunggah.";
        }
        if ($file->getSize() > $maxKb * 1024) {
            return "{$label} terlalu besar (maksimal " . self::humanKb($maxKb) . ').';
        }

        $tmp  = $file->getTempName();
        $mime = self::detectMime($tmp);
        if (! isset($allowed[$mime])) {
            return "{$label} harus berformat " . strtoupper(implode(', ', array_unique(array_values($allowed)))) . '.';
        }

        // Pemeriksaan tambahan sesuai jenis isi.
        if (str_starts_with($mime, 'image/')) {
            if (@getimagesize($tmp) === false) {
                return "{$label} bukan gambar yang valid.";
            }
        } elseif ($mime === 'application/pdf') {
            $fh   = fopen($tmp, 'rb');
            $head = $fh ? fread($fh, 5) : '';
            if ($fh) {
                fclose($fh);
            }
            if ($head !== '%PDF-') {
                return "{$label} bukan PDF yang valid.";
            }
        }

        $stored = bin2hex(random_bytes(20));
        $dir    = self::dir($sub);
        $size   = (int) $file->getSize();
        $orig   = self::safeName($file->getClientName());

        try {
            $file->move($dir, $stored);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal memindahkan unggahan: ' . $e->getMessage());
            return "{$label} gagal disimpan.";
        }
        @chmod($dir . DIRECTORY_SEPARATOR . $stored, 0640);

        return ['stored' => $stored, 'mime' => $mime, 'size' => $size, 'original' => $orig];
    }

    public static function humanKb(int $kb): string
    {
        return $kb >= 1024 ? rtrim(rtrim(number_format($kb / 1024, 1, ',', ''), '0'), ',') . ' MB' : $kb . ' KB';
    }
}
