<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Auth;
use App\Libraries\Installer;
use App\Models\UserModel;

/**
 * Pemasangan pertama lewat browser: menjalankan migrasi, mengisi kategori awal,
 * dan membuat akun superadmin. Otomatis terkunci setelah superadmin ada.
 */
class Install extends BaseController
{
    public function index()
    {
        if (Installer::installed()) {
            return $this->notFound();
        }

        return view('auth/install', [
            'title'   => 'Instalasi — ' . jp('siteName'),
            'dbError' => Installer::connectionError(),
            'php'     => $this->requirements(),
        ]);
    }

    public function run()
    {
        if (Installer::installed()) {
            return $this->notFound();
        }
        if ($err = Installer::connectionError()) {
            return $this->backWithErrors([], 'Koneksi database gagal: ' . $err, 'install');
        }

        if (! $this->validateInput([
            'name'             => ['Nama superadmin', 'required|min_length[3]|max_length[120]'],
            'email'            => ['Email', 'required|valid_email|max_length[160]'],
            'password'         => ['Password', 'required|min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]'],
            'password_confirm' => ['Password', 'required|matches[password]'],
        ])) {
            return $this->backWithErrors([], null, 'install');
        }

        try {
            \Config\Services::migrations()->latest();
            $seeder = \Config\Database::seeder();
            $seeder->call(\App\Database\Seeds\CategorySeeder::class);
        } catch (\Throwable $e) {
            log_message('error', 'Instalasi gagal: ' . $e->getMessage());
            return $this->backWithErrors([], 'Migrasi database gagal: ' . $e->getMessage(), 'install');
        }

        $users = new UserModel();
        $id    = $users->insert([
            'name'      => $this->clean($this->request->getPost('name')),
            'email'     => mb_strtolower($this->clean($this->request->getPost('email'))),
            'password'  => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role'      => 'superadmin',
            'is_active' => 1,
            'email_verified_at' => date('Y-m-d H:i:s'),
        ], true);

        if ($this->request->getPost('demo') === '1') {
            try {
                $seeder->call(\App\Database\Seeds\DemoSeeder::class);
            } catch (\Throwable $e) {
                log_message('error', 'Seeder demo gagal: ' . $e->getMessage());
            }
        }

        cache()->save('jp_installed', true, 86400);

        $user = $users->find($id);
        Auth::login($user);
        Audit::log('system.install', 'users', (int) $id, 'Instalasi selesai; superadmin pertama dibuat.', null, null, $user);

        return $this->ok('admin', 'Instalasi berhasil. Selamat datang di ' . jp('siteName') . '!');
    }

    /** @return array<string,bool> */
    private function requirements(): array
    {
        $writable = static fn (string $p) => is_dir($p) && is_writable($p);

        return [
            'PHP ' . PHP_VERSION . ' (min. 8.2)' => version_compare(PHP_VERSION, '8.2.0', '>='),
            'Ekstensi intl'                      => extension_loaded('intl'),
            'Ekstensi mbstring'                  => extension_loaded('mbstring'),
            'Ekstensi mysqlnd/mysqli'            => extension_loaded('mysqli'),
            'Ekstensi fileinfo'                  => extension_loaded('fileinfo'),
            'Folder writable/ dapat ditulis'     => $writable(WRITEPATH),
        ];
    }
}
