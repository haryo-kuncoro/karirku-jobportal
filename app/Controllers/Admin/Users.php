<?php

namespace App\Controllers\Admin;

use App\Libraries\Audit;
use App\Libraries\Paginator;
use App\Libraries\TrashService;
use App\Models\CompanyModel;
use App\Models\UserModel;

class Users extends AdminBase
{
    private const PASSWORD_RULE = 'min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]';

    /** Peran yang boleh dikelola oleh pengguna yang sedang masuk. */
    private function manageableRoles(): array
    {
        return $this->isSuper() ? ['superadmin', 'admin', 'company', 'job_seeker'] : ['company', 'job_seeker'];
    }

    private function find(int $id): ?object
    {
        $u = (new UserModel())->find($id);
        return ($u && in_array($u->role, $this->manageableRoles(), true)) ? $u : null;
    }

    // ------------------------------------------------------------ daftar
    public function index()
    {
        $q      = $this->clean($this->request->getGet('q'));
        $role   = (string) $this->request->getGet('role');
        $active = (string) $this->request->getGet('aktif');

        $b = db_connect()->table('users u')
            ->select('u.id, u.avatar, u.name, u.email, u.role, u.is_active, u.email_verified_at, u.last_login_at, u.created_at, c.name AS company_name')
            ->join('companies c', 'c.user_id = u.id AND c.deleted_at IS NULL', 'left')
            ->where('u.deleted_at', null)
            ->whereIn('u.role', $this->manageableRoles());

        if ($q !== '') {
            $b->groupStart()->like('u.name', $q)->orLike('u.email', $q)->orLike('c.name', $q)->groupEnd();
        }
        if (in_array($role, $this->manageableRoles(), true)) {
            $b->where('u.role', $role);
        }
        if ($active === '1' || $active === '0') {
            $b->where('u.is_active', (int) $active);
        }

        return view('admin/users/index', [
            'title'  => 'Pengguna — ' . jp('siteName'),
            'page'   => Paginator::make($b, 'u.created_at DESC, u.id DESC'),
            'q'      => $q,
            'role'   => $role,
            'active' => $active,
            'roles'  => $this->manageableRoles(),
        ]);
    }

    // ------------------------------------------------------------ tambah
    public function create()
    {
        return view('admin/users/form', [
            'title' => 'Tambah Pengguna — ' . jp('siteName'),
            'row'   => null,
            'roles' => $this->manageableRoles(),
        ]);
    }

    public function store()
    {
        $role = (string) $this->request->getPost('role');
        if (! in_array($role, $this->manageableRoles(), true)) {
            return $this->backWithErrors(['role' => 'Peran tidak valid.']);
        }

        $fields = [
            'name'     => ['Nama', 'required|min_length[3]|max_length[120]'],
            'email'    => ['Email', 'required|valid_email|max_length[160]|is_unique[users.email]'],
            'password' => ['Password', 'required|' . self::PASSWORD_RULE],
        ];
        if ($role === 'company') {
            $fields['company_name'] = ['Nama perusahaan', 'required|min_length[2]|max_length[160]'];
        }
        if (! $this->validateInput($fields)) {
            return $this->backWithErrors();
        }

        $db = db_connect();
        $db->transStart();
        $id = (new UserModel())->insert([
            'name'      => $this->clean($this->request->getPost('name')),
            'email'     => mb_strtolower($this->clean($this->request->getPost('email'))),
            'password'  => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'role'      => $role,
            'is_active' => $this->request->getPost('is_active') === '1' ? 1 : 0,
            'email_verified_at' => date('Y-m-d H:i:s'), // dibuat oleh admin = dianggap terverifikasi
        ], true);

        if ($role === 'company') {
            (new CompanyModel())->insert([
                'user_id' => $id, 'name' => $this->clean($this->request->getPost('company_name')), 'is_verified' => 1,
            ]);
        } elseif ($role === 'job_seeker') {
            $db->table('seeker_profiles')->insert(['user_id' => $id, 'updated_at' => date('Y-m-d H:i:s')]);
        }
        $db->transComplete();

        if (! $db->transStatus()) {
            return $this->backWithErrors([], 'Pengguna gagal disimpan.');
        }

        audit('user.create', 'users', (int) $id, 'Menambahkan pengguna ' . $this->clean($this->request->getPost('email')) . ' (' . role_label($role) . ').', null, [
            'name' => $this->request->getPost('name'), 'email' => $this->request->getPost('email'), 'role' => $role,
        ]);

        return $this->ok('admin/pengguna', 'Pengguna berhasil ditambahkan.');
    }

    // ------------------------------------------------------------ ubah
    public function edit($id = 0)
    {
        $row = $this->find($this->id($id));
        if (! $row) {
            return $this->notFound();
        }

        return view('admin/users/form', [
            'title' => 'Ubah Pengguna — ' . jp('siteName'),
            'row'   => $row,
            'roles' => $this->manageableRoles(),
        ]);
    }

