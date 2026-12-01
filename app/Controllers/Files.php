<?php

namespace App\Controllers;

use App\Libraries\FileStore;

/**
 * Satu-satunya pintu untuk membaca berkas di WRITEPATH.
 * Berkas lamaran: hanya pelamar pemiliknya, perusahaan pemilik lowongan, dan admin/superadmin.
 * Pihak lain selalu mendapat 404 (keberadaan berkas tidak dibocorkan).
 */
class Files extends BaseController
{
    public function application($id = 0)
    {
        if (! $this->user) {
            session()->setFlashdata('warning', 'Silakan masuk terlebih dahulu.');
            return redirect()->to('masuk');
        }

        $id = $this->id($id);
        $q  = db_connect()->table('application_files f')
            ->select('f.id, f.label, f.original_name, f.stored_name, f.mime, f.size_bytes, a.user_id AS seeker_id, s.name AS seeker_name, c.user_id AS company_user_id')
            ->join('applications a', 'a.id = f.application_id')
            ->join('users s', 's.id = a.user_id')
            ->join('jobs j', 'j.id = a.job_id')
            ->join('companies c', 'c.id = j.company_id')
            ->where('f.id', $id);

        // Pembatasan hak akses langsung di query.
        switch ($this->user->role) {
            case 'superadmin':
            case 'admin':
                break;
            case 'job_seeker':
                $q->where('a.user_id', $this->user->id)->where('a.deleted_at', null);
                break;
            case 'company':
                $q->where('c.user_id', $this->user->id)->where('j.posted_by_admin', null)->where('a.deleted_at', null)->where('j.deleted_at', null);
                break;
            default:
                return $this->notFound();
        }

        $file = $q->get()->getRow();
        if (! $file) {
            return $this->notFound();
        }

        $path = FileStore::path('applications', $file->stored_name);
        if ($path === '' || ! is_file($path)) {
            return $this->notFound('Berkas tidak ditemukan di server.');
        }

        $download = $this->request->getGet('unduh') === '1';

        // Catat akses oleh pihak selain pemilik berkas (data pribadi pelamar).
        if ((int) $file->seeker_id !== (int) $this->user->id) {
            audit(
                $download ? 'file.download' : 'file.view',
                'application_files',
                (int) $file->id,
                ($download ? 'Mengunduh' : 'Melihat') . " berkas \"{$file->label}\" milik {$file->seeker_name}."
            );
        }

        $ascii = preg_replace('/[^A-Za-z0-9._-]+/', '_', $file->original_name) ?: 'berkas';
        $disp  = ($download ? 'attachment' : 'inline') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($file->original_name);

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', $file->mime)
            ->setHeader('Content-Disposition', $disp)
            ->setHeader('Content-Length', (string) filesize($path))
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Security-Policy', "frame-ancestors 'self'")
            ->setBody((string) file_get_contents($path));
    }

    /**
     * Foto profil. Boleh dilihat oleh: pemiliknya, admin/superadmin, dan perusahaan yang menerima
     * lamaran dari pengguna tsb. Selain itu 404 (foto pelamar tidak pernah publik).
     */
    public function avatar($id = 0)
    {
        if (! $this->user) {
            session()->setFlashdata('warning', 'Silakan masuk terlebih dahulu.');
            return redirect()->to('masuk');
        }

        $id  = $this->id($id);
        $db  = db_connect();
        $row = $db->table('users')->select('id, avatar')->where('id', $id)->where('deleted_at', null)->get()->getRow();
        if (! $row || ! $row->avatar) {
            return $this->notFound();
        }

        $allowed = (int) $row->id === (int) $this->user->id || in_array($this->user->role, ['superadmin', 'admin'], true);
        if (! $allowed && $this->user->role === 'company') {
            $allowed = $db->table('applications a')
                ->join('jobs j', 'j.id = a.job_id')
                ->join('companies c', 'c.id = j.company_id')
                ->where('a.user_id', $id)->where('c.user_id', $this->user->id)->where('j.posted_by_admin', null)
                ->where('a.deleted_at', null)->where('j.deleted_at', null)
                ->countAllResults() > 0;
        }
        if (! $allowed) {
            return $this->notFound();
        }

        $path = FileStore::path('avatars', $row->avatar);
        if ($path === '' || ! is_file($path)) {
            return $this->notFound();
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'image/jpeg')
            ->setHeader('Content-Length', (string) filesize($path))
            ->setHeader('Cache-Control', 'private, max-age=3600')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Security-Policy', "default-src 'none'")
            ->setBody((string) file_get_contents($path));
    }

    /** Logo perusahaan bersifat publik (tampil di daftar lowongan), tetapi tetap lewat controller. */
    public function logo($id = 0)
    {
        $row = db_connect()->table('companies')->select('logo')
            ->where('id', $this->id($id))->where('deleted_at', null)->get()->getRow();

        $path = $row && $row->logo ? FileStore::path('logos', $row->logo) : '';
        if ($path === '' || ! is_file($path)) {
            return $this->notFound();
        }

        $mime = FileStore::detectMime($path);
        if (! isset(config('Jobportal')->allowedLogoMimes[$mime])) {
            return $this->notFound();
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Length', (string) filesize($path))
            ->setHeader('Cache-Control', 'public, max-age=86400')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Security-Policy', "default-src 'none'")
            ->setBody((string) file_get_contents($path));
    }
}
