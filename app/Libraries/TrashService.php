<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseBuilder;

/**
 * Tong sampah: hapus lunak (soft delete), pemulihan, dan hapus permanen
 * (termasuk berkas fisik yang terkait) untuk pengguna, lowongan, lamaran, dan kategori.
 */
class TrashService
{
    public const ENTITIES = [
        'users'        => ['label' => 'Pengguna', 'icon' => 'bi-people'],
        'jobs'         => ['label' => 'Lowongan', 'icon' => 'bi-briefcase'],
        'applications' => ['label' => 'Lamaran', 'icon' => 'bi-file-earmark-person'],
        'categories'   => ['label' => 'Kategori', 'icon' => 'bi-tags'],
    ];

    private static function table(string $entity): string
    {
        return match ($entity) {
            'users'        => 'users',
            'jobs'         => 'jobs',
            'applications' => 'applications',
            'categories'   => 'job_categories',
            default        => throw new \InvalidArgumentException('Entitas tidak dikenal.'),
        };
    }

    public static function valid(string $entity): bool
    {
        return isset(self::ENTITIES[$entity]);
    }

    /** Builder daftar sampah: kolom id, title, subtitle, deleted_at. */
    public static function builder(string $entity, ?string $q = null): BaseBuilder
    {
        $db = db_connect();

        switch ($entity) {
            case 'users':
                $b = $db->table('users x')
                    ->select("x.id, x.name AS title, CONCAT(x.email, ' · ', x.role) AS subtitle, x.deleted_at", false)
                    ->where('x.deleted_at IS NOT NULL', null, false);
                $search = ['x.name', 'x.email'];
                break;
            case 'jobs':
                $b = $db->table('jobs x')
                    ->select('x.id, x.title AS title, c.name AS subtitle, x.deleted_at', false)
                    ->join('companies c', 'c.id = x.company_id', 'left')
                    ->where('x.deleted_at IS NOT NULL', null, false);
                $search = ['x.title', 'c.name'];
                break;
            case 'applications':
                $b = $db->table('applications x')
                    ->select("x.id, s.name AS title, CONCAT('Melamar: ', j.title) AS subtitle, x.deleted_at", false)
                    ->join('users s', 's.id = x.user_id', 'left')
                    ->join('jobs j', 'j.id = x.job_id', 'left')
                    ->where('x.deleted_at IS NOT NULL', null, false);
                $search = ['s.name', 'j.title'];
                break;
            case 'categories':
                $b = $db->table('job_categories x')
                    ->select('x.id, x.name AS title, x.slug AS subtitle, x.deleted_at', false)
                    ->where('x.deleted_at IS NOT NULL', null, false);
                $search = ['x.name'];
                break;
            default:
                throw new \InvalidArgumentException('Entitas tidak dikenal.');
        }

        if ($q !== null && $q !== '') {
            $b->groupStart();
            foreach ($search as $i => $col) {
                $i === 0 ? $b->like($col, $q) : $b->orLike($col, $q);
            }
            $b->groupEnd();
        }

        return $b;
    }

    public static function count(string $entity): int
    {
        return (int) db_connect()->table(self::table($entity))->where('deleted_at IS NOT NULL', null, false)->countAllResults();
    }

    /** Hapus lunak. Menghapus pengguna perusahaan ikut menyembunyikan data perusahaannya. */
    public static function softDelete(string $entity, int $id): bool
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');
        $db->transStart();
        $db->table(self::table($entity))->where('id', $id)->where('deleted_at', null)->update(['deleted_at' => $now]);
        $affected = $db->affectedRows();
        if ($entity === 'users' && $affected > 0) {
            $db->table('companies')->where('user_id', $id)->where('deleted_at', null)->update(['deleted_at' => $now]);
        }
        $db->transComplete();

        return $affected > 0;
    }

    public static function restore(string $entity, int $id): bool
    {
        $db = db_connect();
        $db->transStart();
        $db->table(self::table($entity))->where('id', $id)->where('deleted_at IS NOT NULL', null, false)->update(['deleted_at' => null]);
        $affected = $db->affectedRows();
        if ($entity === 'users' && $affected > 0) {
            $db->table('companies')->where('user_id', $id)->update(['deleted_at' => null]);
        }
        $db->transComplete();

        return $affected > 0;
    }

    /** Hapus permanen: baris database (cascade) + berkas fisik. Hanya untuk data yang sudah di tong sampah. */
    public static function purge(string $entity, int $id): bool
    {
        $db    = db_connect();
        $table = self::table($entity);

        $exists = $db->table($table)->where('id', $id)->where('deleted_at IS NOT NULL', null, false)->countAllResults();
        if (! $exists) {
            return false;
        }

        // Kumpulkan berkas fisik sebelum baris database hilang.
        $docFiles  = [];
        $logoFiles = [];
        $avatarFile = null;

        if ($entity === 'applications') {
            $appIds = [$id];
        } elseif ($entity === 'jobs') {
            $appIds = array_column($db->table('applications')->select('id')->where('job_id', $id)->get()->getResultArray(), 'id');
        } elseif ($entity === 'users') {
            $appIds = array_column($db->table('applications')->select('id')->where('user_id', $id)->get()->getResultArray(), 'id');
            $avatarFile = $db->table('users')->select('avatar')->where('id', $id)->get()->getRow()->avatar ?? null;
            $jobApp = $db->table('applications a')->select('a.id')
                ->join('jobs j', 'j.id = a.job_id')
                ->join('companies c', 'c.id = j.company_id')
                ->where('c.user_id', $id)->get()->getResultArray();
            $appIds = array_merge($appIds, array_column($jobApp, 'id'));
            foreach ($db->table('companies')->select('logo')->where('user_id', $id)->get()->getResultArray() as $r) {
                if (! empty($r['logo'])) {
                    $logoFiles[] = $r['logo'];
                }
            }
        } else {
            $appIds = [];
        }

        if ($appIds) {
            foreach ($db->table('application_files')->select('stored_name')->whereIn('application_id', array_unique($appIds))->get()->getResultArray() as $r) {
                $docFiles[] = $r['stored_name'];
            }
        }

        $db->transStart();
        $db->table($table)->where('id', $id)->delete();
        $db->transComplete();
        if (! $db->transStatus()) {
            return false;
        }

        foreach ($docFiles as $f) {
            FileStore::delete('applications', $f);
        }
        foreach ($logoFiles as $f) {
            FileStore::delete('logos', $f);
        }
        FileStore::delete('avatars', $avatarFile);

        return true;
    }
}