    public function update($id = 0)
    {
        $row = $this->find($this->id($id));
        if (! $row) {
            return $this->notFound();
        }

        $fields = [
            'name'  => ['Nama', 'required|min_length[3]|max_length[120]'],
            'email' => ['Email', "required|valid_email|max_length[160]|is_unique[users.email,id,{$row->id}]"],
        ];
        $newPass = (string) $this->request->getPost('password');
        if ($newPass !== '') {
            $fields['password'] = ['Password', self::PASSWORD_RULE];
        }
        if (! $this->validateInput($fields)) {
            return $this->backWithErrors();
        }

        $isSelf = (int) $row->id === (int) $this->user->id;
        $data   = [
            'name'  => $this->clean($this->request->getPost('name')),
            'email' => mb_strtolower($this->clean($this->request->getPost('email'))),
        ];
        if (! $isSelf) {
            $data['is_active'] = $this->request->getPost('is_active') === '1' ? 1 : 0;
            if (! $data['is_active'] && $this->isLastSuperadmin($row)) {
                return $this->backWithErrors([], 'Tidak dapat menonaktifkan superadmin terakhir.');
            }
        }
        if ($newPass !== '') {
            $data['password']            = password_hash($newPass, PASSWORD_DEFAULT);
            $data['password_changed_at'] = date('Y-m-d H:i:s');
        }

        [$old, $new] = Audit::diff($row, $data, ['name', 'email', 'is_active']);
        if ($newPass !== '') {
            $old['password'] = '(lama)';
            $new['password'] = '(direset)';
        }

        (new UserModel())->update($row->id, $data);
        audit('user.update', 'users', (int) $row->id, "Memperbarui pengguna {$row->email}" . ($newPass !== '' ? ' (termasuk reset password)' : '') . '.', $old, $new);

        if ($newPass !== '') {
            if ($isSelf) {
                session()->set('auth_at', time()); // sesi ini tetap sah, sesi lain tertutup
            }
            $target = clone $row;
            $target->email = $data['email'];
            $target->name  = $data['name'];
            \App\Libraries\Mailer::sendPasswordChanged($target, $isSelf ? 'Diganti dari manajemen pengguna' : 'Direset oleh administrator', $this->request->getIPAddress());
        }

        return $this->ok('admin/pengguna', 'Pengguna diperbarui.');
    }

    // ------------------------------------------------------------ status & hapus
    public function toggle($id = 0)
    {
        $row = $this->find($this->id($id));
        if (! $row) {
            return $this->notFound();
        }
        if ((int) $row->id === (int) $this->user->id) {
            return $this->fail('admin/pengguna', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }
        if ((int) $row->is_active === 1 && $this->isLastSuperadmin($row)) {
            return $this->fail('admin/pengguna', 'Tidak dapat menonaktifkan superadmin terakhir.');
        }

        $to = (int) $row->is_active === 1 ? 0 : 1;
        (new UserModel())->update($row->id, ['is_active' => $to]);
        audit('user.toggle', 'users', (int) $row->id, ($to ? 'Mengaktifkan' : 'Menonaktifkan') . " akun {$row->email}.", ['is_active' => $row->is_active], ['is_active' => $to]);

        return $this->ok('admin/pengguna', $to ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    /** Verifikasi email secara manual (mis. SMTP bermasalah). */
    public function verifyEmail($id = 0)
    {
        $row = $this->find($this->id($id));
        if (! $row || $row->role !== 'job_seeker') {
            return $this->notFound();
        }
        if (! empty($row->email_verified_at)) {
            return $this->fail('admin/pengguna', 'Email pengguna ini sudah terverifikasi.');
        }

        $now = date('Y-m-d H:i:s');
        (new UserModel())->update($row->id, ['email_verified_at' => $now]);
        db_connect()->table('email_verifications')->where('user_id', $row->id)->delete();
        audit('user.verify', 'users', (int) $row->id, "Admin memverifikasi email {$row->email} secara manual.", ['email_verified_at' => null], ['email_verified_at' => $now]);

        return $this->ok('admin/pengguna', 'Email pengguna ditandai terverifikasi.');
    }

    public function delete($id = 0)
    {
        $row = $this->find($this->id($id));
        if (! $row) {
            return $this->notFound();
        }
        if ((int) $row->id === (int) $this->user->id) {
            return $this->fail('admin/pengguna', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }
        if ($this->isLastSuperadmin($row)) {
            return $this->fail('admin/pengguna', 'Tidak dapat menghapus superadmin terakhir.');
        }

        TrashService::softDelete('users', (int) $row->id);
        audit('user.delete', 'users', (int) $row->id, "Memindahkan pengguna {$row->email} ({$row->role}) ke tong sampah.");

        return $this->ok('admin/pengguna', 'Pengguna dipindahkan ke tong sampah.');
    }

    private function isLastSuperadmin(object $row): bool
    {
        if ($row->role !== 'superadmin') {
            return false;
        }

        return db_connect()->table('users')->where('role', 'superadmin')->where('deleted_at', null)->where('is_active', 1)
            ->where('id !=', $row->id)->countAllResults() === 0;
    }
}
