<?php

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Gambar branding (logo, logo mode gelap, favicon). Sama seperti foto profil: unggahan digambar ulang lewat GD
 * menjadi PNG (transparansi dipertahankan, metadata/muatan tersembunyi hilang). SVG sengaja tidak diterima karena
 * dapat memuat skrip. Disimpan di writable/uploads/branding dan dilayani lewat controller Brand.
 */
class BrandImage
{
    /** kind => [kunci setting, lebar maks, tinggi maks, ukuran maks KB, mode: contain|square] */
    public const KINDS = [
        'logo'      => ['logoFile', 480, 160, 1024, 'contain'],
        'logo-dark' => ['logoDarkFile', 480, 160, 1024, 'contain'],
        'favicon'   => ['faviconFile', 128, 128, 512, 'square'],
    ];

    private const ALLOWED = ['image/jpeg', 'image/png', 'image/webp'];

    /** @return string|array{stored:string} pesan galat atau ['stored' => nama berkas] */
    public static function save(?UploadedFile $file, string $kind)
    {
        if (! isset(self::KINDS[$kind])) {
            return 'Jenis gambar tidak dikenal.';
        }
        [, $maxW, $maxH, $maxKb, $mode] = self::KINDS[$kind];

        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return 'Pilih berkas gambar terlebih dahulu.';
        }
        if (! $file->isValid()) {
            return 'Unggahan gagal. Periksa ukuran berkas lalu coba lagi.';
        }
        if ($file->getSize() > $maxKb * 1024) {
            return 'Ukuran berkas maksimal ' . fmt_bytes($maxKb * 1024) . '.';
        }
        if (! function_exists('imagecreatetruecolor')) {
            return 'Ekstensi GD belum aktif di server; gambar tidak dapat diproses.';
        }

        $tmp  = $file->getRealPath();
        $mime = FileStore::detectMime($tmp);
        if (! in_array($mime, self::ALLOWED, true)) {
            return 'Gambar harus berformat PNG, JPG, atau WebP.';
        }
        $info = @getimagesize($tmp);
        if (! $info || $info[0] < 1 || $info[1] < 1) {
            return 'Berkas bukan gambar yang valid.';
        }
        [$w, $h] = $info;
        if ($w < 16 || $h < 16) {
            return 'Resolusi gambar terlalu kecil (minimal 16×16 piksel).';
        }
        if ($w * $h > (int) config('Jobportal')->avatarMaxPixels) {
            return 'Resolusi gambar terlalu besar.';
        }

        $src = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($tmp),
            'image/png'  => @imagecreatefrompng($tmp),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
            default      => false,
        };
        if (! $src) {
            return 'Gambar tidak dapat dibaca. Gunakan berkas PNG/JPG/WebP lain.';
        }

        if ($mode === 'square') {
            // Favicon: kotak persegi, gambar dimuat utuh (contain) di tengah, latar transparan.
            $dw = $dh = $maxW;
            $scale = min($dw / $w, $dh / $h, 1.0 * $dw / max($w, $h));
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $dx = intdiv($dw - $nw, 2);
            $dy = intdiv($dh - $nh, 2);
        } else {
            // Logo: perkecil agar muat dalam kotak maks, jangan diperbesar.
            $scale = min($maxW / $w, $maxH / $h, 1.0);
            $nw = $dw = max(1, (int) round($w * $scale));
            $nh = $dh = max(1, (int) round($h * $scale));
            $dx = $dy = 0;
        }

        $dst = imagecreatetruecolor($dw, $dh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagealphablending($dst, true);
        imagecopyresampled($dst, $src, $dx, $dy, 0, 0, $nw, $nh, $w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);

        $stored = bin2hex(random_bytes(20));
        $path   = FileStore::dir('branding') . DIRECTORY_SEPARATOR . $stored;
        $ok     = imagepng($dst, $path, 6);
        unset($src, $dst);

        if (! $ok || ! is_file($path)) {
            return 'Gagal menyimpan gambar.';
        }
        @chmod($path, 0640);

        return ['stored' => $stored];
    }

    public static function delete(?string $stored): void
    {
        FileStore::delete('branding', $stored);
    }
}
