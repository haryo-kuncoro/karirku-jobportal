<?php

namespace App\Models;

class CategoryModel extends BaseModel
{
    protected $table      = 'job_categories';
    protected $primaryKey = 'id';

    protected $allowedFields = ['name', 'slug'];

    /** Slug unik dari nama. */
    public function makeSlug(string $name, ?int $ignoreId = null): string
    {
        $base = url_title($name, '-', true) ?: 'kategori';
        $slug = $base;
        $i    = 2;
        while (true) {
            $q = $this->db->table($this->table)->where('slug', $slug);
            if ($ignoreId) {
                $q->where('id !=', $ignoreId);
            }
            if ($q->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }

    /** Untuk dropdown. */
    public function options(): array
    {
        return $this->orderBy('name', 'ASC')->findAll();
    }
}
