<?php

namespace App\Libraries;

/**
 * Verifikasi "Saya bukan robot" bawaan (tanpa layanan pihak ketiga, jadi tetap ramah hosting bersama & CSP ketat).
 *
 * Cara kerja: saat kotak dicentang, JavaScript meminta token ke server. Token disimpan di SESI pengunjung,
 * baru boleh dipakai setelah jeda minimum (captchaMinSeconds), berlaku sekali pakai dan kedaluwarsa.
 * Form hanya bisa dikirim jika token sah — dan server memeriksanya SEBELUM kredensial diproses.
 *
 * Catatan: ini penghalang bot sederhana (butuh JavaScript + sesi + jeda waktu), bukan pengganti
 * layanan tantangan visual seperti reCAPTCHA/Turnstile. Tetap dipadukan dengan CSRF, honeypot,
 * dan pembatasan percobaan.
 */
class Captcha
{
    private const SESSION_KEY = 'captcha_tokens';

    public static function enabled(): bool
    {
        return (bool) config('Jobportal')->captchaEnabled;
    }

    /** Membuat token baru; mengembalikan token dan jeda (detik) sebelum token dapat dipakai. */
    public static function issue(): array
    {
        $cfg    = config('Jobportal');
        $tokens = (array) session()->get(self::SESSION_KEY);
        $now    = time();

        // Buang token kedaluwarsa dan batasi jumlah token aktif per sesi.
        $tokens = array_filter($tokens, static fn ($t) => $now - (int) $t <= (int) $cfg->captchaTtlSeconds);
        asort($tokens);
        $tokens = array_slice($tokens, -4, null, true);

        $token          = bin2hex(random_bytes(24));
        $tokens[$token] = $now;
        session()->set(self::SESSION_KEY, $tokens);

        return ['token' => $token, 'wait' => (int) $cfg->captchaMinSeconds, 'ttl' => (int) $cfg->captchaTtlSeconds];
    }

    /** Memeriksa token. Token SELALU dihapus (sekali pakai), berhasil atau tidak. */
    public static function verify(?string $token): bool
    {
        if (! self::enabled()) {
            return true;
        }
        if (! is_string($token) || ! preg_match('/^[a-f0-9]{48}$/', $token)) {
            return false;
        }

        $tokens = (array) session()->get(self::SESSION_KEY);
        if (! isset($tokens[$token])) {
            return false;
        }

        $issued = (int) $tokens[$token];
        unset($tokens[$token]);
        session()->set(self::SESSION_KEY, $tokens);

        $age = time() - $issued;
        $cfg = config('Jobportal');

        return $age >= (int) $cfg->captchaMinSeconds && $age <= (int) $cfg->captchaTtlSeconds;
    }
}
