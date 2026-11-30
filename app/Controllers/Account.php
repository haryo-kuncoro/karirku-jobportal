<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\Avatar;
use App\Libraries\Mailer;
use App\Models\UserModel;

/** Akun & password — dipakai semua peran. */
class Account extends BaseController
{
    protected array $allowedRoles = ['superadmin', 'admin', 'company', 'job_seeker'];

    public function index()
    {
        return view('account/index', ['title' => 'Akun & Password — ' . jp('siteName')]);
    }

    public function update()
    {
        $id = (int) $this->user->id;
        if (! $this->validateInput([
            'name'  => ['Nama', 'required|min_length[3]|max_length[120]'],
            'email' => ['Email', "required|valid_email|max_length[160]|is_unique[users.email,id,{$id}]"],
        ])) {
            return $this->backWithErrors();
        }

        $data = [
            'name'  => $this->clean($this->request->getPost('name')),
            'email' => mb_strtolower($this->clean($this->request->getPost('email'))),
        ];
        [$old, $new] = Audit::diff($this->user, $data, ['name', 'email']);

        (new UserModel())->update($id, $data);
        if ($old) {
            audit('account.update', 'users', $id, 'Memperbarui data akun sendiri.', $old, $new);
        }

        return $this->ok('akun', 'Data akun diperbarui.');
    }

    public function password()
    {
        if (! $this->validateInput([
            'current_password'     => ['Password saat ini', 'required'],
            'new_password'         => ['Password baru', 'required|min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]'],
            'new_password_confirm' => ['Password baru', 'required|matches[new_password]'],
        ])) {
            return $this->backWithErrors();
        }

        $users = new UserModel();
        $row   = $users->find($this->user->id);

        if (! password_verify((string) $this->request->getPost('current_password'), $row->password)) {
            return $this->backWithErrors(['current_password' => 'Password saat ini salah.']);
        }

        $users->update($row->id, [
            'password'            => password_hash((string) $this->request->getPost('new_password'), PASSWORD_DEFAULT),
            'password_changed_at' => date('Y-m-d H:i:s'),
        ]);
        audit('account.password', 'users', (int) $row->id, 'Mengganti password sendiri.');

        // Putar ID sesi dan tandai sesi ini sah; sesi lain di perangkat berbeda otomatis tertutup.
        session()->regenerate(true);
        session()->set('auth_at', time());

        if (! Mailer::sendPasswordChanged($row, 'Ganti password dari halaman akun', $this->request->getIPAddress())) {
            audit('account.password', 'users', (int) $row->id, 'Notifikasi email "password diganti" GAGAL dikirim.');
        }

        return $this->ok('akun', 'Password berhasil diganti.');
    }

    /** Tujuan kembali yang diizinkan setelah mengubah foto (anti open-redirect). */
    private function backTarget(): string
    {
        $back = (string) $this->request->getPost('back');

        return in_array($back, ['akun', 'pelamar/profil'], true) ? $back : 'akun';
    }

    public function avatar()
    {
        $to  = $this->backTarget();
        $res = Avatar::save($this->request->getFile('photo'));
        if (is_string($res)) {
            return $this->backWithErrors([], $res, $to);
        }

        $id  = (int) $this->user->id;
        $old = db_connect()->table('users')->select('avatar')->where('id', $id)->get()->getRow()->avatar ?? null;

        (new UserModel())->update($id, ['avatar' => $res['stored']]);
        Avatar::delete($old);
        audit('account.avatar', 'users', $id, 'Memperbarui foto profil.');

        return $this->ok($to, 'Foto profil diperbarui.');
    }

    public function avatarDelete()
    {
        $to  = $this->backTarget();
        $id  = (int) $this->user->id;
        $old = db_connect()->table('users')->select('avatar')->where('id', $id)->get()->getRow()->avatar ?? null;

        if ($old) {
            (new UserModel())->update($id, ['avatar' => null]);
            Avatar::delete($old);
            audit('account.avatar', 'users', $id, 'Menghapus foto profil.');
        }

        return $this->ok($to, 'Foto profil dihapus.');
    }
}
