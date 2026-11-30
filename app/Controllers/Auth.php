<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Captcha;
use App\Libraries\Auth as AuthLib;
use App\Libraries\EmailVerification;
use App\Libraries\Installer;
use App\Libraries\Mailer;
use App\Models\CompanyModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\Exceptions\RedirectException;

class Auth extends BaseController
{
    private const PASSWORD_RULE = 'required|min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]';

    public function login()
    {
        if (! Installer::installed()) {
            throw new RedirectException('install');
        }
        if ($this->user) {
            return redirect()->to(AuthLib::homeFor($this->user->role));
        }

        return view('auth/login', ['title' => 'Masuk — ' . jp('siteName')]);
    }

    public function attempt()
    {
        // "Saya bukan robot" harus sah SEBELUM kredensial apa pun diproses.
        if (! Captcha::verify($this->request->getPost('captcha_token'))) {
            return $this->backWithErrors([], 'Verifikasi "Saya bukan robot" belum selesai. Centang kotaknya, lalu coba lagi.', 'masuk');
        }

        $email    = mb_strtolower($this->clean($this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');
        $ip       = $this->request->getIPAddress();

        if (! $this->validateInput([
            'email'    => ['Email', 'required|valid_email'],
            'password' => ['Password', 'required'],
        ])) {
            return $this->backWithErrors([], null, 'masuk');
        }

        // Pembatasan percobaan: per (IP + email) dan per IP.
        $cfg     = config('Jobportal');
        $keyPair = 'login_' . md5($ip . '|' . $email);
        $keyIp   = 'login_ip_' . md5($ip);
        $pair    = (int) cache($keyPair);
        $ipTries = (int) cache($keyIp);

        if ($pair >= $cfg->loginMaxAttempts || $ipTries >= $cfg->loginMaxAttempts * 4) {
            audit('auth.login_failed', 'users', null, "Login diblokir sementara (terlalu banyak percobaan): {$email}");
            $menit = (int) ceil($cfg->loginDecaySeconds / 60);
            return $this->backWithErrors([], "Terlalu banyak percobaan masuk. Coba lagi dalam ±{$menit} menit.", 'masuk');
        }

        $users = new UserModel();
        $user  = $users->where('email', $email)->first();

        // Selalu jalankan verifikasi agar waktu respons tidak membocorkan keberadaan email.
        $hash  = $user->password ?? '$2y$10$usesomesillystringforsalt12345678901234567890123456789012';
        $valid = password_verify($password, $hash) && $user !== null;

        if (! $valid) {
            cache()->save($keyPair, $pair + 1, $cfg->loginDecaySeconds);
            cache()->save($keyIp, $ipTries + 1, $cfg->loginDecaySeconds);
            audit('auth.login_failed', 'users', $user->id ?? null, "Login gagal untuk email: {$email}");
            return $this->backWithErrors([], 'Email atau password salah.', 'masuk');
        }

        if (! (int) $user->is_active) {
            audit('auth.login_failed', 'users', (int) $user->id, "Login ditolak (akun nonaktif): {$email}");
            return $this->backWithErrors([], 'Akun Anda dinonaktifkan. Hubungi administrator.', 'masuk');
        }

        if (EmailVerification::needs($user)) {
            audit('auth.login_failed', 'users', (int) $user->id, "Login ditolak (email belum diverifikasi): {$email}");
            session()->setFlashdata('unverified_email', $user->email);

            return $this->backWithErrors([], 'Email Anda belum diverifikasi. Periksa kotak masuk (dan folder spam) untuk tautan verifikasi.', 'masuk');
        }

        if (password_needs_rehash($user->password, PASSWORD_DEFAULT)) {
            $users->update($user->id, ['password' => password_hash($password, PASSWORD_DEFAULT)]);
        }

        cache()->delete($keyPair);
        AuthLib::login($user);
        audit('auth.login', 'users', (int) $user->id, 'Berhasil masuk.', null, null);

        // Kembali ke halaman tujuan semula bila masih di area peran yang sama (anti open-redirect).
        $to       = AuthLib::homeFor($user->role);
        $intended = session()->get('intended');
        session()->remove('intended');
        if (is_string($intended) && $to !== '/') {
            $area = rtrim(base_url($to), '/');
            if ($intended === $area || str_starts_with($intended, $area . '/')) {
                $to = $intended;
            }
        }

        return $this->ok($to, 'Selamat datang kembali, ' . $user->name . '!');
    }

    public function register()
    {
        if (! Installer::installed()) {
            throw new RedirectException('install');
        }
        if ($this->user) {
            return redirect()->to(AuthLib::homeFor($this->user->role));
        }

        return view('auth/register', [
            'title' => 'Daftar — ' . jp('siteName'),
            'role'  => in_array($this->request->getGet('sebagai'), ['company', 'job_seeker'], true) ? $this->request->getGet('sebagai') : 'job_seeker',
        ]);
    }

    public function store()
    {
        // Jebakan bot (honeypot): field ini disembunyikan dari manusia.
        if ($this->request->getPost('website_url') !== null && $this->request->getPost('website_url') !== '') {
            return redirect()->to('/');
        }

        // "Saya bukan robot" harus sah SEBELUM kredensial apa pun diproses.
        if (! Captcha::verify($this->request->getPost('captcha_token'))) {
            return $this->backWithErrors([], 'Verifikasi "Saya bukan robot" belum selesai. Centang kotaknya, lalu coba lagi.', 'daftar');
        }

        // Batasi pendaftaran per IP: 10 per jam.
        $ipKey  = 'reg_' . md5($this->request->getIPAddress());
        $count  = (int) cache($ipKey);
        if ($count >= 10) {
            return $this->backWithErrors([], 'Terlalu banyak pendaftaran dari jaringan Anda. Coba lagi nanti.', 'daftar');
        }

        $role = (string) $this->request->getPost('role');
        if (! in_array($role, ['job_seeker', 'company'], true)) {
            return $this->backWithErrors([], 'Jenis akun tidak valid.', 'daftar');
        }

        if (! registration_open($role)) {
            return $this->backWithErrors([], 'Pendaftaran untuk jenis akun ini sedang ditutup.', 'daftar');
        }

        $fields = [
            'name'             => [$role === 'company' ? 'Nama penanggung jawab' : 'Nama lengkap', 'required|min_length[3]|max_length[120]'],
            'email'            => ['Email', 'required|valid_email|max_length[160]|is_unique[users.email]'],
            'password'         => ['Password', self::PASSWORD_RULE],
            'password_confirm' => ['Password', 'required|matches[password]'],
        ];
        if ($role === 'company') {
            $fields['company_name'] = ['Nama perusahaan', 'required|min_length[2]|max_length[160]'];
        }
        if (! $this->validateInput($fields)) {
            return $this->backWithErrors([], null, 'daftar');
        }

        $db = db_connect();
        $db->transStart();
        $users  = new UserModel();
        $userId = $users->insert([
            'name'      => $this->clean($this->request->getPost('name')),
            'email'     => mb_strtolower($this->clean($this->request->getPost('email'))),
            'password'  => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role'      => $role,
            'is_active' => 1,
            // job_seeker: diverifikasi lewat email bila fitur aktif; company diverifikasi oleh admin.
            'email_verified_at' => ($role === 'job_seeker' && ! EmailVerification::required()) ? date('Y-m-d H:i:s') : null,
        ], true);

        if ($role === 'company') {
            (new CompanyModel())->insert([
                'user_id'     => $userId,
                'name'        => $this->clean($this->request->getPost('company_name')),
                'is_verified' => 0,
            ]);
        } else {
            $db->table('seeker_profiles')->insert(['user_id' => $userId, 'updated_at' => date('Y-m-d H:i:s')]);
        }
        $db->transComplete();

        if (! $db->transStatus()) {
            return $this->backWithErrors([], 'Pendaftaran gagal diproses. Silakan coba lagi.', 'daftar');
        }

        cache()->save($ipKey, $count + 1, 3600);

        $user = $users->find($userId);

        // Pencari kerja wajib verifikasi email dulu: kirim tautan, belum login.
        if ($role === 'job_seeker' && EmailVerification::needs($user)) {
            $sent = Mailer::sendVerification($user);
            Audit::log(
                'auth.register',
                'users',
                (int) $userId,
                'Pendaftaran akun pencari kerja; email verifikasi ' . ($sent ? 'terkirim.' : 'GAGAL dikirim.'),
                null,
                ['email' => $user->email, 'role' => $role],
                $user
            );
            session()->set(['verify_email' => $user->email, 'verify_mail_ok' => $sent]);

            return $sent
                ? redirect()->to('verifikasi')->with('success', 'Pendaftaran berhasil. Kami telah mengirim tautan verifikasi ke email Anda.')
                : redirect()->to('verifikasi')->with('warning', 'Akun dibuat, tetapi email verifikasi gagal dikirim. Coba kirim ulang atau hubungi administrator.');
        }

        AuthLib::login($user);
        audit('auth.register', 'users', (int) $userId, 'Pendaftaran akun baru sebagai ' . role_label($role) . '.', null, ['email' => $user->email, 'role' => $role]);

        $msg = $role === 'company'
            ? 'Akun perusahaan dibuat. Lengkapi profil Anda — lowongan baru tampil publik setelah perusahaan diverifikasi admin.'
            : 'Akun berhasil dibuat. Lengkapi profil Anda lalu mulai melamar!';

        return $this->ok(AuthLib::homeFor($role), $msg);
    }

    public function logout()
    {
        if ($this->user) {
            audit('auth.logout', 'users', (int) $this->user->id, 'Keluar dari sistem.');
        }
        AuthLib::logout();

        return redirect()->to('/')->with('success', 'Anda telah keluar.');
    }
}
