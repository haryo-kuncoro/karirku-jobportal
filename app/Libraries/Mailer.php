<?php

namespace App\Libraries;

/**
 * Pengirim email lewat konfigurasi Config\Email (SMTP diatur di .env, bagian "email.*").
 */
class Mailer
{
    /** Pesan galat teknis terakhir (untuk log/superadmin, bukan untuk ditampilkan ke pengguna umum). */
    public static string $lastError = '';

    /** Email dianggap siap bila alamat pengirim terisi dan (jika SMTP) host SMTP terisi. */
    public static function configured(): bool
    {
        $c = config('Email');

        return $c->fromEmail !== '' && ($c->protocol !== 'smtp' || $c->SMTPHost !== '');
    }

    public static function send(string $to, string $subject, string $html, string $text = ''): bool
    {
        self::$lastError = '';

        if (! self::configured()) {
            self::$lastError = 'Email belum dikonfigurasi (email.fromEmail / email.SMTPHost di .env).';
            log_message('error', self::$lastError);
            return false;
        }

        $cfg   = config('Email');
        $email = \Config\Services::email(null, false);
        $email->setMailType('html');
        $email->setFrom($cfg->fromEmail, jp('siteName'));
        $email->setTo($to);
        $email->setSubject($subject);
        $email->setMessage($html);
        if ($text !== '') {
            $email->setAltMessage($text);
        }

        try {
            $ok = $email->send(false);
        } catch (\Throwable $e) {
            self::$lastError = $e->getMessage();
            log_message('error', 'Email gagal dikirim: ' . $e->getMessage());
            return false;
        }

        if (! $ok) {
            // Redaksi string panjang (mis. kredensial base64) sebelum dicatat.
            $debug = strip_tags((string) $email->printDebugger(['headers']));
            $debug = preg_replace('/[A-Za-z0-9+\/=]{24,}/', '***', $debug) ?? '';
            self::$lastError = mb_substr(trim(preg_replace('/\s+/', ' ', $debug) ?? ''), 0, 400);
            log_message('error', 'Email gagal dikirim ke ' . $to . ': ' . self::$lastError);
        }

        return $ok;
    }

    /** Membuat token baru lalu mengirim email verifikasi. */
    public static function sendVerification(object $user): bool
    {
        $token = EmailVerification::issue((int) $user->id);
        $link  = base_url('verifikasi/' . $token);
        $data  = [
            'name'  => $user->name,
            'link'  => $link,
            'hours' => (int) config('Jobportal')->verifyTtlHours,
            'site'  => jp('siteName'),
        ];

        $html = view('emails/verify', $data);
        $text = "Halo {$user->name},\n\nTerima kasih telah mendaftar di {$data['site']}.\n"
            . "Verifikasi email Anda dengan membuka tautan berikut (berlaku {$data['hours']} jam):\n{$link}\n\n"
            . "Jika Anda tidak merasa mendaftar, abaikan email ini.";

        return self::send($user->email, 'Verifikasi email akun ' . $data['site'], $html, $text);
    }

    /** Email tautan atur ulang password. $token adalah token mentah dari PasswordReset::issue(). */
    public static function sendPasswordReset(object $user, string $token, string $ip): bool
    {
        $minutes = (int) config('Jobportal')->resetTtlMinutes;
        $link    = base_url('reset-password/' . $token);
        $site    = jp('siteName');

        $html = view('emails/reset', ['name' => $user->name, 'link' => $link, 'minutes' => $minutes, 'ip' => $ip, 'site' => $site]);
        $text = "Halo {$user->name},\n\nKami menerima permintaan atur ulang password akun {$site} Anda.\n"
            . "Buat password baru lewat tautan berikut (berlaku {$minutes} menit, sekali pakai):\n{$link}\n\n"
            . "Jika Anda tidak merasa memintanya, abaikan email ini.";

        return self::send($user->email, 'Atur ulang password ' . $site, $html, $text);
    }

    /** Notifikasi keamanan: password akun telah diganti. $how mis. "Lupa password lewat email". */
    public static function sendPasswordChanged(object $user, string $how, string $ip): bool
    {
        $site = jp('siteName');
        $time = date('d M Y, H:i T');
        $link = base_url('lupa-password');

        $html = view('emails/password_changed', ['name' => $user->name, 'how' => $how, 'ip' => $ip, 'time' => $time, 'site' => $site, 'forgotLink' => $link]);
        $text = "Halo {$user->name},\n\nPassword akun {$site} Anda telah berhasil diganti.\nWaktu: {$time}\nCara: {$how}\nAlamat IP: {$ip}\n\n"
            . "Bukan Anda? Segera atur ulang password: {$link} dan hubungi administrator.";

        return self::send($user->email, 'Password akun ' . $site . ' berhasil diganti', $html, $text);
    }
}
