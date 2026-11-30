<?php

namespace App\Models;

class ApplicationModel extends BaseModel
{
    protected $table      = 'applications';
    protected $primaryKey = 'id';

    protected $allowedFields = ['job_id', 'user_id', 'cover_letter', 'status', 'company_note', 'decided_at'];

    /** Apakah pencari kerja sudah melamar (lamaran aktif) pada lowongan ini. */
    public function hasApplied(int $userId, int $jobId): bool
    {
        return $this->where('user_id', $userId)->where('job_id', $jobId)->countAllResults() > 0;
    }
}
