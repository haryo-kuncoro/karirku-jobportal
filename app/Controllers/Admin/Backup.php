<?php

namespace App\Controllers\Admin;

use App\Libraries\DbBackup;

/** Backup & restore database — hanya superadmin. */
class Backup extends SuperBase
{
    public function index()
    {
        return view('admin/backup', [
            'title'   => 'Backup Database — ' . jp('siteName'),
            'backups' => DbBackup::all(),
            'gz'      => function_exists('gzopen'),
        ]);
    }

    public function create()
    {
        try {
            $name = DbBackup::create();
        } catch (\Throwable $e) {
            log_message('error', 'Backup gagal: ' . $e->getMessage());
            return $this->fail('admin/backup', 'Backup gagal: ' . $e->getMessage());
        }

        audit('backup.create', 'backups', null, "Membuat backup database: {$name}.");

        return $this->ok('admin/backup', 'Backup berhasil dibuat.');
    }

    public function download($name = '')
    {
        $path = DbBackup::path((string) $name);
        if ($path === null) {
            return $this->notFound('Berkas backup tidak ditemukan.');
        }

        audit('backup.download', 'backups', null, "Mengunduh backup database: {$name}.");

        return $this->response->download($path, null)->setFileName($name);
    }

    public function restore($name = '')
    {
        $name = (string) $name;
        if (DbBackup::path($name) === null) {
            return $this->notFound('Berkas backup tidak ditemukan.');
        }

        // Konfirmasi kata sandi sebelum tindakan berisiko tinggi.
        $row = (new \App\Models\UserModel())->find($this->user->id);
        if (! password_verify((string) $this->request->getPost('password'), $row->password)) {
            return $this->fail('admin/backup', 'Password salah. Pemulihan dibatalkan.');
        }

        // Cadangan pengaman otomatis sebelum menimpa data.
        try {
            $safety = DbBackup::create();
            $count  = DbBackup::restore($name);
        } catch (\Throwable $e) {
            log_message('error', 'Restore gagal: ' . $e->getMessage());
            return $this->fail('admin/backup', 'Pemulihan gagal: ' . $e->getMessage());
        }

        // Catat ke log hasil pemulihan (tabel audit_logs ikut tergantikan oleh isi backup).
        audit('backup.restore', 'backups', null, "Memulihkan database dari {$name} ({$count} pernyataan). Cadangan pengaman: {$safety}.");

        return $this->ok('admin/backup', 'Database berhasil dipulihkan dari ' . $name . '.');
    }

    public function delete($name = '')
    {
        $name = (string) $name;
        if (! DbBackup::delete($name)) {
            return $this->notFound('Berkas backup tidak ditemukan.');
        }
        audit('backup.delete', 'backups', null, "Menghapus berkas backup: {$name}.");

        return $this->ok('admin/backup', 'Berkas backup dihapus.');
    }
}
