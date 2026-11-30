<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\EmailVerification;
use App\Libraries\Installer;
use App\Libraries\Mailer;
use CodeIgniter\HTTP\Exceptions\RedirectException;

/** Verifikasi email pencari kerja: halaman info, tautan verifikasi, dan kirim ulang. */
class Verify extends BaseController
{
    /** Halaman "cek email Anda" setelah mendaftar. */
    public function notice()
    {
        $email = (string) session('verify_email');
        if ($email === '') {
            return redirect()->to('masuk');
        }

        return view('auth/verify_notice', [
            'title'  => 'Verifikasi Email — ' . jp('siteName'),
            'email'  => $email,
            'mailOk' => session('verify_mail_ok') !== false,
        ]);
    }

    /** Tautan dari email: /verifikasi/{token}. */
    public function confirm($token = '')
    {
        if (! Installer::installed()) {
            throw new RedirectException('install');
        }

        $user = EmailVerification::confirm((string) $token);
        if (! $user) {
            audit('auth.verify_email_failed', 'users', null, 'Tautan verifikasi email tidak valid atau kedaluwarsa.');
            return redirect()->to('verifikasi/kirim-ulang')
                ->with('error', 'Tautan verifikasi tidak valid atau sudah kedaluwarsa. Minta tautan baru di bawah ini.');
        }

        Audit::log('auth.verify_email', 'users', (int) $user->id, "Email {$user->email} berhasil diverifikasi.", null, null, $user);
        session()->remove(['verify_email', 'verify_mail_ok']);

        return redirect()->to('masuk')->with('success', 'Email berhasil diverifikasi. Silakan masuk dengan akun Anda.');
    }

    public function resendForm()
    {
        return view('auth/resend', [
            'title' => 'Kirim Ulang Verifikasi — ' . jp('siteName'),
            'email' => (string) (session('verify_email') ?: session()->getFlashdata('unverified_email') ?: ''),
        ]);
    }

    public function resend()
    {
        if (! $this->validateInput(['email' => ['Email', 'required|valid_email|max_length[160]']])) {
            return $this->backWithErrors([], null, 'verifikasi/kirim-ulang');
        }

        $email = mb_strtolower($this->clean($this->request->getPost('email')));
        $ip    = $this->request->getIPAddress();

        // Batas: jeda per (IP+email), maksimal 5/hari per email dan 20/jam per IP.
        $cfg      = config('Jobportal');
        $keyCool  = 'vr_' . md5($ip . '|' . $email);
        $keyDay   = 'vrd_' . md5($email);
        $keyIp    = 'vri_' . md5($ip);
        $day      = (int) cache($keyDay);
        $ipCount  = (int) cache($keyIp);

        if (cache($keyCool)) {
            return $this->backWithErrors([], 'Mohon tunggu sebentar sebelum meminta email verifikasi lagi.', 'verifikasi/kirim-ulang');
        }
        if ($day >= (int) $cfg->resendMaxPerDay || $ipCount >= 20) {
            return $this->backWithErrors([], 'Batas permintaan kirim ulang tercapai. Coba lagi besok atau hubungi administrator.', 'verifikasi/kirim-ulang');
        }

        cache()->save($keyCool, 1, (int) $cfg->resendCooldownSeconds);
        cache()->save($keyDay, $day + 1, 86400);
        cache()->save($keyIp, $ipCount + 1, 3600);

        $user = db_connect()->table('users')
            ->where('email', $email)->where('role', 'job_seeker')->where('is_active', 1)->where('deleted_at', null)
            ->get()->getRow();

        $sent = true;
        if ($user && empty($user->email_verified_at)) {
            $sent = Mailer::sendVerification($user);
            audit('auth.resend_verification', 'users', (int) $user->id, 'Meminta kirim ulang email verifikasi: ' . $email . ($sent ? '.' : ' (pengiriman GAGAL).'), null, null);
        }

        // Respons selalu sama agar keberadaan akun tidak dapat ditebak.
        session()->set('verify_email', $email);
        session()->set('verify_mail_ok', $sent);

        return redirect()->to('verifikasi')->with('success', 'Jika email terdaftar dan belum terverifikasi, tautan verifikasi baru telah dikirim.');
    }
}
