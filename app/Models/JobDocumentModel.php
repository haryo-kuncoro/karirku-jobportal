<?php

namespace App\Models;

use CodeIgniter\Model;

/** Daftar berkas yang diminta pada sebuah lowongan. */
class JobDocumentModel extends Model
{
    protected $table         = 'job_documents';
    protected $primaryKey    = 'id';
    protected $returnType    = 'object';
    protected $useSoftDeletes = false;
    protected $useTimestamps = false;
    protected $allowedFields = ['job_id', 'label', 'is_required', 'is_active', 'sort_order'];

    /** Berkas aktif yang diminta untuk melamar. */
    public function activeFor(int $jobId): array
    {
        return $this->where('job_id', $jobId)->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
    }

    /** Semua berkas (termasuk nonaktif) untuk form pengaturan. */
    public function allFor(int $jobId): array
    {
        return $this->where('job_id', $jobId)->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
    }
}
