<?php

namespace App\Models;

use CodeIgniter\Model;

class ApplicationFileModel extends Model
{
    protected $table          = 'application_files';
    protected $primaryKey     = 'id';
    protected $returnType     = 'object';
    protected $useSoftDeletes = false;
    protected $useTimestamps  = false;
    protected $allowedFields  = [
        'application_id', 'document_id', 'label', 'original_name', 'stored_name', 'mime', 'size_bytes', 'created_at',
    ];
}
