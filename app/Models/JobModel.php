<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;

class JobModel extends BaseModel
{
    protected $table      = 'jobs';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'company_id', 'posted_by_admin', 'pinned_at', 'category_id', 'title', 'location', 'job_type', 'salary_min', 'salary_max',
        'description', 'requirements', 'deadline', 'status', 'public_token',
    ];

    protected $beforeInsert = ['addPublicToken'];

    /** Token publik acak 12 karakter (a-z0-9) untuk URL lowongan; ID berurutan tidak pernah tampil di URL publik. */
    public static function newToken(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        $out      = '';
        for ($i = 0; $i < 12; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $out;
    }

    protected function addPublicToken(array $event): array
    {
        if (empty($event['data']['public_token'])) {
            $event['data']['public_token'] = self::newToken();
        }

        return $event;
    }

    /**
     * Dasar query lowongan yang boleh dilihat publik (alias: j, c, u, cat):
     * dibuka, belum lewat batas waktu, perusahaan terverifikasi & akun aktif, tidak di tong sampah.
     */
    public function publicBase(): BaseBuilder
    {
        return $this->db->table('jobs j')
            ->join('companies c', 'c.id = j.company_id')
            ->join('users u', 'u.id = c.user_id')
            ->join('job_categories cat', 'cat.id = j.category_id AND cat.deleted_at IS NULL', 'left')
            ->where('j.deleted_at', null)
            ->where('c.deleted_at', null)
            ->where('u.deleted_at', null)
            ->where('u.is_active', 1)
            ->where('c.is_verified', 1)
            ->where('j.status', 'open')
            ->groupStart()
                ->where('j.deadline', null)
                ->orWhere('j.deadline >=', date('Y-m-d'))
            ->groupEnd();
    }

    /** Lowongan publik dengan kolom yang dibutuhkan untuk kartu daftar. */
    public function publicBuilder(): BaseBuilder
    {
        return $this->publicBase()->select(
            'j.id, j.public_token, j.title, j.location, j.job_type, j.salary_min, j.salary_max, j.deadline, j.created_at, j.pinned_at, j.description,'
            . ' c.id AS company_id, c.name AS company_name, c.logo AS company_logo, c.industry AS company_industry,'
            . ' cat.name AS category_name',
            false
        );
    }

    /** Lowongan publik berdasarkan token (bukan ID). */
    public function publicDetailByToken(string $token): ?object
    {
        if (! preg_match('/^[a-z0-9]{12}$/', $token)) {
            return null;
        }

        return $this->publicBuilder()
            ->select('j.requirements, c.description AS company_description, c.website AS company_website, c.location AS company_location', false)
            ->where('j.public_token', $token)
            ->get()->getRow();
    }

    /** Satu lowongan publik lengkap dengan data perusahaan. */
    public function publicDetail(int $id): ?object
    {
        return $this->publicBuilder()
            ->select('j.requirements, c.description AS company_description, c.website AS company_website, c.location AS company_location', false)
            ->where('j.id', $id)
            ->get()->getRow();
    }
}
