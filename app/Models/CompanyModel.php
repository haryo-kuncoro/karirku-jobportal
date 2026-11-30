<?php

namespace App\Models;

class CompanyModel extends BaseModel
{
    protected $table      = 'companies';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'user_id', 'name', 'industry', 'location', 'website', 'phone', 'description', 'logo', 'is_verified',
    ];

    /** Data perusahaan milik pengguna tertentu. */
    public function forUser(int $userId): ?object
    {
        return $this->where('user_id', $userId)->first();
    }
}
