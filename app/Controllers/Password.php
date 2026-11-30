<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Captcha;
use App\Libraries\Installer;
use App\Libraries\Mailer;
use App\Libraries\PasswordReset;
use CodeIgniter\HTTP\Exceptions\RedirectException;

/** Lupa password: minta tautan lewat email -> halaman password baru -> notifikasi email. */
class Password extends BaseController
{
    private const PASSWORD_RULE = 'required|min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]';

    private function ensureInstalled(): void
    {
        if (! Installer::installed()) {
            throw new RedirectException('install');
        }
    }

    public function forgot()
    {
        $this->ensureInstalled();
        if ($this->user) {
            return redirect()->to(\App\Libraries\Auth::homeFor($this->user->role));
        }

        return view('auth/forgot', [
            'title' => 'Lupa Password — ' . jp('siteName'),
            'sent'  => session()->getFlashdata('reset_sent'),
        ]);
    }

    public function send()
    {
        $this->ensureInstalled();

        if (! Captcha::verify($this->request->getPost('captcha_token'))) {
            return $this->backWithErrors([], 'Verifikasi "Saya bukan robot" belum selesai. Centang kotaknya, lalu coba lagi.', 'lupa-password');
        }
        if (! $this->validateInput(['email' => ['Email', 'required|valid_email|max_length[160]']])) {
            return $this->backWithErrors([], null, 'lupa-password');
        }

        $email = mb_strtolower($this->clean($this->request->getPost('email')));
        $ip    = $this->request->getIPAddress();
        $cfg   = config('Jobportal');

        // Batas: jeda per (IP+email), maksimal 5/hari per email dan 20/jam per IP.
        $keyCool = 'pr_' . md5($ip . '|' . $email);
        $keyDay  = 'prd_' . md5($email);
        $keyIp   = 'pri_' . md5($ip);
        $day     = (int) cache($keyDay);
        $ipCount = (int) cache($keyIp);

        if (cache($keyCool)) {
            return $this->backWithErrors([], 'Mohon tunggu sebentar sebelum meminta tautan lagi.', 'lupa-password');
        }
        if ($day >= (int) $cfg->resendMaxPerDay || $ipCount >= 20) {
            return $this->backWithErrors([], 'Batas permintaan tercapai. Coba lagi besok atau hubungi administrator.', 'lupa-password');
        }
        cache()->save($keyCool, 1, (int) $cfg->resendCooldownSeconds);
        cache()->save($keyDay, $day + 1, 86400);
        cache()->save($keyIp, $ipCount + 1, 3600);

        $user = db_connect()->table('users')
            ->where('email', $email)->where('is_active', 1)->where('deleted_at', null)
            ->get()->getRow();

        if ($user) {
            $token = PasswordReset::issue((int) $user->id, $ip);
            $sent  = Mailer::sendPasswordReset($user, $token, $ip);
            Audit::log('auth.reset_request', 'users', (int) $user->id,
                'Meminta tautan atur ulang password' . ($sent ? '.' : ' (pengiriman email GAGAL).'), null, null, $user);
        } else {
            // Jejak untuk admin tanpa membocorkan apakah email terdaftar kepada peminta.
            audit('auth.reset_request', 'users', null, "Permintaan atur ulang password untuk email tidak terdaftar/nonaktif: {$email}");
        }

        // Respons selalu sama agar keberadaan akun tidak dapat ditebak.
        return redirect()->to('lupa-password')->with('reset_sent', $email);
    }

    public function resetForm($token = '')
    {
        $this->ensureInstalled();
        $found = PasswordReset::find((string) $token);
        if (! $found) {
            return redirect()->to('lupa-password')->with('error', 'Tautan atur ulang password tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.');
        }

        $this->response->setHeader('Referrer-Policy', 'no-referrer')->setHeader('Cache-Control', 'no-store');

        return view('auth/reset', [
            'title' => 'Password Baru — ' . jp('siteName'),
            'token' => (string) $token,
            'user'  => $found[1],
        ]);
    }

    public function reset($token = '')
    {
        $this->ensureInstalled();
        $token = (string) $token;
        $found = PasswordReset::find($token);
        if (! $found) {
            return redirect()->to('lupa-password')->with('error', 'Tautan atur ulang password tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.');
        }
        [$row, $user] = $found;
        $back = 'reset-password/' . $token;

        if (! $this->validateInput([
            'password'         => ['Password baru', self::PASSWORD_RULE],
            'password_confirm' => ['Password baru', 'required|matches[password]'],
        ])) {
            return $this->backWithErrors([], null, $back);
        }

        $new = (string) $this->request->getPost('password');
        if (password_verify($new, (string) $user->password)) {
            return $this->backWithErrors(['password' => 'Password baru tidak boleh sama dengan password lama.'], null, $back);
        }

        if (! PasswordReset::consume($row, $user, $new)) {
            return $this->backWithErrors([], 'Gagal menyimpan password baru. Silakan coba lagi.', $back);
        }

        $ip = $this->request->getIPAddress();
        Audit::log('auth.password_reset', 'users', (int) $user->id, 'Password diganti lewat tautan lupa password.', null, null, $user);

        $notified = Mailer::sendPasswordChanged($user, 'Lupa password (tautan email)', $ip);
        if (! $notified) {
            Audit::log('auth.password_reset', 'users', (int) $user->id, 'Notifikasi email "password diganti" GAGAL dikirim.', null, null, $user);
        }

        // Jangan masuk otomatis: pengguna login ulang dengan password baru.
        \App\Libraries\Auth::logout();

        return redirect()->to('masuk')->with('success', 'Password berhasil diganti. Silakan masuk dengan password baru Anda.');
    }
}
