<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Foto profil. Unggahan DIGAMBAR ULANG lewat GD menjadi JPEG persegi: metadata/EXIF dan muatan
 * tersembunyi di dalam berkas hilang, dan hasilnya selalu gambar valid berukuran tetap.
 * Disimpan di writable/uploads/avatars dengan nama acak, dilayani hanya lewat controller Files.
 */
class Avatar
{
    private const ALLOWED = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * @return string|array{stored:string} pesan galat (string) atau ['stored' => nama berkas]
     */
    public static function save(?UploadedFile $file)
    {
        $cfg = config('Jobportal');

        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return 'Pilih berkas foto terlebih dahulu.';
        }
        if (! $file->isValid()) {
            return $file->getError() === UPLOAD_ERR_INI_SIZE || $file->getError() === UPLOAD_ERR_FORM_SIZE
                ? 'Ukuran foto melebihi batas server.'
                : 'Unggahan foto gagal. Coba lagi.';
        }
        if ($file->getSize() > $cfg->avatarMaxKb * 1024) {
            return 'Ukuran foto maksimal ' . fmt_bytes($cfg->avatarMaxKb * 1024) . '.';
        }
        if (! function_exists('imagecreatetruecolor')) {
            return 'Ekstensi GD belum aktif di server; foto profil tidak dapat diproses.';
        }

        $tmp  = $file->getRealPath();
        $mime = FileStore::detectMime($tmp);
        if (! in_array($mime, self::ALLOWED, true)) {
            return 'Foto harus berformat JPG, PNG, atau WebP.';
        }

        $info = @getimagesize($tmp);
        if (! $info || $info[0] < 1 || $info[1] < 1) {
            return 'Berkas bukan gambar yang valid.';
        }
        [$w, $h] = $info;
        if ($w < 100 || $h < 100) {
            return 'Resolusi foto terlalu kecil (minimal 100×100 piksel).';
        }
        if ($w * $h > $cfg->avatarMaxPixels) {
            return 'Resolusi foto terlalu besar.';
        }

        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($tmp),
            'image/png'  => @imagecreatefrompng($tmp),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
            default      => false,
        };
        if (! $src) {
            return 'Foto tidak dapat dibaca. Gunakan berkas JPG/PNG/WebP lain.';
        }

        // Koreksi orientasi EXIF (foto dari ponsel) sebelum metadata dibuang.
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($tmp);
            $o    = (int) ($exif['Orientation'] ?? 1);
            $deg  = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
            if ($deg !== 0 && ($rot = imagerotate($src, $deg, 0))) {
                $src = $rot;
                $w   = imagesx($src);
                $h   = imagesy($src);
            }
        }

        // Potong persegi dari tengah lalu perkecil.
        $side = min($w, $h);
        $size = (int) $cfg->avatarSize;
        $dst  = imagecreatetruecolor($size, $size);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // latar putih untuk PNG/WebP transparan
        imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), $size, $size, $side, $side);

        $stored = bin2hex(random_bytes(20));
        $path   = FileStore::dir('avatars') . DIRECTORY_SEPARATOR . $stored;
        $ok     = imagejpeg($dst, $path, 86);
        unset($src, $dst);

        if (! $ok || ! is_file($path)) {
            return 'Gagal menyimpan foto.';
        }
        @chmod($path, 0640);

        return ['stored' => $stored];
    }

    public static function delete(?string $stored): void
    {
        FileStore::delete('avatars', $stored);
    }
}
