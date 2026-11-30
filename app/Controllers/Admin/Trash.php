<?php

namespace App\Controllers\Admin;

use App\Libraries\Paginator;
use App\Libraries\TrashService;

/** Tong sampah: pulihkan (admin & superadmin) dan hapus permanen (superadmin). */
class Trash extends AdminBase
{
    public function index()
    {
        $entity = (string) $this->request->getGet('e');
        if (! TrashService::valid($entity)) {
            $entity = 'users';
        }
        $q = $this->clean($this->request->getGet('q'));

        $counts = [];
        foreach (array_keys(TrashService::ENTITIES) as $e) {
            $counts[$e] = TrashService::count($e);
        }

        return view('admin/trash', [
            'title'    => 'Tong Sampah — ' . jp('siteName'),
            'entity'   => $entity,
            'entities' => TrashService::ENTITIES,
            'counts'   => $counts,
            'page'     => Paginator::make(TrashService::builder($entity, $q), 'x.deleted_at DESC'),
            'q'        => $q,
            'isSuper'  => $this->isSuper(),
        ]);
    }

    public function restore()
    {
        [$entity, $id] = $this->target();
        if ($entity === null) {
            return $this->fail('admin/sampah', 'Data tidak valid.');
        }

        if (! TrashService::restore($entity, $id)) {
            return $this->fail('admin/sampah?e=' . $entity, 'Data tidak ditemukan di tong sampah.');
        }

        audit('trash.restore', $this->tableOf($entity), $id, 'Memulihkan ' . strtolower(TrashService::ENTITIES[$entity]['label']) . " #{$id} dari tong sampah.");

        return $this->ok('admin/sampah?e=' . $entity, 'Data berhasil dipulihkan.');
    }

    public function purge()
    {
        if (! $this->isSuper()) {
            return $this->fail('admin/sampah', 'Hanya superadmin yang dapat menghapus permanen.');
        }

        [$entity, $id] = $this->target();
        if ($entity === null) {
            return $this->fail('admin/sampah', 'Data tidak valid.');
        }

        if (! TrashService::purge($entity, $id)) {
            return $this->fail('admin/sampah?e=' . $entity, 'Data tidak ditemukan di tong sampah atau gagal dihapus.');
        }

        audit('trash.purge', $this->tableOf($entity), $id, 'Menghapus PERMANEN ' . strtolower(TrashService::ENTITIES[$entity]['label']) . " #{$id}.");

        return $this->ok('admin/sampah?e=' . $entity, 'Data dihapus permanen.');
    }

    /** @return array{0:?string,1:int} */
    private function target(): array
    {
        $entity = (string) $this->request->getPost('entity');
        $id     = $this->id($this->request->getPost('id'));

        return TrashService::valid($entity) && $id > 0 ? [$entity, $id] : [null, 0];
    }

    private function tableOf(string $entity): string
    {
        return $entity === 'categories' ? 'job_categories' : $entity;
    }
}
