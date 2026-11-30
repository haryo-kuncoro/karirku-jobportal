<?php

namespace App\Controllers\Admin;

use App\Libraries\Paginator;
use App\Libraries\TrashService;
use App\Models\CategoryModel;

class Categories extends AdminBase
{
    public function index()
    {
        $q = $this->clean($this->request->getGet('q'));

        $b = db_connect()->table('job_categories k')
            ->select('k.id, k.name, k.slug, k.created_at,'
                . ' (SELECT COUNT(*) FROM jobs j WHERE j.category_id = k.id AND j.deleted_at IS NULL) AS total_jobs', false)
            ->where('k.deleted_at', null);
        if ($q !== '') {
            $b->like('k.name', $q);
        }

        return view('admin/categories', [
            'title' => 'Kategori — ' . jp('siteName'),
            'page'  => Paginator::make($b, 'k.name ASC'),
            'q'     => $q,
        ]);
    }

    public function store()
    {
        if (! $this->validateInput(['name' => ['Nama kategori', 'required|min_length[2]|max_length[100]']])) {
            return $this->backWithErrors();
        }

        $model = new CategoryModel();
        $name  = $this->clean($this->request->getPost('name'));
        $id    = $model->insert(['name' => $name, 'slug' => $model->makeSlug($name)], true);

        audit('category.create', 'job_categories', (int) $id, "Menambahkan kategori \"{$name}\".", null, ['name' => $name]);

        return $this->ok('admin/kategori', 'Kategori ditambahkan.');
    }

    public function update($id = 0)
    {
        $model = new CategoryModel();
        $row   = $model->find($this->id($id));
        if (! $row) {
            return $this->notFound();
        }
        if (! $this->validateInput(['name' => ['Nama kategori', 'required|min_length[2]|max_length[100]']])) {
            return $this->backWithErrors();
        }

        $name = $this->clean($this->request->getPost('name'));
        $model->update($row->id, ['name' => $name, 'slug' => $model->makeSlug($name, (int) $row->id)]);
        audit('category.update', 'job_categories', (int) $row->id, "Mengubah kategori \"{$row->name}\".", ['name' => $row->name], ['name' => $name]);

        return $this->ok('admin/kategori', 'Kategori diperbarui.');
    }

    public function delete($id = 0)
    {
        $row = (new CategoryModel())->find($this->id($id));
        if (! $row) {
            return $this->notFound();
        }

        TrashService::softDelete('categories', (int) $row->id);
        audit('category.delete', 'job_categories', (int) $row->id, "Memindahkan kategori \"{$row->name}\" ke tong sampah.");

        return $this->ok('admin/kategori', 'Kategori dipindahkan ke tong sampah.');
    }
}
